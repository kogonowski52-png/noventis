<section class="wrap page-section project-layout">
    <div class="prose">
        <?php if (isset($items['uslugi'][$item['category'] ?? ''])): ?>
            <a class="project-category" href="/uslugi/<?= h($item['category']) ?>"><?= h($items['uslugi'][$item['category']]['title']) ?> <?= icon('arrow', 15) ?></a>
        <?php endif ?>
        <h2>Zakres realizacji</h2>
        <?php if (!empty($item['project_city'])): ?><p>Miejscowość: <?= h($item['project_city']) ?></p><?php endif ?>
        <?php if (!empty($item['project_date'])): ?><p>Data realizacji: <time datetime="<?= h($item['project_date']) ?>"><?= h($item['project_date']) ?></time></p><?php endif ?>
        <?php renderContent($item['detail'] ?? ''); ?>
        <a class="line-link" href="/realizacje">Wszystkie realizacje <?= icon('arrow', 17) ?></a>
    </div>
    <?php if (!empty($item['image'])): ?><?php require ROOT . '/views/pages/photo.php'; ?><?php endif ?>
</section>
<?php if (!empty($item['before_image']) || !empty($item['after_image'])): ?>
<section class="wrap page-section">
    <h2>Przed i po realizacji</h2>
    <div class="project-gallery">
        <?php foreach (['before_image' => 'Przed pracami', 'after_image' => 'Po pracach'] as $key => $label):
            if (empty($item[$key])) continue;
        ?>
            <figure class="service-photo">
                <img class="detail-image" src="<?= h(imageUrl($item[$key])) ?>" alt="<?= h(imageAlt(['image' => $item[$key]]) ?: $label) ?>" width="504" height="333" loading="lazy">
                <figcaption><?= h($label) ?></figcaption>
            </figure>
        <?php endforeach ?>
    </div>
</section>
<?php endif ?>
<?php if (!empty($item['gallery'])): ?>
<section class="wrap page-section">
    <h2>Galeria realizacji</h2>
    <div class="project-gallery">
        <?php foreach ($item['gallery'] as $index => $image): ?>
            <img class="detail-image" src="<?= h(imageUrl($image)) ?>" alt="<?= h(imageAlt(['image' => $image]) ?: 'Zdjęcie realizacji ' . ($index + 1)) ?>" width="504" height="333" loading="lazy">
        <?php endforeach ?>
    </div>
</section>
<?php endif ?>
<?php if (!$preview) callout(); ?>
