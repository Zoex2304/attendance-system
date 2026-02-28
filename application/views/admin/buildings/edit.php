<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Edit Building</h1>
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

            <form action="<?= base_url('admin/buildings/edit/' . $building->id) ?>" method="POST">
                <!-- Building Details -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="name">Building Name *</label>
                        <input type="text" class="form-control" id="name" name="name" value="<?= set_value('name', $building->name) ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="code">Building Code *</label>
                        <input type="text" class="form-control" id="code" name="code" value="<?= set_value('code', $building->code) ?>" required>
                        <small class="form-text text-muted">Short code or abbreviation (must be unique)</small>
                    </div>
                </div>

                <!-- Address -->
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea class="form-control" id="address" name="address" rows="3"><?= set_value('address', $building->address) ?></textarea>
                </div>

                <!-- Status -->
                <div class="form-group">
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" <?= set_checkbox('is_active', '1', $building->is_active) ?>>
                        <label class="custom-control-label" for="is_active">Active</label>
                    </div>
                </div>

                <!-- Submit Buttons -->
                <div class="text-right">
                    <button type="reset" class="btn btn-secondary">Reset</button>
                    <button type="submit" class="btn btn-primary">Update Building</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Rooms Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Rooms in this Building</h6>
            <a href="<?= base_url('admin/rooms/create?building_id=' . $building->id) ?>" class="btn btn-sm btn-primary">
                <i class="fas fa-plus fa-sm"></i> Add Room
            </a>
        </div>
        <div class="card-body">
            <?php if (empty($rooms)): ?>
                <div class="alert alert-info">
                    No rooms found for this building.
                    <a href="<?= base_url('admin/rooms/create?building_id=' . $building->id) ?>">Add rooms</a> to this building.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Room Number</th>
                                <th>Name</th>
                                <th>Type</th>
                                <th>Capacity</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rooms as $room): ?>
                                <tr>
                                    <td class="font-weight-bold"><?= $room->room_number ?></td>
                                    <td><?= $room->name ?></td>
                                    <td><?= ucfirst(str_replace('_', ' ', $room->room_type)) ?></td>
                                    <td><?= $room->capacity ? $room->capacity : '-' ?></td>
                                    <td>
                                        <span class="badge badge-<?= $room->is_active ? 'success' : 'secondary' ?>">
                                            <?= $room->is_active ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="<?= base_url('admin/rooms/view/' . $room->id) ?>" class="btn btn-sm btn-info" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="<?= base_url('admin/rooms/edit/' . $room->id) ?>" class="btn btn-sm btn-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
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

<script>
    $(document).ready(function() {
        // Check building code availability when it changes
        $('#code').on('change', function() {
            const code = $(this).val();
            const buildingId = <?= $building->id ?>;

            if (code) {
                $.ajax({
                    url: '<?= base_url('admin/buildings/check_code') ?>',
                    type: 'POST',
                    data: {
                        code: code,
                        building_id: buildingId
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
    });
</script>