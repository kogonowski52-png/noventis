<div class="admin-actions">
    <a href="/admin/korespondencja">Kolejka i historia</a>
    <?php if ($screen !== 'list' && $screen !== 'migration'): ?><a href="<?= h(CONVERSATIONS_ROUTE) ?>">Rejestr rozmów</a><?php endif ?>
    <?php if ($screen === 'list'): ?><a class="button button-lime" href="<?= h(CONVERSATIONS_ROUTE) ?>/import">Importuj rozmowy z CSV</a><?php endif ?>
</div>
<?php if ($screen === 'migration'): ?>
    <p class="notice">Rejestr rozmów wymaga migracji 007. Przejdź do <a href="/admin/aktualizacja">aktualizacji bazy danych</a>.</p>

<?php elseif ($screen === 'list'): ?>
    <form method="get" class="admin-panel">
        <h2>Filtry rejestru</h2>
        <div class="field-grid">
            <label class="field">E-mail lub nazwa odbiorcy<input name="szukaj" value="<?= h($filters['szukaj']) ?>" maxlength="160"></label>
            <label class="field">Status deklaracji<input name="status" value="<?= h($filters['status']) ?>" maxlength="160"></label>
            <label class="field">Kategorie odbiorców<select name="kategoria[]" multiple size="4">
                <?php foreach (PROSPECT_CATEGORIES as $key => $label): ?>
                    <option value="<?= h($key) ?>" <?= in_array($key, $filters['kategoria'], true) ? 'selected' : '' ?>><?= h($label) ?></option>
                <?php endforeach ?>
            </select><small>Pusty wybór obejmuje wszystkie kategorie.</small></label>
            <label class="field">Weryfikacja<select name="weryfikacja">
                <option value="">Wszystkie wpisy</option>
                <?php foreach (CONVERSATION_STATES as $key => $label): ?>
                    <option value="<?= h($key) ?>" <?= $filters['weryfikacja'] === $key ? 'selected' : '' ?>><?= h($label) ?></option>
                <?php endforeach ?>
            </select></label>
            <label class="field">Rozmowy od<input type="date" name="od" value="<?= h($filters['od']) ?>"></label>
            <label class="field">Rozmowy do<input type="date" name="do" value="<?= h($filters['do']) ?>"></label>
        </div>
        <div class="admin-actions">
            <button class="button button-dark">Filtruj rozmowy</button>
            <a href="<?= h(CONVERSATIONS_ROUTE) ?>">Wyczyść filtry</a>
            <a href="<?= h(CONVERSATIONS_ROUTE . '/eksport.csv?' . http_build_query($filters)) ?>">Pobierz wyniki CSV</a>
        </div>
    </form>
    <?php if ($items): ?>
        <?php $bulkEnabled = offerCampaignsReady(); ?>
        <?php if ($bulkEnabled): ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                <div class="admin-panel">
                    <label class="field">Zakres zaznaczenia<select name="selection_mode">
                        <option value="marked">Zaznaczone wpisy</option>
                        <option value="page">Wszystkie widoczne wpisy</option>
                        <option value="filtered">Wszystkie wyniki aktualnego filtrowania</option>
                    </select></label>
                    <div class="admin-actions">
                        <button class="button button-dark" name="action" value="select-verify">Zweryfikuj zbiorczo</button>
                        <button class="button button-lime" name="action" value="select-campaign">Nowa kampania jednorazowych ofert</button>
                    </div>
                </div>
        <?php endif ?>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Rejestr rozmów">
            <table><thead><tr><?php if ($bulkEnabled): ?><th scope="col">Wybór</th><?php endif ?><th scope="col">Data rozmowy</th><th scope="col">Odbiorca</th><th scope="col">Status deklaracji</th><th scope="col">Weryfikacja</th></tr></thead><tbody>
                <?php foreach (array_slice($items, 0, 50) as $item): ?>
                    <tr>
                        <?php if ($bulkEnabled): ?><td><input type="checkbox" name="conversation[]" value="<?= h($item['id']) ?>" aria-label="Zaznacz wpis <?= h($item['id']) ?>, <?= h($item['email']) ?>"></td><?php endif ?>
                        <td><a href="<?= h(CONVERSATIONS_ROUTE . '/' . $item['id']) ?>"><?= h($item['conversation_on']) ?> · wpis #<?= h($item['id']) ?></a></td>
                        <td><?= h($item['name']) ?><small><?= h($item['email']) ?></small></td>
                        <td><?= h($item['declared_status']) ?></td>
                        <td><?= h(CONVERSATION_STATES[$item['review_state']]) ?></td>
                    </tr>
                <?php endforeach ?>
            </tbody></table>
        </div>
        <?php if ($bulkEnabled): ?></form><?php else: ?>
            <p class="notice">Zbiorcza obsługa wymaga migracji 008. <a href="/admin/aktualizacja">Aktualizacja bazy danych</a></p>
        <?php endif ?>
    <?php else: ?><p class="notice">Brak rozmów pasujących do filtrów.</p><?php endif ?>
    <?php if ($page > 1 || count($items) > 50): ?>
        <nav class="admin-actions pagination" aria-label="Strony rejestru rozmów">
            <?php if ($page > 1): ?><a href="?<?= h(http_build_query($filters + ['strona' => $page - 1])) ?>">Poprzednia</a><?php endif ?>
            <?php if (count($items) > 50): ?><a href="?<?= h(http_build_query($filters + ['strona' => $page + 1])) ?>">Następna</a><?php endif ?>
        </nav>
    <?php endif ?>

<?php elseif ($screen === 'batch'):
    $reviewable = array_filter($rows, static fn(array $row): bool => $row['review_state'] === 'pending'
        && (int) $row['revision'] === (int) $batch['ids'][$row['id']] && offerCandidateProblem($row) === null);
?>
    <section class="admin-panel">
        <h2>Weryfikacja jednorazowych ofert</h2>
        <p>Wybrano <?= h(count($batch['ids'])) ?> wpisów. Do sprawdzenia <?= h(count($reviewable)) ?>.</p>
        <?php if ($reviewable): ?>
            <p>Użyj wspólnego zakresu i podaj odniesienie do wykazu, który pozwala odnaleźć dokumentację dla każdego adresu i daty rozmowy. Sprawdź każdy wpis z uwzględnieniem kanału e-mail i zakresu oferty.</p>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                <input type="hidden" name="selection_token" value="<?= h($token) ?>">
                <label class="field">Wspólny potwierdzony zakres oferty<textarea name="verified_scope" rows="3" maxlength="1000" required></textarea></label>
                <label class="field">Wykaz dokumentacji<textarea name="evidence" rows="4" maxlength="1000" required></textarea></label>
                <label class="choice"><input type="checkbox" name="verified" value="yes" required> Dokumentacja każdego wpisu do sprawdzenia obejmuje jedną ofertę e-mail na ten adres we wskazanym zakresie.</label>
                <button class="button button-lime" name="action" value="verify-selection">Zatwierdź udokumentowane uprawnienia</button>
            </form>
        <?php endif ?>
    </section>
    <?php if ($reviewable): ?>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Wpisy do weryfikacji">
            <table><thead><tr><th scope="col">Rozmowa</th><th scope="col">Adres e-mail</th><th scope="col">Zakres deklarowany</th></tr></thead><tbody>
                <?php foreach ($reviewable as $item): ?>
                    <tr><td><a href="<?= h(CONVERSATIONS_ROUTE . '/' . $item['id']) ?>"><?= h($item['conversation_on']) ?> · #<?= h($item['id']) ?></a></td>
                        <td><?= h($item['email']) ?></td><td><?= h($item['declared_scope']) ?></td></tr>
                <?php endforeach ?>
            </tbody></table>
        </div>
    <?php endif ?>

<?php elseif ($screen === 'import'): ?>
    <?php if ($report): [$counts, $issues] = $report; ?>
        <section class="admin-panel" aria-labelledby="import-report">
            <h2 id="import-report">Podsumowanie importu</h2>
            <dl class="lead-data">
                <dt>Sprawdzono</dt><dd><?= h($counts['total']) ?></dd>
                <dt>Dodano do weryfikacji</dt><dd><?= h($counts['added']) ?></dd>
                <dt>Duplikaty</dt><dd><?= h($counts['duplicates']) ?></dd>
                <dt>Błędne rekordy</dt><dd><?= h($counts['invalid']) ?></dd>
                <dt>Adresy spoza bazy</dt><dd><?= h($counts['missing']) ?></dd>
            </dl>
            <?php if ($issues): ?>
                <h3>Pominięte rekordy</h3>
                <?php if ($counts['duplicates'] + $counts['invalid'] + $counts['missing'] > count($issues)): ?>
                    <p>Wyświetlono pierwszych <?= h(count($issues)) ?> pominiętych rekordów.</p>
                <?php endif ?>
                <ul><?php foreach ($issues as $record => $reason): ?>
                    <li>Rekord <?= h($record) ?> · <?= h($reason) ?></li>
                <?php endforeach ?></ul>
            <?php endif ?>
            <a href="<?= h(CONVERSATIONS_ROUTE) ?>?weryfikacja=pending">Przejdź do wpisów oczekujących na weryfikację</a>
        </section>
    <?php endif ?>
    <form method="post" class="admin-panel" enctype="multipart/form-data">
        <h2>Plik CSV</h2>
        <p>Użyj UTF-8 i separatora średnikowego. Plik może zawierać do <?= h(CONVERSATION_CSV_MAX_ROWS) ?> rekordów i mieć do 2 MB. Odbiorcy muszą już istnieć w bazie.</p>
        <p>Podaj datę w formacie RRRR-MM-DD. Poprawne wpisy trafią do weryfikacji. Uprawnienie do wysyłki wymaga osobnego sprawdzenia dokumentacji rozmowy.</p>
        <pre class="correspondence-body"><?= h(implode(';', array_keys(CONVERSATION_FIELDS))) ?></pre>
        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
        <label class="field">Plik rozmów CSV<input type="file" name="csv" accept=".csv,text/csv" required></label>
        <button class="button button-lime" name="action" value="import">Importuj rozmowy</button>
    </form>

<?php elseif ($screen === 'detail'):
    $stored = $_SESSION['conversation_unsaved'] ?? null;
    unset($_SESSION['conversation_unsaved']);
    $old = $stored && $stored['id'] === $id && $stored['revision'] === (int) $conversation['revision'] ? $stored['fields'] : conversationData($conversation);
    $fields = array_combine(array_keys(CONVERSATION_FIELDS), $old);
    $today = (new DateTimeImmutable('today', new DateTimeZone('Europe/Warsaw')))->format('Y-m-d');
    $state = $conversation['review_state'];
    $events = query(
        'SELECT e.event, e.snapshot, e.created_at, a.email AS admin_email FROM prospect_conversation_events e
         JOIN admins a ON a.id = e.admin_id WHERE e.conversation_id = ? ORDER BY e.id DESC LIMIT 50', [$id]
    )->fetchAll();
?>
    <div class="admin-actions"><a href="/admin/odbiorcy/<?= h($conversation['prospect_id']) ?>">Karta odbiorcy · <?= h($conversation['name']) ?></a></div>
    <div class="admin-columns correspondence-columns">
        <form method="post" class="admin-panel">
            <h2>Dane rozmowy</h2>
            <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
            <input type="hidden" name="revision" value="<?= h($conversation['revision']) ?>">
            <label class="field">Adres e-mail<input type="email" name="email" value="<?= h($fields['email']) ?>" required maxlength="254"></label>
            <label class="field">Data deklarowanej rozmowy<input type="date" name="data_deklarowanej_rozmowy" value="<?= h($fields['data_deklarowanej_rozmowy']) ?>" min="1900-01-01" max="<?= h($today) ?>" required></label>
            <label class="field">Status deklaracji<input name="status_deklaracji" value="<?= h($fields['status_deklaracji']) ?>" required maxlength="160"></label>
            <label class="field">Osoba lub funkcja<input name="osoba_lub_funkcja" value="<?= h($fields['osoba_lub_funkcja']) ?>" maxlength="255"></label>
            <label class="field">Zakres deklarowany<textarea name="zakres_deklarowany" rows="4" maxlength="1000"><?= h($fields['zakres_deklarowany']) ?></textarea></label>
            <label class="field">Notatka z rozmowy<textarea name="notatka_z_rozmowy" rows="5" maxlength="4000"><?= h($fields['notatka_z_rozmowy']) ?></textarea></label>
            <p>Zapis zmian zachowuje poprzednią treść w historii i kieruje wpis do ponownej weryfikacji.</p>
            <button class="button button-dark" name="action" value="save">Zapisz pola rozmowy</button>
        </form>
        <section class="admin-panel">
            <h2>Weryfikacja uprawnień</h2>
            <p class="notice"><strong><?= h(CONVERSATION_STATES[$state]) ?></strong><?php if ($conversation['excluded_at'] !== null): ?> · adres na liście wykluczeń<?php endif ?></p>
            <?php if ($conversation['used_message'] !== null): ?>
                <p>Jednorazową ofertę wykorzystano przy <a href="/admin/korespondencja/<?= h($conversation['used_message']) ?>">próbie wysyłki SMTP</a>.</p>
            <?php endif ?>
            <?php if ($state === 'pending'): ?>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                    <input type="hidden" name="revision" value="<?= h($conversation['revision']) ?>">
                    <label class="field">Wynik weryfikacji<select name="decision" required>
                        <option value="">Wybierz wynik</option>
                        <?php foreach (array_slice(CONVERSATION_STATES, 1, null, true) as $key => $label): ?>
                            <option value="<?= h($key) ?>"><?= h($label) ?></option>
                        <?php endforeach ?>
                    </select></label>
                    <label class="field">Potwierdzony zakres kontaktu<textarea name="verified_scope" rows="4" maxlength="1000"><?= h($conversation['declared_scope']) ?></textarea></label>
                    <label class="field">Dokumentacja weryfikacji<textarea name="evidence" required rows="4" maxlength="1000"></textarea></label>
                    <label class="choice"><input type="checkbox" name="verified" value="yes"> Dokumentacja potwierdza wybrany rodzaj kontaktu e-mail i wskazany zakres dla tego adresu.</label>
                    <label class="choice"><input type="checkbox" name="full_marketing" value="yes"> Dokumentacja obejmuje zgodę na przyszłe kampanie e-mail NOVENTIS w pełnym zakresie ofert.</label>
                    <button class="button button-lime" name="action" value="verify">Zapisz wynik weryfikacji</button>
                </form>
            <?php else: ?>
                <dl class="lead-data">
                    <dt>Weryfikacja</dt><dd><?= h(correspondenceLocal($conversation['reviewed_at'])) ?></dd>
                    <?php if ($conversation['verified_scope'] !== null): ?><dt>Potwierdzony zakres</dt><dd><?= h($conversation['verified_scope']) ?></dd><?php endif ?>
                    <dt>Dokumentacja</dt><dd><?= h($conversation['review_evidence']) ?></dd>
                </dl>
                <?php if ($state === 'once'):
                    $availability = conversationOfferAvailability($conversation);
                    if ($availability === null): ?>
                        <a class="button button-lime" href="/admin/korespondencja/szkice?<?= h(http_build_query(['odbiorcy' => $conversation['prospect_id'], 'rozmowa' => $id])) ?>">Przygotuj jednorazową ofertę</a>
                    <?php elseif ($conversation['used_message'] === null): ?><p class="notice"><?= h($availability) ?></p><?php endif ?>
                <?php endif ?>
                <form method="post" class="correspondence-request">
                    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                    <input type="hidden" name="revision" value="<?= h($conversation['revision']) ?>">
                    <label class="choice"><input type="checkbox" name="confirmed" value="yes" required> Cofnij uprawnienie wynikające z tej weryfikacji.</label>
                    <button class="button button-dark" name="action" value="reset">Cofnij weryfikację</button>
                </form>
            <?php endif ?>
        </section>
    </div>

    <?php if ($events): ?>
        <section class="admin-panel">
            <h2>Historia zmian i weryfikacji</h2>
            <?php foreach ($events as $event):
                $snapshot = json_decode($event['snapshot'], true, flags: JSON_THROW_ON_ERROR);
                $label = ['edit' => 'Dane przed edycją', 'review' => 'Zapisana weryfikacja', 'reset' => 'Weryfikacja przed cofnięciem'][$event['event']];
            ?>
                <details>
                    <summary><?= h($label) ?> · <?= h(correspondenceLocal($event['created_at'])) ?> · <?= h($event['admin_email']) ?></summary>
                    <dl class="lead-data">
                        <?php foreach (CONVERSATION_FIELDS as $key => $name): ?><dt><?= h($name) ?></dt><dd><?= h($snapshot[$key]) ?></dd><?php endforeach ?>
                        <dt>Weryfikacja</dt><dd><?= h(CONVERSATION_STATES[$snapshot['review_state']]) ?></dd>
                        <?php if ($snapshot['verified_scope'] !== null): ?><dt>Potwierdzony zakres</dt><dd><?= h($snapshot['verified_scope']) ?></dd><?php endif ?>
                        <?php if ($snapshot['review_evidence'] !== null): ?><dt>Dokumentacja</dt><dd><?= h($snapshot['review_evidence']) ?></dd><?php endif ?>
                    </dl>
                </details>
            <?php endforeach ?>
        </section>
    <?php endif ?>
<?php else: ?><p class="notice">Nie znaleziono strony rejestru rozmów.</p><?php endif ?>
