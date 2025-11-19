<?php
// Persist and load language with session support
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

$lang = $_SESSION['lang'] ?? 'ar';

if (isset($_GET['lang'])) {
	$requested = $_GET['lang'] === 'en' ? 'en' : 'ar';
	$_SESSION['lang'] = $requested;
	$lang = $requested;
}

if ($lang === 'en') {
	include __DIR__ . "/lang/en.php";
} else {
	$lang = 'ar';
	include __DIR__ . "/lang/ar.php";
}

// Helper: safe translate lookup
if (!function_exists('t')) {
	function t(string $key, string $fallback = ''): string {
		global $tls;
		if (isset($tls[$key])) return $tls[$key];
		return $fallback !== '' ? $fallback : $key;
	}
}
?>