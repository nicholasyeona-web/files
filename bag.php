<?php
session_start();
require_once 'cart_function.php';

$host    = 'localhost';
$db      = 'thread_shop';
$user = 'root';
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
    echo $e->getMessage();
    exit;
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: bag.php");
    exit;
}

// Handle quantity update from bag page
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_quantity'])) {
    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity']);
    
    if ($quantity <= 0) {
        removeFromBag($product_id);
        $_SESSION['success'] = "Item removed from bag.";
    } else {
        updateBagQuantity($product_id, $quantity);
        $_SESSION['success'] = "Quantity updated.";
    }
}

// Handle remove from bag
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_item'])) {
    $product_id = intval($_POST['product_id']);
    removeFromBag($product_id);
    $_SESSION['success'] = "Item removed from bag.";
}

// Handle place order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    if (!isset($_SESSION['user']) || !isset($_SESSION['user']['id'])) {
        $_SESSION['error'] = "Please sign in to complete your order.";
        header("Location: product.php#login-modal");
        exit;
    }

    $user_id = $_SESSION['user']['id'];
    $cart_details = getCartDetails($pdo);
    
    if (empty($cart_details)) {
        $_SESSION['error'] = "Your bag is empty.";
        header("Location: bag.php");
        exit;
    }

    // Calculate totals
    $subtotal = 0;
    foreach ($cart_details as $item) {
        $price = (!empty($item['product']['sale_price']) && $item['product']['sale_price'] > 0) 
                 ? $item['product']['sale_price'] 
                 : $item['product']['price'];
        $subtotal += $price * $item['quantity'];
    }
    
    $tax = $subtotal * 0.1; // 10% tax
    $shipping = 15.00;
    $total = $subtotal + $tax + $shipping;

    try {
        $pdo->beginTransaction();

        // Insert into orders table
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, subtotal, shipping, total, status, created_at) VALUES (?, ?, ?, ?, 'pending', NOW())");
        $stmt->execute([$user_id, $subtotal, $shipping, $total]);
        $order_id = $pdo->lastInsertId();

        // Insert into order_items table
        $stmt_item = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
        foreach ($cart_details as $item) {
            $price = (!empty($item['product']['sale_price']) && $item['product']['sale_price'] > 0) 
                     ? $item['product']['sale_price'] 
                     : $item['product']['price'];
            $stmt_item->execute([$order_id, $item['product']['id'], $item['quantity'], $price]);
        }

        $pdo->commit();

        // Clear cart
        $_SESSION['cart'] = [];

        // Redirect to order confirmation
        header("Location: order_confirmation.php?order_id=" . $order_id);
        exit;

        } catch (\Exception $e) {
        $pdo->rollBack();
        die($e->getMessage());
    }
}
// Get cart items with details
$cart_items = getCartDetails($pdo);
$cart_total_items = getCartTotal();

// Calculate totals
$subtotal = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['product']['price'] * $item['quantity'];
}

$tax = $subtotal * 0.1; // 10% tax
$shipping = empty($cart_items) ? 0 : 15; // Fixed $15 shipping
$total = $subtotal + $tax + $shipping;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Bag — THREAD</title>
    <link rel="stylesheet" href="bag.css"/>
    <link rel="preconnect" href="https://fonts.googleapis.com"/>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
    <style>
        
        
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
                    <span class="auth-divider">/</span>
                    <a href="product.php#signup-modal" class="nav-auth-btn">Sign Up</a>
                <?php endif; ?>

                <a href="bag.php" class="nav-cart-icon">
                    BAG&nbsp;<span class="cart-count">(<?= $cart_total_items ?>)</span>
                </a>
            </div>
        </div>
    </header>

    <div class="container">
        <!-- ALERTS -->
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error"><?= ($_SESSION['error']); unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?= ($_SESSION['success']); unset($_SESSION['success']); ?></div>
        <?php endif; ?>

        <!-- BAG PAGE -->
        <div class="bag-container">
            <div class="bag-header">
                <h1>Your Bag</h1>
            </div>

            <?php if (empty($cart_items)): ?>
                <!-- EMPTY BAG -->
                <div class="empty-bag">
                    <h2>Your bag is empty</h2>
                    <p>Continue shopping to add items to your bag.</p>
                    <br>
                    <a href="product.php">← Back to Shop</a>
                </div>

            <?php else: ?>
                <!-- BAG WITH ITEMS -->
                <div class="bag-content">
                    <!-- LEFT: ITEMS LIST -->
                    <div class="bag-items-section">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="bag-item">
                                <img src="<?= trim($item['product']['image_path'], "'") ?>" 
                                     alt="<?= $item['product']['title'] ?>" 
                                     class="bag-item-image">
                                
                                <div class="bag-item-details">
                                    <div class="bag-item-title"><?= $item['product']['title'] ?></div>
                                    <div class="bag-item-price">
                                        $<?= number_format($item['product']['price'], 2) ?>
                                    </div>
                                    <div class="bag-item-price" style="color: #999; font-size: 12px;">
                                        SKU: <?= $item['product']['id'] ?>
                                    </div>
                                </div>

                                <div class="bag-item-controls">
                                    <form method="POST" style="display: flex; gap: 8px; align-items: center; width: 100%;">
                                        <div class="quantity-control">
                                            <button type="button" onclick="decreaseQty(this)">−</button>
                                            <input type="number" 
                                                   name="quantity" 
                                                   value="<?= $item['quantity'] ?>" 
                                                   min="1" 
                                                   onchange="submitQuantityForm(this)">
                                            <button type="button" onclick="increaseQty(this)">+</button>
                                        </div>
                                        <input type="hidden" name="product_id" value="<?= $item['product']['id'] ?>">
                                        <button type="submit" name="update_quantity" style="display: none;"></button>
                                    </form>
                                    
                                    <form method="POST" style="width: 100%;">
                                        <input type="hidden" name="product_id" value="<?= $item['product']['id'] ?>">
                                        <button type="submit" name="remove_item" class="remove-btn">Remove</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- RIGHT: ORDER SUMMARY -->
                    <div class="order-summary">
                        <h2>Order Summary</h2>
                        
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
                            <?php if (!isset($_SESSION['user'])): ?>
                                <a href="product.php?redirect=bag.php#login-modal" class="checkout-btn">Sign In to Checkout</a>
                            <?php else: ?>
                                <form method="POST">
                                    <button type="submit" name="place_order" class="checkout-btn">Place Order</button>
                                </form>
                            <?php endif; ?>

                        <div class="continue-shopping">
                            <a href="product.php#featured">← Continue Shopping</a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function increaseQty(btn) {
            const input = btn.parentElement.querySelector('input[name="quantity"]');
            input.value = parseInt(input.value) + 1;
        }

        function decreaseQty(btn) {
            const input = btn.parentElement.querySelector('input[name="quantity"]');
            if (parseInt(input.value) > 1) {
                input.value = parseInt(input.value) - 1;
            }
        }

        function submitQuantityForm(input) {
            input.parentElement.parentElement.querySelector('button[name="update_quantity"]').click();
        }
    </script>
</body>
</html>