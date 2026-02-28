/**
 * StudentQRScanner.js
 * Handles QR code scanning for student attendance
 * Inherits from BaseComponent
 */

class StudentQRScanner extends BaseComponent {
    /**
     * Initialize the QR scanner
     * @param {Object} options - Configuration options
     */
    constructor(options = {}) {
        // Call parent constructor with enhanced options
        super({
            componentId: 'StudentQRScanner',
            ...options
        });

        // Get config settings
        const config = AttendanceConfig.getConfig();
        const elementIds = config.elementIds.qrScanner;

        // Component-specific configuration
        this.config = {
            ...this.config,
            containerId: elementIds.container,
            permissionRequestId: elementIds.permissionRequest,
            requestPermissionBtnId: elementIds.requestPermissionBtn,
            cameraControlsId: elementIds.cameraControls,
            switchCameraBtnId: elementIds.switchCameraBtn,
            scanningInstructionsId: elementIds.scanningInstructions,
            resultContainerId: elementIds.resultContainer,
            errorContainerId: elementIds.errorContainer,
            resultDetailsSelector: elementIds.resultDetails,
            errorMessageSelector: elementIds.errorMessage,
            retryButtonId: elementIds.retryButton,
            throttleTimeout: 2000, // 2 seconds throttle for QR code processing
            ...options
        };

        // Component-specific state
        this.state = {
            ...this.state,
            scanner: null,
            currentCamera: 'environment', // Start with back camera
            isScanning: false,
            hasPermission: false,
            lastQrValue: null,
            scanCount: 0,
            processingQR: false
        };

        // DOM elements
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
        this.initScanner = this.initScanner.bind(this);
        this.startScanner = this.startScanner.bind(this);
        this.toggleCamera = this.toggleCamera.bind(this);
        this.onScanSuccess = this.onScanSuccess.bind(this);
        this.onScanFailure = this.onScanFailure.bind(this);
        this.processQRCode = this.processQRCode.bind(this);
        this.stopScanner = this.stopScanner.bind(this);
        this.showError = this.showError.bind(this);
        this.emitAttendanceEvent = this.emitAttendanceEvent.bind(this);
        this.addScanAnimation = this.addScanAnimation.bind(this);
        this.useFallbackCameraMethod = this.useFallbackCameraMethod.bind(this);

        // Create throttled process function
        this.throttledProcessQR = this.throttle(this.processQRCode, this.config.throttleTimeout);
    }

    /**
     * Initialize the QR scanner component
     * @override
     */
    initialize() {
        this.log('Initializing Student QR Scanner');

        // Call parent initialize to set up event subscriptions
        super.initialize();

        // Set role to student
        if (this.config.eventManager) {
            this.config.eventManager.setRole('student');
        }

        // Set up event listeners for UI elements
        this.setupEventListeners();

        // Initialize UI
        this.initializeUI();

        // Mark as initialized
        this.state.initialized = true;

        // Log HTML5QRCode availability
        if (typeof Html5Qrcode === 'undefined') {
            this.log('HTML5QRCode library is not loaded, scanner will not work', 'error');
        } else {
            this.log('HTML5QRCode library is available');
        }
    }

    /**
     * Set up event listeners for UI elements
     */
    setupEventListeners() {
        // Request permission button
        if (this.elements.requestPermissionBtn) {
            this.elements.requestPermissionBtn.addEventListener('click', this.initScanner);
        }

        // Switch camera button
        if (this.elements.switchCameraBtn) {
            this.elements.switchCameraBtn.addEventListener('click', this.toggleCamera);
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

        // Check if HTML5QRCode library is loaded
        if (typeof Html5Qrcode === 'undefined') {
            this.log('HTML5QRCode library is not loaded', 'error');
            this.showError('QR scanner library is not loaded. Please reload the page or try a different browser.');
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
                // Use formatsToSupport only if available
                ...(typeof Html5QrcodeSupportedFormats !== 'undefined' ?
                    { formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE] } : {}),
                rememberLastUsedCamera: true,
                showTorchButtonIfSupported: true,
                useBarCodeDetectorIfSupported: true
            };

            // Stop existing scanner if it exists
            if (this.state.scanner) {
                try {
                    this.state.scanner.stop().catch(() => {
                        // Ignore errors during stop
                        this.log('Could not stop existing scanner, creating new one anyway');
                    });
                } catch (e) {
                    // Ignore errors during stop
                }
            }

            // Create scanner
            this.state.scanner = new Html5Qrcode(this.config.containerId);

            // Start scanner with chosen camera
            setTimeout(() => {
                this.startScanner(this.state.currentCamera, qrConfig);
            }, 500);

            // Indicate we're scanning
            this.state.isScanning = true;
            this.state.hasPermission = true;

            // Add scanning animation
            this.addScanAnimation();
        } catch (error) {
            this.log('Error initializing scanner: ' + (error.message || error), 'error');
            this.showError('Failed to initialize camera. Please make sure you have granted camera permissions and your browser supports camera access.');
        }
    }

    /**
     * Start scanner with specified camera
     * @param {string} cameraId - Camera ID or facing mode
     * @param {Object} qrConfig - QR scanner configuration
     */
    startScanner(cameraId, qrConfig) {
        if (!this.state.scanner) {
            this.log('Scanner not initialized', 'error');
            this.showError('Camera not initialized. Please reload the page and try again.');
            return;
        }

        const facingMode = cameraId === 'environment' ? { exact: 'environment' } : { exact: 'user' };

        // Check if getCameras method is available
        if (typeof Html5Qrcode.getCameras === 'function') {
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

                    // Log camera information
                    this.log(`Starting camera with ID: ${cameraToUse}`);

                    // Start scanner with selected camera
                    this.state.scanner.start(
                        { deviceId: { exact: cameraToUse } },
                        qrConfig,
                        this.onScanSuccess,
                        this.onScanFailure
                    ).catch(err => {
                        this.log('Error starting scanner with deviceId: ' + (err.message || err), 'error');
                        // Try fallback method
                        this.useFallbackCameraMethod(facingMode, qrConfig);
                    });
                } else {
                    this.log('No cameras found on device, using fallback', 'warn');
                    this.useFallbackCameraMethod(facingMode, qrConfig);
                }
            }).catch(err => {
                this.log('Error getting cameras: ' + (err.message || err), 'error');
                this.useFallbackCameraMethod(facingMode, qrConfig);
            });
        } else {
            // Fallback if getCameras isn't available
            this.log('getCameras method not available, using fallback', 'warn');
            this.useFallbackCameraMethod(facingMode, qrConfig);
        }
    }

    /**
     * Use fallback method to start camera
     * @param {Object} facingMode - Camera facing mode
     * @param {Object} qrConfig - QR code configuration
     */
    useFallbackCameraMethod(facingMode, qrConfig) {
        try {
            this.log('Trying fallback camera method with facingMode', facingMode);

            this.state.scanner.start(
                { facingMode: facingMode },
                qrConfig,
                this.onScanSuccess,
                this.onScanFailure
            ).catch(err => {
                this.log('Error starting scanner (fallback): ' + (err.message || err), 'error');
                this.showError('Could not access your camera. Please check permissions or try a different browser.');
            });
        } catch (error) {
            this.log('Error in fallback camera method: ' + (error.message || error), 'error');
            this.showError('Failed to access camera. Please ensure camera permissions are granted.');
        }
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
                ...(typeof Html5QrcodeSupportedFormats !== 'undefined' ?
                    { formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE] } : {}),
                showTorchButtonIfSupported: true
            };

            this.startScanner(this.state.currentCamera, qrConfig);
        }).catch(err => {
            this.log('Error stopping scanner: ' + (err.message || err), 'error');
            // Try to restart anyway
            this.initScanner();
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

        // Ignore same QR code scanned again within short time
        if (decodedText === this.state.lastQrValue) {
            this.log('Same QR code scanned again, ignoring');
            return;
        }

        // Check if we're already processing a QR code
        if (this.state.processingQR) {
            this.log('Already processing QR code, ignoring new scan');
            return;
        }

        this.state.lastQrValue = decodedText;
        this.state.scanCount++;

        // Pause scanner while processing
        if (this.state.scanner && this.state.isScanning) {
            this.state.scanner.pause();
        }

        this.log(`QR code detected: ${decodedText}`);

        // Process QR code with throttling
        this.throttledProcessQR(decodedText);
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
        // Set processing flag
        this.state.processingQR = true;

        // Check if schedule is still active
        if (!this.state.scheduleActive) {
            this.stopScanner();
            this.showError('Schedule has ended. QR code scanning is no longer available.');
            this.state.processingQR = false;
            return;
        }

        this.log('Processing QR code: ' + qrData);

        // Use API service to submit QR code
        this.config.apiService.submitQR(qrData)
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
                    AttendanceUtils.showToast(
                        'Attendance Recorded!',
                        `Your attendance has been successfully recorded for ${data.schedule.course}`,
                        'success'
                    );

                    // Emit attendance event
                    this.emitAttendanceEvent(data);

                    // Stop scanner completely
                    this.stopScanner();
                } else if (data.status === 'warning') {
                    // Show warning
                    this.showError(data.message, 'warning');

                    // Show SweetAlert if available
                    AttendanceUtils.showToast(
                        'Already Attended',
                        data.message,
                        'warning'
                    );

                    // Stop scanner completely since already attended
                    this.stopScanner();
                } else {
                    // Show error
                    this.showError(data.message || 'Failed to record attendance');

                    // Show SweetAlert if available
                    AttendanceUtils.showToast(
                        'Error',
                        data.message || 'Failed to record attendance',
                        'error'
                    );

                    // Resume scanner for another try
                    if (this.state.scanner && this.state.hasPermission) {
                        this.state.scanner.resume();
                        this.state.isScanning = true;
                    }
                }

                // Clear processing flag
                this.state.processingQR = false;
            })
            .catch(error => {
                this.log('Error submitting QR code: ' + error.message, 'error');

                // Show error
                this.showError('Connection error. Please check your internet connection and try again.');

                // Show SweetAlert if available
                AttendanceUtils.showToast(
                    'Connection Error',
                    'Failed to connect to server. Please check your internet connection.',
                    'error'
                );

                // Resume scanner for another try
                if (this.state.scanner && this.state.hasPermission) {
                    this.state.scanner.resume();
                    this.state.isScanning = true;
                }

                // Clear processing flag
                this.state.processingQR = false;
            });
    }

    /**
     * Emit attendance event
     * @param {Object} data - Attendance data from server
     */
    emitAttendanceEvent(data) {
        if (!data || !data.student_id) {
            this.log('Invalid attendance data, cannot emit event', 'error');
            return false;
        }

        // Try using AttendanceEventManager
        if (this.config.eventManager) {
            this.log('Emitting attendance event via AttendanceEventManager');

            const scheduleId = data.schedule.id || data.schedule_id;

            // JOIN SCHEDULE if not already joined
            if (this.config.eventManager.getScheduleId() !== scheduleId) {
                this.config.eventManager.joinSchedule(scheduleId);
            }

            // Use event manager to record attendance
            return this.config.eventManager.recordAttendance({
                schedule_id: scheduleId,
                student_id: data.student_id,
                nim: data.nim || data.student_nim,
                full_name: data.full_name || data.student_name,
                attendance_time: new Date().toISOString(),
                attendance_method: 'qr_code'
            });
        }

        return false;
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
        if (element) {
            element.classList.remove('d-none');
            element.style.display = 'block'; // Force display block
        }
    }

    /**
     * Hide an element
     * @param {HTMLElement} element - Element to hide
     */
    hideElement(element) {
        if (element) {
            element.classList.add('d-none');
            element.style.display = 'none'; // Force display none
        }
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
            // Show warning message
            this.showError(status === 'error' ?
                `Connection error: ${message}` :
                'Disconnected from server. Reconnecting...',
                'warning');
        } else if (status === 'connected' && this.state.isScanning) {
            // Clear any connection error messages
            this.hideElement(this.elements.errorContainer);
        }
    }

    /**
     * Handle schedule end event
     * @override
     * @param {string} reason - Reason for schedule ending
     */
    handleScheduleEnd(reason) {
        super.handleScheduleEnd(reason);

        this.state.scheduleActive = false;

        // Stop scanner
        this.stopScanner();

        // Show error message
        this.showError(reason || 'Schedule has ended. QR code scanning is no longer available.');
    }

    /**
     * Clean up resources
     * @override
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

        // Call parent destroy to unsubscribe from events
        super.destroy();
    }
}

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = StudentQRScanner;
} else {
    window.StudentQRScanner = StudentQRScanner; // Expose to global scope
}