<!-- 
Views/admin/schedules/add_exception.php
Add Schedule Exception
-->
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Add Schedule Exception</h1>
        <a href="<?= base_url('admin/schedules/exceptions/' . $schedule->id) ?>" class="d-none d-sm-inline-block btn btn-secondary shadow-sm">
            <i class="fas fa-arrow-left fa-sm text-white-50"></i> Back to Exceptions
        </a>
    </div>

    <!-- Schedule Info Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Schedule Information</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <h5 class="font-weight-bold">Course</h5>
                    <p class="lead"><?= $schedule->course->name ?> (<?= $schedule->course->code ?>)</p>
                    
                    <h5 class="font-weight-bold">Teacher</h5>
                    <p><?= $schedule->teacher->full_name ?> (<?= $schedule->teacher->nig ?>)</p>
                </div>
                <div class="col-md-6">
                    <h5 class="font-weight-bold">Schedule</h5>
                    <p>
                        <span class="badge badge-primary"><?= ucfirst($schedule->day_of_week) ?></span> •
                        <?= date('H:i', strtotime($schedule->start_time)) ?> - 
                        <?= date('H:i', strtotime($schedule->end_time)) ?>
                    </p>
                    
                    <h5 class="font-weight-bold">Location</h5>
                    <p><?= $schedule->room ?>, <?= $schedule->building ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Exception Form Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Exception Details</h6>
        </div>
        <div class="card-body">
            <?php if (validation_errors()): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= validation_errors() ?>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            <?php endif; ?>

            <form action="<?= base_url('admin/schedules/add_exception/' . $schedule->id) ?>" method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="exception_date">Exception Date *</label>
                        <input type="date" class="form-control" id="exception_date" name="exception_date"
                               value="<?= set_value('exception_date', date('Y-m-d')) ?>" required min="<?= date('Y-m-d') ?>">
                        <small class="form-text text-muted">Date of the session to modify</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="exception_type">Exception Type *</label>
                        <select class="form-control" id="exception_type" name="exception_type" required>
                            <option value="cancel" <?= set_select('exception_type', 'cancel', true) ?>>Cancellation</option>
                            <option value="reschedule" <?= set_select('exception_type', 'reschedule') ?>>Reschedule</option>
                            <option value="special_session" <?= set_select('exception_type', 'special_session') ?>>Special Session</option>
                        </select>
                        <small class="form-text text-muted">Type of modification to make</small>
                    </div>
                </div>

                <!-- Rescheduling Options (only shown when reschedule is selected) -->
                <div id="reschedule_options" class="d-none">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="replacement_date">Replacement Date *</label>
                            <input type="date" class="form-control" id="replacement_date" name="replacement_date"
                                   value="<?= set_value('replacement_date', date('Y-m-d', strtotime('+1 day'))) ?>" min="<?= date('Y-m-d') ?>">
                            <small class="form-text text-muted">New date for the rescheduled session</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="replacement_room">Replacement Room</label>
                            <input type="text" class="form-control" id="replacement_room" name="replacement_room"
                                   value="<?= set_value('replacement_room', $schedule->room) ?>" placeholder="Leave empty to use regular room">
                            <small class="form-text text-muted">Optional: New room for the rescheduled session</small>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="replacement_start_time">Start Time *</label>
                            <input type="time" class="form-control" id="replacement_start_time" name="replacement_start_time"
                                   value="<?= set_value('replacement_start_time', $schedule->start_time) ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="replacement_end_time">End Time *</label>
                            <input type="time" class="form-control" id="replacement_end_time" name="replacement_end_time"
                                   value="<?= set_value('replacement_end_time', $schedule->end_time) ?>">
                        </div>
                    </div>
                </div>

                <div class="form-group mb-4">
                    <label for="reason">Reason *</label>
                    <textarea class="form-control" id="reason" name="reason" rows="3" required><?= set_value('reason') ?></textarea>
                    <small class="form-text text-muted">Provide the reason for this exception</small>
                </div>

                <div class="alert alert-info mb-4">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-info-circle mr-2"></i>
                        <strong>Important Notes:</strong>
                    </div>
                    <ul class="mb-0 mt-2">
                        <li>Cancellations will prevent attendance tracking for the specified date.</li>
                        <li>Rescheduled sessions will create a new attendance session on the replacement date.</li>
                        <li>Any existing attendance sessions affected by this exception will be updated accordingly.</li>
                        <li>Students will be able to see this change in their schedules.</li>
                    </ul>
                </div>

                <div class="text-right">
                    <button type="reset" class="btn btn-secondary">Reset</button>
                    <button type="submit" class="btn btn-primary">Save Exception</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        // Initialize select2 for better dropdowns
        if ($.fn.select2) {
            $('#exception_type').select2({
                theme: 'bootstrap4',
                width: '100%'
            });
        }

        // Toggle rescheduling options based on exception type
        $('#exception_type').on('change', function() {
            const exceptionType = $(this).val();
            
            if (exceptionType === 'reschedule') {
                $('#reschedule_options').removeClass('d-none');
                $('#replacement_date, #replacement_start_time, #replacement_end_time').attr('required', true);
            } else {
                $('#reschedule_options').addClass('d-none');
                $('#replacement_date, #replacement_start_time, #replacement_end_time').removeAttr('required');
            }
        });

        // Trigger change event to initialize form state
        $('#exception_type').trigger('change');

        // Function to check if date is on the correct day of week
        function checkDateDayOfWeek() {
            const exceptionDate = $('#exception_date').val();
            if (!exceptionDate) return;
            
            const date = new Date(exceptionDate);
            const dayOfWeek = date.getDay(); // 0 = Sunday, 1 = Monday, etc.
            const scheduleDayOfWeek = '<?= $schedule->day_of_week ?>'; // e.g. "monday"
            
            // Map day names to numbers
            const dayMap = {
                'sunday': 0,
                'monday': 1,
                'tuesday': 2,
                'wednesday': 3,
                'thursday': 4,
                'friday': 5,
                'saturday': 6
            };
            
            // Convert schedule day to number
            const scheduleDayNumber = dayMap[scheduleDayOfWeek.toLowerCase()];
            
            // Check if the selected date is on the scheduled day
            if (dayOfWeek !== scheduleDayNumber) {
                // Only show warning for cancellations and special sessions
                const exceptionType = $('#exception_type').val();
                if (exceptionType !== 'reschedule') {
                    // Show warning
                    const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                    const warningMsg = `Warning: This date (${exceptionDate}) is a ${dayNames[dayOfWeek]}, but the schedule is for ${scheduleDayOfWeek.charAt(0).toUpperCase() + scheduleDayOfWeek.slice(1)}. This might not be a regular session date.`;
                    
                    // Show alert if it doesn't exist yet
                    if ($('#dayWarning').length === 0) {
                        $('#exception_date').after(`<div id="dayWarning" class="alert alert-warning mt-2">${warningMsg}</div>`);
                    } else {
                        $('#dayWarning').html(warningMsg);
                    }
                } else {
                    // Remove warning if it exists
                    $('#dayWarning').remove();
                }
            } else {
                // Day matches, remove warning if it exists
                $('#dayWarning').remove();
            }
        }

        // Check day of week when date changes
        $('#exception_date').on('change', checkDateDayOfWeek);
        
        // Also check when exception type changes
        $('#exception_type').on('change', function() {
            // Delay slightly to ensure the reschedule options visibility has been updated
            setTimeout(checkDateDayOfWeek, 50);
        });
        
        // Initial check
        checkDateDayOfWeek();
    });
</script>