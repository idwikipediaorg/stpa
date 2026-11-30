<?php
$title = 'Lacak';
$activePage = 'lacak';
require __DIR__ . '/_header.php';
?>
<main class="public-content">
    <section class="page-heading">
        <p class="eyebrow">PELACAKAN</p>
        <h1>Cek Status Tiket</h1>
        <p class="heading-copy">Masukkan ID tiket yang diberikan setelah formulir terkirim</p>
        <p class="heading-copy">Semua waktu ditampilkan dalam WIB (UTC+7).</p>
    </section>
    <?php if ($flashMessage): ?><div class="notice notice-<?= e($flashMessage['type']) ?>" role="status"><?= e($flashMessage['message']) ?></div><?php endif; ?>
    <form method="post" class="track-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="track_ticket">
        <label for="ticket-id">ID tiket</label>
        <div class="track-input-row"><input id="ticket-id" name="ticket_id" placeholder="STPA-0123456789ABCDEF" autocomplete="off" maxlength="21" required><button class="button button-primary" type="submit">Cari <span aria-hidden="true">→</span></button></div>
    </form>
    <?php if ($lookupError): ?><div class="track-error" role="status"><?= e($lookupError) ?></div><?php endif; ?>
    <?php if ($lookupTicket): ?>
        <section class="track-result" aria-live="polite">
            <div class="track-result-head"><div><p class="eyebrow">HASIL</p><span class="ticket-id-large"><?= e(format_ticket_id($lookupTicket['public_id'])) ?></span></div><span class="status-pill status-<?= e($lookupTicket['status']) ?>"><span></span><?= e(status_labels()[$lookupTicket['status']] ?? $lookupTicket['status']) ?></span></div>
            <h2><?= e($lookupTicket['subject']) ?></h2>
            <dl class="track-details"><div><dt>Kategori</dt><dd><?= e(category_labels()[$lookupTicket['category']] ?? $lookupTicket['category']) ?></dd></div><div><dt>Dikirim</dt><dd><?= e(format_date($lookupTicket['created_at'])) ?></dd></div><div><dt>Pembaruan terakhir</dt><dd><?= e(format_date($lookupTicket['updated_at'])) ?></dd></div></dl>
            <section class="track-description"><h3>Rincian</h3><div class="prose-text"><?= nl2br(e($lookupTicket['description'])) ?></div></section>
            <section class="track-comments"><div class="track-comments-heading"><h3>Catatan Pengurus</h3><span><?= e(count($lookupComments)) ?> catatan</span></div>
                <?php if (!$lookupComments): ?><p class="track-no-comments">Belum ada catatan dari pengurus</p><?php else: ?>
                    <div class="timeline">
                        <?php foreach ($lookupComments as $comment): ?>
                            <article class="timeline-item"><span class="timeline-dot"></span><div class="timeline-head"><strong><?= e($comment['display_name']) ?></strong><span class="role-chip role-chip-small"><?= e(mb_strtoupper(role_label($comment['role']))) ?></span><time><?= e(format_date($comment['created_at'])) ?></time></div><div class="timeline-body"><?= nl2br(e($comment['body'])) ?></div></article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
            <p class="track-privacy">Siapa pun yang memiliki ID tiket ini dapat melihat rincian dan catatan penanganannya. Jaga kerahasiaan ID tiket tersebut!</p>
        </section>
    <?php endif; ?>
    <p class="track-footnote">Belum mengirim tiket? <a class="text-link" href="<?= e(path('baru')) ?>">Buat tiket baru<span aria-hidden="true">→</span></a></p>
</main>
<?php require __DIR__ . '/_footer.php'; ?>