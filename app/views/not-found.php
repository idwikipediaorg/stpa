<?php
$title = '404';
require __DIR__ . '/_header.php';
?>
<section class="empty-state"><span class="eyebrow">404 · TIDAK DITEMUKAN</span><h1>Halaman ini tidak tersedia bung!</h1><p>Periksa pranala atau kembali ke halaman utama</p><a class="button button-primary" href="<?= e(path('/')) ?>">Kembali <span aria-hidden="true">→</span></a></section>
<?php require __DIR__ . '/_footer.php'; ?>