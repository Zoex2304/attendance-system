/**
 * Enhanced Student QR Scanner
 * Improved version with better error handling, real-time updates, and integration with SocketManager
 * Updated to work with course_schedules instead of attendance_sessions
 */
class EnhancedStudentQRScanner {
    /**
     * Initialize the QR scanner
     * @param {Object} options - Configuration options
     */
    constructor(options = {}) {
        // Default configuration
        this.config = {
            containerId: 'qr-reader',
            permissionRequestId: 'permission-request',
            requestPermissionBtnId: 'request-permission-btn',
            cameraControlsId: 'camera-controls',
            switchCameraBtnId: 'switch-camera',
            scanningInstructionsId: 'scanning-instructions',
            resultContainerId: 'result-container',
            errorContainerId: 'error-container',
            resultDetailsSelector: '.result-details',
            errorMessageSelector: '.error-message',
            retryButtonId: 'retry-button',
            debug: true,
            socketManager: window.socketManager,
            eventManager: window.attendanceEventManager,
            ...options
        };
        // Get DOM elements
        this.elements = {
            container: document.getElementById(this.config.containerId),
            permissionRequest: document.getElementById(this.config.permissionRequestId),
            requestPermissionBtn: document.getElementById(this.config.requestPermissionBtnId),
            cameraControls: document.getElementById(this.config.cameraControlsId),
            switchCameraBtn: document.getElementById(this.config.switchCameraBtnId),
            scanningInstructions: document.getElementById(this.config.scanningInstructionsId),
            resultContainer: document.getElementById(this.config.resultContainerId),
            errorContainer: document.getElementById(this.config.errorContainerId),
            resultDetails: document.querySelector(this.config.resultDetailsSelector),
            errorMessage: document.querySelector(this.config.errorMessageSelector),
            retryButton: document.getElementById(this.config.retryButtonId)
        };
        // Scanner state
        this.state = {
            scanner: null,
            currentCamera: 'environment', // Start with back camera
            isScanning: false,
            hasPermission: false,
            scheduleActive: true, // Changed from sessionActive
            lastQrValue: null,
            scanCount: 0
        };
        // Initialize
        this.initialize();
    }

    /**
     * Initialize the QR scanner component
     */
    initialize() {
        this.log('Initializing Student QR Scanner');
        // Setup event manager for schedule ended events (renamed from session ended)
        if (this.config.eventManager) {
            this.config.eventManager.setRole('student');
            // Listen for schedule ended event
            this.config.eventManager.onScheduleEnded(data => {
                this.log('Schedule ended event received', data);
                this.handleScheduleEnded(data.reason || 'Schedule has ended');
            });
            // Listen for schedule status changed event
            this.config.eventManager.onScheduleStatusChanged(data => {
                this.log('Schedule status changed event received', data);
                if (data.status === 'deactivated' || data.status === 'deleted') {
                    this.handleScheduleEnded(data.message || `Schedule ${data.status}`);
                }
            });
        }
        // Set up event listeners for UI elements
        this.setupEventListeners();
        // Initialize UI
        this.initializeUI();
    }

    /**
     * Set up event listeners for UI elements
     */
    setupEventListeners() {
        // Request permission button
        if (this.elements.requestPermissionBtn) {
            this.elements.requestPermissionBtn.addEventListener('click', () => {
                this.initScanner();
            });
        }
        // Switch camera button
        if (this.elements.switchCameraBtn) {
            this.elements.switchCameraBtn.addEventListener('click', () => {
                this.toggleCamera();
            });
        }
        // Retry button
        if (this.elements.retryButton) {
            this.elements.retryButton.addEventListener('click', () => {
                this.hideElement(this.elements.errorContainer);
                this.hideElement(this.elements.resultContainer);
                this.initScanner();
            });
        }
    }

    /**
     * Initialize UI state
     */
    initializeUI() {
        // Hide QR reader and show permission request
        if (this.elements.container) {
            this.elements.container.classList.add('d-none');
        }
        if (this.elements.permissionRequest) {
            this.elements.permissionRequest.style.display = 'block';
        }
        // Hide other elements
        this.hideElement(this.elements.cameraControls);
        this.hideElement(this.elements.scanningInstructions);
        this.hideElement(this.elements.resultContainer);
        this.hideElement(this.elements.errorContainer);
    }

    /**
     * Initialize QR scanner after permission is granted
     */
    initScanner() {
        if (!this.elements.container) {
            this.log('QR container element not found', 'error');
            return;
        }
        // Check if schedule is still active
        if (!this.state.scheduleActive) {
            this.showError('Schedule has ended. QR code scanning is no longer available.');
            return;
        }
        // Hide permission request, show scanner
        if (this.elements.permissionRequest) {
            this.elements.permissionRequest.style.display = 'none';
        }
        this.elements.container.classList.remove('d-none');
        // Show controls and instructions
        this.showElement(this.elements.cameraControls);
        this.showElement(this.elements.scanningInstructions);
        try {
            // Configuration for QR scanner
            const qrConfig = {
                fps: 10,
                qrbox: { width: 250, height: 250 },
                formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE],
                rememberLastUsedCamera: true,
                showTorchButtonIfSupported: true,
                useBarCodeDetectorIfSupported: true
            };
            // Create scanner
            this.state.scanner = new Html5Qrcode(this.config.containerId);
            // Start scanner with chosen camera
            this.startScanner(this.state.currentCamera, qrConfig);
            // Indicate we're scanning
            this.state.isScanning = true;
            this.state.hasPermission = true;
            // Add scanning animation
            this.addScanAnimation();
        } catch (error) {
            this.log('Error initializing scanner: ' + error.message, 'error');
            this.showError('Failed to initialize camera. Please make sure you have granted camera permissions.');
        }
    }

    /**
     * Start scanner with specified camera
     * @param {string} cameraId - Camera ID or facing mode
     * @param {Object} qrConfig - QR scanner configuration
     */
    startScanner(cameraId, qrConfig) {
        if (!this.state.scanner) return;
        const facingMode = cameraId === 'environment' ? { exact: 'environment' } : { exact: 'user' };
        // Get available cameras
        Html5Qrcode.getCameras().then(devices => {
            if (devices && devices.length) {
                // Choose camera
                let cameraToUse;
                if (devices.length === 1) {
                    // Only one camera available, use it
                    cameraToUse = devices[0].id;
                } else {
                    // Try to find the requested camera type
                    if (cameraId === 'environment') {
                        // For back camera, try to find one that says "back" or "environment"
                        const backCam = devices.find(device =>
                            device.label.toLowerCase().includes('back') ||
                            device.label.toLowerCase().includes('environment')
                        );
                        cameraToUse = backCam ? backCam.id : devices[0].id;
                    } else {
                        // For front camera, try to find one that says "front" or "user"
                        const frontCam = devices.find(device =>
                            device.label.toLowerCase().includes('front') ||
                            device.label.toLowerCase().includes('user')
                        );
                        cameraToUse = frontCam ? frontCam.id : devices[0].id;
                    }
                }
                // Start scanner with selected camera
                this.state.scanner.start(
                    { deviceId: { exact: cameraToUse } },
                    qrConfig,
                    (decodedText, decodedResult) => this.onScanSuccess(decodedText, decodedResult),
                    (errorMessage) => this.onScanFailure(errorMessage)
                ).catch(err => {
                    this.log('Error starting scanner: ' + err.message, 'error');
                    this.showError('Failed to start camera. Please try again or use a different device.');
                });
            } else {
                this.showError('No cameras found on your device.');
            }
        }).catch(err => {
            this.log('Error getting cameras: ' + err.message, 'error');
            // Fallback method if getCameras fails
            this.state.scanner.start(
                { facingMode: facingMode },
                qrConfig,
                (decodedText, decodedResult) => this.onScanSuccess(decodedText, decodedResult),
                (errorMessage) => this.onScanFailure(errorMessage)
            ).catch(err => {
                this.log('Error starting scanner (fallback): ' + err.message, 'error');
                this.showError('Could not access your camera. Please check permissions.');
            });
        });
    }

    /**
     * Toggle between front and back camera
     */
    toggleCamera() {
        if (!this.state.scanner || !this.state.isScanning) return;
        // Check if schedule is still active
        if (!this.state.scheduleActive) {
            this.showError('Schedule has ended. QR code scanning is no longer available.');
            return;
        }
        // Stop current scanner
        this.state.scanner.stop().then(() => {
            // Switch camera
            this.state.currentCamera = this.state.currentCamera === 'environment' ? 'user' : 'environment';
            // Update button text
            if (this.elements.switchCameraBtn) {
                const icon = this.elements.switchCameraBtn.querySelector('i') || document.createElement('i');
                icon.className = 'fas fa-sync-alt me-1';
                this.elements.switchCameraBtn.textContent = ' Switch to ' + (this.state.currentCamera === 'environment' ? 'Back' : 'Front') + ' Camera';
                this.elements.switchCameraBtn.prepend(icon);
            }
            // Restart scanner with new camera
            const qrConfig = {
                fps: 10,
                qrbox: { width: 250, height: 250 },
                formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE],
                showTorchButtonIfSupported: true
            };
            this.startScanner(this.state.currentCamera, qrConfig);
        }).catch(err => {
            this.log('Error stopping scanner: ' + err.message, 'error');
        });
    }

    /**
     * Handle successful QR scan
     * @param {string} decodedText - Decoded QR text
     * @param {Object} decodedResult - Full decode result
     */
    onScanSuccess(decodedText, decodedResult) {
        // Check if schedule is still active
        if (!this.state.scheduleActive) {
            this.stopScanner();
            this.showError('Schedule has ended. QR code scanning is no longer available.');
            return;
        }
        // Ignore same QR code scanned again
        if (decodedText === this.state.lastQrValue) {
            this.log('Same QR code scanned again, ignoring');
            return;
        }
        this.state.lastQrValue = decodedText;
        this.state.scanCount++;
        // Pause scanner while processing
        if (this.state.scanner && this.state.isScanning) {
            this.state.scanner.pause();
        }
        this.log(`QR code detected: ${decodedText}`);
        // Process QR code
        this.processQRCode(decodedText);
    }

    /**
     * Handle scan failure
     * @param {string} error - Error message
     */
    onScanFailure(error) {
        // Ignore failures unless it's a critical error
        if (error && !error.includes("No QR code found")) {
            this.log(`QR scan error: ${error}`, 'warn');
        }
    }

    /**
     * Process QR code data
     * @param {string} qrData - QR code data
     */
    processQRCode(qrData) {
        // Check if schedule is still active
        if (!this.state.scheduleActive) {
            this.stopScanner();
            this.showError('Schedule has ended. QR code scanning is no longer available.');
            return;
        }
        this.log('Processing QR code: ' + qrData);
        // Call the API endpoint for QR submission
        fetch(`${BASE_URL}api/api_attendance/submit_qr`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'qr_data=' + encodeURIComponent(qrData)
        })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`Server error: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                if (data.status === 'success') {
                    // Show success UI
                    if (this.elements.resultDetails) {
                        this.elements.resultDetails.innerHTML =
                            `Course: <strong>${data.schedule.course}</strong><br>` +
                            `Schedule: <strong>${data.schedule.name}</strong><br>` +
                            `Date: <strong>${data.schedule.date}</strong><br>` +
                            `Time: <strong>${data.schedule.time}</strong>`;
                    }
                    this.showElement(this.elements.resultContainer);
                    // Hide scanner UI
                    this.hideElement(this.elements.container);
                    this.hideElement(this.elements.cameraControls);
                    this.hideElement(this.elements.scanningInstructions);
                    this.hideElement(this.elements.errorContainer);
                    // Show success notification
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Attendance Recorded!',
                            html: `Your attendance has been successfully recorded for<br><strong>${data.schedule.course}</strong>`,
                            icon: 'success',
                            confirmButtonText: 'Great!'
                        });
                    }
                    // Emit attendance event via Socket.IO
                    this.emitAttendanceEvent(data);
                    // Stop scanner completely
                    this.stopScanner();
                } else if (data.status === 'warning') {
                    // Show warning
                    this.showError(data.message, 'warning');
                    // Show SweetAlert if available
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Already Attended',
                            html: data.message,
                            icon: 'warning',
                            confirmButtonText: 'OK'
                        });
                    }
                    // Stop scanner completely since already attended
                    this.stopScanner();
                } else {
                    // Show error
                    this.showError(data.message || 'Failed to record attendance');
                    // Show SweetAlert if available
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Error',
                            html: data.message || 'Failed to record attendance',
                            icon: 'error',
                            confirmButtonText: 'Try Again'
                        });
                    }
                    // Resume scanner for another try
                    if (this.state.scanner && this.state.hasPermission) {
                        this.state.scanner.resume();
                        this.state.isScanning = true;
                    }
                }
            })
            .catch(error => {
                this.log('Error submitting QR code: ' + error.message, 'error');
                // Show error
                this.showError('Connection error. Please check your internet connection and try again.');
                // Show SweetAlert if available
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Connection Error',
                        html: 'Failed to connect to server. Please check your internet connection.',
                        icon: 'error',
                        confirmButtonText: 'Try Again'
                    });
                }
                // Resume scanner for another try
                if (this.state.scanner && this.state.hasPermission) {
                    this.state.scanner.resume();
                    this.state.isScanning = true;
                }
            });
    }

    /**
     * Emit attendance event via Socket.IO
     * @param {Object} data - Attendance data from server
     */
    emitAttendanceEvent(data) {
        // Try using AttendanceEventManager first
        if (this.config.eventManager) {
            this.log('Emitting attendance event via AttendanceEventManager');
            const scheduleId = data.schedule.id || data.schedule_id;
            // JOIN SCHEDULE if not already joined (changed from session)
            if (this.config.eventManager.getScheduleId() !== scheduleId) {
                this.config.eventManager.joinSchedule(scheduleId);
            }
            this.config.eventManager.recordAttendance({
                schedule_id: scheduleId,
                student_id: data.student_id,
                nim: data.nim || data.student_nim,
                full_name: data.full_name || data.student_name,
                attendance_time: new Date().toISOString(),
                attendance_method: 'qr_code'
            });
            return;
        }
        // Fallback to direct SocketManager if available
        if (this.config.socketManager && this.config.socketManager.isConnected()) {
            this.log('Emitting attendance event via SocketManager');
            // Prepare attendance data
            const attendanceData = {
                schedule_id: data.schedule.id || data.schedule_id,
                student_id: data.student_id,
                nim: data.nim || data.student_nim,
                full_name: data.full_name || data.student_name,
                attendance_time: new Date().toISOString(),
                attendance_method: 'qr_code'
            };
            // Emit event to server
            this.config.socketManager.emit('attendance-recorded', attendanceData);
            this.log('Attendance event emitted');
        } else {
            this.log('Socket.IO not available or not connected for real-time updates', 'warn');
        }
    }

    /**
     * Handle schedule ended event (renamed from session ended)
     * @param {string} reason - Reason for schedule ending
     */
    handleScheduleEnded(reason) {
        this.state.scheduleActive = false;
        // Stop scanner
        this.stopScanner();
        // Show error message
        this.showError(reason || 'Schedule has ended. QR code scanning is no longer available.');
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
     * Stop scanner completely
     */
    stopScanner() {
        if (this.state.scanner) {
            try {
                this.state.scanner.stop()
                    .then(() => {
                        this.log('Scanner stopped successfully');
                    })
                    .catch(err => {
                        this.log('Error stopping scanner: ' + err.message, 'error');
                    });
            } catch (e) {
                this.log('Error while stopping scanner: ' + e.message, 'error');
            }
        }
        this.state.isScanning = false;
        this.hideElement(this.elements.container);
        this.hideElement(this.elements.cameraControls);
        this.hideElement(this.elements.scanningInstructions);
    }

    /**
     * Add scan animation to the QR reader
     */
    addScanAnimation() {
        // Create scan line animation if it doesn't exist
        if (!document.getElementById('scan-line-animation') && this.elements.container) {
            const scanOverlay = document.createElement('div');
            scanOverlay.id = 'scan-line-animation';
            this.elements.container.appendChild(scanOverlay);
        }
    }

    /**
     * Show error message
     * @param {string} message - Error message
     * @param {string} type - Error type ('error' or 'warning')
     */
    showError(message, type = 'error') {
        if (!this.elements.errorContainer || !this.elements.errorMessage) return;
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
        // Hide scanner if it's a critical error
        if (type === 'error') {
            this.hideElement(this.elements.container);
            this.hideElement(this.elements.cameraControls);
            this.hideElement(this.elements.scanningInstructions);
        }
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
     * Clean up resources
     */
    destroy() {
        // Stop scanner if running
        this.stopScanner();
        // Remove event listeners
        if (this.elements.requestPermissionBtn) {
            this.elements.requestPermissionBtn.removeEventListener('click', this.initScanner);
        }
        if (this.elements.switchCameraBtn) {
            this.elements.switchCameraBtn.removeEventListener('click', this.toggleCamera);
        }
        if (this.elements.retryButton) {
            this.elements.retryButton.removeEventListener('click', this.initScanner);
        }
    }

    /**
     * Log helper (only if debug is enabled)
     * @param {string} message - Message to log
     * @param {string} level - Log level ('log', 'warn', 'error')
     */
    log(message, level = 'log') {
        if (!this.config.debug) return;
        const prefix = '[QR Scanner]';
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
    // Create global instance if needed
    if (document.getElementById('qr-reader')) {
        window.qrScanner = new EnhancedStudentQRScanner({
            debug: true
        });
    }
});

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = EnhancedStudentQRScanner;
}