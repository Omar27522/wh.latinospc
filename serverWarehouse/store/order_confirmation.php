<?php
// order_confirmation.php
// Official Order Receipt & Fulfillment Confirmation Page for LatinosPC Store
require_once __DIR__ . '/core/StoreAuth.php';
require_once __DIR__ . '/core/Order.php';
require_once __DIR__ . '/core/Inventory.php';

StoreAuth::initSession();

$orderNumber = trim($_GET['order'] ?? '');
if (empty($orderNumber)) {
    header('Location: index.php');
    exit;
}

$orderModel = new Order();
$order = $orderModel->getOrderByNumber($orderNumber);

if (!$order) {
    header('Location: index.php');
    exit;
}

$isLoggedIn = StoreAuth::isLoggedIn();
$pageTitle = 'Order Confirmed - #' . $order['order_number'];
$activeCategory = 'cart';
require __DIR__ . '/views/header.php';
?>

<div class="confirmation-container">
    <div class="confirmation-card">
        <div class="confirmation-banner">
            <div class="confirmation-icon">🎉</div>
            <h1 class="confirmation-title">Hardware Acquisition Confirmed!</h1>
            <p class="confirmation-subtitle">
                Thank you for your order, <strong><?= htmlspecialchars($order['customer_name']) ?></strong>.
                We have registered your hardware order and assigned reference <strong>#<?= htmlspecialchars($order['order_number']) ?></strong>.
            </p>
        </div>

        <div class="confirmation-details-grid">
            <div class="confirmation-meta-box">
                <span class="meta-label">Order Reference</span>
                <span class="meta-value highlight">#<?= htmlspecialchars($order['order_number']) ?></span>
            </div>
            <div class="confirmation-meta-box">
                <span class="meta-label">Order Date</span>
                <span class="meta-value"><?= date('M j, Y, g:i a', strtotime($order['created_at'])) ?></span>
            </div>
            <div class="confirmation-meta-box">
                <span class="meta-label">Fulfillment Status</span>
                <span class="meta-value status-badge"><?= htmlspecialchars($order['status']) ?></span>
            </div>
            <div class="confirmation-meta-box">
                <span class="meta-label">Customer Email</span>
                <span class="meta-value"><?= htmlspecialchars($order['email']) ?></span>
            </div>
        </div>

        <!-- Shipping Destination -->
        <div class="confirmation-address-box">
            <h3 class="box-title">📍 Dispatch &amp; Delivery Destination</h3>
            <p class="address-text">
                <strong><?= htmlspecialchars($order['customer_name']) ?></strong><br>
                <?= nl2br(htmlspecialchars($order['shipping_address'])) ?><br>
                <?php if (!empty($order['phone'])): ?>
                    <span>Phone: <?= htmlspecialchars($order['phone']) ?></span>
                <?php endif; ?>
            </p>
            <?php if (!empty($order['notes'])): ?>
                <p class="notes-text">
                    <strong>Special Instructions:</strong> <?= htmlspecialchars($order['notes']) ?>
                </p>
            <?php endif; ?>
        </div>

        <!-- Ordered Items Table -->
        <div class="confirmation-items-box">
            <h3 class="box-title">📦 Ordered Hardware Manifest</h3>
            <div class="confirmation-items-list">
                <?php foreach ($order['items'] as $item): ?>
                    <div class="conf-item-row">
                        <div class="conf-item-img">
                            <img src="<?= htmlspecialchars(Inventory::resolveImagePath($item['image_path'])) ?>" alt="<?= htmlspecialchars($item['product_title']) ?>" onerror="this.onerror=null; this.src='images/placeholder.svg';">
                        </div>
                        <div class="conf-item-details">
                            <h4 class="conf-item-name"><?= htmlspecialchars($item['product_title']) ?></h4>
                            <span class="conf-item-qty">Qty: <?= (int)$item['quantity'] ?> &times; $<?= number_format((float)$item['price'], 2) ?></span>
                        </div>
                        <div class="conf-item-subtotal">
                            $<?= number_format((float)$item['subtotal'], 2) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="conf-total-row">
                <span>Total Amount Paid / Due:</span>
                <strong>$<?= number_format((float)$order['total_amount'], 2) ?></strong>
            </div>
        </div>

        <div class="confirmation-actions">
            <button type="button" class="conf-btn-secondary" onclick="window.print()">
                🖨️ Print Receipt
            </button>
            <?php if ($isLoggedIn): ?>
                <a href="account.php" class="conf-btn-primary">
                    👤 View in My Account Orders
                </a>
            <?php else: ?>
                <a href="index.php" class="conf-btn-primary">
                    🛒 Continue Browsing Hardware
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/views/footer.php'; ?>
