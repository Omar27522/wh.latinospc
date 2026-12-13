# 🧠 AI Technical Handover & Agent Guide (`/store`)

> [!NOTE]
> This document is written specifically for AI agents (and developers) tasked with maintaining, extending, or debugging the **LatinosPC Storefront (`latinospc.com`)**. Read this guide before making any changes.

---

## 🧭 The Mental Model: Storefront vs. Warehouse

The application operates as two distinct but coordinated domains:

1. **The Physical Warehouse (`/serverWarehouse`)**:
   - Manages physical hardware intake, shelf bins (`G2-L4`), diagnostic testing, technician repairs, and wholesale inventory.
   - **RULE**: **Do NOT modify `/serverWarehouse` files when working on the store!** Keep the store decoupled.

2. **The Storefront (`/store`)**:
   - A public-facing retail storefront with a shopping cart, order system, customer accounts, legal compliance notices, and an administrative overlay for warehouse operators (Tenders).
   - **Two databases**:
     - [`data/db/warehouse.db`](file:///c:/Users/Laptop/Documents/wh.latinospc/data/db/warehouse.db): Shared product inventory, photos, and sold items.
     - `data/db/store_users.db`: Isolated customer accounts, orders, and order items (managed by `StoreAuth::getDb()`).
   - Visibility flag: Products with `is_posted = 1` or `user_owner = 'STORE'` are visible to the public. Products with `is_posted = 0` are in the warehouse reserve.

---

## ⚡ The 6 Golden Rules for Store Agents

### 1. Store Images Belong in `store/images/store/`
- **Never** write store-uploaded photos to `serverWarehouse/marketing/assets/photo_bucket/`.
- All uploads must go through [`StoreImageProcessor::processUpload($file)`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/core/StoreImageProcessor.php), which automatically generates `opt_...webp` and `thumb_...webp` in [`store/images/store/`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/images/store/).

### 2. Never Overwrite Warehouse Shelf Codes with Custom Photos
- If an operator posts an item from warehouse shelf `G2-L4` and uploads a custom photo, **do not** update `location_photos WHERE location_code = 'G2-L4'`. That shelf may contain 15 other units!
- Instead, assign an isolated code:
  ```php
  $storeLoc = 'STORE-WH-' . (int)$id;
  $this->db->prepare("UPDATE inventory SET location_code = ? WHERE id = ?")->execute([$storeLoc, (int)$id]);
  ```

### 3. Never `DELETE` Warehouse Records When Unposting
- When an operator removes a product from the storefront, **do not execute a `DELETE` query** on warehouse items! That would delete physical warehouse stock!
- Always use `unpostProduct($id)`:
  ```php
  UPDATE inventory SET is_posted = 0, updated_at = CURRENT_TIMESTAMP WHERE id = ?
  ```
  Only items where `user_owner = 'STORE'` should be eligible for true deletion.

### 4. Always Guard `<img>` Tags Against Infinite Loops
- In HTML/PHP templates, never write a raw `onerror="this.src='images/placeholder.svg';"` without nullifying the handler first! If the fallback image is delayed or blocked, the browser will enter a recursive infinite fetch loop.
- **Correct Pattern**:
  ```html
  <img src="<?= htmlspecialchars($img) ?>" onerror="this.onerror=null; this.src='images/placeholder.svg';" loading="lazy">
  ```

### 5. Always Preserve User Autonomy in Posting Decisions
- Never make arbitrary assumptions about retail pricing, quantity allocation, or title refinement.
- The Tender UI (`views/tender/warehouse_drawer.php`, `views/tender/product_card_tender.php`) is specifically designed to let the human operator choose the retail price, quantity, category, specs text, and custom photo. Keep this workflow intact.

### 6. Respect Vanilla CSS & Dark/Light Themes
- Do not introduce TailwindCSS or bulky CSS frameworks unless explicitly instructed.
- All styles must use CSS variables defined in [`store/assets/css/theme.css`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/assets/css/theme.css) (`var(--primary-color)`, `var(--card-bg)`, `var(--text-color)`, etc.).
- The theme toggle in [`store/views/header.php`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/views/header.php) relies on `document.documentElement.setAttribute('data-theme', '...')`.

---

## 🔍 Key Classes & Methods Cheat Sheet

### [`Inventory.php`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/core/Inventory.php)

```php
$inventory = new Inventory($db);

// 1. Get live public storefront products (filtered optionally by sector)
$products = $inventory->getProducts('Laptops');

// 2. Get unposted warehouse inventory for the warehouse stock drawer
$available = $inventory->getWarehouseAvailableProducts('Gaming', 'i7');

// 3. Get count of available warehouse items ready to post
$count = $inventory->getWarehouseStockCount();

// 4. Post a warehouse item to the storefront with customized attributes
$inventory->postFromWarehouse($id, [
    'price' => 249.99,
    'quantity' => 3,
    'sector' => 'Laptops',
    'specs_json' => 'Intel Core i5, 16GB RAM, 512GB SSD'
], $_FILES['photo'] ?? null);

// 5. Unpost product safely
$inventory->unpostProduct($id);

// 6. Safe image URL resolution (handles store, marketing, orders, and fallback)
$resolvedUrl = Inventory::resolveImagePath($rawDbPath);

// 7. Stock deduction (called by Order::createOrder)
$inventory->reduceQuantity($id, $qty);

// 8. Product photo gallery management
$photos = $inventory->getProductPhotos($id);
$inventory->handleProductPhotoUpload($id, $file, $isPrimary, $tag);
$inventory->setPrimaryPhoto($itemId, $photoId);
$inventory->deleteProductPhoto($itemId, $photoId);
```

### [`Order.php`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/core/Order.php)

```php
$orderModel = new Order(StoreAuth::getDb(), $db);

// Create an order atomically (inserts order + items, deducts inventory)
$result = $orderModel->createOrder([
    'user_id' => $userId,          // null for guest orders
    'customer_name' => 'John Doe',
    'email' => 'john@example.com',
    'phone' => '555-1234',
    'shipping_address' => '123 Main St, City, ST 12345',
    'total_amount' => 499.98,
    'notes' => '',
    'items' => [
        ['id' => 42, 'title' => 'Dell Latitude 5400', 'price' => 249.99, 'qty' => 2, 'image' => '...']
    ]
]);
// Returns: ['success' => true, 'order_id' => 7, 'order_number' => 'LPC-2026-A3F1C']

// Fetch order by reference number
$order = $orderModel->getOrderByNumber('LPC-2026-A3F1C');

// Fetch all orders for a registered user
$orders = $orderModel->getUserOrders($userId);
```

### [`StoreAuth.php`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/core/StoreAuth.php)

```php
StoreAuth::initSession();

// Authentication
$result = StoreAuth::login($usernameOrEmail, $password);       // ['success' => bool, 'error' => ...]
$result = StoreAuth::register(['username' => ..., 'email' => ..., 'password' => ..., ...]);
StoreAuth::logout();

// Role checks
StoreAuth::isLoggedIn();    // Any authenticated user (customer or tender)
StoreAuth::isGuest();       // Not logged in
StoreAuth::isCustomer();    // Logged in with 'customer' role
StoreAuth::isTender();      // Logged in with 'tender' or 'admin' role

// User info
$user = StoreAuth::current();            // ['id', 'username', 'role', 'display_name']
$user = StoreAuth::getCurrentUserDetails(); // Full profile with address fields

// Profile management
StoreAuth::updateProfile($id, ['display_name' => ..., 'phone' => ..., ...]);
StoreAuth::changePassword($id, $oldPassword, $newPassword);
```

### [`Cart.php`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/core/Cart.php)

```php
$cart = new Cart();
$cart->add($productId, $quantity);     // Add or increment
$cart->update($productId, $quantity);  // Set exact quantity (0 removes)
$cart->remove($productId);            // Remove entirely
$cart->clear();                        // Empty cart
$items = $cart->getItems();            // Raw: [productId => quantity]
$count = $cart->getCount();            // Total item count (sum of quantities)

// Hydrate with product details from database
$hydrated = $cart->getHydrated($db);
// Returns: ['count' => N, 'items' => [...], 'total' => 499.98, 'formatted_total' => '$499.98']
```

### [`StoreImageProcessor.php`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/core/StoreImageProcessor.php)

```php
// Processes $_FILES['photo'] -> generates raw, opt, and thumb WebP
$res = StoreImageProcessor::processUpload($_FILES['photo']);
if ($res['success']) {
    $rawPath   = $res['raw'];   // e.g. "images/store/raw_store_8a963...jpg"
    $optPath   = $res['opt'];   // e.g. "images/store/opt_store_8a963...webp"
    $thumbPath = $res['thumb']; // e.g. "images/store/thumb_store_8a963...webp"
}
```

### [`Tender.php`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/core/Tender.php)

```php
Tender::isLoggedIn();          // Is an authenticated staff user
Tender::isTenderMode();        // Logged in AND not in customer preview
Tender::isCustomerPreview();   // Logged in but viewing as public shopper
Tender::setCustomerPreview($enable);  // Toggle preview mode
Tender::current();             // ['username', 'display_name', 'role']
Tender::isAdmin();             // Has admin-level privileges
Tender::loginUrl($returnUrl);  // URL to tender login page
Tender::logoutUrl();           // URL to log out of tender privileges
```

### [`UI.php`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/core/UI.php)

```php
UI::escape($string);           // htmlspecialchars with ENT_QUOTES, UTF-8
UI::h($string);                // Shorthand alias for escape()
UI::formatPrice($amount);      // '$XX.XX'
UI::originBadge($locationCode); // '📦 G2-L4' or '🏪 Custom' badge HTML
UI::sectorBadge($sector);      // Sector pill badge HTML
UI::parseDetails($raw);        // Parse specs_json into structured chips + summary
```

---

## 🐛 Debugging & Common Pitfalls

1. **`is_uploaded_file()` in CLI / Automated Test Scripts**:
   - In PHP, `move_uploaded_file()` strictly returns `false` if the file was not uploaded via an HTTP POST request.
   - [`StoreImageProcessor`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/core/StoreImageProcessor.php) has a built-in check: `is_uploaded_file($file['tmp_name']) ? move_uploaded_file(...) : copy(...)`. If creating new upload utilities, always include this fallback to support automated CLI testing.

2. **Session Authentication & Role Detection**:
   - The storefront uses `core/StoreAuth.php` for unified session management across all 3 roles (Guest, Customer, Tender).
   - Tender mode is detected via `Tender::isTenderMode()` which checks `$_SESSION['authenticated'] === true` AND `$_SESSION['live_preview']` is not active.
   - Customer mode is detected via `StoreAuth::isCustomer()` which checks the `role` field in the session.
   - Guest mode is the default when no session is established (`StoreAuth::isGuest()`).
   - If `Tender::isTenderMode()` returns true, product cards render in edit mode, the tender top bar is visible, and the warehouse drawer is accessible.
   - If `Tender::isCustomerPreview()` returns true, the tender is logged in but the storefront renders exactly as customers see it (no edit controls, no warehouse drawer).

3. **Specs JSON Parsing**:
   - Warehouse items store hardware descriptions in `specs_json`.
   - When formatting for display, [`UI::parseDetails()`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/core/UI.php) attempts to parse this field. If it contains JSON, it extracts structured key-value chips with icons. If it is plain text or a markdown/HTML block, it displays the raw text as-is. Always handle both strings and JSON gracefully.

4. **Dual-Database Transactions**:
   - `Order::createOrder()` performs a transaction on `store_users.db` (for the order record) and calls `Inventory::reduceQuantity()` on `warehouse.db` (for stock deduction). These are **not** a single atomic transaction across both databases. If the inventory deduction fails after the order is recorded, the order still exists. Monitor for edge cases in high-concurrency scenarios.

5. **Photo Resolution Cascade**:
   - Product image resolution now prioritizes `product_photos` (joined by `item_id`) over `location_photos` (joined by `location_code`). The `COALESCE()` in SQL queries ensures graceful fallback. When adding new image-consuming views, always use the same join pattern found in `Inventory::getProducts()`.
