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
$form['starts_at'] = correspondenceLocal($form['starts_at'], 'Y-m-d\TH:i');
$form['locality'] = $audience['locality'];
$form['distance'] = $audience['distance'];
if (($old['path'] ?? '') === $path) {
    $form = array_replace($form, $old['fields'], ['logo' => $old['logo']]);
    $audience['categories'] = $old['categories'];
}
?>
<form class="admin-panel" method="post" data-campaign-editor>
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
    <input type="hidden" name="revision" value="<?= h($form['revision']) ?>">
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
            <?php foreach (CAMPAIGN_INTERVALS as $minutes): ?>
                <option value="<?= h($minutes) ?>" <?= $minutes === (int) $form['interval_minutes'] ? 'selected' : '' ?>><?= h($minutes) ?> min</option>
            <?php endforeach ?>
        </select></label>
        <label class="field">Okno wysyłki od (czas polski)<input type="time" name="window_start" value="<?= h($form['window_start']) ?>" required></label>
        <label class="field">Okno wysyłki do (czas polski)<input type="time" name="window_end" value="<?= h($form['window_end']) ?>" required></label>
    </div>
    <p>Równe godziny oznaczają całodobowe okno wysyłki.</p>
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
    <button class="button button-lime" name="action" value="save">Zapisz szkic i podgląd</button>
</form>
