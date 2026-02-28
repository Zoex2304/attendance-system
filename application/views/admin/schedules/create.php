<!-- views/admin/schedules/create.php -->
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Create Course Schedule</h1>
        <a href="<?= base_url('admin/schedules') ?>" class="d-none d-sm-inline-block btn btn-secondary shadow-sm">
            <i class="fas fa-arrow-left fa-sm text-white-50"></i> Back to Schedules
        </a>
    </div>

    <!-- Schedule Form Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Schedule Information</h6>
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

            <form action="<?= base_url('admin/schedules/create') ?>" method="POST">
                <!-- Academic Period Details -->
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="academic_year">Academic Year *</label>
                        <input type="text" class="form-control" id="academic_year" name="academic_year"
                            value="<?= set_value('academic_year', $academic_year) ?>" required>
                        <small class="form-text text-muted">Format: YYYY/YYYY (e.g., 2023/2024)</small>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="semester">Semester *</label>
                        <select class="form-control" id="semester" name="semester" required>
                            <option value="1" <?= set_select('semester', '1', ($semester == '1')) ?>>First Semester</option>
                            <option value="2" <?= set_select('semester', '2', ($semester == '2')) ?>>Second Semester</option>
                            <option value="summer" <?= set_select('semester', 'summer', ($semester == 'summer')) ?>>Summer</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="is_active">Status</label>
                        <div class="custom-control custom-switch mt-2">
                            <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" checked>
                            <label class="custom-control-label" for="is_active">Active</label>
                        </div>
                        <small class="form-text text-muted">Inactive schedules won't generate attendance sessions</small>
                    </div>
                </div>

                <!-- Course and Teacher Selection -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="course_id">Course *</label>
                        <select class="form-control" id="course_id" name="course_id" required>
                            <option value="">-- Select Course --</option>
                            <?php foreach ($course_options as $id => $name): ?>
                                <option value="<?= $id ?>" <?= set_select('course_id', $id) ?> 
                                    data-credit-definition="<?= isset($course_credit_definitions[$id]) ? $course_credit_definitions[$id] : '' ?>">
                                    <?= $name ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="teacher_id">Teacher *</label>
                        <select class="form-control" id="teacher_id" name="teacher_id" required>
                            <option value="">-- Select Teacher --</option>
                            <?php foreach ($teacher_options as $id => $name): ?>
                                <option value="<?= $id ?>" <?= set_select('teacher_id', $id) ?>><?= $name ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Schedule Details -->
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="day_of_week">Day of Week *</label>
                        <select class="form-control" id="day_of_week" name="day_of_week" required>
                            <?php foreach ($day_options as $day => $label): ?>
                                <option value="<?= $day ?>" <?= set_select('day_of_week', $day) ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="start_time">Start Time *</label>
                        <input type="time" class="form-control" id="start_time" name="start_time"
                            value="<?= set_value('start_time', '08:00') ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="end_time">End Time *</label>
                        <input type="time" class="form-control" id="end_time" name="end_time"
                            value="<?= set_value('end_time', '09:40') ?>" required>
                        <div id="duration-info" class="text-info small mt-1"></div>
                    </div>
                </div>

                <!-- Location Details - Room Selection only -->
                <div class="row">
                    <div class="col-md-12 mb-3">
                        <label for="room_id">Room</label>
                        <select class="form-control" id="room_id" name="room_id">
                            <option value="">-- Select Room --</option>
                            <?php foreach ($room_options as $id => $name): ?>
                                <option value="<?= $id ?>" <?= set_select('room_id', $id) ?>><?= $name ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Additional Notes -->
                <div class="form-group">
                    <label for="notes">Notes</label>
                    <textarea class="form-control" id="notes" name="notes" rows="3"><?= set_value('notes') ?></textarea>
                    <small class="form-text text-muted">Optional notes about this schedule</small>
                </div>

                <!-- Auto Generate Sessions Option -->
                <div class="card bg-light mb-3">
                    <div class="card-body">
                        <div class="custom-control custom-switch mb-2">
                            <input type="checkbox" class="custom-control-input" id="auto_generate_sessions" name="auto_generate_sessions" value="1" checked>
                            <label class="custom-control-label font-weight-bold" for="auto_generate_sessions">
                                Auto-generate attendance sessions for this schedule
                            </label>
                        </div>

                        <div id="session-generation-fields">
                            <div class="row">
                                <div class="col-md-6 mb-2">
                                    <label for="start_date">Start Date</label>
                                    <input type="date" class="form-control" id="start_date" name="start_date"
                                        value="<?= set_value('start_date', $semester_start ?? date('Y-m-d')) ?>">
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label for="end_date">End Date</label>
                                    <input type="date" class="form-control" id="end_date" name="end_date"
                                        value="<?= set_value('end_date', $semester_end ?? date('Y-m-d', strtotime('+3 months'))) ?>">
                                </div>
                            </div>
                            <small class="form-text text-muted">
                                This will automatically create attendance sessions for all occurrences of this schedule between the start and end dates.
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Hidden field for is_active when unchecked -->
                <input type="hidden" name="is_active_unchecked" id="is_active_unchecked" value="0">

                <!-- Submit Buttons -->
                <div class="text-right">
                    <button type="reset" class="btn btn-secondary">Reset</button>
                    <button type="submit" class="btn btn-primary">Save Schedule</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        // Initialize select2 for better dropdowns
        if ($.fn.select2) {
            $('#course_id, #teacher_id, #day_of_week, #semester, #room_id').select2({
                theme: 'bootstrap4',
                width: '100%'
            });
        }

        // Calculate and show duration
        function updateDuration() {
            const startTime = $('#start_time').val();
            const endTime = $('#end_time').val();

            if (startTime && endTime) {
                const start = new Date(`2000-01-01T${startTime}:00`);
                const end = new Date(`2000-01-01T${endTime}:00`);

                if (end > start) {
                    const durationMs = end - start;
                    const durationMinutes = Math.floor(durationMs / 60000);
                    $('#duration-info').text(`Duration: ${durationMinutes} minutes`);

                    // Change text color based on duration
                    if (durationMinutes < 50) {
                        $('#duration-info').removeClass('text-info text-success').addClass('text-warning');
                    } else if (durationMinutes > 180) {
                        $('#duration-info').removeClass('text-info text-success').addClass('text-danger');
                    } else {
                        $('#duration-info').removeClass('text-warning text-danger').addClass('text-success');
                    }
                } else {
                    $('#duration-info').text('End time must be after start time').addClass('text-danger');
                }
            }
        }

        // Update duration when times change
        $('#start_time, #end_time').on('change', updateDuration);

        // Initial duration calculation
        updateDuration();

        // Toggle session generation fields
        $('#auto_generate_sessions').on('change', function() {
            if ($(this).is(':checked')) {
                $('#session-generation-fields').slideDown();
            } else {
                $('#session-generation-fields').slideUp();
            }
        });

        // Initial state of session generation fields
        if (!$('#auto_generate_sessions').is(':checked')) {
            $('#session-generation-fields').hide();
        }

        // Course selection changes - should set duration based on credit definition
        $('#course_id').on('change', function() {
            const selectedOption = $(this).find('option:selected');
            const creditDefinitionId = selectedOption.data('credit-definition');

            if (creditDefinitionId) {
                // Get credit definition details and calculate suggested end time
                $.ajax({
                    url: '<?= base_url('admin/credits/get_definition_details') ?>',
                    type: 'POST',
                    data: { definition_id: creditDefinitionId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.status === 'success') {
                            const definition = response.data;
                            
                            // Calculate session duration based on credit definition
                            // For example, if it's 3 credits at 50 minutes per credit
                            // and we're assuming 16 weeks, one session per week would be 150/1 = 150 minutes
                            
                            const totalMinutes = definition.credit_hours * definition.minutes_per_credit;
                            const sessionMinutes = Math.ceil(totalMinutes / 16); // One session per week, 16 weeks
                            
                            // Set end time based on start time + session minutes
                            if ($('#start_time').val()) {
                                const startTime = $('#start_time').val();
                                const [hours, minutes] = startTime.split(':').map(Number);
                                
                                // Calculate end time
                                const endMinutes = minutes + sessionMinutes;
                                const endHours = hours + Math.floor(endMinutes / 60);
                                const remainingMinutes = endMinutes % 60;
                                
                                // Format the end time
                                const formattedHours = String(endHours % 24).padStart(2, '0');
                                const formattedMinutes = String(remainingMinutes).padStart(2, '0');
                                const suggestedEndTime = `${formattedHours}:${formattedMinutes}`;
                                
                                // Update end time field
                                $('#end_time').val(suggestedEndTime);
                                updateDuration();
                            }
                        }
                    }
                });
            }
        });

        // Fix for handling is_active checkbox correctly
        $('form').on('submit', function() {
            // Disable the hidden field if the checkbox is checked
            if ($('#is_active').is(':checked')) {
                $('#is_active_unchecked').prop('disabled', true);
            }
        });
    });
</script>