<?php if ($view === 'content'):
    $all = catalogue();
    $groups = ['uslugi' => 'Usługi', 'dla-kogo' => 'Dla kogo', 'lokalnie' => 'Strony lokalne', 'realizacje' => 'Realizacje', 'aktualnosci' => 'Aktualności', 'strony' => 'Pozostałe podstrony'];
    $kind = is_string($_GET['rodzaj'] ?? null) && isset($groups[$_GET['rodzaj']]) ? $_GET['rodzaj'] : 'uslugi';
    $entries = $all[$kind];
    if ($kind === 'strony') {
        foreach (FIXED_PAGES as $fixed) {
            [$baseTitle, $baseIntro] = GROUPS[$fixed] ?? match ($fixed) {
                'wycena' => ['Zamów wycenę', 'Podaj zakres prac i informacje o obiekcie. Przygotujemy indywidualną ofertę.'],
                'polityka-prywatnosci' => ['Polityka prywatności', 'Informacja o przetwarzaniu danych w serwisie NOVENTIS PSA.'],
                'cookies' => ['Informacje o plikach cookie', 'Ustawienia plików niezbędnych i opcjonalnych w serwisie.'],
                default => [$fixed, ''],
            };
            $entries[$fixed] ??= ['title' => $baseTitle, 'intro' => $baseIntro];
        }
    }
    $slug = is_string($_GET['wpis'] ?? null) && isset($entries[$_GET['wpis']]) ? $_GET['wpis'] : '';
    $entry = $entries[$slug] ?? [];
    $faq = [];
    foreach ($entry['faq'] ?? [] as $question => $answer) {
        $faq[] = $question . ' | ' . $answer;
    }
?>
<nav class="filters" aria-label="Rodzaje treści">
    <?php foreach ($groups as $key => $label): ?><a href="?rodzaj=<?= h($key) ?>"<?= $key === $kind ? ' aria-current="true"' : '' ?>><?= h($label) ?></a><?php endforeach ?>
</nav>
<div class="editor-grid">
    <nav class="admin-panel entry-list" aria-label="Wpisy w dziale">
        <?php if ($kind !== 'strony'): ?><a href="?rodzaj=<?= h($kind) ?>"<?= !$slug ? ' aria-current="true"' : '' ?>>Dodaj wpis</a><?php endif ?>
        <?php foreach ($entries as $key => $item): ?><a href="?rodzaj=<?= h($kind) ?>&amp;wpis=<?= h($key) ?>"<?= $key === $slug ? ' aria-current="page"' : '' ?>><?= h($item['title']) ?></a><?php endforeach ?>
    </nav>
    <section class="admin-panel"><h2><?= $slug ? 'Edytuj wpis' : 'Nowy wpis' ?></h2>
    <?php if ($kind === 'strony' && !$slug): ?><p>Wybierz podstronę do edycji.</p><?php else: ?>
    <form method="post" action="/admin/tresci"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="kind" value="<?= h($kind) ?>">
        <?php if ($slug): ?><input name="slug" type="hidden" value="<?= h($slug) ?>"><p class="hint">Adres wpisu: <?= h($slug) ?></p><?php else: ?>
            <label class="field">Adres wpisu<input name="slug" required maxlength="120" pattern="[a-z0-9]+(?:-[a-z0-9]+)*"><small>Małe litery bez znaków diakrytycznych, cyfry i łączniki.</small></label>
        <?php endif ?>
        <label class="field">Tytuł<input name="title" value="<?= h($entry['title'] ?? '') ?>" required maxlength="150"></label>
        <label class="field">Wprowadzenie<textarea name="intro" required maxlength="500"><?= h($entry['intro'] ?? '') ?></textarea></label>
        <?php if ($kind !== 'strony' || in_array($slug, ['o-nas', 'polityka-prywatnosci', 'cookies'], true)): ?><label class="field">Treść<textarea name="detail" maxlength="14000" rows="8"><?= h($entry['detail'] ?? '') ?></textarea></label><?php endif ?>
        <?php if ($kind === 'strony' && $slug === 'start'): ?>
            <label class="field">Hasło główne<textarea name="hero_title" maxlength="120"><?= h($entry['hero_title'] ?? "Zarządzaj\nnieruchomością.") ?></textarea></label>
            <label class="field">Wyróżniona część hasła<input name="hero_accent" maxlength="120" value="<?= h($entry['hero_accent'] ?? 'My zajmiemy się resztą.') ?>"></label>
        <?php endif ?>
        <?php if (in_array($kind, ['uslugi', 'dla-kogo', 'lokalnie'], true)): ?>
            <label class="field">Zakres prac<textarea name="scope"><?= h(implode("\n", $entry['scope'] ?? [])) ?></textarea><small>Jedna pozycja w każdym wierszu.</small></label>
            <label class="field">FAQ<textarea name="faq"><?= h(implode("\n", $faq)) ?></textarea><small>Jeden wiersz na pytanie. Oddziel pytanie od odpowiedzi znakiem |.</small></label>
        <?php endif ?>
        <?php if ($kind === 'realizacje'): ?><label class="field"><span id="project-category-label">Kategoria</span><select name="category" aria-labelledby="project-category-label" required>
            <option value="">Wybierz usługę</option><?php foreach ($all['uslugi'] as $key => $service): ?><option value="<?= h($key) ?>"<?= ($entry['category'] ?? '') === $key ? ' selected' : '' ?>><?= h($service['title']) ?></option><?php endforeach ?>
        </select></label><?php endif ?>
        <?php if ($kind !== 'strony'): ?>
        <label class="field"><span id="content-image-label">Zdjęcie</span><select name="image" aria-labelledby="content-image-label"><option value="">Domyślne lub bez zdjęcia</option><?php foreach (mediaList() as $photo): ?>
            <option value="<?= h($photo['id']) ?>"<?= ($entry['image'] ?? '') === $photo['id'] ? ' selected' : '' ?>><?= h($photo['description'] ?: $photo['original_name']) ?></option>
        <?php endforeach ?></select></label>
        <label class="field">Opis alternatywny zdjęcia<input name="alt" value="<?= h($entry['alt'] ?? '') ?>" maxlength="255"></label>
        <?php endif ?>
        <label class="field">Tytuł SEO<input name="seo_title" value="<?= h($entry['seo_title'] ?? '') ?>" maxlength="150"></label>
        <label class="field">Opis SEO<textarea name="seo_description" maxlength="320"><?= h($entry['seo_description'] ?? '') ?></textarea></label>
        <div class="admin-actions"><button class="button button-lime" name="action" value="save">Zapisz i opublikuj</button>
            <?php if ($slug): ?><button class="button button-dark" name="action" value="delete" formnovalidate><?= isset(defaults()[$kind][$slug]) || $kind === 'strony' ? 'Przywróć treść domyślną' : 'Usuń wpis' ?></button><?php endif ?>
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
        if ($key === 'smtp_host'): ?></div><h2 class="admin-subhead">Powiadomienia SMTP</h2><p class="hint">Hasło ustaw jako SMTP_PASSWORD w konfiguracji serwera. Puste pola używają ustawień z .env.</p><div class="field-grid"><?php endif ?>
        <label class="field"><?= h($label) ?>
        <?php if ($key === 'smtp_mode'): ?>
            <select name="smtp_mode" aria-label="Szyfrowanie SMTP"><?php foreach (['' => 'Z konfiguracji serwera', 'tls' => 'STARTTLS', 'smtps' => 'SMTPS'] as $value => $name): ?><option value="<?= h($value) ?>"<?= ($company[$key] ?? '') === $value ? ' selected' : '' ?>><?= h($name) ?></option><?php endforeach ?></select>
        <?php else: ?>
            <input name="<?= h($key) ?>" maxlength="254" value="<?= h($company[$key] ?? '') ?>">
        <?php endif ?>
        </label>
    <?php endforeach ?>
    <div class="field-full"><button class="button button-lime" type="submit">Zapisz ustawienia</button></div>
    </div>
</form>
<?php endif ?>
