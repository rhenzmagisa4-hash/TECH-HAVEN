<?php
session_start();
require 'db.php';

// Check if user is logged in
if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION["user"];
$order_id = $_GET['order_id'] ?? 0;

// Fetch order details
$stmt = $pdo->prepare("
    SELECT o.*, u.full_name, u.email
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE o.id = :oid AND o.user_id = :uid
");
$stmt->execute(['oid' => $order_id, 'uid' => $user['id']]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die("Order not found.");
}

// Fetch ordered items
$stmt_items = $pdo->prepare("
    SELECT oi.*, p.name, p.image
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = :oid
");
$stmt_items->execute(['oid' => $order_id]);
$items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt #<?= htmlspecialchars($order_id) ?> - Tech Haven</title>
    <link rel="icon" href="photos/logo.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="styles/receipt_simple.css"> <!-- New dedicated CSS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
</head>
<body>

<main>
    <section class="receipt-container" id="receipt-content">
        <div class="receipt-header">
            <img src="photos/logo.png" alt="Tech Haven">
            <h1>Order Receipt</h1>
            <p>Order ID: <strong>#<?= htmlspecialchars($order['id']) ?></strong></p>
            <p>Date: <?= date("F j, Y, g:i a", strtotime($order['order_date'])) ?></p>
        </div>

        <div class="receipt-details">
            <div>
                <h3>Customer Details</h3>
                <p><strong><?= htmlspecialchars($order['full_name']) ?></strong><br>
                <?= htmlspecialchars($order['email']) ?></p>
            </div>
            <div>
                <h3>Order Summary</h3>
                <p>Status: <strong><?= ucfirst($order['status']) ?></strong><br>
                Payment: <strong><?= ucfirst($order['payment_method']) ?></strong></p>
            </div>
        </div>

        <table class="order-items">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Price</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php $total = 0; ?>
                <?php foreach ($items as $item): ?>
                    <?php
                        $img = $item['image'] ? '/tech-haven/' . ltrim($item['image'], '/') : 'https://placehold.co/60x60';
                        $subtotal = $item['price'] * $item['quantity'];
                        $total += $subtotal;
                    ?>
                    <tr>
                        <td><img src="<?= htmlspecialchars($img) ?>" alt=""> <?= htmlspecialchars($item['name']) ?></td>
                        <td><?= htmlspecialchars($item['quantity']) ?></td>
                        <td>₱<?= number_format($item['price'], 2) ?></td>
                        <td>₱<?= number_format($subtotal, 2) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="total-row">
                    <td colspan="3">Total</td>
                    <td>₱<?= number_format($total, 2) ?></td>
                </tr>
            </tbody>
        </table>

        <div class="receipt-actions">
            <button class="download-btn" id="download-pdf">
                <i class="fas fa-file-pdf"></i> Download as PDF
            </button>
            <a href="product.php" class="back-link"><i class="fas fa-arrow-left"></i> Continue Shopping</a>
        </div>
    </section>
</main>

<script>
document.getElementById("download-pdf").addEventListener("click", function() {
    const element = document.getElementById("receipt-content");

    // Optimized html2pdf options for better PDF output
    const opt = {
        margin: 0, // No margins for full-page capture
        filename: "receipt_<?= $order_id ?>.pdf",
        image: { type: "jpeg", quality: 0.98 },
        html2canvas: { scale: 2, useCORS: true, allowTaint: false },
        jsPDF: { unit: "in", format: "a4", orientation: "portrait" }
    };

    // Generate PDF with error handling
    html2pdf().set(opt).from(element).save().catch(function(error) {
        console.error("PDF generation failed:", error);
        alert("Failed to generate PDF. Please try again.");
    });
});
</script>

</body>
</html>