<!-- 
Views/admin/credits/create.php
Create Credit Hour Definition
-->
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Add Credit Hour Definition</h1>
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

            <form action="<?= base_url('admin/credits/create') ?>" method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="program_id">Program *</label>
                        <select class="form-control" id="program_id" name="program_id" required>
                            <?php foreach ($program_options as $id => $name): ?>
                                <option value="<?= $id ?>" <?= set_select('program_id', $id) ?>><?= $name ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Select the program this credit definition belongs to</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="name">Definition Name *</label>
                        <input type="text" class="form-control" id="name" name="name" value="<?= set_value('name') ?>" required>
                        <small class="form-text text-muted">Enter a name for this credit definition (e.g., "Theory", "Lab", "Seminar")</small>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="credit_hours">Credit Hours *</label>
                        <input type="number" class="form-control" id="credit_hours" name="credit_hours" value="<?= set_value('credit_hours', 3) ?>" min="1" max="10" required>
                        <small class="form-text text-muted">Number of credit hours (SKS)</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="minutes_per_credit">Minutes Per Credit *</label>
                        <input type="number" class="form-control" id="minutes_per_credit" name="minutes_per_credit" value="<?= set_value('minutes_per_credit', 50) ?>" min="30" max="120" required>
                        <small class="form-text text-muted">Minutes per credit hour (typically 50 minutes)</small>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12 mb-3">
                        <label for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?= set_value('description') ?></textarea>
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
                    <button type="submit" class="btn btn-primary">Save Definition</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Credit Definition Examples Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Common Credit Hour Examples</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <div class="card h-100">
                        <div class="card-header bg-primary text-white">
                            Theory Course
                        </div>
                        <div class="card-body">
                            <ul class="mb-0">
                                <li><strong>Credit Hours:</strong> 3 SKS</li>
                                <li><strong>Minutes Per Credit:</strong> 50 minutes</li>
                                <li><strong>Total Duration:</strong> 150 minutes (2h 30m)</li>
                                <li><strong>Example Courses:</strong> Mathematics, Programming Theory, Ethics</li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="card h-100">
                        <div class="card-header bg-success text-white">
                            Laboratory
                        </div>
                        <div class="card-body">
                            <ul class="mb-0">
                                <li><strong>Credit Hours:</strong> 1 SKS</li>
                                <li><strong>Minutes Per Credit:</strong> 100 minutes</li>
                                <li><strong>Total Duration:</strong> 100 minutes (1h 40m)</li>
                                <li><strong>Example Courses:</strong> Physics Lab, Chemistry Lab, Computer Lab</li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="card h-100">
                        <div class="card-header bg-info text-white">
                            Seminar/Workshop
                        </div>
                        <div class="card-body">
                            <ul class="mb-0">
                                <li><strong>Credit Hours:</strong> 2 SKS</li>
                                <li><strong>Minutes Per Credit:</strong> 60 minutes</li>
                                <li><strong>Total Duration:</strong> 120 minutes (2h)</li>
                                <li><strong>Example Courses:</strong> Research Seminar, Workshop, Final Project</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <div class="alert alert-info mt-3 mb-0">
                <i class="fas fa-info-circle mr-2"></i>
                Credit hour definitions help standardize the time allocation for different types of courses. These examples represent common patterns, but you can create custom definitions based on your institution's policies.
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

        // Quick fill buttons
        $('.example-card').on('click', function() {
            const type = $(this).data('type');
            
            if (type === 'theory') {
                $('#credit_hours').val(3);
                $('#minutes_per_credit').val(50);
                $('#name').val('Theory');
            } else if (type === 'lab') {
                $('#credit_hours').val(1);
                $('#minutes_per_credit').val(100);
                $('#name').val('Laboratory');
            } else if (type === 'seminar') {
                $('#credit_hours').val(2);
                $('#minutes_per_credit').val(60);
                $('#name').val('Seminar');
            }
            
            calculateTotal();
        });
    });
</script>