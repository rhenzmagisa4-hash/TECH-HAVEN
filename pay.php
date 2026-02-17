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

// --- FUNCTION TO SAVE ORDER ---
function saveOrder($pdo, $user_id, $shipping_info) {
    $checkout_cart = $_SESSION['checkout_cart'] ?? [];
    $total_amount = $_SESSION['checkout_total'] ?? 0;

    if (empty($checkout_cart) || $total_amount <= 0) return false;

    try {
        $pdo->beginTransaction();

        // Insert into orders table
        $sql_order = "INSERT INTO orders (user_id, total_amount, shipping_name, shipping_address, phone, payment_method, status) 
                      VALUES (:uid, :total, :name, :address, :phone, :payment, 'Pending')";
        $stmt_order = $pdo->prepare($sql_order);
        $stmt_order->execute([
            'uid' => $user_id,
            'total' => $total_amount,
            'name' => $shipping_info['name'],
            'address' => $shipping_info['address'],
            'phone' => $shipping_info['phone'],
            'payment' => $shipping_info['payment_method']
        ]);
        $order_id = $pdo->lastInsertId();

        // Insert each item
        $sql_items = "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (:oid, :pid, :qty, :price)";
        $stmt_items = $pdo->prepare($sql_items);

        // Clear cart in DB
        $sql_clear_cart = "DELETE FROM carts WHERE user_id = :uid AND product_id = :pid";
        $stmt_clear_cart = $pdo->prepare($sql_clear_cart);

        foreach ($checkout_cart as $id => $item) {
            $stmt_items->execute([
                'oid' => $order_id,
                'pid' => $id,
                'qty' => $item['quantity'],
                'price' => $item['price']
            ]);
            $stmt_clear_cart->execute([
                'uid' => $user_id,
                'pid' => $id
            ]);
        }

        $pdo->commit();

        // Clear session carts
        unset($_SESSION['cart']);
        unset($_SESSION['checkout_cart']);
        unset($_SESSION['checkout_total']);
        unset($_SESSION['pending_order']);

        return $order_id;

    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['checkout_error'] = "Failed to place order: " . $e->getMessage();
        return false;
    }
}

// --- ROUTER LOGIC ---

// 1. User confirms payment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_payment'])) {
    $shipping_info = $_SESSION['pending_order'] ?? [];
    if (!$shipping_info) {
        header("Location: cart.php");
        exit;
    }

    $order_id = saveOrder($pdo, $user_id, $shipping_info);
    if ($order_id) {
        header("Location: receipt.php?order_id=$order_id");
    } else {
        header("Location: cart.php");
    }
    exit;
}

// 2. User comes from checkout.php
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['proceed_to_payment'])) {
    $shipping_info = [
        'name' => $_POST['shipping_name'],
        'address' => $_POST['shipping_address'],
        'phone' => $_POST['phone'],
        'payment_method' => $_POST['payment_method']
    ];
    $_SESSION['pending_order'] = $shipping_info;

    // Cash on Delivery: save immediately
    if ($shipping_info['payment_method'] == 'Cash on Delivery') {
        $order_id = saveOrder($pdo, $user_id, $shipping_info);
        if ($order_id) {
            header("Location: receipt.php?order_id=$order_id");
        } else {
            header("Location: cart.php");
        }
        exit;
    }

    // GCash / Bank: show payment instructions
    $payment_method = $shipping_info['payment_method'];
    $total_amount = $_SESSION['checkout_total'] ?? 0;

} elseif (isset($_SESSION['pending_order'])) {
    // Reload page after digital payment
    $shipping_info = $_SESSION['pending_order'];
    $payment_method = $shipping_info['payment_method'];
    $total_amount = $_SESSION['checkout_total'] ?? 0;
} else {
    header("Location: cart.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tech Haven - Make Payment</title>
<link rel="icon" href="photos/logo.png" type="image/png">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="styles/base.css">
<link rel="stylesheet" href="styles/product_services.css">
<link rel="stylesheet" href="styles/cart.css">
<style>
.payment-container { max-width: 500px; margin: 0 auto; text-align: center; }
.qr-code { width: 300px; height: 300px; margin: 1.5rem auto; border: 1px solid var(--gray-300); border-radius: 0.5rem; }
.btn-cancel { background-color: var(--gray-600); }
.btn-cancel:hover { background-color: var(--gray-700); }
</style>
</head>
<body>

<header class="site-header">
    <nav class="container site-nav" style="justify-content: center;">
        <a href="product.php" class="logo-brand">
            <img src="photos/logo.png" alt="Tech Haven Logo"
                 onerror="this.src='https://placehold.co/40x40/E53935/FFFFFF?text=TH'; this.onerror=null;">
            <span>TECH HAVEN</span>
        </a>
    </nav>
</header>

<main>
<section class="booking-section" style="padding-top: 5rem; padding-bottom: 5rem;">
<div class="container payment-container">
<h2 class="section-title">Complete Your Payment</h2>
<p style="font-size: 1.1rem; color: var(--gray-600);">
    To complete your order, please pay <strong>₱<?= number_format($total_amount, 2) ?></strong> 
    using <?= htmlspecialchars($payment_method ?? '') ?>.
</p>

<img src="https://placehold.co/300x300/eee/333?text=Mock+QR+Code" 
     alt="Mock QR Code" class="qr-code">

<p style="font-size: 0.9rem; color: var(--gray-600);">
    Scan the QR code with your <?= htmlspecialchars($payment_method ?? '') ?> app and enter the total amount.
    <br>
    (This is a simulation. Click "Confirm Payment" to proceed.)
</p>

<form action="pay.php" method="POST" style="margin-top: 2rem;">
    <button type="submit" name="confirm_payment" class="btn checkout-btn" style="width: 100%;">Confirm Payment</button>
</form>

<form action="cart.php" method="GET" style="margin-top: 1rem;">
    <button type="submit" class="btn btn-cancel" style="width: 100%;">Cancel Order</button>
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
