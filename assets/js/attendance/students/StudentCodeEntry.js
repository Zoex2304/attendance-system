/**
 * StudentCodeEntry.js
 * Handles student code entry for attendance
 * Inherits from AttendanceBaseComponent
 */

class StudentCodeEntry extends AttendanceBaseComponent {
    /**
     * Initialize the code entry component
     * @param {Object} options - Configuration options
     */
    constructor(options = {}) {
        // Call parent constructor
        super(options);
        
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
            ...options
        };
        
        // Component-specific state
        this.state = {
            ...this.state,
            isSubmitting: false,
            lastSubmittedCode: null,
            lastAttemptTime: null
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
        this.submitCode = this.submitCode.bind(this);
        this.showSuccess = this.showSuccess.bind(this);
        this.showError = this.showError.bind(this);
        this.showWarning = this.showWarning.bind(this);
        this._setSubmitting = this._setSubmitting.bind(this);
        this.emitAttendanceEvent = this.emitAttendanceEvent.bind(this);
    }
    
    /**
     * Initialize the code entry form
     * @override
     */
    initialize() {
        this.log('Initializing Student Code Entry');
        
        if (!this.elements.form) {
            this.log('Form element not found', 'error');
            return;
        }
        
        // Set up event handlers
        this.setupEventHandlers();
        
        // Initialize event manager
        super._initializeEventManager();
        
        // Set role to student
        if (this.config.eventManager) {
            this.config.eventManager.setRole('student');
        }
        
        // Mark as initialized
        this.state.initialized = true;
    }
    
    /**
     * Set up event handlers
     */
    setupEventHandlers() {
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
                this.hideElement(this.elements.errorContainer);
            });
        }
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
        
        // Get submit URL from config
        const submitUrl = AttendanceConfig.getConfig().api.submitCode;
        
        // Submit via API
        this.makeRequest(submitUrl, {
            method: 'POST',
            body: `code=${encodeURIComponent(code)}`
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
                    // Emit attendance event
                    this.emitAttendanceEvent(data);
                    // Show SweetAlert notification if available
                    AttendanceUtils.showToast(
                        'Success!',
                        `Your attendance has been recorded for ${data.schedule.course || data.schedule.name}`,
                        'success'
                    );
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
                }, AttendanceConfig.getConfig().timeouts.errorReset);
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
     * Handle schedule end event
     * @override
     * @param {string} reason - Reason for schedule ending
     */
    handleScheduleEnd(reason) {
        super.handleScheduleEnd(reason);
        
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
     * Clean up resources
     * @override
     */
    destroy() {
        // Remove event listeners
        if (this.elements.form) {
            this.elements.form.removeEventListener('submit', this.submitCode);
        }
        
        if (this.elements.codeInput) {
            this.elements.codeInput.removeEventListener('input', () => {});
        }
        
        // Call parent destroy
        super.destroy();
    }
}

// Initialize on DOM load
document.addEventListener('DOMContentLoaded', function() {
    // Create global instance if form exists
    if (document.getElementById(AttendanceConfig.getConfig().elementIds.codeEntry.form)) {
        window.codeEntry = new StudentCodeEntry();
    }
});

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = StudentCodeEntry;
} else {
    window.StudentCodeEntry = StudentCodeEntry; // Expose to global scope
}