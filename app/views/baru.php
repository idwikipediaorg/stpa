<?php
$title = 'Baru';
$activePage = 'baru';
require __DIR__ . '/_header.php';
?>
<br /><br />
<?php if ($flashMessage): ?><div class="notice notice-<?= e($flashMessage['type']) ?>" role="status"><?= e($flashMessage['message']) ?></div><?php endif; ?>
<section class="page-heading">
    <p class="eyebrow">BUAT TIKET BARU</p>
    <h1>Formulir Tiket</h1>
    <p class="heading-copy">Masukkan konteks permohonan yang cukup agar pengurus dapat meninjau permohonan dengan tepat</p>
</section>
<div class="notice notice-warn" role="alert">
    <p>Pada halaman berikutnya, Anda akan diberikan ID tiket. Simpan di tempat yang aman. Jika Anda melupakannya Anda dapat memulihkannya, tetapi hanya jika akun Wikimedia Anda memiliki alamat surel yang valid atau Anda menyertakan surel yang valid saat mengisi formulir. <b>JANGAN BAGIKAN ID TIKET kepada siapa pun!</b></p>
</div>
<div class="notice notice-info" role="alert">
    <p>Setelah mengajukan permohonan, Anda akan mendapatkan ID tiket. Anda perlu memeriksa kembali untuk melihat pembaruan status tiket Anda. Seorang pengurus akan meninjau permohonan Anda pada waktunya, durasi proses banding bisa sangat bervariasi. Harap diperhatikan bahwa dengan mengirimkan permohonan ini, Anda setuju untuk merilisnya di bawah lisensi domain publik sehingga permohonan ini dapat disalin ke Wikipedia jika diperlukan. Jika Anda tidak setuju, jangan mengajukan permohonan. Jika Anda memiliki pertanyaan, silakan hubungi kami melalui <u><a href="mailto:info-id@wikimedia.org">info-id@wikimedia.org</a></u>. <b>Perlu diketahui: Kami tidak akan mempercepat ataupun menyunting permohonan Anda. Informasi ini disediakan hanya untuk tujuan pemberian keterangan.</b></p>
</div>
<form method="post" class="request-form">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="create_ticket">
    <section class="form-section">
        <div class="form-section-heading">
            <span class="section-number">01</span>
            <div>
                <h2>Jenis</h2>
                <p>Pilih kategori yang paling sesuai</p>
            </div>
        </div>
        <div class="category-choice">
            <?php foreach (category_labels() as $key => $label): ?>
                <label class="choice-option">
                    <input type="radio" name="category" value="<?= e($key) ?>" required>
                    <span class="choice-indicator"></span>
                    <span class="choice-copy">
                        <strong><?= e($label) ?></strong>
                            <small>
                                <?php if ($key === 'block-appeal'): ?>
                                    Tinjauan atas pemblokiran akun atau alamat IP
                                <?php elseif ($key === 'revision-delete'): ?>
                                    Permintaan peninjauan penghapusan revisi
                                <?php else: ?>
                                    Kebutuhan administratif lain terkait wiki
                                <?php endif; ?>
                            </small>
                        </span>
                </label>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="form-section">
        <div class="form-section-heading">
            <span class="section-number">02</span>
            <div>
                <h2>Informasi pemohon</h2>
                <p>Identitas yang dapat digunakan pengurus untuk meninjau konteks</p>
            </div>
        </div>
        <div class="field-grid">
            <label class="field-full">Nama akun <div class="required">* Wajib</div><input name="requester_name" maxlength="120" required placeholder="Contoh: Astrosaax. Jika akun sementara: ~YYYY-12345-6"></label>
            <label class="field-full">Surel<input name="requester_email" type="email" maxlength="190" placeholder="nama@contoh.org"></label>
        </div>
    </section>
    <section class="form-section">
        <div class="form-section-heading">
            <span class="section-number">03</span>
            <div>
                <h2>Rincian</h2>
                <p>Jelaskan apa yang terjadi dan tindakan yang dimohon</p>
            </div>
        </div>
        <div class="field-grid">
            <label class="field-full">Subjek<div class="required">* Wajib</div><input name="subject" maxlength="180" required placeholder="Ringkasan singkat permohonan"></label>
            <label class="field-full">Deskripsi<div class="required">* Wajib</div><textarea name="description" rows="7" required maxlength="10000" placeholder="Sertakan pranala, waktu kejadian, dan informasi lain yang relevan"></textarea></label>
        </div>
    </section>
    <section class="form-section captcha-section">
        <div class="form-section-heading">
            <span class="section-number">04</span>
            <div>
                <h2>Verifikasi</h2>
                <p>Jawab soal singkat untuk mengirim permohonan.</p>
            </div>
        </div>
        <label class="captcha-field" for="captcha-answer">Berapakah <?= e($captcha['left']) ?> + <?= e($captcha['right']) ?>?<div class="required">* Wajib</div>
            <input id="captcha-answer" name="captcha_answer" type="number" inputmode="numeric" min="0" max="20" autocomplete="off" required>
        </label>
    </section>
    <div class="form-actions">
        <a class="button button-quiet" href="/">Batalkan</a>
        <button class="button button-primary" type="submit">Kirimkan <span aria-hidden="true">→</span></button>
    </div>
</form>
<?php require __DIR__ . '/_footer.php'; ?>