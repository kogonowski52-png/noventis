<section class="wrap page-section project-layout">
    <div class="prose">
        <?php if (isset($items['uslugi'][$item['category'] ?? ''])): ?>
            <a class="project-category" href="/uslugi/<?= h($item['category']) ?>"><?= h($items['uslugi'][$item['category']]['title']) ?> <?= icon('arrow', 15) ?></a>
        <?php endif ?>
        <h2>Zakres realizacji</h2>
        <?php renderContent($item['detail'] ?? ''); ?>
        <a class="line-link" href="/realizacje">Wszystkie realizacje <?= icon('arrow', 17) ?></a>
    </div>
    <?php if (!empty($item['image'])): ?><?php require ROOT . '/views/pages/photo.php'; ?><?php endif ?>
</section>
<?php if (!$preview) callout(); ?>
