/**
 * Enhanced SocketManager - Core websocket connection manager
 * Updated to work with course_schedules instead of attendance_sessions
 */
class SocketManager {
    /**
     * Initialize the Socket Manager
     * @param {Object} options - Configuration options
     */
    constructor(options = {}) {
        // Default configuration
        this.config = {
            // Auto-detect the Socket.IO server URL based on current protocol/host
            serverUrl: this._detectSocketServerUrl(),
            autoConnect: true,
            reconnectAttempts: 5,
            reconnectDelay: 2000,
            debug: false,
            logLevel: 'info', // 'debug', 'info', 'warn', 'error', 'none'
            roomPrefix: 'schedule-', // Changed from 'session-' to 'schedule-'
            scheduleId: null, // Changed from sessionId
            ...options
        };
        // State
        this.socket = null;
        this.connected = false;
        this.eventHandlers = {};
        this.commandQueue = [];
        this.reconnectAttempts = 0;
        this.reconnectTimer = null;
        this.hasJoinedSchedule = false; // Changed from hasJoinedSession
        // Initialize socket connection
        if (this.config.autoConnect) {
            this.initialize();
        }
    }

    /**
     * Auto-detect Socket.IO server URL based on current protocol and host
     * @private
     * @returns {string} Detected Socket.IO server URL
     */
    _detectSocketServerUrl() {
        // Check if we're in a browser environment
        if (typeof window === 'undefined') {
            return 'https://autovoid.cyou';
        }
        // Use cloudflared tunnel URL for Socket.IO connection
        // This ensures Socket.IO works properly with tunnel forwarding
        return 'https://autovoid.cyou';
    }

    /**
     * Initialize Socket.IO connection
     * @returns {boolean} Success status
     */
    initialize() {
        try {
            // Check if Socket.IO library is loaded
            if (typeof io === 'undefined') {
                this.log('Socket.IO library not loaded. Please include socket.io.min.js', 'error');
                return false;
            }
            // Don't reinitialize if already connected
            if (this.socket && this.connected) {
                this.log('Socket already connected, skipping initialization', 'info');
                return true;
            }
            this.log(`Initializing socket connection to: ${this.config.serverUrl}`, 'info');
            // Socket.IO connection options optimized for tunnel/proxy setups
            const opts = {
                transports: ['websocket', 'polling'],
                reconnection: true,
                reconnectionAttempts: this.config.reconnectAttempts,
                reconnectionDelay: this.config.reconnectDelay,
                timeout: 10000,
                // Important for tunnel/proxy setups
                rejectUnauthorized: false,
                secure: true,
                upgrade: true,
                // Add Origin header for CORS
                extraHeaders: {
                    'Origin': window.location.origin
                }
            };
            // Create socket connection
            this.socket = io(this.config.serverUrl, opts);
            // Setup event listeners
            this._setupEventListeners();
            return true;
        } catch (error) {
            this.log(`Failed to initialize socket: ${error.message}`, 'error');
            // Auto-retry initialization
            if (this.config.autoConnect && !this.reconnectTimer) {
                this.reconnectTimer = setTimeout(() => {
                    this.reconnectTimer = null;
                    this.initialize();
                }, this.config.reconnectDelay);
            }
            return false;
        }
    }

    /**
     * Set up core event listeners for Socket.IO
     * @private
     */
    _setupEventListeners() {
        if (!this.socket) return;

        // Connection events
        this.socket.on('connect', () => {
            this.connected = true;
            this.reconnectAttempts = 0;
            this.log(`Connected to Socket.IO server with ID: ${this.socket.id}`, 'info');
            // Auto-join schedule if schedule ID is provided
            if (this.config.scheduleId && !this.hasJoinedSchedule) {
                this.joinRoom('schedule-' + this.config.scheduleId);
            }
            // Process queued commands
            this._processCommandQueue();
            // Trigger custom connect event
            this._triggerEvent('connect', { socketId: this.socket.id });
        });

        this.socket.on('disconnect', (reason) => {
            this.connected = false;
            this.hasJoinedSchedule = false;
            this.log(`Disconnected from Socket.IO server: ${reason}`, 'warn');
            // Trigger custom disconnect event
            this._triggerEvent('disconnect', { reason });
            // Auto-reconnect
            if (reason !== 'io client disconnect' && !this.reconnectTimer) {
                this.reconnectTimer = setTimeout(() => {
                    this.reconnectTimer = null;
                    this.reconnect();
                }, this.config.reconnectDelay);
            }
        });

        this.socket.on('connect_error', (error) => {
            this.log(`Connection error: ${error.message}`, 'error');
            this._triggerEvent('connect_error', { error: error.message });
            // If we're having connection errors, might be due to incorrect URL
            // Let's try to add a fallback mechanism
            if (this.reconnectAttempts === 2) {
                this.log('Trying alternative connection method...', 'info');
                // If we were using WSS, try regular HTTPS
                if (this.config.serverUrl.startsWith('wss:')) {
                    const newUrl = this.config.serverUrl.replace('wss:', 'https:');
                    this.log(`Attempting connection with: ${newUrl}`, 'info');
                    this.config.serverUrl = newUrl;
                    this.disconnect(true);
                    this.initialize();
                }
            }
        });

        // Attendance events
        this.socket.on('attendance-recorded', (data) => {
            this.log('Attendance recorded event received', 'debug');
            this._triggerEvent('attendance-recorded', data);
        });

        this.socket.on('new-attendance', (data) => {
            this.log('New attendance event received', 'debug');
            this._triggerEvent('new-attendance', data);
        });

        // Schedule events (renamed from Session events)
        this.socket.on('schedule-ended', (data) => {
            this.log(`Schedule ended event received: ${data.schedule_id}`, 'info');
            this._triggerEvent('schedule-ended', data);
        });

        this.socket.on('schedule-status-changed', (data) => {
            this.log(`Schedule status changed: ${data.status}`, 'info');
            this._triggerEvent('schedule-status-changed', data);
        });

        // Setup default error handler
        this.socket.on('error', (error) => {
            this.log(`Socket error: ${error}`, 'error');
            this._triggerEvent('error', { error });
        });

        // Debug: Log all events when in debug mode
        if (this.config.logLevel === 'debug') {
            this.socket.onAny((event, ...args) => {
                if (!['ping', 'pong'].includes(event)) {
                    this.log(`Event received: ${event}`, 'debug', args);
                }
            });
        }
    }

    /**
     * Register event handler
     * @param {string} event - Event name
     * @param {Function} handler - Event handler function
     * @returns {SocketManager} this for chaining
     */
    on(event, handler) {
        if (typeof handler !== 'function') {
            this.log(`Invalid handler for event: ${event}`, 'error');
            return this;
        }
        if (!this.eventHandlers[event]) {
            this.eventHandlers[event] = [];
        }
        this.eventHandlers[event].push(handler);
        this.log(`Registered handler for event: ${event}`, 'debug');
        return this;
    }

    /**
     * Unregister event handler
     * @param {string} event - Event name
     * @param {Function} [handler] - Specific handler to remove (optional)
     * @returns {SocketManager} this for chaining
     */
    off(event, handler) {
        if (!this.eventHandlers[event]) return this;
        if (handler) {
            this.eventHandlers[event] = this.eventHandlers[event].filter(h => h !== handler);
            this.log(`Removed specific handler for event: ${event}`, 'debug');
        } else {
            delete this.eventHandlers[event];
            this.log(`Removed all handlers for event: ${event}`, 'debug');
        }
        return this;
    }

    /**
     * Trigger event and call registered handlers
     * @private
     * @param {string} event - Event name
     * @param {*} data - Event data
     */
    _triggerEvent(event, data) {
        if (!this.eventHandlers[event]) return;
        this.eventHandlers[event].forEach(handler => {
            try {
                handler(data);
            } catch (error) {
                this.log(`Error in ${event} handler: ${error.message}`, 'error');
            }
        });
    }

    /**
     * Join a room
     * @param {string} room - Room name
     * @returns {boolean} Success status
     */
    joinRoom(room) {
        // Queue command if not connected
        if (!this.connected) {
            this.log(`Socket not connected, queueing join for room: ${room}`, 'info');
            this._queueCommand('joinRoom', room);
            return false;
        }
        try {
            this.log(`Joining room: ${room}`, 'info');
            this.socket.emit('join', room);
            // If this is a schedule room, update state
            if (room.startsWith(this.config.roomPrefix)) {
                this.hasJoinedSchedule = true;
                // Extract schedule ID from room name
                const scheduleId = room.replace(this.config.roomPrefix, '');
                this.config.scheduleId = scheduleId;
            }
            return true;
        } catch (error) {
            this.log(`Failed to join room: ${error.message}`, 'error');
            return false;
        }
    }

    /**
     * Alias for joinRoom with specific schedule room prefix
     * @param {string|number} scheduleId - Schedule ID
     * @returns {boolean} Success status
     */
    joinSchedule(scheduleId) {
        if (!scheduleId) {
            this.log('Cannot join schedule: No schedule ID provided', 'error');
            return false;
        }
        this.config.scheduleId = scheduleId;
        const roomName = `${this.config.roomPrefix}${scheduleId}`;
        return this.joinRoom(roomName);
    }

    /**
     * Leave a room
     * @param {string} room - Room name
     * @returns {boolean} Success status
     */
    leaveRoom(room) {
        // Queue command if not connected
        if (!this.connected) {
            this.log(`Socket not connected, queueing leave for room: ${room}`, 'info');
            this._queueCommand('leaveRoom', room);
            return false;
        }
        try {
            this.log(`Leaving room: ${room}`, 'info');
            this.socket.emit('leave', room);
            // If this is a schedule room, update state
            if (room.startsWith(this.config.roomPrefix)) {
                this.hasJoinedSchedule = false;
                // Reset schedule ID if it matches the one we're leaving
                const scheduleId = room.replace(this.config.roomPrefix, '');
                if (this.config.scheduleId === scheduleId) {
                    this.config.scheduleId = null;
                }
            }
            return true;
        } catch (error) {
            this.log(`Failed to leave room: ${error.message}`, 'error');
            return false;
        }
    }

    /**
     * Alias for leaveRoom with specific schedule room prefix
     * @param {string|number} scheduleId - Schedule ID
     * @returns {boolean} Success status
     */
    leaveSchedule(scheduleId) {
        if (!scheduleId) {
            this.log('Cannot leave schedule: No schedule ID provided', 'error');
            return false;
        }
        const roomName = `${this.config.roomPrefix}${scheduleId}`;
        return this.leaveRoom(roomName);
    }

    /**
     * Emit an event to the server
     * @param {string} event - Event name
     * @param {*} data - Event data
     * @returns {boolean} Success status
     */
    emit(event, data) {
        // Queue command if not connected
        if (!this.connected) {
            this.log(`Socket not connected, queueing emit for event: ${event}`, 'info');
            this._queueCommand('emit', { event, data });
            return false;
        }
        try {
            this.log(`Emitting event: ${event}`, 'debug', data);
            this.socket.emit(event, data);
            return true;
        } catch (error) {
            this.log(`Failed to emit event: ${error.message}`, 'error');
            return false;
        }
    }

    /**
     * Queue a command to execute after connection
     * @private
     * @param {string} command - Command name
     * @param {*} args - Command arguments
     */
    _queueCommand(command, args) {
        this.commandQueue.push({ command, args });
        this.log(`Command queued: ${command}`, 'debug', args);
        // Process immediately if connected
        if (this.connected) {
            this._processCommandQueue();
        }
    }

    /**
     * Process queued commands
     * @private
     */
    _processCommandQueue() {
        if (!this.connected || this.commandQueue.length === 0) return;
        this.log(`Processing command queue, items: ${this.commandQueue.length}`, 'debug');
        // Process all queued commands
        while (this.commandQueue.length > 0) {
            const { command, args } = this.commandQueue.shift();
            switch (command) {
                case 'joinRoom':
                    this.joinRoom(args);
                    break;
                case 'joinSchedule':
                    this.joinSchedule(args);
                    break;
                case 'leaveRoom':
                    this.leaveRoom(args);
                    break;
                case 'leaveSchedule':
                    this.leaveSchedule(args);
                    break;
                case 'emit':
                    this.emit(args.event, args.data);
                    break;
                default:
                    this.log(`Unknown command in queue: ${command}`, 'warn');
            }
        }
    }

    /**
     * Manually reconnect to the server
     * @returns {boolean} Success status
     */
    reconnect() {
        if (this.reconnectAttempts >= this.config.reconnectAttempts) {
            this.log('Maximum reconnect attempts reached', 'warn');
            return false;
        }
        this.reconnectAttempts++;
        this.log(`Reconnecting: Attempt ${this.reconnectAttempts}`, 'info');
        try {
            if (this.socket) {
                this.socket.connect();
            } else {
                this.initialize();
            }
            return true;
        } catch (error) {
            this.log(`Reconnection failed: ${error.message}`, 'error');
            return false;
        }
    }

    /**
     * Disconnect from the server
     * @param {boolean} silent - Don't log if true
     */
    disconnect(silent = false) {
        if (this.socket) {
            if (!silent) {
                this.log('Manually disconnecting from Socket.IO server', 'info');
            }
            this.socket.disconnect();
        }
        this.connected = false;
        this.hasJoinedSchedule = false;
        // Clear any reconnect timers
        if (this.reconnectTimer) {
            clearTimeout(this.reconnectTimer);
            this.reconnectTimer = null;
        }
    }

    /**
     * Get connection status
     * @returns {boolean} Connection status
     */
    isConnected() {
        return this.connected;
    }

    /**
     * Get socket ID
     * @returns {string|null} Socket ID or null if not connected
     */
    getSocketId() {
        return this.socket && this.connected ? this.socket.id : null;
    }

    /**
     * Get current schedule ID
     * @returns {string|number|null} Current schedule ID or null
     */
    getScheduleId() {
        return this.config.scheduleId;
    }

    /**
     * Set a different server URL
     * @param {string} url - New Socket.IO server URL
     */
    setServerUrl(url) {
        if (!url) return;
        this.config.serverUrl = url;
        this.log(`Server URL changed to: ${url}`, 'info');
        // Reconnect with new URL if currently connected
        if (this.connected) {
            this.disconnect();
            this.initialize();
        }
    }

    /**
     * Log helper with configurable log level
     * @private
     * @param {string} message - Message to log
     * @param {string} level - Log level
     * @param {*} [data] - Optional data to log
     */
    log(message, level = 'info', data) {
        const levels = {
            debug: 0,
            info: 1,
            warn: 2,
            error: 3,
            none: 4
        };
        // Skip logging if level is too low
        if (levels[level] < levels[this.config.logLevel]) {
            return;
        }
        const prefix = `[Socket.IO Manager][${level.toUpperCase()}]`;
        switch (level) {
            case 'debug':
                data ? console.debug(prefix, message, data) : console.debug(prefix, message);
                break;
            case 'info':
                data ? console.info(prefix, message, data) : console.info(prefix, message);
                break;
            case 'warn':
                data ? console.warn(prefix, message, data) : console.warn(prefix, message);
                break;
            case 'error':
                data ? console.error(prefix, message, data) : console.error(prefix, message);
                break;
        }
    }
}

// Create a global instance for use across the application
window.socketManager = window.socketManager || new SocketManager({
    // Detect protocol and hostname automatically
    serverUrl: (() => {
        const protocol = window.location.protocol === 'https:' ? 'https:' : 'http:';
        const host = window.location.hostname;
        const port = '3000'; 
        return `${protocol}//${host}:${port}`;
    })(),
    debug: true,
    logLevel: 'info'
});

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = SocketManager;
}