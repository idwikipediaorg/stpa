<?php
declare(strict_types=1);

function e(mixed $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function path(string $page, array $params = []): string {
    return '?' . http_build_query(['page' => $page] + $params);
}

function redirect(string $page, array $params = []): never {
    header('Location: ' . path($page, $params));
    exit;
}

function csrf_token(): string {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void {
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(419);
        exit('Sesi formulir tidak valid! Muat ulang halaman lalu coba lagi.');
    }
}

function flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array {
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($message) ? $message : null;
}

function require_login(): array {
    $user = current_user();
    if ($user === null) {
        redirect('login');
    }
    return $user;
}

function require_admin(array $user): void {
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        exit('Akses hanya tersedia untuk Developer STPA.');
    }
}

function role_label(string $role): string {
    return match ($role) {
        'admin' => 'Developer',
        'petugas' => 'Pengurus',
        'wmf' => 'Staf WMF',
        default => 'Tidak diketahui',
    };
}

function current_user(): ?array {
    static $loaded = false;
    static $user = null;
    if ($loaded) {
        return $user;
    }
    $loaded = true;
    $userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
    if ($userId) {
        $statement = db()->prepare('SELECT id, username, display_name, email, role, is_active FROM users WHERE id = ?');
        $statement->execute([$userId]);
        $user = $statement->fetch() ?: null;
        if ($user === null || !(bool) $user['is_active']) {
            unset($_SESSION['user_id']);
            $user = null;
        }
    }
    return $user;
}

function category_labels(): array {
    return [
        'block-appeal' => 'Banding pemblokiran',
        'revision-delete' => 'Penghapusan revisi',
        'other' => 'Permohonan lain',
    ];
}

function status_labels(): array {
    return [
        'open' => 'Baru',
        'in_progress' => 'Dikerjakan',
        'waiting' => 'Menunggu',
        'resolved' => 'Selesai',
        'closed' => 'Ditutup',
    ];
}

function generate_ticket_code(): string {
    return strtoupper(bin2hex(random_bytes(8)));
}

function format_ticket_id(string $code): string {
    return 'STPA-' . strtoupper($code);
}

function parse_ticket_id(mixed $value): ?string {
    $value = strtoupper(trim((string) $value));
    if (str_starts_with($value, 'STPA-')) {
        $value = substr($value, 5);
    }
    return preg_match('/^[A-F0-9]{16}$/', $value) ? $value : null;
}

function allow_ticket_lookup(): bool {
    $now = time();
    $attempts = array_filter($_SESSION['ticket_lookup_attempts'] ?? [], static fn ($attempt): bool => $attempt > $now - 900);
    if (count($attempts) >= 10) {
        $_SESSION['ticket_lookup_attempts'] = array_values($attempts);
        return false;
    }
    $attempts[] = $now;
    $_SESSION['ticket_lookup_attempts'] = array_values($attempts);
    return true;
}

function client_ip_address(): ?string {
    $remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!is_string($remoteAddress) || $remoteAddress === '') {
        return null;
    }
    $packedAddress = @inet_pton($remoteAddress);
    return $packedAddress === false ? null : inet_ntop($packedAddress);
}

function submission_captcha(): array {
    $challenge = $_SESSION['submission_captcha'] ?? null;
    if (!is_array($challenge) || ($challenge['expires_at'] ?? 0) < time()) {
        $left = random_int(2, 9);
        $right = random_int(2, 9);
        $challenge = [
            'left' => $left,
            'right' => $right,
            'answer' => (string) ($left + $right),
            'expires_at' => time() + 900,
        ];
        $_SESSION['submission_captcha'] = $challenge;
    }
    return ['left' => $challenge['left'], 'right' => $challenge['right']];
}

function verify_submission_captcha(mixed $answer): bool {
    $challenge = $_SESSION['submission_captcha'] ?? null;
    unset($_SESSION['submission_captcha']);
    if (!is_array($challenge) || ($challenge['expires_at'] ?? 0) < time() || !is_string($answer) && !is_numeric($answer)) {
        return false;
    }
    return hash_equals((string) $challenge['answer'], trim((string) $answer));
}

function format_date(string $date): string {
    return (new DateTimeImmutable($date, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('Asia/Jakarta'))
        ->format('d M Y, H:i') . ' WIB';
}

function format_date_only(string $date): string {
    return (new DateTimeImmutable($date, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('Asia/Jakarta'))
        ->format('d M Y');
}