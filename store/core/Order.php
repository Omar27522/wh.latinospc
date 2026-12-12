<?php
// core/Order.php
/**
 * LatinosPC Store - Order Processing & Fulfillment Model
 * Manages orders for both registered customers and guest shoppers.
 */

require_once __DIR__ . '/StoreAuth.php';
require_once __DIR__ . '/Inventory.php';

class Order {
    private PDO $usersDb;
    private PDO $whDb;

    public function __construct(?PDO $usersDb = null, ?PDO $whDb = null) {
        $this->usersDb = $usersDb ?: StoreAuth::getDb();
        if ($whDb) {
            $this->whDb = $whDb;
        } else {
            require __DIR__ . '/db.php';
            $this->whDb = $db;
        }
    }

    /**
     * Generate unique, human-friendly order reference number
     */
    public static function generateOrderNumber(): string {
        return 'LPC-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    }

    /**
     * Create an order atomically
     *
     * @param array $data Customer details, address, totals, and items
     * @return array [success => bool, order_id => int, order_number => string, error => string|null]
     */
    public function createOrder(array $data): array {
        $items = $data['items'] ?? [];
        if (empty($items)) {
            return ['success' => false, 'error' => 'Your cart is empty.'];
        }

        $userId = !empty($data['user_id']) ? (int)$data['user_id'] : null;
        $isGuest = empty($userId) ? 1 : 0;
        $customerName = trim($data['customer_name'] ?? '');
        $email = trim($data['email'] ?? '');
        $phone = trim($data['phone'] ?? '');
        $address = trim($data['shipping_address'] ?? '');
        $total = (float)($data['total_amount'] ?? 0);
        $notes = trim($data['notes'] ?? '');

        if (empty($customerName)) {
            return ['success' => false, 'error' => 'Customer name is required.'];
        }
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'A valid email address is required for order confirmation.'];
        }
        if (empty($address)) {
            return ['success' => false, 'error' => 'Delivery address is required.'];
        }

        $orderNumber = self::generateOrderNumber();

        $this->usersDb->beginTransaction();
        try {
            // 1. Insert Master Order Record
            $stmt = $this->usersDb->prepare("
                INSERT INTO orders (order_number, user_id, is_guest, customer_name, email, phone, shipping_address, total_amount, status, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Confirmed', ?)
            ");
            $stmt->execute([
                $orderNumber,
                $userId,
                $isGuest,
                $customerName,
                $email,
                $phone,
                $address,
                $total,
                $notes
            ]);
            $orderId = (int)$this->usersDb->lastInsertId();

            // 2. Insert Order Items & Deduct Physical Warehouse Inventory
            $stmtItem = $this->usersDb->prepare("
                INSERT INTO order_items (order_id, product_id, product_title, price, quantity, subtotal, image_path)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $inventory = new Inventory($this->whDb);

            foreach ($items as $item) {
                $pid = (int)($item['id'] ?? 0);
                $title = $item['title'] ?? 'Hardware Item';
                $price = (float)($item['price'] ?? 0);
                $qty = max(1, (int)($item['qty'] ?? 1));
                $subtotal = $price * $qty;
                $imgPath = $item['image'] ?? '';

                $stmtItem->execute([
                    $orderId,
                    $pid,
                    $title,
                    $price,
                    $qty,
                    $subtotal,
                    $imgPath
                ]);

                // Reduce inventory stock in warehouse.db
                if ($pid > 0) {
                    $inventory->reduceQuantity($pid, $qty);
                }
            }

            $this->usersDb->commit();

            return [
                'success' => true,
                'order_id' => $orderId,
                'order_number' => $orderNumber
            ];
        } catch (Throwable $e) {
            if ($this->usersDb->inTransaction()) {
                $this->usersDb->rollBack();
            }
            return ['success' => false, 'error' => 'Order processing failed: ' . $e->getMessage()];
        }
    }

    /**
     * Fetch order details by order reference number
     */
    public function getOrderByNumber(string $orderNumber): ?array {
        $stmt = $this->usersDb->prepare("SELECT * FROM orders WHERE order_number = ? LIMIT 1");
        $stmt->execute([$orderNumber]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            return null;
        }

        $stmtItems = $this->usersDb->prepare("SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC");
        $stmtItems->execute([(int)$order['id']]);
        $order['items'] = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

        return $order;
    }

    /**
     * Fetch all past orders for a registered user
     */
    public function getUserOrders(int $userId): array {
        $stmt = $this->usersDb->prepare("
            SELECT * FROM orders 
            WHERE user_id = ? 
            ORDER BY created_at DESC
        ");
        $stmt->execute([(int)$userId]);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($orders as &$ord) {
            $stmtItems = $this->usersDb->prepare("SELECT * FROM order_items WHERE order_id = ?");
            $stmtItems->execute([(int)$ord['id']]);
            $ord['items'] = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
        }

        return $orders;
    }
}
