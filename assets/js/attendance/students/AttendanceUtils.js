/**
 * AttendanceUtils.js
 * Utility functions for Attendance System
 * Provides common helper methods used across components
 */

class AttendanceUtils {
    /**
     * Format time string (HH:MM:SS) to user-friendly format (HH:MM)
     * @param {string} timeString - Time string in HH:MM:SS format
     * @returns {string} Formatted time
     */
    static formatTime(timeString) {
        if (!timeString) return '';
        return timeString.substring(0, 5); // Return just HH:MM part
    }

    /**
     * Format date object to YYYY-MM-DD string
     * @param {Date} date - Date object
     * @returns {string} Formatted date
     */
    static formatDate(date) {
        if (!date || !(date instanceof Date)) return '';
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }

    /**
     * Format datetime to locale string with custom format
     * @param {string} dateTimeString - DateTime string
     * @param {boolean} includeTime - Whether to include time
     * @returns {string} Formatted datetime
     */
    static formatDateTime(dateTimeString, includeTime = true) {
        if (!dateTimeString) return '';
        const date = new Date(dateTimeString);
        if (isNaN(date.getTime())) return dateTimeString;

        const options = {
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        };

        if (includeTime) {
            options.hour = '2-digit';
            options.minute = '2-digit';
        }

        return date.toLocaleDateString('en-US', options);
    }

    /**
     * Capitalize first letter of each word in string
     * @param {string} string - Input string
     * @returns {string} Capitalized string
     */
    static capitalize(string) {
        if (!string) return '';
        return string.split(' ')
            .map(word => word.charAt(0).toUpperCase() + word.slice(1).toLowerCase())
            .join(' ');
    }

    /**
     * Create a throttled function that only executes once within the timeout period
     * @param {Function} func - Function to throttle
     * @param {number} limit - Throttle timeout in milliseconds
     * @returns {Function} Throttled function
     */
    static throttle(func, limit) {
        let inThrottle;
        return function (...args) {
            const context = this;
            if (!inThrottle) {
                func.apply(context, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    }

    /**
     * Create a debounced function that only executes after waiting period
     * @param {Function} func - Function to debounce
     * @param {number} wait - Wait time in milliseconds
     * @returns {Function} Debounced function
     */
    static debounce(func, wait) {
        let timeout;
        return function (...args) {
            const context = this;
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(context, args), wait);
        };
    }

    /**
     * Log messages to console with prefix (only in debug mode)
     * @param {string} message - Message to log
     * @param {string} level - Log level (log, warn, error)
     * @param {string} prefix - Log prefix
     * @param {boolean} debug - Debug mode enabled
     */
    static log(message, level = 'log', prefix = '[Attendance]', debug = true) {
        if (!debug) return;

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

    /**
     * Create and show a toast notification
     * @param {string} title - Notification title
     * @param {string} message - Notification message
     * @param {string} type - Notification type (success, warning, error, info)
     */
    static showToast(title, message, type = 'success') {
        // Check if SweetAlert2 is available
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: title,
                text: message,
                icon: type,
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000
            });
        } else {
            // Fallback to alert if SweetAlert is not available
            alert(`${title}: ${message}`);
        }
    }

    /**
     * Show confirmation dialog
     * @param {string} title - Dialog title
     * @param {string} message - Dialog message
     * @param {string} confirmButtonText - Confirm button text
     * @param {string} cancelButtonText - Cancel button text
     * @param {string} type - Dialog type (warning, question, info)
     * @returns {Promise} Promise that resolves with boolean result
     */
    static showConfirmation(title, message, confirmButtonText = 'Yes', cancelButtonText = 'Cancel', type = 'warning') {
        return new Promise((resolve) => {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: title,
                    html: message,
                    icon: type,
                    showCancelButton: true,
                    confirmButtonText: confirmButtonText,
                    cancelButtonText: cancelButtonText
                }).then((result) => {
                    resolve(result.isConfirmed);
                });
            } else {
                // Fallback to standard confirm dialog
                const result = confirm(`${title}\n${message}`);
                resolve(result);
            }
        });
    }

    /**
     * Apply animation class to element and remove after animation completes
     * @param {HTMLElement} element - Element to animate
     * @param {string} animationClass - CSS animation class
     * @param {number} duration - Animation duration in milliseconds
     */
    static animateElement(element, animationClass, duration = 500) {
        if (!element) return;

        element.classList.add(animationClass);
        setTimeout(() => {
            element.classList.remove(animationClass);
        }, duration);
    }

    /**
     * Format attendance method to human-readable text
     * @param {string} method - Attendance method code (qr_code, random_code, nim_input)
     * @returns {string} Human-readable method
     */
    static formatAttendanceMethod(method) {
        switch (method) {
            case 'qr_code':
                return 'QR Code Scan';
            case 'random_code':
                return 'Schedule Code Entry';
            case 'nim_input':
                return 'Manual Entry';
            default:
                return method || 'Unknown';
        }
    }

    /**
     * Get attendance status based on attendance time
     * @param {string} attendanceTime - Attendance time string
     * @param {string} scheduleStartTime - Schedule start time
     * @param {number} lateThreshold - Late threshold in minutes
     * @returns {Object} Status object with text and class
     */
    static getAttendanceStatus(attendanceTime, scheduleStartTime, lateThreshold = 15) {
        if (!attendanceTime) {
            return { text: 'Absent', class: 'danger' };
        }

        if (!scheduleStartTime) {
            return { text: 'Present', class: 'success' };
        }

        const attendanceDate = new Date(attendanceTime);

        // Parse schedule start time (assuming format: HH:MM:SS)
        const [hours, minutes, seconds] = scheduleStartTime.split(':').map(Number);
        const scheduleDate = new Date();
        scheduleDate.setHours(hours, minutes, seconds || 0);

        // Calculate time difference in minutes
        const diffMinutes = Math.floor((attendanceDate - scheduleDate) / (1000 * 60));

        if (diffMinutes <= 0) {
            return { text: 'On Time', class: 'success' };
        } else if (diffMinutes <= lateThreshold) {
            return { text: 'Late', class: 'warning' };
        } else {
            return { text: 'Very Late', class: 'danger' };
        }
    }
}

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = AttendanceUtils;
} else {
    window.AttendanceUtils = AttendanceUtils; // Expose to global scope
}