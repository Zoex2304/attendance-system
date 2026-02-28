<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\admin\menu\icons.php -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title">Font Awesome Icons</h5>
                <a href="<?= base_url('admin/menu') ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back to Menus
                </a>
            </div>
            <div class="card-body">
                <div class="alert alert-info mb-3">
                    <i class="fas fa-info-circle me-2"></i> Click on an icon to copy its class name. You can then paste it into the icon field when creating or editing a menu.
                </div>
                
                <div class="mb-3">
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control" id="icon-search" placeholder="Search icons...">
                    </div>
                </div>
                
                <div id="icons-container">
                    <div class="text-center p-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2">Loading icons...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Success Toast Container -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1050">
    <div id="icon-toast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="toast-header bg-success text-white">
            <i class="fas fa-check-circle me-2"></i>
            <strong class="me-auto">Icon Copied</strong>
            <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-body">
            Icon class copied to clipboard: <span id="copied-icon"></span>
        </div>
    </div>
</div>

<?php 
// Add CSS and JS files
$header_scripts = '<link rel="stylesheet" href="' . base_url('assets/css/icon-browser.css') . '">';
$footer_scripts = '<script src="' . base_url('assets/js/icon-browser.js') . '"></script>';

// Set in data array
$this->data['header_scripts'] = isset($this->data['header_scripts']) ? $this->data['header_scripts'] . $header_scripts : $header_scripts;
$this->data['footer_scripts'] = isset($this->data['footer_scripts']) ? $this->data['footer_scripts'] . $footer_scripts : $footer_scripts;
?>