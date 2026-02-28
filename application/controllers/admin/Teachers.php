<?php
defined('BASEPATH') or exit('No direct script access allowed');
class Teachers extends Admin_Controller
{

    public function __construct()
    {
        parent::__construct();
        $this->load->model('teacher_model');
        $this->load->model('user_model'); // Diperlukan untuk mengambil data user
        $this->load->model('course_model'); // Diperlukan untuk dropdown mata kuliah
        $this->load->model('teacher_course_model'); // Diperlukan untuk assignment
        $this->load->library('form_validation');
    }

    /**
     * Menampilkan halaman daftar guru (index)
     */
    public function index()
    {
        $this->data['title'] = 'Teacher Management';
        // Load data untuk modal tambah guru
        $this->data['users_options'] = $this->user_model->get_unlinked_users_dropdown('teacher');
        $this->data['courses_options'] = $this->course_model->get_dropdown_options(false);
        $this->data['academic_years'] = $this->teacher_course_model->get_academic_years();
        $this->data['current_academic_year'] = $this->teacher_course_model->get_current_academic_year();
        $this->data['current_semester'] = $this->teacher_course_model->get_current_semester();

        $this->render('admin/teachers/index', $this->data);
    }

    /**
     * Menyediakan data untuk DataTables melalui AJAX.
     */
    public function get_teachers_ajax()
    {
        if (!$this->input->is_ajax_request()) {
            exit('No direct script access allowed');
        }

        $list = $this->teacher_model->get_datatables();
        $data = array();

        foreach ($list as $teacher) {
            $row = array();
            $row[] = $teacher->nig ? $teacher->nig : '<span class="text-muted">Not Set</span>';
            $row[] = $teacher->full_name;
            $row[] = $teacher->email;
            $row[] = $teacher->specialization;

            // Courses count
            $row[] = '<span class="badge bg-info">' . $teacher->courses_count . ' Courses</span>';

            // Status badge
            $row[] = $teacher->is_active ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>';

            // Action buttons
            $buttons = '<div class="btn-group">';
            $buttons .= '<button class="btn btn-sm btn-success assignBtn" data-id="' . $teacher->id . '" data-name="' . $teacher->full_name . '" title="Assign Course"><i class="fas fa-chalkboard-teacher"></i></button>';
            $buttons .= '<button class="btn btn-sm btn-info viewBtn" data-id="' . $teacher->id . '" title="View"><i class="fas fa-eye"></i></button>';
            $buttons .= '<button class="btn btn-sm btn-primary editBtn" data-id="' . $teacher->id . '" title="Edit"><i class="fas fa-edit"></i></button>';
            $buttons .= '<button class="btn btn-sm btn-danger deleteBtn" data-id="' . $teacher->id . '" data-user-id="' . $teacher->user_id . '" title="Delete"><i class="fas fa-trash"></i></button>';
            $buttons .= '</div>';
            $row[] = $buttons;

            $data[] = $row;
        }

        $output = array(
            "draw" => $this->input->post('draw'),
            "recordsTotal" => $this->teacher_model->count_all(),
            "recordsFiltered" => $this->teacher_model->count_filtered(),
            "data" => $data,
        );

        echo json_encode($output);
    }

    /**
     * Menyimpan data guru (tambah baru atau edit).
     */
    public function save()
    {
        if (!$this->input->is_ajax_request()) {
            exit('No direct script access allowed');
        }

        $teacher_id = $this->input->post('teacher_id');

        // Set validation rules based on the new model
        if (!$teacher_id) { // Rules for creating
            $this->form_validation->set_rules('user_id', 'User Account', 'required|is_unique[teachers.user_id]');
        }
        $this->form_validation->set_rules('full_name', 'Full Name', 'required|trim');
        $this->form_validation->set_rules('gender', 'Gender', 'required');
        $this->form_validation->set_rules('phone_number', 'Phone Number', 'required|trim|numeric');
        $this->form_validation->set_rules('qualification', 'Qualification', 'required|trim');
        $this->form_validation->set_rules('experience_years', 'Experience (Years)', 'required|numeric');
        $this->form_validation->set_rules('specialization', 'Specialization', 'required|trim');

        if ($this->form_validation->run() == FALSE) {
            $response = ['status' => 'error', 'errors' => validation_errors()];
        } else {
            $data = [
                'user_id'          => $this->input->post('user_id'),
                'full_name'        => $this->input->post('full_name'),
                'gender'           => $this->input->post('gender'),
                'phone_number'     => $this->input->post('phone_number'),
                'qualification'    => $this->input->post('qualification'),
                'experience_years' => $this->input->post('experience_years'),
                'specialization'   => $this->input->post('specialization'),
            ];

            if ($teacher_id) {
                // Update
                unset($data['user_id']); // User ID should not be changed on update
                $success = $this->teacher_model->update($teacher_id, $data);
                $message = 'Teacher data successfully updated.';
            } else {
                // Insert using the model's create_teacher method
                $new_teacher_id = $this->teacher_model->create_teacher($data);
                $success = $new_teacher_id ? true : false;
                $message = 'New teacher successfully created.';
            }

            if ($success) {
                $response = ['status' => 'success', 'message' => $message];
            } else {
                $response = ['status' => 'error', 'message' => 'Failed to save data. The user might already be linked to a teacher profile.'];
            }
        }

        echo json_encode($response);
    }

    /**
     * Mengambil detail satu guru untuk form edit atau view.
     */
    public function get_teacher_details($id)
    {
        if (!$this->input->is_ajax_request()) {
            exit('No direct script access allowed');
        }

        $teacher = $this->teacher_model->get_with_details($id);
        $courses = $this->teacher_model->get_assigned_courses($id, null); // Get all courses (active/inactive)

        if ($teacher) {
            echo json_encode(['status' => 'success', 'teacher' => $teacher, 'courses' => $courses]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Teacher not found.']);
        }
    }

    /**
     * Menghapus data guru.
     */
    public function delete()
    {
        if (!$this->input->is_ajax_request()) {
            exit('No direct script access allowed');
        }

        $id = $this->input->post('id');
        if ($this->teacher_model->delete($id)) {
            // Optional: Deactivate the user account instead of deleting it
            // $user_id = $this->input->post('user_id');
            // $this->user_model->update($user_id, ['is_active' => 0]);
            echo json_encode(['status' => 'success', 'message' => 'Teacher profile successfully deleted.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete teacher.']);
        }
    }

    /**
     * Menugaskan mata kuliah ke guru.
     */
    public function assign_course()
    {
        if (!$this->input->is_ajax_request()) {
            exit('No direct script access allowed');
        }

        $this->form_validation->set_rules('teacher_id', 'Teacher', 'required');
        $this->form_validation->set_rules('course_id', 'Course', 'required');
        $this->form_validation->set_rules('academic_year', 'Academic Year', 'required');
        $this->form_validation->set_rules('semester', 'Semester', 'required');

        if ($this->form_validation->run() == FALSE) {
            $response = ['status' => 'error', 'message' => validation_errors()];
        } else {
            $teacher_id = $this->input->post('teacher_id');
            $course_id = $this->input->post('course_id');
            $academic_year = $this->input->post('academic_year');
            $semester = $this->input->post('semester');

            if ($this->teacher_course_model->is_course_assigned($teacher_id, $course_id, $academic_year, $semester)) {
                $response = ['status' => 'error', 'message' => 'This course is already actively assigned to the teacher for the selected period.'];
            } else {
                // **FIXED**: Menghapus 'assigned_by' dari data yang akan di-insert
                $data = [
                    'teacher_id'    => $teacher_id,
                    'course_id'     => $course_id,
                    'academic_year' => $academic_year,
                    'semester'      => $semester,
                    'status'        => 'active'
                ];
                log_message("DEBUG", "DATA SEBELUM DI ASSIGNED: " . print_r($data, true));
                if ($this->teacher_course_model->insert($data)) {
                    $response = ['status' => 'success', 'message' => 'Course assigned successfully.'];
                } else {
                    $response = ['status' => 'error', 'message' => 'Failed to assign course.'];
                }
            }
        }
        echo json_encode($response);
    }
    /**
     * Log errors and return detailed error response
     */
    private function log_error($error, $context = [])
    {
        log_message('error', $error); // Log to CodeIgniter's logs

        // Get the last database error if available
        $db_error = $this->db->error();
        if (!empty($db_error['message'])) {
            log_message('error', 'Database Error: ' . $db_error['message']);
        }

        // Prepare detailed error response
        $response = [
            'status' => 'error',
            'message' => 'An error occurred',
            'error_details' => [
                'error_message' => $error,
                'database_error' => $db_error,
                'context' => $context,
                'debug_backtrace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5),
                'post_data' => $this->input->post(),
                'server_data' => $_SERVER
            ]
        ];

        return $response;
    }
    /**
     * Mengubah status penugasan mata kuliah (unassign).
     */
    public function unassign_course()
    {
        if (!$this->input->is_ajax_request()) {
            exit('No direct script access allowed');
        }

        $assignment_id = $this->input->post('assignment_id');

        // **CONFIRMED FIX**: Pemanggilan update tidak perlu argumen ketiga lagi
        if ($this->teacher_course_model->update($assignment_id, ['status' => 'inactive'])) {
            echo json_encode(['status' => 'success', 'message' => 'Course assignment has been set to inactive.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to update assignment status.']);
        }
    }
    public function toggle_assignment_status()
    {
        if (!$this->input->is_ajax_request()) {
            exit('No direct script access allowed');
        }

        $assignment_id = $this->input->post('assignment_id');
        $new_status = $this->input->post('status');

        if (!$assignment_id || !in_array($new_status, ['active', 'inactive'])) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid data provided.']);
            return;
        }

        if ($this->teacher_course_model->update($assignment_id, ['status' => $new_status])) {
            echo json_encode(['status' => 'success', 'message' => 'Assignment status updated.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to update assignment status.']);
        }
    }

    /**
     * [NEW] Deletes a course assignment record permanently.
     */
    public function delete_assignment()
    {
        if (!$this->input->is_ajax_request()) {
            exit('No direct script access allowed');
        }

        $assignment_id = $this->input->post('assignment_id');

        if (!$assignment_id) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid Assignment ID.']);
            return;
        }

        if ($this->teacher_course_model->delete($assignment_id)) {
            echo json_encode(['status' => 'success', 'message' => 'Course assignment has been deleted.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete assignment.']);
        }
    }
}
