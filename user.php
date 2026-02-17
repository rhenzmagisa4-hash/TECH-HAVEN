<?php
session_start();
require 'db.php';

// 1. CHECK IF USER IS LOGGED IN
if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$user_id = $user['id'];
$user_email = $user['email'];

$info_message = '';
$info_message_type = ''; // 'success' or 'danger'
$pw_message = '';
$pw_message_type = ''; // 'success' or 'danger'

// --- 2. HANDLE "UPDATE INFORMATION" ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_info'])) {
    
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $old_image_path = $_POST['old_profile_image'];
    
    $new_image_path = $old_image_path; // Default: keep old image

    // === NEW: Handle File Upload ===
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0 && $_FILES['profile_image']['size'] > 0) {
        
        $upload_dir = 'uploads/profiles/'; // Relative to this file
        $db_path = '/tech-haven/uploads/profiles/'; // Absolute path for DB
        
        // Create a unique filename
        $filename = 'user_' . $user_id . '_' . time() . '_' . basename($_FILES['profile_image']['name']);
        $target_file = $upload_dir . $filename;
        $db_file_path = $db_path . $filename;
        
        $check = getimagesize($_FILES['profile_image']['tmp_name']);
        if ($check !== false) {
            // Attempt to move the file
            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $target_file)) {
                $new_image_path = $db_file_path; // Success!
                
                // Delete old image if it exists
                if (!empty($old_image_path) && $old_image_path != $new_image_path) {
                    // Convert DB path to server file path
                    // /tech-haven/uploads/profiles/img.png -> uploads/profiles/img.png
                    $old_server_path = ltrim(str_replace('/tech-haven', '', $old_image_path), '/');
                    if (file_exists($old_server_path)) {
                        unlink($old_server_path);
                    }
                }
            } else {
                $info_message = "Error: Failed to move uploaded file.";
                $info_message_type = 'danger';
            }
        } else {
            $info_message = "Error: File is not a valid image.";
            $info_message_type = 'danger';
        }
    }
    // === END: File Upload Logic ===

    // Proceed if no file upload errors occurred
    if (empty($info_message)) {
        if (empty($full_name) || empty($email)) {
            $info_message = "Name and Email are required.";
            $info_message_type = 'danger';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $info_message = "Email is not valid.";
            $info_message_type = 'danger';
        } else {
            try {
                // Check if email already exists *for another user*
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email AND id != :id");
                $stmt->execute(['email' => $email, 'id' => $user_id]);
                
                if ($stmt->fetch()) {
                    $info_message = "That email is already in use by another account.";
                    $info_message_type = 'danger';
                } else {
                    // Update the user
                    $stmt_update = $pdo->prepare("
                        UPDATE users SET 
                            full_name = :full_name, 
                            email = :email, 
                            phone = :phone, 
                            address = :address,
                            profile_image = :profile_image
                        WHERE id = :id
                    ");
                    $stmt_update->execute([
                        'full_name' => $full_name,
                        'email' => $email,
                        'phone' => $phone,
                        'address' => $address,
                        'profile_image' => $new_image_path,
                        'id' => $user_id
                    ]);

                    // CRITICAL: Update the session variable
                    $_SESSION['user']['full_name'] = $full_name;
                    $_SESSION['user']['email'] = $email;
                    $_SESSION['user']['phone'] = $phone;
                    $_SESSION['user']['address'] = $address;
                    $_SESSION['user']['profile_image'] = $new_image_path; // <-- ADDED
                    
                    $user = $_SESSION['user']; // Refresh local $user variable
                    $user_email = $user['email'];

                    $info_message = "Information updated successfully!";
                    $info_message_type = 'success';
                }
            } catch (PDOException $e) {
                $info_message = "Error: " . $e->getMessage();
                $info_message_type = 'danger';
            }
        }
    }
}

// --- 3. HANDLE "CHANGE PASSWORD" (No changes here) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = :id");
    $stmt->execute(['id' => $user_id]);
    $db_user = $stmt->fetch();
    $hashed_password = $db_user['password'];

    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $pw_message = "All password fields are required.";
        $pw_message_type = 'danger';
    } elseif (!password_verify($current_password, $hashed_password)) {
        $pw_message = "Current password is not correct.";
        $pw_message_type = 'danger';
    } elseif (strlen($new_password) < 8) {
        $pw_message = "New password must be at least 8 characters long.";
        $pw_message_type = 'danger';
    } elseif ($new_password !== $confirm_password) {
        $pw_message = "New passwords do not match.";
        $pw_message_type = 'danger';
    } else {
        try {
            $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt_update = $pdo->prepare("UPDATE users SET password = :password WHERE id = :id");
            $stmt_update->execute(['password' => $new_password_hash, 'id' => $user_id]);

            $pw_message = "Password updated successfully!";
            $pw_message_type = 'success';
        } catch (PDOException $e) {
            $pw_message = "Error: " . $e->getMessage();
            $pw_message_type = 'danger';
        }
    }
}

// --- 4. FETCH ALL ORDERS FOR THIS USER (No changes here) ---
try {
    $stmt_orders = $pdo->prepare("SELECT * FROM orders WHERE user_id = :uid ORDER BY order_date DESC");
    $stmt_orders->execute(['uid' => $user_id]);
    $orders = $stmt_orders->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $orders = [];
    $orders_error = "Error fetching orders: " . $e->getMessage();
}

// --- 5. FETCH ALL BOOKINGS FOR THIS USER (No changes here) ---
try {
    $stmt_bookings = $pdo->prepare("SELECT * FROM bookings WHERE customer_email = :email ORDER BY preferred_date DESC");
    $stmt_bookings->execute(['email' => $user_email]);
    $bookings = $stmt_bookings->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $bookings = [];
    $bookings_error = "Error fetching bookings: " . $e->getMessage();
}


// --- 6. Recalculate header cart count (No changes here) ---
$cart_count = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += $item['quantity'];
    }
}

// === NEW: Set profile pic variable for header ===
$profile_pic_url = $user['profile_image'] ?? null;
if (empty($profile_pic_url)) {
    // Generate a placeholder with user's initials
    $initials = strtoupper(substr($user['full_name'], 0, 2));
    $profile_pic_url = "https://placehold.co/40x40/E53935/FFFFFF?text=$initials";
} else {
    // Use the stored path
    $profile_pic_url = htmlspecialchars($profile_pic_url);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tech Haven - My Account</title>
    <!-- Fonts -->
    <link rel="icon" href="photos/logo.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;700&display=swap" rel="stylesheet">
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Stylesheet -->
    <link rel="stylesheet" href="styles/base.css">
    <link rel="stylesheet" href="styles/product_services.css"> <!-- For form styles -->
    <link rel="stylesheet" href="styles/dashboard.css"> <!-- For order/booking list -->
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

        <!-- Center: Navigation links -->
        <div class="nav-links">
            <a href="product.php">Products</a>
            <a href="services.php">Book a Technician</a>
        </div>

        <!-- Right: Profile + Cart -->
        <div class="nav-right">
            <a href="cart.php" class="nav-cart-btn" aria-label="Open cart">
                <i class="fas fa-shopping-cart"></i>
                <span class="cart-item-count"><?= $cart_count ?></span>
            </a>
            <div class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" id="settingsDropdown" role="button">
                    <img src="<?= $profile_pic_url ?>" alt="Profile" class="nav-profile-pic">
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

<!-- User Info Form Section -->
<section id="user-info-section" class="booking-section" style="padding-bottom: 3rem;">
    <div class="container">
        <h2 class="section-title">User Information</h2>

        <div class="booking-form-container container-medium">
            <?php if ($info_message): ?>
                <div class="alert <?= ($info_message_type == 'success') ? 'alert-success' : 'alert-danger'; ?>">
                    <?= htmlspecialchars($info_message) ?>
                </div>
            <?php endif; ?>

            <!-- ================================== -->
            <!-- NEW: Added enctype for file uploads -->
            <!-- ================================== -->
            <form action="/tech-haven/user.php#user-info-section" method="POST" enctype="multipart/form-data">
                
                <!-- === NEW: Profile Picture Upload === -->
                <div class="profile-picture-container">
                    <div class="profile-picture-wrapper">
                        <img src="<?= $profile_pic_url ?>" alt="Profile Picture" class="profile-picture">
                    </div>
                    <label for="profile_image" class="form-label">Change Profile Picture</label>
                    <input type="file" id="profile_image" name="profile_image" class="form-input" accept="image/*">
                    <!-- Hidden field to track the old image path -->
                    <input type="hidden" name="old_profile_image" value="<?= htmlspecialchars($user['profile_image'] ?? '') ?>">
                </div>
                <!-- ================================== -->
            
                <div class="form-group-booking">
                    <label for="full_name" class="form-label">Full Name</label>
                    <input type="text" id="full_name" name="full_name" class="form-input" 
                           value="<?= htmlspecialchars($user['full_name']) ?>" required>
                </div>
                <div class="form-group-booking">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" id="email" name="email" class="form-input" 
                           value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>
                
                <div class="form-group-booking">
                    <label for="phone" class="form-label">Phone Number (Optional)</label>
                    <input type="tel" id="phone" name="phone" class="form-input" 
                           value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                </div>
                
                <div class="form-group-booking">
                    <label for="address" class="form-label">Default Shipping Address (Optional)</label>
                    <textarea id="address" name="address" rows="3" class="form-input"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                </div>

                <div class="form-btn">
                    <input type="submit" name="update_info" class="btn" value="Update Information" style="width: 100%;">
                </div>
            </form>
        </div>
    </div>
</section>

<!-- Change Password Form Section -->
<section id="password-section" class="booking-section" style="padding-top: 0; padding-bottom: 5rem;">
    <div class="container">
        <h2 class="section-title" style="margin-bottom: 2rem;">Change Password</h2>

        <div class="booking-form-container container-medium">
            <?php if ($pw_message): ?>
                <div class="alert <?= ($pw_message_type == 'success') ? 'alert-success' : 'alert-danger'; ?>">
                    <?= htmlspecialchars($pw_message) ?>
                </div>
            <?php endif; ?>

            <form action="/tech-haven/user.php#password-section" method="POST">
                <div class="form-group-booking">
                    <label for="current_password" class="form-label">Current Password</label>
                    <input type="password" id="current_password" name="current_password" class="form-input" required>
                </div>
                <div class="form-group-booking">
                    <label for="new_password" class="form-label">New Password</label>
                    <input type="password" id="new_password" name="new_password" class="form-input" required>
                </div>
                <div class="form-group-booking">
                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-input" required>
                </div>
                <div class="form-btn">
                    <input type="submit" name="update_password" class="btn" value="Change Password" style="width: 100%;">
                </div>
            </form>
        </div>
    </div>
</section>

<!-- My Order History Section (No changes here) -->
<section id="order-history-section" class="history-section" >
    <div class="container">
        <h2 class="section-title">My Order History</h2>
        <?php if (!empty($orders_error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($orders_error) ?></div>
        <?php endif; ?>
        <?php if (empty($orders)): ?>
            <div class="no-orders">
                <p>You have not placed any orders yet.</p>
                <a href="product.php" class="btn">Shop Products</a>
            </div>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <h3>Order #<?= htmlspecialchars($order['id']) ?></h3>
                            <div class="order-details">
                                Placed on: <strong><?= date("F j, Y", strtotime($order['order_date'])) ?></strong>
                            </div>
                        </div>
                        <span class="order-status <?= htmlspecialchars(strtolower($order['status'])) ?>"><?= htmlspecialchars($order['status']) ?></span>
                    </div>
                    <div class="order-details-grid">
                        <div>
                            Shipped To:
                            <strong><?= htmlspecialchars($order['shipping_name']) ?></strong>
                        </div>
                        <div>
                            Payment Method:
                            <strong><?= htmlspecialchars($order['payment_method']) ?></strong>
                        </div>
                        <div>
                            Order Total:
                            <strong style="font-size: 1.25rem; color: var(--tech-red);">₱<?= number_format($order['total_amount'], 2) ?></strong>
                        </div>
                    </div>
                    <div class="order-item-list">
                        <h4>Items in this order:</h4>
                        <?php
                            try {
                                $stmt_items = $pdo->prepare("
                                    SELECT oi.*, p.name, p.image 
                                    FROM order_items oi
                                    LEFT JOIN products p ON oi.product_id = p.id
                                    WHERE oi.order_id = :oid
                                ");
                                $stmt_items->execute(['oid' => $order['id']]);
                                $items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);
                            } catch (PDOException $e) {
                                $items = [];
                            }
                        ?>
                        <?php foreach ($items as $item): ?>
                            <?php
                                $item_name = $item['name'] ?? '[Product Removed]';
                                $item_image = $item['image'] ?? 'https://placehold.co/60x60?text=N/A';
                                if ($item['image']) {
                                    // Use the full URL from your products
                                    $imagePath = ltrim($item['image'], '/');
                                    // Check if it's an external link or one of yours
                                    if (strpos($item_image, 'http') !== 0) {
                                        $item_image = "/tech-haven/" . $imagePath;
                                    }
                                }
                            ?>
                            <div class="order-item">
                                <img src="<?= htmlspecialchars($item_image) ?>" alt="<?= htmlspecialchars($item_name) ?>"
                                     onerror="this.src='https://placehold.co/60x60?text=N/A'; this.onerror=null;">
                                <div class="order-item-details">
                                    <h5><?= htmlspecialchars($item_name) ?></h5>
                                    <p>Qty: <?= htmlspecialchars($item['quantity']) ?></p>
                                </div>
                                <span class="order-item-price">
                                    ₱<?= number_format($item['price'] * $item['quantity'], 2) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<!-- My Bookings Section (No changes here) -->
<section id="booking-history-section" class="history-section">
    <div class="container">
        <h2 class="section-title">My Bookings</h2>
        <?php if (!empty($bookings_error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($bookings_error) ?></div>
        <?php endif; ?>
        <?php if (empty($bookings)): ?>
            <div class="no-bookings">
                <p>You have not made any service bookings yet.</p>
                <a href="services.php" class="btn">Book a Technician</a>
            </div>
        <?php else: ?>
            <?php foreach ($bookings as $booking): ?>
                <div class="booking-card">
                    <div class="order-header">
                        <div>
                            <h3>Booking for: <strong><?= htmlspecialchars($booking['tech_name']) ?></strong></h3>
                        </div>
                        <span class="booking-status <?= htmlspecialchars(strtolower($booking['status'])) ?>"><?= htmlspecialchars($booking['status']) ?></span>
                    </div>
                    <div class="booking-details-grid">
                        <div>
                            Preferred Date:
                            <strong><?= date("F j, Y", strtotime($booking['preferred_date'])) ?></strong>
                        </div>
                        <div>
                            Contact Email:
                            <strong><?= htmlspecialchars($booking['customer_email']) ?></strong>
                        </div>
                        <div>
                            Submitted On:
                            <strong><?= date("F j, Y", strtotime($booking['submission_time'])) ?></strong>
                        </div>
                    </div>
                    <div class="booking-issue">
                        <strong>Issue Description:</strong>
                        <p style="color: var(--gray-700);"><?= nl2br(htmlspecialchars($booking['issue_description'])) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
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