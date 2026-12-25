<?php
require 'auth_check.php';
require __DIR__ . '/connect.php';
require_once __DIR__ . '/functions.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT resource_id, course_id, title, summary, guide_url, thumbnail_file
     FROM resources WHERE resource_id = :id'
);
$stmt->execute(['id' => $id]);
$resource = $stmt->fetch();
if (!$resource) {
    exit('Record not found.');
}

$errors = [];
$title = $resource['title'];
$summary = $resource['summary'];
$guideUrl = $resource['guide_url'] ?? '';
$courseId = (int) $resource['course_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $summary = trim($_POST['summary'] ?? '');
    $guideUrl = trim($_POST['guide_url'] ?? '');
    $courseId = filter_var($_POST['course_id'] ?? '', FILTER_VALIDATE_INT);

    if ($title === '' || mb_strlen($title) > 100) {
        $errors[] = 'Title is required and must be 100 characters or fewer.';
    }
    if ($summary === '') {
        $errors[] = 'Summary is required.';
    }
    if ($guideUrl !== '' && (mb_strlen($guideUrl) > 255 || !filter_var($guideUrl, FILTER_VALIDATE_URL))) {
        $errors[] = 'Please enter a valid guide URL.';
    }
    if ($courseId === false || $courseId < 1) {
        $errors[] = 'Please choose a valid course.';
    } else {
        $check = $pdo->prepare('SELECT COUNT(*) FROM courses WHERE course_id = :id');
        $check->execute(['id' => $courseId]);
        if (!$check->fetchColumn()) {
            $errors[] = 'Please choose an existing course.';
        }
    }

    $maxSize = 2 * 1024 * 1024;
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $thumbnailFile = null;
    $uploadedPath = null;
    $mime = null;
    $file = $_FILES['file'] ?? null;

    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The upload failed. Please try again.';
        } elseif ($file['size'] > $maxSize) {
            $errors[] = 'File is too large (maximum 2 MB).';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
                $mime = null;
            }
        }
    }

    if (!$errors && $mime !== null) {
        $thumbnailFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $uploadedPath = __DIR__ . '/uploads/' . $thumbnailFile;
        if (!move_uploaded_file($file['tmp_name'], $uploadedPath)) {
            $errors[] = 'The image could not be saved.';
            $thumbnailFile = null;
            $uploadedPath = null;
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE resources
                 SET course_id = :course_id, title = :title, summary = :summary,
                     guide_url = :guide_url, thumbnail_file = COALESCE(:thumbnail_file, thumbnail_file)
                 WHERE resource_id = :id'
            );
            $stmt->execute([
                'course_id' => $courseId,
                'title' => $title,
                'summary' => $summary,
                'guide_url' => $guideUrl !== '' ? $guideUrl : null,
                'thumbnail_file' => $thumbnailFile,
                'id' => $id,
            ]);
            if ($thumbnailFile !== null && !empty($resource['thumbnail_file'])) {
                $oldPath = __DIR__ . '/uploads/' . basename($resource['thumbnail_file']);
                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($uploadedPath !== null && is_file($uploadedPath)) {
                unlink($uploadedPath);
            }
            error_log($e->getMessage());
            $errors[] = 'The record could not be saved. Please try again.';
        }
    }
}

$courses = $pdo->query('SELECT course_id, title FROM courses ORDER BY title')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Resource | LearnHub</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="header">
    <div class="logo">
      <h1>&lt;LearnHub /&gt;</h1>
      <p>Student Learning Resource Platform</p>
    </div>
    <nav>
      <ul class="nav-menu">
        <li><a href="index.php">Home</a></li>
        <li><a href="index.php#resources">Resources</a></li>
        <?php if (!empty($_SESSION['user_id'])): ?>
          <li><a href="logout.php">Logout</a></li>
        <?php else: ?>
          <li><a href="login.php">Login</a></li>
          <li><a href="register.php">Register</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  </header>
  <main class="section">
    <h2>Edit Resource</h2>
    <?php if ($errors): ?>
      <ul class="errors">
        <?php foreach ($errors as $error): ?>
          <li><?= htmlspecialchars($error) ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data">
      <label for="title">Title</label>
      <input type="text" id="title" name="title" value="<?= htmlspecialchars($title) ?>">

      <label for="course_id">Course</label>
      <select id="course_id" name="course_id">
        <option value="">-- Choose a course --</option>
        <?php foreach ($courses as $c): ?>
          <option value="<?= (int) $c['course_id'] ?>" <?= (int) $c['course_id'] === $courseId ? 'selected' : '' ?>>
            <?= htmlspecialchars($c['title']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <label for="summary">Summary</label>
      <textarea id="summary" name="summary"><?= htmlspecialchars($summary) ?></textarea>

      <label for="guide_url">Guide URL</label>
      <input type="url" id="guide_url" name="guide_url" value="<?= htmlspecialchars($guideUrl) ?>">

      <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
      <input type="file" id="file" name="file" accept="image/jpeg,image/png,image/webp">

      <button type="submit" class="button">Save changes</button>
    </form>
  </main>
  <footer class="footer">
    <div>
      <h2>&lt;LearnHub /&gt;</h2>
      <p>Student Learning Resource Platform</p>
    </div>
    <div>
      <p>&copy; 2027 LearnHub &bull; 5CS045 Full Stack Web Development</p>
    </div>
  </footer>
</body>
</html>