/**
 * AttendanceConfig.js
 * Central configuration file for Attendance System
 * Contains all configuration settings, constants, and default options
 */

class AttendanceConfig {
    /**
     * Get configuration settings for the attendance system
     * @returns {Object} Configuration object
     */
    static getConfig() {
        return {
            // API endpoints
            api: {
                // New endpoint to check student schedule
                checkStudentSchedule: `${BASE_URL}api/api_attendance/check_student_schedule`,
                submitCode: `${BASE_URL}api/api_attendance/submit_code`,
                submitQR: `${BASE_URL}api/api_attendance/submit_qr`,
                recordManualAttendance: `${BASE_URL}api/api_attendance/record_manual_attendance`,
                generateQRCode: `${BASE_URL}api/api_attendance/generate_qr_code`,
                getAttendanceData: `${BASE_URL}api/api_attendance/get_attendance_data`
            },
            
            // Default element IDs
            elementIds: {
                // QR Scanner elements
                qrScanner: {
                    container: 'qr-reader',
                    permissionRequest: 'permission-request',
                    requestPermissionBtn: 'request-permission-btn',
                    cameraControls: 'camera-controls',
                    switchCameraBtn: 'switch-camera',
                    scanningInstructions: 'scanning-instructions',
                    resultContainer: 'result-container',
                    errorContainer: 'error-container',
                    resultDetails: '.result-details',
                    errorMessage: '.error-message',
                    retryButton: 'retry-button'
                },
                
                // Code Entry elements
                codeEntry: {
                    form: 'attendance-code-form',
                    codeInput: 'code',
                    // New hidden input for schedule_id
                    scheduleInput: 'schedule_id_input',
                    submitBtn: 'submit-code-btn',
                    resultContainer: 'result-container',
                    errorContainer: 'error-container',
                    resultDetails: '.result-details',
                    errorMessage: '.error-message'
                },
                
                // Manual Entry elements
                manualEntry: {
                    triggerButton: 'manual-entry-btn',
                    modalId: 'manualEntryModal',
                    modalContainer: 'manual-entry-container'
                },
                
                // QR Generator elements
                qrGenerator: {
                    generateButton: 'generateQrBtn',
                    qrContainer: 'qrContainer',
                    qrImage: 'qrImage',
                    randomCode: 'randomCode',
                    expiryTime: 'expiryTime',
                    downloadButton: 'downloadQrBtn',
                    errorContainer: 'qrErrorContainer',
                    errorMessage: 'qrErrorMessage',
                    settingsElement: 'qrSettings',
                    scheduleStatusElement: 'scheduleStatusContainer'
                }
            },
            
            // Default timeout values (in milliseconds)
            timeouts: {
                errorReset: 3000,
                throttle: 2000,
                refreshQR: 20000, // 20 seconds
                checkSchedule: 30000, // 30 seconds
                animationDuration: 500
            },
            
            // QR Scanner settings
            qrScanner: {
                fps: 10,
                qrboxsize: 250,
                facingModeDefault: 'environment' // 'environment' for back camera, 'user' for front camera
            }
        };
    }
    
    /**
     * Get debug mode setting
     * @returns {boolean} Debug mode enabled
     */
    static isDebugMode() {
        return true; // Set to false for production
    }
    
    /**
     * Get default locale settings
     * @returns {Object} Locale settings
     */
    static getLocale() {
        return {
            dayNames: ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
            monthNames: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']
        };
    }
}

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = AttendanceConfig;
} else {
    window.AttendanceConfig = AttendanceConfig; // Expose to global scope
}