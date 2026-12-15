const assert = require('node:assert/strict');
const fs = require('node:fs');
const { execFileSync } = require('node:child_process');
const { chromium } = require('playwright');

const base = process.env.TEST_URL;
const root = process.env.TEST_APP_ROOT;
const file = process.env.TEST_SMTP_LOG;
const queuePath = '/admin/kampanie/kolejka';
const apiPath = '/api/kolejka-pocztowa';

function php(code, ...args) {
    return execFileSync(process.env.TEST_PHP || 'php', [
        '-d', 'openssl.cafile=' + process.env.TEST_SMTP_CERT,
        '-r', 'require "app/bootstrap.php"; require "app/content.php"; ' + code, ...args,
    ], { cwd: root, encoding: 'utf8' }).trim();
}

function mail() {
    return fs.existsSync(file) ? fs.readFileSync(file, 'utf8').trim().split('\n').filter(Boolean).map(line => JSON.parse(line)) : [];
}

function campaignStatus(id) {
    return php('echo query("SELECT status FROM email_campaigns WHERE id = ?", [$argv[1]])->fetchColumn();', id);
}

function deliveryStatus(email) {
    return php('echo query("SELECT status FROM campaign_deliveries WHERE recipient_email = ? ORDER BY id DESC LIMIT 1", [$argv[1]])->fetchColumn();', email);
}

async function token(page, route) {
    const response = await page.goto(base + route);
    assert.equal(response.status(), 200, route);
    return page.locator('[name=csrf]').first().inputValue();
}

async function post(page, route, fields, notice) {
    const csrf = await token(page, route);
    const response = await page.request.post(base + route, { form: { csrf, ...fields } });
    const text = await response.text();
    assert.equal(response.status(), 200, route);
    assert.ok(!text.includes('Wystąpił błąd serwera'), route);
    assert.ok(text.includes(notice), notice + ' — ' + text.match(/class="notice[^"]*"[^>]*>[^<]+/g));
    return new URL(response.url());
}

async function upload(page, records, notice) {
    const route = '/admin/kampanie/zgody';
    const csrf = await token(page, route);
    const response = await page.request.post(base + route, {
        multipart: {
            csrf, action: 'import', verified: 'yes',
            csv: { name: 'zgody.csv', mimeType: 'text/csv', buffer: Buffer.from(records) },
        },
    });
    assert.equal(response.status(), 200, route);
    assert.ok((await response.text()).includes(notice), notice);
}

async function save(page, name, category, dates = {}) {
    await page.goto(base + '/admin/kampanie/nowa');
    const form = page.locator('[data-campaign-editor]');
    await form.getByLabel('Nazwa kampanii').fill(name);
    await form.getByLabel('Wspólny temat').fill('Oferta QA');
    await form.getByLabel('Treść HTML').fill('<p>Dzień dobry <strong>QA</strong>.</p><p><a href="https://noventis24.pl">Kontakt</a></p>');
    await form.getByLabel('Miejscowość').fill('Łomża');
    await form.getByLabel('Do ilu kilometrów od Łomży').fill('100');
    await form.getByLabel('Data rozpoczęcia').fill(dates.start || '2025-01-01T10:00');
    await form.getByLabel('Okno wysyłki od').fill(dates.from || '08:00');
    await form.getByLabel('Okno wysyłki do').fill(dates.to || '08:00');
    await form.getByLabel('Odstęp między próbami').selectOption('5');
    for (const key of [].concat(category)) {
        await form.locator('input[name="categories[]"][value="' + key + '"]').check();
    }
    await form.getByRole('button', { name: 'Zapisz szkic i podgląd' }).click();
    await page.getByRole('status').getByText('Zapisano szkic kampanii i podgląd.').waitFor();
    return new URL(page.url()).pathname;
}

async function action(page, route, next, fields = {}, notice = 'Zapisano stan kampanii.') {
    await page.goto(base + route);
    const revision = await page.locator('[name=revision]').first().inputValue();
    return post(page, route, { action: next, revision, ...fields }, notice);
}

(async () => {
    assert.equal(process.env.TEST_CAMPAIGNS_ISOLATED, '1');
    assert.equal(new URL(base).hostname, '127.0.0.1');
    assert.ok(root && file && process.env.TEST_SMTP_CERT);
    const topology = JSON.parse(php(`
        require "app/mail.php";
        echo json([query("SELECT DATABASE()")->fetchColumn(), smtpSetting("SMTP_HOST"), smtpSetting("SMTP_PORT"), smtpSetting("SMTP_TO")]);
    `));
    assert.match(topology[0], /^noventis_v22_test[_a-z0-9]*$/);
    assert.equal(topology[1], '127.0.0.1');
    assert.equal(topology[2], process.env.TEST_SMTP_PORT);
    assert.match(topology[3], /@example\.test$/);
    assert.equal(mail().length, 0);
    const browser = await chromium.launch({ executablePath: process.env.TEST_CHROMIUM });
    try {
        const page = await browser.newPage({ ignoreHTTPSErrors: true });
        page.setDefaultTimeout(9000);
        const api = key => page.request.post(base + apiPath, { headers: key ? { Authorization: 'Bearer ' + key } : {} });
        const tick = async key => {
            const response = await api(key);
            assert.equal(response.status(), 200);
            return response.json();
        };
        assert.equal((await api()).status(), 401);
        assert.equal((await page.request.get(base + apiPath)).status(), 405);
        assert.equal((await page.request.get(base + '/admin/kampanie', { maxRedirects: 0 })).status(), 303);
        await page.goto(base + '/admin');
        await page.getByLabel('Adres e-mail').fill(process.env.TEST_ADMIN_EMAIL);
        await page.getByLabel('Hasło').fill(process.env.TEST_ADMIN_PASSWORD);
        await page.getByRole('button', { name: 'Zaloguj się' }).click();
        await page.getByRole('heading', { name: 'Pulpit' }).waitFor();
        await post(page, '/admin/aktualizacja', { backup: 'yes' }, '006_campaigns.sql');
        await post(page, '/admin/aktualizacja', { backup: 'yes' }, 'Baza jest aktualna.');
        assert.equal(php('echo query("SELECT COUNT(*) FROM prospects WHERE email = \'old-prospect@example.test\'")->fetchColumn();'), '1');
        assert.equal(php('echo query("SELECT COUNT(*) FROM content WHERE slug = \'start\'")->fetchColumn();'), '1');
        assert.equal((await page.request.post(base + queuePath, { form: { action: 'tick-json' } })).status(), 403);

        const addresses = [
            ['Alfa', 'gmina', 0, 'alpha@example.test'],
            ['Beta', 'szkola', 20, 'beta@example.test'],
            ['Gamma', 'gmina', 25, 'gamma@example.test'],
            ['Wykluczony QA', 'gmina', 10, 'excluded@example.test'],
            ['Poza zasięgiem QA', 'gmina', 150, 'far@example.test'],
            ['Odrzucenie QA', 'firma', 5, 'reject-campaign@example.test'],
            ['Zerwanie QA', 'osp', 15, 'drop-campaign@example.test'],
        ];
        for (const [name, category, distance, email] of addresses) {
            php('require "app/prospects.php"; saveProspect(0, [$argv[1], $argv[2], "Łomża", $argv[3], $argv[4], "Syntetyczne źródło QA"]);',
                name, category, String(distance), email);
        }
        const today = php('echo (new DateTimeImmutable("now", new DateTimeZone("Europe/Warsaw")))->format("Y-m-d");');
        const csvHeader = 'email;data_zgody;dowod_zgody\n';
        const records = csvHeader + addresses.map(([, , , email]) => email + ';' + today + ';Syntetyczny dowód QA').join('\n') + '\n';
        await upload(page, records, 'Zapisano zgody: 7. Pominięto wpisy: 0.');
        await upload(page, records, 'Zapisano zgody: 0. Pominięto wpisy: 7.');
        await upload(page, csvHeader + 'old-prospect@example.test;' + today + ';Dowód\nunknown@example.test;' + today + ';Dowód\n',
            'Nie zapisano żadnych zgód z tego pliku.');
        assert.equal(php('echo query("SELECT COUNT(*) FROM prospect_consents")->fetchColumn();'), '7');
        const find = email => php('echo query("SELECT id FROM prospects WHERE email = ?", [$argv[1]])->fetchColumn();', email);
        const gamma = find('gamma@example.test');
        await post(page, '/admin/odbiorcy/' + find('excluded@example.test'), { action: 'exclude', reason: 'Wykluczenie QA' }, 'Zmieniono status wykluczenia.');
        await post(page, '/admin/korespondencja', { action: 'resume-queue' }, 'Zapisano stan lub limity kolejki.');

        const main = await save(page, 'Kampania QA', ['gmina', 'szkola']);
        const id = main.split('/').pop();
        await page.goto(base + main);
        await page.frameLocator('iframe').getByText('Dzień dobry QA.').waitFor();
        await page.getByText('Adresy zgodne z filtrami: 5. Uprawnione przy aktualnej kontroli: 3.').waitFor();
        const clean = php(`
            require "app/campaigns.php";
            echo campaignCleanHtml('<p onclick="qa()">Żółć <b>QA</b></p><script>qa()</script><a href="javascript:qa()">Link</a><img src="https://noventis24.pl/img.webp" alt="zdjęcie">');
        `);
        assert.match(clean, /Żółć <b>QA<\/b>/);
        assert.match(clean, /img src="https:\/\/noventis24.pl/);
        assert.doesNotMatch(clean, /onclick|script|qa\(\)/);

        const queueCsrf = await token(page, queuePath);
        const rotated = await page.request.post(base + queuePath, { form: { csrf: queueCsrf, action: 'rotate-token' }, maxRedirects: 0 });
        assert.equal(rotated.status(), 303);
        await page.goto(base + queuePath);
        const key = await page.getByLabel('Klucz harmonogramu').inputValue();
        assert.match(key, /^[a-f0-9]{64}$/);
        assert.equal((await api('0'.repeat(64))).status(), 401);

        // Powiadomienia z v2.1 są obsługiwane także bez CRON-u.
        const poll = page.waitForResponse(response => response.url().endsWith(queuePath) && response.request().method() === 'POST');
        await page.getByRole('button', { name: 'Włącz automatyczne przetwarzanie' }).click();
        assert.deepEqual(await (await poll).json(), { attempts: 1, error: false });
        await page.getByRole('button', { name: 'Zatrzymaj automatyczne przetwarzanie' }).click();
        await post(page, queuePath, { action: 'tick' }, 'Wykonano jeden krok kolejki.');
        assert.equal(mail().length, 2);
        assert.equal((await tick(key)).attempts, 0);

        await action(page, main, 'approve', { reviewed: 'yes' });
        assert.equal((await tick(key)).attempts, 0, 'Zatwierdzenie nie uruchamia kampanii.');
        await action(page, main, 'start');
        await action(page, main, 'pause');
        assert.equal((await tick(key)).attempts, 0);
        await action(page, main, 'resume');
        await Promise.all([tick(key), tick(key), tick(key)]);
        assert.equal(mail().length, 3);
        assert.equal(deliveryStatus('alpha@example.test'), 'accepted');
        assert.equal((await tick(key)).attempts, 0, 'Odstęp między próbami musi obowiązywać.');
        assert.equal(php(`
            echo query("SELECT TIMESTAMPDIFF(MINUTE, d.attempted_at, c.next_at) FROM email_campaigns c
             JOIN campaign_deliveries d ON d.campaign_id = c.id WHERE c.id = ? AND d.status = 'accepted'", [$argv[1]])->fetchColumn();
        `, id), '5');

        await post(page, '/admin/odbiorcy/' + gamma, {
            action: 'consent', decision: 'revoked', effective_on: today, evidence: 'Wycofanie QA',
        }, 'Zapisano decyzję o zgodzie.');
        await upload(page, records, 'Zapisano zgody: 0. Pominięto wpisy: 7.');
        php('query("UPDATE email_campaigns SET next_at = UTC_TIMESTAMP() - INTERVAL 1 MINUTE WHERE id = ?", [$argv[1]]);', id);
        await tick(key);
        assert.equal(deliveryStatus('gamma@example.test'), 'blocked');
        assert.equal(deliveryStatus('beta@example.test'), 'accepted');
        assert.equal(campaignStatus(id), 'completed');
        assert.equal(mail().length, 4);
        for (const item of mail().slice(2)) {
            assert.equal(item.envelope.length, 1);
            assert.equal(item.cc + item.bcc, '');
            assert.match(item.from, /NOVENTIS PSA – Biuro <biuro@noventis24\.pl>/);
            assert.equal(item.subject, 'Oferta QA');
        }

        const future = await save(page, 'Przyszła QA', 'szkola', { start: '2099-01-01T10:00' });
        await action(page, future, 'approve', { reviewed: 'yes' });
        await action(page, future, 'start');
        assert.equal((await tick(key)).attempts, 0);
        await action(page, future, 'cancel', { cancel_checked: 'yes' });
        assert.equal(campaignStatus(future.split('/').pop()), 'cancelled');

        const [from, to] = JSON.parse(php(`
            $now = new DateTimeImmutable("now", new DateTimeZone("Europe/Warsaw"));
            echo json([$now->modify("+10 minutes")->format("H:i"), $now->modify("+20 minutes")->format("H:i")]);
        `));
        const outside = await save(page, 'Okno później QA', 'szkola', { from, to });
        await action(page, outside, 'approve', { reviewed: 'yes' });
        await action(page, outside, 'start');
        assert.equal((await tick(key)).attempts, 0, 'Poza oknem wysyłki kolejka nie przejmuje wiadomości.');
        await action(page, outside, 'cancel', { cancel_checked: 'yes' });

        const rejected = await save(page, 'Odrzucenie QA', 'firma');
        await action(page, rejected, 'approve', { reviewed: 'yes' });
        await action(page, rejected, 'start');
        assert.deepEqual(await tick(key), { attempts: 1, error: true });
        assert.equal(campaignStatus(rejected.split('/').pop()), 'paused');
        assert.equal(deliveryStatus('reject-campaign@example.test'), 'failed');
        await action(page, rejected, 'resume');
        assert.equal((await tick(key)).attempts, 0, 'Odrzucona wiadomość nie jest ponawiana automatycznie.');

        const lost = await save(page, 'Zerwanie QA', 'osp');
        await action(page, lost, 'approve', { reviewed: 'yes' });
        await action(page, lost, 'start');
        assert.deepEqual(await tick(key), { attempts: 1, error: true });
        assert.equal(deliveryStatus('drop-campaign@example.test'), 'unknown');
        assert.equal(campaignStatus(lost.split('/').pop()), 'paused');
        assert.equal((await tick(key)).attempts, 0);

        await page.goto(base + main);
        const beforeTest = mail().length;
        await page.getByRole('button', { name: 'Wyślij test na kogonowski52@gmail.com' }).click();
        await page.getByRole('alert').getByText('Sprawdź wynik próby w historii testów.').waitFor();
        await page.getByText('SMTP 550 (odbiorca).').waitFor();
        assert.equal(mail().length, beforeTest, 'Lokalna atrapa odrzuca Gmail i nie dostarcza wiadomości na zewnątrz.');

        // Sprawdzenie adresu z produkcyjnego przycisku testu bez wysłania do Gmaila.
        const test = php(`
            require "app/campaign-mail.php";
            $id = (int) $argv[1];
            $row = campaignById($id);
            $result = testCampaignEmail($id, (int) $row['revision'], str_repeat('a', 32), 1,
                static function ($campaign, $address, $name, $messageId, $test) {
                    if ($address !== 'kogonowski52@gmail.com' || !$test) throw new LogicException('Zły adres testowy');
                    return deliverCampaignEmail($campaign, 'test-gmail@example.test', $name, $messageId, $test);
                });
            echo $result;
        `, id);
        assert.equal(test, 'accepted');
        assert.match(mail().at(-1).subject, /^\[TEST\] /);
        assert.deepEqual(mail().at(-1).envelope, ['test-gmail@example.test']);
        const crash = await save(page, 'Przerwana próba QA', 'szkola');
        await action(page, crash, 'approve', { reviewed: 'yes' });
        await action(page, crash, 'start');
        php(`
            require "app/campaign-mail.php";
            claimCampaignDelivery(campaignById((int) $argv[1]));
        `, crash.split('/').pop());
        assert.equal((await tick(key)).attempts, 0);
        assert.equal(campaignStatus(crash.split('/').pop()), 'paused');
        assert.equal(deliveryStatus('beta@example.test'), 'unknown');

        await post(page, queuePath, { action: 'disable-token' }, 'Zapisano ustawienia harmonogramu.');
        assert.equal((await api(key)).status(), 401);
        console.log('Kampanie QA: migracja, HTML, import, wykluczenia i wycofanie, harmonogram, trzy tryby pracy kolejki, STARTTLS, awarie i duplikaty.');
    } finally {
        await browser.close();
    }
})().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
