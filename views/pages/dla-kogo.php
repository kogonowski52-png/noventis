<section class="page-section wrap">
    <div class="industry-intro">
        <div class="prose">
            <h2>Obsługa dopasowana do Twojego obiektu</h2>
            <?php renderContent($item['detail'] ?? ''); ?>
            <?php if ($hasForm && ($slug === 'instytucje-publiczne' || !empty($item['institution']))): ?>
                <a href="/dla-instytucji#formularz" class="button button-dark">Prześlij zapytanie instytucji <?= icon('arrow', 17) ?></a>
            <?php elseif ($hasForm): ?>
                <a href="#formularz" class="button button-dark">Porozmawiajmy o współpracy <?= icon('arrow', 17) ?></a>
            <?php endif ?>
        </div>
        <?php if (!empty($item['image'])): ?><?php require ROOT . '/views/pages/photo.php'; ?><?php endif ?>
    </div>
    <?php if (!empty($item['scope'])): ?>
        <h2>Zakres obsługi</h2>
        <ul class="industry-scope"><?php foreach ($item['scope'] as $task): ?><li><?= icon('shield', 24) ?><span><?= h($task) ?></span></li><?php endforeach ?></ul>
    <?php endif ?>
</section>
<?php require ROOT . '/views/pages/faq.php'; ?>
