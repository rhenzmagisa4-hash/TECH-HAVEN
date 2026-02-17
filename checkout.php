<?php
session_start();
require 'db.php';

// 1. CHECK IF USER IS LOGGED IN
if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}
$user = $_SESSION['user'];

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

// === MODIFIED LOGIC: Sections 2, 3, 4 are rebuilt ===

// 2. PREPARE CHECKOUT SUMMARY
$_SESSION['checkout_cart'] = [];
$subtotal = 0;
$cart_count = 0;

// FLOW 1: From Cart (POST request with selected items)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['selected_items'])) {
    
    $selected_item_ids = $_POST['selected_items']; 
    $all_quantities = $_POST['quantity'];         

    foreach ($selected_item_ids as $id) {
        if (isset($_SESSION['cart'][$id]) && isset($all_quantities[$id])) {
            $item = $_SESSION['cart'][$id];
            $quantity = (int)$all_quantities[$id];

            $_SESSION['checkout_cart'][$id] = [
                'name' => $item['name'],
                'price' => $item['price'],
                'quantity' => $quantity,
                'image' => $item['image']
            ];
            
            $subtotal += $item['price'] * $quantity;
            $cart_count += $quantity;
        }
    }
} 
// FLOW 2: From Product "Buy Now" (GET request with session signal)
else if (isset($_GET['action']) && $_GET['action'] == 'buy_now' && isset($_SESSION['buy_now_product_id'])) {
    
    $id = $_SESSION['buy_now_product_id'];
    
    if (isset($_SESSION['cart'][$id])) {
        $item = $_SESSION['cart'][$id];
        // Get quantity from the main cart, which was just updated
        $quantity = (int)$_SESSION['cart'][$id]['quantity']; 

        $_SESSION['checkout_cart'][$id] = [
            'name' => $item['name'],
            'price' => $item['price'],
            'quantity' => $quantity,
            'image' => $item['image']
        ];
        
        $subtotal += $item['price'] * $quantity;
        $cart_count += $quantity;
    }
    
    // Clean up the session signal
    unset($_SESSION['buy_now_product_id']);

} 
// FLOW 3: Invalid access
else {
    header("Location: cart.php");
    exit;
}

// 5. VALIDATE IF CART IS EMPTY
if ($cart_count === 0) {
    header("Location: cart.php");
    exit;
}

// 6. CALCULATE TOTALS
$shipping = ($subtotal > 0) ? 150.00 : 0.00;
$total = $subtotal + $shipping;

$_SESSION['checkout_total'] = $total;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tech Haven - Checkout</title>
    <link rel="icon" href="/tech-haven/photos/logo.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="styles/base.css">
    <link rel="stylesheet" href="styles/product_services.css">
    <link rel="stylesheet" href="styles/cart.css">
</head>
<body>

<header class="site-header">
    <nav class="container site-nav">
        <a href="product.php" class="logo-brand">
            <img src="photos/logo2.png" alt="Tech Haven Logo"
                 onerror="this.src='https://placehold.co/40x40/E53935/FFFFFF?text=TH'; this.onerror=null;">
            <span>TECH HAVEN</span>
        </a>

        <div class="nav-links">
            <a href="product.php">Products</a>
            <a href="services.php">Book a Technician</a>
        </div>

        <div class="nav-right">
            <a href="cart.php" class="nav-cart-btn" aria-label="Open cart">
                <i class="fas fa-shopping-cart"></i>
                <span class="cart-item-count"><?= $cart_count ?></span> 
            </a>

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
<section class="booking-section" style="padding-top: 5rem; padding-bottom: 5rem;">
    <div class="container">
        <h2 class="section-title">Checkout</h2>

        <form action="pay.php" method="POST" id="checkout-form">
            <div class="cart-layout">

                <div class="booking-form-container">
                    <h3>Shipping Details</h3>

                    <div class="form-group-booking">
                        <label for="shipping_name" class="form-label">Full Name</label>
                        <input type="text" id="shipping_name" name="shipping_name" class="form-input" 
                               value="<?= htmlspecialchars($user['full_name']) ?>" required>
                    </div>

                    <div class="form-group-booking">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" id="phone" name="phone" class="form-input" 
                               value="<?= htmlspecialchars($user['phone'] ?? '') ?>" required>
                    </div>

                    <div class="form-group-booking">
                        <label for="shipping_address" class="form-label">Shipping Address</label>
                        <textarea id="shipping_address" name="shipping_address" rows="3" class="form-input" required><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                    </div>

                    <h3 style="margin-top: 2rem;">Payment Method</h3>
                    <div class="form-group-booking">
                        <select name="payment_method" class="form-input" required>
                            <option value="Cash on Delivery">Cash on Delivery</option>
                            <option value="GCash">GCash (Redirects to Pay)</option>
                            <option value="Bank">Bank Transfer (Redirects to Pay)</option>
                        </select>
                    </div>
                </div>

                <div class="cart-summary">
                    <h3>Order Summary</h3>

                    <?php foreach ($_SESSION['checkout_cart'] as $id => $item): ?>
                        <?php
                            $img = $item['image'];
                            if (strpos($img, 'http') !== 0) {
                                $img = "/tech-haven/" . ltrim($img, '/');
                            }
                        ?>
                        <div class="cart-item" style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                            <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($item['name']) ?>" style="width: 60px; height: 60px; border-radius: 0.5rem; object-fit: cover;">
                            <div class="cart-item-details">
                                <h5><?= htmlspecialchars($item['name']) ?></h5>
                                <p style="font-size: 0.9rem; color: var(--gray-600);">Qty: <?= htmlspecialchars($item['quantity']) ?></p>
                            </div>
                            <span style="font-weight: 600;">₱<?= number_format($item['price'] * $item['quantity'], 2) ?></span>
                        </div>
                    <?php endforeach; ?>

                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span>₱<?= number_format($subtotal, 2) ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Shipping</span>
                        <span>₱<?= number_format($shipping, 2) ?></span>
                    </div>
                    <div class="summary-row total">
                        <span>Total</span>
                        <span>₱<?= number_format($total, 2) ?></span>
                    </div>

                    <button type="submit" name="proceed_to_payment" class="btn checkout-btn">Proceed to Payment</button>
                </div>

            </div>
        </form>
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