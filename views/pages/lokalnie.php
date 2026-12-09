<section class="wrap page-section">
    <div class="location-card">
        <div class="prose">
            <h2>Jak przygotować zapytanie</h2>
            <?php renderContent($item['detail'] ?? ''); ?>
            <?php if (!empty($item['scope'])): ?><h3>Zakres prac</h3><ul><?php foreach ($item['scope'] as $task): ?><li><?= h($task) ?></li><?php endforeach ?></ul><?php endif ?>
            <?php if ($hasForm): ?><a class="button button-lime" href="#formularz">Zapytaj o termin i wycenę <?= icon('arrow', 17) ?></a><?php endif ?>
        </div>
        <?php if (!empty($item['image'])): ?><?php require ROOT . '/views/pages/photo.php'; ?><?php endif ?>
    </div>
</section>
<?php require ROOT . '/views/pages/faq.php'; ?>
