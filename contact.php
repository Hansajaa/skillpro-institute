<?php
// 1. Start Session (Must be at the very top)
session_start();

// 2. Include your database connection file
// Make sure this filename matches your actual connection file
require_once 'db.php'; 

$script_alert = ""; // Variable to hold the JS alert code

// 3. Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Sanitize inputs
    $name = htmlspecialchars(trim($_POST['name'])); // Changed to 'name' to match DB
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $message = htmlspecialchars(trim($_POST['message']));

    // --- LOGIC: Check User Session ---
    $user_id = null; // Default to NULL (Public)

    // If user is logged in, use their ID
    if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
    }

    // --- DATABASE INSERTION ---
    $sql = "INSERT INTO inquiries (user_id, name, email, message, submitted_at) VALUES (?, ?, ?, ?, NOW())";

    if ($stmt = $conn->prepare($sql)) {
        // bind_param: 'i' = integer (or null), 's' = string
        $stmt->bind_param("isss", $user_id, $name, $email, $message);

        if ($stmt->execute()) {
            // SUCCESS: Set alert message
            $script_alert = "<script>
                                alert('Inquiry submitted successfully! We will contact you soon.');
                                window.location.href='contact.php'; 
                             </script>";
        } else {
            // ERROR: Database insertion failed
            $script_alert = "<script>alert('Error submitting inquiry: " . addslashes($stmt->error) . "');</script>";
        }
        $stmt->close();
    } else {
        // ERROR: Preparation failed
        $script_alert = "<script>alert('Database error: Unable to prepare statement.');</script>";
    }
    
    // We don't close $conn here because the HTML below might need it (though not in this specific case)
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact SkillPro Institute</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;700;900&family=Noto+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="./styles/contact.css">
</head>
<body>

    <?php if (!empty($script_alert)) echo $script_alert; ?>

    <header class="header">
        <div class="nav-container">
            <div class="logo">
                <span class="material-symbols-outlined">school</span>
                <h2>SkillPro Institute</h2>
            </div>
            <nav class="main-nav">
                <a href="./index.html">Home</a>
                <a href="./courses.php">Courses</a>
                <a href="./about.html">About</a>
                <a href="./contact.php" class="active">Contact</a> </nav>
            <button class="mobile-menu-btn">
                <span class="material-symbols-outlined">menu</span>
            </button>
        </div>
    </header>

    <main>
        <section class="hero">
            <div class="hero-content">
                <h1>Get in Touch</h1>
                <p>Have questions about our programs? Start your journey today. Visit one of our campuses or send us a message to learn more about our vocational training.</p>
            </div>
        </section>

        <section class="contact-section">
            <div class="contact-grid">
                <div class="form-column">
                    <div class="section-header">
                        <h2>Send us an Inquiry</h2>
                        <p>Fill out the form below and our admissions team will get back to you within 24 hours.</p>
                    </div>
                    
                    <form class="contact-form" method="POST" action="">
                        <div class="form-grid">
                            <label>
                                <span>Full Name</span>
                                <input type="text" name="name" placeholder="Enter your full name" required>
                            </label>
                            <label>
                                <span>Email Address</span>
                                <input type="email" name="email" placeholder="Enter your email" required>
                            </label>
                        </div>
                        <label class="full-width">
                            <span>Message</span>
                            <textarea name="message" placeholder="How can we help you?" rows="6" required></textarea>
                        </label>
                        
                        <button type="submit" class="btn-submit">Send Message</button>
                    </form>
                    
                    <div class="faq-teaser">
                        <span class="material-symbols-outlined">help</span>
                        <span>Have questions about admissions?</span>
                        <a href="#">Read FAQs</a>
                    </div>
                </div>

                <div class="locations-column">
                    <div class="section-header">
                        <h2>Our Campuses</h2>
                        <p>Visit us at one of our three convenient locations across Sri Lanka.</p>
                    </div>
                    <div class="locations-list">
                        <div class="location-card">
                            <div class="location-image">
                                <img src="https://lh3.googleusercontent.com/aida-public/AB6AXuBZFsf3xP-TZIOFY3otksVJfDdtGOIQWW5IyrMJ4jFlWe8IoE42L1ZX5QY-uxpve3Vlt8wi4OQX2ogKHha-PLUjHQVGqALa9Dd0D9ScrUmYi18kKs2G-zcOkOv2j2Q2D8L1EMNm9WRwRuZQiheX22oF2bl-ms7fE1FLFDGw5JyyMZHRGtQyMrhoqE0Dzit5D0KhhD5-rRxB4A90jp6HSpEzAH2mDt_V2ZbXrNusI7aiBixK33IILL95srIrvkGu6jKuIqdcQbH_ZBw" alt="Colombo Campus">
                                <div class="location-badge">Colombo</div>
                            </div>
                            <div class="location-info">
                                <h3>Colombo Main Campus</h3>
                                <div class="info-item">
                                    <span class="material-symbols-outlined">pin_drop</span>
                                    <p>No. 123, Union Place, Colombo 02.</p>
                                </div>
                                <div class="info-item">
                                    <span class="material-symbols-outlined">call</span>
                                    <a href="tel:+94112345678">+94 11 234 5678</a>
                                </div>
                                <div class="info-item">
                                    <span class="material-symbols-outlined">mail</span>
                                    <a href="mailto:colombo@skillpro.lk">colombo@skillpro.lk</a>
                                </div>
                            </div>
                        </div>

                        <div class="location-card">
                            <div class="location-image">
                                <img src="https://lh3.googleusercontent.com/aida-public/AB6AXuApEAssc71BqsBcNDCC4I9tSI1JMUr8JYc075O4pfMquNZOgXBNx-XWx3nTeFqFZey3ekYWhozT8siMrXzJBc-1iB9yIni2ijDiFctOT6Gv7vGILX2s6_JaqufWjlHeVPe6I4Dmw5wsrA9BrcBUXt9DTNDKjOqSB2f-y8-zx7QUi70gg9aqPUBgJ0OO-KA5O0vv099LY8pe4cDlj3OiF9ythpcVAM4JOc4I9-GHDSHj0vcO_2uo7n8e-BdLLy-9cJ9WIUbr99m1e8fPss" alt="Kandy Campus">
                                <div class="location-badge">Kandy</div>
                            </div>
                            <div class="location-info">
                                <h3>Kandy Branch</h3>
                                <div class="info-item">
                                    <span class="material-symbols-outlined">pin_drop</span>
                                    <p>No. 45 Peradeniya Rd,<br>Kandy, Sri Lanka.</p>
                                </div>
                                <div class="info-item">
                                    <span class="material-symbols-outlined">call</span>
                                    <a href="tel:+94812223344">+94 81 222 3344</a>
                                </div>
                            </div>
                        </div>

                        <div class="location-card">
                            <div class="location-image">
                                <img src="https://lh3.googleusercontent.com/aida-public/AB6AXuCU7yCmaBspy4108ev4v31Q9qk0j4DluvwtGUoPXhnNIkkibQ16kZjHcMkl7Ugm9R2dprhQes8gWaknqokXAFH05cRJYDhk8vMjYG5Xiy4N0QtGYPbNCQxgJiVFgZ-mCEo3qEMv6gwBJEe1lScHqOa2hxKAYpmSmcMMxwu5r23Mj3TJwuWsSm5d49DB0A9XfGxmyYrKe1E1yS86RZ-K88SAfFu0jK4sVTYtllm62kpQzz2e3voPjx3hBl1gi9RqQ5Y04-nO4Kunslk" alt="Matara Campus">
                                <div class="location-badge">Matara</div>
                            </div>
                            <div class="location-info">
                                <h3>Matara Branch</h3>
                                <div class="info-item">
                                    <span class="material-symbols-outlined">pin_drop</span>
                                    <p>No. 88 Beach Road,<br>Matara, Sri Lanka.</p>
                                </div>
                                <div class="info-item">
                                    <span class="material-symbols-outlined">call</span>
                                    <a href="tel:+94412233445">+94 41 223 3445</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="footer">
        <div class="footer-container">
            <div class="footer-logo">
                <span class="material-symbols-outlined">school</span>
                <span>SkillPro Institute</span>
            </div>
            <p>© 2023 SkillPro Institute. All rights reserved.</p>
            <div class="footer-links">
                <a href="#">Privacy Policy</a>
                <a href="#">Terms of Service</a>
            </div>
        </div>
    </footer>
</body>
</html>