<?php
// core/Cart.php

class Cart {
    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
    }

    /**
     * Add a product ID to the cart
     */
    public function add($productId, $quantity = 1) {
        if (isset($_SESSION['cart'][$productId])) {
            $_SESSION['cart'][$productId] += $quantity;
        } else {
            $_SESSION['cart'][$productId] = $quantity;
        }
    }

    /**
     * Update product quantity
     */
    public function update($productId, $quantity) {
        if ($quantity <= 0) {
            $this->remove($productId);
        } else {
            $_SESSION['cart'][$productId] = $quantity;
        }
    }

    /**
     * Remove a product completely from the cart
     */
    public function remove($productId) {
        if (isset($_SESSION['cart'][$productId])) {
            unset($_SESSION['cart'][$productId]);
        }
    }

    /**
     * Clear the cart
     */
    public function clear() {
        $_SESSION['cart'] = [];
    }

    /**
     * Get the total number of items in the cart
     */
    public function getCount() {
        return array_sum($_SESSION['cart']);
    }

    /**
     * Get raw cart items [id => quantity]
     */
    public function getItems() {
        return $_SESSION['cart'];
    }

    /**
     * Get fully hydrated cart items from the database with calculated subtotals
     */
    public function getHydrated($db) {
        require_once __DIR__ . '/Inventory.php';

        $cartItems = $this->getItems();
        $hydratedItems = [];
        $total = 0.0;

        if (!empty($cartItems)) {
            $ids = array_keys($cartItems);
            $placeholders = str_repeat('?,', count($ids) - 1) . '?';

            $stmt = $db->prepare("
                SELECT 
                    i.id,
                    i.brand || ' ' || i.model as title,
                    i.price,
                    i.quantity as stock_quantity,
                    i.sector as category,
                    COALESCE(pp.optimized_path, lp.optimized_path) as image
                FROM inventory i
                LEFT JOIN (
                    SELECT item_id, optimized_path FROM product_photos WHERE is_primary = 1
                ) pp ON i.id = pp.item_id
                LEFT JOIN location_photos lp ON i.location_code = lp.location_code
                WHERE i.id IN ($placeholders)
                GROUP BY i.id
            ");
            $stmt->execute($ids);
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $prodMap = [];
            foreach ($products as $p) {
                $prodMap[$p['id']] = $p;
            }

            foreach ($cartItems as $pid => $qty) {
                if (!isset($prodMap[$pid])) continue;
                $p = $prodMap[$pid];
                $price = (float)$p['price'];
                $subtotal = $price * (int)$qty;
                $total += $subtotal;

                $hydratedItems[] = [
                    'id' => (int)$p['id'],
                    'title' => $p['title'] ?: 'Hardware Item',
                    'category' => $p['category'] ?? 'Hardware',
                    'price' => $price,
                    'formatted_price' => '$' . number_format($price, 2),
                    'qty' => (int)$qty,
                    'stock_quantity' => (int)($p['stock_quantity'] ?? 1),
                    'subtotal' => $subtotal,
                    'formatted_subtotal' => '$' . number_format($subtotal, 2),
                    'image' => Inventory::resolveImagePath($p['image'] ?? '')
                ];
            }
        }

        return [
            'count' => $this->getCount(),
            'items' => $hydratedItems,
            'total' => $total,
            'formatted_total' => '$' . number_format($total, 2)
        ];
    }
}

