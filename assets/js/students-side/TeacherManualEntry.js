/**
 * TeacherManualEntry.js
 * Handles manual entry of student attendance by teachers
 * Inherits from BaseComponent
 */

class TeacherManualEntry extends BaseComponent {
    /**
     * Initialize the manual entry system
     * @param {Object} options - Configuration options
     */
    constructor(options = {}) {
        // Call parent constructor with enhanced options
        super({
            componentId: 'TeacherManualEntry',
            ...options
        });

        // Get config settings
        const config = AttendanceConfig.getConfig();
        const elementIds = config.elementIds.manualEntry;

        // Component-specific configuration
        this.config = {
            ...this.config,
            triggerButtonId: elementIds.triggerButton,
            modalId: elementIds.modalId,
            modalContainerId: elementIds.modalContainer,
            scheduleId: this.state.scheduleId,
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
        this.createModal = this.createModal.bind(this);
        this.openModal = this.openModal.bind(this);
        this.closeModal = this.closeModal.bind(this);
        this.submitManualEntry = this.submitManualEntry.bind(this);
        this.emitAttendanceEvent = this.emitAttendanceEvent.bind(this);
        this.showSuccess = this.showSuccess.bind(this);
        this.showWarning = this.showWarning.bind(this);
        this.showError = this.showError.bind(this);
        this._setSubmitting = this._setSubmitting.bind(this);
    }

    /**
     * Initialize the manual entry system
     * @override
     */
    initialize() {
        this.log('Initializing Teacher Manual Entry');

        // TAMBAHKAN INI: Cari schedule ID dari berbagai sumber
        // 1. Dari global variable window.SCHEDULE_ID
        if (window.SCHEDULE_ID) {
            this.config.scheduleId = window.SCHEDULE_ID;
            this.state.scheduleId = window.SCHEDULE_ID;
            this.log('Schedule ID from global variable: ' + this.config.scheduleId);
        }

        // 2. Dari controller config
        if (!this.config.scheduleId && this.state.scheduleId) {
            this.config.scheduleId = this.state.scheduleId;
            this.log('Schedule ID from state: ' + this.config.scheduleId);
        }

        // Create modal if trigger button exists
        if (this.elements.triggerButton) {
            // 3. Dari data attribute pada tombol
            const buttonScheduleId = this.elements.triggerButton.dataset.scheduleId;
            if (buttonScheduleId) {
                this.config.scheduleId = buttonScheduleId;
                this.state.scheduleId = buttonScheduleId;
                this.log('Schedule ID from trigger button data attribute: ' + this.config.scheduleId);
            }

            // Create modal
            this.createModal();

            // Setup event handlers
            this.setupEventHandlers();
        }

        // Call parent initialize to set up event subscriptions
        super.initialize();

        // Set role to teacher
        if (this.config.eventManager) {
            this.config.eventManager.setRole('teacher');

            // Register schedule ID if available
            if (this.config.scheduleId) {
                this.config.eventManager.joinSchedule(this.config.scheduleId);
                this.log('Joined schedule room: ' + this.config.scheduleId);
            }
        }

        // TAMBAHKAN INI: Log untuk debugging
        console.log('[TeacherManualEntry] Schedule ID status:');
        console.log('- config.scheduleId:', this.config.scheduleId);
        console.log('- state.scheduleId:', this.state.scheduleId);
        console.log('- window.SCHEDULE_ID:', window.SCHEDULE_ID);
        console.log('- button dataset scheduleId:', this.elements.triggerButton ?
            this.elements.triggerButton.dataset.scheduleId : 'button not found');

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
            // Manual entry should always be available for teachers
            // They need to be able to record attendance manually anytime
            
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

        // Pastikan kita memiliki schedule ID yang valid dari berbagai sumber
        if (!this.config.scheduleId) {
            // Coba ambil dari global variable
            if (window.SCHEDULE_ID) {
                this.config.scheduleId = window.SCHEDULE_ID;
                this.log('Using schedule ID from global variable: ' + this.config.scheduleId);
            }
            // Coba ambil dari state
            else if (this.state.scheduleId) {
                this.config.scheduleId = this.state.scheduleId;
                this.log('Using schedule ID from state: ' + this.config.scheduleId);
            }
            // Coba ambil dari trigger button
            else if (this.elements.triggerButton && this.elements.triggerButton.dataset.scheduleId) {
                this.config.scheduleId = this.elements.triggerButton.dataset.scheduleId;
                this.log('Using schedule ID from trigger button: ' + this.config.scheduleId);
            }
        }

        // Periksa ulang schedule ID
        if (!this.config.scheduleId) {
            this.showError('No schedule ID found. Cannot record attendance.');
            this.log('Missing schedule ID in submitManualEntry', 'error');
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

        // Display submitting state
        this._setSubmitting(true);

        this.log('Submitting manual attendance for NIM: ' + nim + ' with Schedule ID: ' + this.config.scheduleId);

        // Make request using API service
        this.config.apiService.recordManualAttendance(this.config.scheduleId, nim)
            .then(data => {
                console.log("Raw data object:", data);
                console.log("Stringified data:", JSON.stringify(data, null, 2));

                // Reset submitting state
                this.state.isSubmitting = false;
                this._setSubmitting(false);

                if (data.status === 'success') {
                    // PERBAIKAN: Handle struktur response yang berbeda
                    // API mengembalikan data flat, bukan nested dalam objek 'student'
                    const studentData = data.student || {
                        id: data.student_id,
                        full_name: data.full_name,
                        nim: data.nim,
                        email: data.email
                    };

                    // Show success message
                    this.showSuccess(`Attendance recorded for ${studentData.full_name} (${studentData.nim})`);

                    // Clear input for next entry
                    if (this.elements.nimInput) {
                        this.elements.nimInput.value = '';
                        this.elements.nimInput.focus();
                    }

                    // PERBAIKAN: Buat struktur data yang sesuai untuk emitAttendanceEvent
                    const normalizedData = {
                        status: data.status,
                        message: data.message,
                        student: studentData,
                        schedule: data.schedule,
                        schedule_id: data.schedule?.id || this.config.scheduleId
                    };

                    // Emit attendance event via EventManager
                    this.emitAttendanceEvent(normalizedData);

                    // Show Toast notification
                    AttendanceUtils.showToast(
                        'Success!',
                        `Attendance recorded for ${studentData.full_name}`,
                        'success'
                    );
                } else {
                    // Show error or warning message based on status
                    if (data.status === 'warning') {
                        this.showWarning(data.message || 'Student already attended');
                    } else {
                        this.showError(data.message || 'Failed to record attendance');
                    }
                }
            })
            .catch(error => {
                this.log('API Error: ' + error.message, 'error');

                // Reset submitting state
                this.state.isSubmitting = false;
                this._setSubmitting(false);

                // Show error message
                this.showError(error.message || 'Failed to connect to server');
            });
    }

    /**
     * Set submitting state UI
     * @private
     * @param {boolean} isSubmitting - Whether form is submitting
     */
    _setSubmitting(isSubmitting) {
        if (this.elements.submitButton) {
            this.elements.submitButton.disabled = isSubmitting;
            if (isSubmitting) {
                this.elements.submitButton.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Processing...';
            } else {
                this.elements.submitButton.innerHTML = '<i class="fas fa-save me-1"></i> Record Attendance';
            }
        }

        if (this.elements.nimInput) {
            this.elements.nimInput.disabled = isSubmitting;
        }
    }

    /**
     * Emit attendance event
     * @param {Object} data - Attendance data from server response
     * @returns {boolean} Success status
     */
    emitAttendanceEvent(data) {
        if (!data || !data.student) {
            this.log('Invalid attendance data', 'error');
            return false;
        }

        // Update UI lokal terlebih dahulu
        if (window.AttendanceSystem && window.AttendanceSystem.UI) {
            this.log('Updating UI directly via AttendanceSystem.UI.updateAttendance');
            window.AttendanceSystem.UI.updateAttendance(data);
        }

        if (this.config.eventManager) {
            const scheduleId = data.schedule?.id || data.schedule_id;

            // [PERBAIKAN] Buat payload yang lengkap dari objek 'data' yang diterima.
            const payload = {
                student_id: data.student.id,
                nim: data.student.nim,
                full_name: data.student.full_name,
                email: data.student.email,
                schedule: data.schedule,
                schedule_id: scheduleId, // Pastikan 'schedule_id' ada di level atas
                attendance_time: new Date().toISOString(),
                attendance_method: 'nim_input'
            };

            return this.config.eventManager.recordAttendance(payload);
        }

        return false;
    }

    /**
     * Show success message
     * @param {string} message - Success message
     */
    showSuccess(message) {
        if (!this.elements.resultAlert || !this.elements.resultMessage) return;

        // Update message
        this.elements.resultMessage.textContent = message;

        // Show success alert
        this.hideElement(this.elements.errorAlert);
        this.showElement(this.elements.resultAlert);
    }

    /**
     * Show warning message
     * @param {string} message - Warning message
     */
    showWarning(message) {
        if (!this.elements.errorAlert || !this.elements.errorMessage) return;

        // Update error message
        this.elements.errorMessage.textContent = message;

        // Set warning styles
        this.elements.errorAlert.classList.remove('alert-danger');
        this.elements.errorAlert.classList.add('alert-warning');

        // Show error container
        this.hideElement(this.elements.resultAlert);
        this.showElement(this.elements.errorAlert);
    }

    /**
     * Show error message
     * @param {string} message - Error message
     */
    showError(message) {
        if (!this.elements.errorAlert || !this.elements.errorMessage) return;

        // Update error message
        this.elements.errorMessage.textContent = message;

        // Set error styles
        this.elements.errorAlert.classList.remove('alert-warning');
        this.elements.errorAlert.classList.add('alert-danger');

        // Show error container
        this.hideElement(this.elements.resultAlert);
        this.showElement(this.elements.errorAlert);
    }

    /**
     * Modified showElement method to ensure element is visible
     * @param {HTMLElement} element - Element to show
     */
    showElement(element) {
        if (element) {
            element.classList.remove('d-none');
            element.style.display = 'block'; // Force display block
        }
    }

    /**
     * Modified hideElement method to ensure element is hidden
     * @param {HTMLElement} element - Element to hide
     */
    hideElement(element) {
        if (element) {
            element.classList.add('d-none');
            element.style.display = 'none'; // Force display none
        }
    }

    /**
     * Set the current schedule ID
     * @param {string|number} scheduleId - Schedule ID to set
     */
    setScheduleId(scheduleId) {
        this.config.scheduleId = scheduleId;
        this.state.scheduleId = scheduleId;
    }

    /**
     * Handle connection status change
     * @override
     * @param {string} status - New connection status
     * @param {string} message - Status message
     */
    _handleConnectionStatusChanged(status, message) {
        super._handleConnectionStatusChanged(status, message);

        // Disable modal if connection lost
        if (status === 'error' || status === 'disconnected') {
            if (this.elements.triggerButton) {
                this.elements.triggerButton.disabled = true;
                this.elements.triggerButton.title = status === 'error' ?
                    `Connection error: ${message}` :
                    'Disconnected from server. Reconnecting...';
            }

            // If modal is open, show error
            if (this.state.isOpen) {
                this.showError(status === 'error' ?
                    `Connection error: ${message}` :
                    'Lost connection to server. Please try again later.');
            }
        } else if (status === 'connected') {
            // Re-enable button when connection restored
            if (this.elements.triggerButton && this.state.scheduleActive) {
                this.elements.triggerButton.disabled = false;
                this.elements.triggerButton.title = '';
            }

            // If modal is open, clear any connection error messages
            if (this.state.isOpen) {
                this.hideElement(this.elements.errorAlert);
            }
        }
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
     * Handle events from EventManager
     * @override
     * @param {string} eventType - Event type
     * @param {Object} eventData - Event data
     */
    handleEvent(eventType, eventData) {
        // Call parent handler first
        super.handleEvent(eventType, eventData);

        // Handle specific events
        switch (eventType) {
            case 'attendanceRecorded':
            case 'newAttendance':
                // Update UI if modal is open to show feedback
                if (this.state.isOpen && this.elements.nimInput &&
                    this.elements.nimInput.value.trim() === eventData.nim) {
                    this.showSuccess(`Attendance recorded for ${eventData.full_name}`);
                    this.elements.nimInput.value = '';
                    this.elements.nimInput.focus();
                }
                break;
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

        // Call parent destroy to unsubscribe from events
        super.destroy();
    }
}

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = TeacherManualEntry;
} else {
    window.TeacherManualEntry = TeacherManualEntry; // Expose to global scope
}