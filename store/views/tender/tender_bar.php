<?php
// views/tender/tender_bar.php
// Privileged toolbar displayed at the top of the screen for logged-in Store Tenders
require_once __DIR__ . '/../../core/Tender.php';

if (!Tender::isLoggedIn()) {
    return;
}

$tender = Tender::current();
$isPreview = Tender::isCustomerPreview();
$stockCount = isset($inventory) ? $inventory->getWarehouseStockCount() : 0;
?>

<div class="tender-top-bar <?= $isPreview ? 'preview-mode' : '' ?>">
    <div class="tender-bar-left">
        <?php if ($isPreview): ?>
            <span class="tender-preview-notice" style="display: inline-flex; align-items: center; gap: 0.5rem;">
                <span class="tender-badge" style="background: #0284c7; color: #fff;">👁️ Public Customer Preview</span>
                <span>You are previewing the catalog and checkout as public shoppers and registered customers see it.</span>
            </span>
        <?php else: ?>
            <span class="tender-identity">
                <span class="tender-badge">🏪 TENDER ACTIVE</span>
                <strong><?= htmlspecialchars($tender['display_name']) ?></strong>
                <span class="tender-role">(<?= htmlspecialchars($tender['role']) ?>)</span>
            </span>
        <?php endif; ?>
    </div>

    <div class="tender-bar-right">
        <?php if ($isPreview): ?>
            <a href="?preview=0" class="tender-btn tender-btn-primary" title="Return to Tender catalog management and pricing editing">
                ✏️ Exit Preview &amp; Edit Catalog
            </a>
            <a href="<?= Tender::logoutUrl() ?>" class="tender-btn tender-btn-signout" title="Sign out to experience 100% pure guest mode">
                🚪 Test as Public Guest
            </a>
        <?php else: ?>
            <button type="button" class="tender-btn tender-btn-stock" onclick="openWarehouseModal()" title="Browse and publish physical warehouse stock">
                📦 Warehouse Stock <span class="tender-stock-pill" id="whNavBadge"><?= $stockCount ?></span>
            </button>
            <a href="?preview=1" class="tender-btn tender-btn-secondary" title="View the store as public customers see it">
                👁️ Preview Customer View
            </a>
            <a href="<?= Tender::logoutUrl() ?>" class="tender-btn tender-btn-signout" title="Sign out of Tender privileges">
                🚪 Sign Out
            </a>
        <?php endif; ?>
    </div>
</div>
