<?php
// Location: application/views/admin/menu/dependencies/_custom_css.php

// Add custom menu manager styles
$custom_css = '<link rel="stylesheet" href="' . base_url('assets/css/menu-manager.css') . '">';

// Add additional inline styles if needed
$inline_styles = '<style>
/* Additional inline styles */
.badge.bg-primary {
    background-color: #4e73df !important;
}
.badge.bg-success {
    background-color: #1cc88a !important;
}
.badge.bg-info {
    background-color: #36b9cc !important;
}
.badge.bg-warning {
    background-color: #f6c23e !important;
}
.badge.bg-danger {
    background-color: #e74a3b !important;
}

/* Fix tooltip z-index */
.tooltip {
    z-index: 1060;
}
</style>';

// Append custom CSS to header scripts
$this->data['header_scripts'] = isset($this->data['header_scripts']) ? $this->data['header_scripts'] . $custom_css . $inline_styles : $custom_css . $inline_styles;
?>