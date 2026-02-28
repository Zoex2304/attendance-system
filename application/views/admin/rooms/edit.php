<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Edit Room</h1>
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

            <form action="<?= base_url('admin/rooms/edit/' . $room->id) ?>" method="POST">
                <!-- Building Selection -->
                <div class="form-group">
                    <label for="building_id">Building *</label>
                    <select class="form-control" id="building_id" name="building_id" required>
                        <option value="">-- Select Building --</option>
                        <?php foreach ($building_options as $id => $name): ?>
                            <option value="<?= $id ?>" <?= set_select('building_id', $id, ($room->building_id == $id)) ?>><?= $name ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Room Details -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="room_number">Room Number *</label>
                        <input type="text" class="form-control" id="room_number" name="room_number" value="<?= set_value('room_number', $room->room_number) ?>" required>
                        <small class="form-text text-muted">Room identifier (must be unique within a building)</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="name">Room Name *</label>
                        <input type="text" class="form-control" id="name" name="name" value="<?= set_value('name', $room->name) ?>" required>
                    </div>
                </div>

                <!-- Additional Details -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="capacity">Capacity</label>
                        <input type="number" class="form-control" id="capacity" name="capacity" value="<?= set_value('capacity', $room->capacity) ?>" min="1" max="1000">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="room_type">Room Type</label>
                        <select class="form-control" id="room_type" name="room_type">
                            <option value="classroom" <?= set_select('room_type', 'classroom', ($room->room_type == 'classroom')) ?>>Classroom</option>
                            <option value="lab" <?= set_select('room_type', 'lab', ($room->room_type == 'lab')) ?>>Laboratory</option>
                            <option value="lecture_hall" <?= set_select('room_type', 'lecture_hall', ($room->room_type == 'lecture_hall')) ?>>Lecture Hall</option>
                            <option value="office" <?= set_select('room_type', 'office', ($room->room_type == 'office')) ?>>Office</option>
                            <option value="other" <?= set_select('room_type', 'other', ($room->room_type == 'other')) ?>>Other</option>
                        </select>
                    </div>
                </div>

                <!-- Notes -->
                <div class="form-group">
                    <label for="notes">Notes</label>
                    <textarea class="form-control" id="notes" name="notes" rows="3"><?= set_value('notes', $room->notes) ?></textarea>
                    <small class="form-text text-muted">Optional notes about this room</small>
                </div>

                <!-- Status -->
                <div class="form-group">
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" <?= set_checkbox('is_active', '1', $room->is_active) ?>>
                        <label class="custom-control-label" for="is_active">Active</label>
                    </div>
                    <!-- Hidden field for is_active when unchecked -->
                    <input type="hidden" name="is_active_unchecked" id="is_active_unchecked" value="0">
                </div>

                <!-- Submit Buttons -->
                <div class="text-right">
                    <button type="reset" class="btn btn-secondary">Reset</button>
                    <button type="submit" class="btn btn-primary">Update Room</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Schedules Card -->
    <?php if (!empty($schedules)): ?>
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Schedules Using This Room</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Teacher</th>
                            <th>Day & Time</th>
                            <th>Academic Period</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($schedules as $schedule): ?>
                            <tr>
                                <td>
                                    <div class="font-weight-bold"><?= $schedule->course_name ?></div>
                                    <div class="small text-muted"><?= $schedule->course_code ?></div>
                                </td>
                                <td><?= $schedule->teacher_name ?></td>
                                <td>
                                    <?= ucfirst($schedule->day_of_week) ?><br>
                                    <?= date('H:i', strtotime($schedule->start_time)) ?> - 
                                    <?= date('H:i', strtotime($schedule->end_time)) ?>
                                </td>
                                <td>
                                    <?= $schedule->academic_year ?><br>
                                    <span class="small text-muted">
                                        <?= $schedule->semester == '1' ? 'First' : ($schedule->semester == '2' ? 'Second' : 'Summer') ?> Semester
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-<?= $schedule->is_active ? 'success' : 'secondary' ?>">
                                        <?= $schedule->is_active ? 'Active' : 'Inactive' ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="<?= base_url('admin/schedules/view/' . $schedule->id) ?>" class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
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

        // Check room number availability when room number changes
        $('#room_number, #building_id').on('change', function() {
            const roomNumber = $('#room_number').val();
            const buildingId = $('#building_id').val();
            const roomId = <?= $room->id ?>;
            
            if (roomNumber && buildingId) {
                $.ajax({
                    url: '<?= base_url('admin/rooms/check_room_number') ?>',
                    type: 'POST',
                    data: {
                        room_number: roomNumber,
                        building_id: buildingId,
                        room_id: roomId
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