/**
 * AttendanceSystem.js
 * Main entry point for the Attendance System
 * Initializes all required components and bootstraps the system
 */

// Global namespace for Attendance System
window.AttendanceSystem = window.AttendanceSystem || {
    Controller: null,
    UI: {
        // UI update methods for attendance lists
        updateAttendance: function (attendanceData) {
            // Try to find the attendance list in the DOM
            const attendanceTable = document.getElementById('attendanceTableBody');
            if (!attendanceTable) return false;

            console.log('[AttendanceSystem.UI] Updating attendance:', attendanceData);

            // Find if student already exists in the table
            let existingRow = null;
            const studentId = attendanceData.student_id;
            const rows = attendanceTable.getElementsByTagName('tr');

            for (let i = 0; i < rows.length; i++) {
                const row = rows[i];
                if (row.dataset.studentId === String(studentId)) {
                    existingRow = row;
                    break;
                }
            }

            // If student exists, update their attendance
            if (existingRow) {
                // Update time
                const timeCell = existingRow.querySelector('td[data-field="time"]');
                if (timeCell) {
                    const time = new Date(attendanceData.attendance_time);
                    timeCell.textContent = time.toLocaleTimeString();
                }

                // Update status
                const statusCell = existingRow.querySelector('td[data-field="status"]');
                if (statusCell) {
                    const statusBadge = statusCell.querySelector('.badge');
                    if (statusBadge) {
                        statusBadge.classList.remove('bg-danger');
                        statusBadge.classList.add('bg-success');
                        statusBadge.textContent = 'Present';
                    }
                }

                // Highlight the row
                existingRow.classList.add('highlight-row');
                setTimeout(() => {
                    existingRow.classList.remove('highlight-row');
                }, 2000);

                return true;
            }

            // If loading row exists, remove it
            const loadingRow = document.getElementById('loading-row');
            if (loadingRow) {
                loadingRow.remove();
            }

            // If student doesn't exist, add a new row
            const newRow = document.createElement('tr');
            newRow.dataset.studentId = studentId;
            newRow.classList.add('highlight-row');

            // Get row number
            const rowNumber = rows.length + 1;

            // Format time
            const time = new Date(attendanceData.attendance_time);
            const timeFormatted = time.toLocaleTimeString();

            // Set row HTML
            newRow.innerHTML = `
                <td>${rowNumber}</td>
                <td>${attendanceData.nim}</td>
                <td>${attendanceData.full_name}</td>
                <td data-field="time">${timeFormatted}</td>
                <td data-field="status"><span class="badge bg-success">Present</span></td>
            `;

            // Add to table
            attendanceTable.appendChild(newRow);

            // Update attendance count if element exists
            const countElement = document.getElementById('attendance-count');
            if (countElement) {
                const currentCount = parseInt(countElement.textContent) || 0;
                countElement.textContent = currentCount + 1;
            }

            // Remove highlight after 2 seconds
            setTimeout(() => {
                newRow.classList.remove('highlight-row');
            }, 2000);

            return true;
        }
    },
    Config: AttendanceConfig,
    Utils: AttendanceUtils
};

// Load order matters - base classes must be loaded before derived classes
document.addEventListener('DOMContentLoaded', function () {
    console.log('[AttendanceSystem] Initializing attendance system...');

    // Initialize controller only after DOM is fully loaded
    if (!window.attendanceController) {
        window.attendanceController = new AttendanceController();
        AttendanceSystem.Controller = window.attendanceController;
    }

    console.log('[AttendanceSystem] Attendance system initialized');
});