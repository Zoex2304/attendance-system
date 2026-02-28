/**
 * Notification service for teacher dashboard
 */
const TeacherDashboardNotification = (function () {
    // Cache references
    const utils = window.TeacherDashboardUtils;
    const state = window.TeacherDashboardState;

    // Track shown notifications to prevent duplicates
    const shownNotifications = new Set();

    return {
        /**
         * Show error message
         */
        showErrorMessage: function (message, container) {
            // Create alert element
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-danger alert-dismissible fade show';
            alertDiv.innerHTML = `
                <i class="fas fa-exclamation-triangle me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            `;

            // Add to container
            if (container) {
                container.insertBefore(alertDiv, container.firstChild);
            } else {
                // Find a fallback container
                const fallbackContainer = document.querySelector('.container') || document.body;
                fallbackContainer.insertBefore(alertDiv, fallbackContainer.firstChild);
            }

            // Auto-dismiss after 10 seconds
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.parentNode.removeChild(alertDiv);
                }
            }, 10000);
        },

        /**
         * Show notification
         */
        showNotification: function (message, type = 'success') {
            // Check if SweetAlert2 is available
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: message,
                    icon: type,
                    toast: true,
                    position: 'top-right',
                    showConfirmButton: false,
                    timer: 5000, // 5 seconds display time
                    timerProgressBar: true,
                    showClass: {
                        popup: 'animate__animated animate__fadeInRight'
                    },
                    hideClass: {
                        popup: 'animate__animated animate__fadeOutRight'
                    },
                    didOpen: (toast) => {
                        // Play notification sound
                        utils.playNotificationSound();

                        // Pause timer on mouse enter
                        toast.addEventListener('mouseenter', Swal.stopTimer);

                        // Resume timer on mouse leave
                        toast.addEventListener('mouseleave', Swal.resumeTimer);
                    }
                });
            } else {
                // Create notification element
                const notificationDiv = document.createElement('div');
                notificationDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed animate__animated animate__fadeInRight`;
                notificationDiv.style.top = '20px';
                notificationDiv.style.right = '20px';
                notificationDiv.style.zIndex = '9999';

                // Add timer bar
                const timerBar = document.createElement('div');
                timerBar.className = 'timer-bar';
                timerBar.style.width = '100%';
                timerBar.style.height = '3px';
                timerBar.style.backgroundColor = type === 'success' ? '#28a745' :
                    type === 'danger' ? '#dc3545' :
                        type === 'warning' ? '#ffc107' : '#17a2b8';
                timerBar.style.position = 'absolute';
                timerBar.style.bottom = '0';
                timerBar.style.left = '0';
                timerBar.style.transition = 'width 5000ms linear';

                notificationDiv.innerHTML = `
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                `;

                notificationDiv.appendChild(timerBar);

                // Add to body
                document.body.appendChild(notificationDiv);

                // Play notification sound
                utils.playNotificationSound();

                // Start animation for timer bar
                setTimeout(() => {
                    timerBar.style.width = '0%';
                }, 100);

                // Pause timer on mouse enter
                let timeoutId;
                notificationDiv.addEventListener('mouseenter', () => {
                    timerBar.style.transition = 'none';
                    clearTimeout(timeoutId);
                });

                // Resume timer on mouse leave
                notificationDiv.addEventListener('mouseleave', () => {
                    const remainingWidth = parseInt(timerBar.style.width);
                    const remainingTime = (remainingWidth / 100) * 5000;

                    timerBar.style.transition = `width ${remainingTime}ms linear`;
                    timerBar.style.width = '0%';

                    timeoutId = setTimeout(() => {
                        if (notificationDiv.parentNode) {
                            notificationDiv.classList.remove('animate__fadeInRight');
                            notificationDiv.classList.add('animate__fadeOutRight');

                            setTimeout(() => {
                                if (notificationDiv.parentNode) {
                                    notificationDiv.parentNode.removeChild(notificationDiv);
                                }
                            }, 500);
                        }
                    }, remainingTime);
                });

                // Auto-dismiss after 5 seconds
                timeoutId = setTimeout(() => {
                    if (notificationDiv.parentNode) {
                        notificationDiv.classList.remove('animate__fadeInRight');
                        notificationDiv.classList.add('animate__fadeOutRight');

                        setTimeout(() => {
                            if (notificationDiv.parentNode) {
                                notificationDiv.parentNode.removeChild(notificationDiv);
                            }
                        }, 500);
                    }
                }, 5000);
            }
        },

        /**
         * Show notification for activated schedule
         */
        showScheduleActivatedNotification: function (schedule) {
            // Don't show notification if page just loaded
            if (state.get('pageJustLoaded')) return;
            
            // Prevent duplicate notifications for the same schedule
            if (schedule && schedule.id) {
                const notificationKey = 'schedule-' + schedule.id;
                if (shownNotifications.has(notificationKey)) {
                    utils.log('Skipping duplicate activation notification for schedule: ' + schedule.id);
                    return;
                }
                
                // Add to tracking set
                shownNotifications.add(notificationKey);
            }

            const courseName = schedule.course_name || "your course";
            const qrUrl = `${BASE_URL}teacher/attendance/generate_qr_code?schedule_id=${schedule.id}`;

            // Main container
            const notification = document.createElement('div');
            notification.className = 'custom-notification animate__animated animate__fadeInRight';
            notification.innerHTML = `
                <div class="notif-header">
                    <span class="notif-icon">📢</span>
                    <strong>Class Started</strong>
                    <button class="notif-close" title="Close">&times;</button>
                </div>
                <div class="notif-body">
                    <p>Your class for <strong>${courseName}</strong> is now active.</p>
                    <p>You can now generate QR codes for attendance.</p>
                </div>
                <div class="notif-footer">
                    <a href="${qrUrl}" class="notif-btn notif-primary">Generate QR Code</a>
                    <button class="notif-btn notif-secondary">Later</button>
                </div>
                <div class="notif-timer-bar"></div>
            `;

            document.body.appendChild(notification);
            utils.playNotificationSound();

            // Timer animation
            const timerBar = notification.querySelector('.notif-timer-bar');
            setTimeout(() => {
                timerBar.style.width = '0%';
            }, 100);

            // Close logic
            const closeNotification = () => {
                notification.classList.replace('animate__fadeInRight', 'animate__fadeOutRight');
                setTimeout(() => notification.remove(), 500);
            };

            // Events
            notification.querySelector('.notif-close').onclick = closeNotification;
            notification.querySelector('.notif-secondary').onclick = closeNotification;

            let timeoutId = setTimeout(closeNotification, 10000);

            notification.addEventListener('mouseenter', () => {
                timerBar.style.transition = 'none';
                clearTimeout(timeoutId);
            });

            notification.addEventListener('mouseleave', () => {
                const width = parseFloat(getComputedStyle(timerBar).width) / parseFloat(getComputedStyle(notification).width) * 100;
                const remainingTime = (width / 100) * 10000;
                timerBar.style.transition = `width ${remainingTime}ms linear`;
                timerBar.style.width = '0%';
                timeoutId = setTimeout(closeNotification, remainingTime);
            });
        },

        /**
         * Show scheduled transition notification
         * This is specifically for the exact moment a class becomes active
         */
        showScheduleTransitionNotification: function (schedule) {
            if (!schedule) return;
            
            // Prevent duplicate notifications for the same schedule
            if (schedule && schedule.id) {
                const notificationKey = 'transition-' + schedule.id;
                if (shownNotifications.has(notificationKey)) {
                    utils.log('Skipping duplicate transition notification for schedule: ' + schedule.id);
                    return;
                }
                
                // Add to tracking set
                shownNotifications.add(notificationKey);
            }

            // Create a more noticeable alert for transition
            this.showNotification(`Class time! "${schedule.course_name}" is now active.`, 'success');

            // Play notification sound twice for emphasis
            setTimeout(() => {
                utils.playNotificationSound();
            }, 300);

            // Show the detailed notification as well
            this.showScheduleActivatedNotification(schedule);
        },
        
        /**
         * Reset notification tracking (berguna saat testing)
         */
        resetNotificationTracking: function() {
            shownNotifications.clear();
        }
    };
})();

// Export for module pattern
window.TeacherDashboardNotification = TeacherDashboardNotification;