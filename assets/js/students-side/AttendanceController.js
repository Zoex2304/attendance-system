/**
 * AttendanceController.js
 * Main controller for the Attendance System
 * Manages all attendance components and their interactions
 */

class AttendanceController {
    /**
     * Initialize the attendance controller
     * @param {Object} options - Configuration options
     */
    constructor(options = {}) {
        // Singleton pattern implementation
        if (AttendanceController._instance) {
            console.info('[AttendanceController] Returning existing instance');
            return AttendanceController._instance;
        }

        // Store instance
        AttendanceController._instance = this;

        // Configuration
        this.config = {
            debug: AttendanceConfig.isDebugMode(),
            socketManager: window.socketManager || SocketManager.getInstance(),
            eventManager: window.attendanceEventManager || AttendanceEventManager.getInstance(),
            apiService: window.attendanceApiService || AttendanceApiService.getInstance(),
            appLoader: window.appLoader || AppLoader.getInstance(),
            role: null, // 'student' or 'teacher'
            scheduleId: null,
            ...options
        };

        // Component references
        this.components = {
            studentQRScanner: null,
            studentCodeEntry: null,
            teacherQRGenerator: null,
            teacherManualEntry: null
        };

        // Controller state
        this.state = {
            initialized: false,
            currentPage: this._detectCurrentPage(),
            scheduleActive: true,
            connectionStatus: this.config.socketManager ?
                this.config.socketManager.isConnected() ? 'connected' : 'disconnected' :
                'unavailable'
        };

        // Detect role from URL or provided options
        this.config.role = this.config.role || this._detectRole();

        // Get schedule ID from DOM or options
        this.config.scheduleId = this.config.scheduleId || this._getScheduleIdFromDOM();

        // Bind methods
        this._bindMethods();

        // Initialize
        this.initialize();
    }

    /**
     * Get the singleton instance
     * @param {Object} options - Configuration options (used only for first instantiation)
     * @returns {AttendanceController} The singleton instance
     */
    static getInstance(options = {}) {
        if (!AttendanceController._instance) {
            return new AttendanceController(options);
        }
        return AttendanceController._instance;
    }

    /**
     * Bind methods to this instance
     * @private
     */
    _bindMethods() {
        this.initialize = this.initialize.bind(this);
        this._initializeComponents = this._initializeComponents.bind(this);
        this._initializeEventManager = this._initializeEventManager.bind(this);
        this.handleScheduleEnd = this.handleScheduleEnd.bind(this);
        this._detectCurrentPage = this._detectCurrentPage.bind(this);
        this._detectRole = this._detectRole.bind(this);
        this._getScheduleIdFromDOM = this._getScheduleIdFromDOM.bind(this);
        this.log = this.log.bind(this);
    }

    /**
     * Initialize the controller
     */
    initialize() {
        this.log('Initializing Attendance Controller');
        this.log(`Role: ${this.config.role}, Page: ${this.state.currentPage}, Schedule ID: ${this.config.scheduleId}`);

        // Initialize event manager if available
        this._initializeEventManager();

        // Initialize components based on role and page
        this._initializeComponents();

        // Mark as initialized
        this.state.initialized = true;
    }

    /**
     * Initialize event manager
     * @private
     */
    _initializeEventManager() {
        if (this.config.eventManager) {
            // Set role
            this.config.eventManager.setRole(this.config.role);

            // Join schedule room if ID available
            if (this.config.scheduleId) {
                this.config.eventManager.joinSchedule(this.config.scheduleId);
                this.log('Joined schedule room: ' + this.config.scheduleId);
            }

            // Listen for schedule events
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
        }
    }

    /**
     * Initialize components based on role and page
     * @private
     */
    _initializeComponents() {
        const componentOptions = {
            debug: this.config.debug,
            socketManager: this.config.socketManager,
            eventManager: this.config.eventManager,
            apiService: this.config.apiService,
            appLoader: this.config.appLoader,
            scheduleId: this.config.scheduleId
        };

        // If window instances already exist, use them
        if (this.config.role === 'student') {
            // Student components
            if (this.state.currentPage === 'qr_scanner' && !this.components.studentQRScanner) {
                this.components.studentQRScanner = window.qrScanner || new StudentQRScanner(componentOptions);
                window.qrScanner = this.components.studentQRScanner;
            }

            if (this.state.currentPage === 'code_entry' && !this.components.studentCodeEntry) {
                this.components.studentCodeEntry = window.codeEntry || new StudentCodeEntry(componentOptions);
                window.codeEntry = this.components.studentCodeEntry;
            }
        } else if (this.config.role === 'teacher') {
            // Teacher components
            if (this.state.currentPage === 'qr_generator' && !this.components.teacherQRGenerator) {
                this.components.teacherQRGenerator = window.teacherQRGenerator || new TeacherQRGenerator(componentOptions);
                window.teacherQRGenerator = this.components.teacherQRGenerator;
            }

            if (this.state.currentPage === 'manual_entry' && !this.components.teacherManualEntry) {
                this.components.teacherManualEntry = window.manualEntry || new TeacherManualEntry(componentOptions);
                window.manualEntry = this.components.teacherManualEntry;
            }
        }
    }

    /**
     * Handle schedule end event
     * @param {string} reason - Reason for schedule ending
     */
    handleScheduleEnd(reason) {
        this.state.scheduleActive = false;
        this.log(`Schedule ended: ${reason}`, 'warn');

        // Propagate to all active components
        Object.values(this.components).forEach(component => {
            if (component && typeof component.handleScheduleEnd === 'function') {
                component.handleScheduleEnd(reason);
            }
        });

        // Show alert with reason
        AttendanceUtils.showToast('Schedule Ended', reason || 'This attendance schedule has ended.', 'info');
    }

    /**
     * Detect current role from URL structure
     * @private
     * @returns {string} Role ('student' or 'teacher')
     */
    _detectRole() {
        const path = window.location.pathname;

        if (path.includes('/student/')) {
            return 'student';
        } else if (path.includes('/teacher/')) {
            return 'teacher';
        }

        // Default to student if can't determine
        return 'student';
    }

    /**
     * Detect current page type from URL and DOM elements
     * @private
     * @returns {string} Page type
     */
    _detectCurrentPage() {
        const path = window.location.pathname;

        // Check for specific URLs
        if (path.includes('/scan_qr')) {
            return 'qr_scanner';
        } else if (path.includes('/code_entry')) {
            return 'code_entry';
        } else if (path.includes('/generate_qr')) {
            return 'qr_generator';
        }

        // Check for presence of specific elements
        const config = AttendanceConfig.getConfig().elementIds;

        if (document.getElementById(config.qrScanner.container)) {
            return 'qr_scanner';
        } else if (document.getElementById(config.codeEntry.form)) {
            return 'code_entry';
        } else if (document.getElementById(config.qrGenerator.generateButton)) {
            return 'qr_generator';
        } else if (document.getElementById(config.manualEntry.triggerButton)) {
            return 'manual_entry';
        }

        // Default to unknown
        return 'unknown';
    }

    /**
     * Get schedule ID from DOM elements
     * @private
     * @returns {string|null} Schedule ID or null if not found
     */
    _getScheduleIdFromDOM() {
        // Try to get from window global
        if (window.SCHEDULE_ID) {
            return window.SCHEDULE_ID;
        }

        // Try to get from data attribute on buttons
        const config = AttendanceConfig.getConfig().elementIds;

        // QR Generator button
        const generateButton = document.getElementById(config.qrGenerator.generateButton);
        if (generateButton && generateButton.dataset.scheduleId) {
            return generateButton.dataset.scheduleId;
        }

        // Manual entry button
        const manualEntryButton = document.getElementById(config.manualEntry.triggerButton);
        if (manualEntryButton && manualEntryButton.dataset.scheduleId) {
            return manualEntryButton.dataset.scheduleId;
        }

        // Try to get from QR settings element
        const settingsElement = document.getElementById(config.qrGenerator.settingsElement);
        if (settingsElement && settingsElement.dataset.scheduleId) {
            return settingsElement.dataset.scheduleId;
        }

        // Try to get from URL parameters
        const urlParams = new URLSearchParams(window.location.search);
        const scheduleId = urlParams.get('schedule_id') || urlParams.get('id');
        if (scheduleId) {
            return scheduleId;
        }

        return null;
    }

    /**
     * Log helper method
     * @param {string} message - Message to log
     * @param {string} level - Log level (log, warn, error)
     * @param {*} data - Additional data to log
     */
    log(message, level = 'log', data) {
        if (!this.config.debug) return;

        AttendanceUtils.log(message, level, '[AttendanceController]', this.config.debug, data);
    }

    /**
     * Clean up resources when controller is no longer needed
     */
    destroy() {
        // Clean up all components
        Object.values(this.components).forEach(component => {
            if (component && typeof component.destroy === 'function') {
                component.destroy();
            }
        });

        this.log('Controller destroyed');
    }
}

// Initialize static instance property
AttendanceController._instance = null;

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = AttendanceController;
} else {
    window.AttendanceController = AttendanceController; // Expose to global scope
}