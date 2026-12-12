# 📖 Storefront Extension Recipes & Developer Cookbook (`/store`)

This guide provides tested, step-by-step implementation blueprints ("recipes") for future developers and AI agents extending the **LatinosPC Storefront (`latinospc.com`)**.

---

## Table of Contents
1. [Recipe 1: Adding a Live Payment Gateway (Stripe Checkout)](#recipe-1-adding-a-live-payment-gateway-stripe-checkout)
2. [Recipe 2: Order Logging & Sales Audit Trail](#recipe-2-order-logging--sales-audit-trail)
3. [Recipe 3: Adding Hardware Condition Grades (Grade A/B/C/Parts)](#recipe-3-adding-hardware-condition-grades-grade-abcparts)
4. [Recipe 4: Automated Low Stock Alerts & Zero-Quantity Handling](#recipe-4-automated-low-stock-alerts--zero-quantity-handling)
5. [Recipe 5: Registering a New Hardware Category / Sector](#recipe-5-registering-a-new-hardware-category--sector)
6. [Recipe 6: Order Receipt & Terms-Compliant Invoice Generator (IMPLEMENTED)](#recipe-6-order-receipt--terms-compliant-invoice-generator-implemented)

---

## Recipe 1: Adding a Live Payment Gateway (Stripe Checkout)

To replace the current order placement flow with real credit card processing via **Stripe Checkout**:

### Step 1: Install Stripe PHP SDK (or use direct REST API via cURL)
If avoiding Composer, Stripe's REST API can be invoked cleanly using native PHP `curl_init()`:

```php
// core/StripeGateway.php
class StripeGateway {
    private $apiKey;

    public function __construct($apiKey) {
        $this->apiKey = $apiKey;
    }

    public function createCheckoutSession(array $items, string $successUrl, string $cancelUrl) {
        $lineItems = [];
        foreach ($items as $item) {
            $lineItems[] = [
                'price_data' => [
                    'currency' => 'usd',
                    'product_data' => [
                        'name' => $item['title'],
                        'description' => $item['description'],
                    ],
                    'unit_amount' => (int)round($item['price'] * 100), // in cents
                ],
                'quantity' => (int)$item['quantity'],
            ];
        }

        $payload = [
            'payment_method_types' => ['card'],
            'line_items' => $lineItems,
            'mode' => 'payment',
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
        ];

        $ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
        curl_setopt($ch, CURLOPT_USERPWD, $this->apiKey . ':');
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);

        return json_decode($response, true);
    }
}
```

### Step 2: Integrate into Checkout Flow
Modify [`checkout.php`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/checkout.php) to redirect to Stripe instead of directly calling `Order::createOrder()`:

```php
// In checkout.php, after terms validation:
$stripe = new StripeGateway($stripeSecretKey);
$session = $stripe->createCheckoutSession(
    $items,
    'https://latinospc.com/store/order_confirmation.php?session_id={CHECKOUT_SESSION_ID}',
    'https://latinospc.com/store/checkout.php?cancelled=1'
);
header('Location: ' . $session['url']);
exit;
```

### Step 3: Webhook Listener for Fulfillment (`webhook_stripe.php`)
```php
// webhook_stripe.php
require_once __DIR__ . '/core/db.php';
require_once __DIR__ . '/core/Inventory.php';
require_once __DIR__ . '/core/Order.php';
require_once __DIR__ . '/core/StoreAuth.php';

$payload = @file_get_contents('php://input');
$event = json_decode($payload, true);

if ($event && $event['type'] === 'checkout.session.completed') {
    $session = $event['data']['object'];
    $orderModel = new Order(StoreAuth::getDb(), $db);

    // Create the order record and deduct inventory
    if (!empty($session['metadata']['order_data'])) {
        $orderData = json_decode($session['metadata']['order_data'], true);
        $result = $orderModel->createOrder($orderData);
    }
    http_response_code(200);
    echo json_encode(['status' => 'success']);
}
```

---

## Recipe 2: Order Logging & Sales Audit Trail

The warehouse database already contains a `sold_items` table ready for sales recording. The current checkout flow deducts inventory via [`Inventory::reduceQuantity()`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/core/Inventory.php) and records orders in `store_users.db`.

### Adding Sold Items Recording
To also log to the `sold_items` table in `warehouse.db`, hook into the order creation in [`Order::createOrder()`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/core/Order.php):

```php
function logStoreSale(PDO $db, int $productId, int $quantityPurchased, float $unitPrice, string $orderRef) {
    $stmt = $db->prepare("
        INSERT INTO sold_items (
            location_code, sector, brand, model, specs_json, 
            quantity, sold_price, sold_by, reason, sold_at
        )
        SELECT 
            location_code, sector, brand, model, specs_json, 
            ?, ?, 'STORE_CHECKOUT', ?, CURRENT_TIMESTAMP
        FROM inventory 
        WHERE id = ?
    ");
    $stmt->execute([$quantityPurchased, $unitPrice, "Store Order #" . $orderRef, $productId]);
}
```

Add this call inside the `Order::createOrder()` loop, right after `$inventory->reduceQuantity()`.

---

## Recipe 3: Adding Hardware Condition Grades (Grade A/B/C/Parts)

Secondary market electronics benefit from standardized condition grading.

### Step 1: Update Schema (Safe Migration)
Run once to add a default grade column:
```sql
ALTER TABLE inventory ADD COLUMN condition_grade TEXT DEFAULT 'Tested Working';
```

### Step 2: Add Grade Pill in `views/product_card.php`
```php
<?php
$grade = $p['condition_grade'] ?? 'Tested';
$gradeColors = [
    'Grade A' => 'background: #10b981; color: #fff;',
    'Grade B' => 'background: #f59e0b; color: #fff;',
    'Grade C' => 'background: #ef4444; color: #fff;',
    'As-Is'   => 'background: #6b7280; color: #fff;',
];
$style = $gradeColors[$grade] ?? 'background: var(--primary-color); color: #fff;';
?>
<span class="badge" style="<?= $style ?> font-size: 0.75rem; padding: 2px 8px; border-radius: 4px; font-weight: bold;">
    <?= htmlspecialchars($grade) ?>
</span>
```

### Step 3: Add to Tender Edit Card
In `views/tender/product_card_tender.php`, add a dropdown:
```html
<select name="condition_grade" class="edit-field-sm">
    <option value="Grade A" <?= ($p['condition_grade'] ?? '') === 'Grade A' ? 'selected' : '' ?>>Grade A</option>
    <option value="Grade B" <?= ($p['condition_grade'] ?? '') === 'Grade B' ? 'selected' : '' ?>>Grade B</option>
    <option value="Grade C" <?= ($p['condition_grade'] ?? '') === 'Grade C' ? 'selected' : '' ?>>Grade C</option>
    <option value="As-Is" <?= ($p['condition_grade'] ?? '') === 'As-Is' ? 'selected' : '' ?>>As-Is</option>
</select>
```

---

## Recipe 4: Automated Low Stock Alerts & Zero-Quantity Handling

When an item hits 0 units, decide whether to auto-unpost or display "Out of Stock":

### Option A: Auto-Unpost Upon Depletion
In [`Inventory::reduceQuantity()`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/core/Inventory.php):
```php
public function reduceQuantity($id, $amount) {
    $stmt = $this->db->prepare("
        UPDATE inventory 
        SET quantity = MAX(0, quantity - ?),
            is_posted = CASE WHEN (quantity - ?) <= 0 THEN 0 ELSE is_posted END,
            updated_at = CURRENT_TIMESTAMP
        WHERE id = ?
    ");
    $stmt->execute([(int)$amount, (int)$amount, (int)$id]);
}
```

### Option B: Keep Posted with "SOLD OUT" Badge
In `views/product_card.php`:
```php
<?php if ($p['quantity'] <= 0): ?>
    <button type="button" class="buy-btn" style="background: #64748b; cursor: not-allowed;" disabled>
        Sold Out
    </button>
<?php else: ?>
    <button type="submit" class="buy-btn">🛒 Add to Cart</button>
<?php endif; ?>
```

---

## Recipe 5: Registering a New Hardware Category / Sector

To add a new category (e.g. `'Networking'` or `'Audio'`):

1. **Verify in Database**: Check existing sectors in `sectors` table:
   ```sql
   INSERT OR IGNORE INTO sectors (name, description, icon) 
   VALUES ('Networking', 'Routers, switches, access points, and rack gear', 'router');
   ```

2. **Update Global Header Filter (`store/views/header.php`)**:
   Add the link to the navigation bar:
   ```html
   <a href="category.php?cat=networking" class="<?= $activeCategory === 'networking' ? 'active' : '' ?>">Networking</a>
   ```

3. **Update Category Dropdowns**:
   In `store/views/tender/add_item_tender.php`, `store/views/tender/product_card_tender.php`, and `store/assets/js/warehouse_drawer.js`, add:
   ```html
   <option value="Networking">Networking</option>
   ```

4. **Update Warehouse Drawer Sector Filters**:
   In `store/views/tender/warehouse_drawer.php`, add a filter pill button for the new sector.

---

## Recipe 6: Order Receipt & Terms-Compliant Invoice Generator (IMPLEMENTED)

> [!NOTE]
> **This recipe is now fully implemented.** The printable order confirmation page is live at [`store/order_confirmation.php`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/order_confirmation.php).

The implementation includes:
- Post-checkout redirect to `order_confirmation.php?order=[LPC-YYYY-XXXXX]`.
- Full confirmation banner with customer name and order reference.
- Metadata grid: order number, date, status, total.
- Itemized receipt table with thumbnails, titles, quantities, and prices.
- Delivery address display.
- "All-Sales-Final" terms compliance notice.
- "🖨️ Print Receipt" button with `@media print` CSS optimization.
- Order data powered by [`Order::getOrderByNumber()`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/core/Order.php).

For customizing the receipt layout, modify [`order_confirmation.php`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/order_confirmation.php) and the `.confirmation-*` CSS classes in [`components.css`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/assets/css/components.css).
