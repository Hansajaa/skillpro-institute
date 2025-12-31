<?php
session_start();
$is_student_logged_in = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true && $_SESSION['role'] === 'student';
$student_name = $is_student_logged_in ? $_SESSION['full_name'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>SkillPro Institute</title>

  <!-- Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;500;700;900&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">

  <!-- External CSS -->
  <link rel="stylesheet" href="./styles/index.css" />
</head>

<body>
  <!-- HEADER -->
  <header class="header">
    <div class="header-inner container">
      <div class="logo">
        <span class="material-symbols-outlined">school</span>
        <h1>SkillPro Institute</h1>
      </div>

      <nav class="nav">
        <a href="./courses.php">Courses</a>
        <a href="./about.html">About Us</a>
        <a href="./contact.php">Contact</a>
      </nav>

      <?php if ($is_student_logged_in): ?>
        <div class="user-area">
          <span class="user-email">
            👋 <?php echo htmlspecialchars($student_name); ?>
          </span>
          <a href="./portal.php" class="btn-primary">Portal</a>
          <a href="logout.php" class="btn-logout">Logout</a>
        </div>
      <?php else: ?>
        <a href="./login.html" class="btn-primary">Enroll Now</a>
      <?php endif; ?>
    </div>
  </header>

  <!-- HERO -->
  <section class="hero">
    <div class="hero-content">
      <h2>Unlock Your Potential with Practical Skills</h2>
      <p id="p-vision">Empowering Sri Lanka's future workforce with hands-on vocational training.</p>
      <a href="./courses.php" class="btn-primary">Explore Courses</a>
    </div>
  </section>

  <!-- FEATURES -->
  <section class="section container">
    <div class="section-header">
      <h2>Why Choose SkillPro Institute?</h2>
      <p>Career-focused training aligned with industry demand.</p>
    </div>

    <div class="grid-3">
      <div class="card">
        <span class="material-symbols-outlined">school</span>
        <h3>Expert Instructors</h3>
        <p>Learn from experienced professionals.</p>
      </div>

      <div class="card">
        <span class="material-symbols-outlined">verified</span>
        <h3>Recognized Certifications</h3>
        <p>Qualifications trusted by employers.</p>
      </div>

      <div class="card">
        <span class="material-symbols-outlined">domain</span>
        <h3>Modern Facilities</h3>
        <p>State-of-the-art workshops and labs.</p>
      </div>
    </div>
  </section>

  <!-- COURSES -->
  <section class="section light-bg">
    <div class="container">
      <h2 id="h2-course-sec" class="center">Popular Courses</h2>

      <div class="grid-3">
        <div class="course-card">
          <div class="course-img" style="background-image:url('./assets/img/automotive.jpg');"></div>
          <div class="course-body">
            <h3>Automotive Technology</h3>
            <p>Hands-on vehicle diagnostics and repair.</p>
            <a href="#">Learn More →</a>
          </div>
        </div>

        <div class="course-card">
          <div class="course-img" style="background-image:url('./assets/img/culinary.jpg');"></div>
          <div class="course-body">
            <h3>Culinary Arts</h3>
            <p>Professional cooking skills and techniques.</p>
            <a href="#">Learn More →</a>
          </div>
        </div>

        <div class="course-card">
          <div class="course-img" style="background-image:url('./assets/img/digital-marketing.jpg');"></div>
          <div class="course-body">
            <h3>Digital Marketing</h3>
            <p>SEO, social media, and digital growth.</p>
            <a href="#">Learn More →</a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- FOOTER -->
  <footer class="footer">
    <div class="footer-grid container">
      <div>
        <h4>SkillPro Institute</h4>
        <p>Your future starts here.</p>
      </div>

      <div>
        <h4>Quick Links</h4>
        <a href="#">Courses</a>
        <a href="#">About</a>
        <a href="#">Contact</a>
      </div>

      <div>
        <h4>Contact</h4>
        <p>Colombo, Sri Lanka</p>
        <p>info@skillpro.lk</p>
      </div>
    </div>

    <div class="footer-bottom">
      © 2024 SkillPro Institute. All rights reserved.
    </div>
  </footer>
</body>
</html>
