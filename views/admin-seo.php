<?php $report = seoReport(); ?>
<div class="admin-stats">
    <div><small>Publiczne strony</small><strong><?= h($report['pages']) ?></strong></div>
    <div><small>Przekierowania 301</small><strong><?= h($report['redirects']) ?></strong></div>
    <div><small>Uwagi do sprawdzenia</small><strong><?= h(count($report['problems'])) ?></strong></div>
    <div><small>Linki zewnętrzne bez weryfikacji</small><strong><?= h($report['external']) ?></strong></div>
</div>
<section class="admin-panel">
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
