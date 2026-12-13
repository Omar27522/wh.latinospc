<?php
// views/footer.php
?>
    <footer class="store-footer">
        <div class="footer-inner">
            <div class="footer-brand">
                <div class="logos" style="transform: scale(0.95); transform-origin: left center;">
                    <span class="logos-title"><span>LAt</span>inos<span>PC</span>.com</span>
                    <small class="logos-tagline">PC, is for Personal Computer</small>
                </div>
                <p class="footer-desc">
                    Certified refurbished computers, enterprise hardware, and clearance electronics inspected by certified technicians.
                </p>
            </div>
            <div class="footer-links">
                <a href="category.php?cat=laptops">Laptops</a>
                <a href="category.php?cat=desktops">Desktops</a>
                <a href="category.php?cat=servers">Servers</a>
                <a href="category.php?cat=parts">Parts</a>
                <a href="terms.php">Terms of Sale</a>
                <a href="https://latinospc.com" target="_blank" rel="noopener">LatinosPC.com &nearr;</a>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> LatinosPC.com. All rights reserved. By purchasing, you agree to our <a href="terms.php">Terms of Sale and No Return Policy</a>.</p>
        </div>
    </footer>

    <?php require __DIR__ . '/product_modal.php'; ?>
    <?php require __DIR__ . '/mini_cart_drawer.php'; ?>
    <?php require __DIR__ . '/image_zoom_modal.php'; ?>
    <?php if (Tender::isTenderMode()): ?>
        <?php require __DIR__ . '/tender/photo_studio_modal.php'; ?>
    <?php endif; ?>
</body>
</html>
