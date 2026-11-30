<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

try {
    $connection = db();
    $userCount = (int) $connection->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($userCount > 0) {
        fwrite(STDERR, "Akun internal sudah ada. Tambahkan akun melalui panel admin atau gunakan migrasi OAuth untuk mengikat akun lama.\n");
        exit(1);
    }

    $username = trim((string) readline('Username Wikimedia admin: '));
    $displayName = trim((string) readline('Nama tampilan: '));
    if ($username === '' || mb_strlen($username) > 80 || preg_match('/[\p{C}]/u', $username) || $displayName === '' || mb_strlen($displayName) > 120) {
        fwrite(STDERR, "Username Wikimedia atau nama tampilan tidak valid.\n");
        exit(1);
    }

    $statement = $connection->prepare("INSERT INTO users (username, display_name, role, is_active) VALUES (?, ?, 'admin', 1)");
    $statement->execute([$username, $displayName]);
    fwrite(STDOUT, "Admin {$username} diizinkan. Masuk pertama kali melalui Wikimedia OAuth untuk mengikat Central ID.\n");
} catch (Throwable $error) {
    fwrite(STDERR, "Gagal membuat admin awal: {$error->getMessage()}\n");
    exit(1);
}
