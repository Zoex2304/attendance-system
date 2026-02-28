<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Edit Course</h1>
        <div>
            <a href="<?= base_url('admin/schedules/create_for_course/' . $course->id) ?>" class="d-none d-sm-inline-block btn btn-success shadow-sm mr-2">
                <i class="fas fa-calendar-plus fa-sm text-white-50"></i> Add Schedule
            </a>
            <a href="<?= base_url('admin/courses') ?>" class="d-none d-sm-inline-block btn btn-secondary shadow-sm">
                <i class="fas fa-arrow-left fa-sm text-white-50"></i> Back to Courses
            </a>
        </div>
    </div>

    <!-- Course Form Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Course Information</h6>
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

            <form action="<?= base_url('admin/courses/edit/' . $course->id) ?>" method="POST">
                <!-- Basic Info -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="program_id">Program *</label>
                        <select class="form-control" id="program_id" name="program_id" required>
                            <option value="">-- Select Program --</option>
                            <?php foreach ($program_options as $id => $name): ?>
                                <option value="<?= $id ?>" <?= set_select('program_id', $id, ($id == $course->program_id)) ?>><?= $name ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="code">Course Code *</label>
                        <input type="text" class="form-control" id="code" name="code" value="<?= set_value('code', $course->code) ?>" required>
                        <small class="form-text text-muted">Unique identifier for the course. E.g., CS101</small>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="form-group">
                            <label for="is_active">Status</label>
                            <div class="custom-control custom-switch mt-2">
                                <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" <?= set_checkbox('is_active', '1', $course->is_active) ?>>
                                <label class="custom-control-label" for="is_active">Active</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12 mb-3">
                        <label for="name">Course Name *</label>
                        <input type="text" class="form-control" id="name" name="name" value="<?= set_value('name', $course->name) ?>" required>
                    </div>
                </div>

                <!-- Credit Info -->
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label for="credits">Credits *</label>
                        <input type="number" class="form-control" id="credits" name="credits" value="<?= set_value('credits', $course->credits) ?>" min="1" step="0.5" required>
                    </div>
                    <div class="col-md-5 mb-3">
                        <label for="credit_definition_id">Credit Definition</label>
                        <select class="form-control" id="credit_definition_id" name="credit_definition_id">
                            <option value="">-- Select Credit Definition --</option>
                            <?php foreach ($credit_definition_options as $id => $name): ?>
                                <option value="<?= $id ?>" <?= set_select('credit_definition_id', $id, ($id == $course->credit_definition_id)) ?>><?= $name ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label>Calculated Hours</label>
                        <div id="calculated-hours" class="form-control bg-light">
                            <span class="text-muted">Select a credit definition and enter credits to calculate hours</span>
                        </div>
                    </div>
                </div>

                <!-- Description -->
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="4"><?= set_value('description', $course->description) ?></textarea>
                </div>

                <!-- Submit Button -->
                <div class="text-right mt-4">
                    <button type="submit" class="btn btn-primary">Update Course</button>
                    <button type="reset" class="btn btn-secondary">Reset</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Course Schedules Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Course Schedules</h6>
            <a href="<?= base_url('admin/schedules/create_for_course/' . $course->id) ?>" class="btn btn-sm btn-success">
                <i class="fas fa-plus"></i> Add Schedule
            </a>
        </div>
        <div class="card-body">
            <?php if (empty($schedules)): ?>
                <div class="alert alert-info">
                    No schedules found for this course. 
                    <a href="<?= base_url('admin/schedules/create_for_course/' . $course->id) ?>">Click here</a> to add a schedule.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Day</th>
                                <th>Time</th>
                                <th>Teacher</th>
                                <th>Room</th>
                                <th>Academic Period</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($schedules as $schedule): ?>
                                <tr>
                                    <td><?= ucfirst($schedule->day_of_week) ?></td>
                                    <td>
                                        <?= date('H:i', strtotime($schedule->start_time)) ?> - 
                                        <?= date('H:i', strtotime($schedule->end_time)) ?>
                                        <div class="small text-muted">
                                            <?php
                                                $start = strtotime($schedule->start_time);
                                                $end = strtotime($schedule->end_time);
                                                $duration = round(($end - $start) / 60);
                                                echo $duration . ' minutes';
                                            ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php
                                        // Get teacher name
                                        $this->db->select('full_name');
                                        $this->db->from('teachers');
                                        $this->db->where('id', $schedule->teacher_id);
                                        $teacher = $this->db->get()->row();
                                        echo $teacher ? $teacher->full_name : 'N/A';
                                        ?>
                                    </td>
                                    <td><?= $schedule->room ?> <?= $schedule->building ? ', ' . $schedule->building : '' ?></td>
                                    <td>
                                        <?= $schedule->academic_year ?><br>
                                        <span class="small text-muted">
                                            <?= $schedule->semester == '1' ? 'First Semester' : 
                                               ($schedule->semester == '2' ? 'Second Semester' : 'Summer') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= $schedule->is_active ? 'success' : 'secondary' ?>">
                                            <?= $schedule->is_active ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="<?= base_url('admin/schedules/view/' . $schedule->id) ?>" class="btn btn-sm btn-info" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="<?= base_url('admin/schedules/edit/' . $schedule->id) ?>" class="btn btn-sm btn-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="<?= base_url('admin/schedules/delete/' . $schedule->id) ?>" class="btn btn-sm btn-danger" title="Delete" 
                                               onclick="return confirm('Are you sure you want to delete this schedule?');">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Course Enrollments Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Enrollment Statistics</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <!-- Total Enrollments -->
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-primary h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                        Total Enrollments
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                                        <?= $enrollment_stats->total_enrollments ?>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-users fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Active Enrollments -->
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-success h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                        Active Enrollments
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                                        <?= $enrollment_stats->by_status['active'] ?>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-user-check fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Approved Enrollments -->
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-info h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                        Approved Enrollments
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                                        <?= $enrollment_stats->by_approval['approved'] ?>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-clipboard-check fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pending Enrollments -->
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-warning h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                        Pending Enrollments
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                                        <?= $enrollment_stats->by_approval['pending'] ?>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-clock fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Enrollment Status Chart -->
            <div class="row mt-4">
                <div class="col-lg-6">
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Enrollment by Status</h6>
                        </div>
                        <div class="card-body">
                            <div class="chart-pie pt-4 pb-2">
                                <canvas id="enrollmentStatusChart"></canvas>
                            </div>
                            <div class="mt-4 text-center small">
                                <span class="mr-2">
                                    <i class="fas fa-circle text-success"></i> Active
                                </span>
                                <span class="mr-2">
                                    <i class="fas fa-circle text-danger"></i> Dropped
                                </span>
                                <span class="mr-2">
                                    <i class="fas fa-circle text-primary"></i> Completed
                                </span>
                                <span class="mr-2">
                                    <i class="fas fa-circle text-warning"></i> Failed
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Approval Status</h6>
                        </div>
                        <div class="card-body">
                            <div class="chart-pie pt-4 pb-2">
                                <canvas id="approvalStatusChart"></canvas>
                            </div>
                            <div class="mt-4 text-center small">
                                <span class="mr-2">
                                    <i class="fas fa-circle text-success"></i> Approved
                                </span>
                                <span class="mr-2">
                                    <i class="fas fa-circle text-warning"></i> Pending
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Course Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-danger">Danger Zone</h6>
        </div>
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="text-danger">Delete Course</h5>
                    <p class="mb-0">Once you delete a course, all of its schedules and enrollments will be permanently removed.</p>
                </div>
                <button type="button" class="btn btn-danger" data-toggle="modal" data-target="#deleteCourseModal">
                    Delete Course
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Course Modal -->
<div class="modal fade" id="deleteCourseModal" tabindex="-1" role="dialog" aria-labelledby="deleteCourseModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteCourseModalLabel">Confirm Deletion</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this course? This action cannot be undone.</p>
                <p><strong>Course:</strong> <?= $course->name ?> (<?= $course->code ?>)</p>
                <p><strong>Schedules:</strong> <?= count($schedules) ?></p>
                <p><strong>Enrollments:</strong> <?= $enrollment_stats->total_enrollments ?></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <a href="<?= base_url('admin/courses/delete/' . $course->id) ?>" class="btn btn-danger">Delete Permanently</a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@2.9.4/dist/Chart.min.js"></script>
<script>
$(document).ready(function() {
    // Initialize select2 for better dropdowns
    if ($.fn.select2) {
        $('#program_id, #credit_definition_id').select2({
            theme: 'bootstrap4',
            width: '100%'
        });
    }
    
    // When program changes, update credit definitions
    $('#program_id').on('change', function() {
        var programId = $(this).val();
        
        if (programId) {
            // Call AJAX to get credit definitions for this program
            $.ajax({
                url: '<?= base_url("admin/courses/get_credit_definitions_by_program") ?>',
                type: 'POST',
                data: { program_id: programId },
                dataType: 'json',
                success: function(response) {
                    if (response.status === 'success') {
                        // Clear and update the credit definition dropdown
                        var $select = $('#credit_definition_id');
                        $select.empty().append('<option value="">-- Select Credit Definition --</option>');
                        
                        $.each(response.data, function(index, item) {
                            $select.append('<option value="' + item.id + '">' + item.name + ' (' + item.minutes_per_credit + ' mins/credit)</option>');
                        });
                        
                        // Refresh select2
                        if ($.fn.select2) {
                            $select.trigger('change');
                        }
                    }
                }
            });
        }
    });
    
    // Calculate hours when credit definition or credits change
    $('#credit_definition_id, #credits').on('change', function() {
        var creditDefinitionId = $('#credit_definition_id').val();
        var credits = $('#credits').val();
        
        if (creditDefinitionId && credits) {
            // Call AJAX to calculate hours
            $.ajax({
                url: '<?= base_url("admin/courses/calculate_hours") ?>',
                type: 'POST',
                data: { 
                    credit_definition_id: creditDefinitionId,
                    credits: credits
                },
                dataType: 'json',
                success: function(response) {
                    if (response.status === 'success') {
                        var data = response.data;
                        var html = '<p class="mb-1"><strong>Total:</strong> ' + data.hours_display + ' (' + data.total_minutes + ' minutes)</p>';
                        html += '<p class="mb-1"><strong>Per Week:</strong> ' + data.sessions_per_week + ' sessions</p>';
                        html += '<p class="mb-1"><strong>1 Session/Week:</strong> ' + data.single_session.display + '</p>';
                        html += '<p class="mb-0"><strong>2 Sessions/Week:</strong> ' + data.two_sessions.display + '</p>';
                        
                        $('#calculated-hours').html(html);
                    }
                }
            });
        } else {
            $('#calculated-hours').html('<span class="text-muted">Select a credit definition and enter credits to calculate hours</span>');
        }
    });
    
    // Trigger calculation on page load if both fields have values
    if ($('#credit_definition_id').val() && $('#credits').val()) {
        $('#credit_definition_id').trigger('change');
    }
    
    // Charts for enrollment statistics
    // Enrollment Status Chart
    var statusCtx = document.getElementById('enrollmentStatusChart');
    var statusChart = new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: ['Active', 'Dropped', 'Completed', 'Failed'],
            datasets: [{
                data: [
                    <?= $enrollment_stats->by_status['active'] ?>,
                    <?= $enrollment_stats->by_status['dropped'] ?>,
                    <?= $enrollment_stats->by_status['completed'] ?>,
                    <?= $enrollment_stats->by_status['failed'] ?>
                ],
                backgroundColor: ['#1cc88a', '#e74a3b', '#4e73df', '#f6c23e'],
                hoverBackgroundColor: ['#17a673', '#e02d1b', '#2e59d9', '#f4b619'],
                hoverBorderColor: "rgba(234, 236, 244, 1)",
            }],
        },
        options: {
            maintainAspectRatio: false,
            tooltips: {
                backgroundColor: "rgb(255,255,255)",
                bodyFontColor: "#858796",
                borderColor: '#dddfeb',
                borderWidth: 1,
                xPadding: 15,
                yPadding: 15,
                displayColors: false,
                caretPadding: 10,
            },
            legend: {
                display: false
            },
            cutoutPercentage: 80,
        },
    });
    
    // Approval Status Chart
    var approvalCtx = document.getElementById('approvalStatusChart');
    var approvalChart = new Chart(approvalCtx, {
        type: 'doughnut',
        data: {
            labels: ['Approved', 'Pending'],
            datasets: [{
                data: [
                    <?= $enrollment_stats->by_approval['approved'] ?>,
                    <?= $enrollment_stats->by_approval['pending'] ?>
                ],
                backgroundColor: ['#1cc88a', '#f6c23e'],
                hoverBackgroundColor: ['#17a673', '#f4b619'],
                hoverBorderColor: "rgba(234, 236, 244, 1)",
            }],
        },
        options: {
            maintainAspectRatio: false,
            tooltips: {
                backgroundColor: "rgb(255,255,255)",
                bodyFontColor: "#858796",
                borderColor: '#dddfeb',
                borderWidth: 1,
                xPadding: 15,
                yPadding: 15,
                displayColors: false,
                caretPadding: 10,
            },
            legend: {
                display: false
            },
            cutoutPercentage: 80,
        },
    });
});
</script>