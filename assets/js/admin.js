//D:\xamp\htdocs\attendance-system\assets\js\admin.js

/**
 * Admin JavaScript Functions
 * Contains admin-specific functions
 */

/**
 * Admin Namespace
 */
const Admin = {
    /**
     * Initialize Admin Dashboard
     */
    init: function() {
        this.initSidebar();
        this.initAttendanceQR();
        this.initMenuManager();
    },
    
    /**
     * Initialize Sidebar Toggle
     */
    initSidebar: function() {
        // Desktop sidebar toggle
        const sidebarCollapse = document.getElementById('sidebarCollapse');
        if (sidebarCollapse) {
            sidebarCollapse.addEventListener('click', function() {
                const sidebar = document.getElementById('sidebar');
                sidebar.classList.toggle('collapsed');
                
                // Store sidebar state in session
                const isCollapsed = sidebar.classList.contains('collapsed');
                this.saveSidebarState(isCollapsed);
            }.bind(this));
        }
        
        // Mobile sidebar toggle
        const sidebarCollapseSmall = document.getElementById('sidebarCollapseSmall');
        if (sidebarCollapseSmall) {
            sidebarCollapseSmall.addEventListener('click', function() {
                const sidebar = document.getElementById('sidebar');
                sidebar.classList.toggle('active');
                
                // Add overlay
                document.body.classList.toggle('sidebar-open');
                
                // Create overlay if it doesn't exist
                let overlay = document.querySelector('.overlay');
                if (!overlay) {
                    overlay = document.createElement('div');
                    overlay.className = 'overlay';
                    document.body.appendChild(overlay);
                }
                
                // Toggle overlay active class
                overlay.classList.toggle('active');
                
                // Add click event to overlay
                overlay.addEventListener('click', function() {
                    sidebar.classList.remove('active');
                    document.body.classList.remove('sidebar-open');
                    overlay.classList.remove('active');
                });
            });
        }
    },
    
    /**
     * Save Sidebar State
     * 
     * @param {boolean} isCollapsed - Whether sidebar is collapsed
     */
    saveSidebarState: function(isCollapsed) {
        // Save state using AJAX
        fetch(BASE_URL + 'admin/settings/save_sidebar_state', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'state=' + (isCollapsed ? 'collapsed' : 'expanded')
        })
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                console.error('Failed to save sidebar state');
            }
        })
        .catch(error => {
            console.error('Error saving sidebar state:', error);
        });
    },
    
    /**
     * Initialize Attendance QR Code Generator
     */
    initAttendanceQR: function() {
        const qrContainer = document.getElementById('qrCodeContainer');
        const randomCodeDisplay = document.getElementById('randomCodeDisplay');
        const generateQrBtn = document.getElementById('generateQrBtn');
        const sessionIdField = document.getElementById('session_id');
        const countdownDisplay = document.getElementById('countdown');
        
        if (qrContainer && generateQrBtn && sessionIdField) {
            let countdownInterval;
            
            // Function to update countdown
            const updateCountdown = function(expiresAt) {
                if (!countdownDisplay) return;
                
                const now = new Date().getTime();
                const expireTime = new Date(expiresAt).getTime();
                const timeLeft = Math.max(0, Math.floor((expireTime - now) / 1000));
                
                countdownDisplay.textContent = timeLeft;
                
                if (timeLeft <= 0) {
                    clearInterval(countdownInterval);
                    
                    // Auto-generate new QR code when countdown reaches zero
                    if (generateQrBtn) {
                        setTimeout(function() {
                            generateQrBtn.click();
                        }, 1000);
                    }
                }
            };
            
            // Function to generate QR code
            const generateQrCode = function() {
                const sessionId = sessionIdField.value;
                
                if (!sessionId) {
                    showToast('error', 'Session ID is required');
                    return;
                }
                
                // Show loading
                qrContainer.innerHTML = '<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div><p class="mt-2">Generating QR Code...</p></div>';
                
                if (randomCodeDisplay) {
                    randomCodeDisplay.innerHTML = '<div class="spinner-border spinner-border-sm text-primary" role="status"><span class="visually-hidden">Loading...</span></div>';
                }
                
                // Clear previous interval
                if (countdownInterval) {
                    clearInterval(countdownInterval);
                }
                
                // AJAX request to generate QR code
                fetch(BASE_URL + 'admin/attendance/generate_qr/' + sessionId, {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update QR code
                        qrContainer.innerHTML = '<img src="' + data.qr_code_image + '" class="img-fluid qr-image" alt="QR Code">';
                        
                        // Update random code
                        if (randomCodeDisplay) {
                            randomCodeDisplay.innerHTML = data.random_code;
                        }
                        
                        // Start countdown
                        if (countdownDisplay) {
                            updateCountdown(data.expires_at);
                            countdownInterval = setInterval(function() {
                                updateCountdown(data.expires_at);
                            }, 1000);
                        }
                        
                        // Notify success
                        showToast('success', 'QR code generated successfully');
                    } else {
                        qrContainer.innerHTML = '<div class="text-center text-danger"><i class="fas fa-exclamation-circle fa-3x mb-3"></i><p>Failed to generate QR code</p></div>';
                        
                        if (randomCodeDisplay) {
                            randomCodeDisplay.innerHTML = '------';
                        }
                        
                        // Notify error
                        showToast('error', data.message || 'Failed to generate QR code');
                    }
                })
                .catch(error => {
                    console.error('Error generating QR code:', error);
                    qrContainer.innerHTML = '<div class="text-center text-danger"><i class="fas fa-exclamation-circle fa-3x mb-3"></i><p>Error generating QR code</p></div>';
                    
                    if (randomCodeDisplay) {
                        randomCodeDisplay.innerHTML = '------';
                    }
                    
                    // Notify error
                    showToast('error', 'Error generating QR code');
                });
            };
            
            // Register event listener
            generateQrBtn.addEventListener('click', generateQrCode);
            
            // Auto-generate QR code on page load if session is active
            if (qrContainer.dataset.autoGenerate === 'true') {
                generateQrCode();
            }
        }
        
        // Record attendance by NIM input
        const nimForm = document.getElementById('nimAttendanceForm');
        if (nimForm) {
            nimForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const nimInput = document.getElementById('nim');
                const sessionId = document.getElementById('session_id').value;
                
                if (!nimInput.value.trim()) {
                    showToast('error', 'Please enter a Student ID (NIM)');
                    nimInput.focus();
                    return;
                }
                
                // Submit form normally
                this.submit();
            });
        }
    },
    
    /**
     * Initialize Menu Manager
     */
    initMenuManager: function() {
        // Menu reordering
        const menuSortable = document.getElementById('menuSortable');
        if (menuSortable && typeof Sortable !== 'undefined') {
            new Sortable(menuSortable, {
                animation: 150,
                handle: '.drag-handle',
                onEnd: function(evt) {
                    const menuIds = [];
                    const positions = [];
                    
                    // Get all menu items
                    const menuItems = menuSortable.querySelectorAll('.menu-item');
                    menuItems.forEach((item, index) => {
                        menuIds.push(item.dataset.menuId);
                        positions.push(index + 1);
                    });
                    
                    // Save new order
                    fetch(BASE_URL + 'admin/menu/reorder', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: 'menu_ids=' + JSON.stringify(menuIds) + '&positions=' + JSON.stringify(positions)
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            showToast('success', data.message);
                        } else {
                            showToast('error', data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error saving menu order:', error);
                        showToast('error', 'Error saving menu order');
                    });
                }
            });
        }
        
        // Icon selector
        const iconSelector = document.getElementById('iconSelector');
        const iconInput = document.getElementById('icon');
        const iconPreview = document.getElementById('iconPreview');
        
        if (iconSelector && iconInput) {
            const icons = iconSelector.querySelectorAll('.icon-item');
            
            icons.forEach(icon => {
                icon.addEventListener('click', function() {
                    // Remove selected class from all icons
                    icons.forEach(i => i.classList.remove('selected'));
                    
                    // Add selected class to clicked icon
                    this.classList.add('selected');
                    
                    // Get icon class
                    const iconClass = this.dataset.icon;
                    
                    // Set input value
                    iconInput.value = iconClass;
                    
                    // Update preview
                    if (iconPreview) {
                        iconPreview.className = 'fas ' + iconClass;
                    }
                });
            });
        }
    }
};

// Initialize Admin when document is ready
document.addEventListener('DOMContentLoaded', function() {
    Admin.init();
});