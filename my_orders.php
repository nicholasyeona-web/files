<?php
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: product.php#login-modal");
    exit;
}

$host = 'localhost';
$db = 'thread_shop';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch(PDOException $e) {
    die($e->getMessage());
}

$user_id = $_SESSION['user']['id'];

$stmt = $pdo->prepare("
    SELECT *
    FROM orders
    WHERE user_id = ?
    ORDER BY id DESC
");

$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Orders</title>
    <style>
        body{
            font-family:Arial,sans-serif;
            padding:40px;
            background:#111;
            color:white;
        }

        table{
            width:100%;
            border-collapse:collapse;
            margin-top:20px;
        }

        th,td{
            border:1px solid #333;
            padding:12px;
            text-align:left;
        }

        th{
            background:#222;
        }

        tr:nth-child(even){
            background:#1a1a1a;
        }

        a{
            color:#f0c040;
        }
    </style>
</head>
<body>

<h1>My Orders</h1>

<?php if(empty($orders)): ?>

    <p>No orders found.</p>

<?php else: ?>

<table>
    <tr>
        <th>Order ID</th>
        <th>Date</th>
        <th>Total</th>
        <th>Status</th>
        <th>Details</th>
    </tr>

    <?php foreach($orders as $order): ?>

    <tr>
        <td>#<?= $order['id'] ?></td>
        <td><?= $order['created_at'] ?></td>
        <td>$<?= number_format($order['total'],2) ?></td>
        <td><?= ucfirst($order['status']) ?></td>
        <td>
            <a href="order_confirmation.php?order_id=<?= $order['id'] ?>">
                View
            </a>
        </td>
    </tr>

    <?php endforeach; ?>

</table>

<?php endif; ?>

<br>
<a href="product.php">← Back to Shop</a>

</body>
</html>