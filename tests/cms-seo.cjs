const assert = require("node:assert/strict");
const { chromium } = require("playwright");

const base = process.env.TEST_URL ?? "http://127.0.0.1:3000";
const testSlug = "kontrola-cms-" + Date.now().toString(36);
const paths = {
  article: "/aktualnosci/" + testSlug,
  old: "/archiwum/" + testSlug,
  form: "/wycena",
};

async function sitemap(api) {
  const response = await api.get(base + "/sitemap.xml");
  assert.equal(response.status(), 200);
  assert.match(response.headers()["content-type"], /application\/xml/);
  const xml = await response.text();
  const entries = [...xml.matchAll(/<url><loc>(.*?)<\/loc>(?:<lastmod>(.*?)<\/lastmod>)?<\/url>/g)]
    .map(([, url, modified]) => {
      assert.equal(new URL(url).origin, new URL(base).origin, url);
      return [new URL(url).pathname, modified];
    });
  const urls = new Map(entries);
  assert.equal(urls.size, entries.length);
  return urls;
}

async function crawl(browser) {
  const context = await browser.newContext({ javaScriptEnabled: false });
  try {
    const page = await context.newPage();
    const urls = await sitemap(context.request);
    const robots = await context.request.get(base + "/robots.txt");
    assert.equal(robots.status(), 200);
    const policy = await robots.text();
    assert.ok(policy.includes("Sitemap: " + base + "/sitemap.xml"));
    assert.match(policy, /^Disallow: \/admin$/m);
    assert.doesNotMatch(policy, /^Disallow: \/$/m);
    assert.ok(urls.size >= 35);
    const seenTitles = new Set();
    const seenDescriptions = new Set();
    const internalLinks = new Set();
    for (const [path, modified] of urls) {
      const response = await page.goto(base + path, { waitUntil: "domcontentloaded" });
      assert.equal(response.status(), 200, path);
      assert.equal(response.headers()["x-robots-tag"], undefined, path);
      assert.equal(await page.locator("main h1").count(), 1, path);
      assert.ok((await page.locator("main").textContent()).trim().length > 65, path);
      assert.equal(await page.locator('link[rel="canonical"]').getAttribute("href"), base + path);
      assert.equal(await page.locator('meta[name="robots"]').getAttribute("content"), "index,follow");
      const title = await page.title();
      const description = await page.locator('meta[name="description"]').getAttribute("content");
      assert.ok(title.length && !seenTitles.has(title), path);
      assert.ok(description.length && !seenDescriptions.has(description), path);
      seenTitles.add(title);
      seenDescriptions.add(description);
      for (const selector of ['meta[property="og:title"]', 'meta[property="og:description"]', 'meta[property="og:image"]',
        'meta[name="twitter:card"]', 'meta[name="twitter:image"]']) {
        assert.ok(await page.locator(selector).getAttribute("content"), path + " " + selector);
      }
      const graph = JSON.parse(await page.locator('script[type="application/ld+json"]').textContent())["@graph"];
      assert.ok(graph.some(entry => entry["@type"] === "WebPage"), path);
      if (path !== "/") {
        assert.ok(graph.some(entry => entry["@type"] === "BreadcrumbList"), path);
      }
      if (/^\/(?:uslugi|lokalnie)\//.test(path)) {
        assert.ok(graph.some(entry => entry["@type"] === "Service"), path);
      }
      if (modified) assert.ok(!Number.isNaN(Date.parse(modified)));
      for (const link of await page.locator("a[href], img[src]").evaluateAll(nodes =>
        nodes.map(node => node.getAttribute("href") ?? node.getAttribute("src")))) {
        if (link.startsWith("/")) internalLinks.add(new URL(link, base).pathname);
      }
    }
    for (const path of internalLinks) {
      assert.equal((await context.request.get(base + path, { maxRedirects: 0 })).status(), 200, path);
    }
    await page.goto(base + "/lokalnie/sprzatanie-lomza");
    assert.ok(await page.locator('.related-pages a[href="/uslugi/utrzymanie-czystosci"]').count());
    assert.match(await page.locator("main").textContent(), /wszystkich obsługiwanych wejść/);
    await page.goto(base + "/lokalnie/sprzatanie-bialystok");
    assert.match(await page.locator("main").textContent(), /godziny ochrony/);
    console.log(`SSR bez JavaScript: ${urls.size} tras z metadanymi oraz ${internalLinks.size} adresów linków i obrazów`);
  } finally {
    await context.close();
  }
}

async function status(page, path, expected, target) {
  const response = await page.request.get(base + path, { maxRedirects: 0 });
  assert.equal(response.status(), expected, path);
  if (target) assert.equal(response.headers().location, target);
  return response;
}

async function workflow(browser) {
  const page = await browser.newPage();
  page.setDefaultTimeout(7000);
  const editor = () => page.locator("[data-seo-editor]");
  const pressAction = async (label, message) => {
    await page.getByRole("button", { name: label, exact: true }).click();
    await page.getByRole("status").getByText(message).waitFor();
  };
  await status(page, "/admin/podglad?rodzaj=aktualnosci&wpis=" + testSlug, 303, "/admin");
  await status(page, "/nieistniejacy-adres", 404);
  await status(page, "/uslugi/?ref=test", 301, "/uslugi?ref=test");
  await page.goto(base + "/admin");
  await page.getByLabel("Adres e-mail").fill(process.env.TEST_ADMIN_EMAIL);
  await page.getByLabel("Hasło").fill(process.env.TEST_ADMIN_PASSWORD);
  await page.getByRole("button", { name: "Zaloguj się" }).click();
  await page.getByRole("heading", { name: "Pulpit", exact: true }).waitFor();
  await page.goto(base + "/admin/seo");
  const indexing = page.getByLabel("Globalne indeksowanie");
  const count = page.locator("[data-sitemap-count]");
  const enabledUrls = (await sitemap(page.request)).size;
  assert.equal(Number(await count.textContent()), enabledUrls);
  await indexing.selectOption("disabled");
  await pressAction("Zapisz indeksowanie", "Zapisano ustawienie indeksowania witryny.");
  try {
    assert.equal(Number(await count.textContent()), 0);
    assert.equal((await sitemap(page.request)).size, 0);
    const robots = await status(page, "/robots.txt", 200);
    assert.match(await robots.text(), /^Disallow: \/$/m);
    const home = await status(page, "/", 200);
    assert.equal(home.headers()["x-robots-tag"], "noindex, nofollow");
    assert.match(await home.text(), /name="robots" content="noindex,nofollow"/);
  } finally {
    await indexing.selectOption("enabled");
    await pressAction("Zapisz indeksowanie", "Zapisano ustawienie indeksowania witryny.");
  }
  assert.equal(Number(await count.textContent()), enabledUrls);
  assert.equal((await sitemap(page.request)).size, enabledUrls);
  assert.equal((await status(page, "/", 200)).headers()["x-robots-tag"], undefined);
  assert.equal((await status(page, "/admin/seo", 200)).headers()["x-robots-tag"], "noindex, nofollow");
  await page.goto(base + "/admin/tresci?rodzaj=aktualnosci");
  await page.getByLabel("Adres wpisu").fill(testSlug);
  await page.getByLabel("Tytuł", { exact: true }).fill("Poradnik kontrolny");
  await page.getByLabel("Wprowadzenie").fill("Opis pokazujący niezależną wersję roboczą.");
  await editor().locator("textarea[name=detail]")
    .fill("## Plan prac\n\nTreść widoczna po publikacji. [Błędny adres](/nieistniejacy-adres)");
  await page.getByLabel("Tytuł SEO").fill("Tytuł testowy w Google");
  assert.equal(await editor().locator("[data-result-title]").textContent(), "Tytuł testowy w Google");
  await pressAction("Zapisz szkic", "Zapisano wersję roboczą.");
  await status(page, paths.article, 404);
  assert.ok(!(await sitemap(page.request)).has(paths.article));
  const preview = await status(page, "/admin/podglad?rodzaj=aktualnosci&wpis=" + testSlug, 200);
  assert.equal(preview.headers()["x-robots-tag"], "noindex, nofollow");
  assert.match(await preview.text(), /<h2>Plan prac<\/h2>/);
  await page.getByLabel("Tytuł do udostępniania").fill("Społecznościowy tytuł");
  await page.getByLabel("Opis do udostępniania").fill("Społecznościowy opis");
  await pressAction("Zapisz i opublikuj", "Zapisano treść i opublikowano stronę.");
  const baseline = (await sitemap(page.request)).get(paths.article);
  assert.ok(baseline);
  const publicPage = await status(page, paths.article, 200);
  assert.match(await publicPage.text(), /<meta property="og:title" content="Społecznościowy tytuł">/);
  assert.match(await publicPage.text(), /"@type":"Article"/);
  await page.getByLabel("Tytuł SEO").fill("Nowa wersja SEO");
  await page.getByRole("combobox", { name: "Indeksowanie" }).selectOption("noindex");
  await pressAction("Zapisz szkic", "Zapisano wersję roboczą.");
  assert.equal((await sitemap(page.request)).get(paths.article), baseline);
  assert.match(await (await status(page, paths.article, 200)).text(), /<title>Tytuł testowy w Google<\/title>/);
  await pressAction("Zapisz i opublikuj", "Zapisano treść i opublikowano stronę.");
  assert.equal((await status(page, paths.article, 200)).headers()["x-robots-tag"], "noindex");
  assert.ok(!(await sitemap(page.request)).has(paths.article));
  await page.getByRole("combobox", { name: "Indeksowanie" }).selectOption("index");
  await page.getByLabel("Canonical URL").fill("/aktualnosci");
  await pressAction("Zapisz i opublikuj", "Zapisano treść i opublikowano stronę.");
  assert.ok(!(await sitemap(page.request)).has(paths.article));
  assert.ok((await (await status(page, paths.article, 200)).text()).includes('rel="canonical" href="' + base + '/aktualnosci"'));
  await new Promise(resolve => setTimeout(resolve, 1100));
  await page.getByLabel("Canonical URL").fill("");
  await pressAction("Zapisz i opublikuj", "Zapisano treść i opublikowano stronę.");
  assert.notEqual((await sitemap(page.request)).get(paths.article), baseline);
  await page.goto(base + "/admin/seo");
  await page.getByText("Niedziałający link wewnętrzny", { exact: true }).first().waitFor();
  await page.getByLabel("Stary adres").fill(paths.old);
  await page.getByLabel("Adres docelowy").fill(paths.article);
  await pressAction("Zapisz przekierowanie", "Zapisano przekierowania.");
  await status(page, paths.old, 301, paths.article);
  await page.getByLabel("Stary adres").fill("/kolejny-adres");
  await page.getByLabel("Adres docelowy").fill(paths.old);
  await page.getByRole("button", { name: "Zapisz przekierowanie" }).click();
  await page.getByRole("alert").getByText(/Cel musi prowadzić bezpośrednio/).waitFor();
  await page.goto(base + "/admin/tresci?rodzaj=aktualnosci&wpis=" + testSlug);
  await pressAction("Ukryj (404)", "Ukryto stronę publiczną (404).");
  await status(page, paths.article, 404);
  assert.ok(!(await sitemap(page.request)).has(paths.article));
  await page.goto(base + "/admin/seo");
  await page.getByText("Cel 301 jest nieosiągalny").waitFor();
  await page.goto(base + "/admin/tresci?rodzaj=aktualnosci&wpis=" + testSlug);
  await pressAction("Wycofaj (410)", "Wycofano stronę publiczną (410).");
  await status(page, paths.article, 410);
  assert.ok(!(await sitemap(page.request)).has(paths.article));
  await page.goto(base + "/admin/seo");
  await page.getByLabel("Stary adres").fill(paths.article);
  await page.getByLabel("Adres docelowy").fill("/aktualnosci");
  await pressAction("Zapisz przekierowanie", "Zapisano przekierowania.");
  await status(page, paths.article, 301, "/aktualnosci");
  await status(page, paths.old, 301, "/aktualnosci");
  for (const source of [paths.old, paths.article]) {
    const row = page.getByRole("row").filter({ has: page.getByRole("cell", { name: source, exact: true }).first() })
      .filter({ has: page.getByRole("button", { name: "Usuń 301" }) });
    await row.getByRole("button", { name: "Usuń 301" }).first().click();
  }
  await status(page, paths.article, 410);
  await page.goto(base + "/admin/tresci?rodzaj=lokalnie");
  await page.getByLabel("Adres wpisu").fill(testSlug);
  await page.getByLabel("Tytuł", { exact: true }).fill("Lokalizacja testowa");
  await page.getByLabel("Wprowadzenie").fill("Test dwukierunkowego powiązania.");
  await editor().locator("textarea[name=detail]").fill("Treść testowa unikalna dla lokalizacji.");
  await page.getByRole("combobox", { name: "Usługa w tej lokalizacji" }).selectOption("utrzymanie-czystosci");
  await pressAction("Zapisz i opublikuj", "Zapisano treść i opublikowano stronę.");
  const newLocation = "/lokalnie/" + testSlug;
  const service = "/uslugi/utrzymanie-czystosci";
  assert.ok((await (await status(page, newLocation, 200)).text()).includes('href="' + service + '"'));
  assert.ok((await (await status(page, service, 200)).text()).includes('href="' + newLocation + '"'));
  await pressAction("Wycofaj (410)", "Wycofano stronę publiczną (410).");
  assert.ok(!(await (await status(page, service, 200)).text()).includes('href="' + newLocation + '"'));
  await page.goto(base + "/admin/ustawienia");
  await page.getByLabel("Identyfikator GA4").fill("G-CMSTEST01");
  await page.getByLabel("Token weryfikacyjny Search Console").fill("verification-cms-test");
  await page.getByLabel("Telefon", { exact: true }).fill("+48 500 000 000");
  await page.getByLabel("Publiczny adres e-mail").fill("cms-qa@example.test");
  await pressAction("Zapisz ustawienia", "Zapisano ustawienia.");
  await page.close();
  console.log("CMS: szkic, podgląd prywatny, publikacja, SEO, sitemap, 301, 404, 410 i raport");
}

async function analytics(browser) {
  const page = await browser.newPage();
  let requests = 0;
  await page.route("https://www.googletagmanager.com/**", route => {
    requests++;
    return route.fulfill({ contentType: "application/javascript", body: "" });
  });
  await page.route("tel:**", route => route.abort());
  await page.route("mailto:**", route => route.abort());
  await page.goto(base + "/kontakt", { waitUntil: "networkidle" });
  assert.equal(await page.locator('meta[name="google-site-verification"]').getAttribute("content"), "verification-cms-test");
  assert.equal(requests, 0);
  await page.getByRole("button", { name: "Tylko niezbędne" }).click();
  assert.equal(requests, 0);
  await page.getByRole("button", { name: "Ustawienia cookie" }).click();
  await Promise.all([page.waitForRequest("https://www.googletagmanager.com/**"), page.getByRole("button", { name: "Zgadzam się na analitykę" }).click()]);
  await page.locator(".contact-list a[data-contact]").evaluateAll(anchors => {
    for (const anchor of anchors) {
      anchor.addEventListener("click", event => event.preventDefault(), { once: true });
      anchor.click();
    }
  });
  assert.deepEqual(await page.evaluate(() => window.dataLayer.filter(args => args[1] === "contact_click").map(args => args[2].method)), ["phone", "email"]);
  await page.goto(base + paths.form);
  await page.getByLabel("Imię i nazwisko").fill("Kontrola CMS");
  await page.getByLabel("Numer telefonu").fill("500 000 000");
  await page.getByLabel("Adres e-mail").fill("cms-qa@example.test");
  await page.getByLabel("Miejscowość").fill("Łomża");
  await page.getByLabel("Utrzymanie czystości", { exact: true }).check();
  await page.getByLabel("Opis zamówienia").fill("Zapytanie w bazie testowej.");
  await page.getByLabel("Potwierdzam zapoznanie się").check();
  await page.getByRole("button", { name: "Wyślij zapytanie" }).click();
  await page.locator("[data-inquiry-sent]").waitFor();
  await page.waitForFunction(() => window.dataLayer?.some(args => args[1] === "generate_lead"));
  await page.getByRole("button", { name: "Ustawienia cookie" }).click();
  await page.getByRole("button", { name: "Tylko niezbędne" }).click();
  assert.equal(await page.evaluate(() => window["ga-disable-G-CMSTEST01"]), true);
  await page.getByRole("button", { name: "Ustawienia cookie" }).click();
  await page.getByRole("button", { name: "Zgadzam się na analitykę" }).click();
  assert.equal(await page.evaluate(() => window.dataLayer.filter(args => args[1] === "generate_lead").length), 1);
  await page.close();
  console.log("GSC: metatag. GA4: zgoda, wycofanie, formularz, telefon i e-mail.");
}

(async () => {
  const browser = await chromium.launch({
    executablePath: process.env.TEST_CHROMIUM,
    args: process.env.TEST_CHROMIUM_NO_SANDBOX === "1" ? ["--no-sandbox"] : [],
  });
  try {
    await crawl(browser);
    if (!process.argv.includes("--crawl")) {
      assert.ok(process.env.TEST_ADMIN_EMAIL && process.env.TEST_ADMIN_PASSWORD, "Potrzebne jest konto w odrębnej bazie testowej.");
      await workflow(browser);
      await analytics(browser);
    }
  } finally {
    await browser.close();
  }
})().catch(error => {
  console.error(error);
  process.exitCode = 1;
});
