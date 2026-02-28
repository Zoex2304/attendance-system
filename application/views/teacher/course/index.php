<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\teacher\course\index.php -->
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-6">
            <h1 class="h3 mb-0 text-gray-800">My Courses</h1>
            <p class="mb-0">Manage your assigned courses and attendance sessions</p>
        </div>
        <div class="col-md-6 text-md-right">
            <a href="<?= base_url('teacher/attendance/create_session') ?>" class="btn btn-primary">
                <i class="fas fa-plus mr-1"></i> Create Attendance Session
            </a>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Filter Courses</h6>
        </div>
        <div class="card-body">
            <form action="<?= base_url('teacher/course') ?>" method="GET" class="form-inline">
                <div class="form-group mb-2 mr-3">
                    <label for="academic_year" class="mr-2">Academic Year:</label>
                    <select name="academic_year" id="academic_year" class="form-control">
                        <?php foreach ($academic_years as $year => $label): ?>
                            <option value="<?= $year ?>" <?= ($filters['academic_year'] == $year) ? 'selected' : '' ?>>
                                <?= $label ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group mb-2 mr-3">
                    <label for="semester" class="mr-2">Semester:</label>
                    <select name="semester" id="semester" class="form-control">
                        <option value="1" <?= ($filters['semester'] == '1') ? 'selected' : '' ?>>First Semester</option>
                        <option value="2" <?= ($filters['semester'] == '2') ? 'selected' : '' ?>>Second Semester</option>
                        <option value="summer" <?= ($filters['semester'] == 'summer') ? 'selected' : '' ?>>Summer</option>
                    </select>
                </div>
                <div class="form-group mb-2 mr-3">
                    <label for="status" class="mr-2">Status:</label>
                    <select name="status" id="status" class="form-control">
                        <option value="active" <?= ($filters['status'] == 'active') ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($filters['status'] == 'inactive') ? 'selected' : '' ?>>Inactive</option>
                        <option value="" <?= ($filters['status'] == '') ? 'selected' : '' ?>>All</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary mb-2">Apply Filter</button>
            </form>
        </div>
    </div>

    <!-- Courses Cards -->
    <div class="row">
        <?php if (empty($assigned_courses)): ?>
            <div class="col-12">
                <div class="card shadow mb-4">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-book-open fa-3x text-gray-300 mb-3"></i>
                        <h5>No Courses Assigned</h5>
                        <p class="text-muted">
                            You don't have any courses assigned for the selected period.<br>
                            Please contact the administrator if you believe this is an error.
                        </p>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($assigned_courses as $course): ?>
                <div class="col-xl-4 col-md-6 mb-4">
                    <div class="card shadow h-100">
                        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <?= $course->course_name ?>
                            </h6>
                            <span class="badge badge-<?= ($course->status == 'active') ? 'success' : 'secondary' ?>">
                                <?= ucfirst($course->status) ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <div class="course-details mb-3">
                                <p class="course-code mb-2">
                                    <i class="fas fa-hashtag mr-2"></i>
                                    <strong>Code:</strong> <?= $course->course_code ?>
                                </p>
                                <p class="program mb-2">
                                    <i class="fas fa-graduation-cap mr-2"></i>
                                    <strong>Program:</strong> <?= $course->program_name ?>
                                </p>
                                <p class="period mb-2">
                                    <i class="fas fa-calendar-alt mr-2"></i>
                                    <strong>Period:</strong> <?= $course->academic_year ?> (<?= ($course->semester == 'summer' ? 'Summer' : 'Semester ' . $course->semester) ?>)
                                </p>
                            </div>
                            <div class="text-center">
                                <a href="<?= base_url('teacher/course/view/' . $course->course_id) ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-eye mr-1"></i> View Details
                                </a>
                                <a href="<?= base_url('teacher/attendance/create_session?course_id=' . $course->course_id) ?>" class="btn btn-success btn-sm">
                                    <i class="fas fa-clock mr-1"></i> Create Session
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>