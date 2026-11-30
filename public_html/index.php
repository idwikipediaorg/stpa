<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require STPA_ROOT . '/app/functions.php';
require STPA_ROOT . '/app/auth.php';

$page = (string) ($_GET['page'] ?? '');
$user = null;

try {
    $user = current_user();
    if ($page === '') {
        $page = $user === null ? 'beranda' : 'dashboard';
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'create_ticket') {
            if ($user !== null) {
                flash('error', 'Formulir tiket hanya tersedia untuk pengguna yang belum masuk log!');
                redirect('dashboard');
            }
            $requesterIp = client_ip_address();
            if ($requesterIp === null) {
                flash('error', 'Alamat koneksi tidak dapat diverifikasi. Formulir tiket tidak dapat dikirim!');
                redirect('baru');
            }
            $activeBlock = db()->prepare('SELECT blocked_until FROM blocked_ips WHERE ip_address = ? AND blocked_until > UTC_TIMESTAMP() LIMIT 1');
            $activeBlock->execute([$requesterIp]);
            if ($activeBlock->fetch()) {
                flash('error', 'Pengiriman formulir tiket dari koneksi ini sedang dibatasi! Silakan coba kembali setelah masa pembatasan berakhir.');
                redirect('baru');
            }
            if (!verify_submission_captcha($_POST['captcha_answer'] ?? null)) {
                submission_captcha();
                flash('error', 'Jawaban verifikasi tidak tepat atau sudah kedaluwarsa! Silakan jawab soal yang baru.');
                redirect('baru');
            }
            $category = (string) ($_POST['category'] ?? '');
            $subject = trim((string) ($_POST['subject'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $requester = trim((string) ($_POST['requester_name'] ?? ''));
            $email = trim((string) ($_POST['requester_email'] ?? ''));
            $returnPage = 'baru';
            if (!array_key_exists($category, category_labels()) || $subject === '' || $description === '' || $requester === '') {
                flash('error', 'Lengkapi semua kolom wajib dan pilih kategori yang tersedia!');
                redirect($returnPage);
            }
            if (mb_strlen($subject) > 180 || mb_strlen($description) > 10000 || mb_strlen($requester) > 120 || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
                flash('error', 'Periksa kembali panjang kolom dan format surel!');
                redirect($returnPage);
            }
            $statement = db()->prepare('INSERT INTO tickets (public_id, category, subject, description, requester_name, requester_email, requester_ip) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $ticketCode = null;
            for ($attempt = 0; $attempt < 5; $attempt++) {
                $candidate = generate_ticket_code();
                try {
                    $statement->execute([$candidate, $category, $subject, $description, $requester, $email !== '' ? $email : null, $requesterIp]);
                    $ticketCode = $candidate;
                    break;
                } catch (PDOException $error) {
                    if ($error->getCode() !== '23000' || $attempt === 4) {
                        throw $error;
                    }
                }
            }
            if ($ticketCode === null) {
                throw new RuntimeException('Tidak dapat membuat kode tiket unik.');
            }
            flash('success', 'Tiket berhasil dibuat dan terkirim! Simpan ID tiket Anda: ' . format_ticket_id($ticketCode));
            $_SESSION['tracked_ticket_code'] = $ticketCode;
            redirect('lacak');
        }
        if ($action === 'track_ticket') {
            if (!allow_ticket_lookup()) {
                flash('error', 'Terlalu banyak percobaan. Silakan coba lagi dalam 15 menit.');
                redirect('lacak');
            }
            $ticketCode = parse_ticket_id($_POST['ticket_id'] ?? '');
            if ($ticketCode === null) {
                flash('error', 'Format ID tiket tidak valid! Gunakan ID STPA dengan 16 karakter.');
                redirect('lacak');
            }
            $_SESSION['tracked_ticket_code'] = $ticketCode;
            redirect('lacak');
        }
        $user = require_login();
        if ($action === 'logout') {
            logout();
            header('Location: /', true, 303);
            exit;
        }
        if ($user['role'] === 'wmf') {
            http_response_code(403);
            exit('Akun Staf WMF hanya memiliki akses baca dan tidak dapat mengubah data.');
        }
        if ($action === 'update_ticket') {
            $ticketId = filter_var($_POST['ticket_id'] ?? null, FILTER_VALIDATE_INT);
            $status = (string) ($_POST['status'] ?? '');
            if (!$ticketId || !array_key_exists($status, status_labels())) {
                flash('error', 'Perubahan tiket tidak valid!');
                redirect('dashboard');
            }
            if ($user['role'] === 'admin') {
                $assigneeId = filter_var($_POST['assigned_to'] ?? null, FILTER_VALIDATE_INT);
                if (!$assigneeId) {
                    $assigneeId = null;
                } else {
                    $assigneeCheck = db()->prepare('SELECT id FROM users WHERE id = ? AND is_active = 1');
                    $assigneeCheck->execute([$assigneeId]);
                    if (!$assigneeCheck->fetch()) {
                        flash('error', 'Pengurus yang dipilih tidak aktif!');
                        redirect('ticket', ['id' => $ticketId]);
                    }
                }
                $statement = db()->prepare('UPDATE tickets SET status = ?, assigned_to = ? WHERE id = ?');
                $statement->execute([$status, $assigneeId, $ticketId]);
            } else {
                $takeTicket = ($_POST['take_ticket'] ?? '') === '1';
                if ($takeTicket) {
                    $statement = db()->prepare('UPDATE tickets SET status = ?, assigned_to = ? WHERE id = ?');
                    $statement->execute([$status, $user['id'], $ticketId]);
                } else {
                    $statement = db()->prepare('UPDATE tickets SET status = ? WHERE id = ?');
                    $statement->execute([$status, $ticketId]);
                }
            }
            flash('success', 'Perubahan tiket disimpan.');
            redirect('ticket', ['id' => $ticketId]);
        }
        if ($action === 'block_ticket_ip' || $action === 'unblock_ticket_ip') {
            require_admin($user);
            $ticketId = filter_var($_POST['ticket_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$ticketId) {
                flash('error', 'Tiket tidak valid!');
                redirect('tickets');
            }
            $ticketForBlock = db()->prepare('SELECT id, requester_ip FROM tickets WHERE id = ?');
            $ticketForBlock->execute([$ticketId]);
            $ticketForBlock = $ticketForBlock->fetch();
            if (!$ticketForBlock || !$ticketForBlock['requester_ip']) {
                flash('error', 'Alamat IP koneksi tiket tidak tersedia untuk dibatasi!');
                redirect('ticket', ['id' => $ticketId]);
            }
            if ($action === 'unblock_ticket_ip') {
                $removeBlock = db()->prepare('DELETE FROM blocked_ips WHERE ip_address = ?');
                $removeBlock->execute([$ticketForBlock['requester_ip']]);
                flash('success', $removeBlock->rowCount() > 0 ? 'Pembatasan alamat IP koneksi dihapus!' : 'Tidak ada pembatasan aktif untuk alamat IP koneksi ini!');
                redirect('ticket', ['id' => $ticketId]);
            }
            $durationDays = filter_var($_POST['duration_days'] ?? null, FILTER_VALIDATE_INT);
            $reason = trim((string) ($_POST['reason'] ?? ''));
            if ($durationDays === false || $durationDays < 1 || $durationDays > 7 || $reason === '' || mb_strlen($reason) > 500) {
                flash('error', 'Pilih durasi 1 sampai 7 hari dan isi alasannya (maksimal 500 karakter)!');
                redirect('ticket', ['id' => $ticketId]);
            }
            $blockedUntil = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('+' . $durationDays . ' days')->format('Y-m-d H:i:s');
            $saveBlock = db()->prepare('INSERT INTO blocked_ips (ip_address, blocked_until, reason, created_by, created_by_name) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE blocked_until = VALUES(blocked_until), reason = VALUES(reason), created_by = VALUES(created_by), created_by_name = VALUES(created_by_name)');
            $saveBlock->execute([$ticketForBlock['requester_ip'], $blockedUntil, $reason, $user['id'], $user['display_name']]);
            flash('success', 'Pengiriman dari alamat IP koneksi terkait dibatasi maksimal ' . $durationDays . ' hari!');
            redirect('ticket', ['id' => $ticketId]);
        }
        if ($action === 'add_comment') {
            $ticketId = filter_var($_POST['ticket_id'] ?? null, FILTER_VALIDATE_INT);
            $body = trim((string) ($_POST['body'] ?? ''));
            if (!$ticketId || $body === '' || mb_strlen($body) > 10000) {
                flash('error', 'Catatan tidak boleh kosong dan maksimal 10.000 karakter!');
                redirect('ticket', ['id' => (int) $ticketId]);
            }
            $statement = db()->prepare('INSERT INTO ticket_comments (ticket_id, user_id, author_name, author_role, body) SELECT ?, ?, ?, ?, ? FROM tickets WHERE id = ?');
            $statement->execute([$ticketId, $user['id'], $user['display_name'], $user['role'], $body, $ticketId]);
            if ($statement->rowCount() === 0) {
                flash('error', 'Tiket tidak ditemukan!');
                redirect('dashboard');
            }
            $touchTicket = db()->prepare('UPDATE tickets SET updated_at = CURRENT_TIMESTAMP WHERE id = ?');
            $touchTicket->execute([$ticketId]);
            flash('success', 'Catatan ditambahkan ke histori!');
            redirect('ticket', ['id' => $ticketId]);
        }
        if ($action === 'create_user') {
            require_admin($user);
            $username = trim((string) ($_POST['username'] ?? ''));
            $displayName = trim((string) ($_POST['display_name'] ?? ''));
            $role = (string) ($_POST['role'] ?? 'petugas');
            if ($username === '' || mb_strlen($username) > 80 || preg_match('/[\p{C}]/u', $username) || $displayName === '' || mb_strlen($displayName) > 120 || !in_array($role, ['petugas', 'admin', 'wmf'], true)) {
                flash('error', 'Periksa username Wikimedia, nama tampilan, dan peran!');
                redirect('pengguna');
            }
            try {
                $statement = db()->prepare('INSERT INTO users (username, display_name, email, oauth_user_id, role) VALUES (?, ?, NULL, NULL, ?)');
                $statement->execute([$username, $displayName, $role]);
            } catch (PDOException $error) {
                if ($error->getCode() === '23000') {
                    flash('error', 'Username tersebut sudah digunakan.');
                    redirect('pengguna');
                }
                throw $error;
            }
            flash('success', 'Akun ' . $username . ' berhasil dibuat.');
            redirect('pengguna');
        }
        if ($action === 'update_user_display_name') {
            require_admin($user);
            $targetId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
            $displayName = trim((string) ($_POST['display_name'] ?? ''));
            if (!$targetId || $displayName === '' || mb_strlen($displayName) > 120 || preg_match('/[\p{C}]/u', $displayName)) {
                flash('error', 'ID akun atau nama tampilan tidak valid.');
                redirect('pengguna');
            }
            $statement = db()->prepare('UPDATE users SET display_name = ? WHERE id = ?');
            $statement->execute([$displayName, $targetId]);
            if ($statement->rowCount() === 0) {
                $exists = db()->prepare('SELECT 1 FROM users WHERE id = ?');
                $exists->execute([$targetId]);
                if (!$exists->fetchColumn()) {
                    flash('error', 'Akun tidak ditemukan.');
                    redirect('pengguna');
                }
            }
            flash('success', 'Nama tampilan akun diperbarui.');
            redirect('pengguna');
        }
        if ($action === 'delete_user_account') {
            require_admin($user);
            $targetId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$targetId || (int) $targetId === (int) $user['id']) {
                flash('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
                redirect('pengguna');
            }
            $connection = db();
            $columns = $connection->query(
                "SELECT TABLE_NAME, COLUMN_NAME, IS_NULLABLE
                FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                    AND ((TABLE_NAME = 'ticket_comments' AND COLUMN_NAME IN ('author_name', 'author_role', 'user_id'))
                        OR (TABLE_NAME = 'blocked_ips' AND COLUMN_NAME IN ('created_by_name', 'created_by')))"
            )->fetchAll();
            $auditColumns = [];
            foreach ($columns as $column) {
                $auditColumns[$column['TABLE_NAME']][$column['COLUMN_NAME']] = $column['IS_NULLABLE'];
            }
            $setNullForeignKeys = (int) $connection->query(
                "SELECT COUNT(*)
                FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE k
                JOIN INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS r
                    ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
                    AND r.TABLE_NAME = k.TABLE_NAME
                    AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
                WHERE k.CONSTRAINT_SCHEMA = DATABASE()
                    AND k.REFERENCED_TABLE_NAME = 'users'
                    AND r.DELETE_RULE = 'SET NULL'
                    AND ((k.TABLE_NAME = 'ticket_comments' AND k.COLUMN_NAME = 'user_id')
                        OR (k.TABLE_NAME = 'blocked_ips' AND k.COLUMN_NAME = 'created_by'))"
            )->fetchColumn();
            if (
                ($auditColumns['ticket_comments']['user_id'] ?? null) !== 'YES'
                || ($auditColumns['ticket_comments']['author_name'] ?? null) !== 'NO'
                || ($auditColumns['ticket_comments']['author_role'] ?? null) !== 'NO'
                || ($auditColumns['blocked_ips']['created_by'] ?? null) !== 'YES'
                || ($auditColumns['blocked_ips']['created_by_name'] ?? null) !== 'NO'
                || (int) $setNullForeignKeys !== 2
            ) {
                flash('error', 'Skema histori belum siap untuk menghapus akun. Jalankan php scripts/migrate-comment-author-snapshots.php terlebih dahulu.');
                redirect('pengguna');
            }
            $connection->beginTransaction();
            $target = $connection->prepare('SELECT id, role, is_active FROM users WHERE id = ? FOR UPDATE');
            $target->execute([$targetId]);
            $targetUser = $target->fetch();
            if (!$targetUser) {
                $connection->rollBack();
                flash('error', 'Akun tidak ditemukan.');
                redirect('pengguna');
            }
            if ($targetUser['role'] === 'admin' && (bool) $targetUser['is_active']) {
                $admins = $connection->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1")->fetchColumn();
                if ((int) $admins <= 1) {
                    $connection->rollBack();
                    flash('error', 'Developer aktif terakhir tidak dapat dihapus.');
                    redirect('pengguna');
                }
            }
            $statement = $connection->prepare('DELETE FROM users WHERE id = ?');
            $statement->execute([$targetId]);
            $connection->commit();
            flash('success', 'Akun dihapus dari database. Komentar dan catatan pembatasan tetap tersimpan sebagai histori audit.');
            redirect('pengguna');
        }
        flash('error', 'Aksi tidak dikenali.');
        redirect('/');
    }
    if ($page === 'beranda') {
        if ($user !== null) {
            redirect('dashboard');
        }
        $view = 'beranda';
    } elseif ($page === 'login') {
        if ($user !== null) {
            redirect('dashboard');
        }
        $view = 'login';
    } elseif ($page === 'baru' || $page === 'request') {
        if ($user !== null) {
            http_response_code(403);
            $view = 'forbidden';
        } else {
            $captcha = submission_captcha();
            $view = 'baru';
        }
    } elseif ($page === 'lacak' || $page === 'track') {
        $view = 'lacak';
        $ticketCode = $_SESSION['tracked_ticket_code'] ?? null;
        unset($_SESSION['tracked_ticket_code']);
        $trackingAttempted = is_string($ticketCode) && $ticketCode !== '';
        $lookupTicket = null;
        $lookupError = null;
        if ($trackingAttempted) {
            $lookup = db()->prepare('SELECT id, public_id, category, subject, description, requester_name, requester_email, status, created_at, updated_at FROM tickets WHERE public_id = ?');
            $lookup->execute([$ticketCode]);
            $lookupTicket = $lookup->fetch() ?: null;
            if ($lookupTicket !== null) {
                $commentsQuery = db()->prepare('SELECT c.body, c.created_at, c.author_name AS display_name, c.author_role AS role FROM ticket_comments c WHERE c.ticket_id = ? ORDER BY c.created_at ASC, c.id ASC');
                $commentsQuery->execute([$lookupTicket['id']]);
                $lookupComments = $commentsQuery->fetchAll();
            } else {
                $lookupError = 'Tiket tidak ditemukan. Periksa kembali ID yang Anda masukkan.';
            }
        }
    } else {
        $user = require_login();
        $view = $page;
        if ($page === 'dashboard') {
            $stats = db()->query("SELECT COUNT(*) AS total, SUM(status = 'open') AS open_count, SUM(status = 'in_progress') AS active_count, SUM(status = 'waiting') AS waiting_count FROM tickets")->fetch();
            $categoryStats = db()->query('SELECT category, COUNT(*) AS amount FROM tickets GROUP BY category')->fetchAll();
            $recentTickets = db()->query('SELECT t.*, u.display_name AS assignee_name FROM tickets t LEFT JOIN users u ON u.id = t.assigned_to ORDER BY t.updated_at DESC LIMIT 8')->fetchAll();
        } elseif ($page === 'tickets' || $page === 'antrean') {
            $view = 'antrean';
            $filters = [
                'q' => trim((string) ($_GET['q'] ?? '')),
                'category' => (string) ($_GET['category'] ?? ''),
                'status' => (string) ($_GET['status'] ?? ''),
            ];
            $conditions = [];
            $values = [];
            if ($filters['q'] !== '') {
                $conditions[] = '(t.subject LIKE ? OR t.requester_name LIKE ? OR CAST(t.id AS CHAR) LIKE ?)';
                $term = '%' . $filters['q'] . '%';
                array_push($values, $term, $term, $term);
            }
            if (array_key_exists($filters['category'], category_labels())) {
                $conditions[] = 't.category = ?';
                $values[] = $filters['category'];
            }
            if (array_key_exists($filters['status'], status_labels())) {
                $conditions[] = 't.status = ?';
                $values[] = $filters['status'];
            }
            $sql = 'SELECT t.*, u.display_name AS assignee_name FROM tickets t LEFT JOIN users u ON u.id = t.assigned_to';
            if ($conditions) {
                $sql .= ' WHERE ' . implode(' AND ', $conditions);
            }
            $sql .= ' ORDER BY t.updated_at DESC LIMIT 200';
            $statement = db()->prepare($sql);
            $statement->execute($values);
            $tickets = $statement->fetchAll();
        } elseif ($page === 'ticket' || $page === 'tiket') {
            $view = 'tiket';
            $ticketId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
            $statement = db()->prepare('SELECT t.*, u.display_name AS assignee_name FROM tickets t LEFT JOIN users u ON u.id = t.assigned_to WHERE t.id = ?');
            $statement->execute([$ticketId ?: 0]);
            $ticket = $statement->fetch();
            if (!$ticket) {
                http_response_code(404);
                $view = 'not-found';
            } else {
                $commentsQuery = db()->prepare('SELECT c.*, c.author_name AS display_name, c.author_role AS role FROM ticket_comments c WHERE c.ticket_id = ? ORDER BY c.created_at ASC, c.id ASC');
                $commentsQuery->execute([$ticketId]);
                $comments = $commentsQuery->fetchAll();
                $staff = db()->query("SELECT id, display_name, role FROM users WHERE is_active = 1 AND role IN ('petugas', 'admin') ORDER BY display_name")->fetchAll();
                $ipBlockQuery = db()->prepare('SELECT blocked_until, reason FROM blocked_ips WHERE ip_address = ? AND blocked_until > UTC_TIMESTAMP()');
                $ipBlockQuery->execute([$ticket['requester_ip']]);
                $requesterIpBlock = $ipBlockQuery->fetch() ?: null;
            }
        } elseif ($page === 'baru') {
            http_response_code(403);
            $view = 'forbidden';
        } elseif ($page === 'pengguna') {
            if (!in_array($user['role'], ['admin', 'wmf'], true)) {
                http_response_code(403);
                exit('Akses daftar pengguna hanya tersedia untuk Developer dan Staf WMF.');
            }
            $userSearch = trim((string) ($_GET['q'] ?? ''));
            $usersQuery = db()->prepare('SELECT id, username, display_name, oauth_user_id, role, is_active, created_at FROM users WHERE ? = \'\'
                OR display_name LIKE ? OR username LIKE ? ORDER BY role, display_name');
            $userSearchTerm = '%' . $userSearch . '%';
            $usersQuery->execute([$userSearch, $userSearchTerm, $userSearchTerm]);
            $users = $usersQuery->fetchAll();
        } else {
            http_response_code(404);
            $view = 'not-found';
        }
    }
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(500);
    $view = 'error';
    $user = null;
}

$flashMessage = take_flash();
require STPA_ROOT . '/app/views/' . $view . '.php';