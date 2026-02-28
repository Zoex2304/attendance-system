/**
 * Modern Menu Manager JavaScript
 * Provides menu management functionality with drag and drop support using OOP approach
 */
(function () {
    /**
     * Toast Manager Class for handling toast notifications
     */
    class ToastManager {
        constructor() {
            this.container = null;
            this.initContainer();
        }

        /**
         * Initialize toast container
         */
        initContainer() {
            // Create toast container if not exists
            this.container = document.getElementById('toast-container');
            if (!this.container) {
                this.container = document.createElement('div');
                this.container.id = 'toast-container';
                this.container.className = 'position-fixed bottom-0 end-0 p-3';
                this.container.style.zIndex = '9999';
                document.body.appendChild(this.container);
            }
        }

        /**
         * Show toast message
         * @param {string} type Message type (success, error, warning, info)
         * @param {string} message Message text
         */
        show(type, message) {
            // Create toast
            const toastId = 'toast-' + Date.now();
            const toast = document.createElement('div');
            toast.id = toastId;
            toast.className = 'toast';
            toast.setAttribute('role', 'alert');
            toast.setAttribute('aria-live', 'assertive');
            toast.setAttribute('aria-atomic', 'true');

            // Set toast color based on type
            const bgColor = this.getBackgroundColor(type);
            const icon = this.getIcon(type);

            // Set toast content
            toast.innerHTML = `
                <div class="toast-header ${bgColor} text-white">
                    <i class="fas fa-${icon} me-2"></i>
                    <strong class="me-auto">${this.capitalizeFirstLetter(type)}</strong>
                    <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
                <div class="toast-body">
                    ${message}
                </div>
            `;

            // Add to container
            this.container.appendChild(toast);

            // Initialize and show toast
            const toastInstance = new bootstrap.Toast(toast, {
                autohide: true,
                delay: 5000
            });
            toastInstance.show();

            // Remove toast after it's hidden
            toast.addEventListener('hidden.bs.toast', function () {
                toast.remove();
            });
        }

        /**
         * Get background color for toast based on type
         * @param {string} type Message type
         * @returns {string} Background color class
         */
        getBackgroundColor(type) {
            switch (type) {
                case 'success': return 'bg-success';
                case 'error': return 'bg-danger';
                case 'warning': return 'bg-warning';
                default: return 'bg-info';
            }
        }

        /**
         * Get icon for toast based on type
         * @param {string} type Message type
         * @returns {string} Icon name
         */
        getIcon(type) {
            switch (type) {
                case 'success': return 'check-circle';
                case 'error': return 'exclamation-circle';
                case 'warning': return 'exclamation-triangle';
                default: return 'info-circle';
            }
        }

        /**
         * Capitalize first letter of a string
         * @param {string} string The string to capitalize
         * @returns {string} Capitalized string
         */
        capitalizeFirstLetter(string) {
            return string.charAt(0).toUpperCase() + string.slice(1);
        }
    }

    /**
     * Menu Manager Class
     */
    class MenuManager {
        constructor() {
            // DOM Elements
            this.menuContainer = document.getElementById('menu-tree-container');
            this.orderActions = document.getElementById('order-actions');
            this.saveOrderButton = document.getElementById('save-menu-order');
            this.expandAllButton = document.getElementById('expand-all');
            this.collapseAllButton = document.getElementById('collapse-all');
            this.orderNotice = document.getElementById('order-changed-notice');

            // Toast manager instance
            this.toastManager = new ToastManager();

            // Sortable instances
            this.sortableInstances = [];

            // Initialize if menu container exists
            if (this.menuContainer) {
                this.init();
            }
        }

        /**
         * Initialize Menu Manager
         */
        init() {
            // Make order actions visible
            if (this.orderActions) {
                this.orderActions.classList.remove('d-none');
            }

            // Initialize SortableJS for drag and drop
            this.initSortable();

            // Initialize buttons
            this.initMenuButtons();
        }

        /**
         * Initialize SortableJS for drag and drop
         */
        initSortable() {
            // Make sure SortableJS is loaded
            if (typeof Sortable === 'undefined') {
                console.error('SortableJS is not loaded. Please include it before menu-manager.js');
                return;
            }

            // Initialize container sortable
            this.initContainerSortable();

            // Initialize menu items sortable for each container
            this.initMenuItemsSortable();

            // Initialize independent menu items sortable (if exists)
            this.initIndependentMenusSortable();
        }

        /**
         * Initialize container sortable
         */
        initContainerSortable() {
            const containersList = document.querySelector('.containers-list');
            if (containersList) {
                const sortable = new Sortable(containersList, {
                    animation: 150,
                    handle: '.container-handle',
                    ghostClass: 'sortable-ghost',
                    chosenClass: 'sortable-chosen',
                    dragClass: 'sortable-drag',
                    onEnd: () => {
                        this.updateMenuOrder();
                        this.saveMenuOrder(); // Auto save on reorder
                    }
                });
                this.sortableInstances.push(sortable);
            }
        }

        /**
         * Initialize menu items sortable for each container
         */
        initMenuItemsSortable() {
            const menuLists = document.querySelectorAll('.menu-items-list');
            menuLists.forEach(list => {
                const sortable = new Sortable(list, {
                    group: 'menu-items',
                    animation: 150,
                    handle: '.menu-handle',
                    ghostClass: 'sortable-ghost',
                    chosenClass: 'sortable-chosen',
                    dragClass: 'sortable-drag',
                    onEnd: (evt) => {
                        this.updateMenuOrder();
                        this.saveMenuOrder(); // Auto save on reorder

                        // Update container assignments if dropped in a different container
                        if (evt.from !== evt.to) {
                            const containerId = evt.to.dataset.containerId;
                            evt.item.dataset.containerId = containerId;
                        }

                        // Update positions
                        this.updateItemPositions(evt.to);
                    }
                });
                this.sortableInstances.push(sortable);
            });
        }

        /**
         * Initialize independent menu items sortable
         */
        initIndependentMenusSortable() {
            const independentMenusList = document.querySelector('.independent-menus-list');
            if (independentMenusList) {
                const sortable = new Sortable(independentMenusList, {
                    animation: 150,
                    handle: '.menu-handle',
                    ghostClass: 'sortable-ghost',
                    chosenClass: 'sortable-chosen',
                    dragClass: 'sortable-drag',
                    onEnd: () => {
                        this.updateMenuOrder();
                        // Update positions
                        this.updateItemPositions(independentMenusList);
                    }
                });
                this.sortableInstances.push(sortable);
            }
        }

        /**
         * Update item positions
         * @param {HTMLElement} container The container element with items
         */
        updateItemPositions(container) {
            const items = container.querySelectorAll('.menu-item');
            items.forEach((item, index) => {
                item.dataset.position = index;
            });
        }

        /**
         * Initialize menu buttons
         */
        initMenuButtons() {
            // Save order button
            if (this.saveOrderButton) {
                this.saveOrderButton.addEventListener('click', () => this.saveMenuOrder());
            }

            // Expand all button
            if (this.expandAllButton) {
                this.expandAllButton.addEventListener('click', () => this.expandAllContainers());
            }

            // Collapse all button
            if (this.collapseAllButton) {
                this.collapseAllButton.addEventListener('click', () => this.collapseAllContainers());
            }
        }

        /**
         * Expand all containers
         */
        expandAllContainers() {
            const containers = document.querySelectorAll('.container-item');
            containers.forEach(container => {
                this.toggleContainer(container, true);
            });
        }

        /**
         * Collapse all containers
         */
        collapseAllContainers() {
            const containers = document.querySelectorAll('.container-item');
            containers.forEach(container => {
                this.toggleContainer(container, false);
            });
        }

        /**
         * Toggle container visibility
         * @param {HTMLElement} container The container element
         * @param {boolean} expand Whether to expand or collapse
         */
        toggleContainer(container, expand) {
            const menuList = container.querySelector('.menu-items-list');
            const toggleIcon = container.querySelector('.toggle-icon');

            if (!menuList || !toggleIcon) return;

            if (expand) {
                menuList.classList.remove('d-none');
                toggleIcon.classList.remove('fa-chevron-down');
                toggleIcon.classList.add('fa-chevron-up');
            } else {
                menuList.classList.add('d-none');
                toggleIcon.classList.remove('fa-chevron-up');
                toggleIcon.classList.add('fa-chevron-down');
            }
        }

        /**
         * Update menu order based on current DOM structure
         */
        updateMenuOrder() {
            if (this.saveOrderButton) {
                this.saveOrderButton.removeAttribute('disabled');
                this.saveOrderButton.classList.remove('btn-outline-primary');
                this.saveOrderButton.classList.add('btn-primary');

                const saveText = this.saveOrderButton.querySelector('.save-text');
                if (saveText) {
                    saveText.textContent = 'Save Order';
                }

                // Show notification
                if (this.orderNotice) {
                    this.orderNotice.classList.remove('d-none');
                }
            }
        }

        /**
         * Save menu order to database
         */
        saveMenuOrder() {
            // Show loading state
            this.setSaveButtonState('loading');

            // Get menu data from DOM
            const data = {
                ...this.getContainersData(),
                ...this.getMenuItemsData()
            };

            // Create form data for the request
            const formData = this.createFormData(data);

            // Send AJAX request
            this.sendSaveRequest(formData);
        }

        /**
         * Set save button state
         * @param {string} state The button state (loading, success, default)
         */
        setSaveButtonState(state) {
            if (!this.saveOrderButton) return;

            const saveText = this.saveOrderButton.querySelector('.save-text');
            if (!saveText) return;

            switch (state) {
                case 'loading':
                    this.saveOrderButton.setAttribute('disabled', 'disabled');
                    saveText.textContent = 'Saving...';
                    break;

                case 'success':
                    this.saveOrderButton.classList.remove('btn-primary');
                    this.saveOrderButton.classList.add('btn-success');
                    saveText.textContent = 'Saved!';

                    // Reset after 2 seconds
                    setTimeout(() => {
                        this.setSaveButtonState('default');

                        // Hide notification
                        if (this.orderNotice) {
                            this.orderNotice.classList.add('d-none');
                        }
                    }, 2000);
                    break;

                case 'default':
                    this.saveOrderButton.classList.remove('btn-success');
                    this.saveOrderButton.classList.add('btn-outline-primary');
                    saveText.textContent = 'Save Order';
                    this.saveOrderButton.setAttribute('disabled', 'disabled');
                    break;

                case 'error':
                    this.saveOrderButton.removeAttribute('disabled');
                    this.saveOrderButton.classList.remove('btn-primary');
                    this.saveOrderButton.classList.add('btn-outline-primary');
                    saveText.textContent = 'Save Order';
                    break;
            }
        }

        /**
         * Create form data from object
         * @param {Object} data The data object
         * @returns {FormData} The created form data
         */
        createFormData(data) {
            const formData = new FormData();

            // Add CSRF token if exists
            const csrfToken = document.querySelector('meta[name="csrf-token"]');
            if (csrfToken) {
                formData.append('csrf_token', csrfToken.getAttribute('content'));
            }

            // Add data to form
            for (const key in data) {
                if (Array.isArray(data[key])) {
                    data[key].forEach((value) => {
                        formData.append(`${key}[]`, value);
                    });
                } else {
                    formData.append(key, data[key]);
                }
            }

            return formData;
        }

        /**
         * Send save request to server
         * @param {FormData} formData The form data to send
         */
        sendSaveRequest(formData) {
            fetch(BASE_URL + 'admin/menu_order/save', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        // Update button state
                        this.setSaveButtonState('success');
                        setTimeout(() => {
                            location.reload(); // agar order yang ditampilkan sesuai dari backend
                        }, 1000);
                        // Show success message - only once
                        this.toastManager.show('success', data.message || 'Menu order saved successfully');
                    } else {
                        // Reset button state
                        this.setSaveButtonState('error');

                        // Show error message
                        this.toastManager.show('error', data.message || 'Failed to save menu order');
                    }
                })
                .catch(error => {
                    console.error('Error saving menu order:', error);

                    // Reset button state
                    this.setSaveButtonState('error');

                    // Show error message
                    this.toastManager.show('error', 'An error occurred while saving menu order');
                });
        }

        /**
         * Get containers data from DOM
         * @returns {Object} Object with ids and positions arrays
         */
        getContainersData() {
            const containers = document.querySelectorAll('.container-item');
            const container_ids = [];
            const container_positions = [];

            containers.forEach((container, index) => {
                container_ids.push(container.dataset.id);
                container_positions.push(index);
            });
            console.log("data :", containers, container_ids, container_positions);
            return { container_ids, container_positions };
        }

        getMenuItemsData() {
            const menuItems = document.querySelectorAll('.menu-item');
            const menu_ids = [];
            const menu_positions = [];
            const menu_containers = [];

            menuItems.forEach((item, index) => {
                menu_ids.push(item.dataset.id);
                menu_positions.push(index);
                menu_containers.push(item.dataset.containerId || null); // bisa pakai default null
            });

            return { menu_ids, menu_positions, menu_containers };
        }

    }

    /**
     * Form Validator Class for handling form validation
     */
    class FormValidator {
        constructor() {
            this.forms = document.querySelectorAll('.needs-validation');
            this.init();
        }

        init() {
            Array.from(this.forms).forEach(form => {
                form.addEventListener('submit', this.validateForm);
            });
        }

        validateForm(event) {
            if (!this.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            this.classList.add('was-validated');
        }
    }

    /**
     * Icon Preview Manager Class
     */
    class IconPreviewManager {
        constructor() {
            this.iconInputs = document.querySelectorAll('.icon-input');
            this.init();
        }

        init() {
            this.iconInputs.forEach(iconInput => {
                const previewElement = iconInput.closest('.input-group').querySelector('[id$="icon-preview"]');
                if (!previewElement) return;

                // Initial preview
                this.updatePreview(iconInput, previewElement);

                // Update on input change
                iconInput.addEventListener('input', () => this.updatePreview(iconInput, previewElement));
            });
        }

        updatePreview(input, preview) {
            // Remove any existing icon classes
            preview.className = '';

            // Add the fas prefix and the new icon class
            preview.classList.add('fas');

            // Handle if input value already includes fa- or not
            const iconClass = input.value.startsWith('fa-') ? input.value : 'fa-' + input.value;
            preview.classList.add(iconClass);
        }
    }

    /**
     * Delete Confirmation Manager Class
     */
    class DeleteConfirmationManager {
        constructor() {
            this.deleteButtons = document.querySelectorAll('.delete-confirm');
            this.confirmDeleteBtn = document.getElementById('confirmDelete');
            this.deleteModal = document.getElementById('deleteModal');

            if (this.deleteButtons.length > 0 && this.confirmDeleteBtn && this.deleteModal) {
                this.modal = new bootstrap.Modal(this.deleteModal);
                this.init();
            }
        }

        init() {
            this.deleteButtons.forEach(button => {
                button.addEventListener('click', (e) => this.handleDeleteClick(e, button));
            });
        }

        handleDeleteClick(e, button) {
            e.preventDefault();
            const url = button.getAttribute('href');
            const name = button.dataset.name || 'this item';
            const type = button.dataset.type || 'item';

            // Set modal content
            this.setModalContent(name, type, button.dataset.hasChildren);

            // Set confirm button URL
            this.confirmDeleteBtn.setAttribute('href', url);

            // Show modal
            this.modal.show();
        }

        setModalContent(name, type, hasChildren) {
            // Set item name
            const deleteItemName = document.getElementById('deleteItemName');
            if (deleteItemName) {
                deleteItemName.textContent = name;
            }

            // Show container warning if applicable
            const containerWarning = document.getElementById('container-warning');
            if (containerWarning) {
                containerWarning.classList.toggle('d-none', type !== 'container');
            }

            // Show menu warning if applicable
            const menuWarning = document.getElementById('menu-warning');
            if (menuWarning) {
                menuWarning.classList.toggle('d-none', !(type === 'menu' && hasChildren));
            }
        }
    }

    /**
     * Menu Toggle Manager Class
     */
    class MenuToggleManager {
        constructor() {
            this.toggleButtons = document.querySelectorAll('.toggle-container');
            this.init();
        }

        init() {
            this.toggleButtons.forEach(button => {
                button.addEventListener('click', (e) => this.handleToggleClick(e, button));
            });
        }

        handleToggleClick(e, button) {
            e.preventDefault();

            // Get container
            const container = button.closest('.container-item');

            // Get menu list
            const menuList = container.querySelector('.menu-items-list');
            if (!menuList) return;

            // Toggle menu list visibility
            menuList.classList.toggle('d-none');

            // Toggle icon
            const icon = button.querySelector('.toggle-icon');
            icon.classList.toggle('fa-chevron-down');
            icon.classList.toggle('fa-chevron-up');
        }
    }

    /**
     * Tab Manager Class
     */
    class TabManager {
        constructor() {
            this.tabLinks = document.querySelectorAll('#menuManagerTabs .nav-link');
            if (this.tabLinks.length > 0) {
                this.init();
            }
        }

        init() {
            // Check if tab is specified in URL
            this.activateTabFromUrl();

            // Add click event listeners to remember tab state
            this.tabLinks.forEach(link => {
                link.addEventListener('shown.bs.tab', (event) => this.updateUrlWithTab(event));
            });
        }

        activateTabFromUrl() {
            const urlParams = new URLSearchParams(window.location.search);
            const tabParam = urlParams.get('tab');

            if (tabParam) {
                // Find the tab link for the specified tab
                const tabLink = document.querySelector(`#menuManagerTabs .nav-link[data-bs-target="#${tabParam}"]`);
                if (tabLink) {
                    // Activate the tab
                    const tab = new bootstrap.Tab(tabLink);
                    tab.show();
                }
            }
        }

        updateUrlWithTab(event) {
            // Get the target tab ID
            const tabId = event.target.getAttribute('data-bs-target').substring(1);

            // Update URL with tab parameter without refreshing page
            const url = new URL(window.location);
            url.searchParams.set('tab', tabId);
            window.history.replaceState({}, '', url);
        }
    }

    /**
     * Application Class
     * Main class that initializes all components
     */
    class Application {
        constructor() {
            this.components = [];
        }

        init() {
            // Initialize all components
            this.components = [
                new MenuManager(),
                new FormValidator(),
                new IconPreviewManager(),
                new DeleteConfirmationManager(),
                new MenuToggleManager(),
                new TabManager()
            ];
        }
    }

    // Initialize application when DOM is ready
    document.addEventListener('DOMContentLoaded', () => {
        const app = new Application();
        app.init();
    });
})();