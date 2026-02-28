<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\admin\courses\edit.php -->
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Edit Course</h1>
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

            <form action="<?= base_url('admin/courses/edit/' . $course->id) ?>" method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="name">Course Name *</label>
                        <input type="text" class="form-control" id="name" name="name" value="<?= set_value('name', $course->name) ?>" required>
                        <small class="form-text text-muted">Enter the full name of the course</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="code">Course Code *</label>
                        <input type="text" class="form-control" id="code" name="code" value="<?= set_value('code', $course->code) ?>" required>
                        <small class="form-text text-muted">Enter the course code (e.g., CS101)</small>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="program_id">Program *</label>
                        <select class="form-control" id="program_id" name="program_id" required>
                            <?php foreach ($program_options as $id => $name): ?>
                                <option value="<?= $id ?>" <?= set_select('program_id', $id, ($id == $course->program_id)) ?>><?= $name ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Select the program this course belongs to</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="credits">Credits</label>
                        <input type="number" class="form-control" id="credits" name="credits" value="<?= set_value('credits', $course->credits) ?>" min="1" max="10">
                        <small class="form-text text-muted">Number of credits for this course</small>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="description">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="5"><?= set_value('description', $course->description) ?></textarea>
                    <small class="form-text text-muted">Enter a description of the course (optional)</small>
                </div>

                <div class="custom-control custom-switch mb-4">
                    <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" <?= set_checkbox('is_active', '1', $course->is_active) ?>>
                    <label class="custom-control-label" for="is_active">Active</label>
                    <small class="form-text text-muted">Inactive courses won't be available for attendance sessions</small>
                </div>

                <div class="text-right">
                    <button type="reset" class="btn btn-secondary">Reset</button>
                    <button type="submit" class="btn btn-primary">Update Course</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Course Statistics Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Course Statistics</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <div class="card bg-primary text-white shadow">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Total Sessions</div>
                            <div class="h5 mb-0 font-weight-bold"><?= $stats->total_sessions ?? 0 ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="card bg-success text-white shadow">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Active Sessions</div>
                            <div class="h5 mb-0 font-weight-bold"><?= $stats->active_sessions ?? 0 ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="card bg-info text-white shadow">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Teacher Assignments</div>
                            <div class="h5 mb-0 font-weight-bold"><?= $stats->teacher_assignments ?? 0 ?></div>
                        </div>
                    </div>
                </div>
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
    });
</script>