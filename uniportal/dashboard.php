<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/dbrepo.php';

require_login();
$u = current_user();
$role_id = (int)$u['role_id'];

$err = '';
$ok  = '';

//db reads
$courses     = courses_all();
$assignments = assignments_all();
$submissions = submissions_all();
$grades      = grades_all();

//course visible
$myCourses = ($role_id === 2)
  ? courses_by_teacher((int)$u['user_id'])
  : $courses;

//assignments visible
$myCourseIds = array_map(fn($c)=> (int)$c['course_id'], $myCourses);
$myAssignments = ($role_id === 2)
  ? assignments_by_course_ids($myCourseIds)
  : $assignments;

//teacher
if ($role_id === 2 && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = (string)($_POST['action'] ?? '');

  if ($action === 'create_course') {
    $name = trim((string)($_POST['course_name'] ?? ''));
    if ($name === '') $err = 'Fill in course name.';
    else {
      course_create($name, (int)$u['user_id']);
      $ok = 'Course created.';
      $courses = courses_all();
      $myCourses = courses_by_teacher((int)$u['user_id']);
      $myCourseIds = array_map(fn($c)=> (int)$c['course_id'], $myCourses);
    }
  }

  if ($action === 'delete_course') {
    $cid = (int)($_POST['course_id'] ?? 0);
    $deleted = course_delete($cid, (int)$u['user_id']);
    if ($deleted === 0) redirect('pages/forbidden.php');
    $ok = 'Course deleted.';
    $courses = courses_all();
    $myCourses = courses_by_teacher((int)$u['user_id']);
    $myCourseIds = array_map(fn($c)=> (int)$c['course_id'], $myCourses);
  }

  if ($action === 'create_assignment') {
    $cid = (int)($_POST['course_id'] ?? 0);
    $titleA = trim((string)($_POST['title'] ?? ''));
    $desc = trim((string)($_POST['description'] ?? ''));
    $due = trim((string)($_POST['due_date'] ?? ''));

    $c = course_by_id_db($cid);
    if (!$c || (int)$c['teacher_id'] !== (int)$u['user_id']) {
      redirect('pages/forbidden.php');
    }

    if ($titleA === '' || $due === '') $err = 'Fill in title and due date.';
    else {
      assignment_create($cid, $titleA, $desc, $due, (int)$u['user_id']);
      $ok = 'Assignment created.';
      $assignments = assignments_all();
      $myAssignments = assignments_by_course_ids($myCourseIds);
    }
  }

  if ($action === 'grade_submission') {
    $student_id = (int)($_POST['student_id'] ?? 0);
    $assignment_id = (int)($_POST['assignment_id'] ?? 0);
    $grade = trim((string)($_POST['grade'] ?? ''));

    $a = assignment_by_id_db($assignment_id);
    if (!$a) {
      $err = 'Assignment not found.';
    } else {
      $c = course_by_id_db((int)$a['course_id']);
      if (!$c || (int)$c['teacher_id'] !== (int)$u['user_id']) {
        redirect('pages/forbidden.php');
      }

      if ($grade === '' || !preg_match('/^\d{1,3}(\.\d{1,2})?$/', $grade)) {
        $err = 'Fill in grade (e.g. 85 or 8.5).';
      } else {
        grade_upsert($assignment_id, $student_id, $grade, (int)$u['user_id']);
        $ok = 'Grade submitted (student can see it).';
        $grades = grades_all();
        header('Location: dashboard.php');
        exit;
      }
    }
  }
}

//student
if ($role_id === 1 && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = (string)($_POST['action'] ?? '');

  if ($action === 'submit_assignment') {
    $assignment_id = (int)($_POST['assignment_id'] ?? 0);
    $content = trim((string)($_POST['content'] ?? ''));

    if ($assignment_id === 0) {
      $err = 'Select assignment.';
    } elseif (!isset($_FILES['submission_file']) || $_FILES['submission_file']['error'] !== UPLOAD_ERR_OK) {
      $err = 'Upload a file.';
    } else {
      $uploadDir = __DIR__ . '/uploads';
      if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

      $orig = basename($_FILES['submission_file']['name']);
      $safe = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $orig);
      $path = $uploadDir . '/' . $safe;

      if (!move_uploaded_file($_FILES['submission_file']['tmp_name'], $path)) {
        $err = 'Upload failed.';
      } else {
        submission_create($assignment_id, (int)$u['user_id'], $content, $safe);
        $ok = 'Submission uploaded.';
        $submissions = submissions_all();
      }
    }
  }
}
?>
<!doctype html>
<html lang="el">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">

<nav>
      <div><b><?= h(APP_NAME) ?></b></div>
      <div class="links">
        <a href="index.php">Home</a>
        <?php if ($u): ?>
          <a href="dashboard.php">Dashboard</a>
          <form method="post" action="logout.php" style="display:inline;margin:0">
            <button class="danger" type="submit">Logout</button>
          </form>
        <?php else: ?>
          <a href="login.php">Login</a>
          <a href="register.php">Register</a>
        <?php endif; ?>
      </div>
    </nav>
    

<h1>Dashboard</h1>
<p class="small">Logged in as <b><?= h($u['username']) ?></b></p>

<?php if ($err): ?><div class="alert error"><?= h($err) ?></div><?php endif; ?>
<?php if ($ok): ?><div class="alert ok"><?= h($ok) ?></div><?php endif; ?>

<hr>
<!--teacher-->
<?php if ($role_id === 2): ?>
<h2>Courses</h2>
<form method="post">
  <input type="hidden" name="action" value="create_course">
  <label>Course name</label>
  <input name="course_name" required>
  <button type="submit">Create course</button>
</form>
<?php endif; ?>

<table class="table">
<thead><tr><th>ID</th><th>Name</th><th>Teacher</th><?php if ($role_id===2): ?><th>Action</th><?php endif; ?></tr></thead>
<tbody>
<?php foreach ($myCourses as $c):
  $t = user_find_by_id((int)$c['teacher_id']);
?>
<tr>
  <td><?= h((string)$c['course_id']) ?></td>
  <td><?= h((string)$c['course_name']) ?></td>
  <td><?= h((string)($t['username'] ?? '-')) ?></td>
  <?php if ($role_id===2): ?>
  <td>
    <form method="post" style="margin:0">
      <input type="hidden" name="action" value="delete_course">
      <input type="hidden" name="course_id" value="<?= h((string)$c['course_id']) ?>">
      <button class="danger" type="submit">Delete</button>
    </form>
  </td>
  <?php endif; ?>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<hr>

<h2>Assignments</h2>

<!--teacher-->
<?php if ($role_id === 2): ?>
<form method="post">
  <input type="hidden" name="action" value="create_assignment">
  <label>Course</label>
  <select name="course_id" required>
    <option value="">-- choose --</option>
    <?php foreach ($myCourses as $c): ?>
      <option value="<?= h((string)$c['course_id']) ?>"><?= h((string)$c['course_name']) ?></option>
    <?php endforeach; ?>
  </select>
  <label>Due date</label>
  <input type="date" name="due_date" required>
  <label>Title</label>
  <input name="title" required>
  <label>Description</label>
  <textarea name="description"></textarea>
  <button type="submit">Post assignment</button>
</form>
<?php endif; ?>

<table class="table">
<thead><tr><th>ID</th><th>Course</th><th>Title</th><th>Due</th></tr></thead>
<tbody>
<?php foreach ($myAssignments as $a):
  $c = course_by_id_db((int)$a['course_id']);
?>
<tr>
  <td><?= h((string)$a['assignment_id']) ?></td>
  <td><?= h((string)($c['course_name'] ?? '-')) ?></td>
  <td><?= h((string)$a['title']) ?></td>
  <td><?= h((string)$a['due_date']) ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<!--student-->
<?php if ($role_id === 1): ?>
<hr>
<h2>Submit assignment</h2>
<form method="post" enctype="multipart/form-data">
  <input type="hidden" name="action" value="submit_assignment">
  <label>Assignment</label>
  <select name="assignment_id" required>
    <option value="">-- choose --</option>
    <?php foreach ($assignments as $a): ?>
      <option value="<?= h((string)$a['assignment_id']) ?>"><?= h((string)$a['title']) ?></option>
    <?php endforeach; ?>
  </select>
  <label>File</label>
  <input type="file" name="submission_file" required>
  <label>Comment</label>
  <textarea name="content"></textarea>
  <button type="submit">Submit</button>
</form>
<?php endif; ?>
<!--teacher-->
<?php if ($role_id === 2): ?>
<hr>
<h2>Submissions & grading</h2>
<table class="table">
<thead><tr><th>Submission</th><th>Student</th><th>Assignment</th><th>File</th><th>Grade</th></tr></thead>
<tbody>
<?php
$myCourseIds = array_map(fn($c)=> (int)$c['course_id'], $myCourses);
foreach ($submissions as $s):
  $a = assignment_by_id_db((int)$s['assignment_id']);
  if (!$a || !in_array((int)$a['course_id'], $myCourseIds, true)) continue;
  $stu = user_find_by_id((int)$s['student_id']);
  $existing = grade_find((int)$s['assignment_id'], (int)$s['student_id']);
?>
<tr>
<td>#<?= h((string)$s['submission_id']) ?></td>
<td><?= h((string)($stu['username'] ?? '-')) ?></td>
<td><?= h((string)$a['title']) ?></td>
<td>
<?php if (!empty($s['file_path'])): ?>
  <a href="submissionfiles.php?submission_id=<?= h((string)$s['submission_id']) ?>">Download</a>
<?php else: ?>-<?php endif; ?>
</td>
<td>
<form method="post" style="margin:0; display:flex; gap:6px">
  <input type="hidden" name="action" value="grade_submission">
  <input type="hidden" name="student_id" value="<?= h((string)$s['student_id']) ?>">
  <input type="hidden" name="assignment_id" value="<?= h((string)$s['assignment_id']) ?>">
  <input name="grade" value="<?= h((string)($existing['grade'] ?? '')) ?>" style="width:80px">
  <button type="submit">Save</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>

</div>
</body>
</html>
