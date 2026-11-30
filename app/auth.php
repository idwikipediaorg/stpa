<?php
declare(strict_types=1);

use MediaWiki\OAuthClient\Client;
use MediaWiki\OAuthClient\ClientConfig;
use MediaWiki\OAuthClient\Consumer;
use MediaWiki\OAuthClient\Token;

function oauth_client(): Client
{
    $endpoint = (string) app_config('oauth_endpoint', 'https://meta.wikimedia.org/w/index.php?title=Special:OAuth');
    $consumerKey = (string) app_config('oauth_consumer_key', '');
    $consumerSecret = (string) app_config('oauth_consumer_secret', '');
    $callbackUrl = (string) app_config('oauth_callback_url', '');

    if ($consumerKey === '' || $consumerSecret === '' || $callbackUrl === '') {
        throw new RuntimeException('OAuth Wikimedia belum dikonfigurasi. Isi oauth_consumer_key, oauth_consumer_secret, dan oauth_callback_url pada app/config.local.php.');
    }

    if (!str_starts_with($endpoint, 'https://') || !str_starts_with($callbackUrl, 'https://') && !str_starts_with($callbackUrl, 'http://localhost')) {
        throw new RuntimeException('Endpoint dan callback OAuth harus menggunakan HTTPS (localhost diizinkan untuk uji lokal).');
    }

    $config = new ClientConfig($endpoint);
    $config->setConsumer(new Consumer($consumerKey, $consumerSecret));
    $config->setUserAgent('STPA/1.0 (Wikimedia OAuth)');
    $config->setAuthenticateOnly(true);
    $client = new Client($config);
    $client->setCallback($callbackUrl);

    return $client;
}

function begin_oauth_login(): never
{
    $client = oauth_client();
    [$authorizationUrl, $requestToken] = $client->initiate();
    $_SESSION['oauth_request_token'] = [
        'key' => $requestToken->key,
        'secret' => $requestToken->secret,
        'created_at' => time(),
    ];

    header('Location: ' . $authorizationUrl, true, 302);
    exit;
}

function finish_oauth_login(): array
{
    $savedToken = $_SESSION['oauth_request_token'] ?? null;
    unset($_SESSION['oauth_request_token']);

    if (!is_array($savedToken) || !isset($savedToken['key'], $savedToken['secret'], $savedToken['created_at']) || $savedToken['created_at'] < time() - 600) {
        throw new RuntimeException('Sesi OAuth tidak valid atau sudah kedaluwarsa. Mulai login kembali.');
    }
    if (isset($_GET['oauth_problem']) || !isset($_GET['oauth_token'], $_GET['oauth_verifier']) || !is_string($_GET['oauth_token']) || !hash_equals((string) $savedToken['key'], $_GET['oauth_token'])) {
        throw new RuntimeException('Otorisasi Wikimedia dibatalkan atau respons callback tidak valid.');
    }

    $client = oauth_client();
    $requestToken = new Token((string) $savedToken['key'], (string) $savedToken['secret']);
    $accessToken = $client->complete($requestToken, (string) $_GET['oauth_verifier']);
    $identity = $client->identify($accessToken);

    if (!isset($identity->sub, $identity->username) || !preg_match('/^[1-9][0-9]{0,19}$/', (string) $identity->sub) || !is_string($identity->username) || $identity->username === '') {
        throw new RuntimeException('Identitas Wikimedia tidak lengkap.');
    }

    if (isset($identity->blocked) && $identity->blocked) {
        throw new RuntimeException('Akun Wikimedia ini diblokir dan tidak dapat digunakan untuk masuk.');
    }

    $centralId = (string) $identity->sub;
    $username = $identity->username;
    $connection = db();
    $byCentralId = $connection->prepare('SELECT id, username, display_name, email, role, is_active FROM users WHERE oauth_user_id = ? LIMIT 1');
    $byCentralId->execute([$centralId]);
    $user = $byCentralId->fetch();

    if (!$user) {
        $byUsername = $connection->prepare('SELECT id, username, display_name, email, role, is_active, oauth_user_id FROM users WHERE username = ? LIMIT 1');
        $byUsername->execute([$username]);
        $user = $byUsername->fetch();
        if (!$user || !(bool) $user['is_active']) {
            throw new RuntimeException('Akun Wikimedia ini belum didaftarkan sebagai petugas STPA. Hubungi administrator.');
        }
        if ($user['oauth_user_id'] !== null && (string) $user['oauth_user_id'] !== $centralId) {
            throw new RuntimeException('Username ini sudah terhubung ke akun Wikimedia yang berbeda. Hubungi administrator.');
        }

        $linkAccount = $connection->prepare('UPDATE users SET oauth_user_id = ? WHERE id = ? AND oauth_user_id IS NULL');
        $linkAccount->execute([$centralId, $user['id']]);
        if ($linkAccount->rowCount() !== 1) {
            throw new RuntimeException('Akun STPA berubah saat proses pengaitan. Coba masuk kembali.');
        }
    } elseif (!(bool) $user['is_active']) {
        throw new RuntimeException('Akun STPA ini sedang dinonaktifkan. Hubungi administrator.');
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    unset($_SESSION['oauth_request_token']);

    return $user;
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}