<?php

/**
 * Add an item to the shopping bag/cart
 * 
 * @param int $product_id The ID of the product to add
 * @param int $quantity The quantity to add (default: 1)
 * @return array ['success' => bool, 'message' => string, 'cart_total' => int]
 */
function addToBag($product_id, $quantity = 1) {
    // Validate product ID
    $product_id = intval($product_id);
    $quantity = intval($quantity);
    
    if ($product_id <= 0) {
        return [
            'success' => false,
            'message' => 'Invalid product.',
            'cart_total' => array_sum($_SESSION['cart'] ?? [])
        ];
    }
    
    if ($quantity <= 0) {
        return [
            'success' => false,
            'message' => 'Invalid quantity.',
            'cart_total' => array_sum($_SESSION['cart'] ?? [])
        ];
    }
    
    // Initialize cart if it doesn't exist
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Add or update item in cart
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id] += $quantity;
    } else {
        $_SESSION['cart'][$product_id] = $quantity;
    }
    
    return [
        'success' => true,
        'message' => "Item added to your bag.",
        'cart_total' => array_sum($_SESSION['cart'])
    ];
}

/**
 * Remove an item from the cart
 * 
 * @param int $product_id The ID of the product to remove
 * @return array ['success' => bool, 'message' => string]
 */
function removeFromBag($product_id) {
    $product_id = intval($product_id);
    
    if (!isset($_SESSION['cart'][$product_id])) {
        return [
            'success' => false,
            'message' => 'Item not found in cart.'
        ];
    }
    
    unset($_SESSION['cart'][$product_id]);
    
    return [
        'success' => true,
        'message' => 'Item removed from bag.'
    ];
}

/**
 * Update quantity of an item in the cart
 * 
 * @param int $product_id The ID of the product
 * @param int $quantity The new quantity
 * @return array ['success' => bool, 'message' => string]
 */
function updateBagQuantity($product_id, $quantity) {
    $product_id = intval($product_id);
    $quantity = intval($quantity);
    
    if (!isset($_SESSION['cart'][$product_id])) {
        return [
            'success' => false,
            'message' => 'Item not found in cart.'
        ];
    }
    
    if ($quantity <= 0) {
        return removeFromBag($product_id);
    }
    
    $_SESSION['cart'][$product_id] = $quantity;
    
    return [
        'success' => true,
        'message' => 'Cart updated.'
    ];
}

/**
 * Get cart total count
 * 
 * @return int Total items in cart
 */
function getCartTotal() {
    return array_sum($_SESSION['cart'] ?? []);
}

/**
 * Get cart contents with product details
 * 
 * @param PDO $pdo Database connection
 * @return array Array of cart items with details
 */
function getCartDetails($pdo) {
    if (empty($_SESSION['cart'])) {
        return [];
    }
    
    $ids = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $cart_items = [];
    foreach ($products as $product) {
        $cart_items[] = [
            'product' => $product,
            'quantity' => $_SESSION['cart'][$product['id']]
        ];
    }
    
    return $cart_items;
}

/**
 * Clear the entire cart
 * 
 * @return array ['success' => bool, 'message' => string]
 */
function clearBag() {
    $_SESSION['cart'] = [];
    return [
        'success' => true,
        'message' => 'Cart cleared.'
    ];
}
?>