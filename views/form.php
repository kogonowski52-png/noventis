<?php
function inquiryForm(string $path, ?string $selected = null): void
{
    sessionStart();
    $feedback = $_SESSION['inquiry'] ?? [];
    unset($_SESSION['inquiry']);
    $old = $feedback['data'] ?? [];
    $institution = $path === '/dla-instytucji';
    $callback = isset($_GET['rozmowa']) && $path === '/wycena';
    $formSettings = settings();
    ?>
<section class="page-section wrap" id="formularz" aria-labelledby="form-title"><div class="form-box">
    <h2 id="form-title"><?= $callback ? 'Zamów rozmowę' : ($institution ? 'Zapytanie instytucji' : (($formSettings['form_title'] ?? '') ?: 'Zapytanie ofertowe')) ?></h2>
    <?php if (isset($feedback['sent'])): ?>
        <div class="notice" role="status" data-inquiry-sent="<?= h($feedback['type'] ?? '') ?>">Zapytanie nr <?= h($feedback['sent']) ?> zostało zapisane. Skontaktujemy się z Tobą, korzystając z podanych danych.</div>
    <?php endif ?>
    <?php if (!empty($feedback['errors'])): ?>
        <div class="notice error" role="alert"><strong>Uzupełnij formularz ponownie. Załączniki dodaj ponownie.</strong><ul><?php foreach ($feedback['errors'] as $error): ?><li><?= h($error) ?></li><?php endforeach ?></ul></div>
    <?php endif ?>
    <?php if (!empty($formSettings['form_intro'])): ?><p><?= h($formSettings['form_intro']) ?></p><?php endif ?>
    <p>Pola oznaczone gwiazdką są wymagane.<?= !$callback && !$institution ? ' Wybierz co najmniej jedną usługę.' : '' ?></p>
    <form method="post" action="/zapytanie" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
        <input type="hidden" name="return" value="<?= h($path) ?>">
        <input type="hidden" name="type" value="<?= $callback ? 'callback' : 'quote' ?>">
        <div class="trap" aria-hidden="true"><label>Witryna <input name="website" tabindex="-1" autocomplete="off"></label></div>
        <div class="field-grid">
        <?php foreach (inquiryFields() as $name => [$label, $type, $limit, $required, $autocomplete]):
            $required = $required || ($institution && $name === 'company');
        ?>
            <label class="field"><?= h($label) ?><?= $required ? ' *' : '' ?><input name="<?= h($name) ?>" type="<?= h($type) ?>" value="<?= h($old[$name] ?? '') ?>" maxlength="<?= h($limit) ?>" autocomplete="<?= h($autocomplete) ?>"<?= $required ? ' required' : '' ?>></label>
        <?php endforeach ?>
        <?php if ($institution || ($path === '/wycena' && !$callback)): ?>
            <label class="field">Cel zapytania<?= $institution ? ' *' : '' ?>
                <select name="procurement_type"<?= $institution ? ' required' : '' ?>>
                    <option value=""><?= $institution ? 'Wybierz cel' : 'Indywidualna wycena' ?></option>
                    <?php foreach (PROCUREMENT_TYPES as $key => $label): ?>
                        <option value="<?= h($key) ?>"<?= ($old['procurement_type'] ?? '') === $key ? ' selected' : '' ?>><?= h($label) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
            <?php foreach (procurementFields() as $name => [$label, $type, $limit]): ?>
                <label class="field"><?= h($label) ?>
                    <input name="<?= h($name) ?>" type="<?= h($type) ?>" value="<?= h($old[$name] ?? '') ?>"<?= $type === 'datetime-local' ? '' : ' maxlength="' . h($limit) . '"' ?>>
                </label>
            <?php endforeach ?>
        <?php endif ?>
        <label class="field"><span id="cooperation-label">Rodzaj współpracy *</span><select name="cooperation" aria-labelledby="cooperation-label" required>
            <?php foreach (['undecided' => 'Do ustalenia', 'one' => 'Jednorazowa', 'ongoing' => 'Stała'] as $value => $label): ?>
                <option value="<?= h($value) ?>"<?= ($old['cooperation'] ?? 'undecided') === $value ? ' selected' : '' ?>><?= h($label) ?></option>
            <?php endforeach ?>
        </select></label>
        <fieldset class="field-full"><legend>Usługi<?= $callback || $institution ? '' : ' *' ?></legend><div class="choices">
            <?php foreach (catalogue()['uslugi'] as $slug => $service): ?>
                <label class="choice"><input type="checkbox" name="services[]" value="<?= h($slug) ?>"<?= in_array($slug, $old['services'] ?? [$selected], true) ? ' checked' : '' ?>><?= h($service['title']) ?></label>
            <?php endforeach ?>
        </div></fieldset>
        <label class="field field-full"><?= $callback ? 'Temat rozmowy' : 'Opis zamówienia *' ?><textarea name="description" rows="5" maxlength="5000"<?= $callback ? '' : ' required' ?>><?= h($old['description'] ?? '') ?></textarea></label>
        <label class="field field-full"><?= $institution ? 'SWZ, OPZ, przedmiar, projekt umowy lub zdjęcia' : 'Zdjęcia lub dokumentacja' ?> <input type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf" aria-describedby="upload-hint"><small id="upload-hint">Do 4 plików JPG, PNG, WebP lub PDF, maksymalnie 8 MB każdy.</small></label>
        <div class="field-full">
            <label class="choice"><input type="checkbox" name="privacy" value="yes"<?= !empty($old['privacy']) ? ' checked' : '' ?> required><span>Potwierdzam zapoznanie się z informacją o przetwarzaniu danych w celu odpowiedzi na zapytanie. *</span></label>
            <p class="hint">Administratorem danych jest NOVENTIS PSA z siedzibą w Łomży. Szczegóły znajdują się w <a href="/polityka-prywatnosci#formularz-dane">polityce prywatności</a>.</p>
        </div>
        <div class="field-full"><button type="submit" class="button button-lime"><?= $callback ? 'Zamów rozmowę' : 'Wyślij zapytanie' ?> <?= icon('arrow', 17) ?></button></div>
        </div>
    </form>
</div></section>
<?php
}
