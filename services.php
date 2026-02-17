<?php
// Start the session at the very top
session_start();
require 'db.php'; // Include database connection

if (!isset($_SESSION["user"])) {
   header("Location: login.php");
   exit;
}

// === NEW: Get User Data for Header ===
$user = $_SESSION['user'];
$user_id = $user["id"]; // Assuming user ID is stored in 'id'

// Set profile pic variable for header
$profile_pic_url = $user['profile_image'] ?? null;
if (empty($profile_pic_url)) {
    // Generate a placeholder with user's initials
    $initials = strtoupper(substr($user['full_name'], 0, 2));
    $profile_pic_url = "https://placehold.co/40x40/E53935/FFFFFF?text=$initials";
} else {
    // Use the stored path
    $profile_pic_url = htmlspecialchars($profile_pic_url);
}
// === END: Get User Data ===

// Initialize the cart if it doesn't exist
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$booking_message = '';
$booking_message_type = ''; // 'success' or 'danger'

// --- Handle "Book Now" Logic ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_booking'])) {
    $tech_name = $_POST['tech_name'] ?? '';
    $customer_name = $_POST['customer_name'] ?? '';
    $customer_email = $_POST['customer_email'] ?? '';
    $preferred_date = $_POST['preferred_date'] ?? '';
    $issue = $_POST['issue_description'] ?? '';
    
    // Simple validation
    if (empty($tech_name) || empty($customer_name) || empty($customer_email) || empty($preferred_date) || empty($issue)) {
        $booking_message = "Error: All fields are required.";
        $booking_message_type = 'danger';
    } else {
        try {
            // Save booking to the database
            $stmt = $pdo->prepare("INSERT INTO bookings (customer_name, customer_email, tech_name, issue_description, preferred_date) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$customer_name, $customer_email, $tech_name, $issue, $preferred_date]);
            
            $booking_message = "Success! You have booked " . htmlspecialchars($tech_name) . ". We will contact you at " . htmlspecialchars($customer_email) . ".";
            $booking_message_type = 'success';
        } catch (PDOException $e) {
            $booking_message = "Error: Could not submit booking.";
            $booking_message_type = 'danger';
        }
    }
}

// --- Calculate Cart Count ---
$cart_count = 0;
foreach ($_SESSION['cart'] as $item) {
    $cart_count += $item['quantity'];
}

// --- Fetch Technicians from Database ---
try {
    $stmt = $pdo->query("SELECT * FROM technicians");
    $technicians = $stmt->fetchAll();
} catch (PDOException $e) {
    $technicians = [];
    $error = "Failed to fetch technicians: " . $e->getMessage();
}

// Get the technician to pre-select in the form
$selected_tech = $_GET['book'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tech Haven - Book a Technician</title>
    <!-- Fonts -->
    <link rel="icon" href="photos/logo.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;700&display=swap" rel="stylesheet">
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Stylesheet -->
    <link rel="stylesheet" href="styles/base.css">
    <link rel="stylesheet" href="styles/product_services.css">
</head>
<body>

<header class="site-header">
    <nav class="container site-nav">
        <!-- Left: Logo -->
        <a href="product.php" class="logo-brand">
            <img src="photos/logo2.png" alt="Tech Haven Logo"
                 onerror="this.src='https://placehold.co/40x40/E53935/FFFFFF?text=TH'; this.onerror=null;">
            <span>TECH HAVEN</span>
        </a>

        <!-- Middle: Navigation Links -->
        <div class="nav-links">
            <a href="product.php">Products</a>
            <a href="services.php">Book a Technician</a>
        </div>

        <!-- Right: Cart, Profile, Name -->
        <div class="nav-right">
            <!-- Cart Button -->
            <a href="cart.php" class="nav-cart-btn" aria-label="Open cart">
                <i class="fas fa-shopping-cart"></i>
                <span class="cart-item-count"><?= $cart_count ?></span>
            </a>

            <!-- Profile Dropdown -->
            <div class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" id="settingsDropdown" role="button">
                    <img src="<?= $profile_pic_url ?>" alt="Profile" class="nav-profile-pic">
                    <span class="user-name"><?= htmlspecialchars($user['full_name']) ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="settingsDropdown">
                    <li><a class="dropdown-item" href="user.php#user-info-section">User Information</a></li>
                    <li><a class="dropdown-item" href="user.php#password-section">Change Password</a></li>
                    <li><a class="dropdown-item" href="user.php#order-history-section">My Orders</a></li>
                    <li><a class="dropdown-item" href="user.php#booking-history-section">My Bookings</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>
</header>

<main>

<!-- Booking Form Section -->
<section id="booking-form-section" class="booking-section">
    <div class="container">
        <h2 class="section-title">Book an Expert</h2>

        <!-- =================================================== -->
        <!-- FIXED: Added "container-medium" class here -->
        <!-- =================================================== -->
        <div class="booking-form-container container-medium">
            <?php if ($booking_message): ?>
                <div class="alert <?= ($booking_message_type == 'success') ? 'alert-success' : 'alert-danger'; ?>">
                    <?= htmlspecialchars($booking_message) ?>
                </div>
            <?php endif; ?>

            <form action="services.php#booking-form-section" method="POST">
                <div class="form-group-booking">
                    <label for="tech_name" class="form-label">Technician</label>
                    <select id="tech_name" name="tech_name" class="form-input" required>
                        <option value="">-- Select a Technician --</option>
                        <?php foreach ($technicians as $tech): ?>
                            <option value="<?= htmlspecialchars($tech['name']) ?>" <?= ($selected_tech == $tech['name']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($tech['name']) ?> (<?= htmlspecialchars($tech['specialty']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group-booking">
                    <label for="customer_name" class="form-label">Your Name</label>
                    <input type="text" id="customer_name" name="customer_name" class="form-input" required value="<?= htmlspecialchars($_SESSION['user']['full_name'] ?? '') ?>">
                </div>
                <div class="form-group-booking">
                    <label for="customer_email" class="form-label">Your Email</label>
                    <input type="email" id="customer_email" name="customer_email" class="form-input" required value="<?= htmlspecialchars($_SESSION['user']['email'] ?? '') ?>">
                </div>
                <div class="form-group-booking">
                    <label for="preferred_date" class="form-label">Preferred Date</label>
                    <input type="date" id="preferred_date" name="preferred_date" class="form-input" required>
                </div>
                <div class="form-group-booking">
                    <label for="issue_description" class="form-label">Describe Your Issue</label>
                    <textarea id="issue_description" name="issue_description" rows="3" class="form-input" required></textarea>
                </div>
                <div class="form-btn">
                    <input type="submit" name="submit_booking" class="btn" value="Submit Booking" style="width: 100%;">
                </div>
            </form>
        </div>
    </div>
</section>

<!-- Technicians List Section -->
<section id="techs-section" class="technicians-section">
    <div class="container">
        <h2 class="section-title">Meet Our Technicians</h2>

        <?php if (!empty($error)): ?>
            <p style="color: red; text-align: center;"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <div class="technician-grid">
            <?php if (empty($technicians)): ?>
                <p style="text-align: center; grid-column: 1 / -1;">No technicians found.</p>
            <?php else: ?>
                <?php foreach ($technicians as $tech): ?>
                    <?php
                        $imagePath = $tech['image'];
                        // If it's not a full URL, assume it's local
                        if (!preg_match('/^https?:\/\//', $imagePath)) {
                            $localPath = "technicians/" . $imagePath;
                            if (file_exists($localPath)) {
                                $imagePath = $localPath;
                            } else {
                                $imagePath = "https://placehold.co/300x300/E0E0E0/333333?text=Tech+Photo";
                            }
                        }
                    ?>
                    <div class="technician-card">
                        <img src="<?= htmlspecialchars($imagePath) ?>" 
                             alt="<?= htmlspecialchars($tech['name']) ?>"
                             onerror="this.src='https://placehold.co/300x300/E0E0E0/333333?text=Tech+Photo'; this.onerror=null;">
                        <div class="technician-card-content">
                            <h3><?= htmlspecialchars($tech['name']) ?></h3>
                            <p class="technician-title"><?= htmlspecialchars($tech['specialty']) ?></p>
                            <a href="services.php?book=<?= urlencode($tech['name']) ?>#booking-form-section" class="btn" style="width: 100%;">
                                Book Now
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

</main>

<footer class="site-footer">
    <div class="container">
        <p>&copy; 2025 Tech Haven. All Rights Reserved.</p>
    </div>
</footer>

</body>
</html>