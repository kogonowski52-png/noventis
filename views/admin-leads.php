<?php
if ($view === 'dashboard'):
    $counts = query('SELECT status, COUNT(*) AS quantity FROM leads GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
    $last30 = query('SELECT COUNT(*) FROM leads WHERE created_at > CURRENT_TIMESTAMP - INTERVAL 30 DAY')->fetchColumn();
    $waiting = query('SELECT COUNT(*) FROM mail_queue WHERE sent_at IS NULL')->fetchColumn();
?>
<div class="admin-stats">
    <div><small>Wszystkie zapytania</small><strong><?= array_sum($counts) ?></strong></div>
    <div><small>Ostatnie 30 dni</small><strong><?= h($last30) ?></strong></div>
    <div><small>Nowe zapytania</small><strong><?= h($counts['new'] ?? 0) ?></strong></div>
    <div><small>Powiadomienia oczekujące</small><strong><?= h($waiting) ?></strong></div>
</div>
<h2>Ostatnie zapytania</h2>
<?php endif ?>
<?php if (in_array($view, ['dashboard', 'leads'], true)):
    $filter = is_string($_GET['status'] ?? null) && isset(LEAD_STATES[$_GET['status']]) ? $_GET['status'] : '';
    $page = max(1, min(100000, (int) ($_GET['strona'] ?? 1)));
    $size = $view === 'dashboard' ? 8 : 30;
    $offset = $view === 'dashboard' ? 0 : ($page - 1) * $size;
    $rows = query('SELECT * FROM leads' . ($filter ? ' WHERE status = ?' : '') . " ORDER BY id DESC LIMIT $size OFFSET $offset", $filter ? [$filter] : [])->fetchAll();
?>
<div class="admin-actions">
    <?php if ($view === 'leads'): ?><form method="get" class="admin-inline">
        <label for="status-filter">Status</label><select name="status" id="status-filter"><option value="">Wszystkie</option>
            <?php foreach (LEAD_STATES as $key => $label): ?><option value="<?= h($key) ?>"<?= $key === $filter ? ' selected' : '' ?>><?= h($label) ?></option><?php endforeach ?>
        </select><button class="button button-dark">Filtruj</button>
    </form><?php else: ?><a class="button button-dark" href="/admin/zapytania">Wszystkie zapytania</a><?php endif ?>
    <a class="button button-lime" href="/admin/eksport.csv">Eksport CSV</a>
</div>
<?php if (!$rows): ?><p class="admin-panel">Brak zapytań do wyświetlenia.</p>
<?php else: ?><div class="table-wrap" tabindex="0" role="region" aria-label="Tabela zapytań"><table><thead><tr><th scope="col">Nr</th><th scope="col">Kontakt</th><th scope="col">Miejscowość</th><th scope="col">Data</th><th scope="col">Status</th></tr></thead><tbody>
    <?php foreach ($rows as $row): $data = json_decode($row['data'], true, flags: JSON_THROW_ON_ERROR); ?><tr>
        <td><a href="/admin/zapytania/<?= h($row['id']) ?>" aria-label="<?= h('Otwórz zapytanie nr ' . $row['id']) ?>">#<?= h($row['id']) ?></a></td>
        <td><?= h($data['name']) ?><small><?= h($data['company'] ?: $data['email']) ?></small></td>
        <td><?= h($data['city']) ?></td><td><?= h($row['created_at']) ?></td><td><span class="status"><?= h(LEAD_STATES[$row['status']]) ?></span></td>
    </tr><?php endforeach ?>
</tbody></table></div><?php endif ?>
<?php if ($view === 'leads'): ?><nav class="admin-actions pagination" aria-label="Strony wyników">
    <?php if ($page > 1): ?><a href="?status=<?= h($filter) ?>&amp;strona=<?= $page - 1 ?>">Poprzednia</a><?php endif ?>
    <?php if (count($rows) === $size): ?><a href="?status=<?= h($filter) ?>&amp;strona=<?= $page + 1 ?>">Następna</a><?php endif ?>
</nav><?php endif ?>
<?php elseif ($view === 'lead'):
    $data = json_decode($lead['data'], true, flags: JSON_THROW_ON_ERROR);
    $files = query('SELECT id, original_name, size_bytes FROM files WHERE lead_id = ?', [$lead['id']])->fetchAll();
    $notes = query('SELECT n.note, n.created_at, a.email FROM lead_notes n JOIN admins a ON a.id = n.admin_id WHERE n.lead_id = ? ORDER BY n.id DESC', [$lead['id']])->fetchAll();
?>
<div class="admin-columns">
    <section class="admin-panel"><h2>Dane zapytania</h2>
        <dl class="lead-data">
            <dt>Typ</dt><dd><?= h(inquiryTypeLabel($data)) ?></dd>
            <?php if (isset($data['procurement_type'])): ?>
                <dt>Cel zapytania instytucji</dt><dd><?= h(PROCUREMENT_TYPES[$data['procurement_type'] ?? ''] ?? '—') ?></dd>
                <?php foreach (procurementFields() as $key => [$label]): ?>
                    <?php $value = $data[$key] ?? ''; ?>
                    <dt><?= h($label) ?></dt><dd><?= h($value === '' ? '—' : ($key === 'procedure_deadline' ? str_replace('T', ' ', $value) : $value)) ?></dd>
                <?php endforeach ?>
            <?php endif ?>
            <?php foreach (inquiryFields() as $key => [$label]): ?><dt><?= h($label) ?></dt><dd><?= h($data[$key] ?: '—') ?></dd><?php endforeach ?>
            <dt>Usługi</dt><dd><?= h(implode(', ', $data['service_names'] ?? [])) ?></dd>
            <dt>Współpraca</dt><dd><?= h(['one' => 'Jednorazowa', 'ongoing' => 'Stała', 'undecided' => 'Do ustalenia'][$data['cooperation']] ?? '—') ?></dd>
            <dt>Opis</dt><dd><?= nl2br(h($data['description'])) ?></dd>
            <dt>Informacja RODO</dt><dd><?= !empty($data['privacy']) ? 'Potwierdzono' : '—' ?> <?= h($data['privacy_notice'] ?? '') ?></dd>
        </dl>
        <?php if (in_array($data['type'] ?? 'quote', ['quote', 'procurement'], true) && filter_var($data['email'] ?? '', FILTER_VALIDATE_EMAIL)): ?>
            <p><a href="/admin/odbiorcy/nowy?zapytanie=<?= h($lead['id']) ?>">Przygotuj odpowiedź w korespondencji</a></p>
        <?php endif ?>
        <h3>Załączniki</h3>
        <?php if (!$files): ?><p>Brak załączników.</p><?php else: ?><ul class="attachment-list">
            <?php foreach ($files as $file): ?><li><a href="/admin/zalaczniki/<?= h($file['id']) ?>"><?= h($file['original_name']) ?></a> (<?= h((int) ceil($file['size_bytes'] / 1024)) ?> KB)</li><?php endforeach ?>
        </ul><?php endif ?>
    </section>
    <section class="admin-panel"><h2>Obsługa zapytania</h2>
        <form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
            <label class="field"><span id="lead-status-label">Status</span><select name="status" aria-labelledby="lead-status-label">
                <?php foreach (LEAD_STATES as $key => $label): ?><option value="<?= h($key) ?>"<?= $lead['status'] === $key ? ' selected' : '' ?>><?= h($label) ?></option><?php endforeach ?>
            </select></label>
            <label class="field">Notatka z kontaktu<textarea name="note" maxlength="4000"></textarea></label>
            <button class="button button-lime" type="submit">Zapisz</button>
        </form>
        <h2 class="admin-subhead">Historia kontaktów</h2>
        <?php if (!$notes): ?><p>Nie zapisano jeszcze notatek.</p><?php endif ?>
        <?php foreach ($notes as $note): ?><article class="admin-note"><small><?= h($note['created_at'] . ' · ' . $note['email']) ?></small><p><?= nl2br(h($note['note'])) ?></p></article><?php endforeach ?>
    </section>
</div>
<?php elseif ($view === 'audit'):
    $entries = query('SELECT l.event, l.created_at, a.email FROM audit_log l JOIN admins a ON a.id = l.admin_id ORDER BY l.id DESC LIMIT 200')->fetchAll();
?>
<p class="hint">Ostatnie 200 zdarzeń administracyjnych.</p>
<div class="table-wrap" tabindex="0" role="region" aria-label="Tabela zdarzeń"><table><thead><tr><th scope="col">Data</th><th scope="col">Administrator</th><th scope="col">Zdarzenie</th></tr></thead>
    <tbody><?php foreach ($entries as $entry): ?><tr><td><?= h($entry['created_at']) ?></td><td><?= h($entry['email']) ?></td><td><?= h($entry['event']) ?></td></tr><?php endforeach ?></tbody>
</table></div>
<?php endif ?>
