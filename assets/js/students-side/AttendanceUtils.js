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
     * Parse a datetime string safely
     * @param {string} dateTimeString - DateTime string to parse
     * @param {Date} fallback - Fallback date to use if parsing fails
     * @returns {Date} Parsed date or fallback
     */
    static parseDateTime(dateTimeString, fallback = new Date()) {
        if (!dateTimeString) return fallback;
        
        try {
            // Try to parse the date
            const parsed = new Date(dateTimeString);
            
            // Verify it's a valid date
            if (isNaN(parsed.getTime())) {
                return fallback;
            }
            
            return parsed;
        } catch (error) {
            console.warn(`[AttendanceUtils] Error parsing date: ${dateTimeString}`, error);
            return fallback;
        }
    }

    /**
     * Generate a human-readable time difference from now
     * @param {Date|string} date - Date object or string to compare
     * @returns {string} Human-readable time difference
     */
    static timeFromNow(date) {
        const parsedDate = date instanceof Date ? date : this.parseDateTime(date);
        const now = new Date();
        const diffMs = parsedDate - now;
        const diffSec = Math.round(diffMs / 1000);
        const diffMin = Math.round(diffSec / 60);
        const diffHour = Math.round(diffMin / 60);
        
        // Format based on the time difference
        if (diffSec < 0) {
            return 'expired';
        } else if (diffSec < 60) {
            return `${diffSec} second${diffSec !== 1 ? 's' : ''}`;
        } else if (diffMin < 60) {
            return `${diffMin} minute${diffMin !== 1 ? 's' : ''}`;
        } else {
            return `${diffHour} hour${diffHour !== 1 ? 's' : ''}`;
        }
    }

    /**
     * Format a time difference in seconds to a countdown string (HH:MM:SS)
     * @param {number} seconds - Number of seconds
     * @returns {string} Formatted countdown string
     */
    static formatCountdown(seconds) {
        if (seconds <= 0) return '00:00:00';
        
        const hours = Math.floor(seconds / 3600);
        const minutes = Math.floor((seconds % 3600) / 60);
        const secs = seconds % 60;
        
        return [hours, minutes, secs]
            .map(v => v.toString().padStart(2, '0'))
            .join(':');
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
     * Generate a unique ID string
     * @param {string} prefix - Optional prefix
     * @returns {string} Unique ID
     */
    static generateId(prefix = 'id') {
        return `${prefix}_${Date.now()}_${Math.random().toString(36).substr(2, 9)}`;
    }

    /**
     * Log messages to console with prefix (only in debug mode)
     * @param {string} message - Message to log
     * @param {string} level - Log level (log, warn, error)
     * @param {string} prefix - Log prefix
     * @param {boolean} debug - Debug mode enabled
     * @param {*} data - Additional data to log
     */
    static log(message, level = 'log', prefix = '[Attendance]', debug = true, data) {
        if (!debug) return;

        switch (level) {
            case 'warn':
                data ? console.warn(prefix, message, data) : console.warn(prefix, message);
                break;
            case 'error':
                data ? console.error(prefix, message, data) : console.error(prefix, message);
                break;
            case 'info':
                data ? console.info(prefix, message, data) : console.info(prefix, message);
                break;
            case 'debug':
                data ? console.debug(prefix, message, data) : console.debug(prefix, message);
                break;
            default:
                data ? console.log(prefix, message, data) : console.log(prefix, message);
        }
    }

    /**
     * Create and show a toast notification using SweetAlert2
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
                timer: 3000,
                timerProgressBar: true
            });
        } else {
            // Fallback to alert if SweetAlert is not available
            alert(`${title}: ${message}`);
        }
    }

    /**
     * Show confirmation dialog using SweetAlert2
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
    
    /**
     * Get device information
     * @returns {Object} Device information
     */
    static getDeviceInfo() {
        const userAgent = navigator.userAgent;
        const platform = navigator.platform;
        const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(userAgent);
        
        return {
            userAgent,
            platform,
            isMobile,
            isIOS: /iPad|iPhone|iPod/.test(userAgent),
            isAndroid: /Android/.test(userAgent),
            browserName: this._getBrowserName(userAgent)
        };
    }
    
    /**
     * Get browser name from user agent
     * @private
     * @param {string} userAgent - User agent string
     * @returns {string} Browser name
     */
    static _getBrowserName(userAgent) {
        if (userAgent.indexOf("Chrome") > -1) {
            return "Chrome";
        } else if (userAgent.indexOf("Safari") > -1) {
            return "Safari";
        } else if (userAgent.indexOf("Firefox") > -1) {
            return "Firefox";
        } else if (userAgent.indexOf("MSIE") > -1 || userAgent.indexOf("Trident") > -1) {
            return "Internet Explorer";
        } else if (userAgent.indexOf("Edge") > -1) {
            return "Edge";
        } else {
            return "Unknown";
        }
    }
    
    /**
     * Check if camera is available
     * @returns {Promise<boolean>} Promise that resolves with camera availability
     */
    static async isCameraAvailable() {
        try {
            // Try to get camera stream
            const stream = await navigator.mediaDevices.getUserMedia({ video: true });
            
            // Stop all tracks
            stream.getTracks().forEach(track => track.stop());
            
            return true;
        } catch (error) {
            return false;
        }
    }
}

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = AttendanceUtils;
} else {
    window.AttendanceUtils = AttendanceUtils; // Expose to global scope
}