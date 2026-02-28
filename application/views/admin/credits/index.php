<!-- 
Views/admin/credits/index.php
Credit Hour Definitions List
-->
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Credit Hour Definitions</h1>
        <a href="<?= base_url('admin/credits/create') ?>" class="d-none d-sm-inline-block btn btn-primary shadow-sm">
            <i class="fas fa-plus fa-sm text-white-50"></i> Add New Definition
        </a>
    </div>

    <!-- Credit Definitions Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Credit Hour Definitions List</h6>
        </div>
        <div class="card-body">
            <?php if (empty($credits)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-clock fa-3x text-gray-300 mb-3"></i>
                    <p class="lead mb-0">No credit hour definitions found.</p>
                    <p>Add a new definition to get started.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered" id="creditsTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Program</th>
                                <th>Name</th>
                                <th>Credit Hours</th>
                                <th>Minutes Per Credit</th>
                                <th>Total Minutes</th>
                                <th>Description</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($credits as $credit): ?>
                                <tr>
                                    <td><?= $credit->program_name ?> (<?= $credit->program_code ?>)</td>
                                    <td><?= $credit->name ?></td>
                                    <td><?= $credit->credit_hours ?></td>
                                    <td><?= $credit->minutes_per_credit ?></td>
                                    <td><strong><?= $credit->credit_hours * $credit->minutes_per_credit ?></strong> minutes</td>
                                    <td><?= !empty($credit->description) ? $credit->description : '<em>No description</em>' ?></td>
                                    <td>
                                        <a href="<?= base_url('admin/credits/edit/' . $credit->id) ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a href="<?= base_url('admin/credits/delete/' . $credit->id) ?>" class="btn btn-sm btn-danger" 
                                           onclick="return confirm('Are you sure you want to delete this credit definition?');">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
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
    $('#creditsTable').DataTable({
        "order": [[ 0, "asc" ]],
        "columnDefs": [
            { "orderable": false, "targets": [6] }
        ]
    });
});
</script>