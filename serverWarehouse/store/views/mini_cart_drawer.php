<?php
// views/mini_cart_drawer.php
// Slide-Out Mini-Cart Drawer (Phase 3.1)
// Clean, frictionless cart management with live AJAX updates

require_once __DIR__ . '/../core/Cart.php';
require_once __DIR__ . '/../core/db.php';

if (!isset($cart)) {
    $cart = new Cart();
}

$hydrated = $cart->getHydrated($db);
$cartCount = $hydrated['count'];
$hydratedItems = $hydrated['items'];
$cartTotal = $hydrated['total'];
?>
<!-- Slide-Out Mini-Cart Drawer -->
<div id="miniCartDrawer" class="mini-cart-drawer" style="display: none;" inert role="dialog" aria-labelledby="miniCartTitle">
    <div class="mini-cart-backdrop" onclick="closeCartDrawer()"></div>
    <div class="mini-cart-dialog" role="document">
        
        <!-- Header -->
        <div class="mini-cart-header">
            <div class="mini-cart-title-wrap">
                <span class="mini-cart-icon">🛒</span>
                <div>
                    <h2 id="miniCartTitle" class="mini-cart-title">Your Cart</h2>
                    <span class="mini-cart-item-count" id="miniCartItemCount">
                        <?= $cartCount ?> <?= $cartCount === 1 ? 'item' : 'items' ?>
                    </span>
                </div>
            </div>
            <button type="button" class="mini-cart-close" onclick="closeCartDrawer()" aria-label="Close cart">&times;</button>
        </div>

        <!-- Notification Banner / Toast inside drawer -->
        <div id="miniCartAlert" class="mini-cart-alert" style="display: none;"></div>

        <!-- Scrollable Items Container -->
        <div class="mini-cart-body" id="miniCartBody">
            <!-- Empty State -->
            <div id="miniCartEmpty" class="mini-cart-empty" style="<?= empty($hydratedItems) ? '' : 'display: none;' ?>">
                <div class="mini-cart-empty-icon">🛍️</div>
                <h3 class="mini-cart-empty-title">Your cart is empty</h3>
                <p class="mini-cart-empty-desc">Explore certified refurbished computers, enterprise hardware, and clearance electronics.</p>
                <div class="mini-cart-empty-links">
                    <a href="category.php?cat=laptops" class="mini-cart-chip" onclick="closeCartDrawer()">💻 Laptops</a>
                    <a href="category.php?cat=desktops" class="mini-cart-chip" onclick="closeCartDrawer()">🖥️ Desktops</a>
                    <a href="category.php?cat=servers" class="mini-cart-chip" onclick="closeCartDrawer()">🗄️ Servers</a>
                    <a href="category.php?cat=parts" class="mini-cart-chip" onclick="closeCartDrawer()">🔌 Parts</a>
                </div>
            </div>

            <!-- Items List -->
            <div id="miniCartList" class="mini-cart-list" style="<?= empty($hydratedItems) ? 'display: none;' : '' ?>">
                <?php foreach ($hydratedItems as $item): ?>
                    <div class="mini-cart-item" id="mini-cart-item-<?= (int)$item['id'] ?>" data-product-id="<?= (int)$item['id'] ?>">
                        <div class="mini-cart-img-wrap">
                            <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['title']) ?>" class="mini-cart-img" loading="lazy" onerror="this.onerror=null; this.src='images/placeholder.svg';">
                        </div>
                        <div class="mini-cart-info">
                            <div class="mini-cart-item-header">
                                <h4 class="mini-cart-item-title"><?= htmlspecialchars($item['title']) ?></h4>
                                <button type="button" class="mini-cart-item-remove" onclick="removeCartItem(<?= (int)$item['id'] ?>)" title="Remove item" aria-label="Remove item">&times;</button>
                            </div>
                            <div class="mini-cart-item-meta">
                                <span class="mini-cart-unit-price">$<?= number_format((float)$item['price'], 2) ?> each</span>
                                <?php if (($item['stock_quantity'] ?? 0) <= 2 && ($item['stock_quantity'] ?? 0) > 0): ?>
                                    <span class="mini-cart-urgency">🔥 Only <?= (int)$item['stock_quantity'] ?> left</span>
                                <?php endif; ?>
                            </div>
                            <div class="mini-cart-item-actions">
                                <div class="mini-cart-qty-stepper">
                                    <button type="button" class="mini-cart-qty-btn" onclick="updateCartItemQty(<?= (int)$item['id'] ?>, <?= max(0, $item['qty'] - 1) ?>)" aria-label="Decrease quantity">&minus;</button>
                                    <span class="mini-cart-qty-num" id="miniCartQty-<?= (int)$item['id'] ?>"><?= (int)$item['qty'] ?></span>
                                    <button type="button" class="mini-cart-qty-btn" onclick="updateCartItemQty(<?= (int)$item['id'] ?>, <?= $item['qty'] + 1 ?>)" aria-label="Increase quantity">+</button>
                                </div>
                                <div class="mini-cart-item-subtotal" id="miniCartSubtotal-<?= (int)$item['id'] ?>">
                                    $<?= number_format((float)$item['subtotal'], 2) ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Sticky Footer -->
        <div class="mini-cart-footer" id="miniCartFooter" style="<?= empty($hydratedItems) ? 'display: none;' : '' ?>">
            <div class="mini-cart-badge-strip">
                <span>🛡️ Certified As-Is Hardware</span>
                <span>⚡ Instant Dispatch</span>
            </div>
            
            <div class="mini-cart-subtotal-row">
                <span class="mini-cart-subtotal-label">Subtotal</span>
                <span class="mini-cart-subtotal-val" id="miniCartTotal">$<?= number_format($cartTotal, 2) ?></span>
            </div>
            <p class="mini-cart-disclaimer">Taxes, shipping, and pickup options calculated at checkout.</p>
            
            <div class="mini-cart-action-group">
                <a href="checkout.php" class="mini-cart-checkout-btn">
                    <span>Proceed to Checkout</span>
                    <span class="checkout-arrow">&rarr;</span>
                </a>
                <div class="mini-cart-secondary-actions">
                    <a href="cart.php" class="mini-cart-view-link">View Full Cart</a>
                    <button type="button" class="mini-cart-clear-btn" onclick="clearCart()">Clear Cart</button>
                </div>
            </div>
        </div>

    </div>
</div>
