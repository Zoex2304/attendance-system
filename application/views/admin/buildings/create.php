<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Create Building</h1>
        <a href="<?= base_url('admin/buildings') ?>" class="d-none d-sm-inline-block btn btn-secondary shadow-sm">
            <i class="fas fa-arrow-left fa-sm text-white-50"></i> Back to Buildings
        </a>
    </div>

    <!-- Building Form Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Building Information</h6>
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

            <form action="<?= base_url('admin/buildings/create') ?>" method="POST">
                <!-- Building Details -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="name">Building Name *</label>
                        <input type="text" class="form-control" id="name" name="name" value="<?= set_value('name') ?>" required>
                        <small class="form-text text-muted">Full name of the building</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="code">Building Code *</label>
                        <input type="text" class="form-control" id="code" name="code" value="<?= set_value('code') ?>" required>
                        <small class="form-text text-muted">Short code or abbreviation (must be unique)</small>
                    </div>
                </div>

                <!-- Address -->
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea class="form-control" id="address" name="address" rows="3"><?= set_value('address') ?></textarea>
                    <small class="form-text text-muted">Building location</small>
                </div>

                <!-- Status -->
                <div class="form-group">
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" <?= set_checkbox('is_active', '1', true) ?>>
                        <label class="custom-control-label" for="is_active">Active</label>
                    </div>
                    <!-- Hidden field for is_active when unchecked -->
                    <input type="hidden" name="is_active_unchecked" id="is_active_unchecked" value="0">
                </div>

                <!-- Next Steps Option -->
                <div class="form-group">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="add_rooms" name="add_rooms" value="1" <?= set_checkbox('add_rooms', '1') ?>>
                        <label class="custom-control-label" for="add_rooms">
                            Add rooms after creating building
                        </label>
                        <small class="form-text text-muted">If checked, you'll be redirected to room creation page after the building is created</small>
                    </div>
                </div>

                <!-- Submit Buttons -->
                <div class="text-right">
                    <button type="reset" class="btn btn-secondary">Reset</button>
                    <button type="submit" class="btn btn-primary">Save Building</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        // Check building code availability when it changes
        $('#code').on('change', function() {
            const code = $(this).val();

            if (code) {
                $.ajax({
                    url: '<?= base_url('admin/buildings/check_code') ?>',
                    type: 'POST',
                    data: {
                        code: code
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.status === 'error') {
                            $('#code').addClass('is-invalid');
                            if (!$('#code_error').length) {
                                $('#code').after('<div id="code_error" class="invalid-feedback">' + response.message + '</div>');
                            } else {
                                $('#code_error').text(response.message);
                            }
                        } else {
                            $('#code').removeClass('is-invalid');
                            $('#code_error').remove();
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