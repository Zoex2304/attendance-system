/**
 * BaseComponent.js
 * Base class for all attendance components
 * Provides common functionality and standardized interface
 */

class BaseComponent {
    /**
     * Initialize the base component
     * @param {Object} options - Configuration options
     */
    constructor(options = {}) {
        // Configuration
        this.config = {
            debug: AttendanceConfig.isDebugMode(),
            socketManager: window.socketManager || SocketManager.getInstance(),
            eventManager: window.attendanceEventManager || AttendanceEventManager.getInstance(),
            apiService: window.attendanceApiService || AttendanceApiService.getInstance(),
            appLoader: window.appLoader || AppLoader.getInstance(),
            componentId: this.constructor.name || 'BaseComponent',
            ...options
        };
        
        // Component state
        this.state = {
            initialized: false,
            isLoading: false,
            scheduleActive: true,
            lastError: null,
            connectionStatus: this._getConnectionStatus(),
            scheduleId: null
        };
        
        // Event handlers registry
        this.eventHandlers = {};
        
        // Bind methods to this instance
        this._bindMethods();
        
        // Service event subscriptions
        this._subscribed = false;
    }
    
    /**
     * Bind component methods to this instance
     * @protected
     */
    _bindMethods() {
        // Bind lifecycle methods
        this.initialize = this.initialize.bind(this);
        this.handleScheduleEnd = this.handleScheduleEnd.bind(this);
        this.destroy = this.destroy.bind(this);
        
        // Bind utility methods
        this.log = this.log.bind(this);
        this.showElement = this.showElement.bind(this);
        this.hideElement = this.hideElement.bind(this);
        this.handleEvent = this.handleEvent.bind(this);
        this.registerEventHandler = this.registerEventHandler.bind(this);
        this.unregisterEventHandler = this.unregisterEventHandler.bind(this);
        this.throttle = this.throttle.bind(this);
        this.debounce = this.debounce.bind(this);
        this.makeRequest = this.makeRequest.bind(this);
        
        // Bind event subscribers
        this._subscribeToEvents = this._subscribeToEvents.bind(this);
        this._unsubscribeFromEvents = this._unsubscribeFromEvents.bind(this);
    }
    
    /**
     * Initialize the component - must be implemented by subclasses
     */
    initialize() {
        if (this.state.initialized) {
            this.log('Component already initialized');
            return;
        }
        
        // Subscribe to event manager events
        this._subscribeToEvents();
        
        // Mark as initialized
        this.state.initialized = true;
        this.log('Component initialized');
    }
    
    /**
     * Subscribe to event manager events
     * @protected
     */
    _subscribeToEvents() {
        if (this._subscribed) return;
        
        const eventManager = this.config.eventManager;
        if (eventManager) {
            // Register component with event manager
            eventManager.registerComponent(this, this.config.componentId);
            
            // Listen for direct connection status changes
            const socketManager = this.config.socketManager;
            if (socketManager) {
                socketManager.on('connect', () => {
                    this.state.connectionStatus = 'connected';
                    this._handleConnectionStatusChanged('connected');
                });
                
                socketManager.on('disconnect', () => {
                    this.state.connectionStatus = 'disconnected';
                    this._handleConnectionStatusChanged('disconnected');
                });
                
                socketManager.on('connect_error', (error) => {
                    this.state.connectionStatus = 'error';
                    this._handleConnectionStatusChanged('error', error.message);
                });
            }
            
            this._subscribed = true;
            this.log('Subscribed to event manager events');
        }
    }
    
    /**
     * Unsubscribe from event manager events
     * @protected
     */
    _unsubscribeFromEvents() {
        if (!this._subscribed) return;
        
        const eventManager = this.config.eventManager;
        if (eventManager) {
            // Unregister component from event manager
            eventManager.unregisterComponent(this.config.componentId);
            
            // Unregister socket events
            const socketManager = this.config.socketManager;
            if (socketManager) {
                socketManager.off('connect');
                socketManager.off('disconnect');
                socketManager.off('connect_error');
            }
            
            this._subscribed = false;
            this.log('Unsubscribed from event manager events');
        }
    }
    
    /**
     * Handle events from AttendanceEventManager
     * @param {string} eventType - Event type
     * @param {Object} eventData - Event data
     */
    handleEvent(eventType, eventData) {
        this.log(`Event received: ${eventType}`, 'debug', eventData);
        
        // Handle specific event types
        switch (eventType) {
            case 'scheduleEnded':
                this.handleScheduleEnd(eventData.reason || 'Schedule has ended');
                break;
                
            case 'scheduleStatusChanged':
                if (eventData.status === 'deactivated' || eventData.status === 'deleted') {
                    this.handleScheduleEnd(eventData.message || `Schedule ${eventData.status}`);
                }
                break;
                
            case 'scheduleStateChanged':
                if (!eventData.active) {
                    this.handleScheduleEnd(eventData.message || 'Schedule is no longer active');
                }
                break;
                
            case 'connectionStatusChanged':
                this._handleConnectionStatusChanged(eventData.status, eventData.message);
                break;
        }
        
        // Execute custom event handlers
        if (this.eventHandlers[eventType]) {
            this.eventHandlers[eventType].forEach(handler => {
                try {
                    handler(eventData);
                } catch (error) {
                    this.log(`Error in event handler for ${eventType}: ${error.message}`, 'error');
                }
            });
        }
    }
    
    /**
     * Register a custom event handler
     * @param {string} eventType - Event type
     * @param {Function} handler - Event handler function
     */
    registerEventHandler(eventType, handler) {
        if (typeof handler !== 'function') {
            this.log(`Invalid handler for event ${eventType}`, 'error');
            return;
        }
        
        if (!this.eventHandlers[eventType]) {
            this.eventHandlers[eventType] = [];
        }
        
        this.eventHandlers[eventType].push(handler);
        this.log(`Registered handler for ${eventType} event`);
    }
    
    /**
     * Unregister a custom event handler
     * @param {string} eventType - Event type
     * @param {Function} handler - Event handler to remove
     */
    unregisterEventHandler(eventType, handler) {
        if (!this.eventHandlers[eventType]) return;
        
        if (handler) {
            this.eventHandlers[eventType] = this.eventHandlers[eventType].filter(h => h !== handler);
        } else {
            delete this.eventHandlers[eventType];
        }
        
        this.log(`Unregistered handler(s) for ${eventType} event`);
    }
    
    /**
     * Handle connection status change
     * @protected
     * @param {string} status - Connection status
     * @param {string} message - Optional status message
     */
    _handleConnectionStatusChanged(status, message) {
        this.state.connectionStatus = status;
        this.log(`Connection status changed to: ${status}`, status === 'error' ? 'error' : 'info');
        
        // Subclasses can override this method to handle connection status changes
    }
    
    /**
     * Get current connection status
     * @protected
     * @returns {string} Connection status
     */
    _getConnectionStatus() {
        if (this.config.socketManager) {
            return this.config.socketManager.isConnected() ? 'connected' : 'disconnected';
        } else if (this.config.eventManager) {
            return this.config.eventManager.getConnectionStatus();
        }
        
        return 'unavailable';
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
        
        // Subclasses should override this method to handle schedule end
    }
    
    /**
     * Create a throttled function that only executes once within the timeout period
     * @param {Function} func - Function to throttle
     * @param {number} limit - Throttle timeout in milliseconds
     * @returns {Function} Throttled function
     */
    throttle(func, limit) {
        let inThrottle;
        return function (...args) {
            const context = this;
            if (!inThrottle) {
                func.apply(context, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    }
    
    /**
     * Create a debounced function that only executes after waiting period
     * @param {Function} func - Function to debounce
     * @param {number} wait - Wait time in milliseconds
     * @returns {Function} Debounced function
     */
    debounce(func, wait) {
        let timeout;
        return function (...args) {
            const context = this;
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(context, args), wait);
        };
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
            // Use API service if available
            if (this.config.apiService) {
                if (options.method === 'GET') {
                    const result = await this.config.apiService.get(url, options.params || {});
                    this.state.isLoading = false;
                    return result;
                } else {
                    const result = await this.config.apiService.post(url, options.body || {});
                    this.state.isLoading = false;
                    return result;
                }
            }
            
            // Fallback to direct fetch if API service not available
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
        
        const componentName = this.config.componentId;
        AttendanceUtils.log(message, level, `[${componentName}]`, this.config.debug, data);
    }
    
    /**
     * Clean up resources
     * This method should be called when the component is no longer needed
     */
    destroy() {
        // Unsubscribe from events
        this._unsubscribeFromEvents();
        
        // Clear any timeouts or intervals
        // (Subclasses should override to clean up their own resources)
        
        this.log('Component destroyed');
    }
}

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = BaseComponent;
} else {
    window.BaseComponent = BaseComponent; // Expose to global scope
}