<!DOCTYPE html>

<html lang="en">
<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'student') {
    header("Location: login.html");
    exit;
}

require "db.php";

$course_id = $_GET['course_id'] ?? null;
if (!$course_id) {
    header("Location: courses.php");
    exit;
}

$course = $conn->prepare("SELECT c.* FROM courses c WHERE c.course_id = ?");
$course->bind_param("i", $course_id);
$course->execute();
$result = $course->get_result();
if ($result->num_rows === 0) {
    header("Location: courses.php");
    exit;
}
$course = $result->fetch_assoc();

// Fetch instructors
$instructors_query = $conn->prepare("SELECT u.full_name, i.bio, i.expertise FROM course_instructors ci JOIN instructors i ON ci.instructor_id = i.instructor_id JOIN users u ON i.user_id = u.user_id WHERE ci.course_id = ?");
$instructors_query->bind_param("i", $course_id);
$instructors_query->execute();
$instructors_result = $instructors_query->get_result();

// Check if already registered
$student_id = $_SESSION['user_id'];
$registered = $conn->prepare("SELECT status FROM registrations WHERE student_id = ? AND course_id = ?");
$registered->bind_param("ii", $student_id, $course_id);
$registered->execute();
$reg_result = $registered->get_result();
$registration_status = null;
if ($reg_result->num_rows > 0) {
    $reg = $reg_result->fetch_assoc();
    $registration_status = $reg['status'];
}

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    if (!$registration_status) {
        $stmt = $conn->prepare("INSERT INTO registrations (student_id, course_id, status) VALUES (?, ?, 'pending')");
        $stmt->bind_param("ii", $student_id, $course_id);
        $stmt->execute();
        $registration_status = 'pending';
    }
}
?>

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Course Details Page - SkillPro Institute</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com" rel="preconnect" />
    <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect" />
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;500;600;700&amp;display=swap"
        rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght@400,FILL@0..1"
        rel="stylesheet" />
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#13ec5b",
                        "background-light": "#f8fcf9",
                        "background-dark": "#102216",
                    },
                    fontFamily: {
                        "display": ["Lexend", "sans-serif"]
                    },
                    borderRadius: { "DEFAULT": "0.25rem", "lg": "0.5rem", "xl": "0.75rem", "full": "9999px" },
                },
            },
        }
    </script>
    <style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            font-size: 20px;
        }
    </style>
</head>

<body class="font-display bg-background-light dark:bg-background-dark text-[#0d1b12] dark:text-gray-200">
    <div class="relative flex h-auto min-h-screen w-full flex-col group/design-root overflow-x-hidden">
        <header class="sticky top-0 z-50 bg-background-light/80 dark:bg-background-dark/80 backdrop-blur-sm">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div
                    class="flex items-center justify-between whitespace-nowrap border-b border-solid border-b-[#e7f3eb] dark:border-b-gray-700 py-3">
                    <div class="flex items-center gap-4 text-[#0d1b12] dark:text-white">
                        <div class="size-6 text-primary">
                            <svg fill="none" viewbox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
                                <path clip-rule="evenodd"
                                    d="M39.475 21.6262C40.358 21.4363 40.6863 21.5589 40.7581 21.5934C40.7876 21.655 40.8547 21.857 40.8082 22.3336C40.7408 23.0255 40.4502 24.0046 39.8572 25.2301C38.6799 27.6631 36.5085 30.6631 33.5858 33.5858C30.6631 36.5085 27.6632 38.6799 25.2301 39.8572C24.0046 40.4502 23.0255 40.7407 22.3336 40.8082C21.8571 40.8547 21.6551 40.7875 21.5934 40.7581C21.5589 40.6863 21.4363 40.358 21.6262 39.475C21.8562 38.4054 22.4689 36.9657 23.5038 35.2817C24.7575 33.2417 26.5497 30.9744 28.7621 28.762C30.9744 26.5497 33.2417 24.7574 35.2817 23.5037C36.9657 22.4689 38.4054 21.8562 39.475 21.6262ZM4.41189 29.2403L18.7597 43.5881C19.8813 44.7097 21.4027 44.9179 22.7217 44.7893C24.0585 44.659 25.5148 44.1631 26.9723 43.4579C29.9052 42.0387 33.2618 39.5667 36.4142 36.4142C39.5667 33.2618 42.0387 29.9052 43.4579 26.9723C44.1631 25.5148 44.659 24.0585 44.7893 22.7217C44.9179 21.4027 44.7097 19.8813 43.5881 18.7597L29.2403 4.41187C27.8527 3.02428 25.8765 3.02573 24.2861 3.36776C22.6081 3.72863 20.7334 4.58419 18.8396 5.74801C16.4978 7.18716 13.9881 9.18353 11.5858 11.5858C9.18354 13.988 7.18717 16.4978 5.74802 18.8396C4.58421 20.7334 3.72865 22.6081 3.36778 24.2861C3.02574 25.8765 3.02429 27.8527 4.41189 29.2403Z"
                                    fill="currentColor" fill-rule="evenodd"></path>
                            </svg>
                        </div>
                        <h2 class="text-[#0d1b12] dark:text-white text-lg font-bold leading-tight tracking-[-0.015em]">
                            SkillPro Institute</h2>
                    </div>
                    <div class="flex flex-1 justify-end gap-8">
                        <div class="hidden md:flex items-center gap-9">
                            <a class="text-[#0d1b12] dark:text-gray-300 dark:hover:text-white text-sm font-medium leading-normal"
                                href="courses.php">Courses</a>
                            <a class="text-[#0d1b12] dark:text-gray-300 dark:hover:text-white text-sm font-medium leading-normal"
                                href="about.html">About Us</a>
                            <a class="text-[#0d1b12] dark:text-gray-300 dark:hover:text-white text-sm font-medium leading-normal"
                                href="instructor.html">Instructors</a>
                            <a class="text-[#0d1b12] dark:text-gray-300 dark:hover:text-white text-sm font-medium leading-normal"
                                href="contact.php">Contact</a>
                        </div>
                        <div class="flex gap-2 items-center">
                            <span class="text-[#0d1b12] dark:text-white text-sm">👋 <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                            <a href="logout.php" class="bg-red-600 hover:bg-red-700 text-white text-sm font-medium px-3 py-1 rounded-md transition-colors">Logout</a>
                        </div>
                    </div>
                </div>
            </div>
        </header>
        <main class="flex-grow">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                <div class="flex flex-wrap gap-2 mb-6">
                    <a class="text-[#4c9a66] dark:text-primary/80 text-base font-medium leading-normal"
                        href="index.php">Home</a>
                    <span class="text-[#4c9a66] dark:text-primary/80 text-base font-medium leading-normal">/</span>
                    <a class="text-[#4c9a66] dark:text-primary/80 text-base font-medium leading-normal"
                        href="courses.php">Courses</a>
                    <span class="text-[#4c9a66] dark:text-primary/80 text-base font-medium leading-normal">/</span>
                    <span class="text-[#0d1b12] dark:text-white text-base font-medium leading-normal"><?php echo htmlspecialchars($course['name']); ?></span>
                </div>
                <div class="w-full">
                    <div class="bg-cover bg-center flex flex-col justify-end overflow-hidden rounded-lg min-h-[320px]"
                        data-alt="Abstract image representing modern web development concepts with code snippets and network lines"
                        style='background-image: linear-gradient(0deg, rgba(0, 0, 0, 0.5) 0%, rgba(0, 0, 0, 0) 40%), url("https://lh3.googleusercontent.com/aida-public/AB6AXuBux2c4uWKmv5vu6UNV0DZOx52knYUe-ZkEoosbzc4yi7nvlbHijq8Y5oq-TawGCMiKQpncP2zXRnaTEvkBi1C-MjY5NgBM1eo8F_PG4smh4s16y2w1FbYubxCDUu6ft4BFo7EXZrqqcEBHFfC-xblJJvLju9giUpmZLMEBV9XRVNOYisD57kpHWrnR4E5BCdo8Eb-Vytpvs9_xGicuY8ai772iL6gqlKdeNQv0_aes4kHJKLf6Hk7hZyF7FIywKSVln1ettqXQEIU");'>
                        <div class="p-8">
                            <h1 class="text-white tracking-tight text-4xl font-bold leading-tight"><?php echo htmlspecialchars($course['name']); ?></h1>
                        </div>
                    </div>
                </div>
                <div class="flex gap-3 p-3 flex-wrap pr-4 mt-4">
                    <div
                        class="flex h-8 shrink-0 items-center justify-center gap-x-2 rounded-lg bg-[#e7f3eb] dark:bg-gray-700 dark:text-gray-200 pl-4 pr-4">
                        <p class="text-[#0d1b12] dark:text-gray-200 text-sm font-medium leading-normal"><?php echo $course['duration_weeks']; ?> Weeks</p>
                    </div>
                    <div
                        class="flex h-8 shrink-0 items-center justify-center gap-x-2 rounded-lg bg-[#e7f3eb] dark:bg-gray-700 dark:text-gray-200 pl-4 pr-4">
                        <p class="text-[#0d1b12] dark:text-gray-200 text-sm font-medium leading-normal"><?php echo htmlspecialchars($course['branch']); ?></p>
                    </div>
                    <div
                        class="flex h-8 shrink-0 items-center justify-center gap-x-2 rounded-lg bg-[#e7f3eb] dark:bg-gray-700 dark:text-gray-200 pl-4 pr-4">
                        <p class="text-[#0d1b12] dark:text-gray-200 text-sm font-medium leading-normal">Certification
                            Included</p>
                    </div>
                </div>
                <div class="mt-8 grid grid-cols-1 lg:grid-cols-3 gap-12">
                    <div class="lg:col-span-2">
                        <div class="border-b border-[#cfe7d7] dark:border-gray-700">
                            <div class="flex px-4 gap-8">
                                <a id="tab-overview" class="tab-link flex flex-col items-center justify-center border-b-[3px] border-b-primary text-[#0d1b12] dark:text-white pb-[13px] pt-4 cursor-pointer"
                                    onclick="showTab('overview')">
                                    <p class="text-sm font-bold leading-normal tracking-[0.015em]">Overview</p>
                                </a>
                                <a id="tab-instructors" class="tab-link flex flex-col items-center justify-center border-b-[3px] border-b-transparent text-[#4c9a66] dark:text-gray-400 hover:text-[#0d1b12] dark:hover:text-white pb-[13px] pt-4 cursor-pointer"
                                    onclick="showTab('instructors')">
                                    <p class="text-sm font-bold leading-normal tracking-[0.015em]">Instructors</p>
                                </a>
                                <a id="tab-schedule" class="tab-link flex flex-col items-center justify-center border-b-[3px] border-b-transparent text-[#4c9a66] dark:text-gray-400 hover:text-[#0d1b12] dark:hover:text-white pb-[13px] pt-4 cursor-pointer"
                                    onclick="showTab('schedule')">
                                    <p class="text-sm font-bold leading-normal tracking-[0.015em]">Schedule &amp; Fees
                                    </p>
                                </a>
                            </div>
                        </div>
                        <div id="content-overview" class="tab-content py-8 space-y-6 text-[#0d1b12] dark:text-gray-300 leading-relaxed">
                            <h3 class="text-2xl font-bold text-[#0d1b12] dark:text-white">Course Overview</h3>
                            <p><?php echo htmlspecialchars($course['description']); ?></p>
                        </div>
                        <div id="content-instructors" class="tab-content py-8 space-y-6 text-[#0d1b12] dark:text-gray-300 leading-relaxed" style="display: none;">
                            <h3 class="text-2xl font-bold text-[#0d1b12] dark:text-white">Instructors</h3>
                            <?php if ($instructors_result->num_rows > 0): ?>
                                <div class="space-y-4">
                                    <?php while ($instructor = $instructors_result->fetch_assoc()): ?>
                                        <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                                            <h4 class="text-lg font-bold text-[#0d1b12] dark:text-white"><?php echo htmlspecialchars($instructor['full_name']); ?></h4>
                                            <?php if ($instructor['expertise']): ?>
                                                <p class="text-sm font-medium text-[#0d1b12] dark:text-white">Expertise: <?php echo htmlspecialchars($instructor['expertise']); ?></p>
                                            <?php endif; ?>
                                            <?php if ($instructor['bio']): ?>
                                                <p class="text-sm text-gray-600 dark:text-gray-300 mt-2"><?php echo htmlspecialchars($instructor['bio']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                <p>No instructors assigned yet.</p>
                            <?php endif; ?>
                        </div>
                        <div id="content-schedule" class="tab-content py-8 space-y-6 text-[#0d1b12] dark:text-gray-300 leading-relaxed" style="display: none;">
                            <h3 class="text-2xl font-bold text-[#0d1b12] dark:text-white">Schedule & Fees</h3>
                            <div class="space-y-4">
                                <div>
                                    <h4 class="text-xl font-bold text-[#0d1b12] dark:text-white">Schedule</h4>
                                    <p>Classes are held on Mondays and Wednesdays from 6:00 PM to 8:00 PM.</p>
                                    <p>Mode: <?php echo htmlspecialchars(ucfirst($course['mode'])); ?></p>
                                </div>
                                <div>
                                    <h4 class="text-xl font-bold text-[#0d1b12] dark:text-white">Fees</h4>
                                    <p>Full Course Fee: LKR <?php echo number_format($course['fee'], 0); ?></p>
                                    <p>Payment plans available. Contact admissions for details.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="lg:col-span-1">
                        <div class="sticky top-24">
                            <div
                                class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-6 border border-gray-200 dark:border-gray-700">
                                <p class="text-3xl font-bold text-[#0d1b12] dark:text-white">LKR <?php echo number_format($course['fee'], 0); ?></p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Full Course Fee</p>
                                <div class="mt-6 space-y-3 text-sm">
                                    <div class="flex items-center gap-3">
                                        <span class="material-symbols-outlined text-primary">schedule</span>
                                        <span class="font-medium text-[#0d1b12] dark:text-white">Schedule:</span>
                                        <span class="text-gray-600 dark:text-gray-300">Mon &amp; Wed, 6-8 PM</span>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <span class="material-symbols-outlined text-primary">language</span>
                                        <span class="font-medium text-[#0d1b12] dark:text-white">Mode:</span>
                                        <span class="text-gray-600 dark:text-gray-300"><?php echo htmlspecialchars(ucfirst($course['mode'])); ?></span>
                                    </div>
                                </div>
                                <div class="mt-8 space-y-3">
                                    <?php if (!$registration_status): ?>
                                    <form method="post">
                                        <button type="submit" name="register"
                                            class="w-full flex min-w-[84px] max-w-[480px] cursor-pointer items-center justify-center overflow-hidden rounded-lg h-12 px-4 bg-primary text-[#0d1b12] text-base font-bold leading-normal tracking-[0.015em] hover:opacity-90 transition-opacity">
                                            <span class="truncate">Register for Course</span>
                                        </button>
                                    </form>
                                    <?php else: ?>
                                    <p class="text-center text-lg font-bold text-[#0d1b12] dark:text-white">Registration Status: <?php echo ucfirst($registration_status); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="mt-6 text-center">
                                    <a class="text-sm text-[#4c9a66] dark:text-primary/90 hover:underline"
                                        href="#">Request a Callback</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
        <footer class="bg-[#e7f3eb] dark:bg-gray-800 border-t border-[#cfe7d7] dark:border-gray-700 mt-16">
            <div class="max-w-7xl mx-auto py-12 px-4 sm:px-6 lg:px-8 text-center">
                <p class="text-base text-gray-600 dark:text-gray-400">© 2024 SkillPro Institute. All rights reserved.
                </p>
                <div class="mt-4 flex justify-center space-x-6">
                    <a class="text-gray-500 hover:text-gray-700 dark:hover:text-white" href="#">Privacy Policy</a>
                    <a class="text-gray-500 hover:text-gray-700 dark:hover:text-white" href="#">Terms of Service</a>
                    <a class="text-gray-500 hover:text-gray-700 dark:hover:text-white" href="#">Contact Us</a>
                </div>
            </div>
        </footer>
    <script>
        function showTab(tabName) {
            // Hide all tab contents
            const contents = document.querySelectorAll('.tab-content');
            contents.forEach(content => content.style.display = 'none');

            // Remove active class from all tabs
            const tabs = document.querySelectorAll('.tab-link');
            tabs.forEach(tab => {
                tab.classList.remove('border-b-primary', 'text-[#0d1b12]', 'dark:text-white');
                tab.classList.add('border-b-transparent', 'text-[#4c9a66]', 'dark:text-gray-400');
            });

            // Show selected tab content
            document.getElementById('content-' + tabName).style.display = 'block';

            // Add active class to selected tab
            const activeTab = document.getElementById('tab-' + tabName);
            activeTab.classList.remove('border-b-transparent', 'text-[#4c9a66]', 'dark:text-gray-400');
            activeTab.classList.add('border-b-primary', 'text-[#0d1b12]', 'dark:text-white');
        }
    </script>
</body>

</html>