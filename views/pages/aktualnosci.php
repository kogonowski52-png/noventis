<article class="wrap page-section article-layout">
    <?php if (!empty($item['image'])): ?><?php require ROOT . '/views/pages/photo.php'; ?><?php endif ?>
    <div class="prose article-content">
        <?php renderContent($item['detail'] ?? ''); ?>
        <a class="line-link" href="/aktualnosci">Wszystkie aktualności i poradniki <?= icon('arrow', 17) ?></a>
    </div>
</article>
<?php if (!$preview) callout(); ?>
