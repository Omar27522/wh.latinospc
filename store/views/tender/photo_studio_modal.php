<?php
// views/tender/photo_studio_modal.php
// Photo Studio & Multi-Angle Camera Intake Modal for Store Tenders
?>
<div id="photoStudioModal" class="photo-studio-modal" style="display: none;" inert role="dialog" aria-labelledby="studioModalTitle">
    <div class="photo-studio-backdrop" onclick="closePhotoStudio()"></div>
    <div class="photo-studio-dialog" role="document">
        <header class="studio-header">
            <div class="studio-header-title">
                <span class="studio-icon">📸</span>
                <div>
                    <h2 id="studioModalTitle" class="studio-title">Listing Photo Studio</h2>
                    <p id="studioProductSubtitle" class="studio-subtitle">Manage gallery angles and capture product photography</p>
                </div>
            </div>
            <button type="button" class="studio-close-btn" onclick="closePhotoStudio()" aria-label="Close Photo Studio">&times;</button>
        </header>

        <div class="studio-body">
            <!-- Active Gallery Grid Section -->
            <section class="studio-section">
                <div class="studio-section-header">
                    <h3 class="studio-section-title">Current Gallery</h3>
                    <span id="studioPhotoCountBadge" class="studio-count-badge">0 Photos</span>
                </div>
                
                <div id="studioGalleryGrid" class="studio-gallery-grid">
                    <!-- Populated dynamically via JS -->
                </div>
            </section>

            <!-- Photography Intake & Upload Section -->
            <section class="studio-section studio-intake-section">
                <h3 class="studio-section-title">Add Photography</h3>

                <div class="studio-intake-actions">
                    <!-- Option 1: Mobile / Tablet Direct Camera Capture -->
                    <label class="studio-action-card studio-camera-card" title="Direct camera capture on phone or tablet">
                        <input type="file" id="studioCameraInput" accept="image/*" capture="environment" style="display: none;" onchange="handleStudioFileSelected(this)">
                        <div class="studio-action-icon">📷</div>
                        <div class="studio-action-text">
                            <strong>Snap with Camera</strong>
                            <small>Instant capture with mobile/tablet rear camera</small>
                        </div>
                    </label>

                    <!-- Option 2: Upload Existing Photo from Device -->
                    <label class="studio-action-card studio-file-card" title="Choose file from your computer or device">
                        <input type="file" id="studioFileInput" accept="image/*" style="display: none;" onchange="handleStudioFileSelected(this)">
                        <div class="studio-action-icon">📁</div>
                        <div class="studio-action-text">
                            <strong>Upload Image File</strong>
                            <small>JPG, PNG, WEBP, or GIF</small>
                        </div>
                    </label>
                </div>

                <!-- Staged Upload Configuration Area -->
                <div id="studioStagedArea" class="studio-staged-area" style="display: none;">
                    <div class="studio-staged-preview">
                        <img id="studioStagedImg" src="" alt="Staged Preview">
                    </div>
                    <div class="studio-staged-controls">
                        <div class="studio-control-group">
                            <label for="studioTagSelect" class="studio-label">Photo Angle / Classification:</label>
                            <select id="studioTagSelect" class="studio-select">
                                <option value="Hero">Front / Hero Shot</option>
                                <option value="Back">Back / I/O Ports</option>
                                <option value="Label">Serial &amp; Model Label</option>
                                <option value="Internal">Internal Board / Components</option>
                                <option value="Condition">Condition &amp; Wear Detail</option>
                                <option value="Accessories">Included Accessories</option>
                                <option value="General" selected>General View</option>
                            </select>
                        </div>

                        <label class="studio-checkbox-label">
                            <input type="checkbox" id="studioIsPrimaryCheckbox">
                            <span>Set as Primary Storefront Photo</span>
                        </label>

                        <div class="studio-btn-row">
                            <button type="button" id="studioUploadBtn" class="studio-btn-primary" onclick="submitStudioPhoto()">
                                ⬆️ Save Photo to Gallery
                            </button>
                            <button type="button" class="studio-btn-cancel" onclick="cancelStudioStaged()">
                                Cancel
                            </button>
                        </div>
                    </div>
                </div>

                <div id="studioFeedback" class="studio-feedback" style="display: none;"></div>
            </section>
        </div>

        <footer class="studio-footer">
            <button type="button" class="studio-btn-done" onclick="closePhotoStudio()">Done</button>
        </footer>
    </div>
</div>
