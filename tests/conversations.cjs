const assert = require('node:assert/strict');
const fs = require('node:fs');
const { execFileSync } = require('node:child_process');
const { chromium } = require('playwright');

const base = process.env.TEST_URL;
const root = process.env.TEST_APP_ROOT;
const smtpLog = process.env.TEST_SMTP_LOG;
const register = '/admin/korespondencja/rozmowy';
const importPage = register + '/import';
const header = 'email;data_deklarowanej_rozmowy;status_deklaracji;osoba_lub_funkcja;zakres_deklarowany;notatka_z_rozmowy';

function php(code, ...args) {
    return execFileSync('php', [
        '-d', 'openssl.cafile=' + process.env.TEST_SMTP_CERT,
        '-r', 'require "app/bootstrap.php"; require "app/content.php"; ' + code, ...args,
    ], { cwd: root, encoding: 'utf8' }).trim();
}

function mail() {
    return fs.existsSync(smtpLog)
        ? fs.readFileSync(smtpLog, 'utf8').trim().split('\n').filter(Boolean).map(line => JSON.parse(line))
        : [];
}

function runWorker() {
    return execFileSync('php', ['-d', 'openssl.cafile=' + process.env.TEST_SMTP_CERT, 'bin/mail-queue.php'], { cwd: root, encoding: 'utf8' });
}

async function token(page, route) {
    assert.equal((await page.goto(base + route)).status(), 200, route);
    return page.locator('[name=csrf]').first().inputValue();
}

async function result(response, notice) {
    const body = await response.text();
    assert.equal(response.status(), 200);
    assert.ok(body.includes(notice), notice + ' — ' + body.match(/class="notice[^"]*"[^>]*>[^<]+/g));
    return body;
}

async function post(page, route, fields, notice) {
    const csrf = await token(page, route);
    const response = await page.request.post(base + route, { form: { csrf, ...fields } });
    await result(response, notice);
    return new URL(response.url()).pathname;
}

async function upload(page, records, notice = 'Podsumowanie importu', campaign = false) {
    const route = campaign ? '/admin/kampanie/zgody' : importPage;
    const csrf = await token(page, route);
    return result(await page.request.post(base + route, {
        multipart: {
            csrf, action: 'import', verified: 'yes',
            csv: { name: 'rejestr.csv', mimeType: 'text/csv', buffer: Buffer.from(records) },
        },
    }), notice);
}

async function review(page, path, decision, notice, more = {}) {
    await page.goto(base + path);
    const revision = await page.locator('[name=revision]').first().inputValue();
    return post(page, path, {
        action: 'verify', revision, decision, verified: 'yes', verified_scope: 'Utrzymanie zieleni',
        evidence: 'Fikcyjna dokumentacja QA 01', ...more,
    }, notice);
}

function conversation(email, status) {
    return php(
        'echo query("SELECT c.id FROM prospect_conversations c JOIN prospects p ON p.id = c.prospect_id WHERE p.email = ? AND c.declared_status = ?", array_slice($argv, 1))->fetchColumn();',
        email, status
    );
}

function recipient(email) {
    return php('echo query("SELECT id FROM prospects WHERE email = ?", [$argv[1]])->fetchColumn();', email);
}

function ticks(id) {
    return php('echo query("SELECT status FROM correspondence_messages WHERE id = ?", [$argv[1]])->fetchColumn();', id);
}

async function draft(page, recipientId, conversationId) {
    const path = '/admin/korespondencja/szkice';
    await page.goto(base + path + '?odbiorcy=' + recipientId + '&rozmowa=' + conversationId);
    await page.getByRole('heading', { name: 'Przygotuj jednorazową ofertę' }).waitFor();
    assert.equal(await page.getByLabel('Zakres usług').inputValue(), 'Utrzymanie zieleni');
    const form = page.locator('form').filter({ has: page.getByRole('button', { name: 'Zapisz indywidualne szkice' }) });
    await form.getByLabel('Planowana wysyłka').fill('2025-01-15T12:00');
    await form.getByRole('button', { name: 'Zapisz indywidualne szkice' }).click();
    await page.getByText('Zapisano indywidualne szkice.', { exact: false }).waitFor();
    return php('echo query("SELECT MAX(id) FROM correspondence_messages")->fetchColumn();');
}

async function approve(page, id, notice) {
    const path = '/admin/korespondencja/' + id;
    await page.goto(base + path);
    const revision = await page.locator('[name=revision]').first().inputValue();
    await post(page, path, { action: 'approve', revision, reviewed: 'yes' }, notice);
}

(async () => {
    assert.equal(process.env.TEST_CONVERSATIONS_ISOLATED, '1');
    assert.equal(new URL(base).hostname, '127.0.0.1');
    const topology = JSON.parse(php(`
        require "app/mail.php";
        echo json([query("SELECT DATABASE()")->fetchColumn(), smtpSetting("SMTP_HOST"), smtpSetting("SMTP_PORT"), smtpSetting("SMTP_TO")]);
    `));
    assert.match(topology[0], /^noventis_v23_test_[a-z0-9]+$/);
    assert.equal(topology[1], '127.0.0.1');
    assert.equal(topology[2], process.env.TEST_SMTP_PORT);
    assert.match(topology[3], /@example\.test$/);
    assert.equal(mail().length, 0);
    const browser = await chromium.launch({ executablePath: process.env.TEST_CHROMIUM });
    try {
        const page = await browser.newPage({ ignoreHTTPSErrors: true });
        page.setDefaultTimeout(9000);
        assert.equal((await page.request.get(base + register + '/eksport.csv', { maxRedirects: 0 })).status(), 303);
        await page.goto(base + '/admin');
        await page.getByLabel('Adres e-mail').fill(process.env.TEST_ADMIN_EMAIL);
        await page.getByLabel('Hasło').fill(process.env.TEST_ADMIN_PASSWORD);
        await page.getByRole('button', { name: 'Zaloguj się' }).click();
        await page.getByRole('heading', { name: 'Pulpit' }).waitFor();

        assert.match((await (await page.goto(base + register)).text()), /wymaga migracji 007/);
        const snapshot = `echo json([
            query("SELECT * FROM prospects WHERE email = 'old-prospect@example.test'")->fetch(),
            query("SELECT * FROM email_campaigns ORDER BY id LIMIT 1")->fetch(),
            query("SELECT * FROM mail_scheduler")->fetch(),
            query("SELECT * FROM content WHERE slug = 'start'")->fetch(),
            query("SELECT * FROM leads ORDER BY id LIMIT 1")->fetch()
        ]);`;
        assert.equal(php('echo query("SELECT COUNT(*) FROM email_campaigns")->fetchColumn();'), '1');
        const before = php(snapshot);
        await post(page, '/admin/aktualizacja', { backup: 'yes' }, '007_conversation_register.sql');
        await post(page, '/admin/aktualizacja', { backup: 'yes' }, 'Baza jest aktualna.');
        assert.equal(php(snapshot), before);
        assert.equal((await page.request.post(base + importPage, { form: { action: 'import' } })).status(), 403);

        php(`
            $data = ["raz","kampania","korekta","cofnieta","blokada","stary-import"];
            foreach ($data as $slug) {
                query("INSERT INTO prospects (name, category, locality, distance_km, email, email_source, created_at, updated_at)
                VALUES (?, 'firma', 'Łomża', 0, ?, 'Fikcyjne QA', UTC_TIMESTAMP(), UTC_TIMESTAMP())", [$slug, $slug . "@example.test"]);
            }
            query("UPDATE prospects SET excluded_at = UTC_TIMESTAMP() WHERE email = 'blokada@example.test'");
        `);
        const day = '2025-01-15';
        const once = 'raz@example.test;' + day + ';Oferta raz;Sekretariat;"Zieleń; koszenie";"Kontakt QA\r\nDrugi wiersz ""notatki"""';
        const batch = [
            ...Array.from({ length: 1002 }, (_, index) => 'old-prospect@example.test;' + day + ';Wpis hurtowy ' + index + ';Sekretariat;Remont;Łączność'),
            once,
            once.replace('raz@', 'RAZ@'),
            'kampania@example.test;' + day + ';Kampania;Biuro;Pełny zakres;QA',
            'korekta@example.test;' + day + ';Przed korektą;Biuro;Stary zakres;QA',
            'cofnieta@example.test;' + day + ';Weryfikacja do cofnięcia;Biuro;Zieleń;QA',
            'blokada@example.test;' + day + ';Wykluczony;Biuro;Zieleń;QA',
            'old-prospect@example.test;' + day + ";Tekst literalny;Sekretariat;Remont;=1+1",
            'brak@example.test;' + day + ';Nieznany;Biuro;Zieleń;QA',
            'zly-adres;' + day + ';Błąd adresu;;;',
            'raz@example.test;2025-02-30;Błąd daty;;;',
            'raz@example.test;2099-01-15;Data przyszła;;;',
            'raz@example.test;' + day + ';Za mało pól',
        ];
        const csv = '\ufeff' + header + '\r\n' + batch.join('\r\n') + '\r\n';
        const imported = await upload(page, csv);
        assert.match(imported, /Dodano do weryfikacji<\/dt><dd>1008/);
        assert.match(imported, /Duplikaty<\/dt><dd>1/);
        assert.match(imported, /Błędne rekordy<\/dt><dd>4/);
        assert.match(imported, /Adresy spoza bazy<\/dt><dd>1/);
        assert.equal(php('echo query("SELECT COUNT(*) FROM prospect_conversations WHERE review_state = \'pending\'")->fetchColumn();'), '1008');
        assert.equal(php('echo query("SELECT COUNT(*) FROM prospect_consents")->fetchColumn();'), '0');
        const repeat = await upload(page, csv);
        assert.match(repeat, /Dodano do weryfikacji<\/dt><dd>0/);
        assert.match(repeat, /Duplikaty<\/dt><dd>1009/);
        await upload(page, header.replaceAll(';', ',') + '\n' + once, 'Nagłówek CSV musi zawierać sześć');
        await upload(page, Buffer.concat([Buffer.from(header + '\n' + 'raz@example.test;' + day + ';UTF8;;;'), Buffer.from([255])]), 'Użyj kodowania UTF-8');
        await upload(page, header + '\n' + Array(2001).fill(once).join('\n'), 'Plik przekracza limit 2000');

        const onceId = conversation('raz@example.test', 'Oferta raz');
        const oncePath = register + '/' + onceId;
        await page.goto(base + oncePath);
        assert.equal(await page.getByLabel('Notatka z rozmowy').inputValue(), 'Kontakt QA\nDrugi wiersz "notatki"');
        const denied = await page.request.get(base + '/admin/korespondencja/szkice?odbiorcy=' + recipient('raz@example.test') + '&rozmowa=' + onceId);
        assert.match(await denied.text(), /Uprawnienie do jednorazowej oferty wymaga ponownego/);
        await review(page, oncePath, 'once', 'Potwierdź zgodność rodzaju', { verified: '' });
        await review(page, oncePath, 'once', 'Zapisano wynik weryfikacji.');
        assert.equal(php('echo query("SELECT COUNT(*) FROM prospect_consents")->fetchColumn();'), '0');
        const prospect = recipient('raz@example.test');
        const first = await draft(page, prospect, onceId);
        const repeatDraft = await draft(page, prospect, onceId);
        await approve(page, first, 'Zapisano zmianę wiadomości.');
        await approve(page, repeatDraft, 'zatwierdzono już jednorazową ofertę');
        await post(page, '/admin/korespondencja', { action: 'resume-queue' }, 'Zapisano stan lub limity kolejki.');
        assert.match(runWorker(), new RegExp('SMTP przyjął wiadomość #' + first));
        assert.equal(ticks(first), 'accepted');
        assert.equal(ticks(repeatDraft), 'draft');
        await approve(page, repeatDraft, 'wykorzystano już przy próbie SMTP');
        assert.equal(mail().filter(entry => entry.envelope.includes('raz@example.test')).length, 1);
        assert.equal(php('echo query("SELECT COUNT(*) FROM conversation_offer_uses")->fetchColumn();'), '1');

        const revoked = register + '/' + conversation('cofnieta@example.test', 'Weryfikacja do cofnięcia');
        await review(page, revoked, 'once', 'Zapisano wynik weryfikacji.');
        const revokedDraft = await draft(page, recipient('cofnieta@example.test'), revoked.split('/').pop());
        await approve(page, revokedDraft, 'Zapisano zmianę wiadomości.');
        await page.goto(base + revoked);
        await post(page, revoked, {
            action: 'reset', revision: await page.locator('[name=revision]').first().inputValue(), confirmed: 'yes',
        }, 'Cofnięto weryfikację wpisu.');
        assert.equal(ticks(revokedDraft), 'blocked');
        runWorker();
        assert.equal(mail().filter(entry => entry.envelope.includes('cofnieta@example.test')).length, 0);
        await review(page, register + '/' + conversation('blokada@example.test', 'Wykluczony'), 'once', 'Adres jest na liście wykluczeń.');

        const marketed = register + '/' + conversation('kampania@example.test', 'Kampania');
        await review(page, marketed, 'marketing', 'Kampanie wymagają udokumentowanej zgody');
        await review(page, marketed, 'marketing', 'Zapisano wynik weryfikacji.', { full_marketing: 'yes' });
        assert.equal(php(`
            require "app/campaigns.php";
            echo campaignAudienceCounts(campaignAudience(["firma"], "Łomża", "100"))["eligible"];
        `), '1');
        await page.goto(base + marketed);
        await post(page, marketed, {
            action: 'reset', revision: await page.locator('[name=revision]').first().inputValue(), confirmed: 'yes',
        }, 'Cofnięto weryfikację wpisu.');
        assert.equal(php('require "app/prospects.php"; echo prospectById((int) $argv[1])["consent"];', recipient('kampania@example.test')), 'revoked');
        await review(page, marketed, 'marketing', 'Zapisano wynik weryfikacji.', { full_marketing: 'yes' });
        await page.goto(base + marketed);
        await post(page, marketed, {
            action: 'reset', revision: await page.locator('[name=revision]').first().inputValue(), confirmed: 'yes',
        }, 'Cofnięto weryfikację wpisu.');
        await review(page, marketed, 'once', 'Zapisano wynik weryfikacji.');
        const marketedProspect = recipient('kampania@example.test');
        const narrowedDraft = await draft(page, marketedProspect, marketed.split('/').pop());
        await approve(page, narrowedDraft, 'Zapisano zmianę wiadomości.');
        await post(page, '/admin/odbiorcy/' + marketedProspect, {
            action: 'consent', decision: 'revoked', effective_on: day, evidence: 'Fikcyjne wycofanie QA',
        }, 'Zapisano decyzję o zgodzie.');
        assert.equal(ticks(narrowedDraft), 'blocked');

        const edit = register + '/' + conversation('korekta@example.test', 'Przed korektą');
        await page.goto(base + edit);
        const form = page.locator('form').filter({ has: page.getByRole('button', { name: 'Zapisz pola rozmowy' }) });
        await form.getByLabel('Adres e-mail').fill('stary-import@example.test');
        await form.getByLabel('Data deklarowanej rozmowy').fill('2025-01-16');
        await form.getByLabel('Status deklaracji').fill('Korekta QA');
        await form.getByLabel('Osoba lub funkcja').fill('Dyrektor');
        await form.getByLabel('Zakres deklarowany').fill('Roboty techniczne');
        await form.getByLabel('Notatka z rozmowy').fill('Poprawiona notatka');
        await form.getByRole('button', { name: 'Zapisz pola rozmowy' }).click();
        await page.getByRole('status').getByText('Zapisano pola rozmowy.').waitFor();
        assert.match(await page.locator('details').textContent(), /korekta@example.test/);
        assert.match(await upload(page, csv), /Duplikaty<\/dt><dd>1009/);

        await page.goto(base + register);
        await page.getByLabel('E-mail lub nazwa odbiorcy').fill('stary-import@example.test');
        await page.getByLabel('Status deklaracji').fill('Korekta QA');
        await page.getByLabel('Rozmowy od').fill('2025-01-16');
        await page.getByLabel('Rozmowy do').fill('2025-01-16');
        await page.getByRole('button', { name: 'Filtruj rozmowy' }).click();
        assert.equal(await page.locator('tbody tr').count(), 1);
        const filtered = await page.getByRole('link', { name: 'Pobierz wyniki CSV' }).getAttribute('href');
        const exported = await page.request.get(base + filtered);
        assert.match(exported.headers()['content-disposition'], /noventis-rejestr-rozmow.csv/);
        assert.equal((await exported.text()).replace(/^\ufeff/, '').trim(), header + '\nstary-import@example.test;2025-01-16;"Korekta QA";Dyrektor;"Roboty techniczne";"Poprawiona notatka"');
        const protectedCsv = await page.request.get(base + register + '/eksport.csv?status=Tekst+literalny');
        assert.match(await protectedCsv.text(), /;'=1\+1/);
        await upload(page, 'email;data_zgody;dowod_zgody\nstary-import@example.test;' + day + ';Fikcyjna zgoda QA dla przyszłych kampanii', 'Zapisano zgody: 1.', true);
        assert.equal(php('require "app/prospects.php"; echo prospectById((int) $argv[1])["consent"];', recipient('stary-import@example.test')), 'granted');
        console.log('Rejestr rozmów QA: migracja z 2.2, 1008 nowych rekordów, raport, CSV, edycja i historia, zgody, SMTP jednorazowy i istniejący import trzykolumnowy.');
    } finally {
        await browser.close();
    }
})().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
