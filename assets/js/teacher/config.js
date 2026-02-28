/**
 * Configuration for teacher dashboard
 */
const TeacherDashboardConfig = {
    apiEndpoints: {
        checkSchedule: BASE_URL + 'api/api_attendance/check_teacher_schedule',
        activateSchedule: BASE_URL + 'api/api_attendance/activate_schedule',
        getWeeklySchedule: BASE_URL + 'api/api_attendance/get_weekly_schedule'
    },
    refreshInterval: 60000,
    countdownInterval: 100, 
    waitingThreshold: 60, 
    transitionThreshold: 0,
    debug: true
};

// Export for module pattern
window.TeacherDashboardConfig = TeacherDashboardConfig;