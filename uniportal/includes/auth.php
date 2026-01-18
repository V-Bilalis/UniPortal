<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

// HTML escape helper 
if (!function_exists('h')) {
  function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
  }
}

// Redirect helper
if (!function_exists('redirect')) {
  function redirect(string $to): void {
    header("Location: $to");
    exit;
  }
}

//current_user
function current_user(): ?array {
  if (!isset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['role_id'])) {
    return null;
  }
  return [
    'user_id'  => (int)$_SESSION['user_id'],
    'username' => (string)$_SESSION['username'],
    'role_id'  => (int)$_SESSION['role_id'],
  ];
}
//login
function require_login(): void {
  if (!current_user()) redirect('login.php');
}
//logout
function logout(): void {
  $_SESSION = [];
  if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
      $params["path"], $params["domain"],
      $params["secure"], $params["httponly"]
    );
  }
  session_destroy();
}
