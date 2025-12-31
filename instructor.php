<?php
session_start();

// Security check
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['role'] !== 'instructor') {
    header("Location: login.html");
    exit;
}

require "db.php";

$instructor_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$email = $_SESSION['email'] ?? 'instructor@skillpro.lk';

// Extract last name
$name_parts = explode(' ', trim($full_name));
$last_name = end($name_parts);

// Profile picture
$profile_pic = "https://lh3.googleusercontent.com/aida-public/AB6AXuCkFDD8mpH-vH5a9vhh9174Buy0kp5Z6rPcmsBSd38OknIQJ-uTsu7qWFLbMMe8WR0WfPbYgn59bgbfxLhiTdYCA0fuUo0OeqTKavm5ssaTyYsVV6YFLtzUEFwEiKz3W9GubkReWtLM5ydlgxbsrcEDKdq87OkexELrmj4-Mwez_gt6Z3bHNLSc09EEeL7yz3Q6H0Wvy05L3sP-lsQn-g7tOlpuvBu5GuDrguIS1rxSCVqNjxfGue5C16z86FIuzLqRayEBYViIEDE";

// Stats
$stmt = $conn->prepare("
    SELECT COUNT(DISTINCT ci.course_id) as active_courses
    FROM course_instructors ci
    JOIN instructors i ON ci.instructor_id = i.instructor_id
    WHERE i.user_id = ?
");
$stmt->bind_param("i", $instructor_id);
$stmt->execute();
$active_courses_count = $stmt->get_result()->fetch_assoc()['active_courses'] ?? 0;

$stmt = $conn->prepare("
    SELECT COUNT(r.registration_id) as total_students
    FROM registrations r
    JOIN course_instructors ci ON r.course_id = ci.course_id
    JOIN instructors i ON ci.instructor_id = i.instructor_id
    WHERE i.user_id = ? AND r.status = 'approved'
");
$stmt->bind_param("i", $instructor_id);
$stmt->execute();
$total_students = $stmt->get_result()->fetch_assoc()['total_students'] ?? 0;

// Assigned courses
$courses_stmt = $conn->prepare("
    SELECT 
        c.course_id,
        c.name,
        COUNT(r.registration_id) as enrolled_students
    FROM courses c
    JOIN course_instructors ci ON c.course_id = ci.course_id
    JOIN instructors i ON ci.instructor_id = i.instructor_id
    LEFT JOIN registrations r ON c.course_id = r.course_id AND r.status = 'approved'
    WHERE i.user_id = ?
    GROUP BY c.course_id
    ORDER BY c.name
");
$courses_stmt->bind_param("i", $instructor_id);
$courses_stmt->execute();
$courses_result = $courses_stmt->get_result();

// Students in instructor's courses
$students_stmt = $conn->prepare("
    SELECT 
        u.full_name,
        u.email,
        c.name AS course_name,
        r.registration_date
    FROM registrations r
    JOIN users u ON r.student_id = u.user_id
    JOIN courses c ON r.course_id = c.course_id
    JOIN course_instructors ci ON c.course_id = ci.course_id
    JOIN instructors i ON ci.instructor_id = i.instructor_id
    WHERE i.user_id = ? AND r.status = 'approved'
    ORDER BY r.registration_date DESC
");
$students_stmt->bind_param("i", $instructor_id);
$students_stmt->execute();
$students_result = $students_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en" class="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instructor Dashboard - SkillPro Institute</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght@100..700&display=swap">

    <link rel="stylesheet" href="styles/instructor.css">
    <style>
        #content-area {
            opacity: 1;
            transition: opacity 0.3s ease;
        }

        #content-area.loading {
            opacity: 0;
        }
    </style>
</head>

<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-top">
                <div class="branding">
                    <div class="logo-circle">S</div>
                    <div class="branding-text">
                        <h1>SkillPro Institute</h1>
                        <p>Instructor Portal</p>
                    </div>
                </div>
                <nav class="nav-links">
                    <a href="#" class="nav-item active" data-page="dashboard">
                        <span class="material-symbols-outlined">dashboard</span>
                        <span>Dashboard</span>
                    </a>
                    <a href="#" class="nav-item" data-page="my-courses">
                        <span class="material-symbols-outlined">menu_book</span>
                        <span>My Courses</span>
                    </a>
                    <a href="#" class="nav-item" data-page="schedule">
                        <span class="material-symbols-outlined">calendar_month</span>
                        <span>Schedule</span>
                    </a>
                    <a href="#" class="nav-item" data-page="students">
                        <span class="material-symbols-outlined">groups</span>
                        <span>Students</span>
                    </a>
                </nav>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Navigation -->
            <header class="top-nav">
                <div class="nav-left">
                    <h2 id="page-title">Dashboard</h2>
                </div>
                <div class="nav-right">
                    <div class="user-actions">
                        <button class="notification-btn">
                            <span class="material-symbols-outlined">notifications</span>
                            <span class="notification-dot"></span>
                        </button>

                        <div class="profile-chip">
                            <div class="profile-info">
                                <p class="user-name"><?php echo htmlspecialchars($full_name); ?></p>
                                <p class="user-role"><?php echo htmlspecialchars($email); ?></p>
                            </div>
                            <div class="avatar" style="background-image: url('<?php echo $profile_pic; ?>');"></div>
                        </div>

                        <a href="logout.php" class="logout-btn">
                            <span class="material-symbols-outlined">logout</span>
                        </a>
                    </div>
                </div>
            </header>

            <!-- Mobile Header -->
            <header class="mobile-header">
                <div class="mobile-brand">
                    <div class="logo-circle">S</div>
                    <span>SkillPro</span>
                </div>
                <button class="menu-btn">
                    <span class="material-symbols-outlined">menu</span>
                </button>
            </header>

            <div class="content-wrapper">
                <div class="content-layout" id="content-area">
                    <!-- Default Dashboard Content -->
                    <div class="page-header">
                        <div class="header-text">
                            <h1>Welcome back, Mr. <?php echo htmlspecialchars($last_name); ?></h1>
                            <p>Here is what's happening with your courses today.</p>
                        </div>
                    </div>

                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-header">
                                <p>Active Courses</p>
                                <span class="material-symbols-outlined">school</span>
                            </div>
                            <p class="stat-value"><?php echo $active_courses_count; ?></p>
                            <p class="stat-trend up">Currently teaching</p>
                        </div>
                        <div class="stat-card">
                            <div class="stat-header">
                                <p>Total Students</p>
                                <span class="material-symbols-outlined">groups</span>
                            </div>
                            <p class="stat-value"><?php echo $total_students; ?></p>
                            <p class="stat-trend">Across all courses</p>
                        </div>
                        <div class="stat-card">
                            <div class="stat-header">
                                <p>Pending Grades</p>
                                <span class="material-symbols-outlined">assignment_late</span>
                            </div>
                            <p class="stat-value">28</p>
                            <p class="stat-trend warning">Review needed</p>
                        </div>
                        <div class="stat-card">
                            <div class="stat-header">
                                <p>Next Class</p>
                                <span class="material-symbols-outlined">schedule</span>
                            </div>
                            <p class="stat-value">10:00 AM</p>
                            <p class="stat-trend">Room 301 • Automotive</p>
                        </div>
                    </div>

                    <div class="courses-section">
                        <h2 class="section-title">My Active Courses</h2>
                        <div class="courses-grid">
                            <?php if ($courses_result->num_rows > 0): ?>
                                <?php $courses_result->data_seek(0);
                                while ($course = $courses_result->fetch_assoc()): ?>
                                    <div class="course-card-large">
                                        <div class="course-banner"
                                            style="background-image: url('https://source.unsplash.com/random/600x400/?<?php echo urlencode($course['name']); ?>')">
                                        </div>
                                        <div class="course-info">
                                            <h3><?php echo htmlspecialchars($course['name']); ?></h3>
                                            <p><?php echo $course['enrolled_students']; ?> Students Enrolled</p>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="empty-state">
                                    <span class="material-symbols-outlined">menu_book</span>
                                    <p>No courses assigned yet.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Data for dynamic sections
        const courses = [
            <?php $courses_result->data_seek(0);
            while ($course = $courses_result->fetch_assoc()): ?>
                {
                    name: "<?php echo addslashes(htmlspecialchars($course['name'])); ?>",
                    students: <?php echo $course['enrolled_students']; ?>
                },
            <?php endwhile; ?>
        ];

        const students = [
            <?php while ($student = $students_result->fetch_assoc()): ?>
                {
                    name: "<?php echo addslashes(htmlspecialchars($student['full_name'])); ?>",
                    email: "<?php echo addslashes(htmlspecialchars($student['email'])); ?>",
                    course: "<?php echo addslashes(htmlspecialchars($student['course_name'])); ?>",
                    date: "<?php echo date('M d, Y', strtotime($student['registration_date'])); ?>"
                },
            <?php endwhile; ?>
        ];

        const lastName = "<?php echo addslashes(htmlspecialchars($last_name)); ?>";

        // Navigation
        document.querySelectorAll('.nav-item').forEach(item => {
            item.addEventListener('click', function (e) {
                e.preventDefault();

                document.querySelectorAll('.nav-item').forEach(link => link.classList.remove('active'));
                this.classList.add('active');

                const pageName = this.querySelector('span:last-child').textContent;
                document.getElementById('page-title').textContent = pageName;

                const contentArea = document.getElementById('content-area');
                contentArea.classList.add('loading');

                const page = this.getAttribute('data-page');
                let html = '';

                if (page === 'dashboard') {
                    html = `
                        <div class="page-header">
                            <div class="header-text">
                                <h1>Welcome back, Mr. ${lastName}</h1>
                                <p>Here is what's happening with your courses today.</p>
                            </div>
                        </div>

                        <div class="stats-grid">
                            <div class="stat-card">
                                <div class="stat-header"><p>Active Courses</p><span class="material-symbols-outlined">school</span></div>
                                <p class="stat-value">${courses.length}</p>
                                <p class="stat-trend up">Currently teaching</p>
                            </div>
                            <div class="stat-card">
                                <div class="stat-header"><p>Total Students</p><span class="material-symbols-outlined">groups</span></div>
                                <p class="stat-value">${students.length}</p>
                                <p class="stat-trend">Across all courses</p>
                            </div>
                            <div class="stat-card">
                                <div class="stat-header"><p>Pending Grades</p><span class="material-symbols-outlined">assignment_late</span></div>
                                <p class="stat-value">28</p>
                                <p class="stat-trend warning">Review needed</p>
                            </div>
                            <div class="stat-card">
                                <div class="stat-header"><p>Next Class</p><span class="material-symbols-outlined">schedule</span></div>
                                <p class="stat-value">10:00 AM</p>
                                <p class="stat-trend">Room 301 • Automotive</p>
                            </div>
                        </div>

                        <div class="courses-section">
                            <h2 class="section-title">My Active Courses</h2>
                            <div class="courses-grid">
                                ${courses.length > 0 ? courses.map(c => `
                                    <div class="course-card-large">
                                        <div class="course-banner" style="background-image: url('https://source.unsplash.com/random/600x400/?${encodeURIComponent(c.name)}')"></div>
                                        <div class="course-info">
                                            <h3>${c.name}</h3>
                                            <p>${c.students} Students Enrolled</p>
                                        </div>
                                    </div>
                                `).join('') : `
                                    <div class="empty-state">
                                        <span class="material-symbols-outlined">menu_book</span>
                                        <p>No courses assigned yet.</p>
                                    </div>
                                `}
                            </div>
                        </div>`;

                } else if (page === 'my-courses') {
                    html = `
                        <h2 class="section-title">My Assigned Courses</h2>
                        <div class="courses-grid">
                            ${courses.length > 0 ? courses.map(c => `
                                <div class="course-card-large">
                                    <div class="course-banner" style="background-image: url('https://source.unsplash.com/random/600x400/?${encodeURIComponent(c.name)}')"></div>
                                    <div class="course-info">
                                        <h3>${c.name}</h3>
                                        <p>${c.students} Students Enrolled</p>
                                    </div>
                                </div>
                            `).join('') : `
                                <div class="empty-state">
                                    <span class="material-symbols-outlined">menu_book</span>
                                    <p>No courses assigned yet.</p>
                                </div>
                            `}
                        </div>`;

                } else if (page === 'schedule') {
                    html = `
                        <h2 class="section-title">My Schedule</h2>
                        <div class="empty-state-card">
                            <span class="material-symbols-outlined">event_note</span>
                            <p>Your class timetable will appear here once scheduled.</p>
                        </div>`;

                } else if (page === 'students') {
                    html = `
                        <h2 class="section-title">My Students</h2>
                        ${students.length > 0 ? `
                        <div class="card">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Student Name</th>
                                        <th>Email</th>
                                        <th>Course</th>
                                        <th>Registered On</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${students.map(s => `
                                        <tr>
                                            <td><strong>${s.name}</strong></td>
                                            <td>${s.email}</td>
                                            <td>${s.course}</td>
                                            <td>${s.date}</td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>` : `
                        <div class="empty-state">
                            <span class="material-symbols-outlined">groups</span>
                            <p>No students enrolled in your courses yet.</p>
                        </div>
                        `}`;
                }

                setTimeout(() => {
                    contentArea.innerHTML = html;
                    contentArea.classList.remove('loading');
                }, 300);
            });
        });
    </script>
</body>

</html>