<?php
session_start();
require_once 'cart_function.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    
    $product_id = isset($_POST['product_id']) ? $_POST['product_id'] : 0;
    $quantity = isset($_POST['quantity']) ? $_POST['quantity'] : 1;
    
    $result = addToBag($product_id, $quantity);
    
    $_SESSION['success'] = $result['message'];
    if (!$result['success']) {
        $_SESSION['error'] = $result['message'];
        unset($_SESSION['success']);
    }
}

header("Location: bag.php");
exit;
?>