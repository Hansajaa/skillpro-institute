<?php
session_start();

/* =========================
   AUTHORIZATION GUARD
   ========================= */
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'student') {
    header("Location: login.html");
    exit;
}

$name = $_SESSION['full_name']; // safe, no password

require "db.php";

$courses = $conn->query("SELECT c.*, GROUP_CONCAT(u.full_name SEPARATOR ', ') as instructors FROM courses c LEFT JOIN course_instructors ci ON c.course_id = ci.course_id LEFT JOIN instructors i ON ci.instructor_id = i.instructor_id LEFT JOIN users u ON i.user_id = u.user_id GROUP BY c.course_id ORDER BY c.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Courses – SkillPro Institute</title>

  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;700;900&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">

  <!-- CSS -->
  <link rel="stylesheet" href="./styles/courses.css">
</head>

<body>

<!-- HEADER -->
<header class="header">
  <div class="container header-inner">
    <div class="logo">
      <span class="material-symbols-outlined">school</span>
      <h1>SkillPro Institute</h1>
    </div>

    <nav class="nav">
      <a href="./index.php">Home</a>
      <a href="./about.html">About</a>
      <a href="./contact.php">Contact</a>

      <!-- STUDENT INFO -->
      <div class="user-area">
        <span class="user-email">
          👋 <?php echo htmlspecialchars($name); ?>
        </span>
        <a href="./portal.php" class="btn-secondary">Portal</a>
        <a href="logout.php" class="btn-logout">Logout</a>
      </div>
    </nav>
  </div>
</header>

<!-- MAIN -->
<main class="container page">

  <!-- Page Heading -->
  <section class="page-header">
    <h2>Our Vocational Training Programs</h2>
    <p>Find the perfect program to launch your career in Sri Lanka</p>
  </section>

  <div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">
      <h3>Filters</h3>

      <div class="search-box">
        <span class="material-symbols-outlined">search</span>
        <input type="text" placeholder="Search by course name">
      </div>

      <!-- <details open>
        <summary>Category</summary>
        <label><input type="checkbox"> Information Technology</label>
        <label><input type="checkbox"> Culinary Arts</label>
        <label><input type="checkbox"> Automotive Technology</label>
        <label><input type="checkbox"> Graphic Design</label>
      </details> -->

      <details>
        <summary>Location</summary>
        <label><input type="checkbox"> Colombo</label>
        <label><input type="checkbox"> Kandy</label>
        <label><input type="checkbox"> Galle</label>
      </details>

      <details>
        <summary>Duration</summary>
        <label><input type="radio" name="duration"> &lt; 1 month</label>
        <label><input type="radio" name="duration"> 1–3 months</label>
        <label><input type="radio" name="duration"> 3+ months</label>
      </details>

      <div class="filter-actions">
        <button class="btn-primary">Apply</button>
        <button class="btn-secondary">Reset</button>
      </div>
    </aside>

    <!-- CONTENT -->
    <section class="content">

      <div class="sort-bar">
        <select>
          <option>Sort by Popularity</option>
          <option>Sort by Newest</option>
          <option>Sort by Name (A–Z)</option>
        </select>
      </div>

      <!-- COURSE GRID -->
      <div class="course-grid">
        <?php while ($course = $courses->fetch_assoc()) { ?>
        <article class="course-card" data-branch="<?php echo htmlspecialchars($course['branch']); ?>" data-duration="<?php echo $course['duration_weeks']; ?>">
          <div class="course-image"
               style="background-image:url('https://lh3.googleusercontent.com/aida-public/AB6AXuA0DafrdOI31gkqqlim5MeUFHRGfVtDqfYhxbjc8J3beITnF0rfLYNyXMgda6oFY0Z1GAdu0OoIs2klSgHyi8RY0AW39W9ZLtnLx2fhMTupap4RMSgfjqnebtWoe3qe4sqc3DGRbfAHvMQPnLpy_iLpAYtbA0M5prvSALtyLWfaCJ5f-FjbJTbCx6KMM_rkNKgyGrTeOQJqYcpQyP2OjRcty0opymq2C5y3tBNfWVmRw9LI4WVuu-VuYykURAlN5ZFELUKOHzpDIgM');">
          </div>

          <div class="course-body">
            <h4><?php echo htmlspecialchars($course['name']); ?></h4>
            <p><?php echo htmlspecialchars($course['description']); ?></p>

            <ul>
              <li><span class="material-symbols-outlined">calendar_today</span> <?php echo $course['duration_weeks']; ?> Weeks</li>
              <li><span class="material-symbols-outlined">location_on</span> <?php echo htmlspecialchars($course['branch']); ?></li>
              <li><span class="material-symbols-outlined">person</span> <?php echo htmlspecialchars($course['instructors'] ?: 'TBA'); ?></li>
            </ul>

            <a href="./courseDetails.php?course_id=<?php echo $course['course_id']; ?>"><button class="btn-primary">View Details</button></a>
          </div>
        </article>
        <?php } ?>
      </div>
    </section>
  </div>
</main>

<!-- FOOTER -->
<footer class="footer">
  <p>© 2024 SkillPro Institute. All Rights Reserved.</p>
</footer>

<script>
const searchInput = document.querySelector('.search-box input');
const locationCheckboxes = document.querySelectorAll('details:nth-of-type(1) input[type="checkbox"]');
const durationRadios = document.querySelectorAll('input[name="duration"]');
const courseCards = document.querySelectorAll('.course-card');
const applyBtn = document.querySelector('.btn-primary');
const resetBtn = document.querySelector('.btn-secondary');

function filterCourses() {
    const searchTerm = searchInput.value.toLowerCase();
    const selectedLocations = Array.from(locationCheckboxes).filter(cb => cb.checked).map(cb => cb.parentElement.textContent.trim());
    const selectedDuration = Array.from(durationRadios).find(r => r.checked)?.parentElement.textContent.trim();

    courseCards.forEach(card => {
        const name = card.querySelector('h4').textContent.toLowerCase();
        const branch = card.dataset.branch;
        const duration = parseInt(card.dataset.duration);

        let show = true;

        if (searchTerm && !name.includes(searchTerm)) show = false;
        if (selectedLocations.length && !selectedLocations.includes(branch)) show = false;
        if (selectedDuration) {
            if (selectedDuration === '< 1 month' && duration >= 4) show = false;
            else if (selectedDuration === '1–3 months' && (duration < 4 || duration > 12)) show = false;
            else if (selectedDuration === '3+ months' && duration <= 12) show = false;
        }

        card.style.display = show ? '' : 'none';
    });
}

searchInput.addEventListener('input', filterCourses);
locationCheckboxes.forEach(cb => cb.addEventListener('change', filterCourses));
durationRadios.forEach(r => r.addEventListener('change', filterCourses));

applyBtn.addEventListener('click', filterCourses);
resetBtn.addEventListener('click', () => {
    searchInput.value = '';
    locationCheckboxes.forEach(cb => cb.checked = false);
    durationRadios.forEach(r => r.checked = false);
    filterCourses();
});
</script>

</body>
</html>
