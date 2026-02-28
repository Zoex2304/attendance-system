<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Create Course</h1>
        <a href="<?= base_url('admin/courses') ?>" class="d-none d-sm-inline-block btn btn-secondary shadow-sm">
            <i class="fas fa-arrow-left fa-sm text-white-50"></i> Back to Courses
        </a>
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

            <form action="<?= base_url('admin/courses/create') ?>" method="POST">
                <!-- Program Selection -->
                <div class="form-group">
                    <label for="program_id">Program *</label>
                    <select class="form-control" id="program_id" name="program_id" required>
                        <option value="">-- Select Program --</option>
                        <?php foreach ($program_options as $id => $name): ?>
                            <option value="<?= $id ?>" <?= set_select('program_id', $id) ?>><?= $name ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="form-text text-muted">Select the program this course belongs to</small>
                </div>

                <!-- Course Details -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="name">Course Name *</label>
                        <input type="text" class="form-control" id="name" name="name" value="<?= set_value('name') ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="code">Course Code *</label>
                        <input type="text" class="form-control" id="code" name="code" value="<?= set_value('code') ?>" required>
                        <small class="form-text text-muted">Example: IS101, CS202 (must be unique)</small>
                    </div>
                </div>

                <!-- Credit Information -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="credits">Credits *</label>
                        <input type="number" class="form-control" id="credits" name="credits" value="<?= set_value('credits', 3) ?>" min="1" max="12" required>
                    </div>
                   
                    <div class="col-md-6 mb-3">
                        <label for="credit_definition_id">Credit Definition</label>
                        <select class="form-control" id="credit_definition_id" name="credit_definition_id">
                            <option value="">-- Select Credit Definition --</option>
                            <?php foreach ($credit_definition_options as $id => $name): ?>
                                <?php 
                                // Cari data detail untuk option ini
                                $detail_data = null;
                                foreach ($credit_definition_data as $data) {
                                    if ($data->id == $id) {
                                        $detail_data = $data;
                                        break;
                                    }
                                }
                                ?>
                                <option value="<?= $id ?>" 
                                        <?php if ($detail_data): ?>
                                        data-credit-hours="<?= $detail_data->credit_hours ?>" 
                                        data-minutes-per-credit="<?= $detail_data->minutes_per_credit ?>"
                                        <?php endif; ?>
                                        <?= set_select('credit_definition_id', $id) ?>>
                                    <?= $name ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Select how credits are calculated for this course</small>
                    </div>
                </div>

                <!-- Description -->
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="4"><?= set_value('description') ?></textarea>
                </div>

                <!-- Status -->
                <div class="form-group">
                    <div class="custom-control custom-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" <?= set_checkbox('is_active', '1', set_value('is_active', '1') == '1') ?>>
                        <label class="custom-control-label" for="is_active">Active</label>
                    </div>
                </div>

                <!-- Credit Hours Information Card -->
                <div class="card bg-light mb-4">
                    <div class="card-body">
                        <h6 class="font-weight-bold">Credit Hours Information</h6>
                        <div id="credit-hours-info">
                            <p class="text-muted">Please select credit definition and enter credits to see calculation.</p>
                        </div>
                    </div>
                </div>

                <!-- Next Steps Option -->
                <div class="form-group">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="add_schedules" name="add_schedules" value="1" <?= set_checkbox('add_schedules', '1') ?>>
                        <label class="custom-control-label" for="add_schedules">
                            Add schedules after creating course
                        </label>
                    </div>
                </div>

                <!-- Submit Buttons -->
                <div class="text-right">
                    <button type="reset" class="btn btn-secondary">Reset</button>
                    <button type="submit" class="btn btn-primary">Save Course</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Initialize select2 for better dropdowns
    if ($.fn.select2) {
        $('#program_id, #credit_definition_id').select2({
            theme: 'bootstrap4',
            width: '100%'
        });
    }

    // Update credit hours info when definition or credits change
    $('#credit_definition_id, #credits').on('change', function() {
        updateCreditHoursInfo();
    });

    function updateCreditHoursInfo() {
        const creditsInput = $('#credits').val();
        const definitionSelect = $('#credit_definition_id option:selected');

        if (!creditsInput || !definitionSelect.val()) {
            $('#credit-hours-info').html('<p class="text-muted">Please select credit definition and enter credits to see calculation.</p>');
            return;
        }

        const credits = parseInt(creditsInput);
        const creditHours = parseFloat(definitionSelect.data('credit-hours')) || 0;
        const minutesPerCredit = parseInt(definitionSelect.data('minutes-per-credit')) || 50;

        if (!creditHours || !minutesPerCredit) {
            $('#credit-hours-info').html('<p class="text-muted">Credit definition data not available.</p>');
            return;
        }

        // Calculate total minutes
        const totalMinutes = credits * minutesPerCredit;
        const hours = Math.floor(totalMinutes / 60);
        const minutes = totalMinutes % 60;

        // Calculate sessions per week (16-week semester)
        const totalHoursPerSemester = totalMinutes / 60;
        const sessionsPerWeek = (totalHoursPerSemester / 16).toFixed(1);

        // Calculate session lengths
        const singleSessionMinutes = totalMinutes / 16;
        const singleSessionHours = Math.floor(singleSessionMinutes / 60);
        const singleSessionMins = Math.round(singleSessionMinutes % 60);

        const twoSessionsMinutes = totalMinutes / 32;
        const twoSessionsHours = Math.floor(twoSessionsMinutes / 60);
        const twoSessionsMins = Math.round(twoSessionsMinutes % 60);

        // Display calculation
        let html = `
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Total Hours:</strong> ${hours}h ${minutes}m (${totalMinutes} minutes)</p>
                    <p><strong>Hours per Week:</strong> ${sessionsPerWeek} hours</p>
                </div>
                <div class="col-md-6">
                    <p><strong>1 Session per Week:</strong> ${singleSessionHours}h ${singleSessionMins}m</p>
                    <p><strong>2 Sessions per Week:</strong> ${twoSessionsHours}h ${twoSessionsMins}m</p>
                </div>
            </div>
        `;

        $('#credit-hours-info').html(html);
    }

    // Initialize calculation if values already exist
    updateCreditHoursInfo();
});
</script>