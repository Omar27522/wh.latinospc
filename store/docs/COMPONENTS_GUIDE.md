# 🎨 Storefront Components & UI Design Guide (`/store`)

This guide covers the frontend design tokens, theme implementation, reusable view components, and client-side interactions across the **LatinosPC Storefront (`latinospc.com`)**.

---

## 1. Design Tokens & Theming System

The storefront uses a modern, high-contrast design system with full support for both **Light** and **Dark** themes defined in [`store/assets/css/theme.css`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/assets/css/theme.css).

### CSS Variables Dictionary

| Token Name | Light Mode Value | Dark Mode Value | Usage |
|---|---|---|---|
| `--primary-color` | `#0284c7` | (dark variant) | Cobalt / vibrant blue. Primary accents, buttons, links |
| `--primary-hover` | `#0369a1` | (dark variant) | Darker blue hover states |
| `--primary-dark` | `#0f172a` | (dark variant) | Deep navy. Card titles, hero text |
| `--primary-light` | `#e0f2fe` | (dark variant) | Soft blue tint for highlights |
| `--accent-emerald` | `#10b981` | `#10b981` | In-stock badges, success, checkout confirmation |
| `--accent-amber` | `#f59e0b` | `#f59e0b` | Warning, unpost actions |
| `--accent-rose` | `#ef4444` | `#ef4444` | Delete, danger, error |
| `--background` | `#f8fafc` | `#0b1120` | Main page canvas |
| `--card-bg` | `#ffffff` | `#111827` | Product cards, modal surfaces |
| `--card-border` | `#e2e8f0` | `#1e293b` | Card borders, dividers |
| `--header-bg` | `rgba(255,255,255,0.85)` | (dark variant) | Glassmorphic header surface |
| `--footer-bg` | `#f1f5f9` | `#0b1120` | Footer background |
| `--text-color` | `#0f172a` | `#f8fafc` | Body & heading text |
| `--light-text` | `#475569` | `#94a3b8` | Secondary labels, specs, subtitles |
| `--dim-text` | `#94a3b8` | (dark variant) | Timestamps, minor metadata |
| `--input-bg` | `#f8fafc` | `#0f172a` | Input field backgrounds |
| `--input-border` | `#cbd5e1` | `#334155` | Input strokes |
| `--input-focus` | `#0284c7` | (dark variant) | Input focus ring |
| `--border-radius` | `16px` | — | Cards & modals |
| `--border-radius-sm` | `8px` | — | Buttons & inputs |
| `--border-radius-pill` | `9999px` | — | Badges & pill buttons |

### Zero-Flash Theme Execution
The theme toggle in [`store.js`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/assets/js/store.js) reads `localStorage.getItem('theme')` and sets `document.documentElement.setAttribute('data-theme', ...)` immediately. The `toggleTheme()` function cycles between `'light'` and `'dark'`.

---

## 2. Reusable View Components

### 2.1 Global Header (`views/header.php`)
- **Logo**: Branded `LAtinosPC.com` header with manuscript font styling and "PC, is for Personal Computer" tagline.
- **Category Navigation**: Quick filters for Laptops, Desktops, Servers, Parts — each linking to `category.php?cat=...` with active state highlighting.
- **Cart Badge**: Real-time item counter (`Cart::getCount()`) with pill badge, clicking opens the Mini-Cart Drawer via `openCartDrawer(event)`.
- **Auth Navigation**: Displays one of three states:
  - 👤 **Customer name** (link to `account.php`) if `StoreAuth::isCustomer()`.
  - 🏪 **Tender name** (link to `account.php`) if `StoreAuth::isTender()`.
  - 🔑 **Sign In** (link to `login.php`) if guest.
- **Theme Switcher**: Button calling `toggleTheme()` to cycle light/dark mode with `localStorage` persistence.
- **Tender Top Bar**: Included via `views/tender/tender_bar.php` — only visible to authenticated Tenders.
- **Customer Preview Toggle**: `?preview=1` / `?preview=0` handled in header.php, calling `Tender::setCustomerPreview()`.

### 2.2 Modular Product Card (`views/product_card.php`)
Automatically delegates to `views/tender/product_card_tender.php` when `Tender::isTenderMode()` is true.

#### Customer (Shopper) View
- **Responsive `<picture>`**: `<source>` for mobile thumbnails + full-size `<img>` with lazy loading and `onerror` fallback.
- **Zoom Badge**: `.img-zoom-badge` button opens the high-res hardware inspection lightbox (`openImageZoom()`).
- **Scarcity Badge**: `🔥 Only X unit(s) left` when `quantity <= 3`.
- **Hardware Spec Chips**: Parsed via `UI::parseDetails()` into pill chips with icons (CPU, RAM, Storage, etc.).
- **Summary Line**: Truncated plain-text description.
- **"Full Specs & Condition" Button**: Opens the product detail modal (`openProductModal()`).
- **Card Footer**: Price (bold, large) + "🛒 Add to Cart" form submitting to `cart.php`.
- **Embedded JSON**: `<script type="application/json">` with serialized product data for zero-latency modal rendering.

#### Tender (Staff) Edit View (`views/tender/product_card_tender.php`)
- **Floating Action Toolbar**: Non-overlapping Unpost button (warehouse items only) and Delete button.
- **Photo Studio Trigger**: Camera icon overlay opens the Photo Studio modal for multi-angle gallery management.
- **Inline Edit Fields**: Brand, Model, Price, Stock Quantity, Sector dropdown — all pre-filled.
- **Live Specs Editor**: Textarea pre-filled with raw specs/JSON.
- **Origin Badge**: `📍 G2-L4` for warehouse items, `🏪 Custom` for store-created items.
- **Quick Update Button**: Single-click saves inline changes via `tender_action.php?action=edit`.

### 2.3 Product Detail Modal (`views/product_modal.php`)
- Full-resolution product image with zoom badge trigger.
- Complete hardware manifest: title, category, all spec chips, full description.
- Stock availability display with scarcity warning.
- Terms disclosure: inline "All-Sales-Final" notice with link to `terms.php`.
- Dual action buttons: "🛒 Add to Cart" form and "⚡ Acquire Now" (Buy-Now checkout link).
- Close button and backdrop click dismissal.

### 2.4 Image Zoom Modal (`views/image_zoom_modal.php`)
- High-res hardware inspection lightbox with multi-angle gallery cycling.
- Pan-and-zoom magnification up to 350% with smooth transitions.
- Controls: mouse-wheel zoom, click-and-drag pan, touch gestures, and keyboard (arrow keys, +/-, Escape).
- Responsive viewport sizing.

### 2.5 Mini-Cart Drawer (`views/mini_cart_drawer.php`)
- Slide-out overlay drawer on the right side of the screen.
- Displays all cart items with thumbnails, titles, prices, and quantity controls (`+`, `-`, remove).
- Live subtotal and total recalculation.
- "Proceed to Checkout" button linking to `checkout.php`.
- "Continue Shopping" and close actions.

### 2.6 Photo Studio Modal (`views/tender/photo_studio_modal.php`)
- Per-product photography management modal (Tender only).
- **Gallery Grid**: Displays all uploaded photos with set-as-primary toggle, delete button, and tag labels.
- **Camera Capture**: Direct `capture="environment"` input for mobile/tablet rear camera snapping.
- **File Upload**: Standard file picker for desktop uploads.
- **Tag Selection**: Category tags for photo angles (Front, Back, Ports, Screen, General).
- **Primary Badge**: Green "★ Primary" indicator on the current hero image.
- **AJAX Operations**: All photo CRUD via `tender_action.php` without page reload.

### 2.7 Warehouse Stock Drawer (`views/tender/warehouse_drawer.php`)
A slide-over drawer modal for browsing, searching, and publishing from real warehouse stock:
- **Header**: Live count counter, search bar, close button.
- **Sector Filter Pills**: All, Laptops, Desktops, Gaming, Servers, Parts.
- **Live Debounced Search**: 300ms debounce calling `tender_action.php?action=get_warehouse_items&search=...`.
- **Card Actions**:
  - **🚀 Quick Post**: Instant one-click posting using default attributes and a specified retail price.
  - **⚙️ Customize Details**: Expandable drawer revealing fields to adjust retail price, allocated quantity, refined title, public specs description, category sector, and **Upload Custom Store Photo (Optional)**.
- **Photo Preview in Modal**: File input includes instant preview showing thumbnail, filename, and size before publishing.

### 2.8 Tender Top Bar (`views/tender/tender_bar.php`)
- Only visible to authenticated Tenders (hidden for guests and customers).
- **Normal Mode**: Displays Tender identity + role badge, "📦 Warehouse Stock [N]" button (opens drawer), "👁️ Preview Customer View" toggle, and "🚪 Sign Out" link.
- **Preview Mode**: Displays "👁️ Public Customer Preview" notice, "✏️ Exit Preview & Edit Catalog" button, and "🚪 Test as Public Guest" sign-out link.

### 2.9 Add Item Component (`views/tender/add_item_tender.php`)
- Displayed as the first card in the grid when Tender is active.
- Top action: "⚡ Post from Warehouse Stock" button opens the warehouse drawer.
- Divider: "OR MANUAL CUSTOM ITEM".
- Form inputs for Brand, Model, Specs, Price, Quantity, and Sector.
- Instant photo preview before submission.

### 2.10 Shopping Cart Page (`cart.php`)
- Hydrates items from session storage via `Cart::getHydrated($db)`.
- Item thumbnail resolution via `Inventory::resolveImagePath()`.
- Quantity adjustment controls (`+`, `-`, and remove).
- Subtotal per item and total calculations.
- "Proceed to Checkout" button linking to `checkout.php`.

### 2.11 Checkout Page (`checkout.php`)
- Supports **Buy-Now** (single item via `?buy_now=[id]`) and **Cart checkout** (full cart) flows.
- **Order Summary Panel**: Lists all items with thumbnails, titles, prices, quantities, and subtotals.
- **Contact & Delivery Form**: Customer name, email, phone, address (line, city, state, zip), and order notes.
- **Pre-fill for logged-in customers**: Automatically populates fields from `StoreAuth::getCurrentUserDetails()`.
- **Guest Account Creation**: Optional checkbox + password field to register during checkout.
- **Profile Save**: Option for logged-in users to save updated contact/delivery info back to their profile.
- **Terms Acceptance**: Required checkbox linking to `terms.php` modal.
- **"Place Order" button**: Submits to `Order::createOrder()` for atomic processing.

### 2.12 Order Confirmation Page (`order_confirmation.php`)
- Confirmation banner with 🎉 emoji, customer name, and order reference.
- Order metadata grid: reference number, date, status, total.
- Itemized receipt table with thumbnails, titles, quantities, and prices.
- Delivery address display.
- Terms disclosure reminder (All-Sales-Final).
- "🖨️ Print Receipt" button with `@media print` optimization.
- "Continue Shopping" link back to `index.php`.

### 2.13 Customer Account Dashboard (`account.php`)
- Profile tab: Edit display name, email, phone, and delivery address.
- Order History tab: List of past orders with itemized details, dates, and totals.
- Password Change: Current password verification + new password with confirmation.

### 2.14 Footer (`views/footer.php`)
- Branded footer with copyright, legal links (Terms of Sale), and external link to `latinospc.com`.

---

## 3. Client-Side JavaScript Architecture

### File: [`store.js`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/assets/js/store.js)
Core client-side functionality:
- **`toggleTheme()`**: Cycles light/dark mode, persists to `localStorage`.
- **`openCartDrawer(event)` / `closeCartDrawer()`**: Slide-out mini-cart animation.
- **`openProductModal(id)` / `closeProductModal()`**: Product detail modal with data from embedded JSON payloads.
- **`openImageZoom(event, id)` / `closeImageZoom()`**: High-res zoom lightbox with pan/zoom/gallery controls.
- **`openWarehouseModal()` / `closeWarehouseModal()`**: Warehouse stock drawer trigger.
- **`openPhotoStudio(id)` / `closePhotoStudio()`**: Photo studio modal with AJAX gallery management.
- **`previewImage(input)`**: Instant `FileReader`-based image preview in inline editors.

### File: [`warehouse_drawer.js`](file:///c:/Users/Laptop/Documents/wh.latinospc/store/assets/js/warehouse_drawer.js)
Warehouse drawer search, filtering, card rendering, and publishing:
- **Debounced search**: 300ms delay before AJAX fetch from `tender_action.php?action=get_warehouse_items`.
- **Sector filter pills**: Client-side filtering by hardware category.
- **Dynamic card rendering**: Renders warehouse item cards with customization drawers.
- **Post/Customize workflow**: Inline forms for price, quantity, specs, and photo before publishing.
