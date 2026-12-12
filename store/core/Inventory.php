<?php
// core/Inventory.php
/**
 * LatinosPC Store - Core Inventory Service
 * Manages storefront catalog, warehouse synchronization, and product media.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/StoreImageProcessor.php';
require_once __DIR__ . '/UI.php';

class Inventory {
    private $db;

    public function __construct($db) {
        $this->db = $db;
        $this->ensureSchema();
    }

    /**
     * Self-healing database schema verification
     * Guarantees is_posted column, product_photos table, and indexes exist.
     */
    private function ensureSchema() {
        try {
            $cols = $this->db->query("PRAGMA table_info(inventory)")->fetchAll(PDO::FETCH_ASSOC);
            $names = array_column($cols, 'name');
            if (!empty($names) && !in_array('is_posted', $names)) {
                $this->db->exec("ALTER TABLE inventory ADD COLUMN is_posted INTEGER DEFAULT 0");
                $this->db->exec("CREATE INDEX IF NOT EXISTS idx_inv_is_posted ON inventory(is_posted)");
                $this->db->exec("UPDATE inventory SET is_posted = 1 WHERE user_owner = 'STORE'");
            }

            // Create dedicated product_photos table for item-first photography
            $this->db->exec("
                CREATE TABLE IF NOT EXISTS product_photos (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    item_id INTEGER NOT NULL,
                    original_filename TEXT NOT NULL,
                    optimized_path TEXT NOT NULL,
                    thumbnail_path TEXT NOT NULL,
                    archive_path TEXT,
                    is_primary INTEGER DEFAULT 1,
                    tag TEXT DEFAULT 'General',
                    sort_order INTEGER DEFAULT 0,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (item_id) REFERENCES inventory(id) ON DELETE CASCADE
                )
            ");
            $this->db->exec("CREATE INDEX IF NOT EXISTS idx_product_photos_item ON product_photos(item_id, is_primary, sort_order)");
        } catch (Exception $e) {
            // Silently continue if database or table is not ready
        }
    }

    /**
     * Fetch active storefront products (posted items or store-created products)
     *
     * @param string|null $category Filter by hardware sector (e.g. 'Laptops', 'Desktops')
     * @return array Formatted product cards
     */
    public function getProducts($category = null) {
        $sql = "
            SELECT 
                i.id,
                i.sector as category,
                i.brand || ' ' || i.model as title,
                i.specs_json as description,
                i.brand,
                i.model,
                i.price,
                i.quantity,
                i.location_code,
                i.user_owner,
                i.is_posted,
                i.updated_at,
                i.created_at,
                COALESCE(pp.archive_path, lp.archive_path, pp.optimized_path, lp.optimized_path) as raw_image,
                COALESCE(pp.optimized_path, lp.optimized_path) as image,
                COALESCE(pp.thumbnail_path, lp.thumbnail_path) as thumb
            FROM inventory i
            LEFT JOIN (
                SELECT item_id, optimized_path, thumbnail_path, archive_path
                FROM product_photos 
                WHERE is_primary = 1
            ) pp ON i.id = pp.item_id
            LEFT JOIN location_photos lp ON i.location_code = lp.location_code
            WHERE (i.is_posted = 1 OR i.user_owner = 'STORE')
        ";

        $params = [];
        if (!empty($category) && strtolower($category) !== 'all') {
            $sql .= " AND i.sector LIKE ?";
            $params[] = '%' . $category . '%';
        }

        $sql .= " GROUP BY i.id ORDER BY i.updated_at DESC, i.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->formatProducts($items);
    }

    /**
     * Get available physical warehouse products ready for posting to the storefront
     *
     * @param string|null $sector Optional category filter
     * @param string|null $search Optional search term across brand, model, specs, shelf
     * @return array Formatted warehouse products
     */
    public function getWarehouseAvailableProducts($sector = null, $search = null) {
        $sql = "
            SELECT 
                i.id,
                i.sector as category,
                i.brand || ' ' || i.model as title,
                i.specs_json as description,
                i.brand,
                i.model,
                i.price,
                i.quantity,
                i.location_code,
                i.user_owner,
                i.is_posted,
                i.updated_at,
                i.created_at,
                COALESCE(pp.optimized_path, lp.optimized_path) as image,
                COALESCE(pp.thumbnail_path, lp.thumbnail_path) as thumb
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
        ";

        $params = [];
        if (!empty($sector) && strtolower($sector) !== 'all') {
            $sql .= " AND i.sector LIKE ?";
            $params[] = '%' . $sector . '%';
        }
        if (!empty($search)) {
            $sql .= " AND (i.brand LIKE ? OR i.model LIKE ? OR i.specs_json LIKE ? OR i.location_code LIKE ?)";
            $term = '%' . $search . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $sql .= " GROUP BY i.id ORDER BY i.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->formatProducts($items);
    }

    /**
     * Count unposted physical warehouse items in stock
     */
    public function getWarehouseStockCount() {
        try {
            $stmt = $this->db->query("
                SELECT COUNT(*) FROM inventory 
                WHERE (is_posted = 0 OR is_posted IS NULL) 
                  AND (user_owner != 'STORE' OR user_owner IS NULL) 
                  AND quantity > 0
            ");
            return (int)($stmt->fetchColumn() ?: 0);
        } catch (Exception $e) {
            return 0;
        }
    }

    /**
     * Publish a warehouse product to the store with customized retail pricing and specs
     */
    public function postFromWarehouse($id, $data = [], $file = null) {
        $fields = ["is_posted = 1", "updated_at = CURRENT_TIMESTAMP"];
        $params = [];

        if (isset($data['price']) && $data['price'] !== '') {
            $fields[] = "price = ?";
            $params[] = (float)$data['price'];
        }
        if (isset($data['quantity']) && $data['quantity'] !== '') {
            $fields[] = "quantity = ?";
            $params[] = (int)$data['quantity'];
        }
        if (!empty($data['brand'])) {
            $fields[] = "brand = ?";
            $params[] = trim($data['brand']);
        }
        if (!empty($data['model'])) {
            $fields[] = "model = ?";
            $params[] = trim($data['model']);
        }
        if (isset($data['specs_json']) && $data['specs_json'] !== '') {
            $fields[] = "specs_json = ?";
            $params[] = $data['specs_json'];
        }
        if (!empty($data['sector'])) {
            $fields[] = "sector = ?";
            $params[] = trim($data['sector']);
        }

        $params[] = (int)$id;
        $sql = "UPDATE inventory SET " . implode(', ', $fields) . " WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $res = $stmt->execute($params);

        // If custom photo uploaded, attach directly to this product in product_photos
        if ($file && $file['error'] === UPLOAD_ERR_OK) {
            $this->handleProductPhotoUpload((int)$id, $file, 1, 'Hero');
        }

        return $res;
    }

    /**
     * Unpost a product from storefront (leaves physical warehouse inventory untouched)
     */
    public function unpostProduct($id) {
        $stmt = $this->db->prepare("UPDATE inventory SET is_posted = 0, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        return $stmt->execute([(int)$id]);
    }

    /**
     * Create a new manual custom store item
     */
    public function add($data, $file = null) {
        $brand = trim($data['brand'] ?? '');
        $model = trim($data['model'] ?? '');
        $specs = $data['specs_json'] ?? '';
        $sector = $data['sector'] ?? 'Laptops';
        $price = (float)($data['price'] ?? 0);
        $qty = (int)($data['quantity'] ?? 1);

        $loc = 'STORE-FRONT-' . strtoupper(substr(md5(uniqid()), 0, 6));
        $this->ensureLocationExists($loc);

        $stmt = $this->db->prepare("
            INSERT INTO inventory (user_owner, sector, location_code, brand, model, specs_json, quantity, price, is_posted) 
            VALUES ('STORE', ?, ?, ?, ?, ?, ?, ?, 1)
        ");
        $stmt->execute([$sector, $loc, $brand, $model, $specs, $qty, $price]);
        $newId = (int)$this->db->lastInsertId();

        if ($file && $file['error'] === UPLOAD_ERR_OK) {
            $this->handleProductPhotoUpload($newId, $file, 1, 'Hero');
        }
    }

    /**
     * Update an existing product
     */
    public function update($id, $data, $file = null) {
        $brand = trim($data['brand'] ?? '');
        $model = trim($data['model'] ?? '');
        $specs = $data['specs_json'] ?? '';
        $sector = $data['sector'] ?? 'Laptops';
        $price = (float)($data['price'] ?? 0);
        $qty = isset($data['quantity']) ? (int)$data['quantity'] : null;

        $stmt = $this->db->prepare("SELECT location_code FROM inventory WHERE id = ?");
        $stmt->execute([$id]);
        $loc = $stmt->fetchColumn();
        
        if (!$loc) {
            $loc = 'STORE-FRONT-' . strtoupper(substr(md5(uniqid()), 0, 6));
        }
        $this->ensureLocationExists($loc);

        if ($qty !== null) {
            $stmt = $this->db->prepare("
                UPDATE inventory 
                SET sector = ?, location_code = ?, brand = ?, model = ?, specs_json = ?, price = ?, quantity = ?, updated_at = CURRENT_TIMESTAMP 
                WHERE id = ?
            ");
            $stmt->execute([$sector, $loc, $brand, $model, $specs, $price, $qty, $id]);
        } else {
            $stmt = $this->db->prepare("
                UPDATE inventory 
                SET sector = ?, location_code = ?, brand = ?, model = ?, specs_json = ?, price = ?, updated_at = CURRENT_TIMESTAMP 
                WHERE id = ?
            ");
            $stmt->execute([$sector, $loc, $brand, $model, $specs, $price, $id]);
        }

        if ($file && $file['error'] === UPLOAD_ERR_OK) {
            $this->handleProductPhotoUpload((int)$id, $file, 1, 'Hero');
        }
    }

    /**
     * Deduct product quantity on purchase
     */
    public function reduceQuantity($id, $amount) {
        $stmt = $this->db->prepare("UPDATE inventory SET quantity = MAX(0, quantity - ?) WHERE id = ?");
        $stmt->execute([(int)$amount, $id]);
    }

    /**
     * Delete product (also cleans up associated product_photos)
     */
    public function delete($id) {
        $stmtPhotos = $this->db->prepare("DELETE FROM product_photos WHERE item_id = ?");
        $stmtPhotos->execute([(int)$id]);

        $stmt = $this->db->prepare("DELETE FROM inventory WHERE id = ?");
        $stmt->execute([(int)$id]);
    }

    /**
     * Resolve image URL safely with store-local preference, warehouse fallback, and SVG placeholder
     */
    public static function resolveImagePath($path) {
        if (empty($path)) {
            return 'images/placeholder.svg';
        }

        $cleanPath = ltrim(str_replace('\\', '/', $path), '/');

        // 1. Direct path in store/
        if (file_exists(__DIR__ . '/../' . $cleanPath)) {
            return $cleanPath;
        }

        // 2. Basename in store/images/store/
        $storeBase = basename($cleanPath);
        if (file_exists(__DIR__ . '/../images/store/' . $storeBase)) {
            return 'images/store/' . $storeBase;
        }

        // 3. Fallback: serverWarehouse marketing photo bucket
        if (file_exists(__DIR__ . '/../../serverWarehouse/marketing/' . $cleanPath)) {
            return '../serverWarehouse/marketing/' . $cleanPath;
        }

        // 4. Fallback: serverWarehouse orders location_photos
        if (file_exists(__DIR__ . '/../../serverWarehouse/orders/' . $cleanPath)) {
            return '../serverWarehouse/orders/' . $cleanPath;
        }

        // 5. Default placeholder
        return 'images/placeholder.svg';
    }

    /**
     * Get all gallery photos for a specific product
     */
    public function getProductPhotos($id) {
        try {
            $stmt = $this->db->prepare("
                SELECT id, original_filename, optimized_path, thumbnail_path, archive_path, is_primary, tag, sort_order, created_at 
                FROM product_photos 
                WHERE item_id = ? 
                ORDER BY is_primary DESC, sort_order ASC, id ASC
            ");
            $stmt->execute([(int)$id]);
            $photos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($photos as &$photo) {
                $photo['optimized_url'] = self::resolveImagePath($photo['optimized_path']);
                $photo['thumbnail_url'] = self::resolveImagePath($photo['thumbnail_path']);
                $rawResolved = !empty($photo['archive_path']) ? self::resolveImagePath($photo['archive_path']) : '';
                $photo['zoom_url'] = (!empty($rawResolved) && $rawResolved !== 'images/placeholder.svg') ? $rawResolved : $photo['optimized_url'];
                $photo['is_raw'] = (!empty($rawResolved) && $rawResolved !== 'images/placeholder.svg' && $rawResolved !== $photo['optimized_url']);
            }

            return $photos;
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Promote a photo to primary hero shot for a product
     */
    public function setPrimaryPhoto($itemId, $photoId) {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("UPDATE product_photos SET is_primary = 0 WHERE item_id = ?");
            $stmt->execute([(int)$itemId]);

            $stmt = $this->db->prepare("UPDATE product_photos SET is_primary = 1 WHERE id = ? AND item_id = ?");
            $stmt->execute([(int)$photoId, (int)$itemId]);

            $stmt = $this->db->prepare("UPDATE inventory SET updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([(int)$itemId]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Delete an individual photo from a product gallery
     */
    public function deleteProductPhoto($itemId, $photoId) {
        $stmt = $this->db->prepare("SELECT is_primary, archive_path, optimized_path, thumbnail_path FROM product_photos WHERE id = ? AND item_id = ?");
        $stmt->execute([(int)$photoId, (int)$itemId]);
        $photo = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$photo) {
            return false;
        }

        // Delete row
        $stmt = $this->db->prepare("DELETE FROM product_photos WHERE id = ? AND item_id = ?");
        $stmt->execute([(int)$photoId, (int)$itemId]);

        // If deleted photo was primary, promote next available photo if any exists
        if (!empty($photo['is_primary'])) {
            $nextStmt = $this->db->prepare("SELECT id FROM product_photos WHERE item_id = ? ORDER BY sort_order ASC, id ASC LIMIT 1");
            $nextStmt->execute([(int)$itemId]);
            $nextId = $nextStmt->fetchColumn();
            if ($nextId) {
                $promoteStmt = $this->db->prepare("UPDATE product_photos SET is_primary = 1 WHERE id = ?");
                $promoteStmt->execute([(int)$nextId]);
            }
        }

        // Clean up file if strictly inside store/images/store
        $storeBaseDir = realpath(__DIR__ . '/../images/store');
        foreach (['archive_path', 'optimized_path', 'thumbnail_path'] as $key) {
            if (!empty($photo[$key])) {
                $fPath = realpath(__DIR__ . '/../' . ltrim(str_replace('\\', '/', $photo[$key]), '/'));
                if ($fPath && $storeBaseDir && strpos($fPath, $storeBaseDir) === 0 && file_exists($fPath)) {
                    @unlink($fPath);
                }
            }
        }

        $stmt = $this->db->prepare("UPDATE inventory SET updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([(int)$itemId]);

        return true;
    }

    /**
     * Format raw database records into standardized product models
     */
    private function formatProducts($items) {
        $products = [];
        foreach ($items as $item) {
            $productPhotos = $this->getProductPhotos($item['id']);
            $imagePath = !empty($productPhotos) ? $productPhotos[0]['optimized_url'] : self::resolveImagePath($item['image'] ?? '');
            $thumbPath = !empty($productPhotos) ? $productPhotos[0]['thumbnail_url'] : self::resolveImagePath(!empty($item['thumb']) ? $item['thumb'] : ($item['image'] ?? ''));

            // Parse specs & details using intelligent parser
            $rawSpecs = $item['description'] ?: 'As-is warehouse item.';
            $details = UI::parseDetails($rawSpecs);

            // Formatted update timestamp
            $dateStr = $item['updated_at'] ?: ($item['created_at'] ?? null);
            $lastUpdate = '';
            if ($dateStr) {
                $time = strtotime($dateStr);
                $lastUpdate = (date('Y', $time) === date('Y')) ? date('n/j', $time) : date('n/j/Y', $time);
            }

            $products[$item['id']] = [
                'id' => $item['id'],
                'brand' => $item['brand'] ?? '',
                'model' => $item['model'] ?? '',
                'title' => $item['title'] ?: 'Unknown Product',
                'description' => $details['summary'],
                'raw_specs' => $rawSpecs,
                'details' => $details,
                'price' => (float)$item['price'],
                'quantity' => (int)($item['quantity'] ?? 0),
                'location_code' => $item['location_code'] ?? '',
                'user_owner' => $item['user_owner'] ?? '',
                'is_warehouse' => ($item['user_owner'] ?? '') !== 'STORE',
                'is_posted' => (int)($item['is_posted'] ?? 0),
                'image' => $imagePath,
                'thumb' => $thumbPath,
                'photos' => $productPhotos,
                'category' => $item['category'] ?? '',
                'last_update' => $lastUpdate
            ];
        }
        return $products;
    }

    /**
     * Ensure a location code exists in the locations table to satisfy foreign key integrity
     */
    public function ensureLocationExists($loc) {
        if (empty($loc)) return;
        try {
            $stmt = $this->db->prepare("
                INSERT OR IGNORE INTO locations (location_code, status, working_zone_name, updated_at) 
                VALUES (?, 'Storefront', 'Storefront', CURRENT_TIMESTAMP)
            ");
            $stmt->execute([$loc]);
        } catch (Exception $e) {
            // Ignore if locations table does not exist or duplicate
        }
    }

    /**
     * Process image upload via StoreImageProcessor and register in product_photos table
     */
    public function handleProductPhotoUpload($itemId, $file, $isPrimary = 1, $tag = 'General') {
        if (!$file || !isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }

        $result = StoreImageProcessor::processUpload($file);
        if (empty($result['success'])) {
            throw new Exception("Photo processing error: " . ($result['error'] ?? 'Unknown error'));
        }

        $rawPath = $result['raw'];
        $optPath = $result['opt'];
        $thumbPath = $result['thumb'];
        $origName = $file['name'] ?? basename($rawPath);

        // If this is set as primary, demote existing primary photos for this item
        if ($isPrimary) {
            $stmt = $this->db->prepare("UPDATE product_photos SET is_primary = 0 WHERE item_id = ?");
            $stmt->execute([(int)$itemId]);
        }

        $stmt = $this->db->prepare("
            INSERT INTO product_photos (item_id, original_filename, archive_path, optimized_path, thumbnail_path, is_primary, tag, sort_order) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 0)
        ");
        $stmt->execute([(int)$itemId, $origName, $rawPath, $optPath, $thumbPath, $isPrimary ? 1 : 0, $tag]);

        // Touch inventory updated_at so store caches and sorting reflect the fresh photo
        $touchStmt = $this->db->prepare("UPDATE inventory SET updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $touchStmt->execute([(int)$itemId]);

        return [
            'id' => $this->db->lastInsertId(),
            'optimized_path' => $optPath,
            'thumbnail_path' => $thumbPath
        ];
    }
}
