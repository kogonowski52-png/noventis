<?php
$old = $_SESSION['unsaved_campaign'] ?? [];
unset($_SESSION['unsaved_campaign']);
$form = $campaign ?? [
    'name' => '', 'subject' => '', 'html' => '<p>Dzień dobry,</p><p></p>', 'logo' => 1,
    'audience' => ['categories' => [], 'locality' => '', 'distance' => null],
    'window_start' => '08:00', 'window_end' => '18:00', 'interval_minutes' => 15,
    'starts_at' => gmdate('Y-m-d H:i:s'), 'revision' => 0,
];
$audience = $form['audience'];
$offerEditor = $screen === 'offer-new' || isset($form['weekday_mask']);
$weekdayMask = $form['weekday_mask'] ?? 31;
$offerScope = $form['offer_scope'] ?? '';
$form['starts_at'] = correspondenceLocal($form['starts_at'], 'Y-m-d\TH:i');
$form['locality'] = $audience['locality'];
$form['distance'] = $audience['distance'];
if (($old['path'] ?? '') === $path) {
    $form = array_replace($form, $old['fields'], ['logo' => $old['logo']]);
    $audience['categories'] = $old['categories'];
    $offerScope = $old['offer_scope'];
    $weekdayMask = 0;
    foreach ($old['weekdays'] as $day) {
        if (preg_match('/^[1-7]$/D', $day)) {
            $weekdayMask |= 1 << ((int) $day - 1);
        }
    }
}
?>
<form class="admin-panel" method="post" data-campaign-editor>
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
    <input type="hidden" name="revision" value="<?= h($form['revision']) ?>">
    <?php if ($screen === 'offer-new'): ?><input type="hidden" name="selection_token" value="<?= h($token) ?>"><?php endif ?>
    <h2>Wiadomość i harmonogram</h2>
    <div class="field-grid">
        <label class="field">Nazwa kampanii<input name="name" value="<?= h($form['name']) ?>" required maxlength="150"></label>
        <label class="field">Wspólny temat<input name="subject" value="<?= h($form['subject']) ?>" required maxlength="200"></label>
    </div>
    <div class="campaign-editor-tools" hidden aria-label="Narzędzia edycji HTML">
        <div class="admin-actions">
            <button type="button" class="button button-dark" data-insert-tag="p">Akapit</button>
            <button type="button" class="button button-dark" data-insert-tag="strong">Pogrubienie</button>
            <button type="button" class="button button-dark" data-insert-tag="h2">Nagłówek</button>
        </div>
        <div class="field-grid">
            <label class="field">Adres HTTPS zdjęcia lub linku<input type="url" data-editor-url placeholder="https://"></label>
            <label class="field">Etykieta linku lub opis zdjęcia<input data-editor-label maxlength="180"></label>
        </div>
        <div class="admin-actions">
            <button type="button" class="button button-dark" data-insert-url="link">Wstaw link</button>
            <button type="button" class="button button-dark" data-insert-url="image">Wstaw zdjęcie</button>
        </div>
        <p data-editor-status role="status"></p>
    </div>
    <label class="field">Treść HTML<textarea name="html" aria-label="Treść HTML" required maxlength="12000" rows="12"><?= h($form['html']) ?></textarea></label>
    <label class="choice"><input type="checkbox" name="logo" value="yes" <?= $form['logo'] ? 'checked' : '' ?>> Dodaj logo NOVENTIS</label>
    <p>Stopka firmowa i instrukcja wycofania zgody są dodawane do każdej wiadomości. Zapisz szkic, aby sprawdzić podgląd po oczyszczeniu HTML.</p>
    <div class="field-grid">
        <label class="field">Data rozpoczęcia (czas polski)<input type="datetime-local" name="starts_at" value="<?= h($form['starts_at']) ?>" required></label>
        <label class="field">Odstęp między próbami<select name="interval_minutes">
            <?php foreach ($offerEditor ? OFFER_CAMPAIGN_INTERVALS : CAMPAIGN_INTERVALS as $minutes): ?>
                <option value="<?= h($minutes) ?>" <?= $minutes === (int) $form['interval_minutes'] ? 'selected' : '' ?>><?= h($minutes) ?> min</option>
            <?php endforeach ?>
        </select></label>
        <label class="field">Okno wysyłki od (czas polski)<input type="time" name="window_start" value="<?= h($form['window_start']) ?>" required></label>
        <label class="field">Okno wysyłki do (czas polski)<input type="time" name="window_end" value="<?= h($form['window_end']) ?>" required></label>
    </div>
    <p>Równe godziny oznaczają całodobowe okno wysyłki.</p>
    <?php if ($offerEditor): ?>
        <fieldset>
            <legend>Dni wysyłki (czas polski)</legend>
            <div class="field-grid">
                <?php foreach (OFFER_CAMPAIGN_WEEKDAYS as $day => $label): ?>
                    <label class="choice"><input type="checkbox" name="weekdays[]" value="<?= h($day) ?>" <?= $weekdayMask & (1 << ($day - 1)) ? 'checked' : '' ?>> <?= h($label) ?></label>
                <?php endforeach ?>
            </div>
        </fieldset>
        <p>Okno przechodzące przez północ należy do dnia, w którym się zaczyna.</p>
        <?php if ($screen === 'offer-new'):
            $scopes = [];
            foreach ($candidates as $row) {
                if ($row['review_state'] === 'once' && $row['verified_scope'] !== null && offerCandidateProblem($row) === null
                    && (int) $row['revision'] === (int) $selection[$row['id']]) {
                    $scopes[$row['verified_scope']][$row['email']] = true;
                }
            }
        ?>
            <label class="field">Potwierdzony zakres oferty<select name="offer_scope" required>
                <option value="">Wybierz wspólny zakres oferty</option>
                <?php foreach ($scopes as $scope => $addresses): ?>
                    <option value="<?= h($scope) ?>" <?= (string) $scope === $offerScope ? 'selected' : '' ?>><?= h($scope) ?> (<?= h(count($addresses)) ?> adresów)</option>
                <?php endforeach ?>
            </select></label>
            <p>Wybrano <?= h(count($selection)) ?> wpisów. Kwalifikują się wyłącznie adresy z aktualnym uprawnieniem do jednej oferty w wybranym zakresie.</p>
            <?php if (!$scopes): ?><p class="notice">W tym wyborze brakuje zweryfikowanych uprawnień do jednorazowej oferty.</p><?php endif ?>
        <?php else: ?>
            <p><strong>Potwierdzony zakres oferty</strong> <?= h($campaign['offer_scope']) ?></p>
        <?php endif ?>
    <?php else: ?>
    <h2>Grupa odbiorców</h2>
    <fieldset>
        <legend>Kategorie</legend>
        <div class="field-grid">
            <?php foreach (PROSPECT_CATEGORIES as $key => $label): ?>
                <label class="choice"><input type="checkbox" name="categories[]" value="<?= h($key) ?>" <?= in_array($key, $audience['categories'], true) ? 'checked' : '' ?>> <?= h($label) ?></label>
            <?php endforeach ?>
        </div>
    </fieldset>
    <div class="field-grid">
        <label class="field">Miejscowość<input name="locality" maxlength="120" value="<?= h($form['locality']) ?>"></label>
        <label class="field">Do ilu kilometrów od Łomży<input type="number" name="distance" min="0" max="9999" value="<?= h($form['distance']) ?>"></label>
    </div>
    <p>Puste filtry obejmują całą bazę. Wysyłka obejmie wyłącznie adresy uprawnione w chwili zatwierdzenia i przed każdą próbą SMTP.</p>
    <?php endif ?>
    <button class="button button-lime" name="action" value="save">Zapisz szkic i podgląd</button>
</form>
