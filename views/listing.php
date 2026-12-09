<section class="page-section wrap" aria-label="<?= h($title) ?>">
    <?php
    $visible = $items[$group];
    if ($group === 'realizacje'):
        $active = is_string($_GET['kategoria'] ?? null) ? $_GET['kategoria'] : '';
        if (!array_key_exists($active, $items['uslugi'])) {
            $active = '';
        }
        if ($active !== '') {
            $visible = array_filter($visible, static fn(array $entry): bool => ($entry['category'] ?? '') === $active);
        }
    ?>
    <nav class="filters" aria-label="Filtruj realizacje">
        <a href="/realizacje"<?= !$active ? ' aria-current="true"' : '' ?>>Wszystkie</a>
        <?php foreach ($items['uslugi'] as $key => $entry): ?><a href="/realizacje?kategoria=<?= h($key) ?>"<?= $active === $key ? ' aria-current="true"' : '' ?>><?= h($entry['title']) ?></a><?php endforeach ?>
    </nav>
    <?php if (!$visible): ?><p><?= $active ? 'Nie opublikowaliśmy jeszcze realizacji w tej kategorii.' : 'Opisy zrealizowanych prac pojawią się po publikacji pierwszych projektów.' ?></p><?php endif ?>
    <?php endif ?>
    <?php if (!empty($item['detail'])): ?><div class="prose listing-intro"><?php renderContent($item['detail']); ?></div><?php endif ?>
    <div class="list-grid">
        <?php foreach ($visible as $key => $entry): ?>
        <article class="list-card">
            <?php if (!empty($entry['image'])): ?><img src="<?= h(imageUrl($entry['image'])) ?>" alt="<?= h($group === 'realizacje' ? imageAlt($entry) : '') ?>" width="504" height="333" loading="lazy" decoding="async"><?php endif ?>
            <div><h2><a href="/<?= h($group) ?>/<?= h($key) ?>"><?= h($entry['title']) ?></a></h2>
                <p><?= h($entry['intro']) ?></p>
                <?php if ($group === 'uslugi' && !empty($entry['scope'])): ?><h3>Zakres prac</h3><ul><?php foreach ($entry['scope'] as $task): ?><li><?= h($task) ?></li><?php endforeach ?></ul><?php endif ?>
                <a class="line-link" href="/<?= h($group) ?>/<?= h($key) ?>" aria-label="<?= h('Szczegóły: ' . $entry['title']) ?>"><span>Szczegóły</span><?= icon('arrow', 16) ?></a>
            </div>
        </article>
        <?php endforeach ?>
    </div>
</section>
