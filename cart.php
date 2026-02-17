<?php
session_start();
require 'db.php';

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


// --- Get User ID (Needed for DB cart) ---
$user_id = $_SESSION["user"]["id"]; // Assuming user ID is stored in 'id'

// --- NEW: FORM HANDLER (Handles Remove and Update) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // --- Handle Remove Item ---
    if (isset($_POST['remove_item'])) {
        $product_id = $_POST['remove_item']; // Button value is the product ID
        
        if ($product_id) {
            try {
                // 1. DATABASE: Delete the item
                $stmt = $pdo->prepare("DELETE FROM carts WHERE user_id = :uid AND product_id = :pid");
                $stmt->execute(['uid' => $user_id, 'pid' => $product_id]);

                // 2. SESSION: Unset from session
                if (isset($_SESSION['cart'][$product_id])) {
                    unset($_SESSION['cart'][$product_id]);
                }
            } catch (PDOException $e) {
                // Handle or log error
            }
        }
        header("Location: cart.php"); // Reload page
        exit;
    }

    // --- Handle Update Quantities ---
    if (isset($_POST['update_quantities'])) {
        $quantities = $_POST['quantity'] ?? []; // Get array of quantities

        foreach ($quantities as $product_id => $quantity) {
            $quantity = (int)$quantity;
            
            if ($product_id && $quantity > 0) {
                try {
                    // 1. DATABASE: Update quantity
                    $stmt = $pdo->prepare("UPDATE carts SET quantity = :qty WHERE user_id = :uid AND product_id = :pid");
                    $stmt->execute(['qty' => $quantity, 'uid' => $user_id, 'pid' => $product_id]);

                    // 2. SESSION: Update session
                    if (isset($_SESSION['cart'][$product_id])) {
                        $_SESSION['cart'][$product_id]['quantity'] = $quantity;
                    }
                } catch (PDOException $e) {
                    // Handle or log error
                }
            }
        }
        header("Location: cart.php"); // Reload page
        exit;
    }
}


// --- DATABASE: Load Cart from DB (if session cart is empty) ---
// (This is a safety check in case the user's first page is cart.php)
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    try {
        $stmt = $pdo->prepare("
            SELECT c.product_id, c.quantity, p.name, p.price, p.image 
            FROM carts c
            JOIN products p ON c.product_id = p.id
            WHERE c.user_id = :user_id
        ");
        $stmt->execute(['user_id' => $user_id]);
        $db_cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $_SESSION['cart'] = []; // Initialize as array
        if ($db_cart_items) {
            foreach ($db_cart_items as $item) {
                $imagePath = ltrim($item['image'], '/');
                $imageURL = "https://techhaventgo.great-site.net/" . $imagePath;
                
                $_SESSION['cart'][$item['product_id']] = [
                    'name' => $item['name'],
                    'price' => (float)$item['price'],
                    'quantity' => (int)$item['quantity'],
                    'image' => $imageURL
                ];
            }
        }
    } catch (PDOException $e) {
        // Log error
    }
}

// --- Totals (Calculates for ALL items in cart) ---
$cart_count = 0;
$subtotal = 0;
foreach ($_SESSION['cart'] as $item) {
    $cart_count += $item['quantity'];
    $subtotal += $item['price'] * $item['quantity'];
}
$shipping = ($subtotal > 0) ? 150.00 : 0.00;
$total = $subtotal + $shipping;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tech Haven - Shopping Cart</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&family=Poppins:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="styles/base.css">
    <link rel="stylesheet" href="styles/cart.css">
    
    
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
<section id="cart" class="cart-section">
    <div class="container">
        <h2 class="section-title">Your Shopping Cart</h2>

        <?php if (empty($_SESSION['cart'])): ?>
            <div class="cart-empty">
                <p>Your cart is currently empty.</p>
                <a href="product.php" class="btn">Shop Products</a>
            </div>
        <?php else: ?>
            <form method="POST">
                <div class="cart-layout">

                    <div class="cart-items">
                        <!-- NEW: Select All Checkbox -->
                        <div class="select-all-container" style="margin-bottom: 15px; padding: 10px; background-color: #2d2d2; border-radius: 5px;">
                            <label style="font-weight: bold; cursor: pointer;">
                                <input type="checkbox" id="select-all" style="margin-right: 8px; transform: scale(1.2);">
                                Select All Items
                            </label>
                        </div>

                        <?php foreach ($_SESSION['cart'] as $id => $item): ?>
                            <div class="cart-item">
                            
                                <div class="cart-item-select">
                                    <input type="checkbox" 
                                           class="cart-item-check" 
                                           name="selected_items[]" 
                                           value="<?= $id ?>">
                                </div>

                                <img src="<?= htmlspecialchars($item['image'] ?? 'https://placehold.co/100x100?text=No+Image') ?>"
                                    alt="<?= htmlspecialchars($item['name']) ?>"
                                    onerror="this.src='https://placehold.co/100x100?text=No+Image'; this.onerror=null;">

                                <div class="cart-item-details">
                                    <h3><?= htmlspecialchars($item['name']) ?></h3>
                                    <p class="cart-item-price">₱<?= number_format($item['price'], 2) ?></p>
                                    
                                    <button type="submit" name="remove_item" value="<?= $id ?>" 
                                            formaction="cart.php" class="cart-item-remove">
                                        Remove
                                    </button>
                                </div>

                                <div class="cart-item-quantity">
                                    <label>Qty:</label>
                                    <input type="number" name="quantity[<?= $id ?>]" 
                                           value="<?= htmlspecialchars($item['quantity']) ?>" 
                                           min="1" class="cart-quantity-input">
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="cart-summary">
                        <h3>Order Summary</h3>
                        <p style="font-size: 0.8rem; color: var(--gray-600); text-align: center; margin-bottom: 1rem;">
                            (This summary shows the total for ALL items in your cart)
                        </p>
                        <div class="summary-row"><span>Subtotal</span><span>₱<?= number_format($subtotal, 2) ?></span></div>
                        <div class="summary-row"><span>Shipping</span><span>₱<?= number_format($shipping, 2) ?></span></div>
                        <div class="summary-row total"><span>Total</span><span>₱<?= number_format($total, 2) ?></span></div>

                        <button type="submit" name="update_quantities" formaction="cart.php" class="btn btn-secondary">
                            Update Quantities
                        </button>
                        
                        <button type="submit" name="checkout" formaction="checkout.php" class="btn checkout-btn">
                            Checkout Selected Items
                        </button>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>
</section>
</main>

<footer class="site-footer">
    <div class="container">
        <p>&copy; 2025 Tech Haven. All Rights Reserved.</p>
    </div>
</footer>

<!-- NEW: JavaScript for Select All Functionality -->
<script>
document.getElementById('select-all').addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.cart-item-check');
    checkboxes.forEach(checkbox => {
        checkbox.checked = this.checked;
    });
});

// Optional: Uncheck "Select All" if any item is unchecked manually
document.addEventListener('change', function(e) {
    if (e.target.classList.contains('cart-item-check')) {
        const allChecked = document.querySelectorAll('.cart-item-check:checked').length === document.querySelectorAll('.cart-item-check').length;
        document.getElementById('select-all').checked = allChecked;
    }
});
</script>

</body>
</html>
