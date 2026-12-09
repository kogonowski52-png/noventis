<section class="page-section wrap<?= !empty($item['image']) ? ' split' : '' ?>">
    <div class="prose">
        <?php if ($hasForm): ?><a href="#formularz" class="button button-dark">Zapytaj o wycenę <?= icon('arrow', 17) ?></a><?php endif ?>
        <p>Wskaż obiekt i oczekiwany zakres, aby otrzymać wycenę.</p>
        <?php if (!empty($item['scope'])): ?>
        <h2>Zakres prac</h2>
        <ul class="scope-list"><?php foreach ($item['scope'] as $task): ?><li><?= h($task) ?></li><?php endforeach ?></ul>
        <?php endif ?>
        <?php if (!empty($item['detail'])): ?>
        <h2>Jak organizujemy współpracę</h2>
        <?php renderContent($item['detail']); ?>
        <?php endif ?>

    </div>
    <?php if (!empty($item['image'])): ?>
        <div class="detail-photos">
            <img class="detail-image" src="<?= h(imageUrl($item['image'])) ?>" alt="<?= h(imageAlt($item)) ?>" width="504" height="333" fetchpriority="high" decoding="async">
            <?php
            $supplement = defaults()['uslugi'][$slug]['image'] ?? '';
            $descriptions = [
                'clean' => 'Mycie przeszkleń w obiekcie komercyjnym, zdjęcie poglądowe',
                'fence' => 'Stalowa brama przesuwna przy wjeździe, zdjęcie poglądowe',
                'camera' => 'Kamera do monitoringu wjazdu, zdjęcie poglądowe',
                'green' => 'Ścieżka w pielęgnowanym ogrodzie komercyjnym, zdjęcie poglądowe',
                'tech' => 'Prace serwisowe w pomieszczeniu technicznym, zdjęcie poglądowe',
            ];
            ?>
            <?php if (isset($descriptions[$supplement])): ?>
                <img class="detail-image detail-supplement" src="/assets/detail-<?= h($supplement) ?>.webp" alt="<?= h($descriptions[$supplement]) ?>" width="504" height="504" loading="lazy" decoding="async">
            <?php endif ?>
        </div>
    <?php endif ?>
</section>
<?php require ROOT . '/views/pages/faq.php'; ?>
