<?php
$activityLabels = [
    'note' => 'Notatka', 'reply' => 'Odpowiedź odbiorcy', 'excluded' => 'Wykluczono adres',
    'included' => 'Zdjęto wykluczenie', 'approved' => 'Zatwierdzono wysyłkę',
    'confirmed' => 'Potwierdzono dostarczenie', 'bounced' => 'Odnotowano niedostarczenie',
];
?>
<?php if ($activity): ?>
    <ul class="correspondence-events">
        <?php foreach ($activity as $event): ?>
            <li>
                <strong><?= h($activityLabels[$event['kind']] ?? $event['kind']) ?></strong>
                <small><?= h(correspondenceLocal($event['created_at'])) ?></small>
                <?php if ($event['message_id']): ?><a href="/admin/korespondencja/<?= h($event['message_id']) ?>">Wiadomość #<?= h($event['message_id']) ?></a><?php endif ?>
                <p><?= nl2br(h($event['body'])) ?></p>
            </li>
        <?php endforeach ?>
    </ul>
<?php else: ?><p>Brak zapisanych wpisów.</p><?php endif ?>
