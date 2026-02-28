/**
 * AttendanceInitializer.js
 * Manages initialization of the entire Attendance System
 * Prevents multiple initializations and ensures correct startup order
 */

class AttendanceInitializer {
    /**
     * Private constructor - use getInstance() instead
     * @param {Object} options - Configuration options
     */
    constructor(options = {}) {
        // Singleton pattern implementation
        if (AttendanceInitializer._instance) {
            console.info('[AttendanceInitializer] Returning existing instance');
            return AttendanceInitializer._instance;
        }

        // Store instance
        AttendanceInitializer._instance = this;

        // Configuration with defaults
        this.config = {
            debug: AttendanceConfig.isDebugMode(),
            autoInit: true,
            initTimeout: 10000, // 10 seconds
            ...options
        };

        // State
        this.state = {
            initialized: false,
            initializing: false,
            role: this._detectRole(),
            currentPage: this._detectCurrentPage(),
            initTimer: null,
            components: {},
            services: {},
            scheduleId: this._getScheduleIdFromDOM()
        };

        // Bind methods to this instance
        this._bindMethods();

        // Initialize automatically if configured to do so
        if (this.config.autoInit) {
            // Delay to ensure DOM is fully loaded
            this.state.initTimer = setTimeout(() => {
                this.initialize().catch(error => {
                    console.error('[AttendanceInitializer] Initialization failed:', error);
                });
            }, 100);
        }
    }

    /**
     * Get the singleton instance
     * @param {Object} options - Configuration options (used only for first instantiation)
     * @returns {AttendanceInitializer} The singleton instance
     */
    static getInstance(options = {}) {
        if (!AttendanceInitializer._instance) {
            return new AttendanceInitializer(options);
        }
        return AttendanceInitializer._instance;
    }

    /**
     * Bind methods to this instance
     * @private
     */
    _bindMethods() {
        this.initialize = this.initialize.bind(this);
        this.initializeServices = this.initializeServices.bind(this);
        this.initializeComponent = this.initializeComponent.bind(this);
        this.getComponent = this.getComponent.bind(this);
        this.getService = this.getService.bind(this);
        this._detectCurrentPage = this._detectCurrentPage.bind(this);
        this._detectRole = this._detectRole.bind(this);
        this._getScheduleIdFromDOM = this._getScheduleIdFromDOM.bind(this);
        this.log = this.log.bind(this);
    }

    /**
     * Initialize the entire Attendance System
     * @returns {Promise} Promise that resolves when initialization is complete
     */
    async initialize() {
        // Prevent multiple initializations
        if (this.state.initialized) {
            this.log('Attendance System already initialized');
            return Promise.resolve(this.state);
        }

        if (this.state.initializing) {
            this.log('Initialization already in progress');
            return new Promise((resolve, reject) => {
                const checkInterval = setInterval(() => {
                    if (this.state.initialized) {
                        clearInterval(checkInterval);
                        resolve(this.state);
                    } else if (!this.state.initializing) {
                        clearInterval(checkInterval);
                        reject(new Error('Initialization aborted'));
                    }
                }, 100);
            });
        }

        this.log('Initializing Attendance System...');
        this.state.initializing = true;

        try {
            // Initialize services first
            await this.initializeServices();

            // Initialize components based on current page
            await this.initializeComponents();

            // Mark as initialized
            this.state.initialized = true;
            this.state.initializing = false;

            this.log('Attendance System initialization complete');
            return this.state;
        } catch (error) {
            this.state.initializing = false;
            this.log('Initialization error: ' + error.message, 'error');
            throw error;
        }
    }

    /**
     * Initialize system services (API, Socket, Event Manager, AppLoader)
     * @returns {Promise} Promise that resolves when services are initialized
     */
    async initializeServices() {
        this.log('Initializing services...');

        try {
            // Initialize AppLoader first (for UI loading states)
            if (!window.appLoader) {
                window.appLoader = AppLoader.getInstance();
            }
            this.state.services.appLoader = window.appLoader;

            // Initialize Socket Manager
            if (!window.socketManager) {
                window.socketManager = SocketManager.getInstance();
            }
            this.state.services.socketManager = window.socketManager;

            // Initialize API Service
            if (!window.attendanceApiService) {
                window.attendanceApiService = AttendanceApiService.getInstance();
            }
            this.state.services.apiService = window.attendanceApiService;

            // Initialize Event Manager
            if (!window.attendanceEventManager) {
                window.attendanceEventManager = AttendanceEventManager.getInstance({
                    socketManager: this.state.services.socketManager,
                    role: this.state.role,
                    scheduleId: this.state.scheduleId
                });
            }
            this.state.services.eventManager = window.attendanceEventManager;

            // Set role in event manager
            this.state.services.eventManager.setRole(this.state.role);

            // Join schedule if available
            if (this.state.scheduleId) {
                this.state.services.eventManager.joinSchedule(this.state.scheduleId);
            }

            this.log('Services initialized successfully');
            return this.state.services;
        } catch (error) {
            this.log('Service initialization failed: ' + error.message, 'error');
            throw error;
        }
    }

    /**
     * Initialize components based on current page
     * @returns {Promise} Promise that resolves when components are initialized
     */
    async initializeComponents() {
        this.log('Initializing components for page: ' + this.state.currentPage);

        try {
            // Create global controller instance if not already created
            if (!window.attendanceController) {
                window.attendanceController = new AttendanceController({
                    debug: this.config.debug,
                    socketManager: this.state.services.socketManager,
                    eventManager: this.state.services.eventManager,
                    apiService: this.state.services.apiService,
                    appLoader: this.state.services.appLoader,
                    role: this.state.role,
                    scheduleId: this.state.scheduleId
                });
            }
            this.state.components.controller = window.attendanceController;

            // Initialize page-specific components
            switch (this.state.currentPage) {
                case 'qr_generator':
                    await this.initializeComponent('teacherQRGenerator', TeacherQRGenerator);
                    await this.initializeComponent('teacherManualEntry', TeacherManualEntry);
                    await this.initializeComponent('teacherAttendanceList', TeacherAttendanceList);
                    break;

                case 'qr_scanner':
                    await this.initializeComponent('studentQRScanner', StudentQRScanner);
                    break;

                case 'code_entry':
                    await this.initializeComponent('studentCodeEntry', StudentCodeEntry);
                    break;

                case 'manual_entry':
                    await this.initializeComponent('teacherManualEntry', TeacherManualEntry);
                    break;

                default:
                    this.log('No specific components to initialize for page: ' + this.state.currentPage, 'warn');
            }

            this.log('Components initialized successfully');
            return this.state.components;
        } catch (error) {
            this.log('Component initialization failed: ' + error.message, 'error');
            throw error;
        }
    }

    /**
     * Initialize a specific component
     * @param {string} name - Component name
     * @param {Class} ComponentClass - Component class
     * @returns {Promise} Promise that resolves with component instance
     */
    async initializeComponent(name, ComponentClass) {
        this.log(`Initializing component: ${name}`);

        // Skip if component already exists
        if (window[name]) {
            this.log(`Component ${name} already exists, using existing instance`);
            this.state.components[name] = window[name];
            return window[name];
        }

        try {
            // Create component with dependencies
            const component = new ComponentClass({
                debug: this.config.debug,
                socketManager: this.state.services.socketManager,
                eventManager: this.state.services.eventManager,
                apiService: this.state.services.apiService,
                appLoader: this.state.services.appLoader,
                scheduleId: this.state.scheduleId
            });

            // Store component
            window[name] = component;
            this.state.components[name] = component;

            return component;
        } catch (error) {
            this.log(`Error initializing component ${name}: ${error.message}`, 'error');
            throw error;
        }
    }

    /**
     * Get component by name
     * @param {string} name - Component name
     * @returns {Object|null} Component instance or null if not found
     */
    getComponent(name) {
        return this.state.components[name] || null;
    }

    /**
     * Get service by name
     * @param {string} name - Service name
     * @returns {Object|null} Service instance or null if not found
     */
    getService(name) {
        return this.state.services[name] || null;
    }

    /**
     * Detect current page from URL and DOM elements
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
     * Detect role from URL structure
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
     * @param {string} level - Log level (log, info, warn, error)
     * @param {*} data - Additional data to log
     */
    log(message, level = 'log', data) {
        if (!this.config.debug) return;

        AttendanceUtils.log(message, level, '[AttendanceInitializer]', true, data);
    }
}

// Initialize static instance property
AttendanceInitializer._instance = null;

// Create global instance
window.attendanceInitializer = AttendanceInitializer.getInstance();

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = AttendanceInitializer;
}