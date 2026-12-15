const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const path = require('node:path');
const { chromium } = require('playwright');
const axe = require.resolve('axe-core');

const base = process.env.TEST_URL ?? 'http://127.0.0.1:3000';
const email = process.env.TEST_ADMIN_EMAIL;
const password = process.env.TEST_ADMIN_PASSWORD;
const output = process.env.TEST_SCREENSHOTS ?? '/tmp/noventis-qa';
const chromiumArgs = process.env.TEST_CHROMIUM_NO_SANDBOX === '1' ? ['--no-sandbox'] : [];
const sizes = [[1920, 1080], [1536, 1024], [1440, 900], [768, 1024], [390, 844]];

async function audit(page) {
    await page.addScriptTag({path: axe});
    const result = await page.evaluate(() => window.axe.run({
        runOnly: {type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']},
    }));
    assert.deepEqual(result.violations.map(issue => [issue.id, issue.nodes.map(node => node.target)]), []);
}

async function visuals(browser) {
    await fs.mkdir(output, {recursive: true});
    for (const [width, height] of sizes) {
        const page = await browser.newPage({viewport: {width, height}, deviceScaleFactor: 1, bypassCSP: true});
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        const response = await page.goto(base + '/', {waitUntil: 'networkidle'});
        assert.equal(response.status(), 200);
        await page.evaluate(async () => {
            await document.fonts.ready;
            for (const image of document.images) image.loading = 'eager';
            await Promise.all([...document.images].filter(image => image.getClientRects().length).map(image => image.decode()));
        });
        assert.equal(await page.locator('h1').count(), 1);
        assert.equal(await page.evaluate(() => document.documentElement.scrollWidth), width);
        assert.deepEqual(errors, []);
        await page.screenshot({path: path.join(output, 'home-' + width + 'x' + height + '.png'), animations: 'disabled'});
        console.log('Widok', width, height, await page.locator('.hero,.home-services,.benefits,.home-audience,.callout')
            .evaluateAll(nodes => nodes.map(node => Math.round(node.getBoundingClientRect().bottom))));
        if (width === 1536 || width === 390) await audit(page);
        if (width === 390) {
            await page.getByRole('button', {name: 'Ustawienia cookie'}).click();
            await page.getByRole('dialog', {name: 'Ustawienia plików cookie'}).waitFor();
            await page.getByRole('button', {name: 'Tylko niezbędne'}).click();
            assert.equal(await page.evaluate(() => localStorage.getItem('noventis_analytics')), 'no');
            await page.getByRole('button', {name: 'Menu'}).focus();
            await page.keyboard.press('Enter');
            await page.getByRole('button', {name: 'Usługi', exact: true}).click();
            await page.getByRole('link', {name: 'Monitoring i bezpieczeństwo', exact: true}).first().click();
            await page.getByRole('heading', {name: 'Monitoring i bezpieczeństwo', exact: true}).waitFor();
            assert.equal(await page.getByLabel('Monitoring i bezpieczeństwo', {exact: true}).isChecked(), true);
        }
        await page.close();
    }
}

async function routes(page) {
    const sitemap = await page.request.get(base + '/sitemap.xml');
    assert.equal(sitemap.status(), 200);
    const paths = [...(await sitemap.text()).matchAll(/<loc>[^<]+?<\/loc>/g)]
        .map(([loc]) => new URL(loc.slice(5, -6)).pathname);
    assert.ok(paths.length >= 35, 'Sitemap includes public detail pages');
    for (const url of paths) {
        const response = await page.request.get(base + url);
        assert.equal(response.status(), 200, url);
        assert.match(await response.text(), /<h1(?:\s|>)/, url);
    }
    const missing = await page.goto(base + '/brak-tej-podstrony');
    assert.equal(missing.status(), 404);
    await page.getByRole('heading', {name: 'Nie znaleziono strony'}).waitFor();
    assert.match(await (await page.request.get(base + '/robots.txt')).text(), /Disallow: \/admin/);
    for (const restricted of ['/.env', '/migrations/001_initial.sql', '/storage/private', '/vendor/autoload.php']) {
        assert.equal((await page.request.get(base + restricted)).status(), 404, restricted);
    }
    console.log(paths.length + ' tras publicznych, sitemap, robots, 404 i izolacja plików');
}

async function workflow(browser) {
    assert.ok(email && password, 'Use an isolated test database and set TEST_ADMIN_EMAIL and TEST_ADMIN_PASSWORD');
    const page = await browser.newPage({bypassCSP: true});
    page.setDefaultTimeout(10000);
    await routes(page);
    const anonymous = await page.request.get(base + '/admin/eksport.csv', {maxRedirects: 0});
    assert.equal(anonymous.status(), 303);
    const csrfDenied = await page.request.post(base + '/zapytanie', {form: {email: 'qa@example.test'}});
    assert.equal(csrfDenied.status(), 403);
    await page.goto(base + '/wycena');
    await audit(page);
    const form = page.locator('#formularz form');
    await form.getByLabel('Imię i nazwisko').fill('Kontrola NOVENTIS');
    await form.getByLabel('Nazwa firmy').fill('=Kontrola formatu CSV');
    await form.getByLabel('Numer telefonu').fill('+48 500 000 000');
    await form.getByLabel('Adres e-mail').fill('qa@example.test');
    await form.getByLabel('Miejscowość').fill('Łomża');
    await form.getByLabel('Monitoring i bezpieczeństwo', {exact: true}).check();
    await form.getByLabel('Utrzymanie czystości', {exact: true}).check();
    await form.getByLabel('Opis zamówienia').fill('Kontrola zapisu <b>formatowania</b> i dokumentacji.');
    await form.getByLabel('Potwierdzam zapoznanie się').check();
    const upload = form.getByLabel('Zdjęcia lub dokumentacja');
    await upload.setInputFiles({name: 'niedozwolony.pdf', mimeType: 'application/pdf', buffer: Buffer.from('Zwykły tekst')});
    await form.getByRole('button', {name: 'Wyślij zapytanie'}).click();
    await page.getByRole('alert').getByText(/Dozwolone są wyłącznie/).waitFor();
    const photo = await fs.readFile(path.join(__dirname, '../public/assets/clean.webp'));
    const pdf = await page.pdf({format: 'A4'});
    await upload.setInputFiles([
        {name: 'zdjecie.webp', mimeType: 'image/webp', buffer: photo},
        {name: 'dokumentacja.pdf', mimeType: 'application/pdf', buffer: pdf},
    ]);
    await form.getByRole('button', {name: 'Wyślij zapytanie'}).click();
    const confirmation = await page.getByRole('status').textContent();
    const lead = confirmation.match(/nr (\d+)/)?.[1];
    assert.ok(lead);
    await page.goto(base + '/wycena?rozmowa=1');
    await page.getByLabel('Imię i nazwisko').fill('Kontrola rozmowy');
    await page.getByLabel('Numer telefonu').fill('500 000 000');
    await page.getByLabel('Adres e-mail').fill('qa@example.test');
    await page.getByLabel('Miejscowość').fill('Łomża');
    await page.getByLabel('Potwierdzam zapoznanie się').check();
    await page.getByRole('button', {name: 'Zamów rozmowę'}).click();
    await page.getByRole('status').waitFor();
    await page.goto(base + '/admin');
    await page.getByLabel('Adres e-mail').fill(email);
    await page.getByLabel('Hasło').fill(password + '-bledne');
    await page.getByRole('button', {name: 'Zaloguj się'}).click();
    await page.getByRole('alert').getByText(/Nieprawidłowy/).waitFor();
    await page.getByLabel('Adres e-mail').fill(email);
    await page.getByLabel('Hasło').fill(password);
    await page.getByRole('button', {name: 'Zaloguj się'}).click();
    await page.getByRole('heading', {name: 'Pulpit'}).waitFor();
    await audit(page);
    await page.goto(base + '/admin/zapytania/' + lead);
    await page.getByText('Kontrola zapisu <b>formatowania</b> i dokumentacji.', {exact: true}).waitFor();
    assert.equal(await page.locator('.lead-data dd b').count(), 0);
    const attachment = page.getByRole('link', {name: 'dokumentacja.pdf'});
    const privateUrl = await attachment.getAttribute('href');
    const download = await page.request.get(base + privateUrl);
    assert.equal(download.status(), 200);
    assert.match(download.headers()['content-disposition'], /^attachment;/);
    assert.equal((await page.request.get(base + privateUrl.replace('/admin/zalaczniki/', '/media/'))).status(), 404);
    const guest = await browser.newPage();
    assert.equal((await guest.request.get(base + privateUrl, {maxRedirects: 0})).status(), 303);
    await guest.close();
    await page.getByLabel('Status', {exact: true}).selectOption('contacted');
    await page.getByLabel('Notatka z kontaktu').fill('Potwierdzono warunki wizji lokalnej.');
    await page.getByRole('button', {name: 'Zapisz', exact: true}).click();
    await page.getByText('Potwierdzono warunki wizji lokalnej.').waitFor();
    const csv = await page.request.get(base + '/admin/eksport.csv');
    assert.equal(csv.status(), 200);
    assert.ok((await csv.text()).includes("'=Kontrola formatu CSV"));
    await page.goto(base + '/admin/media');
    await page.getByLabel('Plik JPG').setInputFiles({name: 'kontrola.webp', mimeType: 'image/webp', buffer: photo});
    await page.getByLabel('Opis zdjęcia').fill('Zdjęcie próbne');
    await page.getByRole('button', {name: 'Prześlij zdjęcie'}).click();
    await page.getByRole('img', {name: 'Zdjęcie próbne'}).waitFor();
    const projectSlug = 'kontrola-projektu-' + Date.now().toString(36);
    await page.goto(base + '/admin/tresci?rodzaj=realizacje');
    await page.getByLabel('Adres wpisu').fill(projectSlug);
    await page.getByLabel('Tytuł', {exact: true}).fill('Wpis testowy');
    await page.getByLabel('Wprowadzenie').fill('Kontrola publikacji w bazie testowej.');
    await page.getByLabel('Treść', {exact: true}).fill('Wpis do weryfikacji publikacji.');
    await page.getByLabel('Kategoria', {exact: true}).selectOption('utrzymanie-czystosci');
    await page.getByLabel('Zdjęcie', {exact: true}).selectOption({label: 'Zdjęcie próbne'});
    await page.getByLabel('Miejscowość realizacji').fill('Łomża');
    await page.getByLabel('Data realizacji').fill('2026-07-12');
    await page.getByLabel('Zdjęcie przed pracami').selectOption({label: 'Zdjęcie próbne'});
    await page.getByLabel('Galeria zdjęć').selectOption([{label: 'Zdjęcie próbne'}]);
    await page.getByLabel('Tytuł SEO').fill('Weryfikacja metadanych');
    await page.getByRole('button', {name: 'Zapisz i opublikuj'}).click();
    await page.getByRole('status').getByText('Zapisano treść i opublikowano stronę.').waitFor();
    await page.goto(base + '/realizacje?kategoria=utrzymanie-czystosci');
    await page.getByRole('link', {name: 'Wpis testowy', exact: true}).click();
    assert.equal(await page.title(), 'Weryfikacja metadanych');
    await page.getByRole('heading', {name: 'Przed i po realizacji'}).waitFor();
    await page.getByRole('heading', {name: 'Galeria realizacji'}).waitFor();
    assert.equal(await page.locator('time[datetime="2026-07-12"]').count(), 1);
    await page.goto(base + '/admin/tresci?rodzaj=realizacje&wpis=' + projectSlug);
    await page.getByLabel('Zdjęcie', {exact: true}).selectOption('');
    await page.getByLabel('Zdjęcie przed pracami').selectOption('');
    await page.getByLabel('Galeria zdjęć').selectOption([]);
    await page.getByRole('button', {name: 'Zapisz i opublikuj'}).click();
    await page.getByRole('status').getByText('Zapisano treść i opublikowano stronę.').waitFor();
    await page.getByRole('button', {name: 'Wycofaj (410)'}).click();
    await page.getByRole('status').getByText('Wycofano stronę publiczną (410).').waitFor();
    assert.equal((await page.request.get(base + '/realizacje/' + projectSlug)).status(), 410);
    await page.goto(base + '/admin/media');
    await page.getByRole('button', {name: 'Usuń', exact: true}).first().click();
    await page.getByRole('status').getByText('Zapisano zmianę w bibliotece.').waitFor();
    await page.goto(base + '/admin/ustawienia');
    await page.getByLabel('Telefon', {exact: true}).fill('+48 500 000 000');
    await page.getByLabel('Publiczny adres e-mail').fill('qa@example.test');
    await page.getByLabel('Serwer SMTP').fill('smtp.example.test');
    await page.getByRole('button', {name: 'Zapisz ustawienia'}).click();
    await page.getByRole('status').getByText('Zapisano ustawienia.').waitFor();
    await page.goto(base + '/kontakt');
    assert.equal(await page.locator('.contact-list a[href="tel:+48500000000"]').count(), 1);
    assert.equal(await page.locator('.contact-list a[href="mailto:qa@example.test"]').count(), 1);
    await page.goto(base + '/admin/ustawienia');
    await page.getByLabel('Telefon', {exact: true}).fill('');
    await page.getByLabel('Publiczny adres e-mail').fill('');
    await page.getByLabel('Serwer SMTP').fill('');
    await page.getByRole('button', {name: 'Zapisz ustawienia'}).click();
    await page.getByRole('status').getByText('Zapisano ustawienia.').waitFor();
    await page.goto(base + '/admin/rejestr');
    await page.getByText('Eksport zapytań do CSV', {exact: true}).first().waitFor();
    await page.getByRole('button', {name: 'Wyloguj się'}).click();
    await page.getByRole('heading', {name: 'Logowanie administratora'}).waitFor();
    console.log('Formularz, rozmowa, zapis, pliki, CSRF, sesja, walidacja, historia, CSV, realizacje, zdjęcia, SEO i rejestr');
    await page.close();
}

(async () => {
    const browser = await chromium.launch({executablePath: process.env.TEST_CHROMIUM, args: chromiumArgs});
    try {
        if (process.argv.includes('--visual') || !process.argv.includes('--functional')) await visuals(browser);
        if (!process.argv.includes('--visual')) await workflow(browser);
    } finally {
        await browser.close();
    }
})().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
