/**
 * AttendanceEventManager.js
 * Centralized event management for the Attendance System
 * Handles communication between components and real-time updates
 */

class AttendanceEventManager {
    /**
     * Private constructor - use getInstance() instead
     * @param {Object} options - Configuration options
     */
    constructor(options = {}) {
        // Singleton pattern implementation
        if (AttendanceEventManager._instance) {
            console.info('[AttendanceEventManager] Returning existing instance');
            return AttendanceEventManager._instance;
        }

        // Store instance
        AttendanceEventManager._instance = this;

        // Configuration with defaults
        this.config = {
            debug: AttendanceConfig.isDebugMode(),
            role: 'unknown', // 'teacher' or 'student'
            scheduleId: null,
            socketManager: window.socketManager || SocketManager.getInstance(),
            ...options
        };

        // State
        this.state = {
            initialized: false,
            scheduleActive: true,
            studentData: null,
            teacherData: null,
            scheduleEndTime: null,
            lastError: null,
            connectionStatus: 'disconnected',
            activeComponents: []
        };

        // Callbacks registry
        this.callbacks = {
            onAttendanceRecorded: [],
            onNewAttendance: [],
            onScheduleEnded: [],
            onScheduleStatusChanged: [],
            onScheduleStateChanged: [],
            onConnectionStatusChanged: [],
            onError: []
        };

        // Bind methods to this instance
        this._bindMethods();

        // Initialize if socketManager is available
        if (this.config.socketManager) {
            this.initialize();
        } else {
            console.error('[AttendanceEventManager] SocketManager not available. Events will not work.');
        }
    }

    /**
     * Get the singleton instance
     * @param {Object} options - Configuration options (used only for first instantiation)
     * @returns {AttendanceEventManager} The singleton instance
     */
    static getInstance(options = {}) {
        if (!AttendanceEventManager._instance) {
            return new AttendanceEventManager(options);
        }
        return AttendanceEventManager._instance;
    }

    /**
     * Bind methods to this instance
     * @private
     */
    _bindMethods() {
        this.initialize = this.initialize.bind(this);
        this.joinSchedule = this.joinSchedule.bind(this);
        this.leaveSchedule = this.leaveSchedule.bind(this);
        this.recordAttendance = this.recordAttendance.bind(this);
        this.endSchedule = this.endSchedule.bind(this);
        this.changeScheduleStatus = this.changeScheduleStatus.bind(this);
        this.registerComponent = this.registerComponent.bind(this);
        this.unregisterComponent = this.unregisterComponent.bind(this);
        this.notifyComponents = this.notifyComponents.bind(this);
        this._setupEventListeners = this._setupEventListeners.bind(this);
        this._executeCallbacks = this._executeCallbacks.bind(this);
        this._handleAttendanceRecorded = this._handleAttendanceRecorded.bind(this);
        this._handleNewAttendance = this._handleNewAttendance.bind(this);
        this._handleScheduleEnded = this._handleScheduleEnded.bind(this);
        this._handleScheduleStatusChanged = this._handleScheduleStatusChanged.bind(this);
        this._startScheduleTimeCheck = this._startScheduleTimeCheck.bind(this);
        this._stopScheduleTimeCheck = this._stopScheduleTimeCheck.bind(this);
        this.log = this.log.bind(this);
    }

    /**
     * Initialize the attendance event manager
     */
    initialize() {
        if (this.state.initialized) return;

        this.log('Initializing Attendance Event Manager');

        // Register event handlers with SocketManager
        this._setupEventListeners();

        // Join schedule if schedule ID is provided
        if (this.config.scheduleId) {
            this.joinSchedule(this.config.scheduleId);
        }

        this.state.initialized = true;

        // Start schedule time check
        this._startScheduleTimeCheck();
    }

    /**
     * Start the schedule time check interval
     * @private
     */
    _startScheduleTimeCheck() {
        // Check every 30 seconds if schedule has ended based on end time
        this._scheduleCheckInterval = setInterval(() => {
            if (this.state.scheduleEndTime && this.state.scheduleActive) {
                const now = new Date();
                if (now >= this.state.scheduleEndTime) {
                    this.log('Schedule has ended based on end time');
                    this.state.scheduleActive = false;

                    this._executeCallbacks('onScheduleEnded', {
                        schedule_id: this.config.scheduleId,
                        reason: 'Schedule time has expired',
                        timestamp: now.toISOString()
                    });

                    this._executeCallbacks('onScheduleStateChanged', {
                        active: false,
                        reason: 'time_expired'
                    });

                    // Notify components
                    this.notifyComponents('scheduleEnded', {
                        reason: 'Schedule time has expired'
                    });

                    this._stopScheduleTimeCheck();
                }
            }
        }, 30000);
    }

    /**
     * Stop the schedule time check interval
     * @private
     */
    _stopScheduleTimeCheck() {
        if (this._scheduleCheckInterval) {
            clearInterval(this._scheduleCheckInterval);
            this._scheduleCheckInterval = null;
        }
    }

    /**
     * Setup event listeners with SocketManager
     * @private
     */
    _setupEventListeners() {
        const socketManager = this.config.socketManager;

        if (!socketManager) {
            this.log('SocketManager not available, cannot setup event listeners', 'error');
            return;
        }

        // Socket connection events
        socketManager.on('connect', () => {
            this.log('Socket connected, schedule ID: ' + this.config.scheduleId);
            this.state.connectionStatus = 'connected';
            this._executeCallbacks('onConnectionStatusChanged', { status: 'connected' });

            // Rejoin schedule if we have a schedule ID
            if (this.config.scheduleId) {
                this.joinSchedule(this.config.scheduleId);
            }

            // Notify components
            this.notifyComponents('connectionStatusChanged', {
                status: 'connected'
            });
        });

        socketManager.on('disconnect', () => {
            this.log('Socket disconnected');
            this.state.connectionStatus = 'disconnected';
            this._executeCallbacks('onConnectionStatusChanged', { status: 'disconnected' });

            // Notify components
            this.notifyComponents('connectionStatusChanged', {
                status: 'disconnected'
            });
        });

        socketManager.on('connect_error', (error) => {
            this.log(`Socket connection error: ${error.error}`, 'error');
            this.state.connectionStatus = 'error';
            this._executeCallbacks('onConnectionStatusChanged', {
                status: 'error',
                message: error.error
            });

            // Notify components
            this.notifyComponents('connectionStatusChanged', {
                status: 'error',
                message: error.error
            });
        });

        // Attendance events
        socketManager.on('attendance-recorded', (data) => {
            this.log('Attendance recorded event received', data);
            this._handleAttendanceRecorded(data);
        });

        socketManager.on('new-attendance', (data) => {
            this.log('New attendance event received', data);
            this._handleNewAttendance(data);
        });

        // Schedule events
        socketManager.on('schedule-ended', (data) => {
            this.log('Schedule ended event received', data);
            this._handleScheduleEnded(data);
        });

        socketManager.on('schedule-status-changed', (data) => {
            this.log('Schedule status changed event received', data);
            this._handleScheduleStatusChanged(data);
        });

        // Error events
        socketManager.on('error', (data) => {
            this.log('Socket error received', data);
            this.state.lastError = data;
            this._executeCallbacks('onError', data);

            // Notify components
            this.notifyComponents('error', data);
        });
    }

    /**
     * Join an attendance schedule
     * @param {string|number} scheduleId - Schedule ID
     * @returns {boolean} Success status
     */
    joinSchedule(scheduleId) {
        if (!scheduleId) {
            this.log('Cannot join schedule: No schedule ID provided', 'error');
            return false;
        }

        this.config.scheduleId = scheduleId;
        this.state.scheduleActive = true;

        this.log('Joining schedule: ' + scheduleId);

        // Notify about state change
        this._executeCallbacks('onScheduleStateChanged', {
            active: true,
            scheduleId: scheduleId,
            reason: 'joined'
        });

        // Notify components
        this.notifyComponents('scheduleStateChanged', {
            active: true,
            scheduleId: scheduleId,
            reason: 'joined'
        });

        // Use the roomPrefix 'schedule-'
        return this.config.socketManager.joinRoom('schedule-' + scheduleId);
    }

    /**
     * Leave an attendance schedule
     * @param {string|number} scheduleId - Schedule ID
     * @returns {boolean} Success status
     */
    leaveSchedule(scheduleId = null) {
        const id = scheduleId || this.config.scheduleId;

        if (!id) {
            this.log('Cannot leave schedule: No schedule ID provided', 'error');
            return false;
        }

        this.state.scheduleActive = false;

        // Notify about state change
        this._executeCallbacks('onScheduleStateChanged', {
            active: false,
            scheduleId: id,
            reason: 'left'
        });

        // Notify components
        this.notifyComponents('scheduleStateChanged', {
            active: false,
            scheduleId: id,
            reason: 'left'
        });

        // Use the roomPrefix 'schedule-'
        return this.config.socketManager.leaveRoom('schedule-' + id);
    }

    /**
     * Record new attendance (student or teacher role)
     * @param {Object} data - Attendance data
     * @returns {boolean} Success status
     */
    recordAttendance(cleanData) {
        this.log('recordAttendance payload:', cleanData);

        // Validasi utama sekarang akan berhasil karena data sudah bersih
        if (!cleanData || !cleanData.schedule_id || !cleanData.email) {
            this.log('Data absensi tidak valid atau email tidak ada.', 'error');
            this._executeCallbacks('onError', { message: 'Data absensi tidak valid atau email tidak ada.' });
            return false;
        }

        // Store student data
        this.state.studentData = cleanData;

        // Check if schedule is active
        if (!this.state.scheduleActive && this.config.scheduleId === cleanData.schedule_id) {
            this.log('Cannot record attendance: Schedule is no longer active', 'warn');
            return false;
        }

        this.log('Emitting attendance-recorded event', cleanData);

        // Untuk dosen, update UI lokal secara langsung
        if (this.config.role === 'teacher') {
            this.log('Teacher role: Triggering local callbacks for immediate UI update');
            this._executeCallbacks('onAttendanceRecorded', cleanData);
            this._executeCallbacks('onNewAttendance', cleanData);
            this.notifyComponents('attendanceRecorded', cleanData);
        }

        // Kirim ke server
        try {
            // Pastikan join schedule jika belum
            if (this.config.socketManager.getScheduleId() != cleanData.schedule_id) {
                this.config.socketManager.joinSchedule(cleanData.schedule_id);
            }
            return this.config.socketManager.emit('attendance-recorded', cleanData);
        } catch (error) {
            this.log('Error emitting attendance event: ' + error.message, 'error');
            return false;
        }
    }

    /**
     * End a schedule (teacher role)
     * @param {string|number} scheduleId - Schedule ID
     * @param {string} reason - Reason for ending the schedule
     * @returns {boolean} Success status
     */
    endSchedule(scheduleId = null, reason = 'Schedule ended by teacher') {
        if (this.config.role !== 'teacher') {
            this.log('EndSchedule should only be called from teacher role', 'warn');
        }

        const id = scheduleId || this.config.scheduleId;

        if (!id) {
            this.log('Cannot end schedule: No schedule ID provided', 'error');
            return false;
        }

        const scheduleData = {
            schedule_id: id,
            reason: reason,
            timestamp: new Date().toISOString()
        };

        this.state.scheduleActive = false;

        // Stop schedule time check
        this._stopScheduleTimeCheck();

        // Notify about state change
        this._executeCallbacks('onScheduleStateChanged', {
            active: false,
            scheduleId: id,
            reason: 'ended',
            message: reason
        });

        // Notify components
        this.notifyComponents('scheduleEnded', {
            scheduleId: id,
            reason: reason
        });

        this.log('Emitting schedule-ended event', scheduleData);
        return this.config.socketManager.emit('schedule-ended', scheduleData);
    }

    /**
     * Change schedule status (teacher role)
     * @param {string|number} scheduleId - Schedule ID
     * @param {string} status - New status (deactivated, deleted, etc.)
     * @param {string} message - Status message
     * @returns {boolean} Success status
     */
    changeScheduleStatus(scheduleId = null, status = 'deactivated', message = '') {
        if (this.config.role !== 'teacher') {
            this.log('ChangeScheduleStatus should only be called from teacher role', 'warn');
        }

        const id = scheduleId || this.config.scheduleId;

        if (!id) {
            this.log('Cannot change schedule status: No schedule ID provided', 'error');
            return false;
        }

        const statusData = {
            schedule_id: id,
            status: status,
            message: message,
            timestamp: new Date().toISOString()
        };

        if (status === 'deactivated' || status === 'deleted') {
            this.state.scheduleActive = false;

            // Stop schedule time check
            this._stopScheduleTimeCheck();

            // Notify about state change
            this._executeCallbacks('onScheduleStateChanged', {
                active: false,
                scheduleId: id,
                reason: status,
                message: message
            });

            // Notify components
            this.notifyComponents('scheduleStatusChanged', {
                scheduleId: id,
                status: status,
                message: message
            });
        }

        this.log('Emitting schedule-status-changed event', statusData);
        return this.config.socketManager.emit('schedule-status-changed', statusData);
    }

    /**
     * Register a component to receive events directly
     * @param {Object} component - Component instance
     * @param {string} componentId - Unique component identifier
     */
    registerComponent(component, componentId) {
        if (!component || !componentId) {
            this.log('Cannot register component: Missing component or componentId', 'error');
            return;
        }

        // Check if component has handleEvent method
        if (typeof component.handleEvent !== 'function') {
            this.log(`Component ${componentId} does not have a handleEvent method`, 'warn');
        }

        // Add to active components
        this.state.activeComponents.push({
            id: componentId,
            component
        });

        this.log(`Component ${componentId} registered for events`);
    }

    /**
     * Unregister a component
     * @param {string} componentId - Component identifier to unregister
     */
    unregisterComponent(componentId) {
        if (!componentId) return;

        const initialLength = this.state.activeComponents.length;
        this.state.activeComponents = this.state.activeComponents.filter(c => c.id !== componentId);

        if (this.state.activeComponents.length < initialLength) {
            this.log(`Component ${componentId} unregistered from events`);
        }
    }

    /**
     * Notify all registered components about an event
     * @param {string} eventType - Type of event
     * @param {Object} eventData - Event data
     */
    notifyComponents(eventType, eventData) {
        if (!this.state.activeComponents.length) return;

        this.state.activeComponents.forEach(({ id, component }) => {
            try {
                if (typeof component.handleEvent === 'function') {
                    component.handleEvent(eventType, eventData);
                }
            } catch (error) {
                this.log(`Error notifying component ${id} about ${eventType}: ${error.message}`, 'error');
            }
        });
    }
    prepareAndRecordAttendance(rawData, attendanceMethod) {
        this.log(`Mempersiapkan data untuk metode: ${attendanceMethod}`, 'debug', rawData);

        // [PERBAIKAN ULANG] Logika normalisasi yang lebih kuat dan eksplisit.
        // Ini akan menangani semua kemungkinan struktur data dari ketiga metode absensi.

        // 1. Normalisasi data mahasiswa.
        // Mencari data mahasiswa baik di dalam sub-objek 'student' maupun di level atas.
        const studentData = rawData.student || rawData;

        // 2. Normalisasi data jadwal.
        const scheduleData = rawData.schedule || rawData;

        // 3. Ambil ID dari data yang sudah dinormalisasi.
        const studentId = studentData.id || studentData.student_id;
        const scheduleId = scheduleData.id || scheduleData.schedule_id;

        // 4. Lakukan validasi menggunakan ID yang sudah pasti.
        if (!scheduleId || !studentId) {
            this.log(`Data tidak valid: schedule_id ('${scheduleId}') atau student_id ('${studentId}') tidak ditemukan.`, 'error');
            return false;
        }

        // 5. Membuat objek data yang bersih dan konsisten untuk dikirim ke Node.js
        const finalAttendanceData = {
            schedule_id: String(scheduleId),
            student_id: String(studentId),
            nim: studentData.nim,
            full_name: studentData.full_name,
            email: studentData.email, // Ambil email dari data yang sudah dinormalisasi
            attendance_time: new Date().toISOString(),
            attendance_method: attendanceMethod
        };

        // Log tambahan untuk memastikan data final sudah benar sebelum dikirim
        this.log('Data final yang akan dikirim ke recordAttendance:', 'debug', finalAttendanceData);

        // 6. Memanggil metode recordAttendance dengan data yang sudah bersih
        return this.recordAttendance(finalAttendanceData);
    }
    /**
     * Register callback for attendance recorded event (student role)
     * @param {Function} callback - Callback function
     * @returns {AttendanceEventManager} this for chaining
     */
    onAttendanceRecorded(callback) {
        if (typeof callback === 'function') {
            this.callbacks.onAttendanceRecorded.push(callback);
        }
        return this;
    }

    /**
     * Register callback for new attendance event (teacher role)
     * @param {Function} callback - Callback function
     * @returns {AttendanceEventManager} this for chaining
     */
    onNewAttendance(callback) {
        if (typeof callback === 'function') {
            this.callbacks.onNewAttendance.push(callback);
        }
        return this;
    }

    /**
     * Register callback for schedule ended event
     * @param {Function} callback - Callback function
     * @returns {AttendanceEventManager} this for chaining
     */
    onScheduleEnded(callback) {
        if (typeof callback === 'function') {
            this.callbacks.onScheduleEnded.push(callback);
        }
        return this;
    }

    /**
     * Register callback for schedule status changed event
     * @param {Function} callback - Callback function
     * @returns {AttendanceEventManager} this for chaining
     */
    onScheduleStatusChanged(callback) {
        if (typeof callback === 'function') {
            this.callbacks.onScheduleStatusChanged.push(callback);
        }
        return this;
    }

    /**
     * Register callback for schedule state changed event
     * This is triggered whenever the schedule state changes regardless of the source
     * @param {Function} callback - Callback function
     * @returns {AttendanceEventManager} this for chaining
     */
    onScheduleStateChanged(callback) {
        if (typeof callback === 'function') {
            this.callbacks.onScheduleStateChanged.push(callback);
        }
        return this;
    }

    /**
     * Register callback for connection status changed event
     * @param {Function} callback - Callback function
     * @returns {AttendanceEventManager} this for chaining
     */
    onConnectionStatusChanged(callback) {
        if (typeof callback === 'function') {
            this.callbacks.onConnectionStatusChanged.push(callback);
        }
        return this;
    }

    /**
     * Register callback for error event
     * @param {Function} callback - Callback function
     * @returns {AttendanceEventManager} this for chaining
     */
    onError(callback) {
        if (typeof callback === 'function') {
            this.callbacks.onError.push(callback);
        }
        return this;
    }

    /**
     * Handle attendance recorded event
     * @private
     * @param {Object} data - Event data
     */
    _handleAttendanceRecorded(data) {
        // Make sure the schedule ID matches
        if (this.config.scheduleId && data.schedule_id != this.config.scheduleId) {
            return;
        }

        // Execute callbacks
        this._executeCallbacks('onAttendanceRecorded', data);

        // Notify components
        this.notifyComponents('attendanceRecorded', data);
    }

    /**
     * Handle new attendance event
     * @private
     * @param {Object} data - Event data
     */
    _handleNewAttendance(data) {
        // Make sure the schedule ID matches
        if (this.config.scheduleId && data.schedule_id != this.config.scheduleId) {
            return;
        }

        // Store teacher data
        this.state.teacherData = data;

        // Execute callbacks
        this._executeCallbacks('onNewAttendance', data);

        // Notify components
        this.notifyComponents('newAttendance', data);
    }

    /**
     * Handle schedule ended event
     * @private
     * @param {Object} data - Event data
     */
    _handleScheduleEnded(data) {
        // Make sure the schedule ID matches
        if (this.config.scheduleId && data.schedule_id != this.config.scheduleId) {
            return;
        }

        // Update state
        this.state.scheduleActive = false;

        // Stop schedule time check
        this._stopScheduleTimeCheck();

        // Execute callbacks
        this._executeCallbacks('onScheduleEnded', data);

        // Also trigger schedule state changed
        this._executeCallbacks('onScheduleStateChanged', {
            active: false,
            scheduleId: data.schedule_id,
            reason: 'ended',
            message: data.reason || 'Schedule has ended'
        });

        // Notify components
        this.notifyComponents('scheduleEnded', data);
    }

    /**
     * Handle schedule status changed event
     * @private
     * @param {Object} data - Event data
     */
    _handleScheduleStatusChanged(data) {
        // Make sure the schedule ID matches
        if (this.config.scheduleId && data.schedule_id != this.config.scheduleId) {
            return;
        }

        // Update state if schedule is deactivated or deleted
        if (data.status === 'deactivated' || data.status === 'deleted') {
            this.state.scheduleActive = false;

            // Stop schedule time check
            this._stopScheduleTimeCheck();

            // Also trigger schedule state changed
            this._executeCallbacks('onScheduleStateChanged', {
                active: false,
                scheduleId: data.schedule_id,
                reason: data.status,
                message: data.message || `Schedule ${data.status}`
            });
        }

        // Execute callbacks
        this._executeCallbacks('onScheduleStatusChanged', data);

        // Notify components
        this.notifyComponents('scheduleStatusChanged', data);
    }

    /**
     * Execute callbacks for an event
     * @private
     * @param {string} eventName - Name of the event in callbacks registry
     * @param {*} data - Data to pass to callbacks
     */
    _executeCallbacks(eventName, data) {
        if (!this.callbacks[eventName] || !this.callbacks[eventName].length) {
            return;
        }

        this.callbacks[eventName].forEach(callback => {
            try {
                callback(data);
            } catch (error) {
                this.log(`Error in ${eventName} callback: ${error.message}`, 'error');
            }
        });
    }

    /**
     * Check if schedule is active
     * @returns {boolean} Is schedule active
     */
    isScheduleActive() {
        return this.state.scheduleActive;
    }

    /**
     * Set schedule active status
     * @param {boolean} active - Active status
     */
    setScheduleActive(active) {
        const previousState = this.state.scheduleActive;
        this.state.scheduleActive = !!active;

        // Trigger state change event if state has changed
        if (previousState !== this.state.scheduleActive) {
            this._executeCallbacks('onScheduleStateChanged', {
                active: this.state.scheduleActive,
                scheduleId: this.config.scheduleId,
                reason: this.state.scheduleActive ? 'activated' : 'deactivated'
            });

            // Notify components
            this.notifyComponents('scheduleStateChanged', {
                active: this.state.scheduleActive,
                scheduleId: this.config.scheduleId,
                reason: this.state.scheduleActive ? 'activated' : 'deactivated'
            });
        }
    }

    /**
     * Set schedule end time
     * @param {Date|string} endTime - End time as Date object or ISO string
     */
    setScheduleEndTime(endTime) {
        if (typeof endTime === 'string') {
            this.state.scheduleEndTime = new Date(endTime);
        } else if (endTime instanceof Date) {
            this.state.scheduleEndTime = endTime;
        }

        this.log('Schedule end time set: ' + this.state.scheduleEndTime);

        // Check if schedule has already ended
        if (this.state.scheduleEndTime && this.state.scheduleActive) {
            const now = new Date();
            if (now >= this.state.scheduleEndTime) {
                this.log('Schedule has already ended based on end time');
                this.state.scheduleActive = false;

                // Notify about state change
                this._executeCallbacks('onScheduleStateChanged', {
                    active: false,
                    scheduleId: this.config.scheduleId,
                    reason: 'time_expired',
                    message: 'Schedule time has expired'
                });

                // Notify components
                this.notifyComponents('scheduleStateChanged', {
                    active: false,
                    scheduleId: this.config.scheduleId,
                    reason: 'time_expired',
                    message: 'Schedule time has expired'
                });
            } else {
                // Start schedule time check
                this._startScheduleTimeCheck();
            }
        }
    }

    /**
     * Get current schedule ID
     * @returns {string|number|null} Current schedule ID
     */
    getScheduleId() {
        return this.config.scheduleId;
    }

    /**
     * Set role (teacher or student)
     * @param {string} role - Role ('teacher' or 'student')
     */
    setRole(role) {
        if (role === 'teacher' || role === 'student') {
            this.config.role = role;
        } else {
            this.log(`Invalid role: ${role}. Must be 'teacher' or 'student'`, 'error');
        }
    }

    /**
     * Get current role
     * @returns {string} Current role
     */
    getRole() {
        return this.config.role;
    }

    /**
     * Get connection status
     * @returns {string} Connection status ('connected', 'disconnected', 'error')
     */
    getConnectionStatus() {
        return this.state.connectionStatus;
    }

    /**
     * Get last error
     * @returns {Object|null} Last error object or null
     */
    getLastError() {
        return this.state.lastError;
    }

    /**
     * Log helper with appropriate label
     * @param {string} message - Message to log
     * @param {string} level - Log level ('log', 'warn', 'error')
     * @param {*} data - Optional data to log
     */
    log(message, level = 'log', data) {
        if (!this.config.debug) return;

        AttendanceUtils.log(message, level, '[Attendance Events]', this.config.debug, data);
    }
}

// Initialize static instance property
AttendanceEventManager._instance = null;

// Create a global instance for use across the application
window.attendanceEventManager = AttendanceEventManager.getInstance();

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = AttendanceEventManager;
}