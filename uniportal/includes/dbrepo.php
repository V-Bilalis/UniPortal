<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

//helpers
function db_all(string $sql, string $types = '', array $params = []): array {
  $conn = db();
  $stmt = $conn->prepare($sql);
  if (!$stmt) die("Prepare failed: " . $conn->error);
  if ($types !== '') $stmt->bind_param($types, ...$params);
  $stmt->execute();
  $res = $stmt->get_result();
  $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
  $stmt->close();
  return $rows;
}

function db_one(string $sql, string $types = '', array $params = []): ?array {
  $rows = db_all($sql, $types, $params);
  return $rows[0] ?? null;
}

function db_exec(string $sql, string $types = '', array $params = []): int {
  $conn = db();
  $stmt = $conn->prepare($sql);
  if (!$stmt) die("Prepare failed: " . $conn->error);
  if ($types !== '') $stmt->bind_param($types, ...$params);
  $stmt->execute();
  $affected = $stmt->affected_rows;
  $stmt->close();
  return $affected;
}

function db_last_id(): int {
  return db()->insert_id;
}

//users
function user_find_by_email(string $email): ?array {
  return db_one("SELECT * FROM users WHERE email = ?", "s", [$email]);
}

function user_find_by_id(int $id): ?array {
  return db_one("SELECT id AS user_id, username, email, role_id FROM users WHERE id = ?", "i", [$id]);
}

function user_create(string $username, string $email, string $password_hash, int $role_id): int {
  db_exec(
    "INSERT INTO users (username, email, password_hash, role_id) VALUES (?, ?, ?, ?)",
    "sssi",
    [$username, $email, $password_hash, $role_id]
  );
  return db_last_id();
}

//courses
function courses_all(): array {
  return db_all("SELECT course_id, course_name, teacher_id FROM courses ORDER BY course_id DESC");
}

function courses_by_teacher(int $teacher_id): array {
  return db_all("SELECT course_id, course_name, teacher_id FROM courses WHERE teacher_id = ? ORDER BY course_id DESC", "i", [$teacher_id]);
}

function course_by_id_db(int $course_id): ?array {
  return db_one("SELECT course_id, course_name, teacher_id FROM courses WHERE course_id = ?", "i", [$course_id]);
}

function course_create(string $course_name, int $teacher_id): int {
  db_exec("INSERT INTO courses (course_name, teacher_id) VALUES (?, ?)", "si", [$course_name, $teacher_id]);
  return db_last_id();
}

function course_delete(int $course_id, int $teacher_id): int {
  //delete course
  return db_exec("DELETE FROM courses WHERE course_id = ? AND teacher_id = ?", "ii", [$course_id, $teacher_id]);
}

//assignments
function assignments_all(): array {
  return db_all("SELECT * FROM assignments ORDER BY assignment_id DESC");
}

function assignments_by_course_ids(array $courseIds): array {
  if (empty($courseIds)) return [];
  $placeholders = implode(',', array_fill(0, count($courseIds), '?'));
  $types = str_repeat('i', count($courseIds));
  return db_all("SELECT * FROM assignments WHERE course_id IN ($placeholders) ORDER BY assignment_id DESC", $types, $courseIds);
}

function assignment_by_id_db(int $assignment_id): ?array {
  return db_one("SELECT * FROM assignments WHERE assignment_id = ?", "i", [$assignment_id]);
}

function assignment_create(int $course_id, string $title, string $description, string $due_date, int $created_by): int {
  db_exec(
    "INSERT INTO assignments (course_id, title, description, due_date, created_by) VALUES (?, ?, ?, ?, ?)",
    "isssi",
    [$course_id, $title, $description, $due_date, $created_by]
  );
  return db_last_id();
}

//sybmissions
function submissions_all(): array {
  return db_all("SELECT * FROM submissions ORDER BY submission_id DESC");
}

function submissions_by_assignment_ids(array $assignmentIds): array {
  if (empty($assignmentIds)) return [];
  $placeholders = implode(',', array_fill(0, count($assignmentIds), '?'));
  $types = str_repeat('i', count($assignmentIds));
  return db_all("SELECT * FROM submissions WHERE assignment_id IN ($placeholders) ORDER BY submission_id DESC", $types, $assignmentIds);
}

function submission_by_id_db(int $submission_id): ?array {
  return db_one("SELECT * FROM submissions WHERE submission_id = ?", "i", [$submission_id]);
}

function submission_create(int $assignment_id, int $student_id, string $content, ?string $file_path): int {
  $submitted_at = date('Y-m-d H:i:s');
  db_exec(
    "INSERT INTO submissions (assignment_id, student_id, content, file_path, submitted_at) VALUES (?, ?, ?, ?, ?)",
    "iisss",
    [$assignment_id, $student_id, $content, $file_path ?? '', $submitted_at]
  );
  return db_last_id();
}

//grades
function grades_all(): array {
  return db_all("SELECT * FROM grades");
}

function grade_find(int $assignment_id, int $student_id): ?array {
  return db_one("SELECT * FROM grades WHERE assignment_id = ? AND student_id = ?", "ii", [$assignment_id, $student_id]);
}

function grade_upsert(int $assignment_id, int $student_id, string $grade, int $teacher_id): void {
  $graded_at = date('Y-m-d H:i:s');
  db_exec(
    "INSERT INTO grades (assignment_id, student_id, grade, graded_at, teacher_id)
     VALUES (?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE grade = VALUES(grade), graded_at = VALUES(graded_at), teacher_id = VALUES(teacher_id)",
    "iissi",
    [$assignment_id, $student_id, $grade, $graded_at, $teacher_id]
  );
}
