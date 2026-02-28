<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Create Program</h1>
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

            <form action="<?= base_url('admin/programs/create') ?>" method="POST">
                <!-- Program Details -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="name">Program Name *</label>
                        <input type="text" class="form-control" id="name" name="name" value="<?= set_value('name') ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="code">Program Code *</label>
                        <input type="text" class="form-control" id="code" name="code" value="<?= set_value('code') ?>" required>
                        <small class="form-text text-muted">Example: IS, CS, SE (must be unique)</small>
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
                        <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" <?= set_checkbox('is_active', '1', true) ?>>
                        <label class="custom-control-label" for="is_active">Active</label>
                    </div>
                </div>

                <!-- Next Steps Option -->
                <div class="form-group">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="add_credit_definitions" name="add_credit_definitions" value="1" <?= set_checkbox('add_credit_definitions', '1') ?>>
                        <label class="custom-control-label" for="add_credit_definitions">
                            Add credit definitions after creating program
                        </label>
                    </div>
                </div>

                <!-- Submit Buttons -->
                <div class="text-right">
                    <button type="reset" class="btn btn-secondary">Reset</button>
                    <button type="submit" class="btn btn-primary">Save Program</button>
                </div>
            </form>
        </div>
    </div>
</div>