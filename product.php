<?php
session_start();
require 'db.php'; // Database connection

// Redirect if user is not logged in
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

// --- DATABASE: Load Cart from DB (if session cart is empty) ---
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    try {
        // Query to get cart items AND product details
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
                // Re-create the image URL just like you do below
                $imagePath = ltrim($item['image'], '/');
                $imageURL = "https://techhaventgo.great-site.net/" . $imagePath;
                
                // Populate the session cart from the database
                $_SESSION['cart'][$item['product_id']] = [
                    'name' => $item['name'],
                    'price' => (float)$item['price'],
                    'quantity' => (int)$item['quantity'],
                    'image' => $imageURL
                ];
            }
        }
    } catch (PDOException $e) {
        // Don't crash the page, just log the error
        $error = "Failed to load persistent cart: " . $e->getMessage();
    }
}

// --- Handle Add to Cart / Buy Now (DATABASE + SESSION) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['add_to_cart']) || isset($_POST['buy_now']))) {
    $product_id = $_POST['product_id'];
    
    try {
        // 1. DATABASE: Use "UPSERT" (Insert or Update)
        $stmt = $pdo->prepare("
            INSERT INTO carts (user_id, product_id, quantity) 
            VALUES (:uid, :pid, 1) 
            ON DUPLICATE KEY UPDATE quantity = quantity + 1
        ");
        $stmt->execute(['uid' => $user_id, 'pid' => $product_id]);

        // 2. SESSION: Update session cart to match
        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id]['quantity']++;
        } else {
            // Item wasn't in session, so add it
            $_SESSION['cart'][$product_id] = [
                'name' => $_POST['product_name'],
                'price' => $_POST['product_price'],
                'quantity' => 1,
                'image' => $_POST['product_image']
            ];
        }

    } catch (PDOException $e) {
        $error = "Failed to add to cart: " . $e->getMessage();
    }

    // --- REDIRECT based on button pressed ---
    if (isset($_POST['buy_now'])) {
        // === MODIFIED LOGIC ===
        // Set session variable to signal checkout.php
        $_SESSION['buy_now_product_id'] = $product_id; 
        header("Location: checkout.php?action=buy_now"); // NEW: Redirect to checkout
        exit;
    }
    
    header("Location: product.php"); // Default redirect for "Add to Cart"
    exit;
}


// --- Get products from database (Original logic) ---
try {
    $stmt = $pdo->query("SELECT * FROM products");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $products = [];
    $error = (isset($error) ? $error . " | " : "") . "Failed to fetch products: " . $e->getMessage();
}

// --- Count total cart items (Original logic - still works!) ---
$cart_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += $item['quantity'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tech Haven - Products</title>

    <link rel="icon" href="photos/logo.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&family=Poppins:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="styles/base.css">
    <link rel="stylesheet" href="styles/product_services.css">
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
<section id="products" class="products-section">
    <div class="container">
        <h2 class="section-title">Our Products</h2>

        <?php if (!empty($error)): ?>
            <p style="color: red; text-align: center;"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <div class="product-grid">
            <?php if (empty($products)): ?>
                <p style="text-align: center;">No products found.</p>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
                    <?php
                        $imagePath = ltrim($product['image'], '/');
                        $imageURL = "https://techhaventgo.great-site.net/" . $imagePath;
                    ?>
                    <div class="product-card">
                        <img src="<?= htmlspecialchars($imageURL) ?>"
                             alt="<?= htmlspecialchars($product['name']) ?>"
                             width="250"
                             onerror="this.src='https://placehold.co/250x250?text=No+Image'; this.onerror=null;">
                        <div class="product-card-content">
                            <h3><?= htmlspecialchars($product['name']) ?></h3>
                            <p class="product-price">₱<?= number_format($product['price'], 2) ?></p>

                            <form action="product.php" method="POST">
                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                <input type="hidden" name="product_name" value="<?= htmlspecialchars($product['name']) ?>">
                                <input type="hidden" name="product_price" value="<?= htmlspecialchars($product['price']) ?>">
                                <input type="hidden" name="product_image" value="<?= htmlspecialchars($imageURL) ?>">
                                
                                <div class="product-btn-group">
                                    <button type="submit" name="add_to_cart" class="btn product-btn">Add to Cart</button>
                                    <button type="submit" name="buy_now" class="btn product-btn btn-secondary">Buy Now</button>
                                </div>
                            </form>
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