<?php
require_once __DIR__ . '/core/Cart.php';
require_once __DIR__ . '/core/db.php';
require_once __DIR__ . '/core/Inventory.php';

$cart = new Cart();

// Determine if request is AJAX
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
       || (isset($_REQUEST['ajax']) && $_REQUEST['ajax'] == '1')
       || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false)
       || (isset($_GET['action']) && in_array($_GET['action'], ['get_cart', 'json']));

// Handle GET AJAX fetch for cart data
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $isAjax) {
    header('Content-Type: application/json');
    $hydrated = $cart->getHydrated($db);
    echo json_encode([
        'success' => true,
        'cart_count' => $hydrated['count'],
        'items' => $hydrated['items'],
        'total' => $hydrated['total'],
        'formatted_total' => $hydrated['formatted_total']
    ]);
    exit;
}

// Handle POST actions (add to cart, update qty, remove, clear, checkout)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $product_id = (int)($_POST['product_id'] ?? 0);
    
    if ($action === 'add') {
        $quantity = max(1, (int)($_POST['quantity'] ?? 1));
        if ($product_id > 0) {
            $cart->add($product_id, $quantity);
            if ($isAjax) {
                header('Content-Type: application/json');
                $hydrated = $cart->getHydrated($db);
                echo json_encode([
                    'success' => true,
                    'message' => 'Item added to cart!',
                    'product_id' => $product_id,
                    'cart_count' => $hydrated['count'],
                    'items' => $hydrated['items'],
                    'total' => $hydrated['total'],
                    'formatted_total' => $hydrated['formatted_total']
                ]);
                exit;
            }
        } else {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'error' => 'Invalid product ID'
                ]);
                exit;
            }
        }

        // Non-AJAX fallback: return to referring catalog page
        $returnTo = !empty($_POST['return_to']) ? $_POST['return_to'] : ($_SERVER['HTTP_REFERER'] ?? 'category.php?cat=laptops');
        header('Location: ' . $returnTo);
        exit;
    } elseif ($action === 'update' && $product_id > 0) {
        $qty = (int)($_POST['quantity'] ?? 1);
        $cart->update($product_id, $qty);
        if ($isAjax) {
            header('Content-Type: application/json');
            $hydrated = $cart->getHydrated($db);
            echo json_encode([
                'success' => true,
                'message' => 'Quantity updated',
                'product_id' => $product_id,
                'cart_count' => $hydrated['count'],
                'items' => $hydrated['items'],
                'total' => $hydrated['total'],
                'formatted_total' => $hydrated['formatted_total']
            ]);
            exit;
        }
    } elseif ($action === 'remove' && $product_id > 0) {
        $cart->remove($product_id);
        if ($isAjax) {
            header('Content-Type: application/json');
            $hydrated = $cart->getHydrated($db);
            echo json_encode([
                'success' => true,
                'message' => 'Item removed',
                'product_id' => $product_id,
                'cart_count' => $hydrated['count'],
                'items' => $hydrated['items'],
                'total' => $hydrated['total'],
                'formatted_total' => $hydrated['formatted_total']
            ]);
            exit;
        }
    } elseif ($action === 'clear') {
        $cart->clear();
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Cart cleared',
                'cart_count' => 0,
                'items' => [],
                'total' => 0.0,
                'formatted_total' => '$0.00'
            ]);
            exit;
        }
    } elseif ($action === 'checkout') {
        header('Location: checkout.php');
        exit;
    }
    
    header('Location: cart.php');
    exit;
}

$hydrated = $cart->getHydrated($db);
$hydratedItems = $hydrated['items'];
$total = $hydrated['total'];


$pageTitle = 'Your Cart';
require __DIR__ . '/views/header.php';
?>

<div class="cart-container">
    <h2 style="font-size: 2rem; color: var(--text-color); margin-bottom: 2rem; font-family: 'Orbitron', sans-serif;">Your Cart</h2>
    
    <?php if (isset($_SESSION['checkout_success'])): ?>
        <?php unset($_SESSION['checkout_success']); ?>
        <div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 8px; margin-bottom: 2rem; border: 1px solid #c3e6cb; text-align: center;">
            <h3 style="margin-bottom: 0.5rem;">Order Successful!</h3>
            <p>Thank you for your purchase. The inventory has been updated.</p>
        </div>
    <?php endif; ?>

    <?php if (empty($hydratedItems)): ?>
        <p style="text-align: center; color: var(--light-text);">Your cart is empty.</p>
    <?php else: ?>
        <?php foreach ($hydratedItems as $item): ?>
            <div class="cart-item">
                <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['title']) ?>" loading='lazy' onerror="this.onerror=null; this.src='images/placeholder.svg';">
                <div class="cart-item-details">
                    <div class="cart-item-title"><?= htmlspecialchars($item['title']) ?></div>
                    <div class="cart-item-price">$<?= number_format($item['price'], 2) ?></div>
                </div>
                
                <div class="qty-controls">
                    <form method="POST" style="margin:0;">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                        <input type="hidden" name="quantity" value="<?= max(1, $item['qty'] - 1) ?>">
                        <button type="submit" class="qty-btn" <?= $item['qty'] <= 1 ? 'disabled style="opacity:0.5"' : '' ?>>-</button>
                    </form>
                    <span style="font-weight: bold; width:20px; text-align:center; color: var(--text-color);"><?= $item['qty'] ?></span>
                    <form method="POST" style="margin:0;">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                        <input type="hidden" name="quantity" value="<?= $item['qty'] + 1 ?>">
                        <button type="submit" class="qty-btn">+</button>
                    </form>
                </div>
                
                <form method="POST" style="margin:0;">
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                    <button type="submit" style="background:transparent; border:none; color:#ff003c; font-size:1.5rem; cursor:pointer;" title="Remove Item">&times;</button>
                </form>
            </div>
        <?php endforeach; ?>
        
        <div class="cart-total">
            Total: $<?= number_format($total, 2) ?>
        </div>
        
        <div style="margin-top: 1.5rem;">
            <a href="checkout.php" class="checkout-btn" style="text-decoration: none; text-align: center; display: block; box-sizing: border-box;">
                Proceed to Checkout &rarr;
            </a>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/views/footer.php'; ?>
