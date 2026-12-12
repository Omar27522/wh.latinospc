<?php
// views/image_zoom_modal.php
// Modular Hardware Inspection & Zoom Lightbox (Phase 3.5)
// Allows fine-grained visual inspection of hardware ports, stickers, and condition
?>
<!-- Hardware Inspection Zoom Lightbox -->
<div id="imageZoomModal" class="image-zoom-modal" style="display: none;" inert role="dialog" aria-labelledby="imageZoomTitle">
    <div class="image-zoom-backdrop" onclick="closeImageZoom()"></div>
    
    <div class="image-zoom-container" role="document">
        <!-- Top Floating Control Bar -->
        <header class="image-zoom-toolbar">
            <div class="image-zoom-meta">
                <span class="image-zoom-icon">🔍</span>
                <div class="image-zoom-titles">
                    <h3 id="imageZoomTitle" class="image-zoom-title">Hardware Inspection</h3>
                    <div class="image-zoom-subtitle-row">
                        <span id="imageZoomTag" class="image-zoom-tag">Main Angle</span>
                        <span id="imageZoomCounter" class="image-zoom-counter">1 of 1</span>
                    </div>
                </div>
            </div>

            <div class="image-zoom-controls">
                <button type="button" class="zoom-tool-btn" onclick="zoomOut()" title="Zoom Out (-)" aria-label="Zoom Out">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M4 8a.5.5 0 0 1 .5-.5h7a.5.5 0 0 1 0 1h-7A.5.5 0 0 1 4 8z"/>
                    </svg>
                </button>
                <button type="button" class="zoom-tool-btn zoom-level-btn" id="imageZoomLevelBadge" onclick="resetZoom()" title="Reset Zoom (100%)">
                    100%
                </button>
                <button type="button" class="zoom-tool-btn" onclick="zoomIn()" title="Zoom In (+)" aria-label="Zoom In">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M8 4a.5.5 0 0 1 .5.5v3h3a.5.5 0 0 1 0 1h-3v3a.5.5 0 0 1-1 0v-3h-3a.5.5 0 0 1 0-1h3v-3A.5.5 0 0 1 8 4z"/>
                    </svg>
                </button>
                <button type="button" class="zoom-tool-btn" id="imageZoomFullscreenBtn" onclick="toggleZoomFullscreen()" title="Toggle Fullscreen (F)" aria-label="Toggle Fullscreen">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M1.5 1a.5.5 0 0 0-.5.5v4a.5.5 0 0 1-1 0v-4A1.5 1.5 0 0 1 1.5 0h4a.5.5 0 0 1 0 1h-4zM10 .5a.5.5 0 0 1 .5-.5h4A1.5 1.5 0 0 1 16 1.5v4a.5.5 0 0 1-1 0v-4a.5.5 0 0 0-.5-.5h-4a.5.5 0 0 1-.5-.5zM.5 10a.5.5 0 0 1 .5.5v4a.5.5 0 0 0 .5.5h4a.5.5 0 0 1 0 1h-4A1.5 1.5 0 0 1 0 14.5v-4a.5.5 0 0 1 .5-.5zm15 0a.5.5 0 0 1 .5.5v4a1.5 1.5 0 0 1-1.5 1.5h-4a.5.5 0 0 1 0-1h4a.5.5 0 0 0 .5-.5v-4a.5.5 0 0 1 .5-.5z"/>
                    </svg>
                </button>
                <button type="button" class="zoom-tool-btn zoom-close-btn" onclick="closeImageZoom()" title="Close Inspector (Esc)" aria-label="Close Inspector">
                    &times;
                </button>
            </div>
        </header>

        <!-- Viewport / Stage -->
        <div class="image-zoom-viewport" id="imageZoomViewport">
            <!-- Navigation Arrows (for multi-photo) -->
            <button type="button" class="zoom-nav-arrow zoom-nav-prev" id="imageZoomPrevBtn" onclick="prevZoomPhoto(event)" title="Previous Angle (Left Arrow)" aria-label="Previous Photo">
                &#10094;
            </button>
            <button type="button" class="zoom-nav-arrow zoom-nav-next" id="imageZoomNextBtn" onclick="nextZoomPhoto(event)" title="Next Angle (Right Arrow)" aria-label="Next Photo">
                &#10095;
            </button>

            <!-- Draggable / Scalable Canvas Stage -->
            <div class="image-zoom-stage" id="imageZoomStage">
                <img id="imageZoomImg" src="" alt="Hardware High-Resolution Photo" class="image-zoom-img" draggable="false" onerror="this.onerror=null; this.src='images/placeholder.svg';">
            </div>

            <!-- Hint overlay for first-time pan/zoom -->
            <div class="image-zoom-hint" id="imageZoomHint">
                <span>🖱️ Scroll or Pinch to Zoom &bull; Drag to Pan</span>
            </div>
        </div>

        <!-- Bottom Filmstrip & Quick Actions -->
        <footer class="image-zoom-footer">
            <div id="imageZoomFilmstrip" class="image-zoom-filmstrip"></div>

            <div class="image-zoom-footer-actions">
                <button type="button" class="zoom-action-link" id="imageZoomSpecsBtn" onclick="openSpecsFromZoom()">
                    📋 View Full Specs
                </button>
                <button type="button" class="buy-btn zoom-buy-btn" id="imageZoomBuyBtn" onclick="addCurrentZoomToCart()">
                    🛒 Add to Cart
                </button>
            </div>
        </footer>
    </div>
</div>
