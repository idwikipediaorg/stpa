<?php
declare(strict_types=1);

define('STPA_ROOT', dirname(__DIR__));

date_default_timezone_set('Asia/Jakarta');

$localConfigPath = STPA_ROOT . '/app/config.local.php';
$localConfig = is_file($localConfigPath) ? require $localConfigPath : [];
$GLOBALS['stpa_config'] = is_array($localConfig) ? $localConfig : [];

function app_config(string $key, mixed $default = null): mixed
{
	$environmentKey = 'STPA_' . strtoupper($key);
	$environmentValue = getenv($environmentKey);
	if ($environmentValue !== false && $environmentValue !== '') {
		return $environmentValue;
	}

	return $GLOBALS['stpa_config'][$key] ?? $default;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
	ini_set('session.use_strict_mode', '1');
	session_set_cookie_params([
		'httponly' => true,
		'secure' => (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || str_starts_with((string) app_config('oauth_callback_url', ''), 'https://'),
		'samesite' => 'Lax',
	]);
	session_start();
}

require_once STPA_ROOT . '/vendor/autoload.php';

function db(): PDO
{
	static $connection;
	if ($connection instanceof PDO) {
		return $connection;
	}

	$host = (string) app_config('db_host', 'localhost');
	$name = (string) app_config('db_name', 'stpa');
	$user = (string) app_config('db_user', '');
	$password = (string) app_config('db_password', '');
	if ($user === '' || $password === '') {
		throw new RuntimeException('Konfigurasi database belum lengkap.');
	}

	$connection = new PDO(
		"mysql:host={$host};dbname={$name};charset=utf8mb4",
		$user,
		$password,
		[
			PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
			PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
			PDO::ATTR_EMULATE_PREPARES => false,
		]
	);
	$connection->exec("SET time_zone = '+00:00'");

	return $connection;
}
