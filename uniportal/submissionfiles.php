<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

require_login();
$u = current_user();

//teacher only
if ((int)$u['role_id'] !== 2) {
    redirect('pages/forbidden.php');

}

$submission_id = (string)($_GET['submission_id'] ?? '');
if ($submission_id === '') {
    redirect('pages/forbidden.php');

}

$submissions = csv_read_assoc(CSV_SUBMISSIONS);
$assignments = csv_read_assoc(CSV_ASSIGNMENTS);
$courses     = csv_read_assoc(CSV_COURSES);

//find submission
$sub = find_one($submissions, fn($r) => (string)$r['submission_id'] === $submission_id);
if (!$sub) {
    redirect('pages/forbidden.php');

}

//find assignment
$assignment = find_one($assignments, fn($a) =>
  (string)$a['assignment_id'] === (string)$sub['assignment_id']
);
if (!$assignment) {
    redirect('pages/forbidden.php');

}

//find course
$course = find_one($courses, fn($c) =>
  (string)$c['course_id'] === (string)$assignment['course_id']
);
if (!$course) {
    redirect('pages/forbidden.php');

}

//RBAC
if ((string)$course['teacher_id'] !== (string)$u['user_id']) {
    redirect('pages/forbidden.php');

}

//files
$file = (string)($sub['file_path'] ?? '');
if ($file === '') {
    redirect('pages/forbidden.php');

}

//secutiry
$file = basename($file);
$path = __DIR__ . '/uploads/' . $file;

if (!is_file($path)) {
    redirect('pages/forbidden.php');

}

//Download headers
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $file . '"');
header('Content-Length: ' . filesize($path));
readfile($path);
exit;
