<?php
$title = 'Beranda';
$activePage = 'beranda';
require __DIR__ . '/_header.php';
?>
<main class="public-home">
    <section class="home-intro">
        <img src="https://upload.wikimedia.org/wikipedia/commons/5/52/UTRS_icon.svg?utm_source=commons.wikimedia.org&amp;utm_campaign=index&amp;utm_content=original" alt="Ikon UTRS" width="75" height="75">
        <br /><br />
        <p class="eyebrow">WIKIPEDIA BAHASA INDONESIA</p>
        <h1>Sistem Tiket Permohonan Administratif</h1>
        <p>Ajukan permohonan kepada pengurus atau periksa perkembangan tiket yang sudah dibuat</p>
    </section>
    <?php if ($flashMessage): ?><div class="notice notice-<?= e($flashMessage['type']) ?>" role="status"><?= e($flashMessage['message']) ?></div><?php endif; ?>
    <div class="notice notice-info" role="alert">
        <p><b>Catatan:</b> Jika Anda terkena pemblokiran akun/IP secara global atau penguncian akun secara global, silahkan mengajukan permohonan melalui <u><a href="https://utrs-beta.wmflabs.org/">UTRS (Unblock Ticket Request System)</a></u>. Sistem ini hanya untuk permohonan tindakan administratif di Wikipedia bahasa Indonesia.</p>
    </div>
    <section class="home-actions" aria-label="Layanan tiket STPA">
        <article class="home-action home-request">
            <div class="home-action-top"><span class="home-index"><img src="https://upload.wikimedia.org/wikipedia/commons/8/8a/OOjs_UI_icon_edit-ltr.svg?utm_source=commons.wikimedia.org&utm_campaign=index&utm_content=original" alt="01" width="18" height="18"></span></div>
            <p class="eyebrow">MENGAJUKAN PERMOHONAN</p>
            <h2>Buat Sebuah Tiket Baru</h2>
            <p class="home-action-copy">Kirim banding pemblokiran, permohonan penghapusan revisi, atau kebutuhan administratif wiki lainnya</p>
            <a class="button button-primary" href="<?= e(path('baru')) ?>">Buat Tiket <span aria-hidden="true">→</span></a>
        </article>
        <article class="home-action home-track">
            <div class="home-action-top"><span class="home-index"><img src="https://upload.wikimedia.org/wikipedia/commons/d/de/OOjs_UI_icon_search-ltr.svg?utm_source=commons.wikimedia.org&utm_campaign=index&utm_content=original" alt="02" width="18" height="18"></span></div>
            <p class="eyebrow">SUDAH PUNYA ID TIKET?</p>
            <h2>Lihat Perkembangan</h2>
            <p class="home-action-copy">Masukkan kode tiket untuk melihat status, rincian permohonan, dan catatan pengurus</p>
            <form method="post" class="home-track-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="track_ticket">
                <label class="sr-only" for="home-ticket-id">ID tiket</label>
                <div class="home-track-row"><input id="home-ticket-id" name="ticket_id" placeholder="STPA-0123456789ABCDEF" maxlength="21" autocomplete="off" required><button class="button button-quiet" type="submit" title="Cek tiket" aria-label="Cek Tiket"><span aria-hidden="true">→</span></button></div>
            </form>
        </article>
    </section>
<?php require __DIR__ . '/_footer.php'; ?>