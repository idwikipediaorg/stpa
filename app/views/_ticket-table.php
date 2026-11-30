<?php if (!$tickets): ?>
    <div class="table-empty"><strong>Belum ada permohonan</strong><span>Ubah filter atau buat permohonan baru.</span></div>
<?php else: ?>
<div class="table-wrap"><table class="ticket-table">
    <thead><tr><th>PERMOHONAN</th><th>PEMOHON</th><th>KATEGORI</th><th>STATUS</th><th>PENGURUS</th><th>PEMBARUAN</th></tr></thead>
    <tbody>
    <?php foreach ($tickets as $item): ?>
        <tr>
            <td data-label="Permohonan"><a class="ticket-title" href="<?= e(path('tiket', ['id' => $item['id']])) ?>"><span class="ticket-id"><?= e(format_ticket_id($item['public_id'])) ?></span><strong><?= e($item['subject']) ?></strong></a></td>
            <td data-label="Pemohon"><span class="cell-primary"><?= e($item['requester_name']) ?></span></td>
            <td data-label="Kategori"><span class="category-label"><span class="category-dot category-<?= e($item['category']) ?>"></span><?= e(category_labels()[$item['category']] ?? $item['category']) ?></span></td>
            <td data-label="Status"><span class="status-pill status-<?= e($item['status']) ?>"><span></span><?= e(status_labels()[$item['status']] ?? $item['status']) ?></span></td>
            <td data-label="Pengurus" class="cell-muted"><?= e($item['assignee_name'] ?: 'Belum ditugaskan') ?></td>
            <td data-label="Pembaruan" class="cell-muted"><?= e(format_date($item['updated_at'])) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php endif; ?>