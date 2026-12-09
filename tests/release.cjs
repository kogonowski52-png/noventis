const assert = require("node:assert/strict");
const fs = require("node:fs/promises");
const path = require("node:path");
const { execFileSync } = require("node:child_process");
const { chromium, request } = require("playwright");

const base = process.env.TEST_URL ?? "http://127.0.0.1:3010";
const stage = process.env.TEST_STAGING_URL;
const email = process.env.TEST_ADMIN_EMAIL;
const password = process.env.TEST_ADMIN_PASSWORD;

async function login(page) {
  await page.goto(base + "/admin", { waitUntil: "domcontentloaded" });
  await page.getByLabel("Adres e-mail").fill(email);
  await page.getByLabel("Hasło").fill(password);
  await page.getByRole("button", { name: "Zaloguj się" }).click();
  await page.getByRole("heading", { name: "Pulpit", exact: true }).waitFor();
}

async function screenshots(page) {
  const folder = process.env.TEST_SCREENSHOTS ?? "/tmp/noventis-release-shots";
  await fs.mkdir(folder, { recursive: true });
  const slug = "makieta-zrzut-" + Date.now().toString(36);
  const edit = base + "/admin/tresci?rodzaj=realizacje";
  await page.goto(edit);
  await page.getByLabel("Adres wpisu").fill(slug);
  await page.getByLabel("Tytuł", { exact: true }).fill("Podgląd szablonu realizacji");
  await page.getByLabel("Wprowadzenie").fill("Wersja robocza do sprawdzenia układu strony.");
  await page.locator("textarea[name=detail]").fill("Sekcja na opis rzeczywistej realizacji, jej zakres i warunki odbioru. Na potrzeby audytu pokazano wyłącznie układ szablonu.");
  await page.getByRole("combobox", { name: "Kategoria" }).selectOption("utrzymanie-czystosci");
  await page.getByRole("button", { name: "Zapisz szkic" }).click();
  await page.getByRole("status").getByText("Zapisano wersję roboczą.").waitFor();
  const routes = {
    glowna: "/",
    uslugi: "/uslugi",
    usluga: "/uslugi/utrzymanie-czystosci",
    branze: "/dla-kogo",
    branza: "/dla-kogo/magazyny-i-logistyka",
    obszar: "/lokalnie",
    lokalizacja: "/lokalnie/obsluga-nieruchomosci-zambrow",
    aktualnosci: "/aktualnosci",
    poradnik: "/aktualnosci/koszty-sprzatania-wspolnoty",
    realizacje: "/realizacje",
    "realizacja-szkic": "/admin/podglad?rodzaj=realizacje&wpis=" + slug,
    "o-nas": "/o-nas",
    kontakt: "/kontakt",
    wycena: "/wycena",
    prywatnosc: "/polityka-prywatnosci",
    cookies: "/cookies",
    "404": "/niedostepny-adres-audytu",
  };
  assert.equal((await page.request.get(base + "/realizacje/" + slug)).status(), 404);
  for (const [device, width, height] of [["mobile", 390, 844], ["desktop", 1536, 1024]]) {
    await page.setViewportSize({ width, height });
    for (const [name, route] of Object.entries(routes)) {
      const response = await page.goto(base + route, { waitUntil: "networkidle" });
      assert.equal(response.status(), name === "404" ? 404 : 200, route);
      assert.equal(await page.evaluate(() => document.documentElement.scrollWidth), width, route);
      await page.evaluate(async () => {
        await document.fonts.ready;
        for (const img of document.images) img.loading = "eager";
        await Promise.all([...document.images].filter(img => img.getClientRects().length).map(img => img.decode()));
      });
      await page.screenshot({path: path.join(folder, name + "-" + device + ".png"), fullPage: true, animations: "disabled"});
    }
  }
  await page.goto(edit + "&wpis=" + slug);
  await page.getByRole("button", { name: "Odrzuć szkic" }).click();
  await page.getByRole("status").getByText("Odrzucono wersję roboczą.").waitFor();
  console.log(Object.keys(routes).length * 2 + " pełnostronicowe zrzuty, w tym prywatny szkic szablonu realizacji");
}

async function security(browser, page) {
  const anonymous = await request.newContext();
  try {
    for (const protectedPath of ["/.env", "/.env.example", "/.git/HEAD", "/.user.ini", "/app/bootstrap.php", "/bin/install.php",
      "/migrations/001_initial.sql", "/storage/private", "/vendor/autoload.php", "/composer.json"]) {
      assert.equal((await anonymous.get(base + protectedPath, { maxRedirects: 0 })).status(), 404, protectedPath);
    }
    for (const adminPath of ["/admin/seo", "/admin/tresci", "/admin/eksport.csv", "/admin/podglad", "/admin/zalaczniki/" + "a".repeat(32)]) {
      assert.equal((await anonymous.get(base + adminPath, { maxRedirects: 0 })).status(), 303, adminPath);
    }
    const home = await anonymous.get(base + "/");
    assert.match(home.headers()["content-security-policy"], /frame-ancestors 'none'/);
    assert.equal(home.headers()["x-content-type-options"], "nosniff");
    assert.match(home.headers()["strict-transport-security"], /max-age=/);
    if (stage) {
      const preview = await anonymous.get(stage + "/");
      assert.equal(preview.headers()["x-robots-tag"], "noindex, nofollow");
      assert.match(await (await anonymous.get(stage + "/robots.txt")).text(), /Disallow: \/\s*$/);
      assert.doesNotMatch(await (await anonymous.get(stage + "/sitemap.xml")).text(), /<loc>/);
    }
    assert.equal((await page.request.post(base + "/zapytanie", { form: { csrf: "invalid" } })).status(), 403);
    assert.equal((await page.request.post(base + "/admin/seo", { form: { csrf: "invalid" } })).status(), 403);
    await logout(page);
    await page.goto(base + "/admin");
    const freshToken = (await page.context().cookies()).find(cookie => cookie.name === "noventis_session");
    assert.ok(freshToken.httpOnly && freshToken.secure && freshToken.sameSite === "Lax");
    await login(page);
    const authenticated = (await page.context().cookies()).find(cookie => cookie.name === "noventis_session");
    assert.notEqual(freshToken.value, authenticated.value);
    const stale = await browser.newContext();
    await stale.addCookies([freshToken]);
    assert.equal((await stale.request.get(base + "/admin/seo", { maxRedirects: 0 })).status(), 303);
    await stale.close();
    if (process.env.TEST_PHP) {
      execFileSync(process.env.TEST_PHP, ["-r", "session_id($argv[1]); session_start(); $_SESSION['signed_in_at'] = time() - 28801; session_write_close();", authenticated.value]);
      assert.equal((await page.request.get(base + "/admin/seo", { maxRedirects: 0 })).status(), 303);
      await login(page);
    }
    await page.goto(base + "/admin/seo");
    const report = page.getByRole("region", { name: "Kompletność SEO wszystkich podstron" });
    assert.ok(await report.getByRole("row").count() >= 47);
    assert.equal(await report.getByText("Kompletne (5/5)", { exact: true }).count(), await report.getByRole("row").count() - 1);

    await page.goto(base + "/wycena");
    const csrf = await page.locator('input[name="csrf"]').inputValue();
    const invalid = await page.request.post(base + "/zapytanie", { form: { csrf, website: "Pole testowe" }, maxRedirects: 0 });
    assert.equal(invalid.status(), 400);
    let response;
    for (let attempt = 0; attempt < 16; attempt++) {
      response = await page.request.post(base + "/zapytanie", { form: { csrf, website: "Pole testowe" }, maxRedirects: 0 });
      if (response.status() === 429) break;
      assert.equal(response.status(), 400);
    }
    assert.equal(response.status(), 429);
    assert.ok(response.headers()["retry-after"]);
    const loggedIn = (await page.context().cookies()).find(cookie => cookie.name === "noventis_session");
    await logout(page);
    assert.ok(!(await page.context().cookies()).some(cookie => cookie.value === loggedIn.value));
    const loggedOut = await browser.newContext();
    await loggedOut.addCookies([loggedIn]);
    assert.equal((await loggedOut.request.get(base + "/admin/seo", { maxRedirects: 0 })).status(), 303);
    await loggedOut.close();

    await page.goto(base + "/admin");
    const loginCsrf = await page.locator('input[name="csrf"]').inputValue();
    for (let attempt = 0; attempt < 9; attempt++) {
      response = await page.request.post(base + "/admin/login", {
        form: { csrf: loginCsrf, email, password: "Błędne hasło testowe" }, maxRedirects: 0,
      });
      if (response.status() === 429) break;
      assert.equal(response.status(), 303);
    }
    assert.equal(response.status(), 429);
    assert.ok(response.headers()["retry-after"]);
    console.log("Bezpieczeństwo: izolacja plików, kontrola dostępu, nagłówki, CSRF, honeypot, limity, rotacja, wygaśnięcie i wylogowanie.");
  } finally {
    await anonymous.dispose();
  }
}

async function logout(page) {
  await page.goto(base + "/admin");
  await page.getByRole("button", { name: "Wyloguj się" }).click();
  await page.getByRole("heading", { name: "Logowanie administratora" }).waitFor();
}

(async () => {
  assert.ok(email && password, "Użyj odrębnej bazy i konta testowego.");
  const browser = await chromium.launch({
    executablePath: process.env.TEST_CHROMIUM,
    args: process.env.TEST_CHROMIUM_NO_SANDBOX === "1" ? ["--no-sandbox"] : [],
  });
  try {
    const page = await browser.newPage();
    page.setDefaultTimeout(7500);
    await login(page);
    if (process.argv.includes("--screenshots")) await screenshots(page);
    else await security(browser, page);
  } finally {
    await browser.close();
  }
})().catch(error => {
  console.error(error);
  process.exitCode = 1;
});
