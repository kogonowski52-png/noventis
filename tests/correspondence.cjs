const assert = require('node:assert/strict');
const fs = require('node:fs');
const { execFileSync } = require('node:child_process');
const { chromium } = require('playwright');

const base = process.env.TEST_URL;
const php = process.env.TEST_PHP || 'php';
const cert = process.env.TEST_SMTP_CERT;
const log = process.env.TEST_SMTP_LOG;
const smtpPort = process.env.TEST_SMTP_PORT;
const root = process.env.TEST_APP_ROOT || require('node:path').join(__dirname, '..');

function db(code, ...args) {
    return execFileSync(php, ['-r', 'require "app/bootstrap.php"; ' + code, ...args], {cwd: root, encoding: 'utf8'}).trim();
}

function messages() {
    if (!fs.existsSync(log)) return [];
    return fs.readFileSync(log, 'utf8').trim().split('\n').filter(Boolean).map(line => JSON.parse(line));
}

function worker(expected = 0) {
    let code = 0;
    try {
        execFileSync(php, ['-d', 'openssl.cafile=' + cert, 'bin/mail-queue.php'], {cwd: root, encoding: 'utf8', stdio: 'pipe'});
    } catch (error) {
        code = error.status;
    }
    assert.equal(code, expected, 'mail-queue.php exit status');
}

async function submit(page, route, fields, notice) {
    await page.goto(base + route);
    const token = await page.locator('input[name="csrf"]').first().inputValue();
    const response = await page.request.post(base + route, {form: {csrf: token, ...fields}});
    assert.equal(response.status(), 200, route);
    const html = await response.text();
    assert.ok(!html.includes('Wystąpił błąd serwera'), route);
    assert.ok(html.includes(notice), notice + ' — ' + html.match(/class="notice[^"]*"[^>]*>[^<]+/g));
    return new URL(response.url());
}

async function upload(page, records, notice) {
    const route = '/admin/odbiorcy';
    await page.goto(base + route);
    const token = await page.locator('input[name="csrf"]').first().inputValue();
    const response = await page.request.post(base + route, {multipart: {
        action: 'import', csrf: token,
        csv: {name: 'odbiorcy.csv', mimeType: 'text/csv', buffer: Buffer.from(records)},
    }});
    assert.equal(response.status(), 200);
    assert.ok((await response.text()).includes(notice), notice);
}

async function prepare(page, ids, opts = {}) {
    const compose = '/admin/korespondencja/szkice?odbiorcy=' + ids.join(',') + (opts.request ? '&zaproszenie=' + opts.request : '');
    await page.goto(base + compose);
    const form = page.locator('form').filter({has: page.getByRole('button', {name: 'Zapisz indywidualne szkice'})});
    await form.getByLabel('Temat', {exact: true}).fill(opts.subject || 'Serwis dla {{instytucja}}');
    await form.getByLabel('Treść', {exact: true}).fill('Dzień dobry {{instytucja}},\n\nZakres: {{uslugi}}.');
    await form.getByLabel('Zakres usług').fill('utrzymanie otoczenia');
    if (opts.schedule) await form.getByLabel('Planowana wysyłka').fill(opts.schedule);
    await form.getByRole('button', {name: 'Zapisz indywidualne szkice'}).click();
    await page.waitForURL(/zestaw=/);
    const links = await page.locator('table a').evaluateAll(nodes => nodes.map(node => node.pathname));
    assert.equal(links.length, ids.length);
    return links.reverse();
}

async function messageAction(page, route, action, notice, extra = {}) {
    await page.goto(base + route);
    const revision = await page.locator('input[name="revision"]').first().inputValue();
    return submit(page, route, {action, revision, ...extra}, notice);
}

async function grant(page, id, today, decision = 'granted') {
    await submit(page, '/admin/odbiorcy/' + id, {
        action: 'consent', decision, effective_on: today, evidence: 'Syntetyczny wpis QA', verified: 'yes',
    }, 'Zapisano decyzję o zgodzie.');
}

const approved = 'Zapisano zmianę wiadomości.';
const validReview = {reviewed: 'yes'};
const enableQueue = page => submit(page, '/admin/korespondencja', {action: 'resume-queue'}, 'Zapisano stan lub limity kolejki.');
function status(route) {
    return db('echo query("SELECT status FROM correspondence_messages WHERE id = ?", [$argv[1]])->fetchColumn();', route.split('/').pop());
}

(async () => {
    assert.equal(process.env.TEST_CORRESPONDENCE_ISOLATED, '1', 'Użyj odrębnej bazy i lokalnego odbiornika SMTP.');
    assert.ok(base && new URL(base).hostname === '127.0.0.1' && cert && log && smtpPort);
    const topology = db(`
        require "app/content.php"; require "app/mail.php";
        echo json([query("SELECT DATABASE()")->fetchColumn(), smtpSetting("SMTP_HOST"), smtpSetting("SMTP_PORT"), smtpSetting("SMTP_TO")]);
    `);
    const [database, host, port, to] = JSON.parse(topology);
    assert.match(database, /^noventis_v21_test[_a-z0-9]*$/);
    assert.equal(host, '127.0.0.1');
    assert.equal(port, smtpPort);
    assert.match(to, /@example\.test$/);
    assert.equal(messages().length, 0, 'Użyj osobnego pliku obwiedni SMTP.');
    assert.equal(db(`echo query("SELECT COUNT(*) FROM leads")->fetchColumn();`), '1', 'Wymagana świeża baza z jednym syntetycznym zapytaniem.');
    assert.equal(db(`echo query("SELECT COUNT(*) FROM leads WHERE JSON_UNQUOTE(JSON_EXTRACT(data,'$.email')) = 'inbound@example.test'")->fetchColumn();`), '1');
    const today = db('echo (new DateTimeImmutable("now", new DateTimeZone("Europe/Warsaw")))->format("Y-m-d");');
    const browser = await chromium.launch({executablePath: process.env.TEST_CHROMIUM});
    try {
        const page = await browser.newPage({ignoreHTTPSErrors: process.env.TEST_LOCAL_CERT === '1'});
        page.setDefaultTimeout(9000);
        const unauth = await page.request.get(base + '/admin/odbiorcy/eksport.csv', {maxRedirects: 0});
        assert.equal(unauth.status(), 303);
        await page.goto(base + '/admin');
        await page.getByLabel('Adres e-mail').fill(process.env.TEST_ADMIN_EMAIL);
        await page.getByLabel('Hasło').fill(process.env.TEST_ADMIN_PASSWORD);
        await page.getByRole('button', {name: 'Zaloguj się'}).click();
        await page.getByRole('heading', {name: 'Pulpit'}).waitFor();
        assert.equal((await page.request.post(base + '/admin/korespondencja', {form: {action: 'resume-queue'}})).status(), 403);

        await submit(page, '/admin/aktualizacja', {backup: 'yes'}, '005_correspondence.sql');
        await submit(page, '/admin/aktualizacja', {backup: 'yes'}, 'Baza jest aktualna.');
        assert.equal(db(`echo query("SELECT COUNT(*) FROM leads")->fetchColumn();`), '1');
        assert.equal(db(`echo query("SELECT COUNT(*) FROM content WHERE slug='start'")->fetchColumn();`), '1');

        const header = 'nazwa;kategoria;miejscowosc;odleglosc_km;email;zrodlo_email\n';
        await upload(page, '\uFEFF' + header
            + 'Szkoła Alfa;szkola;Łomża;0;alpha@example.test;BIP QA\n'
            + 'Urząd Beta;gmina;Zambrów;27;beta@example.test;BIP QA\n'
            + 'Firma Gamma;firma;Warszawa;145;gamma@example.test;Strona QA\n'
            + 'Duplikat;firma;Łomża;;ALPHA@example.test;Strona QA\n'
            + '=Odbiorca;osp;Łomża;0;reject-mail@example.test;Strona QA\n'
            + 'Przedszkole Delta;przedszkole;Łomża;0;drop-mail@example.test;Strona QA\n',
            'Dodano: 5. Pominięto duplikaty: 1.');
        await upload(page, header + 'Nowy;firma;Łomża;;not-inserted@example.test;QA\nBłędny;firma;Łomża;;bad;QA\n', 'Rekord 3.');
        assert.equal(db(`echo query("SELECT COUNT(*) FROM prospects")->fetchColumn();`), '5');
        const csv = await page.request.get(base + '/admin/odbiorcy/eksport.csv?obszar=near');
        const exported = await csv.text();
        assert.ok(exported.includes("'=Odbiorca") && !exported.includes('gamma@example.test'));
        const filtered = await page.request.get(base + '/admin/odbiorcy?szukaj=' + encodeURIComponent('Łomża'));
        assert.equal(filtered.status(), 200);
        assert.ok((await filtered.text()).includes('Szkoła Alfa'));
        const lookup = email => db('echo query("SELECT id FROM prospects WHERE email = ?", [$argv[1]])->fetchColumn();', email);
        const alpha = lookup('alpha@example.test');
        const beta = lookup('beta@example.test');
        const gamma = lookup('gamma@example.test');
        const reject = lookup('reject-mail@example.test');
        const drop = lookup('drop-mail@example.test');

        await grant(page, alpha, today);
        await grant(page, beta, today);
        await grant(page, reject, today);
        await grant(page, drop, today);

        await submit(page, '/admin/korespondencja/szablony', {
            action: 'save-template', name: 'Własny szablon QA', subject: 'Test {{instytucja}}', body: 'Zakres: {{uslugi}}.',
        }, 'Zapisano szablon.');
        await page.goto(base + '/admin/odbiorcy');
        await page.getByLabel('Wybierz Szkoła Alfa').check();
        await page.getByLabel('Wybierz Urząd Beta').check();
        await page.getByRole('button', {name: 'Przygotuj szkice dla zaznaczonych'}).click();
        await page.getByRole('heading', {name: 'Przygotuj wiadomości'}).waitFor();
        const [alphaMessage, betaMessage] = await prepare(page, [alpha, beta]);
        const [gammaMessage] = await prepare(page, [gamma]);
        await messageAction(page, gammaMessage, 'approve', 'Brak wymaganej zgody', validReview);
        assert.equal(status(gammaMessage), 'draft');
        await messageAction(page, alphaMessage, 'approve', approved, validReview);
        await messageAction(page, betaMessage, 'approve', approved, validReview);
        await messageAction(page, betaMessage, 'pause-message', approved);
        assert.equal(status(betaMessage), 'paused');
        await messageAction(page, betaMessage, 'approve', approved, validReview);
        await grant(page, beta, today, 'revoked');
        assert.equal(status(betaMessage), 'blocked');
        await page.goto(base + alphaMessage);
        assert.match(await page.locator('.correspondence-body').textContent(), /Dzień dobry Szkoła Alfa/);

        const leadId = db(`echo query("SELECT id FROM leads LIMIT 1")->fetchColumn();`);
        const contactUrl = await submit(page, '/admin/odbiorcy/nowy', {
            action: 'save-prospect', nazwa: 'Szkoła QA', kategoria: 'szkola', miejscowosc: 'Łomża',
            email: 'inbound@example.test', zrodlo_email: 'Zapytanie z formularza #' + leadId, source_lead: leadId,
        }, 'Zapisano odbiorcę.');
        const inbound = contactUrl.pathname.split('/').pop();
        await submit(page, contactUrl.pathname, {
            action: 'request', source_lead: leadId, scope: 'Utrzymanie obiektu wskazanego w zapytaniu',
        }, 'Zapisano kontekst otrzymanego zapytania.');
        const requestId = db('echo query("SELECT id FROM prospect_requests WHERE lead_id = ?", [$argv[1]])->fetchColumn();', leadId);
        const [reply] = await prepare(page, [inbound], {request: requestId});
        await messageAction(page, reply, 'approve', approved, validReview);
        const [future] = await prepare(page, [alpha], {schedule: '2099-12-21T11:00'});
        await messageAction(page, future, 'approve', approved, validReview);
        assert.equal(db('echo query("SELECT scheduled_at FROM correspondence_messages WHERE id = ?", [$argv[1]])->fetchColumn();', future.split('/').pop()), '2099-12-21 10:00:00');

        worker();
        assert.equal(messages().length, 2, 'Wstrzymano korespondencję. Powiadomienia z formularzy działają.');
        assert.equal(status(alphaMessage), 'queued');
        await submit(page, '/admin/korespondencja', {action: 'limits', hourly_limit: '3', daily_limit: '10'}, 'Zapisano stan lub limity kolejki.');
        await enableQueue(page);
        worker();
        assert.equal(status(alphaMessage), 'accepted');
        assert.equal(status(reply), 'queued');
        assert.equal(messages().length, 3, 'Limit uwzględnia wcześniejsze wiadomości transakcyjne.');
        db('query("UPDATE mail_attempts SET attempted_at = UTC_TIMESTAMP() - INTERVAL 61 MINUTE");');
        worker();
        assert.equal(status(reply), 'accepted');
        assert.equal(status(future), 'queued');
        assert.equal(messages().length, 4);
        for (const mail of messages().slice(2)) {
            assert.equal(mail.envelope.length, 1);
            assert.match(mail.from, /NOVENTIS PSA – Biuro <biuro@noventis24\.pl>/);
            assert.equal(mail.cc + mail.bcc, '');
        }

        await messageAction(page, alphaMessage, 'confirm-delivery', approved, {evidence: 'Potwierdzenie QA z odbiornika'});
        assert.equal(status(alphaMessage), 'confirmed');
        await messageAction(page, alphaMessage, 'reply', approved, {evidence: 'Potwierdzamy odbiór testowy.'});
        const [suppressed] = await prepare(page, [beta]);
        await submit(page, '/admin/odbiorcy/' + beta, {action: 'exclude', reason: 'Wypis QA'}, 'Zmieniono status wykluczenia.');
        await grant(page, beta, today);
        await messageAction(page, suppressed, 'approve', 'Adres wykluczony z wysyłki', validReview);
        const [rejected] = await prepare(page, [reject]);
        const [ambiguous] = await prepare(page, [drop]);
        await messageAction(page, rejected, 'approve', approved, validReview);
        await messageAction(page, ambiguous, 'approve', approved, validReview);
        await submit(page, '/admin/korespondencja', {action: 'limits', hourly_limit: '20', daily_limit: '20'}, 'Zapisano stan lub limity kolejki.');
        worker(1);
        assert.equal(status(rejected), 'failed');
        assert.match(db('echo query("SELECT last_error FROM correspondence_messages WHERE id = ?", [$argv[1]])->fetchColumn();', rejected.split('/').pop()), /SMTP 550/);
        assert.equal(status(ambiguous), 'queued');
        assert.equal(db('echo query("SELECT paused FROM correspondence_control")->fetchColumn();'), '1');
        await enableQueue(page);
        worker(1);
        assert.equal(status(ambiguous), 'unknown');
        assert.equal(messages().length, 5);
        worker();
        assert.equal(messages().length, 5, 'Niejasny wynik nie uruchamia automatycznej ponownej próby.');
        await submit(page, '/admin/korespondencja', {action: 'cancel-queue', cancel_checked: 'yes'}, 'Zapisano stan lub limity kolejki.');
        assert.equal(status(future), 'cancelled');
        assert.equal(status(betaMessage), 'blocked');

        const [interrupted] = await prepare(page, [alpha]);
        await messageAction(page, interrupted, 'approve', approved, validReview);
        db(`
            $id = (int) $argv[1];
            query("UPDATE correspondence_messages SET status = 'sending' WHERE id = ?", [$id]);
            query("INSERT INTO mail_attempts (kind, message_id, result, attempted_at) VALUES ('correspondence', ?, 'started', UTC_TIMESTAMP())", [$id]);
        `, interrupted.split('/').pop());
        worker();
        assert.equal(status(interrupted), 'unknown', 'Przerwany proces wymaga ręcznej weryfikacji.');
        assert.equal(messages().length, 5);

        const [dailyLimited] = await prepare(page, [alpha]);
        await messageAction(page, dailyLimited, 'approve', approved, validReview);
        await submit(page, '/admin/korespondencja', {action: 'limits', hourly_limit: '2', daily_limit: '3'}, 'Zapisano stan lub limity kolejki.');
        db('query("UPDATE mail_attempts SET attempted_at = UTC_TIMESTAMP() - INTERVAL 61 MINUTE");');
        await enableQueue(page);
        worker();
        assert.equal(status(dailyLimited), 'queued', 'Limit dobowy działa po wygaśnięciu okna godzinowego.');
        assert.equal(messages().length, 5);
        await submit(page, '/admin/korespondencja', {action: 'pause-queue'}, 'Zapisano stan lub limity kolejki.');

        for (const width of [390, 1280]) {
            await page.setViewportSize({width, height: 900});
            for (const route of ['/admin/odbiorcy', '/admin/odbiorcy/' + alpha, '/admin/korespondencja', alphaMessage, '/admin/korespondencja/szablony']) {
                assert.equal((await page.goto(base + route)).status(), 200);
                assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'Szerokość strony: ' + route + ' @' + width);
            }
        }
        console.log('Korespondencja QA: migracja, rejestr zgód, CSV, wiele szkiców, odpowiedź na zapytanie, limity, STARTTLS, błędy i historia.');
    } finally {
        await browser.close();
    }
})().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
