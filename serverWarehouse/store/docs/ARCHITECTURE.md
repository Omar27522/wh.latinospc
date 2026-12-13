# 🏗️ Storefront Technical Architecture (`/store`)

This document outlines the software architecture, database design, image processing pipeline, and API contracts for the **LatinosPC Storefront (`latinospc.com`)**.

---

## 1. High-Level Architectural Overview

The storefront follows a lightweight, decoupled MVC architecture built entirely with native PHP (no bulky framework dependencies), Vanilla CSS, and dual SQLite databases.

```
                  ┌───────────────────────────────┐
                  │          HTTP Client          │
                  │  (Guest / Customer / Tender)  │
                  └───────────────┬───────────────┘
                                  │
     ┌────────────────────────────┼──────────────────────────────┐
     │ GET Pages                  │ POST / AJAX                  │
     ▼                            ▼                              ▼
┌───────────┐  ┌───────────┐  ┌──────────────┐  ┌──────────────────┐
│ index.php │  │ cart.php   │  │ checkout.php │  │ tender_action.php│
│ (Catalog) │  │ (Cart)    │  │ (Checkout)   │  │ (Tender API)     │
└─────┬─────┘  └─────┬─────┘  └──────┬───────┘  └────────┬─────────┘
      │               │               │                   │
      └───────────────┼───────────────┼───────────────────┘
                      │               │
          ┌───────────▼───────────┐   │
          │  core/Inventory.php   │   │
          │  core/Cart.php        │   │
          │  core/Order.php       │   │
          │  (Business Logic)     │   │
          └───────────┬───────────┘   │
                      │               │
     ┌────────────────┼───────────────┼────────────────┐
     ▼                ▼               ▼                ▼
┌──────────┐   ┌────────────┐  ┌──────────────┐  ┌───────────────┐
│warehouse │   │store_users │  │ StoreImage-  │  │ core/         │
│.db       │   │.db         │  │ Processor    │  │ StoreAuth.php │
│(Products)│   │(Users/     │  │ .php         │  │ Tender.php    │
│          │   │ Orders)    │  │              │  │ UI.php        │
└──────────┘   └────────────┘  └──────┬───────┘  └───────────────┘
                                      │
                                      ▼
                               ┌───────────────┐
                               │store/images/  │
                               │store/         │
                               │(WebP Media)   │
                               └───────────────┘
```

---

## 2. Dual Database Architecture

The storefront connects to **two separate SQLite databases**:

### 2.1 Warehouse Database (`data/db/warehouse.db`)

Connected via [`store/core/db.php`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/core/db.php). Prefers `Database::warehouse()` from `/serverWarehouse` if available, otherwise falls back to a direct PDO connection.

Contains the shared product inventory tables: `inventory`, `location_photos`, `product_photos`, `sold_items`, `sectors`, `locations`.

### 2.2 Store Users Database (`data/db/store_users.db`)

Connected via [`store/core/StoreAuth.php`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/core/StoreAuth.php). Completely isolated from warehouse staff tables.

Contains customer and tender authentication data, order records, and order line items: `users`, `orders`, `order_items`.

### Database Pragmas & Concurrency (Both Databases)
- `journal_mode = WAL` (Write-Ahead Logging): Allows simultaneous read operations while write transactions occur without database locking.
- `busy_timeout = 5000`: Waits up to 5 seconds if a write lock is active before failing.
- `foreign_keys = ON`: Enforces relational integrity.

---

## 3. Core Table Schemas

### Table: `inventory` (warehouse.db)
This table represents the master inventory for both physical warehouse stock and storefront listings:

| Column | Type | Default | Description |
|---|---|---|---|
| `id` | `INTEGER` | `PRIMARY KEY` | Unique product identifier. |
| `user_owner` | `TEXT` | `NULL` | Ownership identifier (`'STORE'` for manual store items, or warehouse user). |
| `sector` | `TEXT` | `NULL` | Category sector (`'Laptops'`, `'Desktops'`, `'Gaming'`, `'Servers'`, `'Parts'`). |
| `location_code` | `TEXT` | `NULL` | Shelf location (e.g. `'G2-L4'`, `'STORE-FRONT-...'`, or `'STORE-WH-[id]'`). |
| `brand` | `TEXT` | `NULL` | Hardware manufacturer (e.g. `'Dell'`, `'Lenovo'`, `'HP'`). |
| `model` | `TEXT` | `NULL` | Model identifier (e.g. `'ThinkPad T480'`, `'OptiPlex 7050'`). |
| `specs_json` | `TEXT` | `NULL` | Free-form technical specifications or JSON-encoded hardware attributes. |
| `quantity` | `INTEGER` | `0` | Active unit count available for sale. |
| `price` | `NUMERIC` | `0.00` | Retail selling price. |
| `is_posted` | `INTEGER` | `0` | **Storefront gate flag**: `1` = Live on public store; `0` = Unposted warehouse stock. |
| `created_at` | `DATETIME` | `CURRENT_TIMESTAMP` | Initial intake timestamp. |
| `updated_at` | `DATETIME` | `CURRENT_TIMESTAMP` | Last modification timestamp. |

### Table: `product_photos` (warehouse.db)
Dedicated per-product photography with multi-angle support:

| Column | Type | Default | Description |
|---|---|---|---|
| `id` | `INTEGER` | `PRIMARY KEY` | Photo record identifier. |
| `item_id` | `INTEGER` | NOT NULL | Foreign key → `inventory.id` (CASCADE delete). |
| `original_filename` | `TEXT` | NOT NULL | Original uploaded file name. |
| `optimized_path` | `TEXT` | NOT NULL | Display-optimized WebP path (`opt_...webp`). |
| `thumbnail_path` | `TEXT` | NOT NULL | Square thumbnail WebP path (`thumb_...webp`). |
| `archive_path` | `TEXT` | NULL | Raw/archived original file path. |
| `is_primary` | `INTEGER` | `1` | `1` = Primary display photo; `0` = Gallery angle. |
| `tag` | `TEXT` | `'General'` | Photo category tag (e.g. `'Front'`, `'Ports'`, `'Screen'`). |
| `sort_order` | `INTEGER` | `0` | Display ordering for gallery views. |
| `created_at` | `DATETIME` | `CURRENT_TIMESTAMP` | Upload timestamp. |

### Table: `location_photos` (warehouse.db)
Legacy photography linked to warehouse shelf locations:

| Column | Type | Description |
|---|---|---|
| `id` | `INTEGER` | Primary key. |
| `location_code` | `TEXT` | Joined against `inventory.location_code`. |
| `original_filename`| `TEXT` | Original uploaded file name. |
| `archive_driver` | `TEXT` | Driver indicator (`'store_local'`, `'spinning_disk'`, `'local'`). |
| `archive_path` | `TEXT` | Path to the original raw or archived file. |
| `optimized_path` | `TEXT` | Path to the display-optimized WebP image (`opt_...webp`). |
| `thumbnail_path` | `TEXT` | Path to the square thumbnail WebP image (`thumb_...webp`). |
| `uploaded_by` | `TEXT` | Origin identifier (`'STORE'`, `'Warehouse Sync'`, or username). |
| `sector` | `TEXT` | Associated hardware category. |

### Table: `users` (store_users.db)
Customer and tender account records:

| Column | Type | Description |
|---|---|---|
| `id` | `INTEGER` | Primary key. |
| `username` | `TEXT UNIQUE` | Login username. |
| `email` | `TEXT UNIQUE` | Email address. |
| `password_hash` | `TEXT` | bcrypt password hash. |
| `role` | `TEXT` | `'customer'` or `'tender'` / `'admin'`. |
| `display_name` | `TEXT` | Human-readable display name. |
| `phone` | `TEXT` | Contact phone number. |
| `address_line1` | `TEXT` | Street address. |
| `city`, `state`, `zip` | `TEXT` | Delivery address components. |
| `created_at` | `DATETIME` | Registration timestamp. |

### Table: `orders` (store_users.db)
Master order records:

| Column | Type | Description |
|---|---|---|
| `id` | `INTEGER` | Primary key. |
| `order_number` | `TEXT UNIQUE` | Human-friendly reference (e.g. `'LPC-2026-FC730'`). |
| `user_id` | `INTEGER` | FK → `users.id` (NULL for guests). |
| `is_guest` | `INTEGER` | `1` = Guest order, `0` = Registered customer. |
| `customer_name` | `TEXT` | Buyer name. |
| `email` | `TEXT` | Buyer email. |
| `phone` | `TEXT` | Buyer phone. |
| `shipping_address` | `TEXT` | Delivery address (concatenated). |
| `total_amount` | `REAL` | Order total in USD. |
| `status` | `TEXT` | Order status (`'Confirmed'`). |
| `notes` | `TEXT` | Special instructions. |
| `created_at` | `DATETIME` | Order placement timestamp. |

### Table: `order_items` (store_users.db)
Individual line items per order:

| Column | Type | Description |
|---|---|---|
| `id` | `INTEGER` | Primary key. |
| `order_id` | `INTEGER` | FK → `orders.id`. |
| `product_id` | `INTEGER` | Source inventory item ID. |
| `product_title` | `TEXT` | Snapshot of product title at time of purchase. |
| `price` | `REAL` | Unit price at time of purchase. |
| `quantity` | `INTEGER` | Units purchased. |
| `subtotal` | `REAL` | `price × quantity`. |
| `image_path` | `TEXT` | Product image path snapshot. |

---

## 4. Location Code Isolation Pattern

> [!IMPORTANT]
> **Why Location Isolation Matters:**
> In the warehouse, a single shelf location code like `G2-L4` may contain 15 units of laptops. If a store operator publishes one of those laptops with a custom photo, updating `location_photos` for `location_code = 'G2-L4'` would overwrite the physical shelf photo for all other 14 laptops in that shelf.

To eliminate photo collisions:
- When a warehouse item is posted **without** a custom photo, it retains its warehouse `location_code` and inherits existing warehouse photography (via `location_photos` or `product_photos` fallback).
- When a warehouse item is posted **with a custom photo**, [`Inventory::postFromWarehouse()`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/core/Inventory.php) assigns an isolated location code:
  ```php
  $storeLoc = 'STORE-WH-' . (int)$id;
  $this->db->prepare("UPDATE inventory SET location_code = ? WHERE id = ?")->execute([$storeLoc, (int)$id]);
  ```
  This guarantees that custom storefront photos belong **exclusively** to that specific listing and never alter physical warehouse shelf photography.

---

## 5. Media & Image Processing Pipeline (`StoreImageProcessor`)

All store photography is completely self-contained within [`store/images/store/`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/images/store/).

### Processing Flow
1. **Upload Received**: `tender_action.php` receives `$_FILES['photo']`.
2. **Security & MIME Verification**: [`StoreImageProcessor::processUpload()`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/core/StoreImageProcessor.php) checks extension whitelist (`jpg`, `jpeg`, `png`, `webp`, `gif`) and reads binary MIME type via `finfo(FILEINFO_MIME_TYPE)`.
3. **Dual-Tier WebP Generation**:
   - **Optimized Full View**: Scaled proportionally to max 1200px width/height at 85% WebP quality (`opt_store_[id].webp`).
   - **Square Thumbnail View**: Scaled and center-cropped to 250x250px at 80% WebP quality (`thumb_store_[id].webp`).
   - **Sanitized Raw Storage**: Original file archived as `raw_store_[id].[ext]`.
4. **Graceful Fallback**: If the server does not have the PHP GD extension loaded, the raw file is copied and used across all tiers without throwing fatal errors.

### Photo Resolution Priority
When rendering product cards, modals, or the cart, image resolution follows this priority:
1. **`product_photos`** (item-first): Primary photo for the specific `item_id`.
2. **`location_photos`** (shelf-based): Photo for the item's `location_code`.
3. **`Inventory::resolveImagePath()`**: 5-step cascading fallback resolving store-local, basename, marketing, orders, and finally `images/placeholder.svg`.

---

## 6. API & Action Controller (`tender_action.php`)

All operational mutations route through [`store/tender_action.php`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/tender_action.php). Authentication is guarded via `Tender::isLoggedIn()`. Unauthenticated requests receive a `401` JSON error (AJAX) or redirect to `tender_login.php`.

### GET Endpoints

| Parameter | Description | Response |
|---|---|---|
| `action=get_warehouse_items&sector=[sec]&search=[term]` | Live debounce search across warehouse items. | `application/json` |
| `action=get_product_photos&id=[id]` | Fetch all photos for a specific product. | `application/json` |

### POST Endpoints

| Parameter | Description | Response |
|---|---|---|
| `action=post_warehouse` (`id`, `price`, `quantity`, `sector`, `specs_json`, `photo`) | Publish a warehouse item with custom overrides. | JSON (AJAX) or Redirect |
| `action=unpost` (`id`) | Set `is_posted = 0` to safely remove item from store without deleting warehouse records. | JSON (AJAX) or Redirect |
| `action=add` (`brand`, `model`, `price`, `quantity`, `sector`, `specs_json`, `photo`) | Create a custom store-owned product. | Redirect |
| `action=edit` (`id`, `brand`, `model`, `price`, `quantity`, `sector`, `specs_json`, `photo`) | Update product fields and photo inline. | Redirect |
| `action=delete` (`id`) | Permanently delete a store custom product. | Redirect |
| `action=upload_product_photo` (`id`, `photo`, `tag`, `is_primary`) | Upload a new photo angle to the product gallery. | `application/json` |
| `action=set_primary_photo` (`id`, `photo_id`) | Set a specific photo as the primary display image. | `application/json` |
| `action=delete_product_photo` (`id`, `photo_id`) | Delete a photo from the product gallery. | `application/json` |

---

## 7. Checkout & Order Pipeline

The checkout flow is handled by [`store/checkout.php`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/checkout.php) and [`store/core/Order.php`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/core/Order.php):

1. **Cart items are hydrated** from `$_SESSION['cart']` via `Cart::getHydrated($db)`, or a single item is resolved for Buy-Now flow (`?buy_now=[id]`).
2. **Terms acceptance** is enforced (checkbox must be checked).
3. **Guest account creation** is optional during checkout (auto-registers and logs in if password provided).
4. **Order is created atomically** via `Order::createOrder()`:
   - Master order record inserted into `orders` table (store_users.db).
   - Line items inserted into `order_items` table.
   - Physical warehouse inventory is decremented via `Inventory::reduceQuantity()` (warehouse.db).
   - Transaction is rolled back on any failure.
5. **Order number** is generated as `LPC-YYYY-XXXXX` (year + 5-char hex).
6. **Redirect** to `order_confirmation.php?order=[number]` with printable receipt.

---

## 8. Related Documentation

- [**`AGENT_HANDOVER.md`**](file:///c:/Users/Laptop/Documents/wh.latinospc/store/docs/AGENT_HANDOVER.md): The essential 6 Golden Rules and survival guide for AI agents.
- [**`COMPONENTS_GUIDE.md`**](file:///c:/Users/Laptop/Documents/wh.latinospc/store/docs/COMPONENTS_GUIDE.md): Design tokens, themes, and reusable frontend views.
- [**`DATABASE_REFERENCE.md`**](file:///c:/Users/Laptop/Documents/wh.latinospc/store/docs/DATABASE_REFERENCE.md): Full schema definitions, PRAGMA concurrency rules, and SQL query book.
- [**`RECIPES_AND_EXTENSIONS.md`**](file:///c:/Users/Laptop/Documents/wh.latinospc/store/docs/RECIPES_AND_EXTENSIONS.md): Step-by-step blueprints for payments, audit logs, condition grading, and receipts.
- [**`TESTING_AND_VERIFICATION.md`**](file:///c:/Users/Laptop/Documents/wh.latinospc/store/docs/TESTING_AND_VERIFICATION.md): Headless test scripts and pre-completion QA checklists.
