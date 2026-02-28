<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\admin\menu\dependencies\_custom_css.php -->
<style>
    /* Container and menu item styling */
    .container-item {
        margin-bottom: 1.5rem;
        transition: all 0.2s ease;
    }

    .container-item .card {
        border: 1px solid rgba(0, 0, 0, 0.125);
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        overflow: hidden;
    }

    .container-item:hover .card {
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    }

    .container-item .card-header {
        background-color: #f8f9fa;
        border-bottom: 1px solid rgba(0, 0, 0, 0.125);
        padding: 0.75rem 1rem;
    }

    .container-item .card-header.border-left-primary {
        border-left: 4px solid #4e73df;
    }

    .menu-item {
        border-radius: 0.25rem;
        display: flex;
        align-items: center;
        transition: background-color 0.2s;
        padding: 0.75rem 1rem;
    }

    .menu-item:hover {
        background-color: #f8f9fa;
    }

    /* Handle for drag and drop */
    .container-handle,
    .menu-handle {
        cursor: grab;
        opacity: 0.5;
        padding: 0.5rem;
        border-radius: 0.25rem;
        transition: all 0.2s;
    }

    .container-handle:hover,
    .menu-handle:hover {
        opacity: 1;
        background-color: rgba(0, 0, 0, 0.05);
    }

    .container-handle:active,
    .menu-handle:active {
        cursor: grabbing;
    }

    /* Toggle container button */
    .toggle-container {
        color: #6c757d;
        cursor: pointer;
        padding: 0.375rem;
        border-radius: 0.25rem;
        transition: all 0.2s;
    }

    .toggle-container:hover {
        color: #343a40;
        background-color: rgba(0, 0, 0, 0.05);
    }

    .toggle-icon {
        transition: transform 0.2s;
    }

    /* SortableJS Classes */
    .sortable-ghost {
        opacity: 0.5;
        background-color: #e9ecef !important;
        border: 2px dashed #6c757d !important;
    }

    .sortable-chosen {
        background-color: #f8f9fa;
    }

    .sortable-drag {
        opacity: 0.9;
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    }

    /* Tab Styling */
    .folder-tabs .nav-tabs {
        border-bottom: 0;
    }

    .folder-tabs .nav-link {
        border-bottom: 0;
        border-radius: 0.5rem 0.5rem 0 0;
        padding: 0.75rem 1.25rem;
        margin-right: 0.25rem;
        font-weight: 500;
    }

    .folder-tabs .nav-link.active {
        background-color: #fff;
        border-color: #dee2e6 #dee2e6 #fff;
    }

    .folder-tabs .tab-content {
        border-top: 1px solid #dee2e6;
    }

    /* Card styling for menu items */
    .menu-items-list .list-group-item {
        border-left: 0;
        border-right: 0;
    }

    .menu-items-list .list-group-item:first-child {
        border-top-width: 1px;
    }

    .menu-items-list .list-group-item:last-child {
        border-bottom-width: 1px;
    }

    /* Independent menu list styling */
    .independent-menus-list {
        margin-top: 1rem;
        border: 1px solid rgba(0, 0, 0, 0.125);
        border-radius: 0.25rem;
    }

    .independent-menus-list .list-group-item {
        border-left: 0;
        border-right: 0;
    }

    .independent-menus-list .list-group-item:first-child {
        border-top: 0;
    }

    .independent-menus-list .list-group-item:last-child {
        border-bottom: 0;
    }

    /* Empty state container */
    .empty-state-container {
        min-height: 30vh;
        padding: 3rem 1rem;
    }

    .empty-state-icon {
        opacity: 0.6;
        font-size: 4rem;
    }

    /* Badges styling */
    .badge {
        font-weight: 500;
        padding: 0.25rem 0.5rem;
    }

    /* Action buttons */
    .btn-group .btn {
        margin-right: 0.25rem;
    }

    .btn-group .btn:last-child {
        margin-right: 0;
    }

    /* Pagination styling */
    .pagination {
        margin-bottom: 0;
    }

    /* Toast container */
    #toast-container {
        z-index: 1050;
    }

    /* Media queries for responsive design */
    @media (max-width: 768px) {
        .folder-tabs .nav-link {
            padding: 0.5rem 0.75rem;
            font-size: 0.9rem;
        }

        .container-item .card-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .container-item .btn-group {
            margin-top: 0.5rem;
            align-self: flex-end;
        }

        .container-item .btn-group .btn {
            padding: 0.25rem 0.5rem;
        }

        .menu-item {
            flex-direction: column;
            align-items: flex-start;
        }

        .menu-item .btn-group {
            margin-top: 0.5rem;
            align-self: flex-end;
        }
    }

    
</style>