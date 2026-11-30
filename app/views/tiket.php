<?php
$title = format_ticket_id($ticket['public_id']);
$activePage = 'tiket';
require __DIR__ . '/_header.php';
?>
<div class="ticket-back">
    <a class="text-link" href="<?= e(path('antrean')) ?>">
        <span aria-hidden="true">←</span> Kembali
    </a>
    <span class="ticket-id-large"><?= e(format_ticket_id($ticket['public_id'])) ?></span>
</div>
<section class="ticket-heading">
    <div>
        <div class="ticket-heading-meta">
            <span class="category-label">
                <span class="category-dot category-<?= e($ticket['category']) ?>"></span>
                <?= e(category_labels()[$ticket['category']] ?? $ticket['category']) ?>
            </span>
            <span class="status-pill status-<?= e($ticket['status']) ?>">
                <span></span>
                <?= e(status_labels()[$ticket['status']] ?? $ticket['status']) ?>
            </span>
        </div>
        <h1><?= e($ticket['subject']) ?></h1>
        <p>Dibuat pada <?= e(format_date($ticket['created_at'])) ?>, oleh <?= e($ticket['requester_name']) ?>. Semua waktu ditampilkan dalam WIB (UTC+7).</p>
    </div>
</section>
<div class="ticket-layout">
    <div class="ticket-main-column">
        <section class="content-panel request-description">
            <div class="panel-heading">
                <h2><?= e($ticket['subject']) ?></h2>
                <span class="panel-label">DARI <?= e(mb_strtoupper($ticket['requester_name'])) ?></span>
            </div>
            <div class="prose-text"><?= nl2br(e($ticket['description'])) ?></div>
        </section>
        <section class="history-section">
            <div class="section-title">
                <div>
                    <p class="eyebrow">CATATAN</p>
                    <h2>Histori Catatan Tiket</h2>
                </div>
                <span class="history-count"><?= e(count($comments)) ?> catatan</span>
            </div>
            <?php if (!$comments): ?>
                <div class="history-empty">Belum ada catatan. Tambahkan catatan atau pembaruan pertama</div>
            <?php else: ?>
                <div class="timeline">
                    <?php foreach ($comments as $comment): ?>
                        <article class="timeline-item">
                            <span class="timeline-dot"></span>
                            <div class="timeline-head">
                                <strong><?= e($comment['display_name']) ?></strong>
                                <span class="role-chip role-chip-small"><?= e(mb_strtoupper(role_label($comment['role']))) ?></span>
                                <time><?= e(format_date($comment['created_at'])) ?></time>
                            </div>
                            <div class="timeline-body"><?= nl2br(e($comment['body'])) ?></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if ($user['role'] !== 'wmf'): ?><form method="post" class="comment-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="add_comment">
                <input type="hidden" name="ticket_id" value="<?= e($ticket['id']) ?>">
                <label for="comment-body">Tambahkan Catatan Baru</label>
                <textarea id="comment-body" name="body" rows="4" required maxlength="10000" placeholder="Tulis pertanyaan, pembaruan, atau hasil peninjauan…"></textarea>
                <label for="comment-body" class="notice-warn">PERINGATAN: Catatan akan terlihat oleh pemohon, pengurus, dan developer</label>
                <div class="comment-actions">
                    <button class="button button-primary" type="submit">Kirimkan <span aria-hidden="true">→</span></button>
                </div>
            </form><?php else: ?><p class="panel-copy">Akun Staf WMF memiliki akses baca saja, komentar dan perubahan tiket tidak dapat dikirim.</p><?php endif; ?>
        </section>
    </div>
    <aside class="ticket-sidebar">
        <section class="content-panel metadata-panel">
            <div class="panel-heading">
                <h2>Informasi Pemohon</h2>
            </div>
            <dl class="detail-list">
                <div>
                    <dt>Nama Pengguna</dt>
                    <dd><?= e($ticket['requester_name']) ?></dd>
                </div>
                <div>
                    <dt>Surel</dt>
                    <dd><?= $ticket['requester_email'] ? e($ticket['requester_email']) : '<span class="cell-muted">Tidak dicantumkan</span>' ?></dd>
                </div>
                <div>
                    <dt>Diperbarui</dt>
                    <dd><?= e(format_date($ticket['updated_at'])) ?></dd>
                </div>
                <div>
                    <dt>Pengurus</dt>
                    <dd><?= e($ticket['assignee_name'] ?: 'Belum ditugaskan') ?></dd>
                </div>
            </dl>
        </section>
        <?php if (in_array($user['role'], ['admin', 'wmf'], true)): ?>
            <section class="content-panel ip-block-panel" id="ip-block-panel">
                <div class="panel-heading"><h2>Pembatasan Tiket</h2></div>
                <?php if ($user['role'] === 'admin'): ?>
                <?php if ($requesterIpBlock): ?>
                    <p class="block-state">Aktif sampai <?= e(format_date($requesterIpBlock['blocked_until'])) ?></p>
                    <p class="block-reason"><?= e($requesterIpBlock['reason']) ?></p>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="unblock_ticket_ip">
                        <input type="hidden" name="ticket_id" value="<?= e($ticket['id']) ?>">
                        <button class="button button-quiet button-wide" type="submit">Hapus Pembatasan</button>
                    </form>
                <?php elseif ($ticket['requester_ip']): ?>
                    <p class="panel-copy">Gunakan hanya untuk permohonan berulang yang tidak produktif. Masa pembatasan hanya maksimal 7 hari.</p>
                    <form method="post" class="form-stack compact-stack">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="block_ticket_ip">
                        <input type="hidden" name="ticket_id" value="<?= e($ticket['id']) ?>">
                        <label>Durasi
                            <select name="duration_days" required>
                                <option value="1">1 hari</option>
                                <option value="2">2 hari</option>
                                <option value="3">3 hari</option>
                                <option value="4">4 hari</option>
                                <option value="5">5 hari</option>
                                <option value="6">6 hari</option>
                                <option value="7">7 hari (maksimum)</option>
                            </select>
                        </label>
                        <label>Alasan
                            <textarea name="reason" rows="3" maxlength="500" required placeholder="Jelaskan alasan pembatasan"></textarea>
                        </label>
                        <button class="button button-primary button-wide" type="submit">Batasi</button>
                    </form>
                <?php else: ?>
                    <p class="panel-copy">IP tidak tercatat untuk tiket ini. Tiket lama yang dibuat sebelum pencatatan IP aktif tidak dapat digunakan untuk membatasi pengiriman, gunakan tiket baru yang memiliki IP tercatat</p>
                <?php endif; ?>
                <p class="block-privacy">Alamat IP tidak ditampilkan. Informasi ini disimpan untuk menjalankan pembatasan pengiriman</p>
                <?php else: ?>
                    <?php if ($requesterIpBlock): ?>
                        <p class="block-state">Aktif sampai <?= e(format_date($requesterIpBlock['blocked_until'])) ?></p>
                        <p class="block-reason"><?= e($requesterIpBlock['reason']) ?></p>
                    <?php else: ?>
                        <p class="panel-copy">Tidak ada pembatasan aktif yang tercatat untuk tiket ini.</p>
                    <?php endif; ?>
                    <p class="block-privacy">Ringkasan ini hanya untuk audit, Staf WMF tidak dapat mengubah pembatasan.</p>
                <?php endif; ?>
            </section>
        <?php endif; ?>
        <?php if ($user['role'] !== 'wmf'): ?><section class="content-panel update-panel">
            <div class="panel-heading">
                <h2>Perbarui Tiket</h2>
            </div>
            <br />
            <form method="post" class="form-stack compact-stack">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="update_ticket">
                <input type="hidden" name="ticket_id" value="<?= e($ticket['id']) ?>">
                <label>Status
                    <select name="status">
                        <?php foreach (status_labels() as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= $ticket['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <?php if ($user['role'] === 'admin'): ?>
                    <label>Pengurus
                        <select name="assigned_to">
                            <option value="">Belum ditugaskan</option>
                            <?php foreach ($staff as $member): ?>
                                <option value="<?= e($member['id']) ?>" <?= (int) $ticket['assigned_to'] === (int) $member['id'] ? 'selected' : '' ?>><?= e($member['display_name']) ?> · <?= e(role_label($member['role'])) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                <?php elseif (!$ticket['assigned_to'] || (int) $ticket['assigned_to'] === (int) $user['id']): ?>
                    <label class="check-row">
                        <input type="checkbox" name="take_ticket" value="1" <?= (int) $ticket['assigned_to'] === (int) $user['id'] ? 'checked' : '' ?>>
                        <span><?= (int) $ticket['assigned_to'] === (int) $user['id'] ? 'Tiket ditangani oleh saya' : 'Tugaskan tiket ini kepada saya' ?></span>
                    </label>
                <?php endif; ?>
                <button class="button button-primary button-wide" type="submit">Simpan</button>
            </form>
        </section><?php endif; ?>
    </aside>
</div>
<?php require __DIR__ . '/_footer.php'; ?>