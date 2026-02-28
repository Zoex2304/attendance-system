/**
 * UpdatedTeacherQRGenerator.js
 * Handles QR code generation for teacher attendance
 * Inherits from AttendanceBaseComponent with improved connection handling
 */

class TeacherQRGenerator extends AttendanceBaseComponent {
    /**
     * Initialize the QR generator
     * @param {Object} options - Configuration options
     */
    constructor(options = {}) {
        // Call parent constructor
        super(options);
        
        // Get config settings
        const config = AttendanceConfig.getConfig();
        const elementIds = config.elementIds.qrGenerator;
        
        // Component-specific configuration
        this.config = {
            ...this.config,
            generateButtonId: elementIds.generateButton,
            qrContainerId: elementIds.qrContainer,
            qrImageId: elementIds.qrImage,
            randomCodeId: elementIds.randomCode,
            expiryTimeId: elementIds.expiryTime,
            downloadButtonId: elementIds.downloadButton,
            errorContainerId: elementIds.errorContainer,
            errorMessageId: elementIds.errorMessage,
            settingsElementId: elementIds.settingsElement,
            scheduleStatusElementId: elementIds.scheduleStatusElement,
            loadingStateId: 'loadingState',
            activeScheduleInfoId: 'activeScheduleInfo',
            noActiveScheduleWarningId: 'noActiveScheduleWarning',
            ...options
        };
        
        // Component-specific state
        this.state = {
            ...this.state,
            scheduleId: null,
            autoRefresh: false,
            refreshInterval: 20, // Default 20 seconds
            countdownInterval: null,
            autoRefreshInterval: null,
            scheduleEndTime: null,
            scheduleEnded: false,
            consecutiveErrors: 0,
            isGenerating: false,
            lastQrData: null,
            uiState: 'loading' // 'loading', 'active', 'inactive', 'error'
        };
        
        // Constants
        this.MAX_CONSECUTIVE_ERRORS = 3; // Stop after 3 consecutive errors
        
        // DOM elements
        this.elements = {
            generateButton: document.getElementById(this.config.generateButtonId),
            qrContainer: document.getElementById(this.config.qrContainerId),
            qrImage: document.getElementById(this.config.qrImageId),
            randomCode: document.getElementById(this.config.randomCodeId),
            expiryTime: document.getElementById(this.config.expiryTimeId),
            downloadButton: document.getElementById(this.config.downloadButtonId),
            errorContainer: document.getElementById(this.config.errorContainerId),
            errorMessage: document.getElementById(this.config.errorMessageId),
            settingsElement: document.getElementById(this.config.settingsElementId),
            scheduleStatusElement: document.getElementById(this.config.scheduleStatusElementId),
            loadingState: document.getElementById(this.config.loadingStateId),
            activeScheduleInfo: document.getElementById(this.config.activeScheduleInfoId),
            noActiveScheduleWarning: document.getElementById(this.config.noActiveScheduleWarningId)
        };
        
        // Get API service singleton
        this.apiService = AttendanceApiService.getInstance();
        
        // Get connection manager singleton
        this.connectionManager = ConnectionManager.getInstance();
        
        // Bind methods
        this._bindMethods();
        
        // Initialize
        this.initialize();
    }
    
    /**
     * Bind component methods to this instance
     * @protected
     * @override
     */
    _bindMethods() {
        super._bindMethods();
        
        // Bind additional methods
        this.generateQR = this.generateQR.bind(this);
        this.setupAutoRefresh = this.setupAutoRefresh.bind(this);
        this.stopAllIntervals = this.stopAllIntervals.bind(this);
        this.checkScheduleEndTime = this.checkScheduleEndTime.bind(this);
        this.disableGenerator = this.disableGenerator.bind(this);
        this.updateScheduleStatusUI = this.updateScheduleStatusUI.bind(this);
        this.showError = this.showError.bind(this);
        this.updateUIState = this.updateUIState.bind(this);
        this.handleConnectionEvents = this.handleConnectionEvents.bind(this);
    }
    
    /**
     * Set up event handlers for UI elements
     */
    setupEventHandlers() {
        // Generate button click handler
        if (this.elements.generateButton) {
            this.elements.generateButton.addEventListener('click', () => {
                const scheduleId = this.elements.generateButton.dataset.scheduleId || this.state.scheduleId;
                if (scheduleId) {
                    this.generateQR(scheduleId);
                } else {
                    this.showError('No schedule ID found. Please select an active schedule.');
                }
            });
        }
        
        // Clean up intervals when leaving the page
        window.addEventListener('beforeunload', () => {
            this.stopAllIntervals();
        });
        
        // Setup connection manager events
        this.handleConnectionEvents();
    }
    
    /**
     * Handle connection events from ConnectionManager
     */
    handleConnectionEvents() {
        if (!this.connectionManager) return;
        
        // Schedule events (handled through the connection manager)
        this.connectionManager.on('onScheduleEvent', (event) => {
            const { type, data } = event;
            
            switch (type) {
                case 'scheduleEnded':
                    this.handleScheduleEnd(data.reason || 'Schedule has ended');
                    break;
                case 'scheduleStatusChanged':
                    if (data.status === 'deactivated' || data.status === 'deleted') {
                        this.handleScheduleEnd(data.message || `Schedule ${data.status}`);
                    }
                    break;
                case 'scheduleStateChanged':
                    if (!data.active) {
                        this.handleScheduleEnd(data.message || 'Schedule is no longer active');
                    }
                    break;
            }
        });
        
        // Connection events
        this.connectionManager.on('onConnect', () => {
            this.state.connectionStatus = 'connected';
            this.log('Connection established', 'info');
            
            // Join schedule room if we have a schedule ID
            if (this.state.scheduleId) {
                this.connectionManager.joinSchedule(this.state.scheduleId);
            }
        });
        
        this.connectionManager.on('onDisconnect', () => {
            this.state.connectionStatus = 'disconnected';
            this.log('Connection lost', 'warn');
        });
        
        this.connectionManager.on('onError', (data) => {
            this.state.connectionStatus = 'error';
            this.log(`Connection error: ${data.error}`, 'error');
        });
    }
    
    /**
     * Update UI state and visibility of elements
     * @param {string} state - New UI state ('loading', 'active', 'inactive', 'error')
     * @param {string} message - Optional message to display
     */
    updateUIState(state, message = null) {
        this.state.uiState = state;
        
        // Hide all states first
        this.hideElement(this.elements.loadingState);
        this.hideElement(this.elements.activeScheduleInfo);
        this.hideElement(this.elements.noActiveScheduleWarning);
        this.hideElement(this.elements.errorContainer);
        this.hideElement(this.elements.qrContainer);
        
        // Show appropriate state
        switch (state) {
            case 'loading':
                this.showElement(this.elements.loadingState);
                break;
                
            case 'active':
                this.showElement(this.elements.activeScheduleInfo);
                break;
                
            case 'inactive':
                this.showElement(this.elements.noActiveScheduleWarning);
                if (message) {
                    // Update warning message if element exists
                    const warningText = this.elements.noActiveScheduleWarning.querySelector('p');
                    if (warningText) {
                        warningText.textContent = message;
                    }
                }
                break;
                
            case 'error':
                if (message) {
                    this.showError(message);
                } else {
                    this.showError('An error occurred. Please refresh the page and try again.');
                }
                break;
        }
        
        this.log(`UI state updated to: ${state}`);
    }
    
    /**
     * Load settings from DOM or configuration
     */
    loadSettings() {
        if (this.elements.settingsElement) {
            // Get schedule ID from settings element
            if (this.elements.settingsElement.dataset.scheduleId) {
                this.state.scheduleId = this.elements.settingsElement.dataset.scheduleId;
                this.log('Schedule ID from settings: ' + this.state.scheduleId);
            }
            
            // Get auto-refresh setting from settings element
            if (this.elements.settingsElement.dataset.autoRefresh) {
                this.state.autoRefresh = this.elements.settingsElement.dataset.autoRefresh === 'true';
                this.log('Auto-refresh from settings: ' + this.state.autoRefresh);
            }
            
            // Get refresh interval from settings element
            if (this.elements.settingsElement.dataset.refreshInterval) {
                this.state.refreshInterval = parseInt(this.elements.settingsElement.dataset.refreshInterval);
                this.log('Refresh interval from settings: ' + this.state.refreshInterval);
            }
            
            // Get schedule end time from settings element
            if (this.elements.settingsElement.dataset.scheduleEnd) {
                this.state.scheduleEndTime = new Date(this.elements.settingsElement.dataset.scheduleEnd);
                this.log('Schedule end time from settings: ' + this.state.scheduleEndTime);
                
                // Set schedule end time in connection manager
                if (this.connectionManager && this.connectionManager.getEventManager()) {
                    this.connectionManager.getEventManager().setScheduleEndTime(this.state.scheduleEndTime);
                }
                
                // Check if schedule has already ended
                if (new Date() > this.state.scheduleEndTime) {
                    this.state.scheduleEnded = true;
                    this.disableGenerator('Schedule has ended. QR code generation is no longer available.');
                    this.updateScheduleStatusUI(false, 'ended', 'Schedule has ended');
                    this.updateUIState('inactive', 'This schedule has already ended.');
                }
            }
        }
        
        // Fallback: Get schedule ID from generate button
        if (!this.state.scheduleId && this.elements.generateButton && this.elements.generateButton.dataset.scheduleId) {
            this.state.scheduleId = this.elements.generateButton.dataset.scheduleId;
            this.log('Schedule ID from generate button: ' + this.state.scheduleId);
        }
        
        // Fallback: Get schedule ID from window
        if (!this.state.scheduleId && window.SCHEDULE_ID) {
            this.state.scheduleId = window.SCHEDULE_ID;
            this.log('Schedule ID from window.SCHEDULE_ID: ' + this.state.scheduleId);
        }
        
        // Hide error container initially
        this.hideElement(this.elements.errorContainer);
    }
    
    /**
     * Initialize the QR generator
     * @override
     */
    initialize() {
        this.log('Initializing Teacher QR Generator');
        
        // Set role to teacher in connection manager
        this.connectionManager.setRole('teacher');
        
        // Get settings from DOM or configuration
        this.loadSettings();
        
        // Set up event handlers
        this.setupEventHandlers();
        
        // Start with loading state
        this.updateUIState('loading');
        
        // Register schedule ID with connection manager if available
        if (this.state.scheduleId) {
            this.connectionManager.joinSchedule(this.state.scheduleId);
            
            // Auto-generate QR code on initialization if schedule ID is available and not ended
            if (!this.state.scheduleEnded) {
                this.log('Auto-generating QR code on page load...');
                
                // Brief delay to allow UI to render
                setTimeout(() => {
                    this.generateQR(this.state.scheduleId);
                    
                    // Set up auto-refresh interval if enabled
                    if (this.state.autoRefresh) {
                        this.setupAutoRefresh(this.state.scheduleId);
                        
                        // Check if schedule has ended every 15 seconds
                        const endTimeCheckInterval = setInterval(() => {
                            if (this.checkScheduleEndTime() || this.state.scheduleEnded || 
                                this.state.consecutiveErrors >= this.MAX_CONSECUTIVE_ERRORS) {
                                clearInterval(endTimeCheckInterval);
                            }
                        }, 15000);
                    }
                }, 500);
            } else {
                this.updateUIState('inactive', 'Schedule has ended');
            }
        } else {
            this.log('No schedule ID found, cannot generate QR code automatically', 'warn');
            this.updateUIState('inactive', 'No active schedule found');
        }
        
        // Mark as initialized
        this.state.initialized = true;
    }
    
    /**
     * Set up auto-refresh for QR code
     * @param {string} scheduleId The schedule ID
     */
    setupAutoRefresh(scheduleId) {
        if (this.state.autoRefreshInterval) {
            clearInterval(this.state.autoRefreshInterval);
        }
        
        this.state.autoRefreshInterval = setInterval(() => {
            // Only refresh if schedule hasn't ended and we're not having repeated errors
            if (!this.state.scheduleEnded && this.state.consecutiveErrors < this.MAX_CONSECUTIVE_ERRORS) {
                this.log('Auto-refreshing QR code...');
                this.generateQR(scheduleId);
            } else {
                // Stop the refresh interval
                this.stopAllIntervals();
            }
        }, this.state.refreshInterval * 1000);
    }
    
    /**
     * Stop all active intervals
     */
    stopAllIntervals() {
        if (this.state.autoRefreshInterval) {
            clearInterval(this.state.autoRefreshInterval);
            this.state.autoRefreshInterval = null;
        }
        
        if (this.state.countdownInterval) {
            clearInterval(this.state.countdownInterval);
            this.state.countdownInterval = null;
        }
    }
    
    /**
     * Check if schedule has ended
     * @returns {boolean} True if schedule has ended
     */
    checkScheduleEndTime() {
        if (this.state.scheduleEndTime) {
            const now = new Date();
            if (now >= this.state.scheduleEndTime) {
                this.stopAllIntervals();
                this.state.scheduleEnded = true;
                this.hideElement(this.elements.qrContainer);
                this.updateUIState('inactive', 'Schedule has ended. QR code generation is no longer available.');
                
                // Disable generate button
                this.disableGenerator('Schedule has ended');
                
                // Update UI to reflect schedule ended
                this.updateScheduleStatusUI(false, 'ended', 'Schedule has ended');
                return true;
            }
        }
        return false;
    }
    
    /**
     * Disable the generate button
     * @param {string} reason Reason for disabling
     */
    disableGenerator(reason) {
        if (this.elements.generateButton) {
            this.elements.generateButton.disabled = true;
            this.elements.generateButton.innerHTML = '<i class="fas fa-clock"></i> Schedule Ended';
            this.elements.generateButton.title = reason || 'Schedule has ended';
        }
    }
    
    /**
     * Update the schedule status UI elements
     * @param {boolean} active Is schedule active
     * @param {string} status Status code ('active', 'ended', 'deactivated', 'deleted')
     * @param {string} message Message to display
     */
    updateScheduleStatusUI(active, status, message) {
        // Update schedule status element if it exists
        if (this.elements.scheduleStatusElement) {
            // Remove all status badges
            const oldBadges = this.elements.scheduleStatusElement.querySelectorAll('.badge');
            oldBadges.forEach(badge => badge.remove());
            
            // Update status UI based on active state
            if (active) {
                // Show active status
                const badge = document.createElement('span');
                badge.className = 'badge bg-light text-primary me-2';
                badge.textContent = 'Active Schedule';
                this.elements.scheduleStatusElement.appendChild(badge);
            } else {
                // Show inactive status
                const badge = document.createElement('span');
                badge.className = 'badge bg-warning me-2';
                badge.textContent = status === 'ended' ? 'Schedule Ended' :
                    status === 'deactivated' ? 'Schedule Deactivated' :
                        status === 'deleted' ? 'Schedule Deleted' : 'Inactive Schedule';
                this.elements.scheduleStatusElement.appendChild(badge);
                
                // Hide the schedule action dropdown if it exists
                const dropdown = this.elements.scheduleStatusElement.querySelector('.dropdown');
                if (dropdown) {
                    dropdown.classList.add('d-none');
                }
            }
        }
        
        // Disable generate button if inactive
        if (!active && this.elements.generateButton) {
            this.disableGenerator(message);
        }
        
        // Also hide manual entry button if schedule is not active
        const manualEntryBtn = document.getElementById('manual-entry-btn');
        if (!active && manualEntryBtn) {
            manualEntryBtn.style.display = 'none';
        }
    }
    
    /**
     * Generate QR code for the given schedule
     * @param {string} scheduleId The schedule ID
     */
    generateQR(scheduleId) {
        // Don't try to generate if schedule has ended or too many errors
        if (this.state.scheduleEnded || this.state.consecutiveErrors >= this.MAX_CONSECUTIVE_ERRORS) {
            this.stopAllIntervals();
            return;
        }
        
        // Don't generate if already generating
        if (this.state.isGenerating) {
            this.log('Already generating QR code, ignoring request');
            return;
        }
        
        // Clear previous countdown
        if (this.state.countdownInterval) {
            clearInterval(this.state.countdownInterval);
        }
        
        // Show loading state
        this.state.isGenerating = true;
        this.updateUIState('active'); // Show the active schedule info container
        
        if (this.elements.generateButton) {
            this.elements.generateButton.disabled = true;
            this.elements.generateButton.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Generating...';
        }
        
        // Hide previous errors
        this.hideElement(this.elements.errorContainer);
        
        this.log('Generating QR code for schedule: ' + scheduleId);
        
        // Use API service to generate QR code
        this.apiService.generateQRCode(scheduleId)
            .then(data => {
                // Re-enable generate button and reset state
                this.state.isGenerating = false;
                if (this.elements.generateButton) {
                    this.elements.generateButton.disabled = false;
                    this.elements.generateButton.innerHTML = '<i class="fas fa-qrcode me-2"></i> Generate QR Code';
                }
                
                // Reset error counter on success
                this.state.consecutiveErrors = 0;
                
                // Store schedule data for UI updates
                this.state.lastQrData = data;
                
                // Store schedule end time for checking
                if (data.schedule && data.schedule.end_time) {
                    const endTimeStr = data.schedule.date ? 
                        `${data.schedule.date} ${data.schedule.end_time}` : 
                        data.schedule.end_time;
                    
                    try {
                        const endTime = new Date(endTimeStr.replace(/-/g, '/'));
                        
                        // If current time is past end time, stop refreshing
                        const now = new Date();
                        if (now > endTime) {
                            this.handleScheduleEnd('Schedule has ended. QR code generation is no longer available.');
                            return;
                        }
                        
                        this.state.scheduleEndTime = endTime;
                        
                        // Update schedule end time in connection manager
                        if (this.connectionManager && this.connectionManager.getEventManager()) {
                            this.connectionManager.getEventManager().setScheduleEndTime(this.state.scheduleEndTime);
                        }
                    } catch (error) {
                        this.log('Error parsing schedule end time: ' + error.message, 'warn');
                    }
                }
                
                // Update schedule details in the UI
                if (data.schedule) {
                    const scheduleDetails = document.getElementById('scheduleDetails');
                    if (scheduleDetails) {
                        const { course, name, date, time, end_time } = data.schedule;
                        scheduleDetails.innerHTML = `
                            <h5 class="mb-2">${course || 'Unnamed Course'}</h5>
                            <p class="mb-1"><strong>Schedule:</strong> ${name || 'N/A'}</p>
                            <p class="mb-1"><strong>Date:</strong> ${date || 'Today'}</p>
                            <p class="mb-1"><strong>Time:</strong> ${time || 'N/A'} - ${end_time || 'N/A'}</p>
                        `;
                    }
                }
                
                // Display QR code
                if (this.elements.qrImage) {
                    this.elements.qrImage.src = data.qr_code.qr_image;
                    this.elements.qrImage.alt = "QR Code for schedule " + data.schedule.name;
                }
                
                // Display random code
                if (this.elements.randomCode) {
                    this.elements.randomCode.textContent = data.qr_code.random_code;
                }
                
                // Set the download link
                if (this.elements.downloadButton) {
                    this.elements.downloadButton.href = data.qr_code.qr_image;
                    this.elements.downloadButton.download = "attendance_qr_" + 
                        data.schedule.name.replace(/[^a-z0-9]/gi, '_').toLowerCase() + ".png";
                }
                
                // Update UI state to show active schedule
                this.updateUIState('active');
                
                // Show QR container
                this.showElement(this.elements.qrContainer);
                
                // Start countdown
                let timeLeft = Math.floor(data.qr_code.expiry_time);
                
                // Use refresh interval if auto-refresh is enabled
                if (this.state.autoRefresh) {
                    timeLeft = this.state.refreshInterval;
                    
                    // Update refresh interval display
                    const refreshIntervalElement = document.getElementById('refreshInterval');
                    if (refreshIntervalElement) {
                        refreshIntervalElement.textContent = this.state.refreshInterval;
                    }
                }
                
                if (this.elements.expiryTime) {
                    this.elements.expiryTime.textContent = timeLeft;
                }
                
                this.state.countdownInterval = setInterval(() => {
                    timeLeft--;
                    
                    if (this.elements.expiryTime) {
                        this.elements.expiryTime.textContent = timeLeft;
                        
                        // Visual indication when time is running low
                        if (timeLeft <= 5) {
                            this.elements.expiryTime.classList.add('text-danger', 'fw-bold');
                        } else {
                            this.elements.expiryTime.classList.remove('text-danger', 'fw-bold');
                        }
                    }
                    
                    if (timeLeft <= 0) {
                        clearInterval(this.state.countdownInterval);
                        
                        // If not auto-refresh, hide the QR code when expired
                        if (!this.state.autoRefresh) {
                            this.hideElement(this.elements.qrContainer);
                            this.showError('QR code has expired. Generate a new one.');
                        }
                    }
                }, 1000);
            })
            .catch(error => {
                // Reset state
                this.state.isGenerating = false;
                this.log('Error fetching QR code: ' + error.message, 'error');
                
                // Re-enable generate button
                if (this.elements.generateButton) {
                    this.elements.generateButton.disabled = false;
                    this.elements.generateButton.innerHTML = '<i class="fas fa-qrcode me-2"></i> Generate QR Code';
                }
                
                // Increment error counter
                this.state.consecutiveErrors++;
                
                // Check if the error indicates the schedule has ended
                if (error.message.toLowerCase().includes('schedule has ended') || 
                    error.message.toLowerCase().includes('schedule is not active')) {
                    this.handleScheduleEnd(error.message);
                    return;
                }
                
                // If too many consecutive errors, stop trying
                if (this.state.consecutiveErrors >= this.MAX_CONSECUTIVE_ERRORS) {
                    this.stopAllIntervals();
                    this.updateUIState('error', 'Stopped refreshing due to repeated errors. Please reload the page if needed.');
                } else {
                    // Show error but keep UI in active state
                    this.updateUIState('active');
                    this.showError(error.message || 'Failed to generate QR code.');
                }
            });
    }
    
    /**
     * Show error message
     * @param {string} message Error message to display
     */
    showError(message) {
        if (this.elements.errorContainer && this.elements.errorMessage) {
            this.elements.errorMessage.textContent = message;
            this.showElement(this.elements.errorContainer);
        }
    }
    
    /**
     * Handle schedule end event
     * @override
     * @param {string} reason - Reason for schedule ending
     */
    handleScheduleEnd(reason) {
        super.handleScheduleEnd(reason);
        
        this.stopAllIntervals();
        this.state.scheduleEnded = true;
        this.hideElement(this.elements.qrContainer);
        this.updateUIState('inactive', reason || 'Schedule has ended. QR code generation is no longer available.');
        
        // Disable generate button
        this.disableGenerator(reason || 'Schedule has ended');
        
        // Update UI to reflect schedule ended
        this.updateScheduleStatusUI(false, 'ended', reason || 'Schedule has ended');
    }
    
    /**
     * Clean up resources
     * @override
     */
    destroy() {
        // Stop all intervals
        this.stopAllIntervals();
        
        // Remove event listeners
        if (this.elements.generateButton) {
            this.elements.generateButton.removeEventListener('click', this.generateQR);
        }
        
        // Call parent destroy
        super.destroy();
    }
}

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = TeacherQRGenerator;
} else {
    window.TeacherQRGenerator = TeacherQRGenerator; // Expose to global scope
}