<!doctype html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Instalacja NOVENTIS24</title>
    <link rel="stylesheet" href="/assets/site.css">
</head>
<body>
<main class="wrap page-section">
    <div class="form-box">
        <h1>Instalacja NOVENTIS24</h1>
        <?php if ($result !== ''): ?><p class="notice" role="status"><?= h($result) ?></p><?php endif ?>
        <?php if ($error !== ''): ?><p class="notice error" role="alert"><?= h($error) ?></p><?php endif ?>
        <?php if (is_file(WEB_INSTALL_CONFIG)): ?>
            <a class="button button-dark" href="/admin">Otwórz panel</a>
        <?php else: ?>
            <p>Utwórz bazę oraz użytkownika MySQL w panelu hostingu. Użyj klucza zapisanego poza katalogiem publicznym w pliku <code>storage/install.key</code>.</p>
            <form method="post" class="field-grid" autocomplete="off">
                <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                <label class="field field-full">Klucz instalacyjny<input type="password" maxlength="128" name="setup_key" required></label>
                <?php foreach ([
                    'app_url' => ['Adres domeny HTTPS', 'url', 'https://noventis24.pl'],
                    'db_host' => ['Host MySQL', 'text', 'localhost'],
                    'db_port' => ['Port MySQL', 'number', '3306'],
                    'db_name' => ['Nazwa bazy', 'text', ''],
                    'db_user' => ['Użytkownik bazy', 'text', ''],
                ] as $name => [$label, $type, $default]): ?>
                    <label class="field"><?= h($label) ?><input required type="<?= h($type) ?>" name="<?= h($name) ?>" value="<?= h($_SERVER['REQUEST_METHOD'] === 'POST' ? post($name) : $default) ?>"></label>
                <?php endforeach ?>
                <label class="field">Hasło bazy<input name="db_password" type="password" maxlength="256"></label>
                <label class="field">E-mail administratora<input name="admin_email" type="email" maxlength="254" value="<?= h(post('admin_email')) ?>"></label>
                <label class="field">Hasło administratora<input name="admin_password" type="password" autocomplete="new-password" minlength="14"><small>Wymagane do instalacji. Minimum 14 znaków, maksimum 72 bajty.</small></label>
                <div class="field-full">
                    <button class="button button-dark" name="action" value="check">Sprawdź hosting</button>
                    <button class="button button-lime" name="action" value="install">Zainstaluj</button>
                </div>
            </form>
        <?php endif ?>
    </div>
</main>
</body>
</html>
