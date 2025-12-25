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
      <a href="./index.html">Home</a>
      <a href="./about.html">About</a>
      <a href="./contact.php">Contact</a>

      <!-- STUDENT INFO -->
      <div class="user-area">
        <span class="user-email">
          👋 <?php echo htmlspecialchars($name); ?>
        </span>
        <a href="logout.php" class="btn-secondary">Logout</a>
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

      <details open>
        <summary>Category</summary>
        <label><input type="checkbox"> Information Technology</label>
        <label><input type="checkbox"> Culinary Arts</label>
        <label><input type="checkbox"> Automotive Technology</label>
        <label><input type="checkbox"> Graphic Design</label>
      </details>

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

        <article class="course-card">
          <div class="course-image"
               style="background-image:url('https://lh3.googleusercontent.com/aida-public/AB6AXuA0DafrdOI31gkqqlim5MeUFHRGfVtDqfYhxbjc8J3beITnF0rfLYNyXMgda6oFY0Z1GAdu0OoIs2klSgHyi8RY0AW39W9ZLtnLx2fhMTupap4RMSgfjqnebtWoe3qe4sqc3DGRbfAHvMQPnLpy_iLpAYtbA0M5prvSALtyLWfaCJ5f-FjbJTbCx6KMM_rkNKgyGrTeOQJqYcpQyP2OjRcty0opymq2C5y3tBNfWVmRw9LI4WVuu-VuYykURAlN5ZFELUKOHzpDIgM');">
          </div>

          <div class="course-body">
            <h4>Full-Stack Web Development</h4>
            <p>Master front-end and back-end technologies to build complete web applications.</p>

            <ul>
              <li><span class="material-symbols-outlined">calendar_today</span> 6 Months</li>
              <li><span class="material-symbols-outlined">location_on</span> Colombo</li>
              <li><span class="material-symbols-outlined">person</span> Mr. A. Perera</li>
            </ul>

            <button class="btn-primary">View Details</button>
          </div>
        </article>

      </div>
    </section>
  </div>
</main>

<!-- FOOTER -->
<footer class="footer">
  <p>© 2024 SkillPro Institute. All Rights Reserved.</p>
</footer>

</body>
</html>
