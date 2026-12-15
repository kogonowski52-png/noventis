const assert = require('node:assert/strict');
const path = require('node:path');
const { chromium } = require('playwright');

const base = process.env.TEST_URL ?? 'http://127.0.0.1:3000';
const email = process.env.TEST_ADMIN_EMAIL;
const password = process.env.TEST_ADMIN_PASSWORD;

async function testInstitution(page) {
    const response = await page.goto(base + '/dla-instytucji');
    assert.equal(response.status(), 200);
    await page.getByRole('heading', {name: 'Centrum zapytań ofertowych'}).waitFor();
    const catalogue = await page.request.get(base + '/assets/noventis24-katalog-uslug.pdf');
    assert.equal(catalogue.status(), 200);
    assert.match(catalogue.headers()['content-type'], /^application\/pdf/);

    const institution = 'Instytucja testowa ' + Date.now().toString(36);
    const form = page.locator('#formularz form');
    await form.getByLabel('Imię i nazwisko').fill('Koordynator testów');
    await form.getByLabel('Nazwa firmy lub instytucji').fill(institution);
    await form.getByLabel('Numer telefonu').fill('555 000 321');
    await form.getByLabel('Adres e-mail').fill('klient@example.test');
    await form.getByLabel('Miejscowość').fill('Łomża');
    await form.getByLabel('Cel zapytania').selectOption('procedure');
    await form.getByLabel('Numer postępowania').fill('TEST/2026/01');
    await form.getByLabel('Termin składania ofert').fill('2027-01-20T12:15');
    await form.getByLabel('Adres ogłoszenia').fill('ftp://example.test/ogloszenie');
    await form.getByLabel('Opis zamówienia').fill('Kontrola obiegu dokumentacji i zapisów w bazie testowej.');
    await form.getByText('Potwierdzam zapoznanie się').click();
    await form.getByRole('button', {name: 'Wyślij zapytanie'}).click();
    await page.getByRole('alert').getByText('Podaj poprawny adres ogłoszenia w formacie HTTP lub HTTPS.').waitFor();
    await form.getByLabel('Adres ogłoszenia').fill('https://example.test/ogloszenie');
    await form.getByLabel('SWZ, OPZ').setInputFiles(path.join(__dirname, '../public/assets/noventis24-katalog-uslug.pdf'));
    await form.getByRole('button', {name: 'Wyślij zapytanie'}).click();
    const confirmation = page.getByRole('status').filter({hasText: 'zostało zapisane'});
    await confirmation.waitFor();
    const reference = (await confirmation.textContent()).match(/nr (\d+)/)[1];
    const recordsUrl = base + '/admin/zapytania/' + reference;
    assert.equal((await page.request.get(recordsUrl, {maxRedirects: 0})).status(), 303);

    await page.goto(base + '/admin');
    await page.getByLabel('Adres e-mail').fill(email);
    await page.getByLabel('Hasło').fill(password);
    await page.getByRole('button', {name: 'Zaloguj się'}).click();
    await page.getByRole('heading', {name: 'Pulpit'}).waitFor();
    await page.goto(recordsUrl);
    await page.getByText('TEST/2026/01', {exact: true}).waitFor();
    await page.getByText(institution, {exact: true}).waitFor();
    await page.getByText('2027-01-20 12:15', {exact: true}).waitFor();
    await page.getByText('https://example.test/ogloszenie', {exact: true}).waitFor();
    const attachment = page.getByRole('link', {name: 'noventis24-katalog-uslug.pdf'});
    const privatePath = await attachment.getAttribute('href');
    const download = await page.request.get(base + privatePath);
    assert.match(download.headers()['content-disposition'], /^attachment/);
    assert.equal((await page.request.get(base + privatePath.replace('/admin/zalaczniki/', '/media/'))).status(), 404);
    const csv = await page.request.get(base + '/admin/eksport.csv');
    assert.match(await csv.text(), /TEST\/2026\/01/);
    console.log('Instytucje: walidacja adresu, termin, zapis zapytania #' + reference + ', załącznik prywatny, panel i CSV');
}

(async () => {
    assert.ok(email && password, 'Ustaw konto osobnej bazy testowej.');
    const browser = await chromium.launch({executablePath: process.env.TEST_CHROMIUM});
    try {
        const page = await browser.newPage({ignoreHTTPSErrors: process.env.TEST_LOCAL_CERT === '1'});
        await page.addInitScript(() => localStorage.setItem('noventis_analytics', 'no'));
        await testInstitution(page);
    } finally {
        await browser.close();
    }
})().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
