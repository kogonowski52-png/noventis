<?php if ($screen === 'migration'): ?>
    <p class="notice">Baza wymaga migracji 005. Przejdź do <a href="/admin/aktualizacja">aktualizacji bazy danych</a>.</p>
<?php elseif ($screen === 'prospect-list'):
    $filters = prospectFilters();
    [$selection, $parameters] = prospectSelection(...array_values($filters));
    $page = max(1, min(100000, (int) correspondenceGet('strona')));
    $offset = ($page - 1) * 50;
    $rows = query(
        "SELECT p.*, c.decision AS consent $selection
         ORDER BY CASE WHEN p.distance_km <= 100 OR p.locality = 'Łomża' THEN 0 ELSE 1 END, p.name, p.id
         LIMIT 51 OFFSET $offset", $parameters
    )->fetchAll();
    $selectedFilters = http_build_query(array_filter($filters));
?>
    <div class="admin-actions">
        <a class="button button-lime" href="/admin/odbiorcy/nowy">Dodaj odbiorcę</a>
        <a class="button button-dark" href="/admin/odbiorcy/eksport.csv?<?= h($selectedFilters) ?>">Eksportuj wyniki CSV</a>
        <a href="/admin/korespondencja">Przejdź do korespondencji</a>
    </div>
    <form method="get" class="admin-panel field-grid">
        <label class="field">Szukaj<input name="szukaj" value="<?= h($filters['szukaj']) ?>" placeholder="Nazwa, e-mail lub miejscowość" maxlength="120"></label>
        <label class="field">Kategoria<select name="kategoria">
            <option value="">Wszystkie kategorie</option>
            <?php foreach (PROSPECT_CATEGORIES as $key => $label): ?>
                <option value="<?= h($key) ?>" <?= $filters['kategoria'] === $key ? 'selected' : '' ?>><?= h($label) ?></option>
            <?php endforeach ?>
        </select></label>
        <label class="field">Obszar<select name="obszar">
            <option value="">Wszystkie miejscowości</option>
            <option value="near" <?= $filters['obszar'] === 'near' ? 'selected' : '' ?>>Łomża i do 100 km</option>
        </select></label>
        <label class="field">Status adresu<select name="zgoda">
            <option value="">Wszystkie adresy</option>
            <?php foreach (['allowed' => 'Z aktywną zgodą', 'none' => 'Bez aktywnej zgody', 'excluded' => 'Wykluczone z wysyłki'] as $key => $label): ?>
                <option value="<?= h($key) ?>" <?= $filters['zgoda'] === $key ? 'selected' : '' ?>><?= h($label) ?></option>
            <?php endforeach ?>
        </select></label>
        <div><button class="button button-dark">Filtruj odbiorców</button></div>
    </form>

    <?php if (!$rows): ?>
        <p class="notice">Brak odbiorców pasujących do filtrów.</p>
    <?php else: ?>
        <form method="get" action="/admin/korespondencja/szkice">
            <div class="table-wrap" tabindex="0" role="region" aria-label="Wyniki wyszukiwania odbiorców">
                <table><thead><tr><th scope="col">Wybierz</th><th scope="col">Odbiorca</th><th scope="col">Lokalizacja</th><th scope="col">Status adresu</th></tr></thead><tbody>
                    <?php foreach (array_slice($rows, 0, 50) as $row): ?>
                        <tr>
                            <td><input type="checkbox" name="odbiorcy[]" value="<?= h($row['id']) ?>" aria-label="<?= h('Wybierz ' . $row['name']) ?>"></td>
                            <td><a href="/admin/odbiorcy/<?= h($row['id']) ?>"><?= h($row['name']) ?></a><small><?= h($row['email']) ?> · <?= h(PROSPECT_CATEGORIES[$row['category']]) ?></small></td>
                            <td><?= h($row['locality']) ?><?php if ($row['distance_km'] !== null): ?><small><?= h($row['distance_km']) ?> km od Łomży</small><?php endif ?></td>
                            <td><?= $row['excluded_at'] !== null ? 'Wykluczony' : ($row['consent'] === 'granted' ? 'Zgoda zapisana' : 'Brak aktywnej zgody') ?></td>
                        </tr>
                    <?php endforeach ?>
                </tbody></table>
            </div>
            <div class="admin-actions"><button class="button button-lime">Przygotuj szkice dla zaznaczonych</button></div>
        </form>
        <nav class="admin-actions pagination" aria-label="Strony bazy odbiorców">
            <?php if ($page > 1): ?><a href="?<?= h(http_build_query($filters + ['strona' => $page - 1])) ?>">Poprzednia</a><?php endif ?>
            <?php if (count($rows) > 50): ?><a href="?<?= h(http_build_query($filters + ['strona' => $page + 1])) ?>">Następna</a><?php endif ?>
        </nav>
    <?php endif ?>

    <form method="post" enctype="multipart/form-data" class="admin-panel">
        <h2>Import CSV</h2>
        <p>Plik UTF-8, maksymalnie 500 rekordów. Użyj nagłówka i kodów kategorii z eksportu. Oddziel kolumny średnikiem albo przecinkiem.</p>
        <p><code><?= h(implode(';', PROSPECT_CSV_FIELDS)) ?></code></p>
        <details><summary>Kody kategorii do importu</summary>
            <ul><?php foreach (PROSPECT_CATEGORIES as $key => $label): ?><li><code><?= h($key) ?></code> — <?= h($label) ?></li><?php endforeach ?></ul>
        </details>
        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
        <label class="field">Plik odbiorców CSV<input type="file" name="csv" accept=".csv,text/csv" required></label>
        <button class="button button-dark" name="action" value="import">Importuj CSV</button>
    </form>
<?php elseif (in_array($screen, ['new-prospect', 'prospect'], true)):
    $existing = $screen === 'prospect';
    $prospect ??= [];
?>
    <div class="admin-actions">
        <a href="/admin/odbiorcy">Baza potencjalnych klientów</a>
        <?php if ($existing): ?><a class="button button-lime" href="/admin/korespondencja/szkice?odbiorcy=<?= h($prospectId) ?>">Przygotuj wiadomość</a><?php endif ?>
        <?php if ($existing && conversationsReady()): ?><a href="/admin/korespondencja/rozmowy?<?= h(http_build_query(['szukaj' => $prospect['email']])) ?>">Rozmowy z odbiorcą</a><?php endif ?>
    </div>
    <form method="post" class="admin-panel field-grid">
        <h2 class="field-full"><?= $existing ? 'Dane odbiorcy' : 'Nowy odbiorca' ?></h2>
        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
        <?php if (!$existing && $leadId): ?>
            <input type="hidden" name="source_lead" value="<?= h($leadId) ?>">
            <p class="field-full">Dane z zapytania #<?= h($leadId) ?>. Źródło adresu nie jest zgodą na ofertę handlową.</p>
        <?php endif ?>
        <label class="field">Nazwa instytucji lub firmy<input name="nazwa" value="<?= h($prospect['name'] ?? '') ?>" required maxlength="180"></label>
        <label class="field">Kategoria<select name="kategoria" required>
            <option value="">Wybierz kategorię</option>
            <?php foreach (PROSPECT_CATEGORIES as $key => $label): ?>
                <option value="<?= h($key) ?>" <?= ($prospect['category'] ?? '') === $key ? 'selected' : '' ?>><?= h($label) ?></option>
            <?php endforeach ?>
        </select></label>
        <label class="field">Miejscowość<input name="miejscowosc" value="<?= h($prospect['locality'] ?? '') ?>" required maxlength="120"></label>
        <label class="field">Odległość od Łomży w km<input type="number" name="odleglosc_km" value="<?= h($prospect['distance_km'] ?? '') ?>" min="0" max="9999"></label>
        <label class="field">Adres e-mail<input type="email" name="email" value="<?= h($prospect['email'] ?? '') ?>" required maxlength="254" <?= $existing || $leadId ? 'readonly' : '' ?>></label>
        <label class="field">Źródło adresu e-mail<input name="zrodlo_email" value="<?= h($prospect['email_source'] ?? '') ?>" required maxlength="500"></label>
        <div><button class="button button-lime" name="action" value="save-prospect">Zapisz odbiorcę</button></div>
    </form>

    <?php if ($existing):
        $consents = query('SELECT decision, effective_on, evidence, recorded_at FROM prospect_consents WHERE prospect_id = ? ORDER BY id DESC', [$prospectId])->fetchAll();
        $requests = query('SELECT * FROM prospect_requests WHERE prospect_id = ? ORDER BY id DESC', [$prospectId])->fetchAll();
        $messages = query('SELECT id, subject, status, created_at, accepted_at FROM correspondence_messages WHERE prospect_id = ? ORDER BY id DESC LIMIT 50', [$prospectId])->fetchAll();
        $activity = query('SELECT * FROM prospect_activity WHERE prospect_id = ? ORDER BY id DESC LIMIT 100', [$prospectId])->fetchAll();
    ?>
    <div class="admin-columns correspondence-columns">
        <section class="admin-panel">
            <h2>Zgody handlowe</h2>
            <p>Status: <strong><?= $prospect['consent'] === 'granted' ? 'Aktywna zgoda' : 'Brak aktywnej zgody' ?></strong>. Publiczny adres nie jest dowodem zgody.</p>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                <label class="field">Decyzja<select name="decision"><option value="granted">Udzielono zgody</option><option value="revoked">Wycofano zgodę</option></select></label>
                <label class="field">Data decyzji<input type="date" name="effective_on" required></label>
                <label class="field">Źródło i zakres decyzji<textarea name="evidence" required maxlength="500" rows="2"></textarea></label>
                <label class="choice"><input type="checkbox" name="verified" value="yes"> Mam dowód udzielonej zgody obejmującej informacje handlowe NOVENTIS wysyłane na ten adres.</label>
                <button class="button button-dark" name="action" value="consent">Zapisz decyzję</button>
            </form>
            <?php if ($consents): ?>
                <h3 class="admin-subhead">Rejestr decyzji</h3>
                <ul><?php foreach ($consents as $consent): ?>
                    <li><time><?= h($consent['effective_on']) ?></time> · <?= $consent['decision'] === 'granted' ? 'Zgoda' : 'Wycofanie' ?> · <?= h($consent['evidence']) ?></li>
                <?php endforeach ?></ul>
            <?php endif ?>
        </section>
        <section class="admin-panel">
            <h2>Wykluczenie z wysyłki</h2>
            <p><?= $prospect['excluded_at'] === null ? 'Adres nie jest na liście wykluczonych.' : 'Wykluczony od ' . h(correspondenceLocal($prospect['excluded_at'])) . '.' ?></p>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                <label class="field">Powód<textarea name="reason" required maxlength="500" rows="2"></textarea></label>
                <?php if ($prospect['excluded_at'] === null): ?>
                    <button class="button button-dark" name="action" value="exclude">Wyklucz adres</button>
                <?php else: ?>
                    <button class="button button-dark" name="action" value="include">Zdejmij wykluczenie</button>
                <?php endif ?>
            </form>
        </section>
    </div>
    <section class="admin-panel">
        <h2>Otrzymane zapytania i zaproszenia</h2>
        <form method="post" class="field-grid">
            <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
            <label class="field">Numer zapytania z panelu<input type="number" min="1" name="source_lead" value="<?= $leadId ? h($leadId) : '' ?>"></label>
            <label class="field">Data otrzymania spoza panelu<input type="date" name="received_on"></label>
            <label class="field field-full">Dowód lub sygnatura zaproszenia spoza panelu<input name="reference" maxlength="500"></label>
            <label class="field field-full">Zakres odpowiedzi wynikający z zapytania<textarea name="scope" required maxlength="1000" rows="3"></textarea></label>
            <label class="choice field-full"><input type="checkbox" name="verified" value="yes"> W przypadku zapytania spoza panelu potwierdzam, że odbiorca rzeczywiście poprosił o odpowiedź w opisanym zakresie.</label>
            <div><button class="button button-dark" name="action" value="request">Zarejestruj zapytanie</button></div>
        </form>
        <?php foreach ($requests as $requestItem): ?>
            <article id="zapytanie-<?= h($requestItem['id']) ?>" class="correspondence-request">
                <h3><?= h($requestItem['reference']) ?></h3>
                <p><?= h($requestItem['received_on']) ?> · <?= h($requestItem['scope']) ?></p>
                <?php if ($requestItem['closed_at'] === null): ?>
                    <div class="admin-actions">
                        <a class="button button-lime" href="/admin/korespondencja/szkice?odbiorcy=<?= h($prospectId) ?>&amp;zaproszenie=<?= h($requestItem['id']) ?>">Przygotuj odpowiedź</a>
                        <form method="post">
                            <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                            <input type="hidden" name="request_id" value="<?= h($requestItem['id']) ?>">
                            <button class="button button-dark" name="action" value="close-request">Zamknij kontekst</button>
                        </form>
                    </div>
                <?php else: ?><p>Zamknięte.</p><?php endif ?>
            </article>
        <?php endforeach ?>
    </section>

    <section id="historia" class="admin-panel">
        <h2>Historia kontaktów</h2>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
            <label class="field">Treść notatki lub odpowiedzi<textarea name="body" required maxlength="8000" rows="3"></textarea></label>
            <div class="admin-actions">
                <button class="button button-dark" name="action" value="note">Dodaj notatkę</button>
                <button class="button button-dark" name="action" value="reply">Zapisz odpowiedź odbiorcy</button>
            </div>
        </form>
        <?php require ROOT . '/views/correspondence-activity.php'; ?>
        <?php if ($messages): ?>
            <h3>Ostatnie wiadomości</h3>
            <ul><?php foreach ($messages as $sent): ?>
                <li><a href="/admin/korespondencja/<?= h($sent['id']) ?>"><?= h($sent['subject']) ?></a>
                    · <?= h(CORRESPONDENCE_STATES[$sent['status']]) ?>
                    · <?= h(correspondenceLocal($sent['accepted_at'] ?? $sent['created_at'])) ?></li>
            <?php endforeach ?></ul>
        <?php endif ?>
    </section>
    <?php endif ?>
<?php else: ?><a href="/admin/odbiorcy">Wróć do bazy odbiorców</a><?php endif ?>
