/**
 * TeacherQRGenerator.js
 * Handles QR code generation for teacher attendance
 * Inherits from BaseComponent
 */

class TeacherQRGenerator extends BaseComponent {
    /**
     * Initialize the QR generator
     * @param {Object} options - Configuration options
     */
    constructor(options = {}) {
        // Call parent constructor with enhanced options
        super({
            componentId: 'TeacherQRGenerator',
            ...options
        });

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
            activeScheduleInfoId: 'activeScheduleInfo',
            loadingStateId: 'loadingState',
            noActiveScheduleWarningId: 'noActiveScheduleWarning',
            scheduleDetailsId: 'scheduleDetails',
            ...options
        };

        // Component-specific state
        this.state = {
            ...this.state,
            autoRefresh: false,
            refreshInterval: 20, // Default 20 seconds
            countdownInterval: null,
            autoRefreshInterval: null,
            scheduleEndTime: null,
            scheduleEnded: false,
            consecutiveErrors: 0,
            isGenerating: false,
            lastQrData: null,
            uiState: 'loading' // 'loading', 'active', 'error', 'inactive'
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
            activeScheduleInfo: document.getElementById(this.config.activeScheduleInfoId),
            loadingState: document.getElementById(this.config.loadingStateId),
            noActiveScheduleWarning: document.getElementById(this.config.noActiveScheduleWarningId),
            scheduleDetails: document.getElementById(this.config.scheduleDetailsId)
        };

        // Bind additional methods
        this._bindAdditionalMethods();

        // Initialize component
        this.initialize();
    }

    /**
     * Bind additional component-specific methods
     * @private
     */
    _bindAdditionalMethods() {
        this.generateQR = this.generateQR.bind(this);
        this.setupAutoRefresh = this.setupAutoRefresh.bind(this);
        this.stopAllIntervals = this.stopAllIntervals.bind(this);
        this.checkScheduleEndTime = this.checkScheduleEndTime.bind(this);
        this.disableGenerator = this.disableGenerator.bind(this);
        this.updateScheduleStatusUI = this.updateScheduleStatusUI.bind(this);
        this.showError = this.showError.bind(this);
        this.updateUIState = this.updateUIState.bind(this);
        this.loadSettings = this.loadSettings.bind(this);
        this.updateScheduleDetails = this.updateScheduleDetails.bind(this);
    }

    /**
     * Initialize the QR generator
     * @override
     */
    initialize() {
        this.log('Initializing Teacher QR Generator');

        // Update AppLoader with UI elements
        if (this.config.appLoader) {
            this.config.appLoader.registerView('qrGenerator', {
                loadingElement: this.elements.loadingState,
                contentElement: this.elements.activeScheduleInfo,
                errorElement: this.elements.errorContainer,
                errorMessageElement: this.elements.errorMessage,
                noDataElement: this.elements.noActiveScheduleWarning
            });

            // Show loading state
            this.config.appLoader.showLoading('qrGenerator');
        }

        // Call parent initialize to set up event subscriptions
        super.initialize();

        // Set role to teacher
        if (this.config.eventManager) {
            this.config.eventManager.setRole('teacher');
        }

        // Get settings from DOM or configuration
        this.loadSettings();

        // Set up event handlers
        this.setupEventHandlers();

        // Log initial UI element visibility
        console.log('Initial UI element visibility:');
        console.log('- activeScheduleInfo:', this.elements.activeScheduleInfo ?
            this.elements.activeScheduleInfo.style.display : 'not found');
        console.log('- loadingState:', this.elements.loadingState ?
            this.elements.loadingState.style.display : 'not found');
        console.log('- noActiveScheduleWarning:', this.elements.noActiveScheduleWarning ?
            this.elements.noActiveScheduleWarning.style.display : 'not found');

        // Mark as initialized
        this.state.initialized = true;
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
     * Load settings from DOM or configuration
     */
    loadSettings() {
        // PERUBAHAN UTAMA: Pertama cek variabel global SCHEDULE_ID
        if (window.SCHEDULE_ID) {
            this.state.scheduleId = window.SCHEDULE_ID;
            this.log('Schedule ID from global variable: ' + this.state.scheduleId);

            // Join schedule room if ID is available
            if (this.config.eventManager) {
                this.config.eventManager.joinSchedule(this.state.scheduleId);
                this.log('Joined schedule room: ' + this.state.scheduleId);
            }
        }

        // Kode yang sudah ada: cek dari DOM elements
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

                // Update schedule end time in event manager
                if (this.config.eventManager) {
                    this.config.eventManager.setScheduleEndTime(this.state.scheduleEndTime);
                }

                // Check if schedule has already ended
                if (new Date() > this.state.scheduleEndTime) {
                    this.state.scheduleEnded = true;
                    this.disableGenerator('Schedule has ended. QR code generation is no longer available.');
                    this.updateScheduleStatusUI(false, 'ended', 'Schedule has ended');

                    // Show inactive state
                    if (this.config.appLoader) {
                        this.config.appLoader.showNoData('qrGenerator', 'This schedule has already ended.');
                    } else {
                        this.updateUIState('inactive', 'Schedule has ended');
                    }
                }
            }
        }

        // Fallback: Get schedule ID from generate button 
        if (!this.state.scheduleId && this.elements.generateButton && this.elements.generateButton.dataset.scheduleId) {
            this.state.scheduleId = this.elements.generateButton.dataset.scheduleId;
            this.log('Schedule ID from generate button: ' + this.state.scheduleId);
        }

        // TAMBAHAN: Cek dari config yang mungkin diisi oleh controller
        if (!this.state.scheduleId && this.config.scheduleId) {
            this.state.scheduleId = this.config.scheduleId;
            this.log('Schedule ID from controller config: ' + this.state.scheduleId);
        }

        // Join schedule room if ID is available dan belum join sebelumnya
        if (this.state.scheduleId && this.config.eventManager) {
            this.config.eventManager.joinSchedule(this.state.scheduleId);
            this.log('Joined schedule room: ' + this.state.scheduleId);
        }

        // Auto-generate QR code after short delay to prevent race conditions
        if (this.state.scheduleId) {
            setTimeout(() => {
                this.log('Auto-generating QR code on page load...');

                // Generate QR code
                this.generateQR(this.state.scheduleId);

                // Set up auto-refresh interval
                if (this.state.autoRefresh && !this.state.scheduleEnded) {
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
            this.log('No schedule ID found, cannot generate QR code automatically', 'warn');

            // Show no data available state
            if (this.config.appLoader) {
                this.config.appLoader.showNoData('qrGenerator', 'No active schedule found. Please check your schedule.');
            } else {
                this.updateUIState('inactive', 'No active schedule found');
            }
        }
    }

    /**
     * Update UI state and visibility of elements
     * @param {string} state - New UI state ('loading', 'active', 'error', 'inactive')
     * @param {string} message - Optional message to display
     */
    updateUIState(state, message = null) {
        this.state.uiState = state;

        // Use AppLoader if available
        if (this.config.appLoader) {
            switch (state) {
                case 'loading':
                    this.config.appLoader.showLoading('qrGenerator', message || 'Loading...');
                    break;
                case 'active':
                    this.config.appLoader.showContent('qrGenerator');

                    // TAMBAHKAN INI: Force display block pada activeScheduleInfo
                    if (this.elements.activeScheduleInfo) {
                        this.elements.activeScheduleInfo.style.display = 'block';
                    }
                    break;
                case 'error':
                    this.config.appLoader.showError('qrGenerator', message || 'An error occurred');
                    break;
                case 'inactive':
                    this.config.appLoader.showNoData('qrGenerator', message || 'No active schedule');
                    break;
            }
            return;
        }

        // Manual UI state management if AppLoader not available
        const { loadingState, activeScheduleInfo, errorContainer, noActiveScheduleWarning } = this.elements;

        // Hide all states first - GUNAKAN STYLE.DISPLAY LANGSUNG
        if (loadingState) loadingState.style.display = 'none';
        if (activeScheduleInfo) activeScheduleInfo.style.display = 'none';
        if (errorContainer) errorContainer.style.display = 'none';
        if (noActiveScheduleWarning) noActiveScheduleWarning.style.display = 'none';

        // Show appropriate state
        switch (state) {
            case 'loading':
                if (loadingState) loadingState.style.display = 'block';
                break;
            case 'active':
                if (activeScheduleInfo) activeScheduleInfo.style.display = 'block';
                break;
            case 'error':
                if (errorContainer) {
                    errorContainer.style.display = 'block';
                    if (message && this.elements.errorMessage) {
                        this.elements.errorMessage.textContent = message;
                    }
                }
                break;
            case 'inactive':
                if (noActiveScheduleWarning) {
                    noActiveScheduleWarning.style.display = 'block';

                    // Update warning message if element exists
                    const warningText = noActiveScheduleWarning.querySelector('p');
                    if (warningText && message) {
                        warningText.textContent = message;
                    }
                }
                break;
        }

        this.log(`UI state updated to: ${state}`);
        console.log('UI elements after updateUIState:', {
            state,
            activeScheduleInfoDisplay: activeScheduleInfo ? activeScheduleInfo.style.display : 'element not found',
            loadingStateDisplay: loadingState ? loadingState.style.display : 'element not found',
            errorContainerDisplay: errorContainer ? errorContainer.style.display : 'element not found',
            noActiveScheduleWarningDisplay: noActiveScheduleWarning ? noActiveScheduleWarning.style.display : 'element not found'
        });
    }

    /**
     * Update schedule details in the UI
     * @param {Object} scheduleData - Schedule data
     */
    updateScheduleDetails(scheduleData) {
        if (!this.elements.scheduleDetails || !scheduleData) return;

        const { course, name, date, time, end_time } = scheduleData;

        this.elements.scheduleDetails.innerHTML = `
            <h5 class="mb-2">${course || 'Unnamed Course'}</h5>
            <p class="mb-1"><strong>Schedule:</strong> ${name || 'N/A'}</p>
            <p class="mb-1"><strong>Date:</strong> ${date || 'Today'}</p>
            <p class="mb-1"><strong>Time:</strong> ${time || 'N/A'} - ${end_time || 'N/A'}</p>
        `;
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

                // Update UI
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

        // Show loading state - MODIFIED: Only show loading on first load, not on refresh
        this.state.isGenerating = true;
        const isFirstLoad = !this.state.lastQrData;

        if (isFirstLoad) {
            // Only show full loading state for first load
            if (this.config.appLoader) {
                this.config.appLoader.showLoading('qrGenerator', 'Generating QR code...');
            } else {
                this.updateUIState('loading');
            }

            if (this.elements.generateButton) {
                this.elements.generateButton.disabled = true;
                this.elements.generateButton.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Generating...';
            }
        } else {
            // For refreshes, just show a small indicator
            if (this.elements.qrContainer) {
                // Add a loading overlay just to the QR container
                const loadingOverlay = document.createElement('div');
                loadingOverlay.id = 'qr-refresh-overlay';
                loadingOverlay.style.cssText = 'position:absolute;top:0;left:0;right:0;bottom:0;background:rgba(255,255,255,0.7);display:flex;align-items:center;justify-content:center;z-index:5;';
                loadingOverlay.innerHTML = '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Refreshing...</span></div>';

                // Check if qrContainer already has position relative
                const containerStyle = window.getComputedStyle(this.elements.qrContainer);
                if (containerStyle.position !== 'relative') {
                    this.elements.qrContainer.style.position = 'relative';
                }

                // Remove any existing overlay
                const existingOverlay = document.getElementById('qr-refresh-overlay');
                if (existingOverlay) {
                    existingOverlay.remove();
                }

                this.elements.qrContainer.appendChild(loadingOverlay);
            }
        }

        // Hide previous errors
        this.hideElement(this.elements.errorContainer);

        this.log('Generating QR code for schedule: ' + scheduleId);

        // Use API service to generate QR code
        this.config.apiService.generateQRCode(scheduleId)
            .then(data => {
                // Re-enable generate button and reset state
                this.state.isGenerating = false;
                if (this.elements.generateButton) {
                    this.elements.generateButton.disabled = false;
                    this.elements.generateButton.innerHTML = '<i class="fas fa-qrcode me-2"></i> Generate QR Code';
                }

                // Remove refresh overlay if exists
                const refreshOverlay = document.getElementById('qr-refresh-overlay');
                if (refreshOverlay) {
                    refreshOverlay.remove();
                }

                // Reset error counter on success
                this.state.consecutiveErrors = 0;

                // Store last response data
                this.state.lastQrData = data;

                // First time load - setup the full UI
                if (isFirstLoad) {
                    // Update UI to show content - FORCE DISPLAY OF ACTIVE SCHEDULE INFO
                    if (this.elements.activeScheduleInfo) {
                        this.elements.activeScheduleInfo.style.display = 'block';
                    }

                    // Update UI state
                    if (this.config.appLoader) {
                        this.config.appLoader.showContent('qrGenerator');
                    } else {
                        this.updateUIState('active');
                    }

                    // Update schedule details in UI - ONLY ON FIRST LOAD
                    if (data.schedule) {
                        this.updateScheduleDetails(data.schedule);

                        // Store schedule end time for checking
                        if (data.schedule.end_time) {
                            let endTime;
                            try {
                                // Try to parse end time based on format
                                const endTimeStr = data.schedule.date ?
                                    `${data.schedule.date} ${data.schedule.end_time}` :
                                    data.schedule.end_time;

                                // Replace dashes with slashes for better date parsing
                                endTime = new Date(endTimeStr.replace(/-/g, '/'));

                                // Verify it's a valid date
                                if (isNaN(endTime.getTime())) {
                                    throw new Error('Invalid date');
                                }
                            } catch (e) {
                                // If parsing fails, create approximate end time
                                this.log('Failed to parse schedule end time, creating estimate', 'warn');

                                // Use current date and parse time only
                                const now = new Date();
                                const [hours, minutes] = data.schedule.end_time.split(':');
                                endTime = new Date();
                                endTime.setHours(parseInt(hours, 10), parseInt(minutes, 10), 0, 0);

                                // If end time is already past, it's probably for the next day
                                if (endTime < now) {
                                    endTime.setDate(endTime.getDate() + 1);
                                }
                            }

                            // Store end time
                            this.state.scheduleEndTime = endTime;

                            // Update in event manager
                            if (this.config.eventManager) {
                                this.config.eventManager.setScheduleEndTime(endTime);
                            }

                            // Check if already ended
                            const now = new Date();
                            if (now > endTime) {
                                this.handleScheduleEnd('Schedule has ended. QR code generation is no longer available.');
                                return;
                            }
                        }
                    }
                }

                // ALWAYS UPDATE THESE PARTS - for both first load and refreshes
                // Display QR code
                if (this.elements.qrImage) {
                    // Add a slight transition effect for refreshes
                    if (!isFirstLoad) {
                        this.elements.qrImage.style.transition = 'opacity 0.3s ease';
                        this.elements.qrImage.style.opacity = '0';

                        setTimeout(() => {
                            this.elements.qrImage.src = data.qr_code.qr_image;
                            this.elements.qrImage.style.opacity = '1';
                        }, 300);
                    } else {
                        this.elements.qrImage.src = data.qr_code.qr_image;
                    }

                    this.elements.qrImage.alt = "QR Code for schedule " + (data.schedule?.name || 'Attendance');
                }

                // Display random code
                if (this.elements.randomCode) {
                    if (!isFirstLoad) {
                        // Add a refresh animation for the code
                        this.elements.randomCode.style.transition = 'transform 0.3s ease';
                        this.elements.randomCode.style.transform = 'scale(0.8)';

                        setTimeout(() => {
                            this.elements.randomCode.textContent = data.qr_code.random_code;
                            this.elements.randomCode.style.transform = 'scale(1)';
                        }, 300);
                    } else {
                        this.elements.randomCode.textContent = data.qr_code.random_code;
                    }
                }

                // Set the download link
                if (this.elements.downloadButton) {
                    this.elements.downloadButton.href = data.qr_code.qr_image;
                    this.elements.downloadButton.download = "attendance_qr_" +
                        (data.schedule?.name || 'attendance').replace(/[^a-z0-9]/gi, '_').toLowerCase() + ".png";
                }

                // Show QR container - ONLY IF FIRST LOAD 
                if (isFirstLoad && this.elements.qrContainer) {
                    this.elements.qrContainer.style.display = 'block';
                    console.log('QR Container made visible (first load)');
                }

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

                // Log UI state for debugging (only on first load)
                if (isFirstLoad) {
                    console.log('UI elements after successful QR generation:');
                    console.log('- activeScheduleInfo display:', this.elements.activeScheduleInfo ?
                        this.elements.activeScheduleInfo.style.display : 'not found');
                    console.log('- qrContainer display:', this.elements.qrContainer ?
                        this.elements.qrContainer.style.display : 'not found');
                }
            })
            .catch(error => {
                // Reset state
                this.state.isGenerating = false;
                this.log('Error fetching QR code: ' + error.message, 'error');

                // Remove refresh overlay if exists
                const refreshOverlay = document.getElementById('qr-refresh-overlay');
                if (refreshOverlay) {
                    refreshOverlay.remove();
                }

                // Re-enable generate button
                if (this.elements.generateButton) {
                    this.elements.generateButton.disabled = false;
                    this.elements.generateButton.innerHTML = '<i class="fas fa-qrcode me-2"></i> Generate QR Code';
                }

                // Increment error counter
                this.state.consecutiveErrors++;

                // Check if error message indicates schedule has ended
                if (error.message.toLowerCase().includes('schedule has ended') ||
                    error.message.toLowerCase().includes('not active') ||
                    error.message.toLowerCase().includes('deactivated')) {
                    this.handleScheduleEnd(error.message);
                    return;
                }

                // If too many consecutive errors, stop trying
                if (this.state.consecutiveErrors >= this.MAX_CONSECUTIVE_ERRORS) {
                    this.stopAllIntervals();

                    // Show error state
                    if (this.config.appLoader) {
                        this.config.appLoader.showError('qrGenerator', 'Too many errors occurred. Please reload the page and try again.');
                    } else {
                        this.updateUIState('error', 'Too many errors occurred. Please reload the page and try again.');
                    }
                } else {
                    // Show error message but keep UI active for retry
                    if (this.config.appLoader) {
                        this.config.appLoader.showError('qrGenerator', error.message || 'Failed to generate QR code');
                    } else {
                        this.showError(error.message || 'Failed to generate QR code');
                    }
                }
            });
    }

    /**
     * Modified showElement method to ensure the element is visible
     * @param {HTMLElement} element Element to show
     */
    showElement(element) {
        if (element) {
            element.classList.remove('d-none'); // Remove Bootstrap d-none class
            element.style.display = 'block'; // Force display block
        }
    }

    /**
     * Modified hideElement method to ensure the element is hidden
     * @param {HTMLElement} element Element to hide
     */
    hideElement(element) {
        if (element) {
            element.classList.add('d-none'); // Add Bootstrap d-none class
            element.style.display = 'none'; // Force display none
        }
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

        // Update UI state
        if (this.config.appLoader) {
            this.config.appLoader.showNoData('qrGenerator', reason || 'Schedule has ended. QR code generation is no longer available.');
        } else {
            this.updateUIState('inactive', reason || 'Schedule has ended. QR code generation is no longer available.');
        }

        // Disable generate button
        this.disableGenerator(reason || 'Schedule has ended');

        // Update UI to reflect schedule ended
        this.updateScheduleStatusUI(false, 'ended', reason || 'Schedule has ended');
    }

    /**
     * Handle connection status change
     * @override
     * @param {string} status - New connection status
     * @param {string} message - Status message
     */
    _handleConnectionStatusChanged(status, message) {
        super._handleConnectionStatusChanged(status, message);

        // Update UI based on connection status
        if (status === 'error' || status === 'disconnected') {
            const statusMessage = status === 'error'
                ? `Connection error: ${message || 'Unknown error'}`
                : 'Disconnected from server. Reconnecting...';

            // Show warning message
            this.showError(statusMessage);
        } else if (status === 'connected' && this.state.scheduleId) {
            // Clear any connection error messages
            this.hideElement(this.elements.errorContainer);

            // Rejoin schedule
            if (this.config.eventManager) {
                this.config.eventManager.joinSchedule(this.state.scheduleId);
            }
        }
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

        // Call parent destroy to unsubscribe from events
        super.destroy();
    }
}

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = TeacherQRGenerator;
} else {
    window.TeacherQRGenerator = TeacherQRGenerator; // Expose to global scope
}