<?php
$title = 'Dashboard';
$activePage = 'dashboard';
require __DIR__ . '/_header.php';
$categoryCounts = array_column($categoryStats, 'amount', 'category');
?>
<section class="page-heading heading-row">
    <div><p class="eyebrow">IKHTISAR</p><h1>Ringkasan</h1><p class="heading-copy">Pantau pekerjaan administratif yang perlu ditinjau dan ditindaklanjuti</p></div>
</section>
<section class="stat-grid" aria-label="Statistik tiket">
    <article class="stat-block stat-total"><div class="stat-label">TOTAL TIKET <span class="stat-mark">01</span></div><div class="stat-number"><?= e(number_format((int) $stats['total'])) ?></div><div class="stat-caption">Tercatat</div></article>
    <article class="stat-block"><div class="stat-label">PERLU DITINJAU <span class="stat-mark">02</span></div><div class="stat-number"><?= e(number_format((int) $stats['open_count'])) ?></div><div class="stat-caption"><span class="mini-dot dot-coral"></span>Baru masuk</div></article>
    <article class="stat-block"><div class="stat-label">SEDANG DIKERJAKAN <span class="stat-mark">03</span></div><div class="stat-number"><?= e(number_format((int) $stats['active_count'])) ?></div><div class="stat-caption"><span class="mini-dot dot-green"></span>Dalam penanganan</div></article>
    <article class="stat-block"><div class="stat-label">MENUNGGU <span class="stat-mark">04</span></div><div class="stat-number"><?= e(number_format((int) $stats['waiting_count'])) ?></div><div class="stat-caption"><span class="mini-dot dot-amber"></span>Butuh tindak lanjut</div></article>
</section>
<section class="category-strip">
    <div class="section-title"><div><p class="eyebrow">JENIS TIKET</p><h2>Antrean Berdasarkan Kategori</h2></div></div>
    <div class="category-grid">
        <?php foreach (category_labels() as $key => $label): ?>
        <a class="category-tile" href="<?= e(path('antrean', ['category' => $key])) ?>"><span class="category-tile-top"><span class="category-dot category-<?= e($key) ?>"></span><span class="tile-arrow">↗</span></span><strong><?= e($label) ?></strong><span class="tile-count"><?= e(number_format((int) ($categoryCounts[$key] ?? 0))) ?></span></a>
        <?php endforeach; ?>
    </div>
</section>
<section class="panel-section">
    <div class="section-title"><div><p class="eyebrow">AKTIVITAS TERBARU</p><h2>Tiket Terkini</h2></div><a class="text-link" href="<?= e(path('antrean')) ?>">Buka Antrean Seluruh Tiket <span aria-hidden="true">→</span></a></div>
    <?php $tickets = $recentTickets; require __DIR__ . '/_ticket-table.php'; ?>
</section>
<?php require __DIR__ . '/_footer.php'; ?>