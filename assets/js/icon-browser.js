/**
 * Icon Browser - Font Awesome icon selector for menu management
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize variables
    const iconsContainer = document.getElementById('icons-container');
    const searchInput = document.getElementById('icon-search');
    let toast;
    
    // Initialize toast if exists
    if (document.getElementById('icon-toast')) {
        toast = new bootstrap.Toast(document.getElementById('icon-toast'));
    }
    
    // Icon categories to display
    const iconCategories = [
        { name: 'Solid', prefix: 'fas', icons: [] },
        { name: 'Regular', prefix: 'far', icons: [] },
        { name: 'Brands', prefix: 'fab', icons: [] }
    ];
    
    // Load Font Awesome icons
    loadFontAwesomeIcons();
    
    // Search functionality
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            filterIcons(this.value.toLowerCase());
        });
    }
    
    // Function to load Font Awesome icons
    function loadFontAwesomeIcons() {
        // Solid Icons
        const solidIcons = [
            'fa-user', 'fa-users', 'fa-home', 'fa-dashboard', 'fa-tachometer-alt', 'fa-cog', 'fa-cogs',
            'fa-wrench', 'fa-chart-bar', 'fa-chart-line', 'fa-chart-pie', 'fa-chart-area',
            'fa-clipboard', 'fa-clipboard-check', 'fa-clipboard-list', 'fa-calendar', 'fa-calendar-alt',
            'fa-calendar-check', 'fa-folder', 'fa-folder-open', 'fa-file', 'fa-file-alt',
            'fa-file-pdf', 'fa-file-excel', 'fa-file-word', 'fa-file-image', 'fa-file-code',
            'fa-file-archive', 'fa-file-csv', 'fa-bell', 'fa-envelope', 'fa-envelope-open',
            'fa-comment', 'fa-comments', 'fa-phone', 'fa-phone-alt', 'fa-mobile', 'fa-mobile-alt',
            'fa-lock', 'fa-unlock', 'fa-key', 'fa-shield-alt', 'fa-check', 'fa-times', 'fa-plus',
            'fa-minus', 'fa-search', 'fa-bars', 'fa-star', 'fa-bookmark', 'fa-heart',
            'fa-graduation-cap', 'fa-book', 'fa-chalkboard-teacher', 'fa-user-graduate',
            'fa-laptop', 'fa-desktop', 'fa-tablet', 'fa-print', 'fa-camera', 'fa-video',
            'fa-music', 'fa-headphones', 'fa-microphone', 'fa-trophy', 'fa-medal', 'fa-award',
            'fa-certificate', 'fa-sign-in-alt', 'fa-sign-out-alt', 'fa-upload', 'fa-download',
            'fa-sync', 'fa-redo', 'fa-undo', 'fa-trash', 'fa-trash-alt', 'fa-save', 'fa-edit',
            'fa-pen', 'fa-pencil-alt', 'fa-user-plus', 'fa-user-minus', 'fa-user-edit', 'fa-user-cog',
            'fa-user-shield', 'fa-user-check', 'fa-user-clock', 'fa-user-tag', 'fa-user-tie',
            'fa-tag', 'fa-tags', 'fa-eye', 'fa-eye-slash', 'fa-thumbs-up', 'fa-thumbs-down'
        ];
        
        // Regular Icons
        const regularIcons = [
            'fa-user', 'fa-circle', 'fa-square', 'fa-check-square', 'fa-clipboard',
            'fa-calendar', 'fa-calendar-alt', 'fa-calendar-check', 'fa-calendar-minus',
            'fa-calendar-plus', 'fa-calendar-times', 'fa-bell', 'fa-bookmark', 'fa-building',
            'fa-comment', 'fa-comments', 'fa-edit', 'fa-envelope', 'fa-file', 'fa-file-alt',
            'fa-folder', 'fa-folder-open', 'fa-heart', 'fa-star', 'fa-eye', 'fa-eye-slash',
            'fa-thumbs-up', 'fa-thumbs-down', 'fa-save', 'fa-clock', 'fa-list-alt'
        ];
        
        // Brand Icons
        const brandIcons = [
            'fa-android', 'fa-apple', 'fa-chrome', 'fa-edge', 'fa-firefox', 'fa-internet-explorer',
            'fa-opera', 'fa-safari', 'fa-windows', 'fa-facebook', 'fa-facebook-f', 'fa-twitter',
            'fa-instagram', 'fa-linkedin', 'fa-github', 'fa-gitlab', 'fa-youtube', 'fa-google',
            'fa-amazon', 'fa-whatsapp', 'fa-telegram', 'fa-slack', 'fa-discord', 'fa-dropbox',
            'fa-spotify', 'fa-pinterest', 'fa-paypal', 'fa-visa', 'fa-mastercard', 'fa-stripe'
        ];
        
        // Add icons to categories
        iconCategories[0].icons = solidIcons;
        iconCategories[1].icons = regularIcons;
        iconCategories[2].icons = brandIcons;
        
        // Generate HTML
        renderIconCategories();
    }
    
    // Function to render icon categories
    function renderIconCategories() {
        if (!iconsContainer) return;
        
        let html = '';
        
        iconCategories.forEach(category => {
            if (category.icons.length === 0) return;
            
            // Generate category header
            html += `
                <div class="icon-category mb-4" data-category="${category.name.toLowerCase()}">
                    <h5 class="border-bottom pb-2 mb-3">${category.name} Icons</h5>
                    <div class="row icon-grid">
            `;
            
            // Generate icons in this category
            category.icons.forEach(icon => {
                html += `
                    <div class="col-lg-2 col-md-3 col-sm-4 col-6 mb-3 icon-item" data-icon="${icon}">
                        <div class="card icon-card h-100 cursor-pointer" role="button" data-icon="${icon}" data-prefix="${category.prefix}">
                            <div class="card-body text-center py-3">
                                <i class="${category.prefix} ${icon} fa-2x mb-2"></i>
                                <div class="small text-truncate">${icon}</div>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            // Close category container
            html += `
                    </div>
                </div>
            `;
        });
        
        // Add HTML to container
        iconsContainer.innerHTML = html;
        
        // Add click event to icons
        const iconCards = document.querySelectorAll('.icon-card');
        iconCards.forEach(card => {
            card.addEventListener('click', function() {
                const iconClass = this.getAttribute('data-icon');
                
                // Copy to clipboard
                navigator.clipboard.writeText(iconClass).then(() => {
                    // Update toast content and show it if it exists
                    if (toast) {
                        document.getElementById('copied-icon').textContent = iconClass;
                        toast.show();
                    }
                    
                    // Visual feedback
                    this.classList.add('bg-light');
                    setTimeout(() => {
                        this.classList.remove('bg-light');
                    }, 300);
                });
            });
        });
    }
    
    // Function to filter icons based on search term
    function filterIcons(searchTerm) {
        const iconItems = document.querySelectorAll('.icon-item');
        let visibleCount = 0;
        
        iconItems.forEach(item => {
            const iconName = item.getAttribute('data-icon').toLowerCase();
            
            if (iconName.includes(searchTerm)) {
                item.style.display = '';
                visibleCount++;
            } else {
                item.style.display = 'none';
            }
        });
        
        // Handle category visibility
        const categories = document.querySelectorAll('.icon-category');
        categories.forEach(category => {
            const visibleInCategory = category.querySelectorAll('.icon-item[style=""]').length;
            category.style.display = visibleInCategory > 0 ? '' : 'none';
        });
        
        // Show message if no icons match
        if (visibleCount === 0) {
            const noResultsElement = document.getElementById('no-results-message');
            
            if (!noResultsElement && iconsContainer) {
                const message = document.createElement('div');
                message.id = 'no-results-message';
                message.className = 'alert alert-warning mt-3';
                message.innerHTML = '<i class="fas fa-exclamation-circle me-2"></i> No icons found matching your search.';
                
                iconsContainer.appendChild(message);
            }
        } else {
            const noResultsElement = document.getElementById('no-results-message');
            if (noResultsElement) {
                noResultsElement.remove();
            }
        }
    }
});