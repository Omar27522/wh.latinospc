# 🗄️ SQLite Database Reference & Query Manual (`/store`)

This document provides a comprehensive reference for the **dual SQLite databases** powering the **LatinosPC Storefront (`latinospc.com`)**: the shared warehouse database and the isolated store users database.

---

## 1. Database Connections

### 1.1 Warehouse Database (`data/db/warehouse.db`)
Connected via [`store/core/db.php`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/core/db.php) using PHP's native `PDO` extension. Prefers `Database::warehouse()` from `/serverWarehouse` if available, otherwise falls back to direct PDO:

```php
$dbPath = __DIR__ . '/../../data/db/warehouse.db';
$db = new PDO("sqlite:" . $dbPath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
```

**Self-healing**: `db.php` automatically checks for and adds the `is_posted` column if missing from the `inventory` table.

### 1.2 Store Users Database (`data/db/store_users.db`)
Connected via [`store/core/StoreAuth.php`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/core/StoreAuth.php). Completely isolated from warehouse staff tables:

```php
$pdo = StoreAuth::getDb(); // Returns singleton PDO for store_users.db
```

**Self-healing**: `StoreAuth::ensureSchema()` automatically creates `users`, `orders`, and `order_items` tables and seeds default accounts on first connection.

### Essential PRAGMA Settings (Both Databases)
When performing transactional modifications or building background tasks, ensure the following pragmas are active:

```sql
PRAGMA journal_mode = WAL;        -- Enables concurrent reads during writes
PRAGMA busy_timeout = 5000;       -- Waits up to 5000ms on locks before failing
PRAGMA foreign_keys = ON;         -- Enforces relational integrity
```

> [!TIP]
> **Write-Ahead Logging (WAL Mode)**:
> In WAL mode, readers do not block writers, and writers do not block readers. This allows guest shoppers to browse products simultaneously while a tender posts warehouse stock or a checkout deducts inventory.

---

## 2. Warehouse Database Schemas (`warehouse.db`)

### 2.1 Table: `inventory`
The core catalog table storing both physical warehouse hardware and storefront listings.

```sql
CREATE TABLE inventory (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_owner TEXT NOT NULL,          -- 'STORE' for store-created items, or warehouse user
    sector TEXT NOT NULL,              -- Hardware category: 'Laptops', 'Desktops', 'Gaming', 'Servers', 'Parts'
    location_code TEXT DEFAULT 'ZONE-0', -- Shelf bin (e.g. 'G2-L4') or isolated code ('STORE-WH-123')
    brand TEXT NOT NULL,               -- Manufacturer (e.g. 'Dell', 'Lenovo', 'HP', 'Apple')
    model TEXT NOT NULL,               -- Model name/number (e.g. 'Latitude 5400', 'ThinkPad T480')
    specs_json TEXT,                   -- Technical specifications (plain text or JSON metadata)
    quantity INTEGER DEFAULT 0,        -- Current in-stock quantity available
    status TEXT DEFAULT 'stocked',     -- 'stocked', 'reserved', 'out', 'maintenance'
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_updated_by TEXT DEFAULT NULL, -- Username or 'STORE'
    price REAL DEFAULT 0.00,           -- Retail selling price (USD)
    is_posted INTEGER DEFAULT 0        -- 1 = Publicly listed in store; 0 = Warehouse reserve
);
```

#### Key Indexes on `inventory`:
- `CREATE INDEX idx_inventory_sector ON inventory(sector);`
- `CREATE INDEX idx_inventory_brand_model ON inventory(brand, model);`
- `CREATE INDEX idx_inv_is_posted ON inventory(is_posted);`

> [!NOTE]
> **Store Visibility Rule**:
> An item appears in the storefront catalog IF AND ONLY IF `(is_posted = 1 OR user_owner = 'STORE')`.
> An item appears in the Warehouse Stock Drawer IF AND ONLY IF `(is_posted = 0 OR is_posted IS NULL) AND (user_owner != 'STORE' OR user_owner IS NULL) AND quantity > 0`.

---

### 2.2 Table: `product_photos`
Dedicated per-product photography with multi-angle support (item-first model).

```sql
CREATE TABLE product_photos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    item_id INTEGER NOT NULL,          -- FK → inventory.id
    original_filename TEXT NOT NULL,   -- Original uploaded file name
    optimized_path TEXT NOT NULL,      -- Display-optimized WebP path (e.g. 'images/store/opt_...webp')
    thumbnail_path TEXT NOT NULL,      -- 250x250px square WebP path (e.g. 'images/store/thumb_...webp')
    archive_path TEXT,                 -- Raw/archived original file path
    is_primary INTEGER DEFAULT 1,     -- 1 = Hero image; 0 = Gallery angle
    tag TEXT DEFAULT 'General',        -- Photo category tag (e.g. 'Front', 'Ports', 'Screen')
    sort_order INTEGER DEFAULT 0,      -- Display ordering for gallery views
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES inventory(id) ON DELETE CASCADE
);
```

#### Indexes:
- `CREATE INDEX idx_product_photos_item ON product_photos(item_id, is_primary, sort_order);`

> [!IMPORTANT]
> **Photo Resolution Priority**: SQL queries use `COALESCE()` to prefer `product_photos` (by `item_id`) over `location_photos` (by `location_code`). When both exist, `product_photos` wins. This ensures custom per-product photography overrides generic shelf photos.

---

### 2.3 Table: `location_photos`
Legacy photography linked to warehouse shelf locations.

```sql
CREATE TABLE location_photos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    location_code TEXT NOT NULL,       -- Matches inventory.location_code
    original_filename TEXT NOT NULL,   -- Original uploaded file name
    archive_driver TEXT NOT NULL,      -- 'store_local', 'spinning_disk', 'local'
    archive_path TEXT NOT NULL,        -- Raw or preserved original asset path
    optimized_path TEXT NOT NULL,      -- Max 1200px WebP path (e.g. 'images/store/opt_...webp')
    thumbnail_path TEXT NOT NULL,      -- 250x250px square WebP path (e.g. 'images/store/thumb_...webp')
    uploaded_by TEXT NOT NULL,         -- 'STORE' or warehouse username
    category TEXT DEFAULT 'General',
    sector TEXT NOT NULL DEFAULT 'Laptops',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (location_code) REFERENCES locations(location_code) ON DELETE CASCADE
);
```

---

### 2.4 Table: `sold_items`
Records completed transactions and inventory deductions.

```sql
CREATE TABLE sold_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    location_code TEXT,
    sector TEXT NOT NULL DEFAULT 'Laptops',
    brand TEXT NOT NULL,
    model TEXT NOT NULL,
    specs_json TEXT,
    quantity INTEGER DEFAULT 1,
    sold_price REAL DEFAULT 0.00,
    sold_by TEXT,                      -- 'STORE_CHECKOUT' or sales technician
    reason TEXT DEFAULT 'Reconciliation Sale',
    sold_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
```

---

### 2.5 Supporting Warehouse Tables (Read-Only Context)

| Table Name | Primary Key | Description | Store Access |
|---|---|---|---|
| `sectors` | `id` | Standard categories and theme colors (`Laptops`, `Desktops`, etc.) | Read-Only |
| `locations` | `location_code` | Physical warehouse shelf bin coordinates (`G2-L4`, `A1-S2`, etc.) | Read-Only |
| `location_statuses`| `name` | Bin statuses (`Idle`, `Active`, etc.) | Read-Only |
| `pricing_rules` | `id` | Automated market price rules by CPU generation & grade | Reference |
| `settings` | `key` | System key-value configurations | Read-Only |

---

## 3. Store Users Database Schemas (`store_users.db`)

### 3.1 Table: `users`
Customer and tender account records.

```sql
CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT UNIQUE NOT NULL,
    email TEXT UNIQUE NOT NULL,
    password_hash TEXT NOT NULL,        -- bcrypt hash
    role TEXT NOT NULL DEFAULT 'customer', -- 'customer', 'tender', 'admin'
    display_name TEXT DEFAULT '',
    phone TEXT DEFAULT '',
    address_line1 TEXT DEFAULT '',
    city TEXT DEFAULT '',
    state TEXT DEFAULT '',
    zip TEXT DEFAULT '',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
```

---

### 3.2 Table: `orders`
Master order records for both registered customers and guest shoppers.

```sql
CREATE TABLE orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_number TEXT UNIQUE NOT NULL,  -- e.g. 'LPC-2026-FC730'
    user_id INTEGER,                   -- FK → users.id (NULL for guest orders)
    is_guest INTEGER DEFAULT 0,        -- 1 = Guest order, 0 = Registered customer
    customer_name TEXT NOT NULL,
    email TEXT NOT NULL,
    phone TEXT DEFAULT '',
    shipping_address TEXT NOT NULL,
    total_amount REAL NOT NULL,
    status TEXT DEFAULT 'Confirmed',
    notes TEXT DEFAULT '',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);
```

---

### 3.3 Table: `order_items`
Individual line items per order.

```sql
CREATE TABLE order_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL,         -- FK → orders.id
    product_id INTEGER NOT NULL,       -- Source inventory item ID (from warehouse.db)
    product_title TEXT NOT NULL,        -- Snapshot at time of purchase
    price REAL NOT NULL,               -- Unit price at time of purchase
    quantity INTEGER NOT NULL DEFAULT 1,
    subtotal REAL NOT NULL,            -- price × quantity
    image_path TEXT DEFAULT '',        -- Product image path snapshot
    FOREIGN KEY (order_id) REFERENCES orders(id)
);
```

---

## 4. Practical SQL Query Manual

Here are verified, battle-tested SQL snippets for storefront operations:

### 4.1 Fetch Live Public Catalog (with Photos)
```sql
SELECT 
    i.id,
    i.sector AS category,
    i.brand || ' ' || i.model AS title,
    i.specs_json AS description,
    i.brand,
    i.model,
    i.price,
    i.quantity,
    i.location_code,
    i.user_owner,
    i.is_posted,
    i.updated_at,
    COALESCE(pp.archive_path, lp.archive_path, pp.optimized_path, lp.optimized_path) AS raw_image,
    COALESCE(pp.optimized_path, lp.optimized_path) AS image,
    COALESCE(pp.thumbnail_path, lp.thumbnail_path) AS thumb
FROM inventory i
LEFT JOIN (
    SELECT item_id, optimized_path, thumbnail_path, archive_path
    FROM product_photos 
    WHERE is_primary = 1
) pp ON i.id = pp.item_id
LEFT JOIN location_photos lp ON i.location_code = lp.location_code
WHERE (i.is_posted = 1 OR i.user_owner = 'STORE')
GROUP BY i.id
ORDER BY i.updated_at DESC, i.id DESC;
```

### 4.2 Search Unposted Warehouse Stock (Tender Drawer)
```sql
SELECT 
    i.id,
    i.sector AS category,
    i.brand || ' ' || i.model AS title,
    i.specs_json AS description,
    i.brand,
    i.model,
    i.price,
    i.quantity,
    i.location_code,
    COALESCE(pp.optimized_path, lp.optimized_path) AS image,
    COALESCE(pp.thumbnail_path, lp.thumbnail_path) AS thumb
FROM inventory i
LEFT JOIN (
    SELECT item_id, optimized_path, thumbnail_path 
    FROM product_photos 
    WHERE is_primary = 1
) pp ON i.id = pp.item_id
LEFT JOIN location_photos lp ON i.location_code = lp.location_code
WHERE (i.is_posted = 0 OR i.is_posted IS NULL)
  AND (i.user_owner != 'STORE' OR i.user_owner IS NULL)
  AND i.quantity > 0
  AND (i.brand LIKE :term OR i.model LIKE :term OR i.specs_json LIKE :term OR i.location_code LIKE :term)
GROUP BY i.id
ORDER BY i.id DESC;
```

### 4.3 Atomic Checkout: Order Creation & Inventory Deduction
The checkout pipeline spans **two databases**. See [`Order::createOrder()`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/core/Order.php) for the complete implementation:

```php
// 1. Begin transaction on store_users.db
$usersDb->beginTransaction();

// 2. Insert master order record
$stmt = $usersDb->prepare("
    INSERT INTO orders (order_number, user_id, is_guest, customer_name, email, phone, shipping_address, total_amount, status, notes)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Confirmed', ?)
");
$stmt->execute([...]);
$orderId = (int)$usersDb->lastInsertId();

// 3. Insert order items
$stmtItem = $usersDb->prepare("
    INSERT INTO order_items (order_id, product_id, product_title, price, quantity, subtotal, image_path)
    VALUES (?, ?, ?, ?, ?, ?, ?)
");
foreach ($items as $item) {
    $stmtItem->execute([...]);
    // 4. Deduct physical warehouse stock (warehouse.db)
    $inventory->reduceQuantity($pid, $qty);
}

// 5. Commit
$usersDb->commit();
```

> [!WARNING]
> The inventory deduction (`reduceQuantity()`) operates on `warehouse.db` which is a separate connection from the `store_users.db` transaction. If the inventory deduction fails after the order is committed, the order record will exist without stock deduction. Monitor for edge cases.

### 4.4 Inventory Stock Deduction
```php
$stmt = $db->prepare("
    UPDATE inventory 
    SET quantity = MAX(0, quantity - ?), updated_at = CURRENT_TIMESTAMP 
    WHERE id = ?
");
$stmt->execute([(int)$amount, (int)$id]);
```

### 4.5 Unposting vs. Deleting
```sql
-- UNPOST: Retains warehouse stock, merely unlists from public storefront
UPDATE inventory 
SET is_posted = 0, updated_at = CURRENT_TIMESTAMP 
WHERE id = :id;

-- DELETE: ONLY for items created manually by the store (user_owner = 'STORE')
DELETE FROM inventory 
WHERE id = :id AND user_owner = 'STORE';
```

### 4.6 Fetch Order by Reference Number
```sql
-- Master order
SELECT * FROM orders WHERE order_number = ? LIMIT 1;

-- Order line items
SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC;
```

### 4.7 Fetch User Order History
```sql
SELECT * FROM orders 
WHERE user_id = ? 
ORDER BY created_at DESC;
```

---

## 5. Schema Migration Guidelines

When adding columns or modifying database structure:
1. **Never Drop or Recreate Existing Tables**: The warehouse database holds live production data.
2. **Use Safe `ALTER TABLE ADD COLUMN` Statements**: Check if the column exists first via `PRAGMA table_info(table_name)`.
3. **Always Backup Before DDL Operations**: Copy `.db` files to `.bak` before running structural alterations.

### Migration Script Example (PHP):
```php
$cols = $db->query("PRAGMA table_info(inventory)")->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('warranty_months', $cols)) {
    $db->exec("ALTER TABLE inventory ADD COLUMN warranty_months INTEGER DEFAULT 0");
}
```

> [!NOTE]
> Both `db.php` and `Inventory::ensureSchema()` already perform self-healing migrations for `is_posted` and `product_photos`. Follow the same pattern for new columns.
