<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Create Room</h1>
        <a href="<?= base_url('admin/rooms') ?>" class="d-none d-sm-inline-block btn btn-secondary shadow-sm">
            <i class="fas fa-arrow-left fa-sm text-white-50"></i> Back to Rooms
        </a>
    </div>

    <!-- Room Form Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Room Information</h6>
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

            <?php if ($this->session->flashdata('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= $this->session->flashdata('error') ?>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            <?php endif; ?>

            <form action="<?= base_url('admin/rooms/create') ?>" method="POST">
                <!-- Building Selection -->
                <div class="form-group">
                    <label for="building_id">Building *</label>
                    <select class="form-control" id="building_id" name="building_id" required>
                        <option value="">-- Select Building --</option>
                        <?php foreach ($building_options as $id => $name): ?>
                            <option value="<?= $id ?>" <?= (isset($building_id) && $building_id == $id) || set_select('building_id', $id) ? 'selected' : '' ?>><?= $name ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="form-text text-muted">Select the building where this room is located</small>
                </div>

                <!-- Room Details -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="room_number">Room Number *</label>
                        <input type="text" class="form-control" id="room_number" name="room_number" value="<?= set_value('room_number') ?>" required>
                        <small class="form-text text-muted">Room identifier (e.g., 101, A-201, Lab-3)</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="name">Room Name *</label>
                        <input type="text" class="form-control" id="name" name="name" value="<?= set_value('name') ?>" required>
                        <small class="form-text text-muted">Descriptive name (e.g., Computer Lab, Lecture Hall)</small>
                    </div>
                </div>

                <!-- Additional Details -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="capacity">Capacity</label>
                        <input type="number" class="form-control" id="capacity" name="capacity" value="<?= set_value('capacity') ?>" min="1" max="1000">
                        <small class="form-text text-muted">Maximum number of people</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="room_type">Room Type</label>
                        <select class="form-control" id="room_type" name="room_type">
                            <option value="classroom" <?= set_select('room_type', 'classroom', true) ?>>Classroom</option>
                            <option value="lab" <?= set_select('room_type', 'lab') ?>>Laboratory</option>
                            <option value="lecture_hall" <?= set_select('room_type', 'lecture_hall') ?>>Lecture Hall</option>
                            <option value="office" <?= set_select('room_type', 'office') ?>>Office</option>
                            <option value="other" <?= set_select('room_type', 'other') ?>>Other</option>
                        </select>
                    </div>
                </div>

                <!-- Notes -->
                <div class="form-group">
                    <label for="notes">Notes</label>
                    <textarea class="form-control" id="notes" name="notes" rows="3"><?= set_value('notes') ?></textarea>
                    <small class="form-text text-muted">Optional notes about this room</small>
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

                <!-- Submit Buttons -->
                <div class="text-right">
                    <button type="reset" class="btn btn-secondary">Reset</button>
                    <button type="submit" class="btn btn-primary">Save Room</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        // Initialize select2 for better dropdowns
        if ($.fn.select2) {
            $('#building_id, #room_type').select2({
                theme: 'bootstrap4',
                width: '100%'
            });
        }

        // Check room number availability when building and room number change
        $('#room_number, #building_id').on('change', function() {
            const roomNumber = $('#room_number').val();
            const buildingId = $('#building_id').val();
            
            if (roomNumber && buildingId) {
                $.ajax({
                    url: '<?= base_url('admin/rooms/check_room_number') ?>',
                    type: 'POST',
                    data: {
                        room_number: roomNumber,
                        building_id: buildingId
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.status === 'error') {
                            $('#room_number').addClass('is-invalid');
                            if (!$('#room_number_error').length) {
                                $('#room_number').after('<div id="room_number_error" class="invalid-feedback">' + response.message + '</div>');
                            } else {
                                $('#room_number_error').text(response.message);
                            }
                        } else {
                            $('#room_number').removeClass('is-invalid');
                            $('#room_number_error').remove();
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