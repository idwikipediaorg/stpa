<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require STPA_ROOT . '/app/functions.php';
require STPA_ROOT . '/app/auth.php';

function callback_redirect(string $page): never
{
    header('Location: index.php?page=' . rawurlencode($page), true, 303);
    exit;
}

try {
    if (isset($_GET['start'])) {
        if (current_user() !== null) {
            callback_redirect('dashboard');
        }
        begin_oauth_login();
    }

    $account = finish_oauth_login();
    flash('success', 'Selamat datang, ' . $account['display_name'] . '!');
    callback_redirect('dashboard');
} catch (Throwable $error) {
    error_log('STPA Wikimedia OAuth failed: ' . get_class($error));
    $message = $error instanceof RuntimeException && str_contains($error->getMessage(), 'OAuth Wikimedia belum dikonfigurasi')
        ? $error->getMessage()
        : 'Login Wikimedia gagal atau akses akun belum diizinkan. Coba kembali atau hubungi administrator.';
    flash('error', $message);
    callback_redirect('beranda');
}