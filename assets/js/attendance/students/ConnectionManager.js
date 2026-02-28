/**
 * ConnectionManager.js
 * Singleton class to manage all real-time connections
 * Prevents multiple connection instances and implements proper connection lifecycle
 */

class ConnectionManager {
    /**
     * Initialize the connection manager
     * Private constructor - use getInstance() instead
     */
    constructor() {
        // Check if an instance already exists
        if (ConnectionManager._instance) {
            throw new Error("ConnectionManager is a singleton. Use ConnectionManager.getInstance() instead.");
        }
        
        // Set instance
        ConnectionManager._instance = this;
        
        // Configuration
        this.config = {
            debug: true,
            socketUrl: this._detectSocketServerUrl(),
            autoReconnect: true,
            reconnectDelay: 2000,
            reconnectAttempts: 5
        };
        
        // Connection state
        this.state = {
            socketManager: null,
            eventManager: null,
            initialized: false,
            connecting: false,
            connected: false,
            role: null,
            scheduleId: null,
            reconnectAttempts: 0,
            reconnectTimer: null
        };
        
        // Callbacks registry
        this.callbacks = {
            onConnect: [],
            onDisconnect: [],
            onError: [],
            onScheduleEvent: [],
            onAttendanceEvent: []
        };
        
        // Bind methods
        this._bindMethods();
        
        // Initialize with a delay to prevent race conditions
        setTimeout(() => this.initialize(), 100);
    }
    
    /**
     * Get the singleton instance
     * @returns {ConnectionManager} The singleton instance
     */
    static getInstance() {
        if (!ConnectionManager._instance) {
            ConnectionManager._instance = new ConnectionManager();
        }
        return ConnectionManager._instance;
    }
    
    /**
     * Bind methods to this instance
     * @private
     */
    _bindMethods() {
        this.initialize = this.initialize.bind(this);
        this.setRole = this.setRole.bind(this);
        this.joinSchedule = this.joinSchedule.bind(this);
        this.leaveSchedule = this.leaveSchedule.bind(this);
        this.recordAttendance = this.recordAttendance.bind(this);
        this.isConnected = this.isConnected.bind(this);
        this.reconnect = this.reconnect.bind(this);
        this.on = this.on.bind(this);
        this._setupEventListeners = this._setupEventListeners.bind(this);
        this._handleScheduleEvent = this._handleScheduleEvent.bind(this);
        this._handleAttendanceEvent = this._handleAttendanceEvent.bind(this);
        this._log = this._log.bind(this);
    }
    
    /**
     * Auto-detect Socket.IO server URL
     * @private
     * @returns {string} Detected URL
     */
    _detectSocketServerUrl() {
        const protocol = window.location.protocol === 'https:' ? 'https:' : 'http:';
        const host = window.location.hostname;
        const port = '3000'; // Socket.IO server port
        return `${protocol}//${host}:${port}`;
    }
    
    /**
     * Initialize the connection manager
     */
    initialize() {
        if (this.state.initialized || this.state.connecting) {
            return;
        }
        
        this._log('Initializing connection manager');
        this.state.connecting = true;
        
        try {
            // Set up SocketManager - reuse existing if available
            if (window.socketManager && !this.state.socketManager) {
                this._log('Using existing SocketManager instance');
                this.state.socketManager = window.socketManager;
                
                // Fix config to prevent multiple connections
                if (this.state.socketManager.socket && this.state.socketManager.socket.connected) {
                    this.state.connected = true;
                    this._log('Found existing socket connection');
                }
            } else if (!window.socketManager) {
                this._log('Creating new SocketManager instance');
                // Create new Socket Manager with consistent configuration
                window.socketManager = new SocketManager({
                    serverUrl: this.config.socketUrl,
                    autoConnect: true,
                    reconnectAttempts: this.config.reconnectAttempts,
                    reconnectDelay: this.config.reconnectDelay,
                    debug: this.config.debug
                });
                this.state.socketManager = window.socketManager;
            }
            
            // Set up EventManager - reuse existing if available
            if (window.attendanceEventManager && !this.state.eventManager) {
                this._log('Using existing AttendanceEventManager instance');
                this.state.eventManager = window.attendanceEventManager;
            } else if (!window.attendanceEventManager) {
                this._log('Creating new AttendanceEventManager instance');
                // Create new Event Manager with our SocketManager
                window.attendanceEventManager = new AttendanceEventManager({
                    socketManager: this.state.socketManager,
                    debug: this.config.debug
                });
                this.state.eventManager = window.attendanceEventManager;
            }
            
            // Set up event listeners
            this._setupEventListeners();
            
            // Mark as initialized
            this.state.initialized = true;
            this.state.connecting = false;
            
            this._log('Connection manager initialized');
            
            // If socket is already connected, trigger connect callback
            if (this.state.socketManager.isConnected()) {
                this.state.connected = true;
                this._executeCallbacks('onConnect', { status: 'connected' });
            }
        } catch (error) {
            this.state.connecting = false;
            this._log(`Initialization error: ${error.message}`, 'error');
            this._executeCallbacks('onError', { error: error.message });
        }
    }
    
    /**
     * Set up event listeners with managers
     * @private
     */
    _setupEventListeners() {
        const socketManager = this.state.socketManager;
        const eventManager = this.state.eventManager;
        
        if (socketManager) {
            // Connection events
            socketManager.on('connect', () => {
                this.state.connected = true;
                this.state.reconnectAttempts = 0;
                this._log('Socket connected');
                this._executeCallbacks('onConnect', { status: 'connected' });
                
                // Rejoin schedule if we have one
                if (this.state.scheduleId) {
                    this.joinSchedule(this.state.scheduleId);
                }
            });
            
            socketManager.on('disconnect', (data) => {
                this.state.connected = false;
                this._log('Socket disconnected');
                this._executeCallbacks('onDisconnect', data);
                
                // Auto-reconnect if enabled
                if (this.config.autoReconnect && !this.state.reconnectTimer) {
                    this.state.reconnectTimer = setTimeout(() => {
                        this.state.reconnectTimer = null;
                        this.reconnect();
                    }, this.config.reconnectDelay);
                }
            });
            
            socketManager.on('connect_error', (data) => {
                this._log(`Socket connection error: ${data.error}`, 'error');
                this._executeCallbacks('onError', data);
            });
            
            socketManager.on('error', (data) => {
                this._log(`Socket error: ${data.error}`, 'error');
                this._executeCallbacks('onError', data);
            });
            
            // Already delegate other events to eventManager
        }
        
        if (eventManager) {
            // Schedule events
            eventManager.onScheduleEnded((data) => {
                this._handleScheduleEvent('scheduleEnded', data);
            });
            
            eventManager.onScheduleStatusChanged((data) => {
                this._handleScheduleEvent('scheduleStatusChanged', data);
            });
            
            eventManager.onScheduleStateChanged((data) => {
                this._handleScheduleEvent('scheduleStateChanged', data);
            });
            
            // Attendance events
            eventManager.onAttendanceRecorded((data) => {
                this._handleAttendanceEvent('attendanceRecorded', data);
            });
            
            eventManager.onNewAttendance((data) => {
                this._handleAttendanceEvent('newAttendance', data);
            });
            
            // Connection events
            eventManager.onConnectionStatusChanged((data) => {
                this.state.connected = data.status === 'connected';
                if (data.status === 'connected') {
                    this._executeCallbacks('onConnect', data);
                } else {
                    this._executeCallbacks('onDisconnect', data);
                }
            });
            
            eventManager.onError((data) => {
                this._executeCallbacks('onError', data);
            });
        }
    }
    
    /**
     * Handle schedule events
     * @private
     * @param {string} eventType - Type of schedule event
     * @param {Object} data - Event data
     */
    _handleScheduleEvent(eventType, data) {
        this._log(`Schedule event (${eventType}) received`, 'info', data);
        this._executeCallbacks('onScheduleEvent', { type: eventType, data });
    }
    
    /**
     * Handle attendance events
     * @private
     * @param {string} eventType - Type of attendance event
     * @param {Object} data - Event data
     */
    _handleAttendanceEvent(eventType, data) {
        this._log(`Attendance event (${eventType}) received`, 'info', data);
        this._executeCallbacks('onAttendanceEvent', { type: eventType, data });
    }
    
    /**
     * Set the role (teacher or student)
     * @param {string} role - Role name ('teacher' or 'student')
     */
    setRole(role) {
        if (role !== 'teacher' && role !== 'student') {
            this._log(`Invalid role: ${role}. Must be 'teacher' or 'student'`, 'error');
            return;
        }
        
        this.state.role = role;
        this._log(`Role set to: ${role}`);
        
        // Update managers
        if (this.state.eventManager) {
            this.state.eventManager.setRole(role);
        }
    }
    
    /**
     * Join a schedule room
     * @param {string|number} scheduleId - Schedule ID to join
     */
    joinSchedule(scheduleId) {
        if (!scheduleId) {
            this._log('Cannot join schedule: No schedule ID provided', 'error');
            return;
        }
        
        this.state.scheduleId = scheduleId;
        this._log(`Joining schedule: ${scheduleId}`);
        
        // Join with both managers to ensure consistency
        if (this.state.eventManager) {
            this.state.eventManager.joinSchedule(scheduleId);
        }
        
        if (this.state.socketManager && this.state.socketManager.isConnected()) {
            this.state.socketManager.joinSchedule(scheduleId);
        }
    }
    
    /**
     * Leave a schedule room
     * @param {string|number} scheduleId - Schedule ID to leave
     */
    leaveSchedule(scheduleId = null) {
        const id = scheduleId || this.state.scheduleId;
        
        if (!id) {
            this._log('Cannot leave schedule: No schedule ID provided', 'error');
            return;
        }
        
        this._log(`Leaving schedule: ${id}`);
        
        // Leave with both managers
        if (this.state.eventManager) {
            this.state.eventManager.leaveSchedule(id);
        }
        
        if (this.state.socketManager && this.state.socketManager.isConnected()) {
            this.state.socketManager.leaveSchedule(id);
        }
        
        // Clear schedule ID if we're leaving our current schedule
        if (id === this.state.scheduleId) {
            this.state.scheduleId = null;
        }
    }
    
    /**
     * Record attendance
     * @param {Object} data - Attendance data
     * @returns {boolean} Success status
     */
    recordAttendance(data) {
        if (!data || !data.student_id) {
            this._log('Invalid attendance data', 'error');
            return false;
        }
        
        this._log('Recording attendance', 'info', data);
        
        // Ensure consistent schedule_id format
        const attendanceData = {
            ...data,
            schedule_id: data.schedule_id || this.state.scheduleId,
            attendance_time: data.attendance_time || new Date().toISOString()
        };
        
        // Record with event manager
        if (this.state.eventManager) {
            return this.state.eventManager.recordAttendance(attendanceData);
        }
        
        // Fallback to socket manager
        if (this.state.socketManager && this.state.socketManager.isConnected()) {
            return this.state.socketManager.emit('attendance-recorded', attendanceData);
        }
        
        this._log('Cannot record attendance: No connection available', 'error');
        return false;
    }
    
    /**
     * Check if connected
     * @returns {boolean} Connection status
     */
    isConnected() {
        return this.state.connected;
    }
    
    /**
     * Attempt to reconnect
     */
    reconnect() {
        if (this.state.connected) {
            this._log('Already connected, no need to reconnect');
            return;
        }
        
        if (this.state.reconnectAttempts >= this.config.reconnectAttempts) {
            this._log('Maximum reconnection attempts reached', 'warn');
            return;
        }
        
        this.state.reconnectAttempts++;
        this._log(`Reconnecting: Attempt ${this.state.reconnectAttempts}`);
        
        // Try to reconnect using socket manager
        if (this.state.socketManager) {
            this.state.socketManager.reconnect();
        }
    }
    
    /**
     * Register a callback for events
     * @param {string} event - Event name
     * @param {Function} callback - Callback function
     * @returns {ConnectionManager} this for chaining
     */
    on(event, callback) {
        if (typeof callback !== 'function') {
            this._log(`Invalid callback for event: ${event}`, 'error');
            return this;
        }
        
        if (!this.callbacks[event]) {
            this.callbacks[event] = [];
        }
        
        this.callbacks[event].push(callback);
        return this;
    }
    
    /**
     * Execute callbacks for an event
     * @private
     * @param {string} event - Event name
     * @param {Object} data - Event data
     */
    _executeCallbacks(event, data) {
        if (!this.callbacks[event] || !this.callbacks[event].length) {
            return;
        }
        
        this.callbacks[event].forEach(callback => {
            try {
                callback(data);
            } catch (error) {
                this._log(`Error in ${event} callback: ${error.message}`, 'error');
            }
        });
    }
    
    /**
     * Get the socket manager instance
     * @returns {Object} Socket manager
     */
    getSocketManager() {
        return this.state.socketManager;
    }
    
    /**
     * Get the event manager instance
     * @returns {Object} Event manager
     */
    getEventManager() {
        return this.state.eventManager;
    }
    
    /**
     * Log helper
     * @private
     * @param {string} message - Message to log
     * @param {string} level - Log level
     * @param {*} data - Optional data to log
     */
    _log(message, level = 'log', data) {
        if (!this.config.debug) return;
        
        AttendanceUtils.log(message, level, '[ConnectionManager]', true, data);
    }
}

// Initialize static instance property
ConnectionManager._instance = null;

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = ConnectionManager;
} else {
    window.ConnectionManager = ConnectionManager; // Expose to global scope
}