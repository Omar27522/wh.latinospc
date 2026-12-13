# 🛍️ LatinosPC Hardware Storefront (`/store`)

The **LatinosPC Storefront** is a modular, high-performance e-commerce catalog for selling refurbished and as-is computer hardware directly from the warehouse inventory database.

It is split cleanly into three distinct actors:
1. **The Tender**: Authenticated staff/warehouse operator with inventory publishing, pricing, photo editing, and curation privileges.
2. **The Customer**: Registered shopper with order history, address book, and profile management.
3. **The Guest**: Anonymous visitor who can browse, add to cart, and check out without creating an account.

---

## 👥 The System Roles

### 🏪 1. The Tender (Staff / Privileged Operator)
- **Authentication**: Checked via `Tender::isLoggedIn()` / `Tender::isTenderMode()`. Tender sessions are established through `store/tender_login.php` and managed by `core/StoreAuth.php`.
- **Tender Top Bar (`views/tender/tender_bar.php`)**: A dedicated staff banner above the storefront showing tender identity + role, live warehouse stock count badge, Customer Preview toggle, and sign out.
- **Physical Stock Publishing (`views/tender/warehouse_drawer.php`)**: Slide-over drawer to search warehouse inventory by sector/keyword and publish directly to the storefront with custom pricing, quantity, specs, and photography.
- **Inline Editing (`views/tender/product_card_tender.php`)**: Edit title, category, description, and price inline on cards without navigating to a separate dashboard. Non-overlapping Unpost and Delete buttons in a floating action toolbar.
- **Photo Studio (`views/tender/photo_studio_modal.php`)**: Per-product multi-angle photo gallery manager with mobile camera capture, file upload, set-as-primary, delete, and tag management.
- **Manual Intake (`views/tender/add_item_tender.php`)**: Card for adding custom non-warehouse items with photo upload.
- **Customer Preview (`?preview=1`)**: Allows the Tender to preview the store exactly as a public shopper sees it (hides edit cards & warehouse drawer) with a 1-click toggle back.
- **Controller (`tender_action.php`)**: Centralized REST/AJAX endpoint for posting, unposting, adding, updating, deleting items, and photo CRUD operations.

### 🛒 2. The Customer (Registered Shopper)
- **Authentication**: Managed via `core/StoreAuth.php` with an isolated database (`data/db/store_users.db`).
- **Login / Registration**: Dedicated pages (`login.php`, `register.php`) with form validation and duplicate-user checks.
- **Account Dashboard (`account.php`)**: Profile editing, shipping address management, order history with itemized details, and password changes.
- **Checkout**: Pre-filled contact and delivery information from profile. Option to save updated details back to profile during checkout.

### 👤 3. The Guest (Anonymous Visitor)
- **Clean Customer Header**: The store navigation contains only the store logo, category links, cart counter, sign-in link, and theme toggle.
- **Public Product Cards (`views/product_card.php`)**: Polished hardware cards displaying title, specs chips, price, scarcity badges, and the "Add to Cart" action.
- **Product Detail Modal (`views/product_modal.php`)**: Full hardware manifest with parsed specs, condition notes, terms disclosure, and direct Acquire/Add to Cart actions.
- **Image Zoom (`views/image_zoom_modal.php`)**: Multi-angle, high-res pan-and-zoom lightbox (up to 350%) with mouse-wheel, drag, touch, and keyboard controls.
- **Mini-Cart Drawer (`views/mini_cart_drawer.php`)**: Slide-out cart with live quantity controls and subtotal calculation, no page redirect needed.
- **Cart & Checkout (`cart.php`, `checkout.php`)**: Session-based cart with Express checkout supporting both Buy-Now (single item) and full cart flows. Optional account creation during guest checkout.
- **Order Confirmation (`order_confirmation.php`)**: Receipt page with printable UCC-compliant invoice.

---

## 🧭 Directory Structure

```
store/
├── index.php                   # Storefront catalog home (hero + product grid)
├── category.php                # Category-filtered catalog (?cat=laptops, desktops, servers, parts)
├── cart.php                    # Session-backed shopping cart with quantity controls
├── checkout.php                # Express & Guest checkout (Buy-Now + Cart, order placement)
├── order_confirmation.php      # Post-checkout receipt with printable UCC-compliant confirmation
├── login.php                   # Customer shopper login page
├── register.php                # Customer self-registration page
├── account.php                 # Customer dashboard (profile, addresses, order history, password)
├── logout.php                  # Universal logout (Customer + Tender session teardown)
├── tender_login.php            # Dedicated Tender (staff) login portal with rate-limiting
├── tender_action.php           # Central REST/AJAX controller for all Tender operations
├── admin_action.php            # Backwards-compatible forwarder → tender_action.php
├── terms.php                   # Legal "All-Sales-Final" terms of sale & warranty disclaimers
├── .htaccess                   # Apache rewrite rules and security headers
├── favicon.ico                 # Site favicon
│
├── core/                       # Modular Business Logic Layer
│   ├── db.php                  # Warehouse DB connection (Database::warehouse() or PDO fallback)
│   ├── Inventory.php           # Catalog queries, warehouse posting, stock deduction, photo management
│   ├── Cart.php                # Session-based cart model (add, update, remove, clear, hydrate)
│   ├── Order.php               # Order creation, atomic inventory deduction, order history retrieval
│   ├── StoreAuth.php           # Central auth service (Guest/Customer/Tender), store_users.db
│   ├── Tender.php              # Tender role detection, preview toggle, session guards
│   ├── StoreImageProcessor.php # Dual-tier WebP optimization & square thumbnail generator
│   └── UI.php                  # Template helpers (escaping, currency, badges, spec parsing)
│
├── views/                      # Clean, Focused View Partials
│   ├── header.php              # Global navbar (logo, categories, cart badge, auth nav, theme toggle)
│   ├── footer.php              # Global footer with legal links
│   ├── product_card.php        # Customer card (auto-delegates to tender card if Tender active)
│   ├── product_card_edit.php   # Legacy inline product editor (backwards compatibility)
│   ├── product_modal.php       # Full-specs detail modal with zoom trigger, terms, and actions
│   ├── image_zoom_modal.php    # High-res multi-angle pan-and-zoom lightbox (up to 350%)
│   ├── mini_cart_drawer.php    # Slide-out cart drawer with live quantity controls
│   ├── add_item.php            # Wrapper → views/tender/add_item_tender.php
│   ├── warehouse_modal.php     # Wrapper → views/tender/warehouse_drawer.php
│   └── tender/                 # Dedicated Privileged Tender Views
│       ├── tender_bar.php      # Sticky staff toolbar (identity, stock count, preview, sign out)
│       ├── product_card_tender.php  # Inline card editor with Unpost & Delete action toolbar
│       ├── add_item_tender.php      # Manual custom item intake card with photo upload
│       ├── warehouse_drawer.php     # Slide-over warehouse stock publishing drawer
│       └── photo_studio_modal.php   # Per-product photo gallery manager (camera + upload)
│
├── assets/                     # Static Presentation Assets
│   ├── css/
│   │   ├── theme.css           # Design tokens: colors, surfaces, typography, elevation (light + dark)
│   │   ├── store.css           # Grid layouts, hero section, header & footer styles
│   │   └── components.css      # Cards, modals, tender bar, drawers, badges, buttons, forms
│   ├── js/
│   │   ├── store.js            # Core client: theme toggle, cart drawer, modals, zoom, checkout
│   │   └── warehouse_drawer.js # Warehouse drawer: search, filter, card render, post/customize
│   └── fonts/
│       └── font.ttf            # LatinosPC manuscript brand font
│
├── images/
│   ├── placeholder.svg         # Zero-dependency SVG fallback image
│   ├── sample/                 # Sample product imagery
│   └── store/                  # Vault for uploaded WebP product photography
│
└── docs/                       # Technical Reference Documentation
    ├── AGENT_HANDOVER.md       # AI agent survival guide & 6 Golden Rules
    ├── ARCHITECTURE.md         # System architecture, databases, image pipeline, API contracts
    ├── COMPONENTS_GUIDE.md     # Frontend design tokens, view components, JS handlers
    ├── DATABASE_REFERENCE.md   # Full schema definitions, PRAGMA rules, SQL cookbook
    ├── RECIPES_AND_EXTENSIONS.md # Step-by-step blueprints for payments, auditing, grading
    └── TESTING_AND_VERIFICATION.md # Headless test suites & pre-completion QA checklists
```

---

## ⚡ The 6 Golden Rules for Future Agents

1. **Role Separation (Tender vs User)**:
   - Check `Tender::isTenderMode()` when rendering staff controls or inline forms.
   - Use `Tender::isLoggedIn()` and `Tender::isCustomerPreview()` to distinguish staff viewing public mode.
2. **Store Photos Belong in `store/images/store/`**:
   - Always upload photos through `StoreImageProcessor::processUpload($file)` to produce `opt_...webp` and `thumb_...webp`.
3. **Never Overwrite Shared Warehouse Shelf Photos**:
   - When posting warehouse stock with a custom photo, use an isolated location code (`STORE-WH-$id`) so other units on that shelf bin keep their photo intact.
4. **Never `DELETE` Physical Warehouse Records**:
   - When unposting warehouse items from the storefront, update `is_posted = 0`. Only custom store items (`user_owner = 'STORE'`) may be deleted.
5. **Keep Views and Logic Decoupled**:
   - Keep `.php` view templates concise and focused on markup. Put business logic in `core/` and browser interactions in `assets/js/`.
6. **Respect Vanilla CSS & Theme Variables**:
   - All styles must use CSS variables from `assets/css/theme.css`. Never introduce TailwindCSS or bulky frameworks unless explicitly instructed.

---

## 🛠️ How to Make Common Changes (Cheat Sheet)

### How to Add a New Category:
1. In `views/header.php`, add a link: `<a href="category.php?cat=monitors">Monitors</a>`.
2. In `views/tender/add_item_tender.php`, `views/tender/product_card_tender.php`, and `assets/js/warehouse_drawer.js`, add `<option value="Monitors">Monitors</option>`.

### How to Add a New Tender Feature (e.g. Bulk Price Discounting):
1. In `core/Tender.php`: check permissions with `Tender::isAdmin()`.
2. In `tender_action.php`: add the action case `bulk_discount`.
3. In `views/tender/tender_bar.php`: add the button trigger to the tender bar.

### How to Test Changes:
Run the PHP CLI syntax checks:
```powershell
Get-ChildItem -Path . -Filter *.php -Recurse | ForEach-Object { php -l $_.FullName }
```
