<section class="page-section wrap<?= !empty($item['image']) ? ' split' : '' ?>">
    <div class="prose">
        <?php if (!empty($item['scope'])): ?>
        <h2><?= $group === 'uslugi' ? 'Zakres prac' : 'Zakres obsługi' ?></h2>
        <ul class="scope-list"><?php foreach ($item['scope'] as $task): ?><li><?= h($task) ?></li><?php endforeach ?></ul>
        <?php endif ?>
        <?php if (!empty($item['detail'])): ?>
        <h2><?= in_array($group, ['aktualnosci', 'realizacje'], true) ? 'Szczegóły' : 'Jak organizujemy współpracę' ?></h2>
        <?php foreach (preg_split('/\R\s*\R/u', $item['detail']) as $paragraph): ?><p><?= nl2br(h($paragraph)) ?></p><?php endforeach ?>
        <?php endif ?>
        <?php if ($hasForm): ?><a href="#formularz" class="button button-dark">Zapytaj o wycenę <?= icon('arrow', 17) ?></a><?php endif ?>
    </div>
    <?php if (!empty($item['image'])): ?>
        <div class="detail-photos">
            <img class="detail-image" src="<?= h(imageUrl($item['image'])) ?>" alt="<?= h(imageAlt($item)) ?>" width="504" height="333" loading="lazy" decoding="async">
            <?php
            $supplement = $group === 'uslugi' ? (defaults()['uslugi'][$slug]['image'] ?? '') : '';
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
<?php if (!empty($item['faq'])): ?>
<section class="detail-faq"><div class="page-section wrap">
    <h2>Najczęstsze pytania</h2>
    <?php foreach ($item['faq'] as $question => $answer): ?><details class="faq-item"><summary><?= h($question) ?></summary><p><?= h($answer) ?></p></details><?php endforeach ?>
</div></section>
<?php endif ?>
