/**
 * TeacherManualEntry.js
 * Handles manual entry of student attendance by teachers
 * Inherits from AttendanceBaseComponent
 */

class TeacherManualEntry extends AttendanceBaseComponent {
    /**
     * Initialize the manual entry system
     * @param {Object} options - Configuration options
     */
    constructor(options = {}) {
        // Call parent constructor
        super(options);

        // Get config settings
        const config = AttendanceConfig.getConfig();
        const elementIds = config.elementIds.manualEntry;

        // Component-specific configuration
        this.config = {
            ...this.config,
            triggerButtonId: elementIds.triggerButton,
            modalId: elementIds.modalId,
            modalContainerId: elementIds.modalContainer,
            scheduleId: null,
            ...options
        };

        // Component-specific state
        this.state = {
            ...this.state,
            isOpen: false,
            isSubmitting: false,
            lastSubmittedNim: null,
            lastAttemptTime: null,
            bootstrapModal: null
        };

        // DOM elements
        this.elements = {
            triggerButton: document.getElementById(this.config.triggerButtonId),
            modalContainer: document.getElementById(this.config.modalContainerId) || document.body,
            modal: null,
            form: null,
            nimInput: null,
            submitButton: null,
            resultMessage: null,
            resultAlert: null,
            errorMessage: null,
            errorAlert: null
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
        this.createModal = this.createModal.bind(this);
        this.openModal = this.openModal.bind(this);
        this.closeModal = this.closeModal.bind(this);
        this.submitManualEntry = this.submitManualEntry.bind(this);
        this.emitAttendanceEvent = this.emitAttendanceEvent.bind(this);
        this.showError = this.showError.bind(this);
    }

    /**
     * Initialize the manual entry system
     * @override
     */
    initialize() {
        this.log('Initializing Teacher Manual Entry');

        // Create modal if trigger button exists
        if (this.elements.triggerButton) {
            // Get schedule ID from button
            this.config.scheduleId = this.elements.triggerButton.dataset.scheduleId;

            // Create modal
            this.createModal();

            // Setup event handlers
            this.setupEventHandlers();
        }

        // Initialize event manager
        super._initializeEventManager();

        // Set role to teacher
        if (this.config.eventManager) {
            this.config.eventManager.setRole('teacher');

            // Register schedule ID if available
            if (this.config.scheduleId) {
                this.config.eventManager.joinSchedule(this.config.scheduleId);
                this.log('Joined schedule room: ' + this.config.scheduleId);
            }
        }

        // Listen for socket connection status
        if (this.config.socketManager) {
            this.state.connectionStatus = this.config.socketManager.isConnected() ? 'connected' : 'disconnected';

            this.config.socketManager.on('connect', () => {
                this.state.connectionStatus = 'connected';
            });

            this.config.socketManager.on('disconnect', () => {
                this.state.connectionStatus = 'disconnected';
            });
        }

        // Mark as initialized
        this.state.initialized = true;
    }

    /**
     * Create the manual entry modal
     */
    createModal() {
        // Create modal element if it doesn't exist
        if (!document.getElementById(this.config.modalId)) {
            const modalHtml = `
                <div class="modal fade" id="${this.config.modalId}" tabindex="-1" aria-labelledby="${this.config.modalId}Label" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header bg-primary text-white">
                                <h5 class="modal-title" id="${this.config.modalId}Label">
                                    <i class="fas fa-user-plus me-2"></i> Manual Attendance Entry
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <form id="manual-entry-form" class="needs-validation" novalidate>
                                    <div class="mb-3">
                                        <label for="student-nim" class="form-label">Student NIM</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                                            <input type="text" class="form-control" id="student-nim" 
                                                placeholder="Enter NIM (e.g. 21.IT.0001)" required>
                                            <div class="invalid-feedback">
                                                Please enter a valid student NIM.
                                            </div>
                                        </div>
                                        <small class="form-text text-muted">Enter the student's NIM to record their attendance (e.g. 21.IT.0001).</small>
                                    </div>
                                    
                                    <div id="manual-entry-result" class="alert alert-success mt-3 d-none">
                                        <i class="fas fa-check-circle me-2"></i>
                                        <span id="result-message"></span>
                                    </div>
                                    
                                    <div id="manual-entry-error" class="alert alert-danger mt-3 d-none">
                                        <i class="fas fa-exclamation-circle me-2"></i>
                                        <span id="error-message"></span>
                                    </div>
                                </form>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-primary" id="submit-manual-entry">
                                    <i class="fas fa-save me-1"></i> Record Attendance
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            // Append modal to container
            const modalElement = document.createElement('div');
            modalElement.innerHTML = modalHtml;
            this.elements.modalContainer.appendChild(modalElement);

            // Get modal elements
            this.elements.modal = document.getElementById(this.config.modalId);
            this.elements.form = document.getElementById('manual-entry-form');
            this.elements.nimInput = document.getElementById('student-nim');
            this.elements.submitButton = document.getElementById('submit-manual-entry');
            this.elements.resultMessage = document.getElementById('result-message');
            this.elements.errorMessage = document.getElementById('error-message');
            this.elements.resultAlert = document.getElementById('manual-entry-result');
            this.elements.errorAlert = document.getElementById('manual-entry-error');
        }
    }

    /**
     * Setup event handlers
     */
    setupEventHandlers() {
        // Trigger button click handler
        if (this.elements.triggerButton) {
            this.elements.triggerButton.addEventListener('click', () => {
                this.openModal();
            });
        }

        // Form submission
        if (this.elements.submitButton && this.elements.form) {
            this.elements.submitButton.addEventListener('click', (e) => {
                e.preventDefault();
                this.submitManualEntry();
            });

            // NIM input formatting - with auto-formatting
            if (this.elements.nimInput) {
                this.elements.nimInput.addEventListener('input', () => {
                    // Get current value and cursor position
                    let value = this.elements.nimInput.value;
                    const cursorPosition = this.elements.nimInput.selectionStart;
                    const oldLength = value.length;

                    // Auto-format the NIM as they type (adding dots)
                    // Remove existing dots first
                    const valueSansDots = value.replace(/\./g, '');

                    // Format based on pattern XX.XX.XXXX where X is a digit or letter
                    const match = valueSansDots.match(/^(\d{0,2})([A-Za-z]{0,2})(\d{0,4})$/i);

                    if (match) {
                        let formattedNIM = '';

                        // Add first segment (2 digits)
                        if (match[1]) {
                            formattedNIM += match[1];
                            // Add dot after first segment if complete
                            if (match[1].length === 2 && (match[2] || match[3])) {
                                formattedNIM += '.';
                            }
                        }

                        // Add second segment (2 letters)
                        if (match[2]) {
                            formattedNIM += match[2].toUpperCase();
                            // Add dot after second segment if complete
                            if (match[2].length === 2 && match[3]) {
                                formattedNIM += '.';
                            }
                        }

                        // Add third segment (4 digits)
                        if (match[3]) {
                            formattedNIM += match[3];
                        }

                        // Update the value only if it's different to avoid cursor jumping
                        if (value !== formattedNIM) {
                            // Determine new cursor position
                            const dotsBeforeCursor = (value.substring(0, cursorPosition).match(/\./g) || []).length;
                            const newDotsBeforeCursor = (formattedNIM.substring(0, cursorPosition).match(/\./g) || []).length;
                            const cursorDelta = newDotsBeforeCursor - dotsBeforeCursor;

                            // Update value
                            this.elements.nimInput.value = formattedNIM;

                            // Restore cursor position
                            this.elements.nimInput.setSelectionRange(
                                cursorPosition + cursorDelta,
                                cursorPosition + cursorDelta
                            );
                        }
                    }

                    // Hide previous messages when input changes
                    this.hideElement(this.elements.resultAlert);
                    this.hideElement(this.elements.errorAlert);
                });

                // Add keyboard handler for Enter key
                this.elements.nimInput.addEventListener('keypress', (e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        this.submitManualEntry();
                    }
                });
            }
        }

        // Modal events
        if (this.elements.modal) {
            this.elements.modal.addEventListener('shown.bs.modal', () => {
                this.state.isOpen = true;

                // Focus NIM input
                if (this.elements.nimInput) {
                    this.elements.nimInput.focus();
                }

                // Hide previous messages
                this.hideElement(this.elements.resultAlert);
                this.hideElement(this.elements.errorAlert);
            });

            this.elements.modal.addEventListener('hidden.bs.modal', () => {
                this.state.isOpen = false;

                // Reset form
                if (this.elements.form) {
                    this.elements.form.reset();
                }

                // Re-enable submit button
                if (this.elements.submitButton) {
                    this.elements.submitButton.disabled = false;
                    this.elements.submitButton.innerHTML = '<i class="fas fa-save me-1"></i> Record Attendance';
                }
            });
        }
    }

    /**
     * Open the manual entry modal
     */
    openModal() {
        if (this.elements.modal) {
            // Don't open if schedule is not active
            if (!this.state.scheduleActive) {
                this.log('Cannot open modal: Schedule is not active');
                return;
            }

            // Create Bootstrap modal instance if it doesn't exist
            if (!this.state.bootstrapModal) {
                this.state.bootstrapModal = new bootstrap.Modal(this.elements.modal);
            }

            // Show modal
            this.state.bootstrapModal.show();
        }
    }

    /**
     * Close the manual entry modal
     */
    closeModal() {
        if (this.state.bootstrapModal) {
            this.state.bootstrapModal.hide();
        }
    }

    /**
     * Submit manual attendance entry
     */
    submitManualEntry() {
        // Check if already submitting
        if (this.state.isSubmitting) {
            return;
        }

        // Check if schedule is still active
        if (!this.state.scheduleActive) {
            this.showError('Schedule has ended. Attendance can no longer be recorded.');
            return;
        }

        // Get NIM value
        const nim = this.elements.nimInput.value.trim();

        // Check if this is the same NIM we just submitted recently (within last 3 seconds)
        if (nim === this.state.lastSubmittedNim &&
            this.state.lastAttemptTime &&
            (new Date() - this.state.lastAttemptTime) < 3000) {
            this.log('Same NIM submitted again too quickly, ignoring');
            return;
        }

        // Validate input - make sure NIM is not empty
        if (!nim) {
            this.elements.nimInput.classList.add('is-invalid');
            return;
        } else {
            this.elements.nimInput.classList.remove('is-invalid');
        }

        // Hide previous messages
        this.hideElement(this.elements.resultAlert);
        this.hideElement(this.elements.errorAlert);

        // Set submitting state
        this.state.isSubmitting = true;
        this.state.lastSubmittedNim = nim;
        this.state.lastAttemptTime = new Date();

        // Disable submit button and show loading
        if (this.elements.submitButton) {
            this.elements.submitButton.disabled = true;
            this.elements.submitButton.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Processing...';
        }

        this.log('Submitting manual attendance for NIM: ' + nim);

        // Get API endpoint from config
        const submitUrl = AttendanceConfig.getConfig().api.recordManualAttendance;

        // Submit via fetch API
        this.makeRequest(submitUrl, {
            method: 'POST',
            body: `schedule_id=${this.config.scheduleId}&student_nim=${encodeURIComponent(nim)}`
        })
            .then(data => {
                // Reset submitting state
                this.state.isSubmitting = false;

                if (data.status === 'success') {
                    // Show success message
                    if (this.elements.resultMessage) {
                        this.elements.resultMessage.textContent = `Attendance recorded for ${data.student.full_name} (${data.student.nim})`;
                    }
                    this.showElement(this.elements.resultAlert);

                    // Clear input for next entry
                    if (this.elements.nimInput) {
                        this.elements.nimInput.value = '';
                        this.elements.nimInput.focus();
                    }

                    // Re-enable submit button
                    if (this.elements.submitButton) {
                        this.elements.submitButton.disabled = false;
                        this.elements.submitButton.innerHTML = '<i class="fas fa-save me-1"></i> Record Attendance';
                    }

                    // Emit attendance event via Socket.IO
                    this.emitAttendanceEvent(data);

                    // Show Toast notification
                    AttendanceUtils.showToast(
                        'Success!',
                        `Attendance recorded for ${data.student.full_name}`,
                        'success'
                    );
                } else {
                    // Show error message
                    if (this.elements.errorMessage) {
                        this.elements.errorMessage.textContent = data.message || 'Failed to record attendance';
                    }
                    this.showElement(this.elements.errorAlert);

                    // Re-enable submit button
                    if (this.elements.submitButton) {
                        this.elements.submitButton.disabled = false;
                        this.elements.submitButton.innerHTML = '<i class="fas fa-save me-1"></i> Record Attendance';
                    }
                }
            })
            .catch(error => {
                this.log('AJAX Error: ' + error.message, 'error');

                // Reset submitting state
                this.state.isSubmitting = false;

                // Show error message
                if (this.elements.errorMessage) {
                    this.elements.errorMessage.textContent = error.message || 'Failed to connect to server';
                }
                this.showElement(this.elements.errorAlert);

                // Re-enable submit button
                if (this.elements.submitButton) {
                    this.elements.submitButton.disabled = false;
                    this.elements.submitButton.innerHTML = '<i class="fas fa-save me-1"></i> Record Attendance';
                }
            });
    }

    /**
     * Emit attendance event
     * @param {Object} data - Attendance data from server response
     * @returns {boolean} Success status
     */
    emitAttendanceEvent(data) {
        // Ensure consistent schedule_id format
        const scheduleId = data.schedule?.id || data.schedule_id || this.config.scheduleId;

        // Prepare attendance data with consistent format
        const attendanceData = {
            schedule_id: String(scheduleId),
            student_id: data.student.id,
            nim: data.student.nim,
            full_name: data.student.full_name,
            attendance_time: new Date().toISOString(),
            attendance_method: 'nim_input'
        };

        this.log('Attendance data for realtime update:', attendanceData);

        // FIRST PRIORITY: Update local UI immediately via namespace
        if (window.AttendanceSystem && window.AttendanceSystem.UI) {
            this.log('Updating UI directly via AttendanceSystem.UI.updateAttendance');
            window.AttendanceSystem.UI.updateAttendance(attendanceData);
        }

        // SECOND PRIORITY: Use EventManager if available
        if (this.config.eventManager) {
            this.log('Emitting attendance event via AttendanceEventManager');

            // JOIN SCHEDULE if not already joined
            if (this.config.eventManager.getScheduleId() !== scheduleId) {
                this.config.eventManager.joinSchedule(scheduleId);
                this.log('Joined schedule room: ' + scheduleId);
            }

            // Explicitly set role to ensure proper event handling
            this.config.eventManager.setRole('teacher');

            // Send to server via EventManager
            this.config.eventManager.recordAttendance(attendanceData);
            return true;
        }

        // THIRD PRIORITY: Use direct SocketManager
        if (this.config.socketManager && this.config.socketManager.isConnected()) {
            this.log('Fallback: Emitting via socket manager');
            this.config.socketManager.emit('attendance-recorded', attendanceData);
            return true;
        }

        // If we get here, we couldn't send the event
        this.log('WARNING: Could not emit attendance event - no suitable transport available', 'warn');
        return false;
    }

    /**
     * Show error message
     * @param {string} message - Error message
     * @param {string} type - Error type ('error' or 'warning')
     */
    showError(message, type = 'error') {
        if (!this.elements.errorContainer || !this.elements.errorMessage) {
            // Use the modal error elements instead
            if (this.elements.errorAlert && this.elements.errorMessage) {
                this.elements.errorMessage.textContent = message;
                this.showElement(this.elements.errorAlert);
            }
            return;
        }

        // Update error message
        this.elements.errorMessage.textContent = message;

        // Set appropriate styling based on type
        const alertEl = this.elements.errorContainer.querySelector('.alert');
        if (alertEl) {
            if (type === 'warning') {
                alertEl.classList.remove('alert-danger');
                alertEl.classList.add('alert-warning');

                // Update icon
                const icon = this.elements.errorContainer.querySelector('.icon-circle i');
                if (icon) {
                    icon.classList.remove('fa-exclamation-circle');
                    icon.classList.add('fa-exclamation-triangle');
                }
            } else {
                alertEl.classList.remove('alert-warning');
                alertEl.classList.add('alert-danger');

                // Update icon
                const icon = this.elements.errorContainer.querySelector('.icon-circle i');
                if (icon) {
                    icon.classList.remove('fa-exclamation-triangle');
                    icon.classList.add('fa-exclamation-circle');
                }
            }
        }

        // Show error container
        this.showElement(this.elements.errorContainer);
    }

    /**
     * Set the current schedule ID
     * @param {string|number} scheduleId - Schedule ID to set
     */
    setScheduleId(scheduleId) {
        this.config.scheduleId = scheduleId;
    }

    /**
     * Handle schedule end event
     * @override
     * @param {string} reason - Reason for schedule ending
     */
    handleScheduleEnd(reason) {
        super.handleScheduleEnd(reason);

        this.log('Schedule ended: ' + reason);

        // Hide manual entry button
        if (this.elements.triggerButton) {
            this.elements.triggerButton.style.display = 'none';
        }

        // Close modal if open
        if (this.state.isOpen) {
            this.closeModal();
        }
    }

    /**
     * Clean up resources
     * @override
     */
    destroy() {
        // Remove event listeners
        if (this.elements.triggerButton) {
            this.elements.triggerButton.removeEventListener('click', this.openModal);
        }

        if (this.elements.submitButton) {
            this.elements.submitButton.removeEventListener('click', this.submitManualEntry);
        }

        if (this.elements.nimInput) {
            this.elements.nimInput.removeEventListener('input', () => { });
            this.elements.nimInput.removeEventListener('keypress', () => { });
        }

        // Close and destroy modal if open
        if (this.state.isOpen) {
            this.closeModal();
        }

        // Call parent destroy
        super.destroy();
    }
}

// Initialize on DOM load
document.addEventListener('DOMContentLoaded', function () {
    // Create global instance if trigger button <exists></exists>
    if (document.getElementById(AttendanceConfig.getConfig().elementIds.manualEntry.triggerButton)) {
        window.manualEntry = new TeacherManualEntry({
            debug: AttendanceConfig.isDebugMode()
        });
    }
});

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = TeacherManualEntry;
} else {
    window.TeacherManualEntry = TeacherManualEntry; // Expose to global scope
}