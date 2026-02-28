/**
 * SocketManager.js
 * Enhanced singleton Socket.IO manager for the Attendance System
 * Manages all socket connections and provides a unified interface for real-time communication
 */

class SocketManager {
    /**
     * Private constructor - use getInstance() instead
     * @param {Object} options - Configuration options
     */
    constructor(options = {}) {
        // Singleton pattern implementation
        if (SocketManager._instance) {
            console.info('[SocketManager] Returning existing instance');
            return SocketManager._instance;
        }

        // Store instance
        SocketManager._instance = this;

        // Configuration with defaults
        this.config = {
            // [MODIFIKASI] URL Server diubah menjadi statis menunjuk ke alamat ngrok.
            // Ini memastikan klien selalu terhubung ke server yang benar, terlepas dari bagaimana
            // halaman web diakses. Ganti URL ini jika alamat ngrok Anda berubah.
            serverUrl: 'https://autovoid.cyou',
            autoConnect: true,
            reconnectAttempts: 5,
            reconnectDelay: 2000,
            debug: AttendanceConfig.isDebugMode(),
            logLevel: 'info', // 'debug', 'info', 'warn', 'error', 'none'
            roomPrefix: 'schedule-',
            scheduleId: null,
            ...options
        };

        // Socket state
        this.state = {
            socket: null,
            connected: false,
            eventHandlers: {},
            commandQueue: [],
            reconnectAttempts: 0,
            reconnectTimer: null,
            hasJoinedSchedule: false,
            connectionError: null
        };

        // Bind methods to this instance
        this._bindMethods();

        // Initialize socket connection if auto-connect is enabled
        if (this.config.autoConnect) {
            this.initialize();
        }
    }

    /**
     * Get the singleton instance
     * @param {Object} options - Configuration options (used only for first instantiation)
     * @returns {SocketManager} The singleton instance
     */
    static getInstance(options = {}) {
        if (!SocketManager._instance) {
            return new SocketManager(options);
        }
        return SocketManager._instance;
    }

    /**
     * Bind methods to this instance
     * @private
     */
    _bindMethods() {
        this.initialize = this.initialize.bind(this);
        this.on = this.on.bind(this);
        this.off = this.off.bind(this);
        this.emit = this.emit.bind(this);
        this.joinRoom = this.joinRoom.bind(this);
        this.leaveRoom = this.leaveRoom.bind(this);
        this.joinSchedule = this.joinSchedule.bind(this);
        this.leaveSchedule = this.leaveSchedule.bind(this);
        this.reconnect = this.reconnect.bind(this);
        this.disconnect = this.disconnect.bind(this);
        this._detectSocketServerUrl = this._detectSocketServerUrl.bind(this);
        this._setupEventListeners = this._setupEventListeners.bind(this);
        this._processCommandQueue = this._processCommandQueue.bind(this);
        this._queueCommand = this._queueCommand.bind(this);
        this._triggerEvent = this._triggerEvent.bind(this);
        this.log = this.log.bind(this);
    }

    /**
     * [MODIFIKASI] Fungsi ini sekarang hanya mengembalikan URL yang sudah dikonfigurasi.
     * Logika deteksi otomatis dinonaktifkan karena tidak andal dalam skenario ngrok.
     * @private
     * @returns {string} Socket.IO server URL dari konfigurasi.
     */
    _detectSocketServerUrl() {
        return this.config.serverUrl;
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
                this.state.connectionError = 'Socket.IO library not loaded';
                return false;
            }

            // Don't reinitialize if already connected
            if (this.state.socket && this.state.connected) {
                this.log('Socket already connected, skipping initialization', 'info');
                return true;
            }

            this.log(`Initializing socket connection to: ${this.config.serverUrl}`, 'info');

            // Socket.IO connection options optimized for tunnel usage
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
            this.state.socket = io(this.config.serverUrl, opts);

            // Setup event listeners
            this._setupEventListeners();

            return true;
        } catch (error) {
            this.log(`Failed to initialize socket: ${error.message}`, 'error');
            this.state.connectionError = error.message;

            // Auto-retry initialization after delay
            if (this.config.autoConnect && !this.state.reconnectTimer) {
                this.state.reconnectTimer = setTimeout(() => {
                    this.state.reconnectTimer = null;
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
        if (!this.state.socket) return;

        // Connection events
        this.state.socket.on('connect', () => {
            this.state.connected = true;
            this.state.reconnectAttempts = 0;
            this.state.connectionError = null;

            this.log(`Connected to Socket.IO server with ID: ${this.state.socket.id}`, 'info');

            // Auto-join schedule if schedule ID is provided
            if (this.config.scheduleId && !this.state.hasJoinedSchedule) {
                this.joinRoom('schedule-' + this.config.scheduleId);
            }

            // Process queued commands
            this._processCommandQueue();

            // Trigger custom connect event
            this._triggerEvent('connect', { socketId: this.state.socket.id });
        });

        this.state.socket.on('disconnect', (reason) => {
            this.state.connected = false;
            this.state.hasJoinedSchedule = false;

            this.log(`Disconnected from Socket.IO server: ${reason}`, 'warn');

            // Trigger custom disconnect event
            this._triggerEvent('disconnect', { reason });

            // Auto-reconnect if not manually disconnected
            if (reason !== 'io client disconnect' && !this.state.reconnectTimer) {
                this.state.reconnectTimer = setTimeout(() => {
                    this.state.reconnectTimer = null;
                    this.reconnect();
                }, this.config.reconnectDelay);
            }
        });

        this.state.socket.on('connect_error', (error) => {
            this.state.connectionError = error.message;
            this.log(`Connection error: ${error.message}`, 'error');
            this._triggerEvent('connect_error', { error: error.message });

            // Try alternative connection method after a few attempts
            if (this.state.reconnectAttempts === 2) {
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
        this.state.socket.on('attendance-recorded', (data) => {
            this.log('Attendance recorded event received', 'debug');
            this._triggerEvent('attendance-recorded', data);
        });

        this.state.socket.on('new-attendance', (data) => {
            this.log('New attendance event received', 'debug');
            this._triggerEvent('new-attendance', data);
        });

        // Schedule events
        this.state.socket.on('schedule-ended', (data) => {
            this.log(`Schedule ended event received: ${data.schedule_id}`, 'info');
            this._triggerEvent('schedule-ended', data);
        });

        this.state.socket.on('schedule-status-changed', (data) => {
            this.log(`Schedule status changed: ${data.status}`, 'info');
            this._triggerEvent('schedule-status-changed', data);
        });

        // Setup default error handler
        this.state.socket.on('error', (error) => {
            this.log(`Socket error: ${error}`, 'error');
            this._triggerEvent('error', { error });
        });

        // Debug: Log all events when in debug mode
        if (this.config.logLevel === 'debug') {
            this.state.socket.onAny((event, ...args) => {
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

        if (!this.state.eventHandlers[event]) {
            this.state.eventHandlers[event] = [];
        }

        this.state.eventHandlers[event].push(handler);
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
        if (!this.state.eventHandlers[event]) return this;

        if (handler) {
            this.state.eventHandlers[event] = this.state.eventHandlers[event].filter(h => h !== handler);
            this.log(`Removed specific handler for event: ${event}`, 'debug');
        } else {
            delete this.state.eventHandlers[event];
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
        if (!this.state.eventHandlers[event]) return;

        this.state.eventHandlers[event].forEach(handler => {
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
        if (!this.state.connected) {
            this.log(`Socket not connected, queueing join for room: ${room}`, 'info');
            this._queueCommand('joinRoom', room);
            return false;
        }

        try {
            this.log(`Joining room: ${room}`, 'info');
            this.state.socket.emit('join', room);

            // If this is a schedule room, update state
            if (room.startsWith(this.config.roomPrefix)) {
                this.state.hasJoinedSchedule = true;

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
     * Join a schedule room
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
        if (!this.state.connected) {
            this.log(`Socket not connected, queueing leave for room: ${room}`, 'info');
            this._queueCommand('leaveRoom', room);
            return false;
        }

        try {
            this.log(`Leaving room: ${room}`, 'info');
            this.state.socket.emit('leave', room);

            // If this is a schedule room, update state
            if (room.startsWith(this.config.roomPrefix)) {
                this.state.hasJoinedSchedule = false;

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
     * Leave a schedule room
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
        if (!this.state.connected) {
            this.log(`Socket not connected, queueing emit for event: ${event}`, 'info');
            this._queueCommand('emit', { event, data });
            return false;
        }

        try {
            this.log(`Emitting event: ${event}`, 'debug', data);
            this.state.socket.emit(event, data);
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
        this.state.commandQueue.push({ command, args });
        this.log(`Command queued: ${command}`, 'debug', args);

        // Process immediately if connected
        if (this.state.connected) {
            this._processCommandQueue();
        }
    }

    /**
     * Process queued commands
     * @private
     */
    _processCommandQueue() {
        if (!this.state.connected || this.state.commandQueue.length === 0) return;

        this.log(`Processing command queue, items: ${this.state.commandQueue.length}`, 'debug');

        // Process all queued commands
        while (this.state.commandQueue.length > 0) {
            const { command, args } = this.state.commandQueue.shift();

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
        if (this.state.reconnectAttempts >= this.config.reconnectAttempts) {
            this.log('Maximum reconnect attempts reached', 'warn');
            return false;
        }

        this.state.reconnectAttempts++;
        this.log(`Reconnecting: Attempt ${this.state.reconnectAttempts}`, 'info');

        try {
            if (this.state.socket) {
                this.state.socket.connect();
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
        if (this.state.socket) {
            if (!silent) {
                this.log('Manually disconnecting from Socket.IO server', 'info');
            }
            this.state.socket.disconnect();
        }

        this.state.connected = false;
        this.state.hasJoinedSchedule = false;

        // Clear any reconnect timers
        if (this.state.reconnectTimer) {
            clearTimeout(this.state.reconnectTimer);
            this.state.reconnectTimer = null;
        }
    }

    /**
     * Check if connected to socket server
     * @returns {boolean} Connection status
     */
    isConnected() {
        return this.state.connected;
    }

    /**
     * Get socket ID
     * @returns {string|null} Socket ID or null if not connected
     */
    getSocketId() {
        return this.state.socket && this.state.connected ? this.state.socket.id : null;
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
        if (this.state.connected) {
            this.disconnect();
            this.initialize();
        }
    }

    /**
     * Log helper with configurable log level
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

// Initialize static instance property
SocketManager._instance = null;

// [MODIFIKASI] Inisialisasi global instance juga diubah agar lebih sederhana dan konsisten
// dengan konfigurasi di atas.
window.socketManager = SocketManager.getInstance({
    serverUrl: 'https://autovoid.cyou',
    debug: AttendanceConfig.isDebugMode(),
    logLevel: 'info'
});

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = SocketManager;
}