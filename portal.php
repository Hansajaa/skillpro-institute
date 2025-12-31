<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['role'] !== 'student') {
    header("Location: login.html");
    exit;
}

require "db.php";

$student_id = $_SESSION['user_id'];
$student_name = $_SESSION['full_name'];
$student_email = $_SESSION['email']; // Must be set during login

// Fetch approved courses
$approved_stmt = $conn->prepare("SELECT c.name, c.category, r.registration_date 
                                FROM registrations r 
                                JOIN courses c ON r.course_id = c.course_id 
                                WHERE r.student_id = ? AND r.status = 'approved'");
$approved_stmt->bind_param("i", $student_id);
$approved_stmt->execute();
$approved_result = $approved_stmt->get_result();

// Fetch all registrations
$all_stmt = $conn->prepare("SELECT c.name, c.category, r.registration_date, r.status 
                           FROM registrations r 
                           JOIN courses c ON r.course_id = c.course_id 
                           WHERE r.student_id = ? 
                           ORDER BY r.registration_date DESC");
$all_stmt->bind_param("i", $student_id);
$all_stmt->execute();
$all_result = $all_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Portal - SkillPro</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@100..900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght@100..700&display=swap" rel="stylesheet">

    <!-- Using the matching portal.css -->
    <link rel="stylesheet" href="./styles/portal.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="logo-text">
                    <h1>SkillPro</h1>
                    <p>Student Portal</p>
                </div>
            </div>
            <nav class="sidebar-nav">
                <a href="#" class="nav-item active" data-page="dashboard">
                    <span class="material-symbols-outlined">dashboard</span>
                    <span>Dashboard</span>
                </a>
                <a href="#" class="nav-item" data-page="my-courses">
                    <span class="material-symbols-outlined">school</span>
                    <span>My Courses</span>
                </a>
                <a href="#" class="nav-item" data-page="schedule">
                    <span class="material-symbols-outlined">calendar_month</span>
                    <span>My Schedule</span>
                </a>
                <a href="#" class="nav-item" data-page="profile">
                    <span class="material-symbols-outlined">person</span>
                    <span>Profile</span>
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="top-nav">
                <div class="nav-left">
                    <h2 id="page-title">Dashboard</h2>
                </div>
                <div class="nav-right">
                    <div class="user-actions">
                        <div class="profile-chip">
                            <div class="profile-info">
                                <p class="user-name"><?php echo htmlspecialchars($student_name); ?></p>
                                <p class="user-role"><?php echo htmlspecialchars($student_email); ?></p>
                            </div>
                            <!-- Same avatar as admin dashboard -->
                            <div class="avatar" style="background-image: url('https://lh3.googleusercontent.com/aida-public/AB6AXuCkFDD8mpH-vH5a9vhh9174Buy0kp5Z6rPcmsBSd38OknIQJ-uTsu7qWFLbMMe8WR0WfPbYgn59bgbfxLhiTdYCA0fuUo0OeqTKavm5ssaTyYsVV6YFLtzUEFwEiKz3W9GubkReWtLM5ydlgxbsrcEDKdq87OkexELrmj4-Mwez_gt6Z3bHNLSc09EEeL7yz3Q6H0Wvy05L3sP-lsQn-g7tOlpuvBu5GuDrguIS1rxSCVqNjxfGue5C16z86FIuzLqRayEBYViIEDE');"></div>
                        </div>
                        <a href="logout.php" class="logout-btn">
                            <span class="material-symbols-outlined">logout</span>
                        </a>
                    </div>
                </div>
            </header>

            <div class="scroll-container">
                <div class="content-layout" id="content-area">
                    <!-- Default: Dashboard -->
                    <h2 class="section-title">My Active Courses</h2>
                    <?php if ($approved_result->num_rows > 0): ?>
                        <div class="course-grid">
                            <?php 
                            $approved_result->data_seek(0);
                            while($row = $approved_result->fetch_assoc()): 
                            ?>
                                <div class="course-card">
                                    <div class="course-header">
                                        <div class="course-icon">
                                            <span class="material-symbols-outlined">play_circle</span>
                                        </div>
                                        <span class="status-badge approved">Approved</span>
                                    </div>
                                    <div class="course-body">
                                        <h3 class="course-name"><?php echo htmlspecialchars($row['name']); ?></h3>
                                        <p class="course-category"><?php echo htmlspecialchars($row['category']); ?></p>
                                        <a href="#" class="continue-link">Continue Learning →</a>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <span class="material-symbols-outlined">school</span>
                            <p>No approved courses yet.<br>Check "My Courses" for pending registrations.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Data for dynamic loading
        const dashboardCourses = [
            <?php 
            $approved_result->data_seek(0);
            while($row = $approved_result->fetch_assoc()): 
            ?>
            {
                name: "<?php echo addslashes(htmlspecialchars($row['name'])); ?>",
                category: "<?php echo addslashes(htmlspecialchars($row['category'])); ?>"
            },
            <?php endwhile; ?>
        ];

        const allRegistrations = [
            <?php 
            while($row = $all_result->fetch_assoc()): 
            ?>
            {
                name: "<?php echo addslashes(htmlspecialchars($row['name'])); ?>",
                category: "<?php echo addslashes(htmlspecialchars($row['category'])); ?>",
                date: "<?php echo date('M d, Y', strtotime($row['registration_date'])); ?>",
                status: "<?php echo $row['status']; ?>"
            },
            <?php endwhile; ?>
        ];

        const studentName = "<?php echo addslashes(htmlspecialchars($student_name)); ?>";
        const studentEmail = "<?php echo addslashes(htmlspecialchars($student_email)); ?>";

        // Navigation
        document.querySelectorAll('.nav-item').forEach(item => {
            item.addEventListener('click', function(e) {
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
                    html = `<h2 class="section-title">My Active Courses</h2>`;
                    if (dashboardCourses.length > 0) {
                        html += `<div class="course-grid">`;
                        dashboardCourses.forEach(course => {
                            html += `
                                <div class="course-card">
                                    <div class="course-header">
                                        <div class="course-icon">
                                            <span class="material-symbols-outlined">play_circle</span>
                                        </div>
                                        <span class="status-badge approved">Approved</span>
                                    </div>
                                    <div class="course-body">
                                        <h3 class="course-name">${course.name}</h3>
                                        <p class="course-category">${course.category}</p>
                                        <a href="#" class="continue-link">Continue Learning →</a>
                                    </div>
                                </div>`;
                        });
                        html += `</div>`;
                    } else {
                        html += `
                            <div class="empty-state">
                                <span class="material-symbols-outlined">school</span>
                                <p>No approved courses yet.<br>Check "My Courses" for pending registrations.</p>
                            </div>`;
                    }

                } else if (page === 'my-courses') {
                    html = `<h2 class="section-title">All Course Registrations</h2>`;
                    if (allRegistrations.length > 0) {
                        html += `<div class="card"><table class="data-table">
                            <thead><tr>
                                <th>Course Name</th>
                                <th>Category</th>
                                <th>Registered On</th>
                                <th>Status</th>
                            </tr></thead>
                            <tbody>`;
                        allRegistrations.forEach(reg => {
                            const statusClass = reg.status;
                            const statusText = reg.status.charAt(0).toUpperCase() + reg.status.slice(1);
                            html += `<tr>
                                <td class="course-name-cell">${reg.name}</td>
                                <td>${reg.category}</td>
                                <td>${reg.date}</td>
                                <td><span class="status-badge ${statusClass}">${statusText}</span></td>
                            </tr>`;
                        });
                        html += `</tbody></table></div>`;
                    } else {
                        html += `<div class="empty-state"><p>You have not registered for any courses yet.</p></div>`;
                    }

                } else if (page === 'schedule') {
                    html = `<h2 class="section-title">My Class Schedule</h2>
                        <div class="card empty-state-card">
                            <span class="material-symbols-outlined">event_note</span>
                            <p>Your personalized timetable will appear here once courses are approved and scheduled.</p>
                        </div>`;

                } else if (page === 'profile') {
                    html = `<h2 class="section-title">My Profile</h2>
                        <div class="card profile-card">
                            <div class="profile-info-flex">
                                <div class="profile-avatar" style="background-image: url('https://lh3.googleusercontent.com/aida-public/AB6AXuCkFDD8mpH-vH5a9vhh9174Buy0kp5Z6rPcmsBSd38OknIQJ-uTsu7qWFLbMMe8WR0WfPbYgn59bgbfxLhiTdYCA0fuUo0OeqTKavm5ssaTyYsVV6YFLtzUEFwEiKz3W9GubkReWtLM5ydlgxbsrcEDKdq87OkexELrmj4-Mwez_gt6Z3bHNLSc09EEeL7yz3Q6H0Wvy05L3sP-lsQn-g7tOlpuvBu5GuDrguIS1rxSCVqNjxfGue5C16z86FIuzLqRayEBYViIEDE');"></div>
                                <div class="profile-details">
                                    <h3>${studentName}</h3>
                                    <p class="role">Full-time Student</p>
                                    <p class="user-email"><strong>Email:</strong> ${studentEmail}</p>
                                    <button class="primary-btn">Edit Profile</button>
                                </div>
                            </div>
                        </div>`;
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