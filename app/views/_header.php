<?php
$title = $title ?? 'Ruang kerja';
$activePage = $activePage ?? $view;
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>STPA | <?= e($title) ?></title>
    <link rel="icon" href="https://upload.wikimedia.org/wikipedia/commons/5/52/UTRS_icon.svg?utm_source=commons.wikimedia.org&amp;utm_campaign=index&amp;utm_content=original" type="image/svg+xml">
    <link rel="stylesheet" href="assets/app.css">
</head>
<body>
<?php if (!empty($user)): ?>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="<?= e(path('dashboard')) ?>" aria-label="STPA beranda">
            <span class="brand-mark"><img src="https://upload.wikimedia.org/wikipedia/commons/5/52/UTRS_icon.svg?utm_source=commons.wikimedia.org&amp;utm_campaign=index&amp;utm_content=original" alt="Ikon UTRS" width="27" height="27"></span>
            <span class="brand-copy"><strong>STPA</strong><small>Sistem Tiket Permohonan Administratif</small></span>
        </a>
        <div class="side-label">NAVIGASI</div>
        <nav class="side-nav" aria-label="Navigasi utama">
            <a class="nav-link <?= $activePage === 'dashboard' ? 'is-active' : '' ?>" href="<?= e(path('dashboard')) ?>"><img src="https://upload.wikimedia.org/wikipedia/commons/a/a3/OOjs_UI_icon_articles-ltr.svg?utm_source=commons.wikimedia.org&utm_campaign=index&utm_content=original" alt="Dashboard" width="20" height="20">Dashboard</a>
            <a class="nav-link <?= in_array($activePage, ['antrean', 'tickets', 'ticket'], true) ? 'is-active' : '' ?>" href="<?= e(path('antrean')) ?>"><img src="https://upload.wikimedia.org/wikipedia/commons/b/b2/OOjs_UI_icon_listBullet-ltr.svg?utm_source=commons.wikimedia.org&utm_campaign=index&utm_content=original" alt="Antrean" width="20" height="20">Antrean</a>
            <?php if (in_array($user['role'], ['admin', 'wmf'], true)): ?>
                <a class="nav-link <?= in_array($activePage, ['pengguna', 'users'], true) ? 'is-active' : '' ?>" href="<?= e(path('pengguna')) ?>"><img src="https://upload.wikimedia.org/wikipedia/commons/f/f7/OOjs_UI_icon_userGroup-ltr.svg?utm_source=commons.wikimedia.org&utm_campaign=index&utm_content=original" alt="Pengguna" width="20" height="20">Pengguna</a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-bottom">
            <div class="sidebar-note"><span class="status-dot"></span><span class="today-date"><?= e(date('d M Y')) ?></span></div>
        </div>
    </aside>
    <main class="main-area">
        <header class="topbar">
            <div class="profile-row">
                <span class="avatar"><img src="https://upload.wikimedia.org/wikipedia/commons/f/f9/OOjs_UI_icon_userAvatar-constructive.svg?utm_source=commons.wikimedia.org&utm_campaign=index&utm_content=original" alt="Avatar" width="20" height="20"></span>
                <span class="profile-copy"><strong><?= e($user['display_name']) ?></strong><small><span class="role-chip"><?= e(role_label($user['role'])) ?></span></small></span>
            </div>
            <div class="topbar-right">
                <form method="post" class="logout-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="logout">
                    <button class="icon-button" type="submit" title="Keluar Log" aria-label="Keluar Log"><img src="https://upload.wikimedia.org/wikipedia/commons/8/8a/OOjs_UI_icon_logOut-ltr.svg?utm_source=commons.wikimedia.org&utm_campaign=index&utm_content=original" alt="Keluar" width="18" height="18"></button>
                </form>
            </div>
        </header>
        <div class="page-content">
            <?php if ($flashMessage): ?>
                <div class="notice notice-<?= e($flashMessage['type']) ?>" role="status"><?= e($flashMessage['message']) ?></div>
            <?php endif; ?>
<?php else: ?>
<div class="auth-shell">
    <div class="auth-top">
        <a class="brand" href="/">
            <span class="brand-mark"><img src="https://upload.wikimedia.org/wikipedia/commons/5/52/UTRS_icon.svg?utm_source=commons.wikimedia.org&amp;utm_campaign=index&amp;utm_content=original" alt="Ikon UTRS" width="27" height="27"></span>
            <span class="brand-copy"><strong>STPA</strong><small>Sistem Tiket Permohonan Administratif</small></span>
        </a>
        <nav class="public-nav" aria-label="Menu situs">
            <a href="callback.php?start=1" title="Masuk dengan akun Wikimedia" aria-label="Masuk dengan akun Wikimedia">
                <center><img src="https://upload.wikimedia.org/wikipedia/commons/8/8a/OOjs_UI_icon_logOut-ltr.svg?utm_source=commons.wikimedia.org&utm_campaign=index&utm_content=original" alt="Masuk" width="18" height="18"><br /><strong>Masuk Log</strong></center>
            </a>
        </nav>
    </div>
<?php endif; ?>