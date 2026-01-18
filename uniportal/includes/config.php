<?php
declare(strict_types=1);

define('APP_NAME', 'UniPortal');
define('STUDENT_CODE', 'STUD2025');
define('TEACHER_CODE', 'PROF2025');

function h(?string $s): string {
  return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect(string $to): void {
  header("Location: $to");
  exit;
}

function validate_username(string $username): ?string {
  if (strlen($username) < 3) {
    return 'Username must be at least 3 characters.';
  }
  if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
    return 'Username must contain only English letters, numbers, and underscores.';
  }
  return null;
}

function validate_password(string $password): ?string {
  if (strlen($password) < 8) {
    return 'Password must be at least 8 characters.';
  }
  if (!preg_match('/[a-z]/', $password)) {
    return 'Password must contain at least one lowercase letter.';
  }
  if (!preg_match('/[A-Z]/', $password)) {
    return 'Password must contain at least one uppercase letter.';
  }
  if (!preg_match('/[0-9]/', $password)) {
    return 'Password must contain at least one number.';
  }
  if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};:\'",.<>?\/\\|`~]/', $password)) {
    return 'Password must contain at least one special character.';
  }
  return null;
}

function validate_email(string $email): ?string {
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    return 'Invalid email address.';
  }
  return null;
}
