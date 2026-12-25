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
    'SELECT resource_id, title, thumbnail_file FROM resources WHERE resource_id = :id'
);
$stmt->execute(['id' => $id]);
$resource = $stmt->fetch();
if (!$resource) {
    exit('Record not found.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $del = $pdo->prepare('DELETE FROM resources WHERE resource_id = :id');
        $del->execute(['id' => $id]);
        if (!empty($resource['thumbnail_file'])) {
            $path = __DIR__ . '/uploads/' . basename($resource['thumbnail_file']);
            if (is_file($path)) {
                unlink($path);
            }
        }
        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'This record could not be deleted. It may still be in use.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Delete Resource | LearnHub</title>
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
    <h2>Delete Resource</h2>
    <?php if ($error): ?>
      <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    <p>Are you sure you want to delete <strong><?= htmlspecialchars($resource['title']) ?></strong>?</p>
    <form method="post">
      <button type="submit" class="button">Yes, delete</button>
      <a href="index.php">Cancel</a>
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