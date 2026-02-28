/**
 * AttendanceBaseComponent.js
 * Base component class for Attendance System
 * Provides common functionality for all attendance components
 */

class AttendanceBaseComponent {
    /**
     * Initialize the base component
     * @param {Object} options - Configuration options
     */
    constructor(options = {}) {
        // Configuration
        this.config = {
            debug: AttendanceConfig.isDebugMode(),
            socketManager: window.socketManager,
            eventManager: window.attendanceEventManager,
            ...options
        };
        
        // Component state
        this.state = {
            initialized: false,
            isLoading: false,
            scheduleActive: true,
            lastError: null,
            connectionStatus: this.config.socketManager ? 
                this.config.socketManager.isConnected() ? 'connected' : 'disconnected' : 
                'unavailable'
        };
        
        // Bind methods to this instance
        this._bindMethods();
        
        // Initialize event manager if available
        this._initializeEventManager();
    }
    
    /**
     * Bind component methods to this instance
     * @protected
     */
    _bindMethods() {
        // Bind common methods that need 'this' context
        this.initialize = this.initialize.bind(this);
        this.handleScheduleEnd = this.handleScheduleEnd.bind(this);
        this.log = this.log.bind(this);
        this.showElement = this.showElement.bind(this);
        this.hideElement = this.hideElement.bind(this);
    }
    
    /**
     * Initialize the event manager
     * @protected
     */
    _initializeEventManager() {
        if (this.config.eventManager) {
            // Listen for schedule state changes
            this.config.eventManager.onScheduleEnded(data => {
                this.log('Schedule ended event received', 'info', data);
                this.handleScheduleEnd(data.reason || 'Schedule has ended');
            });
            
            this.config.eventManager.onScheduleStatusChanged(data => {
                this.log('Schedule status changed event received', 'info', data);
                if (data.status === 'deactivated' || data.status === 'deleted') {
                    this.handleScheduleEnd(data.message || `Schedule ${data.status}`);
                }
            });
            
            this.config.eventManager.onScheduleStateChanged(data => {
                this.log('Schedule state changed event received', 'info', data);
                if (!data.active) {
                    this.handleScheduleEnd(data.message || 'Schedule is no longer active');
                }
            });
            
            // Listen for connection status changes
            this.config.eventManager.onConnectionStatusChanged(data => {
                this.state.connectionStatus = data.status;
                this.log(`Connection status changed to: ${data.status}`, 'info');
            });
        } else if (this.config.socketManager) {
            // Fallback to direct socket manager
            this.config.socketManager.on('connect', () => {
                this.state.connectionStatus = 'connected';
                this.log('Socket connected', 'info');
            });
            
            this.config.socketManager.on('disconnect', () => {
                this.state.connectionStatus = 'disconnected';
                this.log('Socket disconnected', 'info');
            });
            
            this.config.socketManager.on('connect_error', (error) => {
                this.state.connectionStatus = 'error';
                this.log(`Socket connection error: ${error.message}`, 'error');
            });
            
            // Listen for schedule events
            this.config.socketManager.on('schedule-ended', data => {
                this.log('Schedule ended event received', 'info', data);
                this.handleScheduleEnd(data.reason || 'Schedule has ended');
            });
            
            this.config.socketManager.on('schedule-status-changed', data => {
                this.log('Schedule status changed event received', 'info', data);
                if (data.status === 'deactivated' || data.status === 'deleted') {
                    this.handleScheduleEnd(data.message || `Schedule ${data.status}`);
                }
            });
        }
    }
    
    /**
     * Initialize the component - must be implemented by subclasses
     */
    initialize() {
        this.state.initialized = true;
        this.log('Base component initialized');
    }
    
    /**
     * Handle schedule end event
     * @param {string} reason - Reason for schedule ending
     */
    handleScheduleEnd(reason) {
        this.state.scheduleActive = false;
        this.log(`Schedule ended: ${reason}`, 'warn');
        
        // Show alert with reason if SweetAlert is available
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Schedule Ended',
                html: reason || 'This attendance schedule has ended.',
                icon: 'info',
                confirmButtonText: 'OK'
            });
        }
    }
    
    /**
     * Make an API request with proper error handling
     * @param {string} url - API endpoint URL
     * @param {Object} options - Fetch options
     * @returns {Promise} Promise that resolves with response data
     */
    async makeRequest(url, options = {}) {
        this.state.isLoading = true;
        
        try {
            // Set default headers for AJAX requests
            const defaultOptions = {
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            };
            
            const response = await fetch(url, { ...defaultOptions, ...options });
            
            if (!response.ok) {
                // Try to parse error JSON if available
                try {
                    const errorData = await response.json();
                    throw new Error(errorData.message || `Server error: ${response.status}`);
                } catch (parseError) {
                    throw new Error(`Request failed with status ${response.status}`);
                }
            }
            
            const data = await response.json();
            this.state.isLoading = false;
            return data;
        } catch (error) {
            this.state.isLoading = false;
            this.state.lastError = error.message;
            this.log(`API request error: ${error.message}`, 'error');
            throw error;
        }
    }
    
    /**
     * Show an element
     * @param {HTMLElement} element - Element to show
     */
    showElement(element) {
        if (element) {
            element.classList.remove('d-none');
        }
    }
    
    /**
     * Hide an element
     * @param {HTMLElement} element - Element to hide
     */
    hideElement(element) {
        if (element) {
            element.classList.add('d-none');
        }
    }
    
    /**
     * Log helper method
     * @param {string} message - Message to log
     * @param {string} level - Log level (log, warn, error)
     * @param {*} data - Additional data to log
     */
    log(message, level = 'log', data) {
        if (!this.config.debug) return;
        
        const componentName = this.constructor.name || 'BaseComponent';
        const prefix = `[${componentName}]`;
        
        AttendanceUtils.log(message, level, prefix, this.config.debug, data);
    }
    
    /**
     * Clean up resources
     * This method should be called when the component is no longer needed
     */
    destroy() {
        // Remove event listeners
        if (this.config.eventManager) {
            // No specific cleanup needed for event manager as it uses callbacks
        }
        
        if (this.config.socketManager) {
            // Remove all event listeners registered by this component
            this.config.socketManager.off('connect');
            this.config.socketManager.off('disconnect');
            this.config.socketManager.off('connect_error');
            this.config.socketManager.off('schedule-ended');
            this.config.socketManager.off('schedule-status-changed');
        }
        
        this.log('Component destroyed');
    }
}

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = AttendanceBaseComponent;
} else {
    window.AttendanceBaseComponent = AttendanceBaseComponent; // Expose to global scope
}