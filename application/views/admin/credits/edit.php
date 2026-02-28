<!-- Code for admin/credits/edit.php -->
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Edit Credit Hour Definition</h1>
        <a href="<?= base_url('admin/credits') ?>" class="d-none d-sm-inline-block btn btn-secondary shadow-sm">
            <i class="fas fa-arrow-left fa-sm text-white-50"></i> Back to Definitions
        </a>
    </div>

    <!-- Credit Definition Form Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Credit Hour Definition Information</h6>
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

            <form action="<?= base_url('admin/credits/edit/' . $credit->id) ?>" method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="program_id">Program *</label>
                        <select class="form-control" id="program_id" name="program_id" required>
                            <?php foreach ($program_options as $id => $name): ?>
                                <option value="<?= $id ?>" <?= set_select('program_id', $id, ($id == $credit->program_id)) ?>><?= $name ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Select the program this credit definition belongs to</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="name">Definition Name *</label>
                        <input type="text" class="form-control" id="name" name="name" value="<?= set_value('name', $credit->name) ?>" required>
                        <small class="form-text text-muted">Enter a name for this credit definition (e.g., "Theory", "Lab", "Seminar")</small>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="credit_hours">Credit Hours *</label>
                        <input type="number" class="form-control" id="credit_hours" name="credit_hours" value="<?= set_value('credit_hours', $credit->credit_hours) ?>" min="1" max="10" required>
                        <small class="form-text text-muted">Number of credit hours (SKS)</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="minutes_per_credit">Minutes Per Credit *</label>
                        <input type="number" class="form-control" id="minutes_per_credit" name="minutes_per_credit" value="<?= set_value('minutes_per_credit', $credit->minutes_per_credit) ?>" min="30" max="120" required>
                        <small class="form-text text-muted">Minutes per credit hour (typically 50 minutes)</small>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12 mb-3">
                        <label for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?= set_value('description', $credit->description) ?></textarea>
                        <small class="form-text text-muted">Optional description of this credit definition</small>
                    </div>
                </div>

                <div class="calculated-time mt-3 mb-4">
                    <div class="card bg-light">
                        <div class="card-body">
                            <h5>Calculated Time:</h5>
                            <div id="totalTime" class="h4 text-primary"></div>
                            <p class="text-muted mb-0">Weekly session duration based on this credit definition</p>
                        </div>
                    </div>
                </div>

                <div class="text-right">
                    <button type="reset" class="btn btn-secondary">Reset</button>
                    <button type="submit" class="btn btn-primary">Update Definition</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Usage Information Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Usage Information</h6>
        </div>
        <div class="card-body">
            <div class="usage-info">
                <!-- If we have usage data about courses using this definition -->
                <?php 
                // Get count of courses using this definition
                $this->load->model('Credit_definition_model');
                $usage_count = $this->Credit_definition_model->count_courses_using_definition($credit->id);
                $courses = $this->Credit_definition_model->get_courses_using_definition($credit->id);
                ?>
                
                <?php if ($usage_count > 0): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle mr-1"></i>
                        This credit definition is currently used by <strong><?= $usage_count ?></strong> course(s).
                        Changes will affect all associated course schedules.
                    </div>
                    
                    <div class="table-responsive mt-3">
                        <table class="table table-bordered table-sm">
                            <thead>
                                <tr>
                                    <th>Course Name</th>
                                    <th>Code</th>
                                    <th>Credits</th>
                                    <th>Duration</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($courses as $course): ?>
                                    <tr>
                                        <td><?= $course->name ?></td>
                                        <td><?= $course->code ?></td>
                                        <td><?= $course->credits ?> SKS</td>
                                        <td>
                                            <?php 
                                            $totalMinutes = $course->credits * $credit->minutes_per_credit;
                                            $hours = floor($totalMinutes / 60);
                                            $minutes = $totalMinutes % 60;
                                            
                                            $timeString = '';
                                            if ($hours > 0) {
                                                $timeString .= $hours . ' hour' . ($hours > 1 ? 's' : '');
                                            }
                                            if ($minutes > 0) {
                                                if ($hours > 0) $timeString .= ' and ';
                                                $timeString .= $minutes . ' minute' . ($minutes > 1 ? 's' : '');
                                            }
                                            
                                            echo $timeString . ' (' . $totalMinutes . ' minutes)';
                                            ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle mr-1"></i>
                        This credit definition is not currently used by any courses.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        // Initialize select2 for better dropdowns
        if ($.fn.select2) {
            $('#program_id').select2({
                theme: 'bootstrap4',
                width: '100%'
            });
        }

        // Calculate total time
        function calculateTotal() {
            var creditHours = parseInt($('#credit_hours').val()) || 0;
            var minutesPerCredit = parseInt($('#minutes_per_credit').val()) || 0;
            var totalMinutes = creditHours * minutesPerCredit;
            
            var hours = Math.floor(totalMinutes / 60);
            var minutes = totalMinutes % 60;
            
            var timeString = '';
            if (hours > 0) {
                timeString += hours + ' hour' + (hours > 1 ? 's' : '');
            }
            if (minutes > 0) {
                if (hours > 0) timeString += ' and ';
                timeString += minutes + ' minute' + (minutes > 1 ? 's' : '');
            }
            if (totalMinutes === 0) {
                timeString = '0 minutes';
            }
            
            $('#totalTime').text(timeString + ' (' + totalMinutes + ' total minutes)');
        }

        // Recalculate on input change
        $('#credit_hours, #minutes_per_credit').on('input', calculateTotal);
        
        // Initial calculation
        calculateTotal();
    });
</script>