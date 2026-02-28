/**
 * API Service for teacher dashboard
 */
const TeacherDashboardAPI = (function () {
    // Cache references
    const config = window.TeacherDashboardConfig;
    const utils = window.TeacherDashboardUtils;

    return {
        /**
         * Fetch teacher schedule data from API
         */
        fetchScheduleData: async function (callback) {
            try {
                utils.log('Fetching schedule data...');

                const response = await fetch(config.apiEndpoints.checkSchedule, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!response.ok) {
                    throw new Error('Network response was not ok: ' + response.status);
                }

                const data = await response.json();

                if (typeof callback === 'function') {
                    callback(null, data);
                }

                utils.log('Schedule data fetched successfully');
                return data;
            } catch (error) {
                utils.log('Error fetching schedule data:', 'error', error);

                if (typeof callback === 'function') {
                    callback(error);
                }

                return null;
            }
        },

        /**
         * Fetch weekly schedule data for a specific day
         */
        fetchWeeklyScheduleData: async function (day, callback) {
            try {
                utils.log('Fetching weekly schedule for ' + day);

                const response = await fetch(config.apiEndpoints.getWeeklySchedule, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: `day=${day}`
                });

                if (!response.ok) {
                    throw new Error('Network response was not ok: ' + response.status);
                }

                const data = await response.json();

                if (typeof callback === 'function') {
                    callback(null, data);
                }

                return data;
            } catch (error) {
                utils.log('Error fetching weekly schedule:', 'error', error);

                if (typeof callback === 'function') {
                    callback(error);
                }

                return null;
            }
        },

        /**
         * Activate a schedule through API
         */
        activateSchedule: async function (scheduleId, callback) {
            try {
                utils.log('Activating schedule: ' + scheduleId);

                const response = await fetch(config.apiEndpoints.activateSchedule, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: 'schedule_id=' + scheduleId
                });

                if (!response.ok) {
                    throw new Error('Network response was not ok: ' + response.status);
                }

                const data = await response.json();

                if (typeof callback === 'function') {
                    callback(null, data);
                }

                return data;
            } catch (error) {
                utils.log('Error activating schedule:', 'error', error);

                if (typeof callback === 'function') {
                    callback(error);
                }

                return null;
            }
        }
    };
})();

// Export for module pattern
window.TeacherDashboardAPI = TeacherDashboardAPI;