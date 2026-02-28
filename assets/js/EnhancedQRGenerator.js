/**
 * Enhanced QR Code Generator for Attendance System
 * Improved version with better schedule state handling, real-time updates, and UI improvements
 * Updated to work with course_schedules instead of attendance_sessions
 * MODIFIED: Auto-generates QR code on initialization without requiring button click
 */
class EnhancedQRGenerator {
    /**
     * Initialize the QR code generator
     * @param {Object} options - Configuration options
     */
    constructor(options = {}) {
        // Default configuration
        this.config = {
            generateButtonId: 'generateQrBtn',
            qrContainerId: 'qrContainer',
            qrImageId: 'qrImage',
            randomCodeId: 'randomCode',
            expiryTimeId: 'expiryTime',
            downloadButtonId: 'downloadQrBtn',
            errorContainerId: 'qrErrorContainer',
            errorMessageId: 'qrErrorMessage',
            settingsElementId: 'qrSettings',
            scheduleStatusElementId: 'scheduleStatusContainer', // Changed from sessionStatusElementId
            debug: true,
            socketManager: window.socketManager,
            eventManager: window.attendanceEventManager,
            ...options
        };
        // Get DOM elements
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
            scheduleStatusElement: document.getElementById(this.config.scheduleStatusElementId) // Changed from sessionStatusElement
        };
        // State
        this.state = {
            scheduleId: null, // Changed from sessionId
            autoRefresh: false,
            refreshInterval: 20, // Default 20 seconds
            countdownInterval: null,
            autoRefreshInterval: null,
            scheduleEndTime: null, // Changed from sessionEndTime
            scheduleEnded: false, // Changed from sessionEnded
            consecutiveErrors: 0,
            isGenerating: false,
            lastQrData: null,
            scheduleActive: true  // Changed from sessionActive
        };
        // Constants
        this.MAX_CONSECUTIVE_ERRORS = 3; // Stop after 3 consecutive errors
        // Initialize
        this.initialize();
    }

    /**
     * Initialize the QR generator
     */
    initialize() {
        this.log('Initializing Enhanced QR Generator');
        // Get settings from DOM or configuration
        this.loadSettings();
        // Setup event manager if available
        this.setupEventManager();
        // Set up event handlers
        this.setupEventHandlers();
        
        // MODIFIED: Always generate QR code on initialization if schedule ID is available
        if (this.state.scheduleId) {
            this.log('Auto-generating QR code on page load...');
            this.generateQR(this.state.scheduleId);
            
            // Set up auto-refresh interval
            if (this.state.autoRefresh && !this.state.scheduleEnded) {
                this.setupAutoRefresh(this.state.scheduleId);
                // Check if schedule has ended every 15 seconds
                const endTimeCheckInterval = setInterval(() => {
                    if (this.checkScheduleEndTime() || this.state.scheduleEnded || this.state.consecutiveErrors >= this.MAX_CONSECUTIVE_ERRORS) {
                        clearInterval(endTimeCheckInterval);
                    }
                }, 15000);
            }
        } else {
            this.log('No schedule ID found, cannot generate QR code automatically', 'warn');
        }
    }

    /**
     * Load settings from DOM or configuration
     */
    loadSettings() {
        if (this.elements.settingsElement) {
            // Get schedule ID from settings element - renamed from session ID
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
                // Set schedule end time in event manager if available
                if (this.config.eventManager) {
                    this.config.eventManager.setScheduleEndTime(this.state.scheduleEndTime);
                }
                // Check if schedule has already ended
                if (new Date() > this.state.scheduleEndTime) {
                    this.state.scheduleEnded = true;
                    this.disableGenerator('Schedule has ended. QR code generation is no longer available.');
                    this.updateScheduleStatusUI(false, 'ended', 'Schedule has ended');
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
     * Setup event manager for schedule ended events
     */
    setupEventManager() {
        if (this.config.eventManager) {
            this.config.eventManager.setRole('teacher');
            // Register schedule ID if available
            if (this.state.scheduleId) {
                this.config.eventManager.joinSchedule(this.state.scheduleId);
                this.log('Joined schedule room: ' + this.state.scheduleId);
            }
            // Handle schedule ended events
            this.config.eventManager.onScheduleEnded(data => {
                this.log('Schedule ended event received', data);
                this.handleScheduleEnd(data.reason || 'Schedule has ended');
            });
            // Handle schedule status changed events
            this.config.eventManager.onScheduleStatusChanged(data => {
                this.log('Schedule status changed event received', data);
                if (data.status === 'deactivated' || data.status === 'deleted') {
                    this.handleScheduleEnd(data.message || `Schedule ${data.status}`);
                }
            });
            // Handle schedule state changed events
            this.config.eventManager.onScheduleStateChanged(data => {
                this.log('Schedule state changed event received', data);
                if (!data.active) {
                    this.handleScheduleEnd(data.message || 'Schedule is no longer active');
                }
            });
        } else if (this.config.socketManager) {
            // Fallback to direct socket manager
            const socketManager = this.config.socketManager;
            // Handle connection
            if (!socketManager.isConnected()) {
                socketManager.initialize();
            }
            // Join schedule room
            if (this.state.scheduleId) {
                socketManager.joinRoom('schedule-' + this.state.scheduleId); // Changed from 'session-'
                this.log('Joined schedule room: ' + this.state.scheduleId);
            }
            // Handle schedule events
            socketManager.on('schedule-ended', data => {
                this.log('Schedule ended event received', data);
                this.handleScheduleEnd('Schedule has ended');
            });
            socketManager.on('schedule-status-changed', data => {
                this.log('Schedule status changed event received', data);
                if (data.status === 'deactivated' || data.status === 'deleted') {
                    this.handleScheduleEnd(`Schedule ${data.status}`);
                }
            });
        } else {
            this.log('No event manager or socket manager available', 'warn');
        }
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
                this.showError('Schedule has ended. QR code generation is no longer available.');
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
     * Handle schedule end
     * @param {string} reason Reason for schedule ending
     */
    handleScheduleEnd(reason) {
        this.stopAllIntervals();
        this.state.scheduleEnded = true;
        this.hideElement(this.elements.qrContainer);
        this.showError(reason || 'Schedule has ended. QR code generation is no longer available.');
        // Disable generate button
        this.disableGenerator(reason || 'Schedule has ended');
        // Update UI to reflect schedule ended
        this.updateScheduleStatusUI(false, 'ended', reason || 'Schedule has ended');
        // Show SweetAlert if available
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Schedule Ended',
                html: reason || 'This attendance schedule has ended.',
                icon: 'info',
                confirmButtonText: 'OK'
            });
        }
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
                // You might also want to hide the schedule action dropdown if it exists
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
        if (this.elements.generateButton) {
            this.elements.generateButton.disabled = true;
            this.elements.generateButton.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Generating...';
        }
        // Hide previous errors
        this.hideElement(this.elements.errorContainer);
        this.log('Generating QR code for schedule: ' + scheduleId);
        // Make AJAX request to generate QR code using the new API endpoint
        fetch(`${BASE_URL}api/api_attendance/generate_qr_code`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'schedule_id=' + scheduleId
        })
            .then(response => {
                if (!response.ok) {
                    this.state.consecutiveErrors++; // Increment error counter
                    // If we get a 400 or 404 response, the schedule likely ended
                    if (response.status === 400 || response.status === 404) {
                        this.handleScheduleEnd('Schedule has ended or is no longer available.');
                    }
                    // If too many consecutive errors, stop trying
                    if (this.state.consecutiveErrors >= this.MAX_CONSECUTIVE_ERRORS) {
                        this.stopAllIntervals();
                        this.showError('Stopped refreshing due to repeated errors. Please reload the page if needed.');
                    }
                    throw new Error('Network response was not ok: ' + response.status);
                }
                // Reset error counter on success
                this.state.consecutiveErrors = 0;
                return response.json();
            })
            .then(data => {
                // Re-enable generate button and reset state
                this.state.isGenerating = false;
                if (this.elements.generateButton) {
                    this.elements.generateButton.disabled = false;
                    this.elements.generateButton.innerHTML = '<i class="fas fa-qrcode me-2"></i> Generate QR Code';
                }
                // Check if schedule has ended
                if (data.status === 'error') {
                    if (data.schedule_ended || (data.message && data.message.toLowerCase().includes('schedule has ended'))) {
                        this.handleScheduleEnd(data.message || 'Schedule has ended');
                    } else {
                        // Show error message
                        this.hideElement(this.elements.qrContainer);
                        this.showError(data.message || 'Failed to generate QR code');
                    }
                    return;
                }
                if (data.status === 'success') {
                    this.state.lastQrData = data;
                    // Store schedule end time for checking
                    if (data.schedule && data.schedule.end_time) {
                        const endTimeParts = data.schedule.end_time.split(':');
                        const now = new Date();
                        const endTime = new Date();
                        endTime.setHours(parseInt(endTimeParts[0]), parseInt(endTimeParts[1]), 0);
                        // If current time is past end time, stop refreshing
                        if (now > endTime) {
                            this.handleScheduleEnd('Schedule has ended. QR code generation is no longer available.');
                            return;
                        }
                        this.state.scheduleEndTime = endTime;
                        // Update schedule end time in event manager if available
                        if (this.config.eventManager) {
                            this.config.eventManager.setScheduleEndTime(this.state.scheduleEndTime);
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
                        this.elements.downloadButton.download = "attendance_qr_" + data.schedule.name.replace(/[^a-z0-9]/gi, '_').toLowerCase() + ".png";
                    }
                    // Show QR container
                    this.showElement(this.elements.qrContainer);
                    // Start countdown
                    let timeLeft = Math.floor(data.qr_code.expiry_time);
                    // Use refresh interval if auto-refresh is enabled
                    if (this.state.autoRefresh) {
                        timeLeft = this.state.refreshInterval;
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
                } else {
                    this.showError(data.message || 'Failed to generate QR code.');
                }
            })
            .catch(error => {
                // Reset state
                this.state.isGenerating = false;
                this.log('Error fetching QR code: ' + error.message, 'error');
                // Only update UI if not already handled by the response.ok check
                if (this.state.consecutiveErrors < this.MAX_CONSECUTIVE_ERRORS) {
                    if (this.elements.generateButton) {
                        this.elements.generateButton.disabled = false;
                        this.elements.generateButton.innerHTML = '<i class="fas fa-qrcode me-2"></i> Generate QR Code';
                    }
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
     * Show an element
     * @param {HTMLElement} element Element to show
     */
    showElement(element) {
        if (element) element.style.display = 'block';
    }

    /**
     * Hide an element
     * @param {HTMLElement} element Element to hide
     */
    hideElement(element) {
        if (element) element.style.display = 'none';
    }

    /**
     * Log helper (only if debug is enabled)
     * @param {string} message - Message to log
     * @param {string} level - Log level ('log', 'warn', 'error')
     */
    log(message, level = 'log') {
        if (!this.config.debug) return;
        const prefix = '[QR Generator]';
        switch (level) {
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
}


if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = EnhancedQRGenerator;
} else {
    window.EnhancedQRGenerator = EnhancedQRGenerator; // Ensure it's globally accessible
}