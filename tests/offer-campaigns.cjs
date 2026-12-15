const assert = require('node:assert/strict');
const fs = require('node:fs');
const { execFileSync } = require('node:child_process');
const { chromium } = require('playwright');

const base = process.env.TEST_URL;
const root = process.env.TEST_APP_ROOT;
const file = process.env.TEST_SMTP_LOG;
const register = '/admin/korespondencja/rozmowy';
const api = '/api/kolejka-pocztowa';
const offerScope = 'Jednorazowa oferta koszenia';
const b = '/admin/kampanie/';

function php(code, ...args) {
    return execFileSync('php', [
        '-d', 'openssl.cafile=' + process.env.TEST_SMTP_CERT,
        '-r', 'require "app/bootstrap.php"; require "app/content.php"; ' + code, ...args,
    ], { cwd: root, encoding: 'utf8' }).trim();
}

function messages() {
    return fs.existsSync(file) ? fs.readFileSync(file, 'utf8').trim().split('\n').filter(Boolean).map(line => JSON.parse(line)) : [];
}

function campaignId(path) {
    return path.split('/').pop();
}

function statuses(path) {
    return JSON.parse(php(`echo json(query(
        "SELECT recipient_email, status, last_error FROM conversation_campaign_deliveries WHERE campaign_id = ? ORDER BY id", [$argv[1]]
    )->fetchAll());`, campaignId(path)));
}

async function submit(page, route, fields, notice) {
    assert.equal((await page.goto(base + route)).status(), 200, route);
    const csrf = await page.locator('[name=csrf]').first().inputValue();
    const response = await page.request.post(base + route, { form: { csrf, ...fields } });
    assert.equal(response.status(), 200, route);
    if (notice) {
        const html = await response.text();
        assert.ok(html.includes(notice), notice + ' — ' + html.match(/class="notice[^"]*"[^>]*>[^<]+/g));
    }
    const url = new URL(response.url());
    return url.pathname + url.search;
}

async function action(page, path, next, fields = {}, notice = 'Zapisano stan kampanii.') {
    await page.goto(base + path);
    const revision = await page.locator('[name=revision]').first().inputValue();
    return submit(page, path, { action: next, revision, ...fields }, notice);
}

async function newCampaign(page, filter, name, mode = 'filtered') {
    await page.goto(base + register + '?' + new URLSearchParams({ status: filter }));
    await page.getByLabel('Zakres zaznaczenia').selectOption(mode);
    if (mode === 'marked') {
        await page.locator('input[name="conversation[]"]').first().check();
    }
    await page.getByRole('button', { name: 'Nowa kampania jednorazowych ofert' }).click();
    await page.getByRole('heading', { name: 'Nowa kampania jednorazowych ofert' }).waitFor();
    await page.getByLabel('Nazwa kampanii').fill(name);
    await page.getByLabel('Wspólny temat').fill('Oferta QA ' + name);
    await page.getByLabel('Treść HTML').fill('<p>Sprawdzamy <strong>ofertę QA</strong>.</p><script>test()</script>'
        + '<p><a href="https://noventis24.pl">Kontakt</a><img src="https://images.example.test/photo.png" alt="zdjęcie"></p>');
    await page.getByLabel('Data rozpoczęcia').fill('2025-01-15T12:00');
    await page.getByLabel('Okno wysyłki od').fill('08:00');
    await page.getByLabel('Okno wysyłki do').fill('08:00');
    await page.getByLabel('Odstęp między próbami').selectOption('20');
    await page.getByLabel('Sobota').check();
    await page.getByLabel('Niedziela').check();
    await page.getByLabel('Potwierdzony zakres oferty').selectOption({ value: offerScope });
    await page.getByRole('button', { name: 'Zapisz szkic i podgląd' }).click();
    await page.getByRole('status').getByText('Zapisano szkic kampanii i podgląd.').waitFor();
    return new URL(page.url()).pathname;
}

function expiry(path) {
    php('query("UPDATE email_campaigns SET next_at = UTC_TIMESTAMP() - INTERVAL 1 SECOND WHERE id = ?", [$argv[1]]);', campaignId(path));
}

(async () => {
    assert.equal(process.env.TEST_OFFER_CAMPAIGNS_ISOLATED, '1');
    assert.equal(new URL(base).hostname, '127.0.0.1');
    const topology = JSON.parse(php(`
        require "app/mail.php";
        echo json([query("SELECT DATABASE()")->fetchColumn(), smtpSetting("SMTP_HOST"), smtpSetting("SMTP_PORT"), smtpSetting("SMTP_TO")]);
    `));
    assert.match(topology[0], /^noventis_v24_test_[a-z0-9]+$/);
    assert.deepEqual(topology.slice(1, 3), ['127.0.0.1', process.env.TEST_SMTP_PORT]);
    assert.match(topology[3], /@example\.test$/);
    assert.equal(messages().length, 0);
    const browser = await chromium.launch({ executablePath: process.env.TEST_CHROMIUM });
    try {
        const page = await browser.newPage({ ignoreHTTPSErrors: true });
        page.setDefaultTimeout(9000);
        const snapshot = `echo hash("sha256", json([
            query("SELECT * FROM prospect_conversations ORDER BY id")->fetchAll(),
            query("SELECT * FROM prospects ORDER BY id")->fetchAll(),
            query("SELECT * FROM settings ORDER BY name")->fetchAll(),
            query("SELECT * FROM email_campaigns ORDER BY id")->fetchAll(),
            query("SELECT * FROM mail_scheduler")->fetch(),
            query("SELECT * FROM content ORDER BY kind, slug")->fetchAll()
        ]));`;
        const key = '2a'.repeat(32);
        const tick = async (token = key) => {
            const response = await page.request.post(base + api, { headers: { Authorization: 'Bearer ' + token } });
            assert.equal(response.status(), 200);
            return response.json();
        };
        assert.equal(php('echo query("SELECT COUNT(*) FROM prospect_conversations")->fetchColumn();'), '664');
        const before = php(snapshot);
        await page.goto(base + '/admin');
        await page.getByLabel('Adres e-mail').fill(process.env.TEST_ADMIN_EMAIL);
        await page.getByLabel('Hasło').fill(process.env.TEST_ADMIN_PASSWORD);
        await page.getByRole('button', { name: 'Zaloguj się' }).click();
        await page.getByRole('heading', { name: 'Pulpit' }).waitFor();
        await postAndCheckUpgrade();
        assert.equal(php(snapshot), before);
        assert.equal((await page.request.post(base + api)).status(), 401);
        assert.equal((await page.request.post(base + register, { form: { action: 'select-campaign' } })).status(), 403);

        async function postAndCheckUpgrade() {
            await submit(page, '/admin/aktualizacja', { backup: 'yes' }, '008_one_off_campaigns.sql');
            await submit(page, '/admin/aktualizacja', { backup: 'yes' }, 'Baza jest aktualna.');
        }

        // Test a page-limited selection independently of the filter covering both recipient groups.
        let filter = register + '?status=Hurtowy';
        await page.goto(base + filter);
        await page.getByLabel('Kategorie odbiorców').selectOption(['firma', 'szkola']);
        await page.getByRole('button', { name: 'Filtruj rozmowy' }).click();
        filter = new URL(page.url()).pathname + new URL(page.url()).search;
        let batch = await submit(page, filter, { action: 'select-verify', selection_mode: 'page' }, 'Wybrano 50 wpisów.');
        assert.match(batch, /zbiorczo\?wybor=/);
        batch = await submit(page, filter, { action: 'select-verify', selection_mode: 'filtered' }, 'Wybrano 650 wpisów.');
        const selectionToken = new URL(batch, base).searchParams.get('wybor');
        await submit(page, batch, {
            action: 'verify-selection', selection_token: selectionToken, verified_scope: 'Inny zakres zbiorczy', evidence: 'Fikcyjny wykaz QA',
        }, 'Potwierdź sprawdzenie dokumentacji');
        assert.equal(php('echo query("SELECT COUNT(*) FROM prospect_conversations WHERE declared_status = \'Hurtowy QA\' AND review_state = \'pending\'")->fetchColumn();'), '650');
        await submit(page, batch, {
            action: 'verify-selection', selection_token: selectionToken, verified: 'yes',
            verified_scope: 'Inny zakres zbiorczy', evidence: 'Fikcyjny wykaz 650 potwierdzeń QA',
        }, 'Zweryfikowano jednorazowe oferty: 650.');
        assert.equal(php('echo query("SELECT COUNT(*) FROM prospect_conversation_events WHERE event = \'review\'")->fetchColumn();'), '650');
        assert.equal(php('echo query("SELECT COUNT(*) FROM prospect_consents WHERE decision = \'granted\'")->fetchColumn();'), '0');

        const path = await newCampaign(page, 'Grupa wysyłkowa', 'Raz');
        const id = campaignId(path);
        assert.equal(statuses(path).length, 9);
        await page.frameLocator('iframe').getByText('ofertę QA').waitFor();
        assert.match(await page.locator('iframe').getAttribute('srcdoc'), /images\.example\.test\/photo\.png/);
        assert.doesNotMatch(await page.locator('iframe').getAttribute('srcdoc'), /<script/);
        const nonce = await page.locator('[name=nonce]').inputValue();
        await action(page, path, 'test', { nonce }, 'Sprawdź wynik próby w historii testów.');
        assert.equal(php('echo query("SELECT COUNT(*) FROM conversation_campaign_uses")->fetchColumn();'), '0');
        await action(page, path, 'approve', { reviewed: 'yes' }, 'Potwierdź zgodność treści oferty');
        await action(page, path, 'approve', { reviewed: 'yes', scope_checked: 'yes' });
        assert.equal(statuses(path).filter(item => item.status === 'pending').length, 4);
        assert.equal(statuses(path).filter(item => item.status === 'blocked').length, 5);
        assert.ok(statuses(path).some(item => item.last_error?.includes('już jest zakwalifikowany')));
        assert.ok(statuses(path).some(item => item.last_error?.includes('inny niż zakres')));
        assert.ok(statuses(path).some(item => item.last_error?.includes('wykorzystano')));
        const competing = await newCampaign(page, 'Grupa wysyłkowa a', 'Rywalizacja');
        await action(page, competing, 'approve', { reviewed: 'yes', scope_checked: 'yes' });
        assert.equal(statuses(competing).filter(item => item.status === 'pending').length, 1);

        // Choose a fixed Warsaw Monday overnight window and check its anchors before the real HTTPS cycle.
        php('query("UPDATE conversation_campaigns SET weekday_mask = 1 WHERE campaign_id = ?", [$argv[1]]);'
            + 'query("UPDATE email_campaigns SET window_start = \'22:00\', window_end = \'02:00\' WHERE id = ?", [$argv[1]]);', id);
        await action(page, path, 'start');
        const due = php(`
            require "app/campaign-mail.php";
            foreach (["2025-01-20 21:59", "2025-01-20 22:01", "2025-01-21 01:59", "2025-01-21 02:00", "2025-01-22 01:00"] as $time) {
                echo (int) (bool) dueCampaign(new DateTimeImmutable($time, new DateTimeZone("Europe/Warsaw")));
            }
        `);
        assert.equal(due, '01100');
        // Fixture dates and SQL changes below stay confined to the synthetic database.
        php('query("UPDATE conversation_campaigns SET weekday_mask = 0 WHERE campaign_id = ?", [$argv[1]]);'
            + 'query("UPDATE email_campaigns SET window_start = \'08:00\', window_end = \'08:00\' WHERE id = ?", [$argv[1]]);', id);
        await submit(page, '/admin/korespondencja', { action: 'resume-queue' }, 'Zapisano stan lub limity kolejki.');
        await tick();
        await tick();
        assert.equal((await tick()).attempts, 0);
        assert.equal(messages().filter(item => item.subject.startsWith('Oferta QA')).length, 0);
        php('query("UPDATE conversation_campaigns SET weekday_mask = 127 WHERE campaign_id = ?", [$argv[1]]);'
            + 'query("UPDATE prospects SET excluded_at = UTC_TIMESTAMP() WHERE email = \'offer-b@example.test\'");', id);
        const revokedProspect = php('echo query("SELECT id FROM prospects WHERE email = \'offer-c@example.test\'")->fetchColumn();');
        await submit(page, '/admin/odbiorcy/' + revokedProspect, {
            action: 'consent', decision: 'revoked', effective_on: '2025-01-15', evidence: 'Wycofanie QA',
        }, 'Zapisano decyzję o zgodzie.');

        await action(page, path, 'pause');
        assert.equal((await tick()).attempts, 0);
        await action(page, path, 'resume');
        const parallel = await Promise.all([tick(), tick()]);
        assert.equal(parallel.reduce((sum, item) => sum + item.attempts, 0), 1);
        assert.equal((await tick()).attempts, 0);
        const remaining = Number(php('echo query("SELECT TIMESTAMPDIFF(MINUTE, UTC_TIMESTAMP(), next_at) FROM email_campaigns WHERE id = ?", [$argv[1]])->fetchColumn();', id));
        assert.ok(remaining >= 19 && remaining <= 20);
        assert.equal(messages().filter(item => item.envelope.includes('offer-a@example.test')).length, 1);
        assert.equal(php(`
            require "app/conversations.php";
            $id = query("SELECT c.id FROM prospect_conversations c JOIN prospects p ON p.id = c.prospect_id WHERE p.email = 'offer-a@example.test' ORDER BY c.id LIMIT 1")->fetchColumn();
            echo conversationOfferAvailability(conversationById((int) $id));
        `).includes('wykorzystano'), true);

        await submit(page, '/admin/korespondencja', { action: 'limits', hourly_limit: '1', daily_limit: '100' }, 'Zapisano stan lub limity kolejki.');
        expiry(path);
        assert.equal((await tick()).attempts, 0);
        await submit(page, '/admin/korespondencja', { action: 'limits', hourly_limit: '30', daily_limit: '100' }, 'Zapisano stan lub limity kolejki.');
        assert.equal((await tick()).attempts, 1);
        const sent = messages().filter(item => item.subject === 'Oferta QA Raz');
        assert.deepEqual(sent.map(item => item.envelope[0]).sort(), ['offer-a@example.test', 'offer-e@example.test']);
        for (const mail of sent) {
            assert.equal(mail.envelope.length, 1);
            assert.equal(mail.cc + mail.bcc, '');
        }
        await page.goto(base + path);
        assert.equal(await page.getByText('Przyjęte przez SMTP', { exact: true }).first().locator('xpath=following-sibling::dd[1]').textContent(), '2');
        assert.equal(await page.getByText('Pominięte', { exact: true }).locator('xpath=following-sibling::dd[1]').textContent(), '7');

        await action(page, competing, 'start');
        assert.equal((await tick()).attempts, 0);
        assert.equal(statuses(competing).filter(item => item.status === 'blocked').length, 2);
        assert.ok(statuses(competing).some(item => item.last_error?.includes('wykorzystano')));
        assert.equal(messages().filter(item => item.envelope.includes('offer-a@example.test')).length, 1);

        const first = await newCampaign(page, 'Pojedyncza odmowa', 'Odmowa', 'marked');
        await action(page, first, 'approve', { reviewed: 'yes', scope_checked: 'yes' });
        await action(page, first, 'start');
        assert.equal((await tick()).error, true);
        assert.equal(statuses(first)[0].status, 'failed');
        assert.match(statuses(first)[0].last_error, /SMTP 550/);
        await action(page, first, 'cancel', { cancel_checked: 'yes' });
        assert.equal((await tick()).attempts, 0);
        assert.equal(php('echo query("SELECT COUNT(*) FROM conversation_campaign_uses")->fetchColumn();'), '3');
        console.log('Oferty QA: 664 zachowane wpisy, wybór i weryfikacja 650, jeden zakres i odbiorca, deduplikacja, harmonogram, limity, wykluczenia, SMTP i HTTPS.');
    } finally {
        await browser.close();
    }
})().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
