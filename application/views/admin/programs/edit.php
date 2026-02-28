<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Edit Program</h1>
        <a href="<?= base_url('admin/programs') ?>" class="d-none d-sm-inline-block btn btn-secondary shadow-sm">
            <i class="fas fa-arrow-left fa-sm text-white-50"></i> Back to Programs
        </a>
    </div>

    <!-- Program Form Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Program Information</h6>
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

            <form action="<?= base_url('admin/programs/edit/' . $program->id) ?>" method="POST">
                <!-- Program Details -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="name">Program Name *</label>
                        <input type="text" class="form-control" id="name" name="name" value="<?= set_value('name', $program->name) ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="code">Program Code *</label>
                        <input type="text" class="form-control" id="code" name="code" value="<?= set_value('code', $program->code) ?>" required>
                        <small class="form-text text-muted">Example: IS, CS, SE (must be unique)</small>
                    </div>
                </div>

                <!-- Description -->
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="4"><?= set_value('description', $program->description) ?></textarea>
                </div>

                <!-- Status -->
                <div class="form-group">
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" <?= set_checkbox('is_active', '1', $program->is_active) ?>>
                        <label class="custom-control-label" for="is_active">Active</label>
                    </div>
                </div>

                <!-- Submit Buttons -->
                <div class="text-right">
                    <button type="reset" class="btn btn-secondary">Reset</button>
                    <button type="submit" class="btn btn-primary">Update Program</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Credit Definitions Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Credit Definitions</h6>
            <a href="<?= base_url('admin/credits/create_for_program/' . $program->id) ?>" class="btn btn-sm btn-primary">
                <i class="fas fa-plus fa-sm"></i> Add Credit Definition
            </a>
        </div>
        <div class="card-body">
            <?php if (empty($credit_definitions)): ?>
                <div class="alert alert-info">
                    No credit definitions found for this program.
                    <a href="<?= base_url('admin/credits/create_for_program/' . $program->id) ?>">Add credit definitions</a> to specify how credits work in this program.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Credit Hours</th>
                                <th>Minutes per Credit</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($credit_definitions as $definition): ?>
                                <tr>
                                    <td><?= $definition->name ?></td>
                                    <td><?= $definition->credit_hours ?></td>
                                    <td><?= $definition->minutes_per_credit ?></td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="<?= base_url('admin/credits/edit/' . $definition->id) ?>" class="btn btn-sm btn-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="<?= base_url('admin/credits/delete/' . $definition->id) ?>" class="btn btn-sm btn-danger" title="Delete"
                                                onclick="return confirm('Are you sure you want to delete this credit definition?');">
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

    <!-- Courses Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Courses</h6>
            <a href="<?= base_url('admin/courses/create?program_id=' . $program->id) ?>" class="btn btn-sm btn-primary">
                <i class="fas fa-plus fa-sm"></i> Add Course
            </a>
        </div>
        <div class="card-body">
            <?php if (empty($courses)): ?>
                <div class="alert alert-info">
                    No courses found for this program.
                    <a href="<?= base_url('admin/courses/create?program_id=' . $program->id) ?>">Add courses</a> to this program.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Name</th>
                                <th>Credits</th>
                                <th>Credit Definition</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($courses as $course): ?>
                                <tr>
                                    <td><?= $course->code ?></td>
                                    <td><?= $course->name ?></td>
                                    <td><?= $course->credits ?></td>
                                    <td>
                                        <?php
                                        if (isset($course->credit_definition)) {
                                            echo $course->credit_definition->name;
                                        } else {
                                            echo '<span class="text-muted">Not set</span>';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= $course->is_active ? 'success' : 'secondary' ?>">
                                            <?= $course->is_active ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="<?= base_url('admin/courses/view/' . $course->id) ?>" class="btn btn-sm btn-info" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="<?= base_url('admin/courses/edit/' . $course->id) ?>" class="btn btn-sm btn-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="<?= base_url('admin/schedules/create_for_course/' . $course->id) ?>" class="btn btn-sm btn-success" title="Add Schedule">
                                                <i class="fas fa-calendar-plus"></i>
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
</div>