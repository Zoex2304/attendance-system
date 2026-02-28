/**
 * StudentCodeEntry.js
 * Handles student code entry for attendance
 * Inherits from BaseComponent
 */

class StudentCodeEntry extends BaseComponent {
    constructor(options = {}) {
        // Call parent constructor with enhanced options
        super({
            componentId: 'StudentCodeEntry',
            ...options
        });

        // Get config settings
        const config = AttendanceConfig.getConfig();
        const elementIds = config.elementIds.codeEntry;

        // Component-specific configuration
        this.config = {
            ...this.config,
            formId: elementIds.form,
            codeInputId: elementIds.codeInput,
            submitBtnId: elementIds.submitBtn,
            resultContainerId: elementIds.resultContainer,
            errorContainerId: elementIds.errorContainer,
            resultDetailsSelector: elementIds.resultDetails,
            errorMessageSelector: elementIds.errorMessage,
            scheduleInputId: 'schedule_id_input',
            throttleTimeout: 2000, // 2 seconds throttle for code submission
            ...options
        };

        // Component-specific state
        this.state = {
            ...this.state,
            isSubmitting: false,
            lastSubmittedCode: null,
            lastAttemptTime: null,
            scheduleActive: false // Default to false until confirmed by API
        };

        // DOM elements
        this.elements = {
            form: document.getElementById(this.config.formId),
            codeInput: document.getElementById(this.config.codeInputId),
            submitBtn: document.getElementById(this.config.submitBtnId),
            resultContainer: document.getElementById(this.config.resultContainerId),
            errorContainer: document.getElementById(this.config.errorContainerId),
            resultDetails: document.querySelector(this.config.resultDetailsSelector),
            errorMessage: document.querySelector(this.config.errorMessageSelector),
            scheduleInput: document.getElementById(this.config.scheduleInputId)
        };

        // Bind additional methods
        this._bindAdditionalMethods();

        // Initialize
        this.initialize();
    }

    /**
     * Bind additional component-specific methods
     * @private
     */
    _bindAdditionalMethods() {
        this.initializeComponent = this.initializeComponent.bind(this);
        this.submitCode = this.submitCode.bind(this);
        this.showSuccess = this.showSuccess.bind(this);
        this.showError = this.showError.bind(this);
        this.showWarning = this.showWarning.bind(this);
        this.showInfo = this.showInfo.bind(this);
        this._setSubmitting = this._setSubmitting.bind(this);
        this.emitAttendanceEvent = this.emitAttendanceEvent.bind(this);
        this.playNotificationSound = this.playNotificationSound.bind(this);
        this.throttledSubmitCode = this.throttle(this.submitCode, this.config.throttleTimeout);
    }

    /**
     * Initialize the code entry form
     * @override
     */
    async initialize() {
        this.log('Initializing Student Code Entry');

        if (!this.elements.form) {
            this.log('Form element not found', 'error');
            return;
        }

        // Call parent initialize to set up event subscriptions
        super.initialize();

        // Set up event handlers
        this.setupEventHandlers();

        // Set role to student
        if (this.config.eventManager) {
            this.config.eventManager.setRole('student');
        }

        // PERUBAHAN: Panggil API untuk memeriksa jadwal saat inisialisasi
        await this.initializeComponent();

        // Mark as initialized
        this.state.initialized = true;
    }

    /**
     * PERUBAHAN: Metode baru untuk memeriksa jadwal dan mengatur UI.
     */
    async initializeComponent() {
        this._setSubmitting(true); // Disable form while checking
        this.showInfo('Checking your schedule...');

        try {
            const data = await this.config.apiService.checkStudentSchedule();
            if (data.status === 'success' && data.has_active_schedule) {
                this.log('Active schedule found.', 'info', data.active_schedule);
                this.state.scheduleActive = true;
                if (this.elements.scheduleInput) {
                    this.elements.scheduleInput.value = data.active_schedule.id;
                }
                this.hideElement(this.elements.errorContainer);
                this._setSubmitting(false); // Enable form
            } else {
                // Tidak ada jadwal aktif, tampilkan pesan informatif
                this.state.scheduleActive = false;
                this.showWarning(data.message); // Tampilkan pesan dari backend
                this._setSubmitting(true); // Keep form disabled
            }
        } catch (error) {
            this.state.scheduleActive = false;
            const errorMessage = error.response?.message || error.message || "Could not retrieve schedule. Please try again later.";
            this.showError(errorMessage);
            this._setSubmitting(true); // Keep form disabled on error
        }
    }

    /**
     * Set up event handlers
     */
    setupEventHandlers() {
        // Form submission
        if (this.elements.form) {
            this.elements.form.addEventListener('submit', (e) => {
                e.preventDefault();
                this.throttledSubmitCode();
            });
        }

        // Format code input as uppercase
        if (this.elements.codeInput) {
            this.elements.codeInput.addEventListener('input', () => {
                this.elements.codeInput.value = this.elements.codeInput.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
                // Do not hide error if it's an informational message
                if (!this.elements.errorContainer.querySelector('.alert-warning')) {
                    this.hideElement(this.elements.errorContainer);
                }
            });
        }
    }

    /**
     * Submit the attendance code
     */
    submitCode() {
        // Check if already submitting or schedule not active
        if (this.state.isSubmitting || !this.state.scheduleActive) return;

        // Get schedule_id from hidden input
        const scheduleId = this.elements.scheduleInput ? this.elements.scheduleInput.value : null;
        const code = this.elements.codeInput.value.trim();

        // Check if this is the same code we just submitted (within last 3 seconds)
        if (code === this.state.lastSubmittedCode &&
            this.state.lastAttemptTime &&
            (new Date() - this.state.lastAttemptTime) < 3000) {
            this.log('Same code submitted again too quickly, ignoring');
            return;
        }

        // Validate input, including scheduleId
        if (!code || !scheduleId) {
            this.showError('Attendance code and schedule information are required. Please refresh the page.');
            this.log('Missing code or scheduleId', 'error', { code, scheduleId });
            return;
        }

        // Update state
        this.state.isSubmitting = true;
        this.state.lastSubmittedCode = code;
        this.state.lastAttemptTime = new Date();

        // Disable submit button and show loading
        this._setSubmitting(true);
        this.log(`Submitting code: ${code} for schedule: ${scheduleId}`);

        // Send scheduleId and code to API service
        this.config.apiService.submitCode(scheduleId, code)
            .then(data => {
                // Reset submitting state
                this.state.isSubmitting = false;
                this._setSubmitting(false);

                if (data.status === 'success') {
                    // Play success notification sound
                    this.playNotificationSound();

                    // Show success message
                    this.showSuccess(data);

                    // Clear input
                    this.elements.codeInput.value = '';

                    // Emit attendance event
                    this.emitAttendanceEvent(data);

                    // Show notification toast with message from server
                    AttendanceUtils.showToast('Success!', data.message, 'success');
                } else if (data.status === 'warning') {
                    // Show warning message and toast
                    this.showWarning(data.message);
                } else {
                    // Show error message and toast
                    this.showError(data.message || 'An unknown error occurred.');
                }
            })
            .catch(error => {
                // Reset state
                this.state.isSubmitting = false;
                this._setSubmitting(false);

                // Enhanced error handling
                const errorMessage = error.response?.message || error.message || 'A network error occurred. Please check your connection.';

                // Log and show error
                this.log(`API Error: ${errorMessage}`, 'error');
                this.showError(errorMessage);
            });
    }

    /**
     * Play notification sound for successful attendance
     */
    playNotificationSound() {
        try {
            let audioElement = document.getElementById('student-success-sound');
            if (!audioElement) {
                audioElement = document.createElement('audio');
                audioElement.id = 'student-success-sound';
                audioElement.src = `${this.config.baseUrl}assets/sounds/notification.mp3`;
                audioElement.preload = 'auto';
                document.body.appendChild(audioElement);
            }
            audioElement.currentTime = 0;
            audioElement.play().catch(e => {
                this.log(`Could not play notification sound: ${e.message}`, 'warn');
            });
        } catch (e) {
            this.log(`Error playing sound: ${e.message}`, 'error');
        }
    }

    emitAttendanceEvent(data) {
        if (!data || !data.student_id) {
            this.log('Invalid attendance data, cannot emit event', 'error');
            return false;
        }

        if (this.config.eventManager) {
            this.log('Emitting attendance event via EventManager');

            const scheduleId = data.schedule?.id || data.schedule_id;

            // [PERBAIKAN] Buat payload baru dengan struktur yang benar.
            const payload = {
                ...data,
                schedule_id: scheduleId, // Tambahkan 'schedule_id' di level atas
                attendance_time: new Date().toISOString(),
                attendance_method: 'random_code'
            };

            this.config.eventManager.joinSchedule(scheduleId);
            return this.config.eventManager.recordAttendance(payload);
        }
        return false;
    }

    /**
     * Set submitting state UI
     * @private
     * @param {boolean} isSubmitting - Whether form is submitting
     */
    _setSubmitting(isSubmitting) {
        if (this.elements.submitBtn) {
            this.elements.submitBtn.disabled = isSubmitting;
            this.elements.submitBtn.innerHTML = isSubmitting
                ? '<i class="fas fa-spinner fa-spin me-1"></i> Processing...'
                : '<i class="fas fa-check-circle me-1"></i> Submit Attendance';
        }
        if (this.elements.codeInput) {
            this.elements.codeInput.disabled = isSubmitting;
        }
    }

    /**
     * Show success message
     * @param {Object} data - Success data
     */
    showSuccess(data) {
        if (!this.elements.resultContainer || !this.elements.resultDetails) return;
        this.elements.resultDetails.innerHTML = `
            Course: <strong>${data.schedule.course || 'Unknown'}</strong><br>
            Schedule: <strong>${data.schedule.name || 'Unknown'}</strong><br>
            Date: <strong>${data.schedule.date || 'Today'}</strong><br>
            Time: <strong>${data.schedule.time || 'Current schedule'}</strong>`;
        this.hideElement(this.elements.errorContainer);
        this.showElement(this.elements.resultContainer);
    }

    /**
     * Show info message
     * @param {string} message - Info message
     */
    showInfo(message) {
        this.showWarning(message, 'info');
    }

    /**
     * Show warning message and toast
     * @param {string} message - Warning message
     * @param {string} type - Type of warning (warning/info)
     */
    showWarning(message, type = 'warning') {
        if (this.elements.errorContainer && this.elements.errorMessage) {
            this.elements.errorMessage.textContent = message;
            const alertEl = this.elements.errorContainer.querySelector('.alert');
            if (alertEl) {
                alertEl.classList.remove('alert-danger', 'alert-warning', 'alert-info');
                alertEl.classList.add(type === 'info' ? 'alert-info' : 'alert-warning');
            }
            this.hideElement(this.elements.resultContainer);
            this.showElement(this.elements.errorContainer);
        }
        // Show warning toast
        AttendanceUtils.showToast(type.charAt(0).toUpperCase() + type.slice(1), message, type);
    }

    /**
     * Show error message and toast
     * @param {string} message - Error message
     */
    showError(message) {
        if (this.elements.errorContainer && this.elements.errorMessage) {
            this.elements.errorMessage.textContent = message;
            const alertEl = this.elements.errorContainer.querySelector('.alert');
            if (alertEl) {
                alertEl.classList.remove('alert-warning', 'alert-info');
                alertEl.classList.add('alert-danger');
            }
            this.hideElement(this.elements.resultContainer);
            this.showElement(this.elements.errorContainer);
        }
        // Show error toast
        AttendanceUtils.showToast('Error!', message, 'error');
    }

    /**
     * Handle schedule end event
     * @override
     * @param {string} reason - Reason for schedule ending
     */
    handleScheduleEnd(reason) {
        super.handleScheduleEnd(reason);
        this.state.scheduleActive = false;
        if (this.elements.codeInput) this.elements.codeInput.disabled = true;
        if (this.elements.submitBtn) this.elements.submitBtn.disabled = true;
        this.showError(reason || 'Schedule has ended. Code entry is no longer available.');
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
            // Disable form
            if (this.elements.submitBtn) {
                this.elements.submitBtn.disabled = true;
            }

            // Show warning message
            this.showError(status === 'error' ?
                `Connection error: ${message}` :
                'Disconnected from server. Reconnecting...');
        } else if (status === 'connected') {
            // Re-enable form if schedule is still active
            if (this.state.scheduleActive) {
                if (this.elements.submitBtn) {
                    this.elements.submitBtn.disabled = false;
                }

                // Clear any connection error messages
                this.hideElement(this.elements.errorContainer);
            }
        }
    }

    /**
     * Clean up resources
     * @override
     */
    destroy() {
        // Remove event listeners
        if (this.elements.form) {
            this.elements.form.removeEventListener('submit', this.submitCode);
        }

        if (this.elements.codeInput) {
            this.elements.codeInput.removeEventListener('input', () => { });
        }

        // Call parent destroy to unsubscribe from events
        super.destroy();
    }
}

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = StudentCodeEntry;
} else {
    window.StudentCodeEntry = StudentCodeEntry;
}