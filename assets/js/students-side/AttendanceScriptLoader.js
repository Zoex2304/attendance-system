/**
 * AttendanceScriptLoader.js
 * Manages proper loading of all Attendance System scripts in the correct order
 */

const AttendanceScriptLoader = {
    /**
     * Configuration
     */
    config: {
        debug: true,
        baseUrl: '',
        dependencies: {
            // External dependencies
            'socket.io': 'https://cdn.socket.io/4.5.0/socket.io.min.js',
            'sweetalert2': 'https://cdn.jsdelivr.net/npm/sweetalert2@11',
            'html5-qrcode': 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js'
        },
        scripts: [
            // Core files (must be loaded first)
            { name: 'AttendanceConfig', path: 'assets/js/students-side/AttendanceConfig.js' },
            { name: 'AttendanceUtils', path: 'assets/js/students-side/AttendanceUtils.js' },

            // Services (loaded after core)
            { name: 'SocketManager', path: 'assets/js/students-side/SocketManager.js' },
            { name: 'AttendanceApiService', path: 'assets/js/students-side/AttendanceApiService.js' },
            { name: 'AttendanceEventManager', path: 'assets/js/students-side/AttendanceEventManager.js' },
            { name: 'AppLoader', path: 'assets/js/students-side/AppLoader.js' },

            // Base classes
            { name: 'BaseComponent', path: 'assets/js/students-side/BaseComponent.js' },

            // Components (loaded after base classes)
            { name: 'StudentQRScanner', path: 'assets/js/students-side/StudentQRScanner.js', condition: 'qr_scanner' },
            { name: 'StudentCodeEntry', path: 'assets/js/students-side/StudentCodeEntry.js', condition: 'code_entry' },
            { name: 'TeacherQRGenerator', path: 'assets/js/students-side/TeacherQRGenerator.js', condition: 'qr_generator' },
            { name: 'TeacherManualEntry', path: 'assets/js/students-side/TeacherManualEntry.js', condition: 'manual_entry,qr_generator' },
            { name: 'TeacherAttendanceList', path: 'assets/js/students-side/TeacherAttendanceList.js', condition: 'qr_generator' },
            // Controllers (loaded after components)
            { name: 'AttendanceController', path: 'assets/js/students-side/AttendanceController.js' },

            // Initializer (loaded after controller)
            { name: 'AttendanceInitializer', path: 'assets/js/students-side/AttendanceInitializer.js' },

            // Main system (loaded last)
            { name: 'AttendanceSystem', path: 'assets/js/students-side/AttendanceSystem.js' }
        ]
    },

    /**
     * State
     */
    state: {
        loaded: {},
        loading: {},
        failed: {},
        currentPage: null
    },

    /**
     * Detect current page from URL and DOM elements
     * @returns {string} Page type
     */
    detectCurrentPage: function () {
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
        if (document.getElementById('qr-reader')) {
            return 'qr_scanner';
        } else if (document.getElementById('attendance-code-form')) {
            return 'code_entry';
        } else if (document.getElementById('generateQrBtn')) {
            return 'qr_generator';
        } else if (document.getElementById('manual-entry-btn')) {
            return 'manual_entry';
        }

        // Default to unknown
        return 'unknown';
    },

    /**
     * Check if script should be loaded for current page
     * @param {Object} script - Script configuration
     * @returns {boolean} Should load
     */
    shouldLoadScript: function (script) {
        // Always load if no condition
        if (!script.condition) {
            return true;
        }

        // Check condition against current page
        const conditions = script.condition.split(',');
        return conditions.includes(this.state.currentPage);
    },

    /**
     * Load a script
     * @param {Object} script - Script configuration
     * @returns {Promise} Promise that resolves when script is loaded
     */
    loadScript: function (script) {
        return new Promise((resolve, reject) => {
            // Skip if already loaded
            if (this.state.loaded[script.name]) {
                resolve(script);
                return;
            }

            // Skip if already loading
            if (this.state.loading[script.name]) {
                // Wait for loading to complete
                const checkInterval = setInterval(() => {
                    if (this.state.loaded[script.name]) {
                        clearInterval(checkInterval);
                        resolve(script);
                    } else if (this.state.failed[script.name]) {
                        clearInterval(checkInterval);
                        reject(new Error(`Failed to load script: ${script.name}`));
                    }
                }, 100);
                return;
            }

            // Mark as loading
            this.state.loading[script.name] = true;

            // Create script element
            const scriptElement = document.createElement('script');
            scriptElement.type = 'text/javascript';
            scriptElement.src = this.config.baseUrl + script.path;

            // Set load handlers
            scriptElement.onload = () => {
                this.state.loaded[script.name] = true;
                delete this.state.loading[script.name];
                this.log(`Script loaded: ${script.name}`);
                resolve(script);
            };

            scriptElement.onerror = () => {
                delete this.state.loading[script.name];
                this.state.failed[script.name] = true;
                this.log(`Failed to load script: ${script.name}`, 'error');
                reject(new Error(`Failed to load script: ${script.name}`));
            };

            // Add to document
            document.head.appendChild(scriptElement);
        });
    },

    /**
     * Load a dependency
     * @param {string} name - Dependency name
     * @returns {Promise} Promise that resolves when dependency is loaded
     */
    loadDependency: function (name) {
        return new Promise((resolve, reject) => {
            // Skip if already loaded
            if (this.state.loaded[name]) {
                resolve(name);
                return;
            }

            // Skip if already loading
            if (this.state.loading[name]) {
                // Wait for loading to complete
                const checkInterval = setInterval(() => {
                    if (this.state.loaded[name]) {
                        clearInterval(checkInterval);
                        resolve(name);
                    } else if (this.state.failed[name]) {
                        clearInterval(checkInterval);
                        reject(new Error(`Failed to load dependency: ${name}`));
                    }
                }, 100);
                return;
            }

            // Get dependency URL
            const url = this.config.dependencies[name];
            if (!url) {
                reject(new Error(`Unknown dependency: ${name}`));
                return;
            }

            // Mark as loading
            this.state.loading[name] = true;

            // Create script element
            const scriptElement = document.createElement('script');
            scriptElement.type = 'text/javascript';
            scriptElement.src = url;

            // Set load handlers
            scriptElement.onload = () => {
                this.state.loaded[name] = true;
                delete this.state.loading[name];
                this.log(`Dependency loaded: ${name}`);
                resolve(name);
            };

            scriptElement.onerror = () => {
                delete this.state.loading[name];
                this.state.failed[name] = true;
                this.log(`Failed to load dependency: ${name}`, 'error');
                reject(new Error(`Failed to load dependency: ${name}`));
            };

            // Add to document
            document.head.appendChild(scriptElement);
        });
    },

    /**
     * Load all required scripts in the correct order
     * @returns {Promise} Promise that resolves when all scripts are loaded
     */
    loadScripts: async function () {
        this.log('Loading scripts...');

        try {
            // Set current page
            this.state.currentPage = this.detectCurrentPage();
            this.log(`Detected page: ${this.state.currentPage}`);

            // Load dependencies first
            const dependencies = Object.keys(this.config.dependencies);
            for (const dependency of dependencies) {
                await this.loadDependency(dependency);
            }

            // Load scripts in order
            for (const script of this.config.scripts) {
                // Skip if not needed for current page
                if (!this.shouldLoadScript(script)) {
                    this.log(`Skipping script for current page: ${script.name}`);
                    continue;
                }

                await this.loadScript(script);
            }

            this.log('All scripts loaded successfully');
            return true;
        } catch (error) {
            this.log(`Script loading failed: ${error.message}`, 'error');
            throw error;
        }
    },

    /**
     * Initialize the script loader
     * @param {Object} options - Configuration options
     * @returns {Promise} Promise that resolves when all scripts are loaded
     */
    initialize: async function (options = {}) {
        // Merge options with default config
        if (options.baseUrl) {
            this.config.baseUrl = options.baseUrl;
        } else if (typeof BASE_URL !== 'undefined') {
            this.config.baseUrl = BASE_URL;
        }

        if (options.debug !== undefined) {
            this.config.debug = options.debug;
        }

        if (options.scripts) {
            this.config.scripts = options.scripts;
        }

        if (options.dependencies) {
            this.config.dependencies = {
                ...this.config.dependencies,
                ...options.dependencies
            };
        }

        // Load all scripts
        return this.loadScripts();
    },

    /**
     * Log helper method
     * @param {string} message - Message to log
     * @param {string} level - Log level (log, info, warn, error)
     */
    log: function (message, level = 'log') {
        if (!this.config.debug) return;

        const prefix = '[AttendanceScriptLoader]';

        switch (level) {
            case 'info':
                console.info(prefix, message);
                break;
            case 'warn':
                console.warn(prefix, message);
                break;
            case 'error':
                console.error(prefix, message);
                break;
            default:
                console.log(prefix, message);
        }
    }
};

// Auto-initialize on DOMContentLoaded
document.addEventListener('DOMContentLoaded', function () {
    // Check if BASE_URL is defined
    const baseUrl = typeof BASE_URL !== 'undefined' ? BASE_URL : '';

    // Initialize script loader
    AttendanceScriptLoader.initialize({
        baseUrl: baseUrl
    }).catch(error => {
        console.error('[AttendanceScriptLoader] Initialization failed:', error);
    });
});