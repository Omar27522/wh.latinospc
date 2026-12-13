/**
 * LatinosPC Store - Core Client Utilities
 * Handles theme toggling, image previews, and UI helpers.
 */

// Instant theme initialization
(function() {
    const currentTheme = localStorage.getItem('theme') || 'light';
    document.documentElement.setAttribute('data-theme', currentTheme);
})();

/**
 * Toggle between light and dark themes
 */
function toggleTheme() {
    const current = document.documentElement.getAttribute('data-theme');
    const next = current === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    localStorage.setItem('theme', next);
}

/**
 * Image preview handler for product cards
 */
function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const card = input.closest('.card');
            if (card) {
                const img = card.querySelector('.card-img');
                if (img) img.src = e.target.result;
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}

/**
 * Image preview handler for the "Add Item" form
 */
function previewAddPhoto(input) {
    const preview = document.getElementById('add-photo-preview');
    if (!preview) return;
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.innerHTML = `
                <div style="display: flex; align-items: center; gap: 8px; padding: 4px 8px; background: rgba(0, 102, 255, 0.08); border: 1px dashed var(--primary-color); border-radius: 4px;">
                    <img src="${e.target.result}" style="width: 36px; height: 36px; object-fit: cover; border-radius: 4px;" alt="Preview">
                    <span style="font-size: 0.72rem; color: var(--text-color); overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">${file.name}</span>
                </div>
            `;
        };
        reader.readAsDataURL(file);
    } else {
        preview.innerHTML = '';
    }
}

/**
 * Product Details Modal Controller
 */
function openProductModal(productId) {
    const scriptTag = document.getElementById('product-json-' + productId);
    if (!scriptTag) return;

    let p = null;
    try {
        p = JSON.parse(scriptTag.textContent);
    } catch (e) {
        console.error('Failed to parse product JSON', e);
        return;
    }

    const modal = document.getElementById('productDetailsModal');
    if (!modal) return;

    // Header badges
    const catBadge = document.getElementById('pdmCategoryBadge');
    if (catBadge) catBadge.textContent = p.category || 'Hardware';

    const locBadge = document.getElementById('pdmLocationBadge');
    if (locBadge) {
        if (p.location_code && p.is_warehouse) {
            locBadge.textContent = '📍 Shelf: ' + p.location_code;
            locBadge.style.display = 'inline-flex';
        } else {
            locBadge.style.display = 'none';
        }
    }

    // Hero info
    const img = document.getElementById('pdmImage');
    if (img) img.src = p.image || 'images/placeholder.svg';

    // Multi-photo gallery strip
    const galleryStrip = document.getElementById('pdmGalleryStrip');
    if (galleryStrip) {
        galleryStrip.innerHTML = '';
        const photos = (Array.isArray(p.photos) && p.photos.length > 0) ? p.photos : (p.image ? [{ optimized_url: p.image, thumbnail_url: p.thumb || p.image }] : []);
        if (photos.length > 1) {
            galleryStrip.style.display = 'flex';
            photos.forEach((photo, idx) => {
                const thumb = document.createElement('div');
                thumb.className = 'pdm-gallery-thumb' + (idx === 0 ? ' active' : '');
                thumb.title = photo.tag ? photo.tag : `Photo ${idx + 1}`;
                const thumbImg = document.createElement('img');
                thumbImg.src = photo.thumbnail_url || photo.optimized_url;
                thumbImg.alt = photo.tag || `Photo ${idx + 1}`;
                thumb.appendChild(thumbImg);

                thumb.addEventListener('click', () => {
                    img.src = photo.optimized_url;
                    galleryStrip.querySelectorAll('.pdm-gallery-thumb').forEach(t => t.classList.remove('active'));
                    thumb.classList.add('active');
                });
                galleryStrip.appendChild(thumb);
            });
        } else {
            galleryStrip.style.display = 'none';
        }
    }

    const title = document.getElementById('pdmTitle');
    if (title) title.textContent = p.title || 'Product Details';

    const price = document.getElementById('pdmPrice');
    if (price) price.textContent = '$' + parseFloat(p.price || 0).toFixed(2);

    const stock = document.getElementById('pdmStockBadge');
    if (stock) {
        const qty = parseInt(p.quantity, 10);
        if (qty > 0 && qty <= 3) {
            stock.textContent = `🔥 Only ${qty} remaining in warehouse`;
            stock.className = 'wh-qty-badge scarcity-urgent';
        } else if (qty > 3) {
            stock.textContent = `Stock: ${qty} units available`;
            stock.className = 'wh-qty-badge in-stock';
        } else {
            stock.textContent = '⚡ Limited Stock';
            stock.className = 'wh-qty-badge scarcity-urgent';
        }
    }

    const summary = document.getElementById('pdmSummary');
    const details = p.details || {};
    if (summary) summary.textContent = details.summary || p.description || '';

    const prodIdInput = document.getElementById('pdmProductId');
    if (prodIdInput) prodIdInput.value = p.id;

    const footerIdInput = document.getElementById('pdmFooterProductId');
    if (footerIdInput) footerIdInput.value = p.id;

    const instantBuyBtn = document.getElementById('pdmInstantBuyBtn');
    if (instantBuyBtn) instantBuyBtn.href = 'checkout.php?buy_now=' + p.id;

    const footerInstantBuyBtn = document.getElementById('pdmFooterInstantBuyBtn');
    if (footerInstantBuyBtn) footerInstantBuyBtn.href = 'checkout.php?buy_now=' + p.id;

    // Chips
    const chipsContainer = document.getElementById('pdmChips');
    if (chipsContainer) {
        chipsContainer.innerHTML = '';
        if (details.chips && details.chips.length > 0) {
            details.chips.forEach(c => {
                const span = document.createElement('span');
                span.className = 'chip-pill';
                span.innerHTML = `<span class="chip-icon">${c.icon}</span> <span class="chip-text">${c.text}</span>`;
                chipsContainer.appendChild(span);
            });
        }
    }

    // Specs Table
    const specsTable = document.getElementById('pdmSpecsTable');
    const specsSection = document.getElementById('pdmSpecsSection');
    if (specsTable && specsSection) {
        const tbody = specsTable.querySelector('tbody') || specsTable;
        tbody.innerHTML = '';
        const specs = details.specs || {};
        const entries = Object.entries(specs);

        if (entries.length > 0) {
            specsSection.style.display = 'block';
            entries.forEach(([k, v]) => {
                const tr = document.createElement('tr');
                tr.innerHTML = `<th>${k}</th><td>${v}</td>`;
                tbody.appendChild(tr);
            });
        } else {
            specsSection.style.display = 'none';
        }
    }

    // Condition & Diagnostics
    const condSection = document.getElementById('pdmConditionSection');
    const condBox = document.getElementById('pdmConditionBox');
    if (condSection && condBox) {
        const cond = details.condition || {};
        const condEntries = Object.entries(cond);
        if (condEntries.length > 0) {
            condSection.style.display = 'block';
            condBox.innerHTML = condEntries.map(([k, v]) => `
                <div class="condition-item" style="margin-bottom: 6px; font-size: 0.85rem; line-height: 1.45;">
                    <strong style="color: var(--accent-amber);">${k}:</strong> <span>${v}</span>
                </div>
            `).join('');
        } else {
            condSection.style.display = 'none';
        }
    }

    // Accessories
    const accSection = document.getElementById('pdmAccessoriesSection');
    const accBox = document.getElementById('pdmAccessoriesBox');
    if (accSection && accBox) {
        if (details.accessories && details.accessories.trim()) {
            accSection.style.display = 'block';
            accBox.textContent = details.accessories;
        } else {
            accSection.style.display = 'none';
        }
    }

    // Terms
    const termsBox = document.getElementById('pdmTermsBox');
    if (termsBox && details.terms) {
        termsBox.innerHTML = details.terms;
    }

    // Show modal & lock scroll
    modal.removeAttribute('inert');
    modal.setAttribute('aria-hidden', 'false');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeProductModal() {
    const modal = document.getElementById('productDetailsModal');
    if (modal) {
        if (document.activeElement && modal.contains(document.activeElement)) {
            document.activeElement.blur();
        }
        modal.style.display = 'none';
        modal.setAttribute('inert', '');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }
}

// Global Keyboard Shortcuts
document.addEventListener('keydown', function(e) {
    const zoomModal = document.getElementById('imageZoomModal');
    const isZoomOpen = zoomModal && zoomModal.style.display !== 'none';

    if (e.key === 'Escape') {
        closeProductModal();
        closePhotoStudio();
        closeCartDrawer();
        closeImageZoom();
    } else if (isZoomOpen) {
        if (e.key === 'ArrowLeft') {
            e.preventDefault();
            prevZoomPhoto();
        } else if (e.key === 'ArrowRight') {
            e.preventDefault();
            nextZoomPhoto();
        } else if (e.key === '+' || e.key === '=') {
            e.preventDefault();
            zoomIn();
        } else if (e.key === '-' || e.key === '_') {
            e.preventDefault();
            zoomOut();
        } else if (e.key === '0') {
            e.preventDefault();
            resetZoom();
        } else if (e.key === 'f' || e.key === 'F') {
            e.preventDefault();
            toggleZoomFullscreen();
        }
    }
});

/**
 * ==========================================================================
 * Tender Photo Studio & Camera Intake Controller
 * ==========================================================================
 */
let currentStudioProductId = null;
let currentStagedFile = null;

function openPhotoStudio(productId) {
    currentStudioProductId = productId;
    const modal = document.getElementById('photoStudioModal');
    if (!modal) return;

    // Set product details in header
    const scriptTag = document.getElementById('product-json-' + productId);
    let title = 'Product #' + productId;
    let subtitle = 'Manage gallery angles & snap photos';
    if (scriptTag) {
        try {
            const p = JSON.parse(scriptTag.textContent);
            title = p.title || title;
            if (p.location_code) {
                subtitle = `Shelf: ${p.location_code} | Sector: ${p.category || 'General'}`;
            }
        } catch (e) {}
    }

    const titleEl = document.getElementById('studioModalTitle');
    const subEl = document.getElementById('studioProductSubtitle');
    if (titleEl) titleEl.textContent = title;
    if (subEl) subEl.textContent = subtitle;

    cancelStudioStaged();
    clearStudioFeedback();

    modal.removeAttribute('inert');
    modal.setAttribute('aria-hidden', 'false');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';

    loadStudioPhotos(productId);
}

function closePhotoStudio() {
    const modal = document.getElementById('photoStudioModal');
    if (modal) {
        if (document.activeElement && modal.contains(document.activeElement)) {
            document.activeElement.blur();
        }
        modal.style.display = 'none';
        modal.setAttribute('inert', '');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }
    cancelStudioStaged();
    currentStudioProductId = null;
}

function clearStudioFeedback() {
    const fb = document.getElementById('studioFeedback');
    if (fb) {
        fb.style.display = 'none';
        fb.className = 'studio-feedback';
        fb.textContent = '';
    }
}

function showStudioFeedback(msg, isError = false) {
    const fb = document.getElementById('studioFeedback');
    if (fb) {
        fb.style.display = 'block';
        fb.className = 'studio-feedback ' + (isError ? 'error' : 'success');
        fb.textContent = msg;
    }
}

async function loadStudioPhotos(productId) {
    const grid = document.getElementById('studioGalleryGrid');
    if (!grid) return;
    grid.innerHTML = '<div style="padding: 1.5rem; text-align: center; color: var(--text-muted); grid-column: 1/-1;">Loading gallery...</div>';

    try {
        const res = await fetch(`tender_action.php?action=get_product_photos&id=${productId}`);
        const data = await res.json();
        if (data.success) {
            renderStudioGallery(data.photos || []);
        } else {
            grid.innerHTML = `<div class="studio-feedback error" style="grid-column: 1/-1;">Failed to load photos: ${data.error || 'Unknown error'}</div>`;
        }
    } catch (e) {
        grid.innerHTML = `<div class="studio-feedback error" style="grid-column: 1/-1;">Network error loading gallery.</div>`;
    }
}

function renderStudioGallery(photos) {
    const grid = document.getElementById('studioGalleryGrid');
    const badge = document.getElementById('studioPhotoCountBadge');
    if (badge) badge.textContent = `${photos.length} Photo${photos.length === 1 ? '' : 's'}`;

    // Update tender card photo counter
    const cardCount = document.getElementById(`tenderPhotoCount-${currentStudioProductId}`);
    if (cardCount) cardCount.textContent = photos.length;

    // Update in-memory product data and primary card thumbnail
    const scriptTag = document.getElementById('product-json-' + currentStudioProductId);
    if (scriptTag) {
        try {
            const p = JSON.parse(scriptTag.textContent);
            p.photos = photos;
            const primaryPhoto = photos.find(ph => ph.is_primary == 1) || photos[0];
            if (primaryPhoto) {
                p.image = primaryPhoto.optimized_url;
                p.thumb = primaryPhoto.thumbnail_url;
            }
            scriptTag.textContent = JSON.stringify(p);

            // Update card thumbnail on storefront
            const cardImg = document.getElementById(`tenderCardImg-${currentStudioProductId}`);
            if (cardImg && primaryPhoto) {
                cardImg.src = primaryPhoto.thumbnail_url || primaryPhoto.optimized_url;
            }
        } catch (e) {}
    }

    if (!grid) return;
    grid.innerHTML = '';

    if (!photos || photos.length === 0) {
        grid.innerHTML = `
            <div class="studio-empty-gallery">
                <span style="font-size: 2rem; margin-bottom: 0.5rem;">📷</span>
                <strong>No product photos attached yet</strong>
                <p style="margin: 0.25rem 0 0; font-size: 0.8rem;">Snap a photo with your device camera or upload an image file below.</p>
            </div>
        `;
        const cb = document.getElementById('studioIsPrimaryCheckbox');
        if (cb) cb.checked = true;
        return;
    }

    photos.forEach(photo => {
        const card = document.createElement('div');
        card.className = 'studio-photo-card' + (photo.is_primary == 1 ? ' primary' : '');

        const thumbWrap = document.createElement('div');
        thumbWrap.className = 'studio-photo-thumb-wrap';

        const img = document.createElement('img');
        img.src = photo.thumbnail_url || photo.optimized_url;
        img.alt = photo.tag || 'Product Photo';
        thumbWrap.appendChild(img);

        if (photo.tag) {
            const tagBadge = document.createElement('span');
            tagBadge.className = 'studio-tag-badge';
            tagBadge.textContent = photo.tag;
            thumbWrap.appendChild(tagBadge);
        }

        if (photo.is_primary == 1) {
            const priBadge = document.createElement('span');
            priBadge.className = 'studio-primary-badge';
            priBadge.textContent = '⭐ Hero';
            thumbWrap.appendChild(priBadge);
        }

        card.appendChild(thumbWrap);

        const actions = document.createElement('div');
        actions.className = 'studio-photo-actions';

        if (photo.is_primary != 1) {
            const setPriBtn = document.createElement('button');
            setPriBtn.type = 'button';
            setPriBtn.className = 'studio-set-primary-btn';
            setPriBtn.textContent = '⭐ Set Hero';
            setPriBtn.onclick = () => setStudioPrimary(photo.id);
            actions.appendChild(setPriBtn);
        }

        const delBtn = document.createElement('button');
        delBtn.type = 'button';
        delBtn.className = 'studio-delete-photo-btn';
        delBtn.innerHTML = '🗑️';
        delBtn.title = 'Delete Photo';
        delBtn.onclick = () => deleteStudioPhoto(photo.id);
        actions.appendChild(delBtn);

        card.appendChild(actions);
        grid.appendChild(card);
    });

    const cb = document.getElementById('studioIsPrimaryCheckbox');
    if (cb) cb.checked = false;
}

function handleStudioFileSelected(input) {
    if (!input.files || !input.files[0]) return;
    currentStagedFile = input.files[0];

    const reader = new FileReader();
    reader.onload = function(e) {
        const stagedImg = document.getElementById('studioStagedImg');
        const stagedArea = document.getElementById('studioStagedArea');
        if (stagedImg) stagedImg.src = e.target.result;
        if (stagedArea) stagedArea.style.display = 'flex';
        clearStudioFeedback();
    };
    reader.readAsDataURL(currentStagedFile);
}

function cancelStudioStaged() {
    currentStagedFile = null;
    const stagedArea = document.getElementById('studioStagedArea');
    if (stagedArea) stagedArea.style.display = 'none';

    const camInput = document.getElementById('studioCameraInput');
    const fileInput = document.getElementById('studioFileInput');
    if (camInput) camInput.value = '';
    if (fileInput) fileInput.value = '';
}

async function submitStudioPhoto() {
    if (!currentStudioProductId || !currentStagedFile) {
        showStudioFeedback('Please choose or snap a photo first.', true);
        return;
    }

    const uploadBtn = document.getElementById('studioUploadBtn');
    if (uploadBtn) {
        uploadBtn.disabled = true;
        uploadBtn.textContent = '⏳ Uploading & Optimizing...';
    }

    const tagSelect = document.getElementById('studioTagSelect');
    const isPrimaryCb = document.getElementById('studioIsPrimaryCheckbox');

    const formData = new FormData();
    formData.append('action', 'upload_product_photo');
    formData.append('id', currentStudioProductId);
    formData.append('photo', currentStagedFile);
    formData.append('tag', tagSelect ? tagSelect.value : 'General');
    formData.append('is_primary', isPrimaryCb && isPrimaryCb.checked ? '1' : '0');

    try {
        const res = await fetch('tender_action.php', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        if (data.success) {
            cancelStudioStaged();
            renderStudioGallery(data.photos || []);
            showStudioFeedback('✅ Photo uploaded and optimized successfully!');
        } else {
            showStudioFeedback('Upload failed: ' + (data.error || 'Unknown error'), true);
        }
    } catch (e) {
        showStudioFeedback('Network error during upload.', true);
    } finally {
        if (uploadBtn) {
            uploadBtn.disabled = false;
            uploadBtn.textContent = '⬆️ Save Photo to Gallery';
        }
    }
}

async function setStudioPrimary(photoId) {
    if (!currentStudioProductId || !photoId) return;

    const formData = new FormData();
    formData.append('action', 'set_primary_photo');
    formData.append('id', currentStudioProductId);
    formData.append('photo_id', photoId);

    try {
        const res = await fetch('tender_action.php', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        if (data.success) {
            renderStudioGallery(data.photos || []);
            showStudioFeedback('⭐ Primary hero photo updated!');
        } else {
            showStudioFeedback('Failed to update primary photo: ' + (data.error || ''), true);
        }
    } catch (e) {
        showStudioFeedback('Network error setting primary photo.', true);
    }
}

async function deleteStudioPhoto(photoId) {
    if (!confirm('Permanently delete this photo from this product listing?')) {
        return;
    }

    const formData = new FormData();
    formData.append('action', 'delete_product_photo');
    formData.append('id', currentStudioProductId);
    formData.append('photo_id', photoId);

    try {
        const res = await fetch('tender_action.php', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        if (data.success) {
            renderStudioGallery(data.photos || []);
            showStudioFeedback('🗑️ Photo removed from gallery.');
        } else {
            showStudioFeedback('Failed to delete photo: ' + (data.error || ''), true);
        }
    } catch (e) {
        showStudioFeedback('Network error deleting photo.', true);
    }
}

/**
 * ==========================================================================
 * Interactive Fly-to-Cart Animation & Asynchronous Cart Manager
 * ==========================================================================
 */

function flyItemToCart(sourceEl, imageSrc) {
    if (!sourceEl) return;

    const cartTarget = document.getElementById('navCartCount') 
                    || document.getElementById('navCartLink') 
                    || document.querySelector('.cart-pill');
    if (!cartTarget) return;

    const startRect = sourceEl.getBoundingClientRect();
    const targetRect = cartTarget.getBoundingClientRect();

    // Create the floating thumbnail
    const flyer = document.createElement('div');
    flyer.className = 'flying-cart-item';

    const width = Math.min(startRect.width || 80, 110);
    const height = Math.min(startRect.height || 70, 85);

    flyer.style.width = width + 'px';
    flyer.style.height = height + 'px';
    flyer.style.left = startRect.left + 'px';
    flyer.style.top = startRect.top + 'px';

    if (imageSrc) {
        const img = document.createElement('img');
        img.src = imageSrc;
        flyer.appendChild(img);
    } else {
        flyer.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;font-size:1.8rem;">📦</div>';
    }

    document.body.appendChild(flyer);

    // Force browser reflow to register starting coordinates
    flyer.offsetWidth;

    // Calculate delta to cart pill center
    const targetCenterX = targetRect.left + (targetRect.width / 2);
    const targetCenterY = targetRect.top + (targetRect.height / 2);

    const startCenterX = startRect.left + (width / 2);
    const startCenterY = startRect.top + (height / 2);

    const deltaX = targetCenterX - startCenterX;
    const deltaY = targetCenterY - startCenterY;

    // Launch flight path
    flyer.style.transform = `translate(${deltaX}px, ${deltaY}px) scale(0.12) rotate(18deg)`;
    flyer.style.opacity = '0.25';

    setTimeout(() => {
        flyer.remove();
        triggerCartPillPop();
    }, 650);
}

function triggerCartPillPop() {
    const pills = document.querySelectorAll('#navCartCount, .cart-pill');
    pills.forEach(pill => {
        pill.classList.remove('cart-pill-pop');
        // Force reflow
        void pill.offsetWidth;
        pill.classList.add('cart-pill-pop');
        setTimeout(() => pill.classList.remove('cart-pill-pop'), 600);
    });
}

function showCartToast(title, count) {
    let toast = document.getElementById('cartToast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'cartToast';
        toast.className = 'cart-toast';
        document.body.appendChild(toast);
    }

    toast.innerHTML = `
        <span class="cart-toast-icon">🛒</span>
        <div class="cart-toast-body">
            <span class="cart-toast-msg">${title}</span>
            <span class="cart-toast-sub">Cart updated (${count} ${count === 1 ? 'item' : 'items'})</span>
        </div>
        <a href="cart.php" class="cart-toast-btn">View Cart &rarr;</a>
    `;

    toast.classList.add('show');

    if (window._cartToastTimer) {
        clearTimeout(window._cartToastTimer);
    }
    window._cartToastTimer = setTimeout(() => {
        toast.classList.remove('show');
    }, 3200);
}

function processAddToCart(form, triggerBtn) {
    if (!form) return;

    const btn = triggerBtn || form.querySelector('button[type="submit"]') || form.querySelector('.buy-btn') || form.querySelector('button');

    // Find source image for the flight animation
    const card = form.closest('.card') || form.closest('.pdm-hero') || form.closest('.pdm-dialog') || document;
    const cardImg = card.querySelector('.card-img') || document.getElementById('pdmImage');
    const imgSrc = cardImg ? cardImg.src : null;
    const sourceEl = (cardImg && cardImg.offsetWidth > 0) ? cardImg : (btn || form);

    // 1. Trigger the visual fly animation immediately
    flyItemToCart(sourceEl, imgSrc);

    // 2. Provide instant button state feedback
    if (btn) {
        const originalHtml = btn.innerHTML;
        btn.classList.add('btn-added-state');
        btn.innerHTML = '✓ Added to Cart!';
        setTimeout(() => {
            btn.classList.remove('btn-added-state');
            btn.innerHTML = originalHtml;
        }, 1600);
    }

    // 3. Post to cart.php via AJAX
    const formData = new FormData(form);
    formData.append('ajax', '1');

    fetch('cart.php', {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            const count = data.cart_count !== undefined ? data.cart_count : 0;
            const pills = document.querySelectorAll('#navCartCount, .cart-pill');
            pills.forEach(p => p.textContent = count);

            if (data.items) {
                renderCartDrawer(data);
            }

            showCartToast('Added to Cart!', count);

            // Open the mini-cart drawer smoothly after the fly animation arrives
            setTimeout(() => {
                openCartDrawer();
            }, 550);
        }
    })
    .catch(err => {
        console.warn('AJAX cart add error, falling back', err);
    });
}

/**
 * ==========================================================================
 * Slide-Out Mini-Cart Drawer Controller (Phase 3.1)
 * ==========================================================================
 */

function openCartDrawer(e) {
    if (e && e.preventDefault) e.preventDefault();
    const drawer = document.getElementById('miniCartDrawer');
    if (!drawer) {
        window.location.href = 'cart.php';
        return;
    }
    drawer.removeAttribute('inert');
    drawer.setAttribute('aria-hidden', 'false');
    drawer.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeCartDrawer() {
    const drawer = document.getElementById('miniCartDrawer');
    if (drawer) {
        if (document.activeElement && drawer.contains(document.activeElement)) {
            document.activeElement.blur();
        }
        drawer.style.display = 'none';
        drawer.setAttribute('inert', '');
        drawer.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }
}

function renderCartDrawer(data) {
    if (!data) return;

    const count = data.cart_count !== undefined ? data.cart_count : (data.items ? data.items.reduce((s, i) => s + i.qty, 0) : 0);
    const pills = document.querySelectorAll('#navCartCount, .cart-pill');
    pills.forEach(p => p.textContent = count);

    const countLabel = document.getElementById('miniCartItemCount');
    if (countLabel) {
        countLabel.textContent = `${count} ${count === 1 ? 'item' : 'items'}`;
    }

    const emptyBox = document.getElementById('miniCartEmpty');
    const listBox = document.getElementById('miniCartList');
    const footerBox = document.getElementById('miniCartFooter');
    const totalEl = document.getElementById('miniCartTotal');

    const items = data.items || [];

    if (items.length === 0) {
        if (emptyBox) emptyBox.style.display = 'flex';
        if (listBox) {
            listBox.style.display = 'none';
            listBox.innerHTML = '';
        }
        if (footerBox) footerBox.style.display = 'none';
        if (totalEl) totalEl.textContent = '$0.00';
        return;
    }

    if (emptyBox) emptyBox.style.display = 'none';
    if (footerBox) footerBox.style.display = 'flex';
    if (totalEl) totalEl.textContent = data.formatted_total || ('$' + parseFloat(data.total || 0).toFixed(2));

    if (listBox) {
        listBox.style.display = 'flex';
        listBox.innerHTML = items.map(item => {
            const urgencyHtml = (item.stock_quantity <= 2 && item.stock_quantity > 0)
                ? `<span class="mini-cart-urgency">🔥 Only ${item.stock_quantity} left</span>`
                : '';
            const decQty = Math.max(0, item.qty - 1);
            const incQty = item.qty + 1;
            const priceFormatted = item.formatted_price || ('$' + parseFloat(item.price).toFixed(2));
            const subtotalFormatted = item.formatted_subtotal || ('$' + parseFloat(item.subtotal).toFixed(2));

            return `
                <div class="mini-cart-item" id="mini-cart-item-${item.id}" data-product-id="${item.id}">
                    <div class="mini-cart-img-wrap">
                        <img src="${item.image || 'images/placeholder.svg'}" alt="${escapeHtml(item.title)}" class="mini-cart-img" loading="lazy" onerror="this.onerror=null; this.src='images/placeholder.svg';">
                    </div>
                    <div class="mini-cart-info">
                        <div class="mini-cart-item-header">
                            <h4 class="mini-cart-item-title">${escapeHtml(item.title)}</h4>
                            <button type="button" class="mini-cart-item-remove" onclick="removeCartItem(${item.id})" title="Remove item" aria-label="Remove item">&times;</button>
                        </div>
                        <div class="mini-cart-item-meta">
                            <span class="mini-cart-unit-price">${priceFormatted} each</span>
                            ${urgencyHtml}
                        </div>
                        <div class="mini-cart-item-actions">
                            <div class="mini-cart-qty-stepper">
                                <button type="button" class="mini-cart-qty-btn" onclick="updateCartItemQty(${item.id}, ${decQty})" aria-label="Decrease quantity">&minus;</button>
                                <span class="mini-cart-qty-num" id="miniCartQty-${item.id}">${item.qty}</span>
                                <button type="button" class="mini-cart-qty-btn" onclick="updateCartItemQty(${item.id}, ${incQty})" aria-label="Increase quantity">+</button>
                            </div>
                            <div class="mini-cart-item-subtotal" id="miniCartSubtotal-${item.id}">
                                ${subtotalFormatted}
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }
}

function updateCartItemQty(productId, newQty) {
    if (newQty <= 0) {
        removeCartItem(productId);
        return;
    }

    const formData = new FormData();
    formData.append('action', 'update');
    formData.append('product_id', productId);
    formData.append('quantity', newQty);
    formData.append('ajax', '1');

    fetch('cart.php', {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            renderCartDrawer(data);
            triggerCartPillPop();
        }
    })
    .catch(err => {
        console.error('Failed to update cart quantity', err);
    });
}

function removeCartItem(productId) {
    const itemEl = document.getElementById(`mini-cart-item-${productId}`);
    if (itemEl) {
        itemEl.style.transition = 'all 0.25s ease';
        itemEl.style.opacity = '0';
        itemEl.style.transform = 'translateX(30px)';
    }

    const formData = new FormData();
    formData.append('action', 'remove');
    formData.append('product_id', productId);
    formData.append('ajax', '1');

    fetch('cart.php', {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            renderCartDrawer(data);
            triggerCartPillPop();
        }
    })
    .catch(err => {
        console.error('Failed to remove cart item', err);
    });
}

function clearCart() {
    if (!confirm('Are you sure you want to clear all items from your cart?')) {
        return;
    }

    const formData = new FormData();
    formData.append('action', 'clear');
    formData.append('ajax', '1');

    fetch('cart.php', {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            renderCartDrawer(data);
            triggerCartPillPop();
        }
    })
    .catch(err => {
        console.error('Failed to clear cart', err);
    });
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

// Intercept clicks on Add to Cart buttons in capture phase
document.addEventListener('click', function(e) {
    const btn = e.target.closest('button[type="submit"], .buy-btn');
    if (!btn) return;
    const form = btn.closest('form');
    if (!form) return;

    const actionAttr = (form.getAttribute('action') || (typeof form.action === 'string' ? form.action : ''));
    if (!actionAttr.includes('cart.php')) return;

    const actionInput = form.querySelector('input[name="action"]');
    if (actionInput && actionInput.value === 'add') {
        e.preventDefault();
        e.stopPropagation();
        processAddToCart(form, btn);
    }
}, true);

// Fallback submit listener to catch Enter-key or programmatic submits
document.addEventListener('submit', function(e) {
    const form = e.target;
    if (!form) return;

    const actionAttr = (form.getAttribute('action') || (typeof form.action === 'string' ? form.action : ''));
    if (!actionAttr.includes('cart.php')) return;

    const actionInput = form.querySelector('input[name="action"]');
    if (!actionInput || actionInput.value !== 'add') return;

    e.preventDefault();
    processAddToCart(form, null);
});

/**
 * ==========================================================================
 * Hardware Inspection & Zoom Preview Controller (Phase 3.5)
 * ==========================================================================
 */

const zoomState = {
    productId: null,
    title: '',
    photos: [],
    currentIndex: 0,
    scale: 1.0,
    minScale: 1.0,
    maxScale: 3.5,
    translateX: 0,
    translateY: 0,
    isPanning: false,
    startX: 0,
    startY: 0
};

function openImageZoom(e, productId, initialIndex = 0) {
    if (e) {
        if (e.preventDefault) e.preventDefault();
        if (e.stopPropagation) e.stopPropagation();
    }

    const scriptTag = document.getElementById('product-json-' + productId);
    let p = null;
    if (scriptTag) {
        try {
            p = JSON.parse(scriptTag.textContent);
        } catch (err) {
            console.error('Failed to parse product JSON for zoom preview', err);
        }
    }

    if (!p) {
        // Fallback: check if we are in product modal
        p = {
            id: productId,
            title: document.getElementById('pdmTitle')?.textContent || 'Hardware Inspection',
            image: document.getElementById('pdmImage')?.src || 'images/placeholder.svg',
            photos: []
        };
    }

    const photos = (Array.isArray(p.photos) && p.photos.length > 0)
        ? p.photos
        : [{ optimized_url: p.image || 'images/placeholder.svg', thumbnail_url: p.thumb || p.image || 'images/placeholder.svg', tag: 'Main Angle' }];

    zoomState.productId = p.id;
    zoomState.title = p.title || 'Hardware Inspection';
    zoomState.photos = photos;
    zoomState.currentIndex = Math.max(0, Math.min(initialIndex, photos.length - 1));
    zoomState.scale = 1.0;
    zoomState.translateX = 0;
    zoomState.translateY = 0;

    const modal = document.getElementById('imageZoomModal');
    if (!modal) return;

    modal.removeAttribute('inert');
    modal.setAttribute('aria-hidden', 'false');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';

    renderZoomStage();
    renderZoomFilmstrip();
    initZoomStageEvents();
}

function openImageZoomFromModal(e) {
    if (e) {
        if (e.preventDefault) e.preventDefault();
        if (e.stopPropagation) e.stopPropagation();
    }
    const pidInput = document.getElementById('pdmProductId');
    const pid = pidInput ? parseInt(pidInput.value, 10) : null;
    if (pid) {
        openImageZoom(e, pid);
    }
}

function closeImageZoom() {
    const modal = document.getElementById('imageZoomModal');
    if (modal) {
        if (document.activeElement && modal.contains(document.activeElement)) {
            document.activeElement.blur();
        }
        modal.style.display = 'none';
        modal.setAttribute('inert', '');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }
    resetZoom();
}

function renderZoomStage() {
    const photo = zoomState.photos[zoomState.currentIndex] || {};
    const titleEl = document.getElementById('imageZoomTitle');
    const tagEl = document.getElementById('imageZoomTag');
    const counterEl = document.getElementById('imageZoomCounter');
    const imgEl = document.getElementById('imageZoomImg');
    const prevBtn = document.getElementById('imageZoomPrevBtn');
    const nextBtn = document.getElementById('imageZoomNextBtn');

    if (titleEl) titleEl.textContent = zoomState.title;
    if (tagEl) tagEl.textContent = photo.tag ? photo.tag : `Angle ${zoomState.currentIndex + 1}`;
    if (counterEl) counterEl.textContent = `${zoomState.currentIndex + 1} of ${zoomState.photos.length}`;

    if (imgEl) {
        imgEl.src = photo.optimized_url || photo.image || 'images/placeholder.svg';
        imgEl.alt = `${zoomState.title} - ${photo.tag || 'Angle ' + (zoomState.currentIndex + 1)}`;
    }

    const hasMultiPhotos = zoomState.photos.length > 1;
    if (prevBtn) prevBtn.style.display = hasMultiPhotos ? 'flex' : 'none';
    if (nextBtn) nextBtn.style.display = hasMultiPhotos ? 'flex' : 'none';

    applyZoomTransform();
    highlightActiveZoomThumb();
}

function renderZoomFilmstrip() {
    const filmstrip = document.getElementById('imageZoomFilmstrip');
    if (!filmstrip) return;

    if (zoomState.photos.length <= 1) {
        filmstrip.style.display = 'none';
        filmstrip.innerHTML = '';
        return;
    }

    filmstrip.style.display = 'flex';
    filmstrip.innerHTML = zoomState.photos.map((photo, idx) => {
        const thumbUrl = photo.thumbnail_url || photo.optimized_url || photo.image || 'images/placeholder.svg';
        const tag = photo.tag || `Angle ${idx + 1}`;
        const activeClass = (idx === zoomState.currentIndex) ? ' active' : '';
        return `
            <div class="zoom-thumb-item${activeClass}" onclick="selectZoomPhoto(${idx})" title="${escapeHtml(tag)}">
                <img src="${escapeHtml(thumbUrl)}" alt="${escapeHtml(tag)}" onerror="this.onerror=null; this.src='images/placeholder.svg';">
            </div>
        `;
    }).join('');
}

function highlightActiveZoomThumb() {
    const thumbs = document.querySelectorAll('.zoom-thumb-item');
    thumbs.forEach((t, i) => {
        if (i === zoomState.currentIndex) {
            t.classList.add('active');
            t.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
        } else {
            t.classList.remove('active');
        }
    });
}

function applyZoomTransform() {
    const imgEl = document.getElementById('imageZoomImg');
    const badgeEl = document.getElementById('imageZoomLevelBadge');
    const viewport = document.getElementById('imageZoomViewport');

    if (imgEl) {
        imgEl.style.transform = `translate(${zoomState.translateX}px, ${zoomState.translateY}px) scale(${zoomState.scale})`;
    }

    if (badgeEl) {
        badgeEl.textContent = `${Math.round(zoomState.scale * 100)}%`;
    }

    if (viewport) {
        if (zoomState.scale > 1.0) {
            viewport.style.cursor = zoomState.isPanning ? 'grabbing' : 'grab';
        } else {
            viewport.style.cursor = 'zoom-in';
        }
    }
}

function setZoomScale(targetScale, clientX, clientY) {
    const clampedScale = Math.min(zoomState.maxScale, Math.max(zoomState.minScale, targetScale));
    
    if (clampedScale === 1.0) {
        zoomState.scale = 1.0;
        zoomState.translateX = 0;
        zoomState.translateY = 0;
    } else {
        const viewport = document.getElementById('imageZoomViewport');
        if (viewport && clientX !== undefined && clientY !== undefined) {
            const rect = viewport.getBoundingClientRect();
            const originX = clientX - (rect.left + rect.width / 2);
            const originY = clientY - (rect.top + rect.height / 2);
            const scaleRatio = clampedScale / zoomState.scale;
            zoomState.translateX = originX - (originX - zoomState.translateX) * scaleRatio;
            zoomState.translateY = originY - (originY - zoomState.translateY) * scaleRatio;
        }
        zoomState.scale = clampedScale;
    }

    applyZoomTransform();
}

function zoomIn() {
    setZoomScale(zoomState.scale + 0.35);
}

function zoomOut() {
    setZoomScale(zoomState.scale - 0.35);
}

function resetZoom() {
    zoomState.scale = 1.0;
    zoomState.translateX = 0;
    zoomState.translateY = 0;
    applyZoomTransform();
}

function prevZoomPhoto(e) {
    if (e && e.stopPropagation) e.stopPropagation();
    if (zoomState.photos.length <= 1) return;
    zoomState.currentIndex = (zoomState.currentIndex - 1 + zoomState.photos.length) % zoomState.photos.length;
    resetZoom();
    renderZoomStage();
}

function nextZoomPhoto(e) {
    if (e && e.stopPropagation) e.stopPropagation();
    if (zoomState.photos.length <= 1) return;
    zoomState.currentIndex = (zoomState.currentIndex + 1) % zoomState.photos.length;
    resetZoom();
    renderZoomStage();
}

function selectZoomPhoto(idx) {
    if (idx < 0 || idx >= zoomState.photos.length) return;
    zoomState.currentIndex = idx;
    resetZoom();
    renderZoomStage();
}

function toggleZoomFullscreen() {
    const modal = document.getElementById('imageZoomModal');
    if (!modal) return;

    if (!document.fullscreenElement) {
        modal.requestFullscreen().catch(err => {
            console.warn('Fullscreen request failed', err);
        });
    } else {
        document.exitFullscreen().catch(err => {
            console.warn('Exit fullscreen failed', err);
        });
    }
}

function openSpecsFromZoom() {
    const pid = zoomState.productId;
    closeImageZoom();
    if (pid) {
        openProductModal(pid);
    }
}

function addCurrentZoomToCart() {
    const pid = zoomState.productId;
    if (!pid) return;

    const dummyForm = document.createElement('form');
    dummyForm.action = 'cart.php';
    dummyForm.method = 'POST';

    const actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'action';
    actionInput.value = 'add';
    dummyForm.appendChild(actionInput);

    const pidInput = document.createElement('input');
    pidInput.type = 'hidden';
    pidInput.name = 'product_id';
    pidInput.value = pid;
    dummyForm.appendChild(pidInput);

    processAddToCart(dummyForm, document.getElementById('imageZoomBuyBtn'));
}

function initZoomStageEvents() {
    const viewport = document.getElementById('imageZoomViewport');
    if (!viewport || viewport._zoomEventsBound) return;
    viewport._zoomEventsBound = true;

    // Pan drag on mouse down
    viewport.addEventListener('mousedown', function(e) {
        if (e.target.closest('.zoom-nav-arrow') || e.target.closest('.image-zoom-hint')) return;
        if (zoomState.scale <= 1.0) {
            // Click to zoom in if at 1x
            setZoomScale(2.2, e.clientX, e.clientY);
            return;
        }

        zoomState.isPanning = true;
        zoomState.startX = e.clientX - zoomState.translateX;
        zoomState.startY = e.clientY - zoomState.translateY;
        viewport.classList.add('is-panning');
    });

    window.addEventListener('mousemove', function(e) {
        if (!zoomState.isPanning) return;
        zoomState.translateX = e.clientX - zoomState.startX;
        zoomState.translateY = e.clientY - zoomState.startY;
        applyZoomTransform();
    });

    window.addEventListener('mouseup', function() {
        if (zoomState.isPanning) {
            zoomState.isPanning = false;
            viewport.classList.remove('is-panning');
        }
    });

    // Mouse wheel zoom
    viewport.addEventListener('wheel', function(e) {
        e.preventDefault();
        const delta = e.deltaY < 0 ? 0.3 : -0.3;
        setZoomScale(zoomState.scale + delta, e.clientX, e.clientY);

        const hint = document.getElementById('imageZoomHint');
        if (hint) hint.style.opacity = '0';
    }, { passive: false });

    // Double click to toggle reset
    viewport.addEventListener('dblclick', function(e) {
        if (e.target.closest('.zoom-nav-arrow')) return;
        if (zoomState.scale > 1.0) {
            resetZoom();
        } else {
            setZoomScale(2.5, e.clientX, e.clientY);
        }
    });

    // Touch support for mobile pinch & drag
    let touchStartX = 0;
    let touchStartY = 0;
    let touchStartDist = 0;

    viewport.addEventListener('touchstart', function(e) {
        if (e.touches.length === 1) {
            touchStartX = e.touches[0].clientX - zoomState.translateX;
            touchStartY = e.touches[0].clientY - zoomState.translateY;
            zoomState.isPanning = (zoomState.scale > 1.0);
        } else if (e.touches.length === 2) {
            zoomState.isPanning = false;
            touchStartDist = Math.hypot(
                e.touches[0].clientX - e.touches[1].clientX,
                e.touches[0].clientY - e.touches[1].clientY
            );
        }
    }, { passive: true });

    viewport.addEventListener('touchmove', function(e) {
        if (e.touches.length === 1 && zoomState.isPanning) {
            zoomState.translateX = e.touches[0].clientX - touchStartX;
            zoomState.translateY = e.touches[0].clientY - touchStartY;
            applyZoomTransform();
        } else if (e.touches.length === 2 && touchStartDist > 0) {
            const dist = Math.hypot(
                e.touches[0].clientX - e.touches[1].clientX,
                e.touches[0].clientY - e.touches[1].clientY
            );
            const scaleDiff = (dist - touchStartDist) * 0.005;
            setZoomScale(zoomState.scale + scaleDiff);
            touchStartDist = dist;
        }
    }, { passive: true });

    viewport.addEventListener('touchend', function() {
        zoomState.isPanning = false;
    }, { passive: true });
}


