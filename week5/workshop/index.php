<?php
require 'session_config.php';
require __DIR__ . '/connect.php';
require_once __DIR__ . '/functions.php';

$featuredCourses = [
    [
      "title"       => "Web Development",
      "description" => "Learn HTML, CSS and the basics of building modern websites.",
      "image"       => "https://imgs.search.brave.com/qEhPCAN_JeVG9Mc__p94vTHvet8uvS4yG2Q8tr2AI6o/rs:fit:500:0:1:0/g:ce/aHR0cHM6Ly90My5m/dGNkbi5uZXQvanBn/LzAyLzE0Lzg3Lzk2/LzM2MF9GXzIxNDg3/OTY4Nl9SM0hGSmxr/NldMcjFrY2R2eTZR/OXJ0TkFTS04wQlpC/Uy5qcGc",
      "alt"         => "HTML and CSS code in an editor window",
      "category"    => ["Level" => "Beginner", "Length" => "6 weeks"]
    ],
    [
      "title"       => "Programming",
      "description" => "Improve programming logic through examples, exercises and projects.",
      "image"       => "https://imgs.search.brave.com/QNpFgGJccPu3-1-9YX7WVI1pyxM97B-kT1vvKdsl5y0/rs:fit:500:0:1:0/g:ce/aHR0cHM6Ly90My5m/dGNkbi5uZXQvanBn/LzA5LzMxLzAxLzEy/LzM2MF9GXzkzMTAx/MTI3OV9DZm9xajI0/ZVNqVEJvdXFRQ1Fa/Y3lveGRNTUFsQ1dy/dC5qcGc",
      "alt"         => "A simple programming loop in an editor window",
      "category"    => ["Level" => "Intermediate", "Length" => "8 weeks"]
    ],
    [
      "title"       => "Study Skills",
      "description" => "Use simple techniques for better focus, organization and productivity.",
      "image"       => "https://imgs.search.brave.com/n3O_hzBhfasnvoZw_yDZolnLyEjh27c9aq-fPWnAVpA/rs:fit:500:0:1:0/g:ce/aHR0cHM6Ly9pbWcu/bWFnbmlmaWMuY29t/L3ByZW1pdW0tdmVj/dG9yL3dlYi1kZXZl/bG9wZXItY29kaW5n/LXdpdGgtcGhwLWNz/c185Njk0OTQtMjU3/NC5qcGc_c2VtdD1h/aXNfaHlicmlkJnc9/NzQwJnE9ODA",
      "alt"         => "A student study plan written as a checklist",
      "category"    => ["Level" => "Beginner", "Length" => "2 weeks"]
    ]
];

$beginnerCourses = getCoursesByLevel($featuredCourses, "Beginner");
$courseSummaries = getCourseSummaries($featuredCourses);
$totalWeeks      = getTotalWeeks($featuredCourses);

$search = trim($_GET['q'] ?? '');
$courseId = filter_var($_GET['course'] ?? '', FILTER_VALIDATE_INT);
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$where = [];
$params = [];

if ($search !== '') {
    $where[] = 'r.title LIKE :search';
    $params['search'] = '%' . $search . '%';
}
if ($courseId !== false && $courseId > 0) {
    $where[] = 'r.course_id = :course';
    $params['course'] = $courseId;
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$fromSql = ' FROM resources r INNER JOIN courses c ON r.course_id = c.course_id';

$count = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$count->execute($params);
$totalRecords = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRecords / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT r.resource_id, r.course_id, r.title, r.summary, r.guide_url, r.thumbnail_file, c.title AS course_title'
     . $fromSql . $whereSql
     . ' ORDER BY r.resource_id DESC'
     . ' LIMIT :limit OFFSET :offset';
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$resources = $stmt->fetchAll();

$courses = $pdo->query('SELECT course_id, title FROM courses ORDER BY title')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>LearnHub | Student Learning Resource Platform</title>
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
        <li><a href="#home">Home</a></li>
        <li><a href="#courses">Courses</a></li>
        <li><a href="#beginner">Beginner</a></li>
        <li><a href="#resources">Resources</a></li>
        <li><a href="add.php">Add Resource</a></li>
        <li><a href="#media">Watch &amp; Listen</a></li>
        <li><a href="#about">About</a></li>
      </ul>
    </nav>
  </header>

  <main>

    <section id="home" class="hero">
      <div class="hero-text">
        <h2>Learn. Code. Grow.</h2>
        <p>Simple learning resources for students studying programming, web development and useful academic skills.</p>
        <a class="button" href="#media">Watch a Coding Lesson</a>
      </div>

      <div class="code-window" aria-hidden="true">
        <div class="dots"><span></span><span></span><span></span></div>
        <pre>&lt;h1&gt;Hello, LearnHub!&lt;/h1&gt;
&lt;p&gt;Keep practising.&lt;/p&gt;

h1 {
  color: #22d3ee;
}</pre>
      </div>
    </section>

    <section id="courses" class="section">
      <h2>Popular Courses</h2>
      <p class="section-intro">Build your skills with simple, practical learning materials.</p>

      <div class="course-grid">
        <?php foreach ($featuredCourses as $course): ?>
          <article class="course-card">
            <img src="<?= htmlspecialchars($course["image"]) ?>" alt="<?= htmlspecialchars($course["alt"]) ?>">
            <div class="card-content">
              <h3><?= htmlspecialchars($course["title"]) ?></h3>
              <p><?= htmlspecialchars($course["description"]) ?></p>
              <span class="tag"><?= htmlspecialchars($course["category"]["Level"]) ?></span>
              <span class="tag"><?= htmlspecialchars($course["category"]["Length"]) ?></span>
              <br><a href="#resources">Learn More &rarr;</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <section id="beginner" class="section">
      <h2>Beginner Courses</h2>
      <p class="section-intro">New to coding? Start with these.</p>

      <div class="course-grid">
        <?php foreach ($beginnerCourses as $course): ?>
          <article class="course-card">
            <img src="<?= htmlspecialchars($course["image"]) ?>" alt="<?= htmlspecialchars($course["alt"]) ?>">
            <div class="card-content">
              <h3><?= htmlspecialchars($course["title"]) ?></h3>
              <p><?= htmlspecialchars($course["description"]) ?></p>
              <span class="tag"><?= htmlspecialchars($course["category"]["Level"]) ?></span>
              <span class="tag"><?= htmlspecialchars($course["category"]["Length"]) ?></span>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="section glance">
      <h2>Course at a glance</h2>
      <ul class="glance-list">
        <?php foreach ($courseSummaries as $summary): ?>
          <li><?= htmlspecialchars($summary) ?></li>
        <?php endforeach; ?>
      </ul>
      <p class="total">Total study time: <?= htmlspecialchars(formatDuration($totalWeeks)) ?></p>
    </section>

    <section id="resources" class="resource-layout">
      <div class="resources">
        <h2>Learning Resources</h2>

        <form method="get" action="index.php">
          <input type="search" name="q" placeholder="Search resources" value="<?= htmlspecialchars($search) ?>">
          <select name="course">
            <option value="">All courses</option>
            <?php foreach ($courses as $c): ?>
              <option value="<?= (int) $c['course_id'] ?>" <?= (int) $c['course_id'] === $courseId ? 'selected' : '' ?>>
                <?= htmlspecialchars($c['title']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="button">Search</button>
          <a href="index.php">Reset</a>
        </form>

        <section class="resource-grid">
          <?php if (!$resources): ?>
            <p>No records found.</p>
          <?php endif; ?>
          <?php foreach ($resources as $row): ?>
            <article class="resource-card">
              <?php if (!empty($row['thumbnail_file'])): ?>
                <img src="uploads/<?= rawurlencode($row['thumbnail_file']) ?>" alt="<?= htmlspecialchars($row['title']) ?>">
              <?php endif; ?>
              <h3><?= htmlspecialchars($row['title']) ?></h3>
              <p><?= htmlspecialchars($row['summary']) ?></p>
              <p><?= htmlspecialchars($row['course_title']) ?></p>
              <?php if (!empty($row['guide_url'])): ?>
                <a href="<?= htmlspecialchars($row['guide_url']) ?>" target="_blank">Visit Guide</a>
              <?php endif; ?>
              <a href="edit.php?id=<?= (int) $row['resource_id'] ?>">Edit</a>
              <a href="delete.php?id=<?= (int) $row['resource_id'] ?>">Delete</a>
            </article>
          <?php endforeach; ?>
        </section>

        <?php
        for ($i = 1; $i <= $totalPages; $i++) {
            $linkParams = ['page' => $i];
            if ($search !== '') {
                $linkParams['q'] = $search;
            }
            if ($courseId !== false && $courseId > 0) {
                $linkParams['course'] = $courseId;
            }
            $url = 'index.php?' . http_build_query($linkParams);
            echo '<a href="' . htmlspecialchars($url) . '">' . $i . '</a> ';
        }
        ?>
      </div>

      <aside class="sidebar">
        <h2>Quick Information</h2>

        <div class="side-box">
          <h3>Announcement</h3>
          <p>Week 1 focuses on building a responsive Student Learning Resource Platform using HTML and CSS.</p>
        </div>

        <div class="side-box">
          <h3>Study Tips</h3>
          <ol>
            <li>Study regularly.</li>
            <li>Practice coding.</li>
            <li>Take short breaks.</li>
            <li>Review your notes.</li>
          </ol>
        </div>

        <div class="side-box">
          <h3>Useful Links</h3>
          <a href="https://www.w3schools.com/" target="_blank">W3Schools</a><br>
          <a href="https://developer.mozilla.org/" target="_blank">MDN Web Docs</a>
        </div>
      </aside>
    </section>

    <section class="section">
      <h2>Learning Environment</h2>
      <figure class="learning-figure">
        <img src="https://imgs.search.brave.com/qEhPCAN_JeVG9Mc__p94vTHvet8uvS4yG2Q8tr2AI6o/rs:fit:500:0:1:0/g:ce/aHR0cHM6Ly90My5m/dGNkbi5uZXQvanBn/LzAyLzE0Lzg3Lzk2/LzM2MF9GXzIxNDg3/OTY4Nl9SM0hGSmxr/NldMcjFrY2R2eTZR/OXJ0TkFTS04wQlpC/Uy5qcGc" alt="A study plan with four simple habits">
        <figcaption>A focused learning environment helps students improve their academic performance.</figcaption>
      </figure>
    </section>

    <section id="media" class="section media-section">
      <h2>Watch &amp; Listen: Learn to Code</h2>
      <p class="section-intro">See a web page being written line by line, then listen to the same lesson.</p>

      <div class="media-container">

        <article class="media-card">
          <h3>Video: Teaching Code</h3>
          <video controls poster="images/video-poster.jpg">
            <source src="video/teaching-code.mp4" type="video/mp4">
            Your browser does not support HTML5 video.
          </video>
          <p>Watch how a first HTML page and one CSS rule are written, with a short explanation for every line.</p>
        </article>

        <article class="media-card">
          <h3>Audio: Coding Lesson</h3>
          <audio controls>
            <source src="audio/lesson.m4a" type="audio/mp4">
            <source src="audio/lesson.mp3" type="audio/mpeg">
            Your browser does not support HTML5 audio.
          </audio>
          <p>Listen to the typing while you follow the steps:</p>
          <ol class="lesson-steps">
            <li>Tell the browser it is an HTML5 page.</li>
            <li>Add a head with a title and your CSS link.</li>
            <li>Add a body with a heading and a paragraph.</li>
            <li>Write a CSS rule to colour the heading.</li>
          </ol>
        </article>

      </div>
    </section>

    <section id="about" class="section about">
      <h2>About LearnHub</h2>
      <p>LearnHub provides students with easy access to educational materials, tutorials and multimedia resources.</p>
      <p>The website uses semantic HTML, Flexbox, CSS Grid and responsive media queries for mobile, tablet and desktop screens.</p>
    </section>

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