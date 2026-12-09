<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
appKey();
query('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(120) PRIMARY KEY, applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP)');
if ((int) query("SELECT GET_LOCK(CONCAT('noventis:', DATABASE()), 15)")->fetchColumn() !== 1) {
    throw new RuntimeException('Nie udało się uzyskać blokady migracji.');
}
try {
    foreach (glob(ROOT . '/migrations/*.sql') as $file) {
        $version = basename($file);
        if (query('SELECT 1 FROM schema_migrations WHERE version = ?', [$version])->fetchColumn()) {
            continue;
        }
        foreach (explode(';', file_get_contents($file)) as $statement) {
            if (trim($statement) !== '') {
                db()->exec($statement);
            }
        }
        query('INSERT INTO schema_migrations (version) VALUES (?)', [$version]);
        echo "Zastosowano $version\n";
    }
} finally {
    query("SELECT RELEASE_LOCK(CONCAT('noventis:', DATABASE()))");
}
