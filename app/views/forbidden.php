<?php
$title = 'Akses Terbatas';
require __DIR__ . '/_header.php';
?>
<?php if ($user === null): ?>
<main class="public-content">
    <section class="page-heading">
        <p class="eyebrow">AKSES TERBATAS</p>
        <h1>Area Terbatas Untuk Publik</h1>
        <p class="heading-copy">Anda tidak memiliki akses ke halaman ini! Silahkan masuk log jika Anda memiliki akses</p>
    </section>
    <section class="empty-state">
        <a class="button button-primary" href="callback.php?start=1">Masuk Log</a>
    </section>
</main>
<?php else: ?>
<main class="public-content">
    <section class="page-heading">
        <p class="eyebrow">AKSES TERBATAS</p>
        <h1>Area Terbatas Untuk Pengurus</h1>
        <p class="heading-copy">Anda tidak memiliki akses ke halaman ini! Silahkan keluar log</p>
    </section>
</main>
<?php endif; ?>
<?php require __DIR__ . '/_footer.php'; ?>