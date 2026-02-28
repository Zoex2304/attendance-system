<?php
// Location: application/views/admin/menu/dependencies/_footer_scripts.php

// Include SortableJS from CDN
$sortable_js = '<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.14.0/Sortable.min.js"></script>';

// Include our custom menu manager script
$menu_manager_js = '<script src="' . base_url('assets/js/menu-manager.js') . '"></script>';

// Combine scripts
echo $sortable_js . "\n" . $menu_manager_js;
