<?php if ($screen === 'migration'): ?>
    <p class="notice">Korespondencja wymaga migracji 005. Przejdź do <a href="/admin/aktualizacja">aktualizacji bazy danych</a>.</p>
<?php elseif ($screen === 'message-list'):
    $control = correspondenceControl();
    $state = correspondenceGet('stan');
    $batch = correspondenceGet('zestaw');
    $page = max(1, min(100000, (int) correspondenceGet('strona')));
    $offset = ($page - 1) * 50;
    $params = [];
    $clauses = [];
    if (isset(CORRESPONDENCE_STATES[$state])) {
        $clauses[] = 'status = ?';
        $params[] = $state;
    }
    if (preg_match('/^[a-f0-9]{32}$/D', $batch)) {
        $clauses[] = 'batch_key = ?';
        $params[] = $batch;
    }
    $where = $clauses ? ' WHERE ' . implode(' AND ', $clauses) : '';
    $offerFlag = conversationsReady() ? ', EXISTS (SELECT 1 FROM conversation_offer_messages l WHERE l.message_id = m.id) AS one_offer' : '';
    $items = query("SELECT m.* $offerFlag FROM correspondence_messages m $where ORDER BY m.id DESC LIMIT 51 OFFSET $offset", $params)->fetchAll();
?>
    <div class="admin-actions">
        <a class="button button-lime" href="/admin/odbiorcy">Wybierz odbiorców</a>
        <a class="button button-dark" href="/admin/korespondencja/szablony">Szablony wiadomości</a>
        <a class="button button-dark" href="/admin/korespondencja/rozmowy">Rejestr rozmów</a>
    </div>
    <?php if ($control['paused']): ?>
        <p class="notice" role="status"><strong>Korespondencja wstrzymana.</strong> <?= h($control['pause_reason']) ?></p>
    <?php else: ?>
        <p class="notice">Kolejka przyjmuje zatwierdzone wiadomości z terminem wykonania w CRON-ie.</p>
    <?php endif ?>
    <div class="admin-columns correspondence-columns">
        <section class="admin-panel">
            <h2>Sterowanie kolejką</h2>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                <?php if ($control['paused']): ?>
                    <button class="button button-lime" name="action" value="resume-queue">Uruchom kolejkę korespondencji</button>
                <?php else: ?>
                    <button class="button button-dark" name="action" value="pause-queue">Wstrzymaj kolejkę korespondencji</button>
                <?php endif ?>
            </form>
            <form class="correspondence-request" method="post">
                <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                <label class="choice"><input type="checkbox" name="cancel_checked" value="yes" required> Anuluj wszystkie zatwierdzone i ręcznie wstrzymane wiadomości.</label>
                <button class="button button-dark" name="action" value="cancel-queue">Anuluj kolejkę korespondencji</button>
            </form>
        </section>
        <form method="post" class="admin-panel">
            <h2>Limity SMTP hostingu</h2>
            <p>Powiadomienia z formularzy mają pierwszeństwo. Limity zliczają wszystkie próby, również odrzucone, w ciągu ostatniej godziny i 24 godzin.</p>
            <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
            <div class="field-grid">
                <label class="field">Na godzinę<input type="number" name="hourly_limit" min="1" max="65535" value="<?= h($control['hourly_limit']) ?>" required></label>
                <label class="field">Na 24 godziny<input type="number" name="daily_limit" min="1" max="65535" value="<?= h($control['daily_limit']) ?>" required></label>
            </div>
            <p>Pozostałe próby w obecnych oknach: <?= h(correspondenceQuota()) ?>.</p>
            <button class="button button-dark" name="action" value="limits">Zapisz limity</button>
        </form>
    </div>

    <form method="get" class="admin-actions">
        <label class="field">Status wiadomości<select name="stan">
            <option value="">Wszystkie statusy</option>
            <?php foreach (CORRESPONDENCE_STATES as $key => $label): ?>
                <option value="<?= h($key) ?>" <?= $state === $key ? 'selected' : '' ?>><?= h($label) ?></option>
            <?php endforeach ?>
        </select></label>
        <?php if ($batch !== ''): ?><input type="hidden" name="zestaw" value="<?= h($batch) ?>"><a href="/admin/korespondencja">Pokaż wszystkie zestawy</a><?php endif ?>
        <button class="button button-dark">Filtruj wiadomości</button>
    </form>
    <?php if ($items): ?>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Wiadomości i historia wysyłki">
            <table><thead><tr><th scope="col">Temat</th><th scope="col">Adresat</th><th scope="col">Status</th><th scope="col">Termin (PL)</th><th scope="col">Przyjęcie SMTP (PL)</th></tr></thead><tbody>
                <?php foreach (array_slice($items, 0, 50) as $item): ?>
                    <tr>
                        <td><a href="/admin/korespondencja/<?= h($item['id']) ?>"><?= h($item['subject']) ?></a><small>#<?= h($item['id']) ?> · <?= !empty($item['one_offer']) ? 'Jednorazowa oferta' : ($item['request_id'] === null ? 'Informacja handlowa' : 'Odpowiedź na zapytanie') ?></small></td>
                        <td><?= h($item['recipient_name']) ?><small><?= h($item['recipient_email']) ?></small></td>
                        <td><?= h(CORRESPONDENCE_STATES[$item['status']]) ?></td>
                        <td><?= h(correspondenceLocal($item['scheduled_at'])) ?></td>
                        <td><?= h(correspondenceLocal($item['accepted_at']) ?: '—') ?></td>
                    </tr>
                <?php endforeach ?>
            </tbody></table>
        </div>
        <nav class="admin-actions pagination" aria-label="Strony kolejki">
            <?php if ($page > 1): ?><a href="?<?= h(http_build_query(['stan' => $state, 'zestaw' => $batch, 'strona' => $page - 1])) ?>">Poprzednia</a><?php endif ?>
            <?php if (count($items) > 50): ?><a href="?<?= h(http_build_query(['stan' => $state, 'zestaw' => $batch, 'strona' => $page + 1])) ?>">Następna</a><?php endif ?>
        </nav>
    <?php else: ?><p class="notice">Brak wiadomości pasujących do filtrów.</p><?php endif ?>

<?php elseif ($screen === 'compose'):
    $old = $_SESSION['correspondence_draft_input'] ?? [];
    unset($_SESSION['correspondence_draft_input']);
    $schedule = (new DateTimeImmutable('now', new DateTimeZone('Europe/Warsaw')))->format('Y-m-d\TH:i');
?>
    <div class="admin-actions"><a href="/admin/odbiorcy">Baza odbiorców</a><a href="/admin/korespondencja">Kolejka i historia</a></div>
    <?php if ($request): ?>
        <p class="notice">Powiązane zapytanie: <?= h($request['reference']) ?> · <?= h($request['received_on']) ?>. Treść odpowiedzi powinna odpowiadać udokumentowanemu zakresowi.</p>
    <?php elseif ($offer): ?>
        <p class="notice"><a href="/admin/korespondencja/rozmowy/<?= h($offer['id']) ?>">Zweryfikowana rozmowa</a> · <?= h($offer['conversation_on']) ?>. Jednorazowa oferta musi mieścić się w potwierdzonym zakresie.</p>
    <?php else: ?>
        <form method="get" class="admin-panel admin-actions">
            <input type="hidden" name="odbiorcy" value="<?= h(implode(',', $ids)) ?>">
            <label class="field">Szablon<select name="szablon">
                <?php foreach ($templates as $key => $choice): ?><option value="<?= h($key) ?>" <?= $templateKey === $key ? 'selected' : '' ?>><?= h($choice['name']) ?></option><?php endforeach ?>
            </select></label>
            <button class="button button-dark">Wczytaj szablon</button>
        </form>
    <?php endif ?>
    <form method="post" class="admin-panel">
        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
        <input type="hidden" name="batch" value="<?= h($old['batch'] ?? bin2hex(random_bytes(16))) ?>">
        <input type="hidden" name="request_id" value="<?= h($requestId ?: '') ?>">
        <?php if ($offer): ?><input type="hidden" name="conversation_id" value="<?= h($offer['id']) ?>"><?php endif ?>
        <h2>Odbiorcy i podstawy wysyłki</h2>
        <ul><?php foreach ($recipients as $recipient): ?>
            <li>
                <input type="hidden" name="recipient[]" value="<?= h($recipient['id']) ?>">
                <strong><?= h($recipient['name']) ?></strong> · <?= h($recipient['email']) ?> ·
                <?= h($offer ? 'Uprawnienie do jednej oferty' : (correspondenceEligibility($recipient, $request) ?? ($request ? 'Otrzymane zapytanie' : 'Aktywna zgoda'))) ?>
            </li>
        <?php endforeach ?></ul>
        <p>W temacie i treści możesz użyć <code>{{instytucja}}</code> i <code>{{uslugi}}</code>. Szkice można edytować osobno przed zatwierdzeniem.</p>
        <label class="field">Zakres usług<textarea name="scope" aria-label="Zakres usług" required maxlength="1000" rows="3"><?= h($old['scope'] ?? ($request['scope'] ?? $offer['verified_scope'] ?? correspondenceServices())) ?></textarea></label>
        <label class="field">Temat<input name="subject" required maxlength="200" value="<?= h($old['subject'] ?? $template['subject']) ?>"></label>
        <label class="field">Treść<textarea name="body" aria-label="Treść" required maxlength="12000" rows="10"><?= h($old['body'] ?? $template['body']) ?></textarea></label>
        <label class="field">Planowana wysyłka (czas polski)<input type="datetime-local" name="schedule" value="<?= h($old['schedule'] ?? $schedule) ?>" required></label>
        <button class="button button-lime" name="action" value="create-drafts">Zapisz indywidualne szkice</button>
    </form>

<?php elseif ($screen === 'message'):
    $state = $message['status'];
    $problem = $offer
        ? (in_array($state, ['draft', 'queued', 'paused', 'blocked'], true) ? conversationOfferEligibility($offer, $message) : null)
        : correspondenceEligibility($prospect, $request);
    $activity = query('SELECT * FROM prospect_activity WHERE message_id = ? ORDER BY id DESC LIMIT 100', [$messageId])->fetchAll();
    $attempts = query('SELECT * FROM mail_attempts WHERE message_id = ? ORDER BY id DESC LIMIT 50', [$messageId])->fetchAll();
?>
    <div class="admin-actions">
        <a href="/admin/korespondencja">Kolejka i historia</a>
        <a href="/admin/odbiorcy/<?= h($prospect['id']) ?>">Karta odbiorcy</a>
    </div>
    <div class="admin-columns correspondence-columns">
        <section class="admin-panel">
            <h2>Podgląd przed wysłaniem</h2>
            <dl class="lead-data">
                <dt>Nadawca</dt><dd>NOVENTIS PSA – Biuro · <?= h(COMPANY_EMAIL) ?></dd>
                <dt>Odbiorca</dt><dd><?= h($message['recipient_name']) ?> · <?= h($message['recipient_email']) ?></dd>
                <dt>Temat</dt><dd><?= h($message['subject']) ?></dd>
                <dt>Podstawa</dt><dd><?php if ($offer): ?><a href="/admin/korespondencja/rozmowy/<?= h($offer['id']) ?>">Jednorazowa oferta po rozmowie</a><?php else: ?><?= h($request ? $request['reference'] : 'Zgoda na informację handlową') ?><?php endif ?></dd>
                <?php if ($request): ?><dt>Zakres zapytania</dt><dd><?= h($request['scope']) ?></dd><?php endif ?>
                <?php if ($offer && $offer['verified_scope'] !== null): ?><dt>Potwierdzony zakres rozmowy</dt><dd><?= h($offer['verified_scope']) ?></dd><?php endif ?>
                <dt>Status</dt><dd><?= h(CORRESPONDENCE_STATES[$state]) ?></dd>
                <dt>Termin (PL)</dt><dd><?= h(correspondenceLocal($message['scheduled_at'])) ?></dd>
                <?php if ($message['accepted_at']): ?><dt>Przyjęcie SMTP (PL)</dt><dd><?= h(correspondenceLocal($message['accepted_at'])) ?></dd><?php endif ?>
                <?php if ($message['confirmed_at']): ?><dt>Potwierdzenie (PL)</dt><dd><?= h(correspondenceLocal($message['confirmed_at'])) ?></dd><?php endif ?>
            </dl>
            <?php if ($problem !== null): ?><p class="notice error"><?= h($problem) ?></p><?php endif ?>
            <?php if ($message['last_error']): ?><p class="notice error"><?= h($message['last_error']) ?></p><?php endif ?>
            <pre class="correspondence-body"><?= h(correspondenceBody($message)) ?></pre>
        </section>

        <?php if (in_array($state, ['draft', 'queued', 'paused', 'blocked', 'failed'], true)): ?>
            <section class="admin-panel">
                <h2>Edycja wiadomości</h2>
                <?php if ($state === 'queued' || $state === 'paused'): ?><p>Zapis zmian przywraca szkic do ponownego zatwierdzenia.</p><?php endif ?>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                    <input type="hidden" name="revision" value="<?= h($message['revision']) ?>">
                    <label class="field">Temat<input name="subject" value="<?= h($message['subject']) ?>" required maxlength="200"></label>
                    <label class="field">Treść<textarea name="body" aria-label="Treść" rows="10" required maxlength="12000"><?= h($message['body']) ?></textarea></label>
                    <label class="field">Planowana wysyłka (czas polski)<input type="datetime-local" name="schedule" value="<?= h(correspondenceLocal($message['scheduled_at'], 'Y-m-d\TH:i')) ?>" required></label>
                    <button class="button button-dark" name="action" value="save-message">Zapisz szkic</button>
                </form>

                <?php if (in_array($state, ['draft', 'paused'], true) && $problem === null): ?>
                    <form method="post" class="correspondence-request">
                        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                        <input type="hidden" name="revision" value="<?= h($message['revision']) ?>">
                        <label class="choice"><input type="checkbox" name="reviewed" value="yes" required> <?= $offer ? 'Sprawdzono adresata i zgodność zapisanej treści z potwierdzonym zakresem jednorazowej oferty.' : 'Sprawdzono adresata, podgląd zapisanej treści i podstawę wysyłki.' ?></label>
                        <button class="button button-lime" name="action" value="approve">Zatwierdź do wysyłki</button>
                    </form>
                <?php endif ?>
                <form method="post" class="admin-actions">
                    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                    <input type="hidden" name="revision" value="<?= h($message['revision']) ?>">
                    <?php if ($state === 'queued'): ?><button class="button button-dark" name="action" value="pause-message">Wstrzymaj wiadomość</button><?php endif ?>
                    <button class="button button-dark" name="action" value="cancel-message">Anuluj wiadomość</button>
                </form>
            </section>
        <?php endif ?>
    </div>

    <?php if ($attempts): ?>
        <section class="admin-panel">
            <h2>Próby SMTP</h2>
            <ul><?php foreach ($attempts as $attempt): ?>
                <li><?= h(correspondenceLocal($attempt['attempted_at'])) ?> ·
                    <?= h(CORRESPONDENCE_STATES[$attempt['result']] ?? 'Rozpoczęta') ?>
                    <?php if ($attempt['error']): ?> · <?= h($attempt['error']) ?><?php endif ?>
                </li>
            <?php endforeach ?></ul>
        </section>
    <?php endif ?>

    <section class="admin-panel">
        <h2>Odpowiedzi i notatki</h2>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
            <input type="hidden" name="revision" value="<?= h($message['revision']) ?>">
            <label class="field">Treść wpisu lub dowód dostarczenia<textarea name="evidence" required maxlength="8000" rows="4"></textarea></label>
            <div class="admin-actions">
                <button class="button button-dark" name="action" value="note">Dodaj notatkę</button>
                <button class="button button-dark" name="action" value="reply">Zapisz odpowiedź odbiorcy</button>
                <?php if (in_array($state, ['accepted', 'unknown'], true)): ?>
                    <button class="button button-dark" name="action" value="confirm-delivery">Potwierdź dostarczenie</button>
                <?php endif ?>
                <?php if (in_array($state, ['accepted', 'unknown', 'confirmed'], true)): ?>
                    <button class="button button-dark" name="action" value="record-bounce">Odnotuj niedostarczenie</button>
                <?php endif ?>
            </div>
        </form>
        <?php require ROOT . '/views/correspondence-activity.php'; ?>
    </section>
<?php elseif ($screen === 'templates'): ?>
    <div class="admin-actions"><a href="/admin/korespondencja">Kolejka i historia</a><a href="/admin/korespondencja/szablony">Nowy szablon</a></div>
    <div class="admin-columns correspondence-columns">
        <section class="admin-panel"><h2>Dostępne szablony</h2>
            <ul><?php foreach ($templates as $key => $option): ?><li><a href="?szablon=<?= h($key) ?>"><?= h($option['name']) ?></a></li><?php endforeach ?></ul>
        </section>
        <form method="post" class="admin-panel">
            <h2><?= isset($template['id']) ? 'Edytuj własny szablon' : 'Zapisz własny szablon' ?></h2>
            <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
            <input type="hidden" name="template_id" value="<?= h($template['id'] ?? '') ?>">
            <label class="field">Nazwa szablonu<input name="name" required maxlength="120" value="<?= h($template['name'] ?? '') ?>"></label>
            <label class="field">Temat<input name="subject" required maxlength="200" value="<?= h($template['subject'] ?? '') ?>"></label>
            <label class="field">Treść<textarea name="body" aria-label="Treść" rows="10" required maxlength="12000"><?= h($template['body'] ?? '') ?></textarea></label>
            <p>Pola personalizacji: <code>{{instytucja}}</code> i <code>{{uslugi}}</code>.</p>
            <button class="button button-lime" name="action" value="save-template">Zapisz szablon</button>
        </form>
    </div>
<?php else: ?><a href="/admin/korespondencja">Wróć do korespondencji</a><?php endif ?>
