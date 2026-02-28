<!-- 
Views/admin/schedules/generate_sessions.php
Generate Attendance Sessions for a Schedule
-->
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Generate Attendance Sessions</h1>
        <a href="<?= base_url('admin/schedules/view/' . $schedule->id) ?>" class="d-none d-sm-inline-block btn btn-secondary shadow-sm">
            <i class="fas fa-arrow-left fa-sm text-white-50"></i> Back to Schedule
        </a>
    </div>

    <!-- Info Card -->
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

    <!-- Generate Sessions Form Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Session Generation Parameters</h6>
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

            <form action="<?= base_url('admin/schedules/generate_sessions/' . $schedule->id) ?>" method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="start_date">Start Date</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" 
                               value="<?= set_value('start_date', $suggested_start) ?>" required>
                        <small class="form-text text-muted">First date to generate sessions for</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="end_date">End Date</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" 
                               value="<?= set_value('end_date', $suggested_end) ?>" required>
                        <small class="form-text text-muted">Last date to generate sessions for</small>
                    </div>
                </div>

                <div class="alert alert-info">
                    <div class="d-flex align-items-center mb-2">
                        <i class="fas fa-info-circle mr-2 fa-lg"></i>
                        <strong>Important Information</strong>
                    </div>
                    <p class="mb-0">
                        Sessions will be generated only for <strong><?= ucfirst($schedule->day_of_week) ?></strong> 
                        within the selected date range. Any existing sessions within this range will not be duplicated.
                    </p>
                </div>

                <div id="sessionPreview" class="mb-3 d-none">
                    <h5 class="mb-3">Sessions to be generated:</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm" id="previewTable">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Day</th>
                                    <th>Time</th>
                                </tr>
                            </thead>
                            <tbody id="previewRows">
                                <!-- Will be populated by JavaScript -->
                            </tbody>
                        </table>
                    </div>
                    <p class="text-muted" id="previewCount"></p>
                </div>

                <div class="text-right">
                    <button type="button" class="btn btn-info mr-2" id="previewButton">
                        <i class="fas fa-eye"></i> Preview Sessions
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-calendar-plus"></i> Generate Sessions
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        // Preview button click handler
        $('#previewButton').on('click', function() {
            generatePreview();
        });

        // Date change handler
        $('#start_date, #end_date').on('change', function() {
            // Clear the preview when dates change
            $('#sessionPreview').addClass('d-none');
        });

        function generatePreview() {
            const startDate = $('#start_date').val();
            const endDate = $('#end_date').val();
            
            if (!startDate || !endDate) {
                alert('Please select both start and end dates.');
                return;
            }
            
            // Validate dates
            if (new Date(endDate) < new Date(startDate)) {
                alert('End date must be after start date.');
                return;
            }
            
            // Get day of week for this schedule
            const scheduleDay = '<?= strtolower($schedule->day_of_week) ?>';
            const dayNumber = {
                'monday': 1,
                'tuesday': 2,
                'wednesday': 3,
                'thursday': 4,
                'friday': 5,
                'saturday': 6,
                'sunday': 0
            }[scheduleDay];
            
            // Generate preview dates
            const sessions = [];
            let currentDate = new Date(startDate);
            const end = new Date(endDate);
            
            // Set time to ensure proper comparison
            end.setHours(23, 59, 59, 999);
            
            while (currentDate <= end) {
                // Check if current date is the right day of week
                if (currentDate.getDay() === dayNumber) {
                    sessions.push({
                        date: currentDate.toISOString().split('T')[0],
                        dayName: currentDate.toLocaleDateString('en-US', { weekday: 'long' }),
                        time: '<?= date('H:i', strtotime($schedule->start_time)) ?> - <?= date('H:i', strtotime($schedule->end_time)) ?>'
                    });
                }
                
                // Move to next day
                currentDate.setDate(currentDate.getDate() + 1);
            }
            
            // Populate preview table
            const tableBody = $('#previewRows');
            tableBody.empty();
            
            if (sessions.length === 0) {
                tableBody.append(`
                    <tr>
                        <td colspan="3" class="text-center">No sessions will be generated for the selected date range.</td>
                    </tr>
                `);
            } else {
                sessions.forEach(session => {
                    // Format date as DD Month YYYY
                    const formattedDate = new Date(session.date).toLocaleDateString('en-US', {
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric'
                    });
                    
                    tableBody.append(`
                        <tr>
                            <td>${formattedDate}</td>
                            <td>${session.dayName}</td>
                            <td>${session.time}</td>
                        </tr>
                    `);
                });
            }
            
            // Update count
            $('#previewCount').text(`Total: ${sessions.length} session(s) will be generated.`);
            
            // Show preview
            $('#sessionPreview').removeClass('d-none');
        }
    });
</script>