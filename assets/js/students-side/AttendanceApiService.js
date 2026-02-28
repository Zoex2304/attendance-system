/**
 * AttendanceApiService.js
 * Central API service for the Attendance System
 * Handles all requests to the server with proper error handling and caching
 */

class AttendanceApiService {
    /**
     * Private constructor - use getInstance() instead
     * @param {Object} options - Configuration options
     */
    constructor(options = {}) {
        // Singleton pattern implementation
        if (AttendanceApiService._instance) {
            console.info('[AttendanceApiService] Returning existing instance');
            return AttendanceApiService._instance;
        }

        // Store instance
        AttendanceApiService._instance = this;

        // Configuration with defaults
        this.config = {
            debug: AttendanceConfig.isDebugMode(),
            baseUrl: typeof BASE_URL !== 'undefined' ? BASE_URL : '/',
            throttle: 2000, // 2 seconds default throttle for requests
            cache: true,
            cacheLifetime: 30000, // 30 second cache lifetime
            defaultHeaders: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            endpoints: AttendanceConfig.getConfig().api,
            ...options
        };

        // State
        this.state = {
            activeRequests: new Map(),
            cachedResponses: new Map(),
            lastErrors: new Map(),
            throttledRequests: {}
        };

        // Bind methods to this instance
        this._bindMethods();

        // Log initialization
        this.log('AttendanceApiService initialized');
    }

    /**
     * Get the singleton instance
     * @param {Object} options - Configuration options (used only for first instantiation)
     * @returns {AttendanceApiService} The singleton instance
     */
    static getInstance(options = {}) {
        if (!AttendanceApiService._instance) {
            return new AttendanceApiService(options);
        }
        return AttendanceApiService._instance;
    }

    /**
     * Bind methods to this instance
     * @private
     */
    _bindMethods() {
        this.get = this.get.bind(this);
        this.post = this.post.bind(this);
        this.request = this.request.bind(this);
        this.throttle = this.throttle.bind(this);
        this.clearCache = this.clearCache.bind(this);
        this.submitCode = this.submitCode.bind(this);
        this.submitQR = this.submitQR.bind(this);
        this.recordManualAttendance = this.recordManualAttendance.bind(this);
        this.generateQRCode = this.generateQRCode.bind(this);
        this.getAttendanceData = this.getAttendanceData.bind(this);
        this._getCacheKey = this._getCacheKey.bind(this);
        this._processResponse = this._processResponse.bind(this);
        this._formatURLParameters = this._formatURLParameters.bind(this);
        this.log = this.log.bind(this);
        this.checkStudentSchedule = this.checkStudentSchedule.bind(this);
    }

    /**
     * Execute a GET request
     * @param {string} url - URL to request
     * @param {Object} params - Query parameters
     * @param {Object} options - Request options
     * @returns {Promise} Promise that resolves with response data
     */
    async get(url, params = {}, options = {}) {
        // Build full URL with query parameters
        let fullUrl = url;

        if (Object.keys(params).length > 0) {
            const queryString = this._formatURLParameters(params);
            fullUrl += (url.includes('?') ? '&' : '?') + queryString;
        }

        // Execute request
        return this.request(fullUrl, {
            method: 'GET',
            ...options
        });
    }

    /**
     * Execute a POST request
     * @param {string} url - URL to request
     * @param {Object|string|FormData} data - POST data
     * @param {Object} options - Request options
     * @returns {Promise} Promise that resolves with response data
     */
    async post(url, data = {}, options = {}) {
        // Add request options
        const requestOptions = {
            method: 'POST',
            ...options
        };

        // Format data appropriately
        if (data instanceof FormData) {
            // FormData should be sent as is
            requestOptions.body = data;
            // Don't set Content-Type for FormData, browser will set it with boundary
            delete requestOptions.headers?.['Content-Type'];
        } else if (typeof data === 'string') {
            // String data - pass as is
            requestOptions.body = data;
        } else {
            // Object data - encode as URL parameters
            requestOptions.body = this._formatURLParameters(data);
        }

        // Execute request
        return this.request(url, requestOptions);
    }

    /**
     * Format object as URL parameters string
     * @private
     * @param {Object} params - Parameters object
     * @returns {string} URL encoded parameter string
     */
    _formatURLParameters(params) {
        return Object.entries(params)
            .map(([key, value]) => {
                if (value === null || value === undefined) {
                    return encodeURIComponent(key);
                }
                return `${encodeURIComponent(key)}=${encodeURIComponent(value)}`;
            })
            .join('&');
    }

    /**
     * Execute a request with caching and error handling
     * @param {string} url - URL to request
     * @param {Object} options - Request options
     * @returns {Promise} Promise that resolves with response data
     */
    async request(url, options = {}) {
        // Generate request key for tracking
        const requestKey = `${options.method || 'GET'}-${url}`;

        // Check cache first (for GET requests)
        if (this.config.cache && (options.method === 'GET' || options.method === undefined)) {
            const cachedResponse = this.state.cachedResponses.get(requestKey);
            if (cachedResponse && (Date.now() - cachedResponse.timestamp) < this.config.cacheLifetime) {
                this.log(`Using cached response for ${requestKey}`, 'info');
                return cachedResponse.data;
            }
        }

        // Check if request is already in progress
        if (this.state.activeRequests.has(requestKey)) {
            this.log(`Request ${requestKey} already in progress, returning existing promise`, 'info');
            return this.state.activeRequests.get(requestKey);
        }

        // Apply default headers
        const headers = {
            ...this.config.defaultHeaders,
            ...options.headers
        };

        // Create request promise
        const requestPromise = new Promise(async (resolve, reject) => {
            try {
                this.log(`Executing ${options.method || 'GET'} request to ${url}`, 'info');

                // Set up request timeout
                const controller = new AbortController();
                const timeoutId = setTimeout(() => controller.abort(), 15000); // 15 second timeout

                // Execute request
                const response = await fetch(url, {
                    ...options,
                    headers,
                    signal: controller.signal
                });

                // Clear timeout
                clearTimeout(timeoutId);

                // Process response
                const result = await this._processResponse(response);

                // Cache successful GET responses
                if (this.config.cache && (options.method === 'GET' || options.method === undefined) && result.status === 'success') {
                    this.state.cachedResponses.set(requestKey, {
                        data: result,
                        timestamp: Date.now()
                    });
                }

                resolve(result);
            } catch (error) {
                // Store error
                this.state.lastErrors.set(requestKey, error);

                this.log(`Request error for ${url}: ${error.message}`, 'error');
                reject(error);
            } finally {
                // Remove from active requests
                this.state.activeRequests.delete(requestKey);
            }
        });

        // Store promise
        this.state.activeRequests.set(requestKey, requestPromise);

        return requestPromise;
    }

    /**
     * Process response from fetch
     * @private
     * @param {Response} response - Fetch Response object
     * @returns {Promise} Promise that resolves with processed data
     */
    async _processResponse(response) {
        try {
            // First check content type
            const contentType = response.headers.get('content-type');
            
            // Get response text
            const text = await response.text();

            // Detect if we got HTML instead of JSON (server error page)
            if (!contentType || !contentType.includes('application/json')) {
                if (text.trim().startsWith('<!DOCTYPE') || text.trim().startsWith('<html') || text.trim().startsWith('<div')) {
                    throw new Error(`Server returned HTML error page instead of JSON: ${text.substring(0, 100)}...`);
                }
            }

            // Try to parse as JSON
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                throw new Error(`Invalid JSON response: ${text.substring(0, 100)}...`);
            }

            // Check for error response codes
            if (!response.ok) {
                const errorMsg = data && data.message ? data.message : `Server error: ${response.status} ${response.statusText}`;
                const error = new Error(errorMsg);
                error.status = response.status;
                error.response = data;
                throw error;
            }

            return data;

        } catch (error) {
            if (response && response.status) {
                error.status = response.status;
            }
            throw error;
        }
    }

    /**
     * Create a throttled version of a function
     * @param {Function} fn - Function to throttle
     * @param {number} limit - Throttle timeout in milliseconds
     * @returns {Function} Throttled function
     */
    throttle(fn, limit = this.config.throttle) {
        let lastCall = 0;
        let timeoutId = null;

        return function (...args) {
            const context = this;
            const now = Date.now();

            if (timeoutId) {
                clearTimeout(timeoutId);
            }

            if (now - lastCall >= limit) {
                lastCall = now;
                return fn.apply(context, args);
            }

            return new Promise((resolve, reject) => {
                timeoutId = setTimeout(() => {
                    lastCall = Date.now();
                    try {
                        const result = fn.apply(context, args);
                        resolve(result);
                    } catch (error) {
                        reject(error);
                    }
                }, limit - (now - lastCall));
            });
        };
    }

    /**
     * Clear all cached responses
     */
    clearCache() {
        this.state.cachedResponses.clear();
        this.log('Cache cleared');
    }

    /**
     * Get cache key for a request
     * @private
     * @param {string} endpoint - API endpoint
     * @param {Object} params - Request parameters
     * @returns {string} Cache key
     */
    _getCacheKey(endpoint, params = {}) {
        const paramsString = Object.entries(params)
            .sort((a, b) => a[0].localeCompare(b[0]))
            .map(([key, value]) => `${key}=${value}`)
            .join('&');

        return `${endpoint}?${paramsString}`;
    }

    /**
     * Check student schedule
     * @returns {Promise} Promise that resolves with schedule data
     */
    async checkStudentSchedule() {
        const url = this.config.endpoints.checkStudentSchedule;
        // Using GET method since we're only requesting data
        return this.get(url);
    }

    /**
     * Submit attendance code
     * @param {string} scheduleId - The ID of the schedule
     * @param {string} code - Attendance code
     * @returns {Promise} Promise that resolves with response data
     */
    async submitCode(scheduleId, code) {
        if (!scheduleId || !code) {
            throw new Error('Schedule ID and Attendance code are required');
        }

        const url = this.config.endpoints.submitCode;
        return this.post(url, { 
            schedule_id: scheduleId, 
            attendance_code: code 
        });
    }

    /**
     * Submit QR code data
     * @param {string} qrData - QR code data
     * @returns {Promise<object>} Promise that resolves with response data
     */
    async submitQR(qrData) {
        if (!qrData) {
            throw new Error('QR code data is required');
        }

        const url = this.config.endpoints.submitQR;
        return this.post(url, { qr_data: qrData });
    }

    /**
     * Record manual attendance
     * @param {string|number} scheduleId - Schedule ID
     * @param {string} studentNim - Student NIM
     * @returns {Promise} Promise that resolves with response data
     */
    async recordManualAttendance(scheduleId, studentNim) {
        if (!scheduleId || !studentNim) {
            throw new Error('Schedule ID and Student NIM are required');
        }

        const url = this.config.endpoints.recordManualAttendance;
        return this.post(url, {
            schedule_id: scheduleId,
            student_nim: studentNim
        });
    }

    /**
     * Generate QR code
     * @param {string|number} scheduleId - Schedule ID
     * @returns {Promise} Promise that resolves with response data
     */
    async generateQRCode(scheduleId) {
        if (!scheduleId) {
            throw new Error('Schedule ID is required');
        }

        const url = this.config.endpoints.generateQRCode;
        return this.post(url, { schedule_id: scheduleId });
    }

    /**
     * Get attendance data
     * @param {string|number} scheduleId - Schedule ID
     * @param {boolean} forceRefresh - Force refresh from server
     * @returns {Promise} Promise that resolves with response data
     */
    async getAttendanceData(scheduleId, forceRefresh = false) {
        if (!scheduleId) {
            throw new Error('Schedule ID is required');
        }

        const url = this.config.endpoints.getAttendanceData;
        const cacheKey = this._getCacheKey(url, { schedule_id: scheduleId });

        // Check cache first unless force refresh
        if (!forceRefresh && this.config.cache) {
            const cachedResponse = this.state.cachedResponses.get(cacheKey);
            if (cachedResponse && (Date.now() - cachedResponse.timestamp) < this.config.cacheLifetime) {
                this.log(`Using cached attendance data for schedule ${scheduleId}`, 'info');
                return cachedResponse.data;
            }
        }

        // Fetch from server
        const result = await this.post(url, { schedule_id: scheduleId });

        // Cache result if successful
        if (this.config.cache && result.status === 'success') {
            this.state.cachedResponses.set(cacheKey, {
                data: result,
                timestamp: Date.now()
            });
        }

        return result;
    }

    /**
     * Log helper method
     * @param {string} message - Message to log
     * @param {string} level - Log level (log, info, warn, error)
     * @param {*} data - Additional data to log
     */
    log(message, level = 'log', data) {
        if (!this.config.debug) return;
        AttendanceUtils.log(message, level, '[API Service]', this.config.debug, data);
    }
}

// Initialize static instance property
AttendanceApiService._instance = null;

// Create global instance
window.attendanceApiService = AttendanceApiService.getInstance();

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = AttendanceApiService;
}