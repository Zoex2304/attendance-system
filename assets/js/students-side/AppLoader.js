/**
 * AppLoader.js
 * Handles application loading states and prevents infinite loading
 * Provides centralized loading, error and content state management
 */

class AppLoader {
    /**
     * Private constructor - use getInstance() instead
     * @param {Object} options - Configuration options
     */
    constructor(options = {}) {
        // Singleton pattern implementation
        if (AppLoader._instance) {
            console.info('[AppLoader] Returning existing instance');
            return AppLoader._instance;
        }
        
        // Store instance
        AppLoader._instance = this;
        
        // Configuration with defaults
        this.config = {
            debug: AttendanceConfig.isDebugMode(),
            defaultTimeout: 15000, // 15 seconds default timeout
            elementClasses: {
                loading: 'd-block',
                hidden: 'd-none',
                error: 'text-danger',
                success: 'text-success'
            },
            views: {},
            ...options
        };
        
        // State
        this.state = {
            activeView: null,
            loadingTimers: {},
            viewStates: new Map(),
            initialized: false
        };
        
        // Bind methods to this instance
        this._bindMethods();
        
        // Initialize
        this.initialize();
        
        // Log initialization
        this.log('AppLoader initialized');
    }
    
    /**
     * Get the singleton instance
     * @param {Object} options - Configuration options (used only for first instantiation)
     * @returns {AppLoader} The singleton instance
     */
    static getInstance(options = {}) {
        if (!AppLoader._instance) {
            return new AppLoader(options);
        }
        return AppLoader._instance;
    }
    
    /**
     * Bind methods to this instance
     * @private
     */
    _bindMethods() {
        this.initialize = this.initialize.bind(this);
        this.registerView = this.registerView.bind(this);
        this.showLoading = this.showLoading.bind(this);
        this.showContent = this.showContent.bind(this);
        this.showError = this.showError.bind(this);
        this.getViewState = this.getViewState.bind(this);
        this._handleTimeout = this._handleTimeout.bind(this);
        this._toggleElement = this._toggleElement.bind(this);
        this.log = this.log.bind(this);
    }
    
    /**
     * Initialize the app loader
     */
    initialize() {
        if (this.state.initialized) return;
        
        // Register default views if DOM elements exist
        this._registerDefaultViews();
        
        this.state.initialized = true;
    }
    
    /**
     * Register default views based on common IDs
     * @private
     */
    _registerDefaultViews() {
        // QR Generator view
        const qrGenerator = {
            loadingElement: document.getElementById('loadingState'),
            contentElement: document.getElementById('activeScheduleInfo'),
            errorElement: document.getElementById('qrErrorContainer'),
            errorMessageElement: document.getElementById('qrErrorMessage'),
            noDataElement: document.getElementById('noActiveScheduleWarning')
        };
        
        // Attendance List view
        const attendanceList = {
            loadingElement: document.querySelector('.attendance-table-container #loading-row'),
            contentElement: document.getElementById('attendanceTableBody'),
            errorElement: document.getElementById('qrErrorContainer')
        };
        
        // Register views if elements exist
        if (qrGenerator.loadingElement && qrGenerator.contentElement) {
            this.registerView('qrGenerator', qrGenerator);
        }
        
        if (attendanceList.loadingElement && attendanceList.contentElement) {
            this.registerView('attendanceList', attendanceList);
        }
    }
    
    /**
     * Register a view for loader management
     * @param {string} viewId - Unique view identifier
     * @param {Object} elements - DOM elements {loadingElement, contentElement, errorElement, etc}
     * @param {Object} options - View options
     * @returns {boolean} Success status
     */
    registerView(viewId, elements, options = {}) {
        if (!viewId) {
            this.log('Cannot register view: Missing viewId', 'error');
            return false;
        }
        
        // Store view configuration
        this.config.views[viewId] = {
            elements,
            timeout: options.timeout || this.config.defaultTimeout,
            onTimeout: options.onTimeout || this._handleTimeout,
            ...options
        };
        
        // Initialize view state
        this.state.viewStates.set(viewId, {
            loading: false,
            error: false,
            errorMessage: null,
            lastUpdated: Date.now()
        });
        
        this.log(`View "${viewId}" registered with loader`);
        return true;
    }
    
    /**
     * Show loading state for a view
     * @param {string} viewId - View to show loading for
     * @param {string} message - Optional loading message
     * @returns {boolean} Success status
     */
    showLoading(viewId, message = 'Loading...') {
        if (!this.config.views[viewId]) {
            this.log(`Cannot show loading: View "${viewId}" not registered`, 'warn');
            return false;
        }
        
        const view = this.config.views[viewId];
        const { loadingElement, contentElement, errorElement, loadingMessageElement } = view.elements;
        
        // Set as active view
        this.state.activeView = viewId;
        
        // Update view state
        this.state.viewStates.set(viewId, {
            ...this.getViewState(viewId),
            loading: true,
            error: false,
            errorMessage: null,
            lastUpdated: Date.now()
        });
        
        // Show loading element
        if (loadingElement) {
            this._toggleElement(loadingElement, true);
        }
        
        // Hide content and error
        if (contentElement) {
            this._toggleElement(contentElement, false);
        }
        
        if (errorElement) {
            this._toggleElement(errorElement, false);
        }
        
        // Update loading message if element exists
        if (loadingMessageElement && message) {
            loadingMessageElement.textContent = message;
        }
        
        // Clear existing timeout
        if (this.state.loadingTimers[viewId]) {
            clearTimeout(this.state.loadingTimers[viewId]);
        }
        
        // Set new timeout
        this.state.loadingTimers[viewId] = setTimeout(() => {
            view.onTimeout.call(this, viewId, 'Loading timed out');
        }, view.timeout);
        
        this.log(`Loading state activated for view "${viewId}"`);
        return true;
    }
    
    /**
     * Show content state for a view
     * @param {string} viewId - View to show content for
     * @returns {boolean} Success status
     */
    showContent(viewId) {
        if (!this.config.views[viewId]) {
            this.log(`Cannot show content: View "${viewId}" not registered`, 'warn');
            return false;
        }
        
        const view = this.config.views[viewId];
        const { loadingElement, contentElement, errorElement, noDataElement } = view.elements;
        
        // Clear timeout
        if (this.state.loadingTimers[viewId]) {
            clearTimeout(this.state.loadingTimers[viewId]);
            delete this.state.loadingTimers[viewId];
        }
        
        // Update view state
        this.state.viewStates.set(viewId, {
            ...this.getViewState(viewId),
            loading: false,
            error: false,
            errorMessage: null,
            lastUpdated: Date.now()
        });
        
        // Hide loading and error elements
        if (loadingElement) {
            this._toggleElement(loadingElement, false);
        }
        
        if (errorElement) {
            this._toggleElement(errorElement, false);
        }
        
        if (noDataElement) {
            this._toggleElement(noDataElement, false);
        }
        
        // Show content element
        if (contentElement) {
            this._toggleElement(contentElement, true);
        }
        
        this.log(`Content state activated for view "${viewId}"`);
        return true;
    }
    
    /**
     * Show empty/no data state for a view
     * @param {string} viewId - View to show empty state for
     * @param {string} message - Optional message to display
     * @returns {boolean} Success status
     */
    showNoData(viewId, message = 'No data available') {
        if (!this.config.views[viewId]) {
            this.log(`Cannot show no data: View "${viewId}" not registered`, 'warn');
            return false;
        }
        
        const view = this.config.views[viewId];
        const { loadingElement, contentElement, errorElement, noDataElement, noDataMessageElement } = view.elements;
        
        // Clear timeout
        if (this.state.loadingTimers[viewId]) {
            clearTimeout(this.state.loadingTimers[viewId]);
            delete this.state.loadingTimers[viewId];
        }
        
        // Update view state
        this.state.viewStates.set(viewId, {
            ...this.getViewState(viewId),
            loading: false,
            error: false,
            errorMessage: null,
            noData: true,
            lastUpdated: Date.now()
        });
        
        // Hide loading, content and error elements
        if (loadingElement) {
            this._toggleElement(loadingElement, false);
        }
        
        if (contentElement) {
            this._toggleElement(contentElement, false);
        }
        
        if (errorElement) {
            this._toggleElement(errorElement, false);
        }
        
        // Show no data element if exists
        if (noDataElement) {
            this._toggleElement(noDataElement, true);
            
            // Update message if element exists
            if (noDataMessageElement && message) {
                noDataMessageElement.textContent = message;
            }
        } else {
            // If no dedicated no-data element, show error with message
            this.showError(viewId, message, 'warning');
        }
        
        this.log(`No data state activated for view "${viewId}"`);
        return true;
    }
    
    /**
     * Show error state for a view
     * @param {string} viewId - View to show error for
     * @param {string} message - Error message
     * @param {string} type - Error type ('error', 'warning', 'info')
     * @returns {boolean} Success status
     */
    showError(viewId, message = 'An error occurred', type = 'error') {
        if (!this.config.views[viewId]) {
            this.log(`Cannot show error: View "${viewId}" not registered`, 'warn');
            return false;
        }
        
        const view = this.config.views[viewId];
        const { loadingElement, contentElement, errorElement, errorMessageElement } = view.elements;
        
        // Clear timeout
        if (this.state.loadingTimers[viewId]) {
            clearTimeout(this.state.loadingTimers[viewId]);
            delete this.state.loadingTimers[viewId];
        }
        
        // Update view state
        this.state.viewStates.set(viewId, {
            ...this.getViewState(viewId),
            loading: false,
            error: true,
            errorMessage: message,
            errorType: type,
            lastUpdated: Date.now()
        });
        
        // Hide loading element
        if (loadingElement) {
            this._toggleElement(loadingElement, false);
        }
        
        // Keep content visible if specified in options
        if (contentElement && !view.keepContentOnError) {
            this._toggleElement(contentElement, false);
        }
        
        // Show error element
        if (errorElement) {
            this._toggleElement(errorElement, true);
            
            // Update error message if element exists
            if (errorMessageElement) {
                errorMessageElement.textContent = message;
            }
            
            // Update error type if element supports it
            if (errorElement.classList) {
                // Remove existing alert classes
                ['alert-danger', 'alert-warning', 'alert-info'].forEach(className => {
                    errorElement.classList.remove(className);
                });
                
                // Add appropriate class based on error type
                switch (type) {
                    case 'warning':
                        errorElement.classList.add('alert-warning');
                        break;
                    case 'info':
                        errorElement.classList.add('alert-info');
                        break;
                    default:
                        errorElement.classList.add('alert-danger');
                }
            }
        } else {
            // Fallback if no error element
            console.error(`[AppLoader] Error in view "${viewId}": ${message}`);
        }
        
        this.log(`Error state activated for view "${viewId}": ${message}`, 'error');
        return true;
    }
    
    /**
     * Get current state of a view
     * @param {string} viewId - View ID
     * @returns {Object} View state object
     */
    getViewState(viewId) {
        return this.state.viewStates.get(viewId) || {
            loading: false,
            error: false,
            errorMessage: null,
            lastUpdated: 0
        };
    }
    
    /**
     * Default timeout handler
     * @private
     * @param {string} viewId - View that timed out
     * @param {string} message - Timeout message
     */
    _handleTimeout(viewId, message = 'Loading took too long') {
        this.showError(viewId, message);
    }
    
    /**
     * Toggle element visibility
     * @private
     * @param {HTMLElement} element - Element to toggle
     * @param {boolean} show - Whether to show or hide
     */
    _toggleElement(element, show) {
        if (!element) return;
        
        if (element.classList) {
            if (show) {
                element.classList.remove(this.config.elementClasses.hidden);
                element.classList.add(this.config.elementClasses.loading);
            } else {
                element.classList.remove(this.config.elementClasses.loading);
                element.classList.add(this.config.elementClasses.hidden);
            }
        } else {
            // Fallback to style display
            element.style.display = show ? '' : 'none';
        }
    }
    
    /**
     * Log helper method
     * @param {string} message - Message to log
     * @param {string} level - Log level (log, info, warn, error)
     * @param {*} data - Additional data to log
     */
    log(message, level = 'log', data) {
        if (!this.config.debug) return;
        
        AttendanceUtils.log(message, level, '[AppLoader]', this.config.debug, data);
    }
}

// Initialize static instance property
AppLoader._instance = null;

// Create global instance
window.appLoader = AppLoader.getInstance();

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = AppLoader;
}