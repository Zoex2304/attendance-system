
// D:\xamp\htdocs\attendance-system\assets\js\common.js
/**
 * Common JavaScript Functions
 * Shared functionality for the entire Attendance System
 */

// Define a namespace for common functions
const AttendanceSystem = (function() {
    'use strict';
    
    /**
     * Toast notification system
     */
    const Toast = {
        /**
         * Show a toast notification
         * 
         * @param {string} type - Notification type: success, error, warning, info
         * @param {string} message - Message to display
         * @param {number} duration - Duration in milliseconds (default: 3000)
         */
        show: function(type, message, duration = 3000) {
            // Check if SweetAlert2 is available
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: type,
                    title: this._getTitle(type),
                    text: message,
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: duration,
                    timerProgressBar: true
                });
            } else {
                // Fallback to alert
                alert(message);
            }
        },
        
        /**
         * Get title based on notification type
         * 
         * @param {string} type - Notification type
         * @returns {string} Title text
         * @private
         */
        _getTitle: function(type) {
            switch (type) {
                case 'success': return 'Success';
                case 'error': return 'Error';
                case 'warning': return 'Warning';
                case 'info': return 'Information';
                default: return 'Notification';
            }
        }
    };
    
    /**
     * Confirmation dialog
     */
    const Confirm = {
        /**
         * Show a confirmation dialog
         * 
         * @param {Object} options - Configuration options
         * @param {string} options.title - Dialog title
         * @param {string} options.message - Dialog message
         * @param {string} options.confirmText - Confirm button text
         * @param {string} options.cancelText - Cancel button text
         * @param {string} options.type - Dialog type: warning, error, info, question
         * @param {Function} options.onConfirm - Callback function when confirmed
         * @param {Function} options.onCancel - Callback function when canceled
         */
        show: function(options) {
            const defaults = {
                title: 'Are you sure?',
                message: 'This action cannot be undone.',
                confirmText: 'Yes, proceed',
                cancelText: 'Cancel',
                type: 'warning',
                onConfirm: null,
                onCancel: null
            };
            
            const config = Object.assign({}, defaults, options);
            
            // Check if SweetAlert2 is available
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: config.title,
                    text: config.message,
                    icon: config.type,
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: config.confirmText,
                    cancelButtonText: config.cancelText
                }).then((result) => {
                    if (result.isConfirmed && typeof config.onConfirm === 'function') {
                        config.onConfirm();
                    } else if (result.dismiss === Swal.DismissReason.cancel && typeof config.onCancel === 'function') {
                        config.onCancel();
                    }
                });
            } else {
                // Fallback to confirm
                if (confirm(config.message) && typeof config.onConfirm === 'function') {
                    config.onConfirm();
                } else if (typeof config.onCancel === 'function') {
                    config.onCancel();
                }
            }
        }
    };
    
    /**
     * Form validation helper
     */
    const FormValidator = {
        /**
         * Initialize form validation for all forms with needs-validation class
         */
        initBootstrapValidation: function() {
            // Fetch all forms with the 'needs-validation' class
            const forms = document.querySelectorAll('.needs-validation');
            
            // Loop over them and prevent submission if invalid
            Array.prototype.slice.call(forms).forEach(function(form) {
                form.addEventListener('submit', function(event) {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    
                    form.classList.add('was-validated');
                }, false);
            });
        }
    };
    
    /**
     * Date and time utilities
     */
    const DateTime = {
        /**
         * Format date as string
         * 
         * @param {Date|string} date - Date to format
         * @param {string} format - Format string (optional)
         * @returns {string} Formatted date
         */
        formatDate: function(date, format = 'long') {
            const dateObj = typeof date === 'string' ? new Date(date) : date;
            
            if (format === 'long') {
                // Long format (e.g., "Monday, January 1, 2023")
                return dateObj.toLocaleDateString(undefined, {
                    weekday: 'long',
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric'
                });
            } else if (format === 'short') {
                // Short format (e.g., "Jan 1, 2023")
                return dateObj.toLocaleDateString(undefined, {
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric'
                });
            } else if (format === 'iso') {
                // ISO format (e.g., "2023-01-01")
                return dateObj.toISOString().split('T')[0];
            }
            
            // Default format
            return dateObj.toLocaleDateString();
        },
        
        /**
         * Format time as string
         * 
         * @param {Date|string} date - Date to format
         * @param {boolean} includeSeconds - Whether to include seconds
         * @returns {string} Formatted time
         */
        formatTime: function(date, includeSeconds = false) {
            const dateObj = typeof date === 'string' ? new Date(date) : date;
            
            const options = {
                hour: '2-digit',
                minute: '2-digit',
                hour12: false
            };
            
            if (includeSeconds) {
                options.second = '2-digit';
            }
            
            return dateObj.toLocaleTimeString(undefined, options);
        },
        
        /**
         * Get current date and time
         * 
         * @returns {Date} Current date and time
         */
        now: function() {
            return new Date();
        },
        
        /**
         * Add days to a date
         * 
         * @param {Date} date - Date to add days to
         * @param {number} days - Number of days to add
         * @returns {Date} New date
         */
        addDays: function(date, days) {
            const result = new Date(date);
            result.setDate(result.getDate() + days);
            return result;
        }
    };
    
    /**
     * AJAX helper functions
     */
    const Ajax = {
        /**
         * Send a GET request
         * 
         * @param {string} url - URL to send request to
         * @param {Object} options - Request options
         * @returns {Promise} Promise resolving to response
         */
        get: function(url, options = {}) {
            return this._fetch(url, 'GET', null, options);
        },
        
        /**
         * Send a POST request
         * 
         * @param {string} url - URL to send request to
         * @param {Object} data - Data to send
         * @param {Object} options - Request options
         * @returns {Promise} Promise resolving to response
         */
        post: function(url, data, options = {}) {
            return this._fetch(url, 'POST', data, options);
        },
        
        /**
         * Send a PUT request
         * 
         * @param {string} url - URL to send request to
         * @param {Object} data - Data to send
         * @param {Object} options - Request options
         * @returns {Promise} Promise resolving to response
         */
        put: function(url, data, options = {}) {
            return this._fetch(url, 'PUT', data, options);
        },
        
        /**
         * Send a DELETE request
         * 
         * @param {string} url - URL to send request to
         * @param {Object} options - Request options
         * @returns {Promise} Promise resolving to response
         */
        delete: function(url, options = {}) {
            return this._fetch(url, 'DELETE', null, options);
        },
        
        /**
         * Send a fetch request
         * 
         * @param {string} url - URL to send request to
         * @param {string} method - HTTP method
         * @param {Object} data - Data to send
         * @param {Object} options - Request options
         * @returns {Promise} Promise resolving to response
         * @private
         */
        _fetch: function(url, method, data, options = {}) {
            const csrfToken = this._getCsrfToken();
            const isFormData = data instanceof FormData;
            
            const fetchOptions = {
                method: method,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    ...options.headers
                },
                ...options
            };
            
            // Add CSRF token
            if (csrfToken) {
                if (isFormData) {
                    if (data) {
                        data.append(csrfToken.name, csrfToken.hash);
                    } else {
                        data = new FormData();
                        data.append(csrfToken.name, csrfToken.hash);
                    }
                } else if (data) {
                    data[csrfToken.name] = csrfToken.hash;
                }
            }
            
            // Add data to request
            if (data) {
                if (isFormData) {
                    fetchOptions.body = data;
                } else {
                    fetchOptions.headers['Content-Type'] = 'application/x-www-form-urlencoded';
                    fetchOptions.body = this._objectToFormData(data);
                }
            }
            
            return fetch(url, fetchOptions)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    
                    const contentType = response.headers.get('content-type');
                    if (contentType && contentType.includes('application/json')) {
                        return response.json();
                    }
                    
                    return response.text();
                })
                .catch(error => {
                    console.error('Fetch error:', error);
                    throw error;
                });
        },
        
        /**
         * Convert object to URL encoded form data
         * 
         * @param {Object} obj - Object to convert
         * @returns {string} URL encoded form data
         * @private
         */
        _objectToFormData: function(obj) {
            return Object.keys(obj)
                .map(key => encodeURIComponent(key) + '=' + encodeURIComponent(obj[key]))
                .join('&');
        },
        
        /**
         * Get CSRF token from meta tags
         * 
         * @returns {Object|null} CSRF token object or null if not found
         * @private
         */
        _getCsrfToken: function() {
            const nameElement = document.querySelector('meta[name="csrf_token_name"]');
            const hashElement = document.querySelector('meta[name="csrf_token_hash"]');
            
            if (nameElement && hashElement) {
                return {
                    name: nameElement.getAttribute('content'),
                    hash: hashElement.getAttribute('content')
                };
            }
            
            return null;
        }
    };
    
    /**
     * Theme helper functions
     */
    const Theme = {
        /**
         * Set theme for the application
         * 
         * @param {string} theme - Theme name (light, dark, system)
         */
        set: function(theme) {
            // Store theme preference in localStorage
            localStorage.setItem('theme', theme);
            
            // Update body class
            this._updateBodyClass(theme);
        },
        
        /**
         * Get current theme
         * 
         * @returns {string} Current theme
         */
        get: function() {
            return localStorage.getItem('theme') || 'light';
        },
        
        /**
         * Update body class based on theme
         * 
         * @param {string} theme - Theme name
         * @private
         */
        _updateBodyClass: function(theme) {
            const body = document.body;
            
            // Remove existing theme classes
            body.classList.remove('theme-light', 'theme-dark');
            
            // Add new theme class
            if (theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                body.classList.add('theme-dark');
            } else {
                body.classList.add('theme-light');
            }
        }
    };
    
    /**
     * Initialize common functionality
     */
    function init() {
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize form validation
            FormValidator.initBootstrapValidation();
            
            // Initialize global event listeners
            _initGlobalEvents();
        });
    }
    
    /**
     * Initialize global event listeners
     * 
     * @private
     */
    function _initGlobalEvents() {
        // Add global event listeners if needed
    }
    
    // Public API
    return {
        init: init,
        Toast: Toast,
        Confirm: Confirm,
        FormValidator: FormValidator,
        DateTime: DateTime,
        Ajax: Ajax,
        Theme: Theme
    };
})();

// Initialize the common functionality
AttendanceSystem.init();

// Make toast functions globally available for backward compatibility
window.showToast = function(type, message, duration) {
    AttendanceSystem.Toast.show(type, message, duration);
};

window.confirmAction = function(title, message, callback) {
    AttendanceSystem.Confirm.show({
        title: title,
        message: message,
        onConfirm: callback
    });
};