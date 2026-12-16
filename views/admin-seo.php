<?php $report = seoReport(); ?>
<div class="admin-stats">
    <div><small>Publiczne strony</small><strong><?= h($report['pages']) ?></strong></div>
    <div><small>Przekierowania 301</small><strong><?= h($report['redirects']) ?></strong></div>
    <div><small>Uwagi do sprawdzenia</small><strong><?= h(count($report['problems'])) ?></strong></div>
    <div><small>Linki zewnętrzne bez weryfikacji</small><strong><?= h($report['external']) ?></strong></div>
</div>
<section class="admin-panel">
    <h2>Indeksowanie witryny</h2>
    <p>Indeksowanie jest <strong><?= indexingEnabled() ? 'włączone' : 'wyłączone' ?></strong>.</p>
    <p>Liczba adresów w mapie <strong data-sitemap-count><?= h($report['sitemap']) ?></strong>. <a href="/sitemap.xml">Otwórz sitemap.xml</a></p>
    <p>Adres bazowy <strong><?= h(appUrl('/')) ?></strong></p>
    <?php if (config('APP_ENV') === 'production'): ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
            <label class="field">Globalne indeksowanie
                <select name="site_indexing">
                    <option value="enabled"<?= indexingEnabled() ? ' selected' : '' ?>>Włączone</option>
                    <option value="disabled"<?= !indexingEnabled() ? ' selected' : '' ?>>Wyłączone</option>
                </select>
            </label>
            <div class="admin-actions"><button class="button button-lime" name="action" value="indexing">Zapisz indeksowanie</button></div>
        </form>
    <?php else: ?>
        <p>Indeksowanie można włączyć na środowisku produkcyjnym.</p>
    <?php endif ?>
</section>
<section class="admin-panel">
    <h2>Kompletność SEO wszystkich publicznych stron</h2>
    <p>Kontrola obejmuje tytuł, opis, canonical, Open Graph i treść. Kolumna Sitemap pokazuje, które adresy są w aktualnej mapie.</p>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Kompletność SEO wszystkich podstron">
        <table><thead><tr><th scope="col">Adres i edycja</th><th scope="col">Tytuł i opis</th><th scope="col">Kompletność</th><th scope="col">Dyrektywa</th><th scope="col">Sitemap</th></tr></thead><tbody>
            <?php foreach ($report['completeness'] as $entry): ?>
                <tr>
                    <td><a href="<?= h($entry['editor']) ?>"><?= h($entry['path']) ?></a></td>
                    <td><?= h(implode(' / ', array_map(static fn(bool $custom): string => $custom ? 'indywidualny' : 'z treści', $entry['custom']))) ?></td>
                    <td><?= $entry['missing'] ? h('Brak: ' . implode(', ', $entry['missing'])) : 'Kompletne (5/5)' ?></td>
                    <td><?= $entry['index'] ? 'index' : 'noindex' ?></td>
                    <td><?= $entry['inSitemap'] ? 'w mapie' : 'poza mapą' ?></td>
                </tr>
            <?php endforeach ?>
        </tbody></table>
    </div>
</section>
<section class="admin-panel admin-subhead">
    <h2>Raport bieżącej publikacji</h2>
    <p>Raport sprawdza metadane, canonical, cele przekierowań i adresy wewnętrzne użyte w treści oraz powiązaniach.</p>
    <?php if (!$report['problems']): ?><p>Brak uwag dla opublikowanych stron.</p><?php else: ?>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Uwagi SEO">
        <table><thead><tr><th scope="col">Adres</th><th scope="col">Uwaga</th><th scope="col">Szczegóły</th></tr></thead><tbody>
            <?php foreach ($report['problems'] as [$url, $label, $note]): ?><tr><td><?= h($url) ?></td><td><?= h($label) ?></td><td><?= h($note) ?></td></tr><?php endforeach ?>
        </tbody></table>
    </div><?php endif ?>
</section>
<section class="admin-panel admin-subhead">
    <h2>Dodaj lub zaktualizuj przekierowanie 301</h2>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
        <div class="field-grid">
            <label class="field">Stary adres<input name="source" placeholder="/stara-oferta" required maxlength="180"></label>
            <label class="field">Adres docelowy<input name="destination" placeholder="/uslugi" required maxlength="180"></label>
        </div>
        <div class="admin-actions"><button class="button button-lime" name="action" value="save">Zapisz przekierowanie</button></div>
    </form>
    <?php if ($report['redirects']): ?>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Lista przekierowań">
        <table><thead><tr><th scope="col">Stary adres</th><th scope="col">Adres docelowy</th><th scope="col">Akcja</th></tr></thead><tbody>
            <?php foreach (redirects() as $old => $new): ?><tr><td><?= h($old) ?></td><td><a href="<?= h($new) ?>"><?= h($new) ?></a></td><td>
                <form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="source" value="<?= h($old) ?>"><button class="button button-dark" name="action" value="delete">Usuń 301</button></form>
            </td></tr><?php endforeach ?>
        </tbody></table>
    </div><?php endif ?>
</section>
