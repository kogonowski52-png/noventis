<?php
$flash = $_SESSION['admin_message'] ?? null;
unset($_SESSION['admin_message']);
$links = ['/admin' => 'Pulpit', '/admin/zapytania' => 'Zapytania', '/admin/odbiorcy' => 'Odbiorcy', '/admin/korespondencja' => 'Korespondencja', '/admin/kampanie' => 'Kampanie', '/admin/tresci' => 'Treści i SEO', '/admin/seo' => 'Raport SEO', '/admin/media' => 'Zdjęcia', '/admin/ustawienia' => 'Ustawienia', '/admin/rejestr' => 'Rejestr zdarzeń'];
?>
<!doctype html>
<html lang="pl">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow">
    <title><?= h($heading) ?> | NOVENTIS PSA</title>
    <link rel="icon" type="image/svg+xml" href="/assets/logo.svg">
    <link rel="stylesheet" href="/assets/site.css"><link rel="stylesheet" href="/assets/admin.css">
    <?php if ($view === 'campaigns'): ?><script src="/assets/admin-campaigns.js" defer></script><?php endif ?>
    <?php if ($view === 'content'): ?><script src="/assets/admin-seo.js" defer></script><?php endif ?>
</head>
<body class="admin-body">
<a class="skip" href="#tresc">Przejdź do treści</a>
<header class="admin-header"><div class="wrap"><?php brand() ?><a href="/">Otwórz stronę</a></div></header>
<?php if ($view === 'login'): ?>
    <main class="admin-login" id="tresc"><h1><?= h($heading) ?></h1>
        <?php if ($flash): ?><p role="alert" class="notice error"><?= h($flash['message']) ?></p><?php endif ?>
        <form method="post" action="/admin/login">
            <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
            <label class="field">Adres e-mail<input name="email" type="email" autocomplete="username" required maxlength="254"></label>
            <label class="field">Hasło<input name="password" type="password" autocomplete="current-password" required maxlength="72"></label>
            <button type="submit" class="button button-lime">Zaloguj się <?= icon('arrow', 16) ?></button>
        </form>
    </main>
<?php else: ?>
<div class="admin-layout wrap">
    <nav class="admin-nav" aria-label="Panel administracyjny">
        <?php foreach ($links as $url => $name): ?><a href="<?= h($url) ?>"<?= $path === $url || ($url === '/admin/zapytania' && $view === 'lead') || ($url === '/admin/odbiorcy' && $view === 'prospects') || ($url === '/admin/korespondencja' && in_array($view, ['correspondence', 'conversations'], true)) || ($url === '/admin/kampanie' && $view === 'campaigns') ? ' aria-current="page"' : '' ?>><?= h($name) ?></a><?php endforeach ?>
        <form method="post" action="/admin/wyloguj"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><button class="button button-dark" type="submit">Wyloguj się</button></form>
    </nav>
    <main class="admin-main<?= in_array($view, ['prospects', 'correspondence', 'campaigns', 'conversations'], true) ? ' correspondence-admin' : '' ?>" id="tresc">
    <h1><?= h($heading) ?></h1>
    <?php if ($flash): ?><div role="<?= $flash['error'] ? 'alert' : 'status' ?>" class="notice<?= $flash['error'] ? ' error' : '' ?>"><?= h($flash['message']) ?></div><?php endif ?>
    <?php
    $viewTemplates = ['dashboard' => 'admin-leads', 'leads' => 'admin-leads', 'lead' => 'admin-leads',
        'upgrade' => 'admin-upgrade', 'campaigns' => 'admin-campaigns', 'prospects' => 'admin-prospects', 'correspondence' => 'admin-correspondence', 'conversations' => 'admin-conversations', 'content' => 'admin-content', 'media' => 'admin-content', 'settings' => 'admin-content', 'audit' => 'admin-leads', 'seo' => 'admin-seo'];
    if (isset($viewTemplates[$view])) {
        require ROOT . '/views/' . $viewTemplates[$view] . '.php';
    } else {
        ?><a href="/admin">Wróć do pulpitu</a><?php
    }
    ?>
    </main>
</div>
<?php endif ?>
</body>
</html>
