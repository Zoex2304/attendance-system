/**
 * Utility functions for teacher dashboard
 */
const TeacherDashboardUtils = (function () {
    // Cache config reference
    const config = window.TeacherDashboardConfig;

    return {
        /**
         * Format time to readable string
         * @param {string|Date} time - Time to format
         * @param {boolean} includeSeconds - Include seconds in formatted time
         * @returns {string} Formatted time
         */
        formatTime: function (time, includeSeconds = false) {
            if (!time) return '--:--';

            let hours, minutes, seconds;

            if (time instanceof Date) {
                hours = time.getHours();
                minutes = time.getMinutes();
                seconds = time.getSeconds();
            } else if (typeof time === 'string') {
                const parts = time.split(':');
                hours = parseInt(parts[0], 10);
                minutes = parseInt(parts[1], 10);
                seconds = parts.length > 2 ? parseInt(parts[2], 10) : 0;
            } else {
                return String(time);
            }

            const paddedHours = String(hours).padStart(2, '0');
            const paddedMinutes = String(minutes).padStart(2, '0');

            if (includeSeconds) {
                const paddedSeconds = String(seconds).padStart(2, '0');
                return `${paddedHours}:${paddedMinutes}:${paddedSeconds}`;
            }

            return `${paddedHours}:${paddedMinutes}`;
        },

        /**
         * Calculate remaining time for active schedule
         * @param {string} endTimeStr - End time string (HH:MM:SS)
         * @returns {string} Formatted remaining time
         */
        calculateRemainingTime: function (endTimeStr) {
            try {
                const now = new Date();
                const endTime = TeacherDashboardState.convertToDateTime(endTimeStr);

                // Calculate difference in milliseconds
                const diff = endTime - now;

                // If already ended, return 00:00:00
                if (diff <= 0) {
                    return '00:00:00';
                }

                return this.formatCountdown(diff);
            } catch (e) {
                console.error('Error calculating remaining time:', e);
                return '00:00:00';
            }
        },

        /**
         * Format countdown from milliseconds
         * @param {number} milliseconds - Time in milliseconds
         * @returns {string} Formatted countdown (HH:MM:SS)
         */
        formatCountdown: function (milliseconds) {
            if (milliseconds <= 0) {
                return '00:00:00';
            }

            const totalSeconds = Math.floor(milliseconds / 1000);
            const hours = Math.floor(totalSeconds / 3600);
            const minutes = Math.floor((totalSeconds % 3600) / 60);
            const seconds = totalSeconds % 60;

            return `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
        },

        /**
         * Capitalize first letter of string
         */
        capitalizeFirstLetter: function (string) {
            if (!string) return '';
            return string.charAt(0).toUpperCase() + string.slice(1);
        },

        /**
         * Log message with appropriate label
         * @param {string} message - Message to log
         * @param {string} level - Log level ('log', 'warn', 'error')
         * @param {*} data - Optional data to log
         */
        log: function (message, level = 'log', data) {
            if (!config.debug) return;

            const prefix = '[Dashboard]';

            switch (level) {
                case 'warn':
                    data ? console.warn(prefix, message, data) : console.warn(prefix, message);
                    break;
                case 'error':
                    data ? console.error(prefix, message, data) : console.error(prefix, message);
                    break;
                default:
                    data ? console.log(prefix, message, data) : console.log(prefix, message);
            }
        },

        /**
         * Play notification sound
         */
        playNotificationSound: function () {
            try {
                // Check if we can play audio (requires user interaction)
                const canAutoPlay = document.documentElement.hasAttribute('data-user-interacted');

                // If no user interaction yet, don't try to play sound
                if (!canAutoPlay) {
                    this.log('Cannot play notification sound - no user interaction yet', 'warn');
                    return;
                }

                let audioElement = document.getElementById('notification-sound');

                // Create audio element if it doesn't exist
                if (!audioElement) {
                    audioElement = document.createElement('audio');
                    audioElement.id = 'notification-sound';
                    audioElement.src = BASE_URL + 'assets/sounds/notification.mp3';
                    audioElement.preload = 'auto';
                    document.body.appendChild(audioElement);
                }

                // Reset and play
                audioElement.currentTime = 0;
                audioElement.play().catch(e => {
                    this.log('Could not play notification sound:', 'warn', e);
                });
            } catch (e) {
                this.log('Error playing sound:', 'error', e);
            }
        },

        /**
         * Throttle a function call
         * @param {Function} func - Function to throttle
         * @param {number} limit - Time limit in ms
         * @returns {Function} Throttled function
         */
        throttle: function (func, limit) {
            let inThrottle;
            return function () {
                const args = arguments;
                const context = this;
                if (!inThrottle) {
                    func.apply(context, args);
                    inThrottle = true;
                    setTimeout(() => inThrottle = false, limit);
                }
            };
        },

        /**
         * Debounce a function call
         * @param {Function} func - Function to debounce
         * @param {number} delay - Delay in ms
         * @returns {Function} Debounced function
         */
        debounce: function (func, delay) {
            let timerId;
            return function () {
                const context = this;
                const args = arguments;
                clearTimeout(timerId);
                timerId = setTimeout(() => func.apply(context, args), delay);
            };
        },
    };
})();

// Export for module pattern
window.TeacherDashboardUtils = TeacherDashboardUtils;