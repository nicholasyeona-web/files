<?php
session_start();
require_once 'cart_function.php';

$host    = 'localhost';
$db      = 'thread_shop';
$user    = 'root';
$pass    = '';
$charset = 'utf8mb4';

$dsn     = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("Database connection error: " . $e->getMessage());
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: product.php");
    exit;
}

// Get order ID from URL
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if ($order_id <= 0) {
    header("Location: product.php");
    exit;
}

// Fetch order details
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$user_id = isset($_SESSION['user']) && isset($_SESSION['user']['id']) ? $_SESSION['user']['id'] : 0;
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch();

if (!$order) {
    header("Location: product.php");
    exit;
}

// Fetch order items
$stmt = $pdo->prepare("
    SELECT oi.*, p.title, p.image_path 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?
");
$stmt->execute([$order_id]);
$order_items = $stmt->fetchAll();

// Get totals from stored order (don't recalculate - they may differ from current prices)
$subtotal = $order['subtotal'];
$shipping = $order['shipping'];
$total = $order['total'];

// Calculate tax based on stored subtotal
$tax = $subtotal * 0.1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation — THREAD</title>
    <link rel="stylesheet" href="b.css"/>
    <link rel="preconnect" href="https://fonts.googleapis.com"/>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
    <style>
        
        .confirmation-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 60px 20px;
        }

        .confirmation-header {
            text-align: center;
            margin-bottom: 50px;
        }

        .confirmation-icon {
            font-size: 60px;
            margin-bottom: 20px;
        }

        .confirmation-header h1 {
            font-size: 32px;
            margin-bottom: 10px;
            font-weight: 300;
            letter-spacing: 2px;
        }

        .confirmation-header p {
            font-size: 16px;
            color: #666;
            margin-bottom: 30px;
        }

        .order-number {
            background: #f5f5f5;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 40px;
            text-align: center;
        }

        .order-number-label {
            font-size: 12px;
            color: #999;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }

        .order-number-value {
            font-size: 28px;
            font-weight: 500;
            color: #222;
            font-family: 'Courier New', monospace;
        }

        .confirmation-section {
            margin-bottom: 40px;
            border-bottom: 1px solid #fffdfd;
            padding-bottom: 30px;
        }

        .confirmation-section:last-child {
            border-bottom: none;
        }

        .section-title {
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #f0f0f0;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .order-item {
            display: grid;
            grid-template-columns: 100px 1fr auto;
            gap: 20px;
            margin-bottom: 20px;
            align-items: start;
        }

        .order-item-image {
            width: 100px;
            height: 120px;
            object-fit: cover;
            border-radius: 4px;
            background: #f5f5f5;
        }

        .order-item-details {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .order-item-title {
            font-size: 16px;
            font-weight: 500;
            color: #999;
            padding-left:10px;
        }

        .order-item-qty {
            font-size: 14px;
            color: #666;
            padding-left:15px;
        }

        .order-item-price {
            text-align: right;
        }

        .order-item-price-label {
            font-size: 12px;
            color: #999;
        }

        .order-item-price-value {
            font-size: 16px;
            font-weight: 500;
            color: #5b5b5b;
        }

        .summary-table {
            width: 100%;
            margin-bottom: 20px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            font-size: 14px;
            border-bottom: 1px solid #f0f0f0;
        }

        .summary-row.total {
            font-size: 16px;
            font-weight: 500;
            color: #f0f0f0;
            border-bottom: none;
            padding-top: 15px;
        }

        .order-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-bottom: 30px;
        }

        .info-block {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .info-label {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #999;
            font-weight: 600;
        }

        .info-value {
            font-size: 14px;
            color: #d6d5d5;
        }

        .action-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 40px;
        }

        .btn {
            padding: 16px;
            border-radius: 4px;
            text-decoration: none;
            text-align: center;
            font-weight: 500;
            letter-spacing: 1px;
            font-size: 14px;
            cursor: pointer;
            border: none;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #222;
            color: white;
        }

        .btn-primary:hover {
            background: #000;
        }

        .btn-secondary {
            background: #f5f5f5;
            color: #222;
            text-decoration: none;
        }

        .btn-secondary:hover {
            background: #e0e0e0;
        }

        @media (max-width: 768px) {
            .order-info {
                grid-template-columns: 1fr;
            }

            .action-buttons {
                grid-template-columns: 1fr;
            }

            .order-item {
                grid-template-columns: 80px 1fr;
            }

            .order-item-price {
                grid-column: 2;
                text-align: right;
            }
        }
    </style>
</head>
<body>
    <!-- HEADER -->
    <header>
        <div class="navbar">
            <div class="logo">
                <a href="product.php"><span class="logo-text">THREAD</span></a>
            </div>

            <div class="auth-cart-nav">
                <?php if (isset($_SESSION['user'])): ?>
                    <span class="user-greeting">
                        Hi, <?= ($_SESSION['user']['name']) ?>
                    </span>
                    <a href="?logout=1" class="nav-auth-btn">Logout</a>
                <?php else: ?>
                    <a href="product.php#login-modal" class="nav-auth-btn">Login</a>
                <?php endif; ?>

                <a href="bag.php" class="nav-cart-icon">
                    BAG&nbsp;<span class="cart-count">(<?= getCartTotal() ?>)</span>
                </a>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="confirmation-container">
            <!-- CONFIRMATION HEADER -->
            <div class="confirmation-header">
                <div class="confirmation-icon">✓</div>
                <h1>Order Confirmed</h1>
                <p>Thank you for your purchase! Your order has been placed successfully.</p>
            </div>

            <!-- ORDER NUMBER -->
            <div class="order-number">
                <div class="order-number-label">Order Number</div>
                <div class="order-number-value">#<?= str_pad($order['id'], 8, '0', STR_PAD_LEFT) ?></div>
            </div>

            <!-- ORDER ITEMS -->
            <div class="confirmation-section">
                <div class="section-title">Items Ordered</div>
                <?php foreach ($order_items as $item): ?>
                    <div class="order-item">
                        <img src="<?= trim($item['image_path'], "'") ?>" 
                             alt="<?= $item['title'] ?>" 
                             class="order-item-image">
                        <div class="order-item-details">
                            <div class="order-item-title"><?= $item['title'] ?></div>
                            <div class="order-item-qty">Quantity: <?= $item['quantity'] ?></div>
                        </div>
                        <div class="order-item-price">
                            <div class="order-item-price-label">Price</div>
                            <div class="order-item-price-value">$<?= number_format($item['unit_price'] * $item['quantity'], 2) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- PRICE SUMMARY -->
            <div class="confirmation-section">
                <div class="section-title">Order Summary</div>
                <div class="summary-table">
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span>$<?= number_format($subtotal, 2) ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Tax (10%)</span>
                        <span>$<?= number_format($tax, 2) ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Shipping</span>
                        <span>$<?= number_format($shipping, 2) ?></span>
                    </div>
                    <div class="summary-row total">
                        <span>Total</span>
                        <span>$<?= number_format($total, 2) ?></span>
                    </div>
                </div>
            </div>

            <!-- ORDER INFO -->
            <div class="confirmation-section">
                <div class="section-title">Order Information</div>
                <div class="order-info">
                    <div class="info-block">
                        <div class="info-label">Order Date</div>
                        <div class="info-value"><?= date('M d, Y \a\t g:i A', strtotime($order['created_at'])) ?></div>
                    </div>
                    <div class="info-block">
                        <div class="info-label">Status</div>
                        <div class="info-value" style="text-transform: capitalize;">
                            <?= $order['status'] ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ACTION BUTTONS -->
            <div class="action-buttons">
                <a href="product.php" class="btn btn-secondary">Continue Shopping</a>
                <a href="my_orders.php" class="btn btn-primary">View All Orders</a>
            </div>
        </div>
    </div>
</body>
</html>