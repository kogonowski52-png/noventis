<?php if (!empty($item['faq'])): ?>
<section class="detail-faq"><div class="page-section wrap">
    <h2>Najczęstsze pytania</h2>
    <?php foreach ($item['faq'] as $question => $answer): ?><details class="faq-item"><summary><?= h($question) ?></summary><p><?= h($answer) ?></p></details><?php endforeach ?>
</div></section>
<?php endif ?>
