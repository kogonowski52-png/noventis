<?php if ($view === 'content'):
    $all = catalogue(false);
    $groups = ['uslugi' => 'Usługi', 'dla-kogo' => 'Dla kogo', 'lokalnie' => 'Strony lokalne', 'realizacje' => 'Realizacje', 'aktualnosci' => 'Aktualności', 'strony' => 'Pozostałe podstrony'];
    $labels = ['published' => 'Opublikowana', 'draft' => 'Robocza', 'hidden' => 'Ukryta', 'gone' => 'Wycofana'];
    $kind = is_string($_GET['rodzaj'] ?? null) && isset($groups[$_GET['rodzaj']]) ? $_GET['rodzaj'] : 'uslugi';
    $entries = workflowEntries($kind);
    $slug = is_string($_GET['wpis'] ?? null) && isset($entries[$_GET['wpis']]) ? $_GET['wpis'] : '';
    $current = $entries[$slug] ?? [];
    $original = $kind === 'strony' ? (fixedPages()[$slug] ?? []) : (defaults()[$kind][$slug] ?? []);
    $entry = isset($current['_draft']) ? array_replace($original, $current['_draft']) : $current;
    $faq = [];
    foreach ($entry['faq'] ?? [] as $question => $answer) {
        $faq[] = $question . ' | ' . $answer;
    }
    $photos = mediaList();
    $entryUrl = $slug ? cmsPath($kind, $slug) : '/';
    $sample = metadata($entryUrl, $entry + ['title' => '', 'intro' => '']);
?>
<nav class="filters" aria-label="Rodzaje treści">
    <?php foreach ($groups as $key => $label): ?><a href="?rodzaj=<?= h($key) ?>"<?= $key === $kind ? ' aria-current="true"' : '' ?>><?= h($label) ?></a><?php endforeach ?>
</nav>
<div class="editor-grid">
    <nav class="admin-panel entry-list" aria-label="Wpisy w dziale">
        <?php if ($kind !== 'strony'): ?><a href="?rodzaj=<?= h($kind) ?>"<?= !$slug ? ' aria-current="true"' : '' ?>>Dodaj wpis</a><?php endif ?>
        <?php foreach ($entries as $key => $listed): ?>
            <a href="?rodzaj=<?= h($kind) ?>&amp;wpis=<?= h($key) ?>"<?= $key === $slug ? ' aria-current="page"' : '' ?>>
                <?= h(($listed['title'] === $key ? ($listed['_draft']['title'] ?? '') : $listed['title']) ?: $key) ?>
                <small class="entry-state"><?= h($labels[$listed['_state'] ?? 'published']) ?><?= isset($listed['_draft']) && ($listed['_state'] ?? '') !== 'draft' ? ' · ze szkicem' : '' ?></small>
            </a>
        <?php endforeach ?>
    </nav>
    <section class="admin-panel"><h2><?= $slug ? 'Edytuj wpis' : 'Nowy wpis' ?></h2>
    <?php if ($kind === 'strony' && !$slug): ?><p>Wybierz podstronę do edycji.</p><?php else: ?>
    <form method="post" action="/admin/tresci" data-seo-editor data-origin="<?= h(rtrim(appUrl('/'), '/')) ?>">
        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="kind" value="<?= h($kind) ?>">
        <?php if ($slug): ?>
            <input name="slug" type="hidden" value="<?= h($slug) ?>"><input name="existing" type="hidden" value="yes">
            <div class="admin-actions">
                <p class="hint"><?= h($entryUrl) ?> · <?= h($labels[$current['_state'] ?? 'published']) ?><?= isset($current['_draft']) ? ' · edytujesz szkic' : '' ?></p>
                <a class="button button-dark" href="/admin/podglad?rodzaj=<?= h($kind) ?>&amp;wpis=<?= h($slug) ?>">Podgląd zapisanej treści</a>
            </div>
        <?php else: ?>
            <label class="field">Adres wpisu<input name="slug" required maxlength="120" pattern="[a-z0-9]+(?:-[a-z0-9]+)*"><small>Małe litery bez znaków diakrytycznych, cyfry i łączniki.</small></label>
        <?php endif ?>
        <label class="field">Tytuł<input name="title" value="<?= h($entry['title'] ?? '') ?>" required maxlength="150"></label>
        <label class="field">Wprowadzenie<textarea name="intro" required maxlength="500"><?= h($entry['intro'] ?? '') ?></textarea></label>
        <label class="field"><span id="editor-body-label">Treść</span><textarea name="detail" aria-labelledby="editor-body-label" aria-describedby="editor-body-help" maxlength="20000" rows="8"><?= h($entry['detail'] ?? '') ?></textarea><small id="editor-body-help">Oddziel akapity pustym wierszem. Nagłówki zaczynaj od ## lub ###, pozycje listy od „- ”. Link wpisz jako [etykieta](/adres).</small></label>
        <?php if ($kind === 'strony' && $slug === 'start'): ?>
            <label class="field">Hasło główne<textarea name="hero_title" maxlength="120"><?= h($entry['hero_title'] ?? '') ?></textarea></label>
            <label class="field">Wyróżniona część hasła<input name="hero_accent" maxlength="120" value="<?= h($entry['hero_accent'] ?? '') ?>"></label>
        <?php endif ?>
        <?php if (in_array($kind, ['uslugi', 'dla-kogo', 'lokalnie'], true)): ?>
            <label class="field">Zakres prac<textarea name="scope"><?= h(implode("\n", $entry['scope'] ?? [])) ?></textarea><small>Jedna pozycja w każdym wierszu.</small></label>
        <?php endif ?>
        <?php if (in_array($kind, ['uslugi', 'dla-kogo', 'lokalnie'], true) || ($kind === 'strony' && $slug === 'start')): ?>
            <label class="field">FAQ<textarea name="faq"><?= h(implode("\n", $faq)) ?></textarea><small>Jeden wiersz na pytanie. Oddziel pytanie od odpowiedzi znakiem |.</small></label>
        <?php endif ?>
        <?php if ($kind === 'realizacje'): ?><label class="field"><span id="project-category-label">Kategoria</span><select name="category" aria-labelledby="project-category-label" required>
            <option value="">Wybierz usługę</option><?php foreach ($all['uslugi'] as $key => $service): ?><option value="<?= h($key) ?>"<?= ($entry['category'] ?? '') === $key ? ' selected' : '' ?>><?= h($service['title']) ?></option><?php endforeach ?>
        </select></label><?php endif ?>
        <?php if ($kind === 'realizacje'): ?>
            <label class="field">Miejscowość realizacji<input name="project_city" value="<?= h($entry['project_city'] ?? '') ?>" maxlength="100"></label>
            <label class="field">Data realizacji<input name="project_date" type="date" value="<?= h($entry['project_date'] ?? '') ?>"></label>
            <?php cmsMediaSelect('before_image', 'Zdjęcie przed pracami', $entry['before_image'] ?? '', $photos); ?>
            <?php cmsMediaSelect('after_image', 'Zdjęcie po pracach', $entry['after_image'] ?? '', $photos); ?>
            <label class="field">Galeria zdjęć
                <select name="gallery[]" multiple size="6">
                    <?php foreach ($photos as $photo): ?>
                        <option value="<?= h($photo['id']) ?>"<?= in_array($photo['id'], $entry['gallery'] ?? [], true) ? ' selected' : '' ?>><?= h($photo['description'] ?: $photo['original_name']) ?></option>
                    <?php endforeach ?>
                </select>
                <small>Wybierz do 12 zdjęć z biblioteki.</small>
            </label>
        <?php endif ?>
        <?php if ($kind === 'lokalnie'): ?>
            <label class="field"><span id="location-service-label">Usługa w tej lokalizacji</span><select name="location_service" aria-labelledby="location-service-label">
                <option value="">Powiązanie domyślne</option><?php foreach ($all['uslugi'] as $key => $service): ?><option value="<?= h($key) ?>"<?= ($entry['location_service'] ?? '') === $key ? ' selected' : '' ?>><?= h($service['title']) ?></option><?php endforeach ?>
            </select><small>Usługa automatycznie pokaże link z powrotem do opublikowanej strony lokalnej.</small></label>
        <?php endif ?>
        <?php if ($kind !== 'strony'): ?>
            <?php cmsMediaSelect('image', 'Zdjęcie', $entry['image'] ?? '', $photos); ?>
            <label class="field">Opis alternatywny zdjęcia<input name="alt" value="<?= h($entry['alt'] ?? '') ?>" maxlength="255"></label>
            <label class="choice"><input type="checkbox" name="related_mode" value="manual"<?= isset($entry['related']) ? ' checked' : '' ?>> Ustaw własną listę powiązań</label>
            <label class="field">Powiązane strony<textarea name="related"><?= h(implode("\n", $entry['related'] ?? defaultRelations($kind, $slug, $entry))) ?></textarea><small>Jedna ścieżka w wierszu, np. /uslugi/… albo /aktualnosci/… Bez zaznaczenia CMS dobierze powiązania automatycznie.</small></label>
        <?php endif ?>

        <h2 class="admin-subhead">SEO i media społecznościowe</h2>
        <label class="field">Tytuł SEO<input name="seo_title" value="<?= h($entry['seo_title'] ?? '') ?>" maxlength="150"></label>
        <label class="field">Opis SEO<textarea name="seo_description" maxlength="320"><?= h($entry['seo_description'] ?? '') ?></textarea></label>
        <label class="field">Canonical URL<input name="canonical" value="<?= h($entry['canonical'] ?? '') ?>" maxlength="500"><small>Pozostaw puste, aby wskazać adres tej strony.</small></label>
        <label class="field"><span id="seo-visibility-label">Indeksowanie</span><select name="visibility" aria-labelledby="seo-visibility-label">
            <option value="index">Index</option><option value="noindex"<?= !empty($entry['noindex']) ? ' selected' : '' ?>>Noindex</option>
        </select></label>
        <label class="field">Tytuł do udostępniania<input name="og_title" value="<?= h($entry['og_title'] ?? '') ?>" maxlength="150"></label>
        <label class="field">Opis do udostępniania<textarea name="og_description" maxlength="320"><?= h($entry['og_description'] ?? '') ?></textarea></label>
        <?php cmsMediaSelect('og_image', 'Zdjęcie do udostępniania', $entry['og_image'] ?? '', $photos); ?>

        <section class="seo-sample" aria-labelledby="seo-preview-title">
            <h3 id="seo-preview-title">Podgląd wyniku wyszukiwania Google</h3>
            <p data-result-url class="seo-sample-url"><?= h($sample['canonical']) ?></p>
            <p data-result-title class="seo-sample-title"><?= h($entry ? $sample['title'] : 'Tytuł strony') ?></p>
            <p data-result-description><?= h($sample['description'] ?: 'Opis strony') ?></p>
            <small>Google może dobrać inny tytuł lub opis do zapytania.</small>
        </section>

        <div class="admin-actions">
            <button class="button button-lime" name="action" value="save">Zapisz i opublikuj</button>
            <button class="button button-dark" name="action" value="draft" formnovalidate>Zapisz szkic</button>
            <?php if (isset($current['_draft'])): ?><button class="button button-dark" name="action" value="discard" formnovalidate>Odrzuć szkic</button><?php endif ?>
            <?php if ($slug && $kind !== 'strony'): ?>
                <button class="button button-dark" name="action" value="hide" formnovalidate>Ukryj (404)</button>
                <button class="button button-dark" name="action" value="gone" formnovalidate>Wycofaj (410)</button>
            <?php endif ?>
        </div>
    </form><?php endif ?>
    </section>
</div>
<?php elseif ($view === 'media'): ?>
<form method="post" class="admin-panel" enctype="multipart/form-data">
    <h2>Dodaj zdjęcie</h2><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
    <label class="field">Plik JPG, PNG lub WebP<input name="photo" type="file" accept=".jpg,.jpeg,.png,.webp" required></label>
    <label class="field">Opis zdjęcia<input name="alt" maxlength="255"></label>
    <button class="button button-lime" name="action" value="upload">Prześlij zdjęcie</button>
</form>
<div class="admin-media"><?php foreach (mediaList() as $photo): ?>
    <form class="admin-panel" method="post">
        <img src="/media/<?= h($photo['id']) ?>" alt="<?= h($photo['description']) ?>" width="240" height="135" loading="lazy">
        <p><?= h($photo['original_name']) ?></p><input type="hidden" name="id" value="<?= h($photo['id']) ?>"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
        <label class="field">Opis zdjęcia<input name="alt" value="<?= h($photo['description']) ?>" maxlength="255"></label>
        <button class="button button-lime" name="action" value="update">Zapisz</button> <button class="button button-dark" name="action" value="delete">Usuń</button>
    </form>
<?php endforeach ?></div>
<?php elseif ($view === 'settings'):
    $company = settings();
?>
<form method="post" class="admin-panel">
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
    <h2>Dane kontaktowe i rejestrowe</h2><div class="field-grid">
    <?php foreach (settingFields() as $key => $label):
        if ($key === 'ga4_id'): ?></div><h2 class="admin-subhead">Analityka i Search Console</h2><p class="hint">Wartości środowiskowe mają pierwszeństwo, jeśli są ustawione.</p><div class="field-grid"><?php endif;
        if ($key === 'smtp_host'): ?></div><h2 class="admin-subhead">Powiadomienia SMTP</h2><p class="hint">Hasło ustaw jako SMTP_PASSWORD w konfiguracji serwera. Puste pola używają ustawień z .env.</p><div class="field-grid"><?php endif ?>
        <label class="field"><?= h($label) ?>
        <?php if ($key === 'smtp_mode'): ?>
            <select name="smtp_mode" aria-label="Szyfrowanie SMTP"><?php foreach (['' => 'Z konfiguracji serwera', 'tls' => 'STARTTLS', 'smtps' => 'SMTPS'] as $value => $name): ?><option value="<?= h($value) ?>"<?= ($company[$key] ?? '') === $value ? ' selected' : '' ?>><?= h($name) ?></option><?php endforeach ?></select>
        <?php else: ?>
            <input name="<?= h($key) ?>" maxlength="254" value="<?= h($company[$key] ?? '') ?>">
        <?php endif ?>
        </label>
    <?php endforeach ?>
    <div class="field-full">
        <button class="button button-lime" type="submit">Zapisz ustawienia</button>
        <button class="button button-dark" name="action" value="test-smtp" type="submit">Sprawdź zapisane ustawienia SMTP</button>
    </div>
    </div>
</form>
<form method="post" class="admin-panel">
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
    <h2>Menu i formularze</h2>
    <?php
    $menu = json_decode(($company['navigation'] ?? '') ?: 'null', true) ?? navigationDefaults();
    $menuLines = [];
    foreach ($menu as $url => $label) {
        $menuLines[] = "$url | $label";
    }
    ?>
    <label class="field">Pozycje menu
        <textarea name="navigation" rows="10"><?= h(implode("\n", $menuLines)) ?></textarea>
        <small>Jedna pozycja w wierszu w formacie /adres | Etykieta. Pusta lista przywraca menu domyślne.</small>
    </label>
    <label class="field">Tytuł formularza wyceny<input name="form_title" value="<?= h($company['form_title'] ?? '') ?>" maxlength="100"></label>
    <label class="field">Wprowadzenie do formularzy<textarea name="form_intro" maxlength="500"><?= h($company['form_intro'] ?? '') ?></textarea></label>
    <button class="button button-lime" name="action" value="save-site">Zapisz menu i formularze</button>
</form>
<p><a href="/admin/aktualizacja">Aktualizacja bazy danych</a></p>
<section class="admin-panel">
    <h2>Ostatnie błędy wysyłki</h2>
    <?php $deliveryFailures = query('SELECT lead_id, kind, created_at FROM mail_delivery_log ORDER BY id DESC LIMIT 20')->fetchAll(); ?>
    <?php if (!$deliveryFailures): ?><p>Brak zarejestrowanych błędów.</p><?php else: ?>
        <ul><?php foreach ($deliveryFailures as $failure): ?>
            <li><?= h($failure['created_at']) ?> · <?= $failure['kind'] === 'confirmation' ? 'Potwierdzenie' : 'Powiadomienie' ?> ·
                <a href="/admin/zapytania/<?= h($failure['lead_id']) ?>">Zapytanie nr <?= h($failure['lead_id']) ?></a></li>
        <?php endforeach ?></ul>
    <?php endif ?>
</section>
<?php endif ?>
