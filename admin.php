<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['role'] !== 'admin') {
    header("Location: login.html");
    exit;
}
$page = $_GET['page'] ?? 'dashboard';
require "db.php";

$inquiry_count = $conn->query("SELECT COUNT(*) as count FROM inquiries")->fetch_assoc()['count'];

$student_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'student'")->fetch_assoc()['count'];

$course_count = $conn->query("SELECT COUNT(*) as count FROM courses")->fetch_assoc()['count'];

if ($page == 'students') {
    $action = $_GET['action'] ?? 'view';
    $edit_student = null;
    if ($action == 'edit' && isset($_GET['id'])) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ? AND role = 'student'");
        $stmt->bind_param("i", $_GET['id']);
        $stmt->execute();
        $edit_student = $stmt->get_result()->fetch_assoc();
    } elseif ($action == 'delete' && isset($_GET['id'])) {
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ? AND role = 'student'");
        $stmt->bind_param("i", $_GET['id']);
        $stmt->execute();
        header("Location: admin.php?page=students");
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $full_name = $_POST['full_name'];
        $email = $_POST['email'];
        if (isset($_POST['user_id'])) {
            // update
            $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ? WHERE user_id = ? AND role = 'student'");
            $stmt->bind_param("ssi", $full_name, $email, $_POST['user_id']);
            $stmt->execute();
        } else {
            // insert
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'student')");
            $stmt->bind_param("sss", $full_name, $email, $password);
            $stmt->execute();
        }
        header("Location: admin.php?page=students");
        exit;
    }
    // fetch all students
    $students = $conn->query("SELECT u.user_id, u.full_name, u.email, u.created_at, GROUP_CONCAT(c.name SEPARATOR ', ') as enrolled_courses FROM users u LEFT JOIN registrations r ON u.user_id = r.student_id AND r.status = 'approved' LEFT JOIN courses c ON r.course_id = c.course_id WHERE u.role = 'student' GROUP BY u.user_id ORDER BY u.created_at DESC");
} elseif ($page == 'instructors') {
    $action = $_GET['action'] ?? 'view';
    $edit_instructor = null;
    if ($action == 'edit' && isset($_GET['id'])) {
        $stmt = $conn->prepare("SELECT u.*, i.expertise, i.bio FROM users u JOIN instructors i ON u.user_id = i.user_id WHERE u.user_id = ? AND u.role = 'instructor'");
        $stmt->bind_param("i", $_GET['id']);
        $stmt->execute();
        $edit_instructor = $stmt->get_result()->fetch_assoc();
    } elseif ($action == 'delete' && isset($_GET['id'])) {
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ? AND role = 'instructor'");
        $stmt->bind_param("i", $_GET['id']);
        $stmt->execute();
        header("Location: admin.php?page=instructors");
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $full_name = $_POST['full_name'];
        $email = $_POST['email'];
        $expertise = $_POST['expertise'];
        $bio = $_POST['bio'];
        if (isset($_POST['user_id'])) {
            // update
            $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ? WHERE user_id = ? AND role = 'instructor'");
            $stmt->bind_param("ssi", $full_name, $email, $_POST['user_id']);
            $stmt->execute();
            $stmt = $conn->prepare("UPDATE instructors SET expertise = ?, bio = ? WHERE user_id = ?");
            $stmt->bind_param("ssi", $expertise, $bio, $_POST['user_id']);
            $stmt->execute();
        } else {
            // insert
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'instructor')");
            $stmt->bind_param("sss", $full_name, $email, $password);
            $stmt->execute();
            $user_id = $conn->insert_id;
            $stmt = $conn->prepare("INSERT INTO instructors (user_id, expertise, bio) VALUES (?, ?, ?)");
            $stmt->bind_param("iss", $user_id, $expertise, $bio);
            $stmt->execute();
        }
        header("Location: admin.php?page=instructors");
        exit;
    }
    // fetch all instructors
    $instructors = $conn->query("SELECT u.user_id, u.full_name, u.email, i.expertise, i.bio FROM users u JOIN instructors i ON u.user_id = i.user_id WHERE u.role = 'instructor' ORDER BY u.created_at DESC");
} elseif ($page == 'courses') {
    $action = $_GET['action'] ?? 'view';
    $edit_course = null;
    $all_instructors = [];
    $result = $conn->query("SELECT i.instructor_id, u.full_name FROM instructors i JOIN users u ON i.user_id = u.user_id");
    while ($row = $result->fetch_assoc()) {
        $all_instructors[] = $row;
    }
    if ($action == 'edit' && isset($_GET['id'])) {
        $stmt = $conn->prepare("SELECT * FROM courses WHERE course_id = ?");
        $stmt->bind_param("i", $_GET['id']);
        $stmt->execute();
        $edit_course = $stmt->get_result()->fetch_assoc();
        // get assigned instructors
        $assigned = $conn->query("SELECT instructor_id FROM course_instructors WHERE course_id = " . $_GET['id']);
        $assigned_ids = [];
        while ($row = $assigned->fetch_assoc()) {
            $assigned_ids[] = $row['instructor_id'];
        }
    } elseif ($action == 'delete' && isset($_GET['id'])) {
        $stmt = $conn->prepare("DELETE FROM courses WHERE course_id = ?");
        $stmt->bind_param("i", $_GET['id']);
        $stmt->execute();
        header("Location: admin.php?page=courses");
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $name = $_POST['name'];
        $category = $_POST['category'];
        $mode = $_POST['mode'];
        $duration_weeks = $_POST['duration_weeks'];
        $fee = $_POST['fee'];
        $description = $_POST['description'];
        $branch = $_POST['branch'];
        $instructors = $_POST['instructors'] ?? [];
        if (isset($_POST['course_id'])) {
            // update
            $stmt = $conn->prepare("UPDATE courses SET name = ?, category = ?, mode = ?, duration_weeks = ?, fee = ?, description = ?, branch = ? WHERE course_id = ?");
            $stmt->bind_param("sssidssi", $name, $category, $mode, $duration_weeks, $fee, $description, $branch, $_POST['course_id']);
            $stmt->execute();
            // update assignments
            $conn->query("DELETE FROM course_instructors WHERE course_id = " . $_POST['course_id']);
            foreach ($instructors as $inst_id) {
                $stmt = $conn->prepare("INSERT INTO course_instructors (course_id, instructor_id) VALUES (?, ?)");
                $stmt->bind_param("ii", $_POST['course_id'], $inst_id);
                $stmt->execute();
            }
        } else {
            // insert
            $stmt = $conn->prepare("INSERT INTO courses (name, category, mode, duration_weeks, fee, description, branch) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssidss", $name, $category, $mode, $duration_weeks, $fee, $description, $branch);
            $stmt->execute();
            $course_id = $conn->insert_id;
            foreach ($instructors as $inst_id) {
                $stmt = $conn->prepare("INSERT INTO course_instructors (course_id, instructor_id) VALUES (?, ?)");
                $stmt->bind_param("ii", $course_id, $inst_id);
                $stmt->execute();
            }
        }
        header("Location: admin.php?page=courses");
        exit;
    }
    // fetch all courses with instructors
    $courses = $conn->query("SELECT c.*, GROUP_CONCAT(u.full_name SEPARATOR ', ') as instructors FROM courses c LEFT JOIN course_instructors ci ON c.course_id = ci.course_id LEFT JOIN instructors i ON ci.instructor_id = i.instructor_id LEFT JOIN users u ON i.user_id = u.user_id GROUP BY c.course_id ORDER BY c.created_at DESC");
} elseif ($page == 'registrations') {
    if (isset($_GET['action']) && isset($_GET['id'])) {
        $action = $_GET['action'];
        $registration_id = $_GET['id'];
        if ($action == 'approve') {
            $stmt = $conn->prepare("UPDATE registrations SET status = 'approved' WHERE registration_id = ?");
            $stmt->bind_param("i", $registration_id);
            $stmt->execute();
        } elseif ($action == 'reject') {
            $stmt = $conn->prepare("UPDATE registrations SET status = 'rejected' WHERE registration_id = ?");
            $stmt->bind_param("i", $registration_id);
            $stmt->execute();
        }
        header("Location: admin.php?page=registrations");
        exit;
    }
    $registrations = $conn->query("SELECT r.registration_id, r.status, r.registration_date, u.full_name as student_name, u.email as student_email, c.name as course_name FROM registrations r JOIN users u ON r.student_id = u.user_id JOIN courses c ON r.course_id = c.course_id ORDER BY r.registration_date DESC");
} elseif ($page == 'inquiries') {
    if (isset($_GET['delete']) && isset($_GET['id'])) {
        $stmt = $conn->prepare("DELETE FROM inquiries WHERE inquiry_id = ?");
        $stmt->bind_param("i", $_GET['id']);
        $stmt->execute();
        header("Location: admin.php?page=inquiries");
        exit;
    }
    $inquiries = $conn->query("SELECT * FROM inquiries ORDER BY submitted_at DESC");
}

$dashboard_courses = $conn->query("SELECT c.name, GROUP_CONCAT(u.full_name SEPARATOR ', ') as instructors, COUNT(r.registration_id) as student_count FROM courses c LEFT JOIN course_instructors ci ON c.course_id = ci.course_id LEFT JOIN instructors i ON ci.instructor_id = i.instructor_id LEFT JOIN users u ON i.user_id = u.user_id LEFT JOIN registrations r ON c.course_id = r.course_id AND r.status = 'approved' GROUP BY c.course_id ORDER BY c.created_at DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SkillPro Admin Dashboard</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@100..900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="./styles/admin.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="logo-box" style="background-image: url('https://lh3.googleusercontent.com/aida-public/AB6AXuCuJSbgN4aP6ewWoOqYqmV-qDKeA8OcexghGhdyQ7jEoDzhl1L42VaDTORslBkSWATaOxZkeXFySw4ro33Eh-u2Zx7PpO93NQ9ovDAmZQA9hGpCHBwfQi6m44SwfOaLPRLNhO4y22HQBwQK9CCBwQK-_3WYe9cReQ3b6ExaNK6W5QKQP4IP8osAh5LSUjGccygClrmLmghu41NjjIdiQiSL0tjWeuxcnHuaNas4a0kMrOpunMbLHCbEI2JIxan_py6TocME6lJDBNc');"></div>
                <div class="logo-text">
                    <h1>SkillPro</h1>
                    <p>Admin Portal</p>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <a href="admin.php?page=dashboard" class="nav-item <?php echo $page == 'dashboard' ? 'active' : ''; ?>">
                    <span class="material-symbols-outlined">dashboard</span>
                    <span>Dashboard</span>
                </a>
                <a href="admin.php?page=courses" class="nav-item <?php echo $page == 'courses' ? 'active' : ''; ?>">
                    <span class="material-symbols-outlined">school</span>
                    <span>Courses</span>
                </a>
                <a href="admin.php?page=instructors" class="nav-item <?php echo $page == 'instructors' ? 'active' : ''; ?>">
                    <span class="material-symbols-outlined">supervisor_account</span>
                    <span>Instructors</span>
                </a>
                <a href="admin.php?page=students" class="nav-item <?php echo $page == 'students' ? 'active' : ''; ?>">
                    <span class="material-symbols-outlined">group</span>
                    <span>Students</span>
                </a>
                <a href="admin.php?page=registrations" class="nav-item <?php echo $page == 'registrations' ? 'active' : ''; ?>">
                    <span class="material-symbols-outlined">assignment</span>
                    <span>Registrations</span>
                </a>
                <a href="admin.php?page=inquiries" class="nav-item <?php echo $page == 'inquiries' ? 'active' : ''; ?>">
                    <span class="material-symbols-outlined">chat</span>
                    <span>Inquiries</span>
                    <span class="badge"><?php echo $inquiry_count; ?></span>
                </a>
            </nav>

            <!-- <div class="sidebar-footer">
                <div class="nav-item">
                    <span class="material-symbols-outlined">settings</span>
                    <span>Settings</span>
                </div>
            </div> -->
        </aside>

        <main class="main-content">
            <header class="top-nav">
                <div class="nav-left">
                    <h2>Dashboard Overview</h2>
                </div>
                
                <div class="nav-right">
                    <div class="user-actions">
                        <button class="icon-btn">
                            <span class="material-symbols-outlined">notifications</span>
                            <span class="dot"></span>
                        </button>
                        <div class="divider"></div>
                        <div class="profile-chip">
                            <div class="profile-info">
                                <p class="user-name"><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
                                <p class="user-role"><?php echo htmlspecialchars(ucfirst($_SESSION['role'])); ?></p>
                            </div>
                            <div class="avatar" onclick="toggleDropdown()" style="background-image: url('https://lh3.googleusercontent.com/aida-public/AB6AXuCkFDD8mpH-vH5a9vhh9174Buy0kp5Z6rPcmsBSd38OknIQJ-uTsu7qWFLbMMe8WR0WfPbYgn59bgbfxLhiTdYCA0fuUo0OeqTKavm5ssaTyYsVV6YFLtzUEFwEiKz3W9GubkReWtLM5ydlgxbsrcEDKdq87OkexELrmj4-Mwez_gt6Z3bHNLSc09EEeL7yz3Q6H0Wvy05L3sP-lsQn-g7tOlpuvBu5GuDrguIS1rxSCVqNjxfGue5C16z86FIuzLqRayEBYViIEDE');"></div>
                        </div>
                        <div class="profile-dropdown" id="profileDropdown">
                            <div class="dropdown-item"><strong>Name:</strong> <?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
                            <div class="dropdown-item"><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['email']); ?></div>
                            <div class="dropdown-item"><strong>Role:</strong> <?php echo htmlspecialchars(ucfirst($_SESSION['role'])); ?></div>
                            <a href="logout.php" class="dropdown-item logout-btn">Logout</a>
                        </div>
                    </div>
                </div>
            </header>

            <div class="scroll-container">
                <div class="content-layout">
                    <?php if ($page == 'dashboard') { ?>
                    <section class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-header">
                                <div class="stat-icon green"><span class="material-symbols-outlined">school</span></div>
                                <span class="trend up">+12%</span>
                            </div>
                            <p class="stat-label">Total Students</p>
                            <p class="stat-value"><?php echo $student_count; ?></p>
                        </div>
                        <div class="stat-card">
                            <div class="stat-header">
                                <div class="stat-icon blue"><span class="material-symbols-outlined">book</span></div>
                                <span class="trend up">+5%</span>
                            </div>
                            <p class="stat-label">Active Courses</p>
                            <p class="stat-value"><?php echo $course_count; ?></p>
                        </div>
                        <div class="stat-card">
                            <div class="stat-header">
                                <div class="stat-icon orange"><span class="material-symbols-outlined">pending_actions</span></div>
                                <span class="trend up">+2%</span>
                            </div>
                            <p class="stat-label">Pending Inquiries</p>
                            <p class="stat-value"><?php echo $inquiry_count; ?></p>
                        </div>
                        <!-- <div class="stat-card">
                            <div class="stat-header">
                                <div class="stat-icon purple"><span class="material-symbols-outlined">event</span></div>
                                <span class="trend">0%</span>
                            </div>
                            <p class="stat-label">Upcoming Events</p>
                            <p class="stat-value">6</p>
                        </div> -->
                    </section>

                    <section class="quick-actions">
                        <h3><span class="material-symbols-outlined">bolt</span> Quick Showcase</h3>
                    </section>

                    <div class="main-grid">
                        <div class="left-column">
                            <div class="card overflow-x">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Course Name</th>
                                            <th>Instructor</th>
                                            <th>Students</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($course = $dashboard_courses->fetch_assoc()) { ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($course['name']); ?></td>
                                            <td><?php echo htmlspecialchars($course['instructors'] ?: 'None'); ?></td>
                                            <td><?php echo $course['student_count']; ?>/40</td>
                                            <td><span class="status-badge green">Active</span></td>
                                        </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <aside class="right-column">
                            <div class="card">
                                <div class="card-header">
                                    <h3>Today's Schedule</h3>
                                    <span class="date-tag">Wed, Oct 24</span>
                                </div>
                                <div class="schedule-list">
                                    <div class="schedule-item active">
                                        <div class="time">09:00 <strong>AM</strong></div>
                                        <div class="details"><strong>Web Dev - Batch 4</strong><br><small>Lab 1</small></div>
                                    </div>
                                </div>
                            </div>
                        </aside>
                    </div>
                    <?php } elseif ($page == 'courses') { ?>
                    <div class="crud-container">
                        <div class="crud-header">
                            <h2>Manage Courses</h2>
                            <button class="primary-btn" onclick="showAddForm()">Add New Course</button>
                        </div>
                        <div class="card">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Category</th>
                                        <th>Mode</th>
                                        <th>Duration</th>
                                        <th>Fee</th>
                                        <th>Branch</th>
                                        <th>Instructors</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($course = $courses->fetch_assoc()) { ?>
                                    <tr>
                                        <td><?php echo $course['course_id']; ?></td>
                                        <td><?php echo htmlspecialchars($course['name']); ?></td>
                                        <td><?php echo htmlspecialchars($course['category']); ?></td>
                                        <td><?php echo htmlspecialchars($course['mode']); ?></td>
                                        <td><?php echo $course['duration_weeks']; ?> weeks</td>
                                        <td><?php echo number_format($course['fee'], 2); ?></td>
                                        <td><?php echo htmlspecialchars($course['branch']); ?></td>
                                        <td><?php echo htmlspecialchars($course['instructors'] ?: 'None'); ?></td>
                                        <td>
                                            <div class="actions">
                                                <a href="admin.php?page=courses&action=edit&id=<?php echo $course['course_id']; ?>" class="primary-btn">Edit</a>
                                                <a href="admin.php?page=courses&action=delete&id=<?php echo $course['course_id']; ?>" class="primary-btn" onclick="return confirm('Delete this course?')">Delete</a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                        <div id="addForm" class="crud-form" style="<?php echo $action == 'edit' ? 'display: block;' : 'display: none;'; ?>">
                            <h3><?php echo $action == 'edit' ? 'Edit Course' : 'Add Course'; ?></h3>
                            <form method="POST">
                                <?php if ($edit_course) { ?>
                                <input type="hidden" name="course_id" value="<?php echo $edit_course['course_id']; ?>">
                                <?php } ?>
                                <input type="text" name="name" placeholder="Course Name" value="<?php echo $edit_course ? htmlspecialchars($edit_course['name']) : ''; ?>" required>
                                <input type="text" name="category" placeholder="Category" value="<?php echo $edit_course ? htmlspecialchars($edit_course['category']) : ''; ?>" required>
                                <select name="mode" required>
                                    <option value="">Select Mode</option>
                                    <option value="Online" <?php echo $edit_course && $edit_course['mode'] == 'Online' ? 'selected' : ''; ?>>Online</option>
                                    <option value="On-site" <?php echo $edit_course && $edit_course['mode'] == 'On-site' ? 'selected' : ''; ?>>On-site</option>
                                </select>
                                <input type="number" name="duration_weeks" placeholder="Duration (weeks)" value="<?php echo $edit_course ? $edit_course['duration_weeks'] : ''; ?>" required>
                                <input type="number" step="0.01" name="fee" placeholder="Fee" value="<?php echo $edit_course ? $edit_course['fee'] : ''; ?>" required>
                                <textarea name="description" placeholder="Description"><?php echo $edit_course ? htmlspecialchars($edit_course['description']) : ''; ?></textarea>
                                <select name="branch" required>
                                    <option value="">Select Branch</option>
                                    <option value="Colombo" <?php echo $edit_course && $edit_course['branch'] == 'Colombo' ? 'selected' : ''; ?>>Colombo</option>
                                    <option value="Kandy" <?php echo $edit_course && $edit_course['branch'] == 'Kandy' ? 'selected' : ''; ?>>Kandy</option>
                                    <option value="Matara" <?php echo $edit_course && $edit_course['branch'] == 'Matara' ? 'selected' : ''; ?>>Matara</option>
                                </select>
                                <div class="instructor-checkboxes">
                                    <label><strong>Select Instructors:</strong></label>
                                    <?php foreach ($all_instructors as $inst) { ?>
                                    <label><input type="checkbox" name="instructors[]" value="<?php echo $inst['instructor_id']; ?>" <?php echo in_array($inst['instructor_id'], $assigned_ids ?? []) ? 'checked' : ''; ?>> <?php echo htmlspecialchars($inst['full_name']); ?></label>
                                    <?php } ?>
                                </div>
                                <button type="submit" class="primary-btn"><?php echo $action == 'edit' ? 'Update' : 'Save'; ?></button>
                                <button type="button" onclick="hideAddForm()">Cancel</button>
                            </form>
                        </div>
                    </div>
                    <?php } elseif ($page == 'instructors') { ?>
                    <div class="crud-container">
                        <div class="crud-header">
                            <h2>Manage Instructors</h2>
                            <button class="primary-btn" onclick="showAddForm()">Add New Instructor</button>
                        </div>
                        <div class="card">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Expertise</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($instructor = $instructors->fetch_assoc()) { ?>
                                    <tr>
                                        <td><?php echo $instructor['user_id']; ?></td>
                                        <td><?php echo htmlspecialchars($instructor['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($instructor['email']); ?></td>
                                        <td><?php echo htmlspecialchars($instructor['expertise']); ?></td>
                                        <td>
                                            <a href="admin.php?page=instructors&action=edit&id=<?php echo $instructor['user_id']; ?>" class="primary-btn">Edit</a>
                                            <a href="admin.php?page=instructors&action=delete&id=<?php echo $instructor['user_id']; ?>" class="primary-btn" onclick="return confirm('Delete this instructor?')">Delete</a>
                                        </td>
                                    </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                        <div id="addForm" class="crud-form" style="<?php echo $action == 'edit' ? 'display: block;' : 'display: none;'; ?>">
                            <h3><?php echo $action == 'edit' ? 'Edit Instructor' : 'Add Instructor'; ?></h3>
                            <form method="POST">
                                <?php if ($edit_instructor) { ?>
                                <input type="hidden" name="user_id" value="<?php echo $edit_instructor['user_id']; ?>">
                                <?php } ?>
                                <input type="text" name="full_name" placeholder="Full Name" value="<?php echo $edit_instructor ? htmlspecialchars($edit_instructor['full_name']) : ''; ?>" required>
                                <input type="email" name="email" placeholder="Email" value="<?php echo $edit_instructor ? htmlspecialchars($edit_instructor['email']) : ''; ?>" required>
                                <?php if (!$edit_instructor) { ?>
                                <input type="password" name="password" placeholder="Password" required>
                                <?php } ?>
                                <input type="text" name="expertise" placeholder="Expertise" value="<?php echo $edit_instructor ? htmlspecialchars($edit_instructor['expertise']) : ''; ?>">
                                <textarea name="bio" placeholder="Bio"><?php echo $edit_instructor ? htmlspecialchars($edit_instructor['bio']) : ''; ?></textarea>
                                <button type="submit" class="primary-btn"><?php echo $action == 'edit' ? 'Update' : 'Save'; ?></button>
                                <button type="button" onclick="hideAddForm()">Cancel</button>
                            </form>
                        </div>
                    </div>
                    <?php } elseif ($page == 'registrations') { ?>
                    <div class="crud-container">
                        <div class="crud-header">
                            <h2>Course Registrations</h2>
                        </div>
                        <div class="card">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Student</th>
                                        <th>Email</th>
                                        <th>Course</th>
                                        <th>Status</th>
                                        <th>Registered At</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($registration = $registrations->fetch_assoc()) { ?>
                                    <tr>
                                        <td><?php echo $registration['registration_id']; ?></td>
                                        <td><?php echo htmlspecialchars($registration['student_name']); ?></td>
                                        <td><?php echo htmlspecialchars($registration['student_email']); ?></td>
                                        <td><?php echo htmlspecialchars($registration['course_name']); ?></td>
                                        <td><span class="status-<?php echo $registration['status']; ?>"><?php echo ucfirst($registration['status']); ?></span></td>
                                        <td><?php echo date('Y-m-d H:i', strtotime($registration['registration_date'])); ?></td>
                                        <td>
                                            <?php if ($registration['status'] == 'pending') { ?>
                                            <div class="actions">
                                                <a href="admin.php?page=registrations&action=approve&id=<?php echo $registration['registration_id']; ?>" class="primary-btn">Approve</a>
                                                <a href="admin.php?page=registrations&action=reject&id=<?php echo $registration['registration_id']; ?>" class="primary-btn" onclick="return confirm('Reject this registration?')">Reject</a>
                                            </div>
                                            <?php } ?>
                                        </td>
                                    </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php } elseif ($page == 'inquiries') { ?>
                    <div class="crud-container">
                        <div class="crud-header">
                            <h2>Pending Inquiries</h2>
                        </div>
                        <div class="card">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Message</th>
                                        <th>Submitted At</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($inquiry = $inquiries->fetch_assoc()) { ?>
                                    <tr>
                                        <td><?php echo $inquiry['inquiry_id']; ?></td>
                                        <td><?php echo htmlspecialchars($inquiry['name']); ?></td>
                                        <td><?php echo htmlspecialchars($inquiry['email']); ?></td>
                                        <td><?php echo htmlspecialchars(substr($inquiry['message'], 0, 100)) . (strlen($inquiry['message']) > 100 ? '...' : ''); ?></td>
                                        <td><?php echo date('Y-m-d H:i', strtotime($inquiry['submitted_at'])); ?></td>
                                        <td>
                                            <div class="actions">
                                                <a href="admin.php?page=inquiries&delete=1&id=<?php echo $inquiry['inquiry_id']; ?>" class="primary-btn" onclick="return confirm('Mark as complete and delete?')">Mark Complete</a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php } elseif ($page == 'students') { ?>
                    <div class="crud-container">
                        <div class="crud-header">
                            <h2>Manage Students</h2>
                            <button class="primary-btn" onclick="showAddForm()">Add New Student</button>
                        </div>
                        <div class="card">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Enrolled Courses</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($student = $students->fetch_assoc()) { ?>
                                    <tr>
                                        <td><?php echo $student['user_id']; ?></td>
                                        <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($student['email']); ?></td>
                                        <td><?php echo htmlspecialchars($student['enrolled_courses'] ?: 'None'); ?></td>
                                        <td>
                                            <div class="actions">
                                                <a href="admin.php?page=students&action=edit&id=<?php echo $student['user_id']; ?>" class="primary-btn">Edit</a>
                                                <a href="admin.php?page=students&action=delete&id=<?php echo $student['user_id']; ?>" class="primary-btn" onclick="return confirm('Delete this student?')">Delete</a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                        <div id="addForm" class="crud-form" style="<?php echo $action == 'edit' ? 'display: block;' : 'display: none;'; ?>">
                            <h3><?php echo $action == 'edit' ? 'Edit Student' : 'Add Student'; ?></h3>
                            <form method="POST">
                                <?php if ($edit_student) { ?>
                                <input type="hidden" name="user_id" value="<?php echo $edit_student['user_id']; ?>">
                                <?php } ?>
                                <input type="text" name="full_name" placeholder="Full Name" value="<?php echo $edit_student ? htmlspecialchars($edit_student['full_name']) : ''; ?>" required>
                                <input type="email" name="email" placeholder="Email" value="<?php echo $edit_student ? htmlspecialchars($edit_student['email']) : ''; ?>" required>
                                <?php if (!$edit_student) { ?>
                                <input type="password" name="password" placeholder="Password" required>
                                <?php } ?>
                                <select multiple>
                                    <option>Select Courses</option>
                                </select>
                                <button type="submit" class="primary-btn"><?php echo $action == 'edit' ? 'Update' : 'Save'; ?></button>
                                <button type="button" onclick="hideAddForm()">Cancel</button>
                            </form>
                        </div>
                    </div>
                    <?php } ?>
                </div>
            </div>
        </main>
    </div>
</body>
<script>
function toggleDropdown() {
    var dropdown = document.getElementById('profileDropdown');
    dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
}

function showAddForm() {
    document.getElementById('addForm').style.display = 'block';
}

function hideAddForm() {
    document.getElementById('addForm').style.display = 'none';
}
</script>
</html>