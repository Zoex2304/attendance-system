/**
 * AttendanceApiService.js
 * Centralized API service for the Attendance System
 * Implements Singleton pattern for API requests
 */

class AttendanceApiService {
    /**
     * Initialize the API service
     * Private constructor - use getInstance() instead
     */
    constructor() {
        // Check if an instance already exists
        if (AttendanceApiService._instance) {
            throw new Error("AttendanceApiService is a singleton. Use AttendanceApiService.getInstance() instead.");
        }
        
        // Set instance
        AttendanceApiService._instance = this;
        
        // API configuration
        this.config = {
            baseUrl: typeof BASE_URL !== 'undefined' ? BASE_URL : '/',
            debug: true,
            endpoints: AttendanceConfig.getConfig().api,
            defaultHeaders: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            }
        };
        
        // Request state
        this.state = {
            pendingRequests: {},
            lastErrors: {},
            cache: new Map()
        };
        
        // Bind methods
        this._bindMethods();
        
        // Log initialized
        this._log('AttendanceApiService initialized');
    }
    
    /**
     * Get the singleton instance
     * @returns {AttendanceApiService} The singleton instance
     */
    static getInstance() {
        if (!AttendanceApiService._instance) {
            AttendanceApiService._instance = new AttendanceApiService();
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
        this.submitCode = this.submitCode.bind(this);
        this.submitQR = this.submitQR.bind(this);
        this.recordManualAttendance = this.recordManualAttendance.bind(this);
        this.generateQRCode = this.generateQRCode.bind(this);
        this.getAttendanceData = this.getAttendanceData.bind(this);
        this._request = this._request.bind(this);
        this._buildUrl = this._buildUrl.bind(this);
        this._log = this._log.bind(this);
    }
    
    /**
     * Make a GET request
     * @param {string} endpoint - API endpoint
     * @param {Object} params - Query parameters
     * @param {Object} options - Request options
     * @returns {Promise} Promise that resolves with response data
     */
    async get(endpoint, params = {}, options = {}) {
        // Build URL with query parameters
        const url = this._buildUrl(endpoint, params);
        
        // Make request
        return this._request(url, {
            method: 'GET',
            ...options
        });
    }
    
    /**
     * Make a POST request
     * @param {string} endpoint - API endpoint
     * @param {Object} data - Post data
     * @param {Object} options - Request options
     * @returns {Promise} Promise that resolves with response data
     */
    async post(endpoint, data = {}, options = {}) {
        // Build URL
        const url = this._buildUrl(endpoint);
        
        // Format data as URL encoded string
        let body;
        if (typeof data === 'string') {
            body = data;
        } else {
            body = Object.entries(data)
                .map(([key, value]) => `${encodeURIComponent(key)}=${encodeURIComponent(value)}`)
                .join('&');
        }
        
        // Make request
        return this._request(url, {
            method: 'POST',
            body,
            ...options
        });
    }
    
    /**
     * Submit attendance code
     * @param {string} code - Attendance code
     * @returns {Promise} Promise that resolves with response data
     */
    async submitCode(code) {
        return this.post(this.config.endpoints.submitCode, { code });
    }
    
    /**
     * Submit QR code
     * @param {string} qrData - QR code data
     * @returns {Promise} Promise that resolves with response data
     */
    async submitQR(qrData) {
        return this.post(this.config.endpoints.submitQR, { qr_data: qrData });
    }
    
    /**
     * Record manual attendance
     * @param {string|number} scheduleId - Schedule ID
     * @param {string} studentNim - Student NIM
     * @returns {Promise} Promise that resolves with response data
     */
    async recordManualAttendance(scheduleId, studentNim) {
        return this.post(this.config.endpoints.recordManualAttendance, {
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
        return this.post(this.config.endpoints.generateQRCode, { schedule_id: scheduleId });
    }
    
    /**
     * Get attendance data
     * @param {string|number} scheduleId - Schedule ID
     * @param {boolean} forceRefresh - Force refresh from server (ignore cache)
     * @returns {Promise} Promise that resolves with response data
     */
    async getAttendanceData(scheduleId, forceRefresh = false) {
        // Create cache key
        const cacheKey = `attendance_${scheduleId}`;
        
        // Check cache if not forcing refresh
        if (!forceRefresh && this.state.cache.has(cacheKey)) {
            const cachedData = this.state.cache.get(cacheKey);
            // Only use cache if it's less than 30 seconds old
            const now = Date.now();
            if (now - cachedData.timestamp < 30000) {
                this._log('Using cached attendance data');
                return cachedData.data;
            }
        }
        
        // Fetch from server
        const response = await this.post(this.config.endpoints.getAttendanceData, { schedule_id: scheduleId });
        
        // Cache successful response
        if (response.status === 'success') {
            this.state.cache.set(cacheKey, {
                data: response,
                timestamp: Date.now()
            });
        }
        
        return response;
    }
    
    /**
     * Make a HTTP request with proper error handling
     * @private
     * @param {string} url - URL to request
     * @param {Object} options - Fetch options
     * @returns {Promise} Promise that resolves with response data
     */
    async _request(url, options = {}) {
        // Generate request ID for tracking
        const requestId = `${options.method || 'GET'}-${url}-${Date.now()}`;
        
        // Add default headers if not explicitly overridden
        const headers = {
            ...this.config.defaultHeaders,
            ...options.headers
        };
        
        // Log the request
        this._log(`API Request: ${options.method || 'GET'} ${url}`, 'info');
        
        try {
            // Track pending request
            this.state.pendingRequests[requestId] = true;
            
            // Make the request
            const response = await fetch(url, {
                ...options,
                headers
            });
            
            // Parse response as JSON
            let data;
            try {
                data = await response.json();
            } catch (parseError) {
                throw new Error(`Failed to parse response: ${parseError.message}`);
            }
            
            // Handle API error responses
            if (!response.ok || data.status === 'error') {
                const errorMessage = data.message || `Server error: ${response.status}`;
                this.state.lastErrors[url] = errorMessage;
                throw new Error(errorMessage);
            }
            
            // Request complete
            delete this.state.pendingRequests[requestId];
            
            return data;
        } catch (error) {
            // Request failed
            delete this.state.pendingRequests[requestId];
            
            // Log error
            this._log(`API Error: ${error.message}`, 'error');
            
            // Rethrow for caller to handle
            throw error;
        }
    }
    
    /**
     * Build a complete URL for an API endpoint
     * @private
     * @param {string} endpoint - API endpoint
     * @param {Object} params - Query parameters
     * @returns {string} Complete URL
     */
    _buildUrl(endpoint, params = {}) {
        // Use provided endpoint or construct from base URL
        let url = endpoint.startsWith('http') ? endpoint : this.config.baseUrl + endpoint;
        
        // Add query params
        if (Object.keys(params).length) {
            const queryString = Object.entries(params)
                .map(([key, value]) => `${encodeURIComponent(key)}=${encodeURIComponent(value)}`)
                .join('&');
                
            url += url.includes('?') ? `&${queryString}` : `?${queryString}`;
        }
        
        return url;
    }
    
    /**
     * Log helper with namespace
     * @private
     * @param {string} message - Message to log
     * @param {string} level - Log level (log, info, warn, error)
     */
    _log(message, level = 'log') {
        if (!this.config.debug) return;
        
        AttendanceUtils.log(message, level, '[API Service]');
    }
}

// Initialize static instance property
AttendanceApiService._instance = null;

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = AttendanceApiService;
} else {
    window.AttendanceApiService = AttendanceApiService; // Expose to global scope
}