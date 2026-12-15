<?php if ($screen === 'migration'): ?>
    <p class="notice">Kampanie wymagają migracji 006. <a href="/admin/aktualizacja">Przejdź do aktualizacji bazy danych</a>.</p>
<?php elseif ($screen !== 'missing'): ?>
    <nav class="admin-actions" aria-label="Kampanie i kolejka">
        <a href="/admin/kampanie">Lista kampanii</a>
        <a href="/admin/kampanie/nowa">Nowa kampania</a>
        <?php if (offerCampaignsReady()): ?><a href="/admin/kampanie/jednorazowe">Nowa kampania jednorazowych ofert</a><?php endif ?>
        <a href="/admin/kampanie/zgody">Import zgód</a>
        <a href="/admin/kampanie/kolejka">Przetwarzanie kolejki</a>
    </nav>
    <?php if ($screen === 'list'):
        $page = max(1, min(100000, (int) correspondenceGet('strona')));
        $offset = ($page - 1) * 50;
        $offerColumns = offerCampaignsReady() ? ', o.weekday_mask' : '';
        $offerJoin = offerCampaignsReady() ? ' LEFT JOIN conversation_campaigns o ON o.campaign_id = m.id' : '';
        $rows = query("SELECT m.id, m.name, m.subject, m.status, m.starts_at $offerColumns FROM email_campaigns m $offerJoin ORDER BY m.id DESC LIMIT 51 OFFSET $offset")->fetchAll();
    ?>
        <?php if (!$rows): ?><p class="notice">Brak zapisanych kampanii.</p><?php else: ?>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Lista kampanii">
            <table><thead><tr><th scope="col">Kampania</th><th scope="col">Temat</th><th scope="col">Status</th><th scope="col">Start (PL)</th></tr></thead><tbody>
            <?php foreach (array_slice($rows, 0, 50) as $row): ?>
                <tr><td><a href="/admin/kampanie/<?= h($row['id']) ?>"><?= h($row['name']) ?></a>
                        <?php if (isset($row['weekday_mask'])): ?><small>Jednorazowe oferty</small><?php endif ?></td><td><?= h($row['subject']) ?></td>
                    <td><?= h(CAMPAIGN_STATES[$row['status']]) ?></td><td><?= h(correspondenceLocal($row['starts_at'])) ?></td></tr>
            <?php endforeach ?>
            </tbody></table>
        </div>
        <nav class="admin-actions pagination" aria-label="Strony kampanii">
            <?php if ($page > 1): ?><a href="?strona=<?= h($page - 1) ?>">Poprzednia</a><?php endif ?>
            <?php if (count($rows) > 50): ?><a href="?strona=<?= h($page + 1) ?>">Następna</a><?php endif ?>
        </nav>
        <?php endif ?>
    <?php elseif (in_array($screen, ['new', 'offer-new'], true)): ?>
        <?php require ROOT . '/views/campaign-editor.php'; ?>

    <?php elseif ($screen === 'detail'):
        $state = $campaign['status'];
        $isOffer = isset($campaign['weekday_mask']);
        $deliveryTable = campaignDeliveryTable($campaign);
        $totals = query("SELECT status, COUNT(*) AS quantity FROM $deliveryTable WHERE campaign_id = ? GROUP BY status", [$id])->fetchAll(PDO::FETCH_KEY_PAIR);
        if ($isOffer) {
            $qualified = $state === 'draft'
                ? count(array_filter(offerCampaignQualification($campaign), static fn(?string $problem): bool => $problem === null))
                : (int) query("SELECT COUNT(*) FROM $deliveryTable WHERE campaign_id = ? AND qualified_at IS NOT NULL", [$id])->fetchColumn();
            $counts = ['matched' => array_sum($totals), 'eligible' => $qualified];
            $weekdays = array_filter(OFFER_CAMPAIGN_WEEKDAYS, static fn(int $day): bool => (bool) ($campaign['weekday_mask'] & (1 << ($day - 1))), ARRAY_FILTER_USE_KEY);
        } else {
            $counts = $state === 'draft' ? campaignAudienceCounts($campaign['audience']) : ['matched' => $campaign['audience_count'], 'eligible' => array_sum($totals)];
        }
        $tests = query('SELECT status, last_error, tested_at FROM campaign_tests WHERE campaign_id = ? ORDER BY id DESC LIMIT 20', [$id])->fetchAll();
        $page = max(1, min(100000, (int) correspondenceGet('strona')));
        $offset = ($page - 1) * 50;
        $filter = correspondenceGet('stan');
        $filtered = isset(CAMPAIGN_DELIVERY_STATES[$filter]);
        $deliveries = query(
            "SELECT * FROM $deliveryTable WHERE campaign_id = ?" . ($filtered ? ' AND status = ?' : '') . " ORDER BY id LIMIT 51 OFFSET $offset",
            $filtered ? [$id, $filter] : [$id]
        )->fetchAll();
    ?>
        <section class="admin-panel">
            <h2>Stan kampanii</h2>
            <p><strong><?= h(CAMPAIGN_STATES[$state]) ?></strong> · Start <?= h(correspondenceLocal($campaign['starts_at'])) ?> ·
                Okno <?= h($campaign['window_start']) ?>–<?= h($campaign['window_end']) ?> (PL) · Co <?= h($campaign['interval_minutes']) ?> min.</p>
            <?php if ($isOffer): ?>
                <p>Jednorazowe oferty · Dni wysyłki <?= h(implode(', ', $weekdays)) ?>.</p>
                <p><strong>Potwierdzony zakres oferty</strong> <?= h($campaign['offer_scope']) ?></p>
                <p>Wybrane wpisy <?= h($counts['matched']) ?>. <?= $state === 'draft' ? 'Uprawnione przy aktualnej kontroli' : 'Zakwalifikowane przy zatwierdzeniu' ?> <?= h($counts['eligible']) ?>.</p>
            <?php else: ?>
                <p>Adresy zgodne z filtrami: <?= h($counts['matched']) ?>. <?= $state === 'draft' ? 'Uprawnione przy aktualnej kontroli:' : 'Zakwalifikowane przy zatwierdzeniu:' ?> <?= h($counts['eligible']) ?>.</p>
            <?php endif ?>
            <?php if ($campaign['pause_reason']): ?><p class="notice error"><?= h($campaign['pause_reason']) ?></p><?php endif ?>
            <?php if (in_array($state, ['approved', 'running', 'paused'], true) && correspondenceControl()['paused']): ?>
                <p class="notice">Globalna wysyłka handlowa jest wstrzymana. <a href="/admin/korespondencja">Sprawdź sterowanie i limity kolejki</a>.</p>
            <?php endif ?>
            <?php if ($state === 'running'): ?><p>Najwcześniejsza kolejna próba <?= h(correspondenceLocal($campaign['next_at'])) ?> (PL), w godzinach wysyłki.</p><?php endif ?>
            <?php if ($state === 'draft'): ?>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                    <input type="hidden" name="revision" value="<?= h($campaign['revision']) ?>">
                    <label class="choice"><input type="checkbox" name="reviewed" value="yes" required> Sprawdzono zapisany podgląd i wybór odbiorców.</label>
                    <?php if ($isOffer): ?><label class="choice"><input type="checkbox" name="scope_checked" value="yes" required> Treść jednorazowej oferty mieści się w udokumentowanym wspólnym zakresie.</label><?php endif ?>
                    <button class="button button-lime" name="action" value="approve">Zatwierdź całą kampanię</button>
                </form>
            <?php elseif (in_array($state, ['approved', 'running', 'paused'], true)): ?>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                    <input type="hidden" name="revision" value="<?= h($campaign['revision']) ?>">
                    <?php if ($state === 'approved'): ?><button class="button button-lime" name="action" value="start">Uruchom kampanię</button>
                    <?php elseif ($state === 'running'): ?><button class="button button-dark" name="action" value="pause">Wstrzymaj kampanię</button>
                    <?php else: ?><button class="button button-lime" name="action" value="resume">Wznów kampanię</button><?php endif ?>
                </form>
            <?php endif ?>
            <?php if (in_array($state, ['draft', 'approved', 'running', 'paused'], true)): ?>
                <form class="correspondence-request" method="post">
                    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                    <input type="hidden" name="revision" value="<?= h($campaign['revision']) ?>">
                    <label class="choice"><input type="checkbox" name="cancel_checked" value="yes" required> Anuluj wszystkie oczekujące wiadomości tej kampanii.</label>
                    <button class="button button-dark" name="action" value="cancel">Anuluj kampanię</button>
                </form>
            <?php endif ?>
        </section>

        <section class="admin-panel">
            <h2>Zapisany podgląd wiadomości</h2>
            <p><strong>Temat</strong> <?= h($campaign['subject']) ?></p>
            <iframe class="campaign-preview" title="Podgląd HTML wiadomości" sandbox srcdoc="<?= h(campaignEmailHtml($campaign, true)) ?>"></iframe>
            <form method="post" class="admin-actions">
                <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                <input type="hidden" name="revision" value="<?= h($campaign['revision']) ?>">
                <input type="hidden" name="nonce" value="<?= h(bin2hex(random_bytes(16))) ?>">
                <button class="button button-dark" name="action" value="test">Wyślij test na <?= h(CAMPAIGN_TEST_ADDRESS) ?></button>
            </form>
            <?php if ($tests): ?>
                <h3>Ostatnie testy</h3>
                <ul><?php foreach ($tests as $test): ?>
                    <li><?= h(correspondenceLocal($test['tested_at'])) ?> · <?= h(CAMPAIGN_DELIVERY_STATES[$test['status']]) ?>
                        <?php if ($test['last_error']): ?> · <?= h($test['last_error']) ?><?php endif ?></li>
                <?php endforeach ?></ul>
            <?php endif ?>
        </section>

        <?php if ($state === 'draft'): ?>
            <?php require ROOT . '/views/campaign-editor.php'; ?>
        <?php else: ?>
            <section class="admin-panel">
                <h2>Statystyki i historia SMTP</h2>
                <dl class="lead-data">
                    <?php if ($isOffer): ?>
                        <dt>Zakwalifikowane</dt><dd><?= h($counts['eligible']) ?></dd>
                        <dt>Oczekujące</dt><dd><?= h(($totals['pending'] ?? 0) + ($totals['sending'] ?? 0)) ?></dd>
                        <dt>Przyjęte przez SMTP</dt><dd><?= h($totals['accepted'] ?? 0) ?></dd>
                        <dt>Pominięte</dt><dd><?= h(($totals['blocked'] ?? 0) + ($totals['cancelled'] ?? 0)) ?></dd>
                        <dt>Błędy</dt><dd><?= h(($totals['failed'] ?? 0) + ($totals['unknown'] ?? 0)) ?></dd>
                    <?php else: ?>
                        <?php foreach (CAMPAIGN_DELIVERY_STATES as $key => $label): ?><dt><?= h($label) ?></dt><dd><?= h($totals[$key] ?? 0) ?></dd><?php endforeach ?>
                    <?php endif ?>
                </dl>
                <p>Przyjęcie przez serwer SMTP nie potwierdza dostarczenia do skrzynki.</p>
                <form method="get" class="admin-actions">
                    <label class="field">Status wysyłki<select name="stan">
                        <option value="">Wszystkie statusy</option>
                        <?php foreach (CAMPAIGN_DELIVERY_STATES as $key => $label): ?>
                            <option value="<?= h($key) ?>" <?= $filter === $key ? 'selected' : '' ?>><?= h($label) ?></option>
                        <?php endforeach ?>
                    </select></label>
                    <button class="button button-dark">Filtruj historię</button>
                </form>
                <?php if ($deliveries): ?>
                    <div class="table-wrap" tabindex="0" role="region" aria-label="Wysyłki i błędy SMTP">
                        <table><thead><tr><th scope="col">Odbiorca</th><th scope="col">Status</th><th scope="col">Próba (PL)</th><th scope="col">Szczegóły</th></tr></thead><tbody>
                            <?php foreach (array_slice($deliveries, 0, 50) as $delivery): ?>
                                <tr><td><a href="/admin/odbiorcy/<?= h($delivery['prospect_id']) ?>"><?= h($delivery['recipient_name']) ?></a>
                                    <small><?= h($delivery['recipient_email']) ?></small>
                                    <?php if ($isOffer): ?><small><a href="<?= h(CONVERSATIONS_ROUTE . '/' . $delivery['conversation_id']) ?>">Rozmowa #<?= h($delivery['conversation_id']) ?></a></small><?php endif ?></td>
                                    <td><?= h(CAMPAIGN_DELIVERY_STATES[$delivery['status']]) ?></td>
                                    <td><?= h(correspondenceLocal($delivery['attempted_at']) ?: '—') ?></td>
                                    <td><?= h($delivery['last_error'] ?? '') ?></td></tr>
                            <?php endforeach ?>
                        </tbody></table>
                    </div>
                    <nav class="admin-actions pagination" aria-label="Strony historii kampanii">
                        <?php if ($page > 1): ?><a href="?<?= h(http_build_query(['stan' => $filter, 'strona' => $page - 1])) ?>">Poprzednia</a><?php endif ?>
                        <?php if (count($deliveries) > 50): ?><a href="?<?= h(http_build_query(['stan' => $filter, 'strona' => $page + 1])) ?>">Następna</a><?php endif ?>
                    </nav>
                <?php else: ?><p>Brak wysyłek dla wybranego statusu.</p><?php endif ?>
            </section>
        <?php endif ?>

    <?php elseif ($screen === 'consents'): ?>
        <form method="post" enctype="multipart/form-data" class="admin-panel">
            <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
            <h2>Plik CSV UTF-8</h2>
            <p>Wpisz adres z bazy odbiorców, datę w formacie RRRR-MM-DD oraz dowód i zakres zgody na e-mail handlowy od NOVENTIS. Maksymalnie 500 rekordów i 1 MB.</p>
            <p><code>email;data_zgody;dowod_zgody</code></p>
            <label class="field">CSV ze zgodami<input type="file" name="csv" accept=".csv,text/csv" required></label>
            <label class="choice"><input type="checkbox" name="verified" value="yes" required> Weryfikuję, że każdy wpis zawiera udokumentowaną zgodę dla tego adresu.</label>
            <button class="button button-lime" name="action" value="import">Importuj zgody</button>
        </form>

    <?php elseif ($screen === 'queue'):
        $enabled = (bool) query('SELECT token_hash IS NOT NULL FROM mail_scheduler WHERE id = 1')->fetchColumn();
        $token = $_SESSION['new_mail_scheduler_token'] ?? null;
        unset($_SESSION['new_mail_scheduler_token']);
    ?>
        <section class="admin-panel">
            <h2>Przetwarzanie z panelu</h2>
            <form method="post" data-mail-poll>
                <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                <div class="admin-actions">
                    <button class="button button-lime" name="action" value="tick">Przetwórz kolejkę teraz</button>
                    <button type="button" class="button button-dark" data-poll-toggle hidden>Włącz automatyczne przetwarzanie</button>
                </div>
                <p>Tryb automatyczny wykonuje krok co minutę, gdy ta karta jest otwarta i sesja administratora działa.</p>
                <p data-poll-status role="status"></p>
            </form>
        </section>
        <section class="admin-panel">
            <h2>Harmonogram HTTPS</h2>
            <p><?= $enabled ? 'Klucz harmonogramu jest aktywny.' : 'Harmonogram zewnętrzny jest wyłączony.' ?></p>
            <p>Ustaw cykliczne żądanie POST do <code><?= h(appUrl('/api/kolejka-pocztowa')) ?></code> z nagłówkiem <code>Authorization: Bearer KLUCZ</code>.</p>
            <?php if ($token): ?><p class="notice">Klucz wyświetla się raz. Zapisz go w ustawieniach swojego harmonogramu.</p>
                <label class="field">Klucz harmonogramu<input readonly value="<?= h($token) ?>" autocomplete="off"></label>
            <?php endif ?>
            <form method="post" class="admin-actions">
                <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                <button class="button button-dark" name="action" value="rotate-token"><?= $enabled ? 'Zastąp klucz harmonogramu' : 'Utwórz klucz harmonogramu' ?></button>
                <?php if ($enabled): ?><button class="button button-dark" name="action" value="disable-token">Wyłącz endpoint</button><?php endif ?>
            </form>
        </section>
    <?php endif ?>
<?php else: ?><a href="/admin/kampanie">Wróć do listy kampanii</a><?php endif ?>
