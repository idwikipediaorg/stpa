<?php
$title = 'Antrean';
$activePage = 'antrean';
require __DIR__ . '/_header.php';
?>
<section class="page-heading heading-row">
    <div><p class="eyebrow">ANTREAN</p><h1>Semua Tiket</h1><p class="heading-copy">Cari, saring, dan buka tiket untuk melihat detail tindak lanjut</p></div>
</section>
<form class="filter-bar" method="get">
    <input type="hidden" name="page" value="antrean">
    <label class="search-field"><span aria-hidden="true">⌕</span><input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Cari ID, pemohon, wiki, atau subjek" aria-label="Cari permohonan"></label>
    <label class="filter-select"><span class="sr-only">Kategori</span><select name="category"><option value="">Semua kategori</option><?php foreach (category_labels() as $key => $label): ?><option value="<?= e($key) ?>" <?= $filters['category'] === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
    <label class="filter-select"><span class="sr-only">Status</span><select name="status"><option value="">Semua status</option><?php foreach (status_labels() as $key => $label): ?><option value="<?= e($key) ?>" <?= $filters['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
    <button class="button button-quiet" type="submit">Terapkan</button>
</form>
<div class="list-meta"><span><strong><?= e(count($tickets)) ?></strong> tiket ditemukan <small>(maksimal 200 terbaru)</small></span><a class="text-link" href="<?= e(path('antrean')) ?>">Bersihkan Filter</a></div>
<?php require __DIR__ . '/_ticket-table.php'; ?>
<?php require __DIR__ . '/_footer.php'; ?>