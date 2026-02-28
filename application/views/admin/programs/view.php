<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Program Details</h1>
        <div>
            <a href="<?= base_url('admin/programs/edit/' . $program->id) ?>" class="d-none d-sm-inline-block btn btn-primary shadow-sm mr-2">
                <i class="fas fa-edit fa-sm text-white-50"></i> Edit Program
            </a>
            <a href="<?= base_url('admin/programs') ?>" class="d-none d-sm-inline-block btn btn-secondary shadow-sm">
                <i class="fas fa-arrow-left fa-sm text-white-50"></i> Back to Programs
            </a>
        </div>
    </div>

    <!-- Program Info Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Program Information</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <h5 class="font-weight-bold">Program Name</h5>
                    <p class="lead"><?= $program->name ?></p>
                    
                    <h5 class="font-weight-bold">Program Code</h5>
                    <p><?= $program->code ?></p>
                </div>
                <div class="col-md-6">
                    <h5 class="font-weight-bold">Status</h5>
                    <p>
                        <span class="badge badge-<?= $program->is_active ? 'success' : 'secondary' ?> p-2">
                            <?= $program->is_active ? 'Active' : 'Inactive' ?>
                        </span>
                    </p>
                    
                    <h5 class="font-weight-bold">Created</h5>
                    <p><?= date('d M Y, H:i', strtotime($program->created_at)) ?></p>
                </div>
            </div>

            <?php if (!empty($program->description)): ?>
                <div class="mt-3">
                    <h5 class="font-weight-bold">Description</h5>
                    <p><?= nl2br(htmlspecialchars($program->description)) ?></p>
                </div>
            <?php endif; ?>

            <div class="mt-4">
                <div class="row">
                    <div class="col-md-6">
                        <a href="<?= base_url('admin/programs/edit/' . $program->id) ?>" class="btn btn-primary">
                            <i class="fas fa-edit mr-1"></i> Edit Program
                        </a>
                    </div>
                    <div class="col-md-6 text-right">
                        <?php if (count($courses) == 0): ?>
                            <button type="button" class="btn btn-danger" data-toggle="modal" data-target="#deleteProgramModal">
                                <i class="fas fa-trash mr-1"></i> Delete Program
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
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
                                <th>Courses Using This Definition</th>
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
                                        <?php 
                                        // Count courses using this definition
                                        $this->db->where('credit_definition_id', $definition->id);
                                        $count = $this->db->count_all_results('courses');
                                        echo $count;
                                        ?>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="<?= base_url('admin/credits/view/' . $definition->id) ?>" class="btn btn-sm btn-info" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="<?= base_url('admin/credits/edit/' . $definition->id) ?>" class="btn btn-sm btn-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php if ($count == 0): ?>
                                                <a href="<?= base_url('admin/credits/delete/' . $definition->id) ?>" class="btn btn-sm btn-danger" title="Delete" 
                                                   onclick="return confirm('Are you sure you want to delete this credit definition?');">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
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
                    <table class="table table-bordered" id="coursesTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Name</th>
                                <th>Credits</th>
                                <th>Credit Definition</th>
                                <th>Schedules</th>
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
                                        <?php 
                                        // Count schedules for this course
                                        $this->db->where('course_id', $course->id);
                                        $schedules_count = $this->db->count_all_results('course_schedules');
                                        ?>
                                        <span class="badge badge-info"><?= $schedules_count ?></span>
                                        <?php if ($schedules_count > 0): ?>
                                            <a href="<?= base_url('admin/schedules?course_id=' . $course->id) ?>" class="small">View</a>
                                        <?php else: ?>
                                            <a href="<?= base_url('admin/schedules/create_for_course/' . $course->id) ?>" class="small">Add Schedule</a>
                                        <?php endif; ?>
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

    <!-- Delete Program Modal -->
    <?php if (count($courses) == 0): ?>
        <div class="modal fade" id="deleteProgramModal" tabindex="-1" role="dialog" aria-labelledby="deleteProgramModalLabel" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="deleteProgramModalLabel">Confirm Deletion</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p>Are you sure you want to delete this program?</p>
                        <p><strong>Warning:</strong> This will also delete all associated credit definitions.</p>
                        <p>
                            <strong>Program:</strong> <?= $program->name ?><br>
                            <strong>Code:</strong> <?= $program->code ?>
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <a href="<?= base_url('admin/programs/delete/' . $program->id) ?>" class="btn btn-danger">Delete Program</a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
    $(document).ready(function() {
        // Initialize DataTable
        if ($.fn.DataTable) {
            $('#coursesTable').DataTable({
                "paging": false,
                "ordering": true,
                "info": false,
                "searching": false
            });
        }
    });
</script>