<?php
$title = 'Pengguna';
$activePage = 'users';
require __DIR__ . '/_header.php';
?>
<section class="page-heading"><p class="eyebrow">AUDIT DAN ADMINISTRASI</p><h1>Pengguna</h1><p class="heading-copy"><?= $user['role'] === 'admin' ? 'Kelola nama tampilan dan akses akun STPA' : 'Daftar akun dan status akses untuk keperluan audit' ?></p></section>
<section class="user-admin-layout">
    <div class="user-table-section">
        <div class="section-title">
            <div><p class="eyebrow">AKUN TERDAFTAR</p><h2>Daftar</h2></div>
            <span class="history-count"><?= e(count($users)) ?> akun</span>
        </div>
        <form class="user-search-form" method="get" action="">
            <input type="hidden" name="page" value="pengguna">
            <label class="search-field">
                <span aria-hidden="true">⌕</span>
                <input type="search" name="q" value="<?= e($userSearch) ?>" placeholder="Cari nama atau username Wikimedia" aria-label="Cari pengguna">
            </label>
            <button class="button button-quiet" type="submit">Cari</button>
            <?php if ($userSearch !== ''): ?><a class="text-link" href="<?= e(path('pengguna')) ?>">Hapus pencarian</a><?php endif; ?>
        </form>
        <div class="table-wrap"><table class="user-table"><thead><tr><th>AKUN WIKIMEDIA</th><th>PERAN</th><th>AKSES OAUTH</th><th>STATUS</th><th>BERGABUNG</th><?php if ($user['role'] === 'admin'): ?><th>PENGELOLAAN</th><?php endif; ?></tr></thead><tbody>
            <?php foreach ($users as $account): ?>
                <tr>
                    <td><span class="cell-primary"><?= e($account['display_name']) ?></span><small class="cell-muted"><?= e($account['username']) ?></small></td>
                    <td><span class="role-chip role-chip-small"><?= e(mb_strtoupper(role_label($account['role']))) ?></span></td>
                    <td><span class="oauth-state <?= $account['oauth_user_id'] ? 'oauth-linked' : 'oauth-pending' ?>"><?= $account['oauth_user_id'] ? 'Terhubung' : 'Menunggu login pertama' ?></span></td>
                    <td><span class="account-state <?= $account['is_active'] ? 'account-active' : 'account-inactive' ?>"><span></span><?= $account['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
                    <td class="cell-muted"><?= e(format_date_only($account['created_at'])) ?></td>
                    <?php if ($user['role'] === 'admin'): ?><td class="user-actions">
                        <form method="post" class="user-name-form">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="update_user_display_name">
                            <input type="hidden" name="user_id" value="<?= e($account['id']) ?>">
                            <label class="sr-only" for="display-name-<?= e($account['id']) ?>">Nama tampilan <?= e($account['username']) ?></label>
                            <input id="display-name-<?= e($account['id']) ?>" name="display_name" value="<?= e($account['display_name']) ?>" required maxlength="120">
                            <button class="text-button" type="submit">Simpan nama</button>
                        </form>
                        <?php if ((int) $account['id'] !== (int) $user['id']): ?>
                            <form method="post" onsubmit="return confirm('Hapus akun <?= e($account['username']) ?> dari database? Komentar audit dan catatan pembatasan tetap tersimpan. Tiket yang ditugaskan akan menjadi belum ditugaskan.');">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete_user_account">
                                <input type="hidden" name="user_id" value="<?= e($account['id']) ?>">
                                <button class="text-button" type="submit">Hapus akses</button>
                            </form>
                        <?php endif; ?>
                    </td><?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if (!$users): ?><tr><td colspan="<?= $user['role'] === 'admin' ? 6 : 5 ?>">Tidak ada akun yang cocok dengan pencarian.</td></tr><?php endif; ?>
        </tbody></table></div>
    </div>
    <?php if ($user['role'] === 'admin'): ?><aside class="content-panel create-user-panel">
        <div class="panel-heading">
            <h2>Izinkan Akun Wikimedia</h2>
        </div>
        <p class="panel-copy">Pengguna harus masuk sekali melalui Wikimedia untuk mengikat akunnya. Menghapus akses menghapus akun dari database, tetapi histori komentar dan catatan pembatasan tetap tersimpan sebagai audit.</p>
        <form method="post" class="form-stack compact-stack">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="create_user">
            <label>Nama akun Wikimedia<input name="username" required maxlength="80" autocomplete="off" placeholder="Nama akun persis dari Wikimedia"></label>
            <label>Nama tampilan<input name="display_name" required maxlength="120"></label>
            <label>Peran<select name="role"><option value="petugas">Pengurus</option><option value="admin">Developer</option><option value="wmf">Staf WMF</option></select></label>
            <button class="button button-primary button-wide" type="submit">Izinkan <span aria-hidden="true">→</span></button>
        </form>
    </aside><?php endif; ?>
</section>
<?php require __DIR__ . '/_footer.php'; ?>