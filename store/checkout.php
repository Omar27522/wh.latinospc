<?php
// checkout.php
// Streamlined Express & Guest Checkout Controller for LatinosPC Store
require_once __DIR__ . '/core/StoreAuth.php';
require_once __DIR__ . '/core/Cart.php';
require_once __DIR__ . '/core/db.php';
require_once __DIR__ . '/core/Inventory.php';
require_once __DIR__ . '/core/Order.php';

StoreAuth::initSession();
$cart = new Cart();
$inventory = new Inventory($db);
$orderModel = new Order(StoreAuth::getDb(), $db);

$isLoggedIn = StoreAuth::isLoggedIn();
$user = $isLoggedIn ? StoreAuth::getCurrentUserDetails() : null;

// Determine items being acquired: either direct buy-now item or cart contents
$isBuyNow = isset($_GET['buy_now']) && (int)$_GET['buy_now'] > 0;
$items = [];
$total = 0;

if ($isBuyNow) {
    $buyId = (int)$_GET['buy_now'];
    $stmt = $db->prepare("
        SELECT 
            i.id,
            i.brand || ' ' || i.model as title,
            i.price,
            COALESCE(pp.optimized_path, lp.optimized_path) as image
        FROM inventory i
        LEFT JOIN (
            SELECT item_id, optimized_path FROM product_photos WHERE is_primary = 1
        ) pp ON i.id = pp.item_id
        LEFT JOIN location_photos lp ON i.location_code = lp.location_code
        WHERE i.id = ?
        LIMIT 1
    ");
    $stmt->execute([$buyId]);
    $prod = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($prod) {
        $price = (float)$prod['price'];
        $total = $price;
        $items[] = [
            'id' => $prod['id'],
            'title' => $prod['title'] ?: 'Hardware Item',
            'price' => $price,
            'qty' => 1,
            'subtotal' => $price,
            'image' => Inventory::resolveImagePath($prod['image'] ?? '')
        ];
    }
} else {
    $hydrated = $cart->getHydrated($db);
    $items = $hydrated['items'];
    $total = $hydrated['total'];
}

// If no items, send back to cart
if (empty($items)) {
    header('Location: cart.php');
    exit;
}

$error = null;

// Handle Checkout Submission
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'place_order') {
    $name = trim($_POST['customer_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $addr1 = trim($_POST['address_line1'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $zip = trim($_POST['zip'] ?? '');
    $notes = trim($_POST['order_notes'] ?? '');

    $fullAddress = implode(', ', array_filter([$addr1, $city, $state, $zip]));

    $userId = $user['id'] ?? null;

    if (empty($_POST['agree_terms'])) {
        $error = 'You must acknowledge and agree to the All-Sales-Final As-Is Terms of Sale before placing an order.';
    } else {
        // Handle optional guest account registration
        if (!$isLoggedIn && !empty($_POST['create_account'])) {
            $regPassword = $_POST['account_password'] ?? '';
            if (strlen($regPassword) >= 6) {
                $username = explode('@', $email)[0];
                $regRes = StoreAuth::register([
                    'username' => $username,
                    'email' => $email,
                    'password' => $regPassword,
                    'confirm_password' => $regPassword,
                    'display_name' => $name,
                    'phone' => $phone,
                    'address_line1' => $addr1,
                    'city' => $city,
                    'state' => $state,
                    'zip' => $zip
                ]);
                if ($regRes['success']) {
                    $userId = $regRes['user_id'];
                    StoreAuth::login($email, $regPassword);
                }
            }
        } elseif ($isLoggedIn && !empty($_POST['save_to_profile'])) {
            // Update user profile with latest contact and delivery info
            StoreAuth::updateProfile((int)$userId, [
                'display_name' => $name,
                'phone' => $phone,
                'address_line1' => $addr1,
                'city' => $city,
                'state' => $state,
                'zip' => $zip
            ]);
        }

        $orderResult = $orderModel->createOrder([
            'user_id' => $userId,
            'customer_name' => $name,
            'email' => $email,
            'phone' => $phone,
            'shipping_address' => $fullAddress,
            'total_amount' => $total,
            'notes' => $notes,
            'items' => $items
        ]);

        if ($orderResult['success']) {
            if ($isBuyNow) {
                $cart->remove($buyId);
            } else {
                $cart->clear();
            }
            header('Location: order_confirmation.php?order=' . urlencode($orderResult['order_number']));
            exit;
        } else {
            $error = $orderResult['error'] ?? 'Order placement failed. Please verify your details.';
        }
    }
}

$pageTitle = 'Acquire Hardware - Checkout';
$activeCategory = 'cart';
require __DIR__ . '/views/header.php';
?>

<div class="checkout-container">
    <div class="checkout-breadcrumb">
        <a href="cart.php">&larr; Return to Shopping Cart</a>
        <span>/</span>
        <strong>Order &amp; Delivery Details</strong>
    </div>

    <h1 class="checkout-title">
        <?= $isBuyNow ? '⚡ Instant Hardware Acquisition' : 'Complete Your Acquisition' ?>
    </h1>

    <?php if (!empty($error)): ?>
        <div class="auth-alert auth-alert-error" style="margin-bottom: 1.5rem;">
            <span class="alert-icon">⚠️</span>
            <div class="alert-msg"><?= htmlspecialchars($error) ?></div>
        </div>
    <?php endif; ?>

    <div class="checkout-layout">
        <!-- Left: Customer & Delivery Details -->
        <div class="checkout-main">
            <form method="POST" action="checkout.php<?= $isBuyNow ? '?buy_now=' . (int)$buyId : '' ?>" id="checkoutForm" class="checkout-form">
                <input type="hidden" name="action" value="place_order">

                <?php if ($isLoggedIn): ?>
                    <!-- Logged-in Customer Express Banner -->
                    <div class="express-checkout-card">
                        <div class="express-header">
                            <span class="express-pill">⚡ FAST 1-CLICK ACQUIRE</span>
                            <span class="express-user">Signed in as <strong><?= htmlspecialchars($user['display_name']) ?></strong></span>
                        </div>
                        <p class="express-text">
                            Your saved contact and delivery information is pre-filled below for instant checkout.
                        </p>
                    </div>
                <?php else: ?>
                    <!-- Guest Checkout Banner -->
                    <div class="guest-checkout-card">
                        <div class="guest-header">
                            <span class="guest-pill">👤 GUEST ACQUISITION</span>
                            <span class="guest-signin-link">
                                Have an account? <a href="login.php?return_url=<?= urlencode($_SERVER['REQUEST_URI']) ?>">Sign In</a> for instant 1-click checkout.
                            </span>
                        </div>
                        <p class="guest-text">
                            No account required! Please provide your contact and delivery address so we can process and dispatch your hardware.
                        </p>
                    </div>
                <?php endif; ?>

                <!-- Section: Contact Details -->
                <div class="checkout-section">
                    <h2 class="checkout-sec-title">1. Contact &amp; Order Notification</h2>
                    
                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="custName" class="form-label">Full Name <span style="color:var(--accent-rose)">*</span></label>
                            <input type="text" id="custName" name="customer_name" class="form-input" 
                                   value="<?= htmlspecialchars($user['display_name'] ?? $_POST['customer_name'] ?? '') ?>" required placeholder="Jane Doe">
                        </div>
                        <div class="form-group">
                            <label for="custEmail" class="form-label">Email Address (for receipt &amp; tracking) <span style="color:var(--accent-rose)">*</span></label>
                            <input type="email" id="custEmail" name="email" class="form-input" 
                                   value="<?= htmlspecialchars($user['email'] ?? $_POST['email'] ?? '') ?>" required placeholder="jane@example.com">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="custPhone" class="form-label">Phone Number (courier &amp; dispatch updates) <span style="color:var(--accent-rose)">*</span></label>
                        <input type="tel" id="custPhone" name="phone" class="form-input" 
                               value="<?= htmlspecialchars($user['phone'] ?? $_POST['phone'] ?? '') ?>" required placeholder="(555) 000-0000">
                    </div>
                </div>

                <!-- Section: Delivery Address -->
                <div class="checkout-section">
                    <h2 class="checkout-sec-title">2. Delivery &amp; Shipping Destination</h2>

                    <div class="form-group">
                        <label for="custAddr" class="form-label">Street Address <span style="color:var(--accent-rose)">*</span></label>
                        <input type="text" id="custAddr" name="address_line1" class="form-input" 
                               value="<?= htmlspecialchars($user['address_line1'] ?? $_POST['address_line1'] ?? '') ?>" required placeholder="123 Technology Way, Suite 400">
                    </div>

                    <div class="form-row-3">
                        <div class="form-group">
                            <label for="custCity" class="form-label">City <span style="color:var(--accent-rose)">*</span></label>
                            <input type="text" id="custCity" name="city" class="form-input" 
                                   value="<?= htmlspecialchars($user['city'] ?? $_POST['city'] ?? '') ?>" required placeholder="Los Angeles">
                        </div>
                        <div class="form-group">
                            <label for="custState" class="form-label">State <span style="color:var(--accent-rose)">*</span></label>
                            <input type="text" id="custState" name="state" class="form-input" 
                                   value="<?= htmlspecialchars($user['state'] ?? $_POST['state'] ?? '') ?>" required placeholder="CA">
                        </div>
                        <div class="form-group">
                            <label for="custZip" class="form-label">ZIP Code <span style="color:var(--accent-rose)">*</span></label>
                            <input type="text" id="custZip" name="zip" class="form-input" 
                                   value="<?= htmlspecialchars($user['zip'] ?? $_POST['zip'] ?? '') ?>" required placeholder="90001">
                        </div>
                    </div>

                    <?php if ($isLoggedIn): ?>
                        <label class="checkout-checkbox-label" style="margin-top: 0.5rem;">
                            <input type="checkbox" name="save_to_profile" value="1" checked>
                            <span>Save any updated address changes to my customer profile</span>
                        </label>
                    <?php else: ?>
                        <!-- Optional Account Creation for Guests -->
                        <div class="guest-account-optin" style="margin-top: 1rem;">
                            <label class="checkout-checkbox-label">
                                <input type="checkbox" name="create_account" id="createAccountCb" value="1" onchange="toggleAccountPassword(this)">
                                <span>Create a LatinosPC customer account to save details for future instant checkout</span>
                            </label>
                            <div id="accountPasswordGroup" style="display: none; margin-top: 0.75rem;">
                                <label for="accountPass" class="form-label">Choose Account Password (min. 6 characters)</label>
                                <input type="password" id="accountPass" name="account_password" class="form-input" placeholder="Create a secure password">
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Section: Order Notes -->
                <div class="checkout-section">
                    <h2 class="checkout-sec-title">3. Order Notes / Delivery Instructions (Optional)</h2>
                    <div class="form-group">
                        <textarea name="order_notes" rows="2" class="form-input" placeholder="Special delivery instructions, gate code, or hardware testing preferences..."><?= htmlspecialchars($_POST['order_notes'] ?? '') ?></textarea>
                    </div>
                </div>

                <!-- Phase 3.3 Terms Acceptance Checkbox -->
                <div class="terms-compliance-box">
                    <label>
                        <input type="checkbox" name="agree_terms" id="agreeTermsCb" value="1" required <?= !empty($_POST['agree_terms']) ? 'checked' : '' ?>>
                        <span class="terms-compliance-text">
                            I understand and agree to the <a href="terms.php" target="_blank" onclick="openTermsModal(event)" style="color: var(--primary-color); font-weight: 700; text-decoration: underline;">All-Sales-Final As-Is Terms of Sale</a>. I acknowledge that refurbished and warehouse clearance hardware is sold strictly without warranties, refunds, or return privileges.
                        </span>
                    </label>
                </div>

                <!-- Action Button -->
                <div class="checkout-actions">
                    <button type="submit" class="checkout-submit-btn">
                        <?= $isLoggedIn ? '⚡ Confirm Instant Purchase' : '📦 Place Order & Acquire Hardware' ?> &bull; $<?= number_format($total, 2) ?>
                    </button>
                    <p class="checkout-terms-note">
                        By placing this order, you acknowledge that hardware is sold AS-IS pursuant to the <a href="terms.php" target="_blank" onclick="openTermsModal(event)">LatinosPC Terms of Sale</a>.
                    </p>
                </div>
            </form>
        </div>

        <!-- Right: Order Manifest & Totals -->
        <aside class="checkout-sidebar">
            <div class="sidebar-card">
                <h3 class="sidebar-title">Order Manifest (<?= count($items) ?> <?= count($items) === 1 ? 'Item' : 'Items' ?>)</h3>
                
                <div class="checkout-items-list">
                    <?php foreach ($items as $it): ?>
                        <div class="checkout-item-row">
                            <div class="checkout-item-img-wrap">
                                <img src="<?= htmlspecialchars($it['image']) ?>" alt="<?= htmlspecialchars($it['title']) ?>" onerror="this.onerror=null; this.src='images/placeholder.svg';">
                            </div>
                            <div class="checkout-item-info">
                                <h4 class="checkout-item-title"><?= htmlspecialchars($it['title']) ?></h4>
                                <div class="checkout-item-meta">
                                    <span>Qty: <?= $it['qty'] ?></span>
                                    <span class="checkout-item-price">$<?= number_format($it['subtotal'], 2) ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="checkout-totals">
                    <div class="totals-row">
                        <span>Hardware Subtotal</span>
                        <span>$<?= number_format($total, 2) ?></span>
                    </div>
                    <div class="totals-row">
                        <span>Standard Dispatch / Pickup</span>
                        <span style="color: var(--accent-emerald); font-weight: 700;">FREE</span>
                    </div>
                    <div class="totals-row total-final">
                        <span>Total Due</span>
                        <span class="total-price">$<?= number_format($total, 2) ?></span>
                    </div>
                </div>

                <div class="checkout-badges">
                    <div class="badge-item">
                        <span class="badge-icon">🛡️</span>
                        <div>
                            <strong>Certified Hardware Inspection</strong>
                            <small>Tested and verified by certified tech</small>
                        </div>
                    </div>
                    <div class="badge-item">
                        <span class="badge-icon">⚡</span>
                        <div>
                            <strong>Prompt Dispatch</strong>
                            <small>Direct fulfillment from local warehouse</small>
                        </div>
                    </div>
                    <div class="badge-item">
                        <span class="badge-icon">🔒</span>
                        <div>
                            <strong>Secure Order Confirmation</strong>
                            <small>Instant invoice &amp; receipt generated</small>
                        </div>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</div>

<script>
function toggleAccountPassword(cb) {
    const group = document.getElementById('accountPasswordGroup');
    const input = document.getElementById('accountPass');
    if (group) {
        group.style.display = cb.checked ? 'block' : 'none';
        if (input) {
            input.required = cb.checked;
        }
    }
}

function openTermsModal(e) {
    if (e && e.preventDefault) e.preventDefault();
    const modal = document.getElementById('checkoutTermsModal');
    if (modal) {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
}

function closeTermsModal() {
    const modal = document.getElementById('checkoutTermsModal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

function acceptTermsAndClose() {
    const cb = document.getElementById('agreeTermsCb');
    if (cb) cb.checked = true;
    closeTermsModal();
}
</script>

<!-- Terms Modal Overlay for Checkout -->
<div id="checkoutTermsModal" class="product-details-modal" style="display: none;" aria-hidden="true" role="dialog">
    <div class="product-details-backdrop" onclick="closeTermsModal()"></div>
    <div class="product-details-dialog" style="max-width: 680px; padding: 2rem; max-height: 85vh; overflow-y: auto;" role="document">
        <header style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--card-border); padding-bottom: 1rem; margin-bottom: 1.25rem;">
            <h2 style="font-size: 1.25rem; font-weight: 700; margin: 0; color: var(--text-color);">⚖️ Terms of Sale &amp; Legal Notice</h2>
            <button type="button" class="pdm-close-btn" onclick="closeTermsModal()" aria-label="Close terms">&times;</button>
        </header>
        <div style="font-size: 0.88rem; line-height: 1.6; color: var(--text-color);">
            <p><strong>LatinosPC Hardware Storefront (`latinospc.com`)</strong></p>
            <p>All items listed on LatinosPC are secondary-market refurbished or warehouse clearance equipment sold strictly <strong>AS-IS, WHERE-IS</strong>.</p>
            
            <h4 style="color: var(--primary-color); margin: 1rem 0 0.35rem 0;">1. All Sales Final &amp; No Returns</h4>
            <p style="color: var(--light-text); margin: 0 0 0.75rem 0;">Due to the deeply discounted wholesale nature of this hardware, all transactions are strictly final. No refunds, credits, chargebacks, or return rights are granted once equipment has been dispatched or picked up.</p>
            
            <h4 style="color: var(--primary-color); margin: 1rem 0 0.35rem 0;">2. Hardware Condition &amp; Testing</h4>
            <p style="color: var(--light-text); margin: 0 0 0.75rem 0;">Certified warehouse technicians thoroughly inspect hardware to catalog model numbers, CPUs, RAM, and diagnostic status. Buyers assume all responsibility regarding software installation, peripheral compatibility, and battery lifespan.</p>
            
            <h4 style="color: var(--primary-color); margin: 1rem 0 0.35rem 0;">3. Commercial Sales Law</h4>
            <p style="color: var(--light-text); margin: 0 0 0.75rem 0;">Purchases constitute commercial sales under the California Commercial Code and Uniform Commercial Code (UCC) without implied warranties of merchantability or fitness for a particular purpose.</p>
        </div>
        <footer style="margin-top: 1.5rem; text-align: right; border-top: 1px solid var(--card-border); padding-top: 1rem; display: flex; justify-content: flex-end; gap: 0.75rem;">
            <button type="button" class="wh-btn-secondary" onclick="closeTermsModal()">Close</button>
            <button type="button" class="buy-btn" onclick="acceptTermsAndClose()" style="background: var(--primary-color); color: #fff;">I Agree to Terms</button>
        </footer>
    </div>
</div>

<?php require __DIR__ . '/views/footer.php'; ?>
