/**
 * Enhanced Student Code Entry
 * Improved code entry form with better error handling and real-time updates
 * for student attendance using 6-digit random codes
 */
class EnhancedStudentCodeEntry {
    /**
     * Initialize the code entry component
     * @param {Object} options - Configuration options
     */
    constructor(options = {}) {
        // Default configuration
        this.config = {
            formId: 'attendance-code-form',
            codeInputId: 'code',
            submitBtnId: 'submit-code-btn',
            resultContainerId: 'result-container',
            errorContainerId: 'error-container',
            resultDetailsSelector: '.result-details',
            errorMessageSelector: '.error-message',
            debug: true,
            socketManager: window.socketManager,
            eventManager: window.attendanceEventManager,
            ...options
        };
        // DOM elements
        this.elements = {
            form: document.getElementById(this.config.formId),
            codeInput: document.getElementById(this.config.codeInputId),
            submitBtn: document.getElementById(this.config.submitBtnId),
            resultContainer: document.getElementById(this.config.resultContainerId),
            errorContainer: document.getElementById(this.config.errorContainerId),
            resultDetails: document.querySelector(this.config.resultDetailsSelector),
            errorMessage: document.querySelector(this.config.errorMessageSelector)
        };
        // State
        this.state = {
            isSubmitting: false,
            lastSubmittedCode: null,
            lastAttemptTime: null,
            scheduleActive: true // Changed from sessionActive
        };
        // Initialize
        this.initialize();
    }

    /**
     * Initialize the code entry form
     */
    initialize() {
        this.log('Initializing Enhanced Student Code Entry');
        // Set up event handlers
        this.setupEventHandlers();
        // Initialize event manager if available
        this.setupEventManager();
    }

    /**
     * Set up event handlers
     */
    setupEventHandlers() {
        if (!this.elements.form) {
            this.log('Form element not found', 'error');
            return;
        }
        // Form submission
        this.elements.form.addEventListener('submit', (e) => {
            e.preventDefault();
            this.submitCode();
        });
        // Format code input as uppercase
        if (this.elements.codeInput) {
            this.elements.codeInput.addEventListener('input', () => {
                // Convert to uppercase
                this.elements.codeInput.value = this.elements.codeInput.value.toUpperCase();
                // Remove spaces and special characters
                this.elements.codeInput.value = this.elements.codeInput.value.replace(/[^A-Z0-9]/g, '');
                // Hide error message when typing
                if (this.elements.errorContainer) {
                    this.hideElement(this.elements.errorContainer);
                }
            });
        }
    }

    /**
     * Set up event manager for schedule ended events
     */
    setupEventManager() {
        if (this.config.eventManager) {
            this.config.eventManager.setRole('student');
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
        }
    }

    /**
     * Handle schedule end event
     * @param {string} reason Reason message
     */
    handleScheduleEnd(reason) {
        this.log('Schedule ended: ' + reason);
        this.state.scheduleActive = false;
        // Disable input and button
        if (this.elements.codeInput) {
            this.elements.codeInput.disabled = true;
        }
        if (this.elements.submitBtn) {
            this.elements.submitBtn.disabled = true;
        }
        // Show error message
        this.showError(reason || 'Schedule has ended. Code entry is no longer available.');
    }

    /**
     * Submit the attendance code
     */
    submitCode() {
        // Check if already submitting
        if (this.state.isSubmitting) {
            return;
        }
        // Check if schedule is still active
        if (!this.state.scheduleActive) {
            this.showError('Schedule has ended. Code entry is no longer available.');
            return;
        }
        // Get code
        const code = this.elements.codeInput.value.trim();
        // Check if this is the same code we just submitted (within last 3 seconds)
        if (code === this.state.lastSubmittedCode &&
            this.state.lastAttemptTime &&
            (new Date() - this.state.lastAttemptTime) < 3000) {
            this.log('Same code submitted again too quickly, ignoring');
            return;
        }
        // Validate input
        if (!code) {
            this.showError('Please enter the attendance code.');
            return;
        }
        // Update state
        this.state.isSubmitting = true;
        this.state.lastSubmittedCode = code;
        this.state.lastAttemptTime = new Date();
        // Disable submit button and show loading
        this._setSubmitting(true);
        this.log('Submitting attendance code: ' + code);
        // Submit via Fetch API
        fetch(`${BASE_URL}student/attendance/submit_code`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: `code=${encodeURIComponent(code)}`
        })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`Server error: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                // Reset submitting state
                this.state.isSubmitting = false;
                this._setSubmitting(false);
                if (data.status === 'success') {
                    // Show success message
                    this.showSuccess(data);
                    // Clear input
                    this.elements.codeInput.value = '';
                    // Emit attendance event via Socket.IO
                    this.emitAttendanceEvent(data);
                    // Show SweetAlert notification if available
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Success!',
                            html: `Your attendance has been recorded for<br><strong>${data.schedule.course || data.schedule.name}</strong>`,
                            icon: 'success',
                            confirmButtonText: 'Great!'
                        });
                    }
                } else if (data.status === 'warning') {
                    // Show warning message
                    this.showWarning(data.message);
                } else {
                    // Show error message
                    this.showError(data.message || 'Failed to record attendance');
                }
            })
            .catch(error => {
                const errorMsg = error.message || 'Connection error';
                this.log(`AJAX Error: ${errorMsg}. Please try again.`, 'error');
                // Reset state
                this.state.isSubmitting = false;
                this._setSubmitting(false);
                // Show error message with advice
                this.showError(`Server error. Please try again or contact support if the problem persists.`);
                // Add delay before allowing resubmission
                setTimeout(() => {
                    if (this.elements.submitBtn) {
                        this.elements.submitBtn.disabled = false;
                    }
                    if (this.elements.codeInput) {
                        this.elements.codeInput.disabled = false;
                        this.elements.codeInput.focus();
                    }
                }, 2000);
            });
    }

    /**
     * Emit attendance event via Socket.IO
     * @param {Object} data - Attendance data from server
     */
    emitAttendanceEvent(data) {
        if (this.config.eventManager) {
            this.log('Emitting attendance event via EventManager');
            // Format attendance data
            const attendanceData = {
                schedule_id: data.schedule.id,
                student_id: data.student_id,
                nim: data.nim,
                full_name: data.full_name,
                attendance_time: new Date().toISOString(),
                attendance_method: 'random_code'
            };
            // Join schedule room
            this.config.eventManager.joinSchedule(data.schedule.id);
            // Emit attendance recorded event
            this.config.eventManager.recordAttendance(attendanceData);
        } else if (this.config.socketManager && this.config.socketManager.isConnected()) {
            this.log('Emitting attendance event via SocketManager');
            // Format attendance data
            const attendanceData = {
                schedule_id: data.schedule.id,
                student_id: data.student_id,
                nim: data.nim,
                full_name: data.full_name,
                attendance_time: new Date().toISOString(),
                attendance_method: 'random_code'
            };
            // Emit attendance recorded event
            this.config.socketManager.emit('attendance-recorded', attendanceData);
        }
    }

    /**
     * Set submitting state UI
     * @private
     * @param {boolean} isSubmitting - Whether form is submitting
     */
    _setSubmitting(isSubmitting) {
        if (this.elements.submitBtn) {
            this.elements.submitBtn.disabled = isSubmitting;
            if (isSubmitting) {
                this.elements.submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Processing...';
            } else {
                this.elements.submitBtn.innerHTML = '<i class="fas fa-check-circle me-1"></i> Submit Attendance';
            }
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
        // Update success message
        this.elements.resultDetails.innerHTML = `
            Course: <strong>${data.schedule.course || 'Unknown'}</strong><br>
            Schedule: <strong>${data.schedule.name || 'Unknown'}</strong><br>
            Date: <strong>${data.schedule.date || 'Today'}</strong><br>
            Time: <strong>${data.schedule.time || 'Current schedule'}</strong>
        `;
        // Show success container
        this.hideElement(this.elements.errorContainer);
        this.showElement(this.elements.resultContainer);
    }

    /**
     * Show warning message
     * @param {string} message - Warning message
     */
    showWarning(message) {
        if (!this.elements.errorContainer || !this.elements.errorMessage) return;
        // Update error message
        this.elements.errorMessage.textContent = message;
        // Set warning styles
        const alertEl = this.elements.errorContainer.querySelector('.alert');
        if (alertEl) {
            alertEl.classList.remove('alert-danger');
            alertEl.classList.add('alert-warning');
        }
        // Show error container
        this.hideElement(this.elements.resultContainer);
        this.showElement(this.elements.errorContainer);
    }

    /**
     * Show error message
     * @param {string} message - Error message
     */
    showError(message) {
        if (!this.elements.errorContainer || !this.elements.errorMessage) return;
        // Update error message
        this.elements.errorMessage.textContent = message;
        // Set error styles
        const alertEl = this.elements.errorContainer.querySelector('.alert');
        if (alertEl) {
            alertEl.classList.remove('alert-warning');
            alertEl.classList.add('alert-danger');
        }
        // Show error container
        this.hideElement(this.elements.resultContainer);
        this.showElement(this.elements.errorContainer);
    }

    /**
     * Show an element
     * @param {HTMLElement} element - Element to show
     */
    showElement(element) {
        if (element) element.classList.remove('d-none');
    }

    /**
     * Hide an element
     * @param {HTMLElement} element - Element to hide
     */
    hideElement(element) {
        if (element) element.classList.add('d-none');
    }

    /**
     * Log helper (only if debug is enabled)
     * @param {string} message - Message to log
     * @param {string} level - Log level ('log', 'warn', 'error')
     */
    log(message, level = 'log') {
        if (!this.config.debug) return;
        const prefix = '[Code Entry]';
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

// Initialize on DOM load
document.addEventListener('DOMContentLoaded', function () {
    // Create global instance if form exists
    if (document.getElementById('attendance-code-form')) {
        window.codeEntry = new EnhancedStudentCodeEntry();
    }
});

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = EnhancedStudentCodeEntry;
}