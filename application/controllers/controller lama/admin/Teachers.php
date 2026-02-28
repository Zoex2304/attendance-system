<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\controllers\admin\Teachers.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Admin Teachers Controller
 * Handles teacher management functionality for admins
 */
class Teachers extends Admin_Controller
{

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load models
        $this->load->model([
            'Teacher_model',
            'User_model',
            'Course_model',
            'Teacher_course_model'
        ]);

        // Load libraries
        $this->load->library(['form_validation', 'Email_library']);
    }

    /**
     * Teachers list
     */
    public function index()
    {
        // Get filters from query string
        $filters = [
            'search' => $this->input->get('search'),
            'specialization' => $this->input->get('specialization'),
            'gender' => $this->input->get('gender'),
            'is_active' => $this->input->get('is_active')
        ];

        // Get pagination parameters
        $limit = 10;
        $page = $this->input->get('page') ? $this->input->get('page') : 1;
        $offset = ($page - 1) * $limit;

        // Get teachers with filters
        $teachers = $this->Teacher_model->get_teachers_with_filters($filters, $limit, $offset);

        // Get total teachers count for pagination
        $total_teachers = $this->Teacher_model->count_teachers_with_filters($filters);

        // Get specialization options for filter
        $specializations = $this->_get_specialization_options();

        // Set view data
        $data = [
            'title' => 'Manage Teachers',
            'teachers' => $teachers,
            'filters' => $filters,
            'specialization_options' => $specializations,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total_teachers / $limit),
                'total_records' => $total_teachers
            ]
        ];

        // Render view
        $this->render('admin/teachers/index', $data);
    }

    /**
     * View teacher details
     * 
     * @param int $id Teacher ID
     */
    public function view($id)
    {
        // Get teacher details
        $teacher = $this->Teacher_model->get_with_details($id);

        if (!$teacher) {
            $this->session->set_flashdata('error', 'Teacher not found.');
            redirect('admin/teachers');
        }

        // Get assigned courses
        $assigned_courses = $this->Teacher_model->get_assigned_courses($id, null);

        // Get current academic year and semester
        $current_year = $this->Teacher_course_model->get_current_academic_year();
        $current_semester = $this->Teacher_course_model->get_current_semester();

        // Set view data
        $data = [
            'title' => 'Teacher Details',
            'teacher' => $teacher,
            'assigned_courses' => $assigned_courses,
            'current_year' => $current_year,
            'current_semester' => $current_semester
        ];

        // Render view
        $this->render('admin/teachers/view', $data);
    }
    /**
     * View all course assignments
     */
    public function assignments()
    {
        // Get pagination parameters
        $limit = 10;
        $page = $this->input->get('page') ? $this->input->get('page') : 1;
        $offset = ($page - 1) * $limit;

        // Get filters from query string
        $filters = [
            'teacher_id' => $this->input->get('teacher_id'),
            'course_id' => $this->input->get('course_id'),
            'academic_year' => $this->input->get('academic_year'),
            'semester' => $this->input->get('semester'),
            'status' => $this->input->get('status')
        ];

        // Get all assignments with details
        $assignments = $this->Teacher_course_model->get_assignments_with_details($filters, $limit, $offset);

        // Count total assignments for pagination
        $total_assignments = $this->Teacher_course_model->count_assignments_with_filters($filters);

        // Get teacher options for filter
        $this->db->select('teachers.id, teachers.full_name, teachers.nig');
        $this->db->from('teachers');
        $this->db->join('users', 'users.id = teachers.user_id');
        $this->db->where('users.is_active', 1);
        $this->db->order_by('teachers.full_name', 'ASC');
        $query = $this->db->get();
        $teachers = $query->result();

        $teacher_options = ['' => '-- All Teachers --'];
        foreach ($teachers as $teacher) {
            $teacher_options[$teacher->id] = $teacher->full_name . ' (' . $teacher->nig . ')';
        }

        // Get course options for filter
        $this->db->select('courses.id, courses.name, courses.code');
        $this->db->from('courses');
        $this->db->where('courses.is_active', 1);
        $this->db->order_by('courses.name', 'ASC');
        $query = $this->db->get();
        $courses = $query->result();

        $course_options = ['' => '-- All Courses --'];
        foreach ($courses as $course) {
            $course_options[$course->id] = $course->name . ' (' . $course->code . ')';
        }

        // Get academic years
        $years = $this->Teacher_course_model->get_academic_years();
        $year_options = ['' => '-- All Academic Years --'];
        foreach ($years as $year) {
            $year_options[$year] = $year;
        }

        // Set view data
        $data = [
            'title' => 'Teacher Course Assignments',
            'assignments' => $assignments,
            'filters' => $filters,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total_assignments / $limit),
                'total_records' => $total_assignments
            ],
            'teacher_options' => $teacher_options,
            'course_options' => $course_options,
            'year_options' => $year_options,
            'semester_options' => [
                '' => '-- All Semesters --',
                '1' => 'First Semester',
                '2' => 'Second Semester',
                'summer' => 'Summer Semester'
            ],
            'status_options' => [
                '' => '-- All Status --',
                'active' => 'Active',
                'inactive' => 'Inactive'
            ]
        ];

        // Render view
        $this->render('admin/teachers/assignments', $data);
    }

    /**
     * Reactivate course assignment
     * 
     * @param int $assignment_id Assignment ID
     */
    public function reactivate_course($assignment_id)
    {
        // Get assignment details
        $assignment = $this->Teacher_course_model->get($assignment_id);

        if (!$assignment) {
            $this->session->set_flashdata('error', 'Course assignment not found.');
            redirect('admin/teachers/assignments');
        }

        // Update assignment status
        $updated = $this->db->where('id', $assignment_id)
            ->update('teacher_courses', ['status' => 'active']);

        if ($updated) {
            // Set flash message
            $this->session->set_flashdata('success', 'Course assignment reactivated successfully.');

            // Log action
            $this->log_library->info('Admin reactivated course assignment', [
                'admin_id' => $this->user->id,
                'teacher_id' => $assignment->teacher_id,
                'course_id' => $assignment->course_id
            ]);
        } else {
            $this->session->set_flashdata('error', 'Failed to reactivate course assignment.');
        }

        // Redirect to assignments page
        redirect('admin/teachers/assignments');
    }

    /**
     * Create new teacher
     */
    public function create()
    {
        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('email', 'Email', 'required|trim|valid_email|is_unique[users.email]');
            $this->form_validation->set_rules('full_name', 'Full Name', 'required|trim');
            $this->form_validation->set_rules('gender', 'Gender', 'required|trim|in_list[male,female,other]');
            $this->form_validation->set_rules('phone_number', 'Phone Number', 'required|trim');
            $this->form_validation->set_rules('qualification', 'Qualification', 'required|trim');
            $this->form_validation->set_rules('specialization', 'Specialization', 'required|trim');
            $this->form_validation->set_rules('experience_years', 'Experience Years', 'required|trim|numeric');

            if ($this->form_validation->run() === TRUE) {
                // Get teacher data
                $teacher_data = [
                    'full_name' => $this->input->post('full_name'),
                    'gender' => $this->input->post('gender'),
                    'phone_number' => $this->input->post('phone_number'),
                    'qualification' => $this->input->post('qualification'),
                    'specialization' => $this->input->post('specialization'),
                    'experience_years' => $this->input->post('experience_years')
                ];

                // Generate a username based on email
                $email = $this->input->post('email');
                $username = explode('@', $email)[0] . '_' . substr(md5(time()), 0, 6);

                // Prepare user data
                $user_data = [
                    'username' => $username,
                    'email' => $email,
                    'password' => $this->User_model->generate_password(), // Generate a random password
                    'role' => 'teacher',
                    'is_active' => 1, // Active by default when created by admin
                    'email_verified_at' => date('Y-m-d H:i:s')
                ];

                // Start transaction
                $this->db->trans_start();

                try {
                    // Create user
                    $user_id = $this->User_model->create_user($user_data);

                    if ($user_id) {
                        // Add user_id to teacher data
                        $teacher_data['user_id'] = $user_id;

                        // Create teacher
                        $teacher_id = $this->Teacher_model->create_teacher($teacher_data);

                        if ($teacher_id) {
                            // Generate NIG
                            $this->Teacher_model->generate_nig($teacher_id);

                            // Get teacher with NIG
                            $teacher = $this->Teacher_model->get($teacher_id);

                            // Generate new password
                            $password = $this->User_model->generate_password();

                            // Update user password
                            $this->User_model->update_password($user_id, $password);

                            // Send NIG and password to user
                            try {
                                $this->Email_library->send_nig_and_password(
                                    $email,
                                    $teacher_data['full_name'],
                                    $teacher->nig,
                                    $password
                                );
                            } catch (Exception $e) {
                                log_message('error', 'Failed to send email: ' . $e->getMessage());
                                // Continue anyway - email failure shouldn't block creation
                            }

                            // Complete transaction
                            $this->db->trans_complete();

                            if ($this->db->trans_status() === FALSE) {
                                $this->session->set_flashdata('error', 'Failed to create teacher. Database transaction error.');
                                redirect('admin/teachers/create');
                            }

                            // Set flash message
                            $this->session->set_flashdata('success', 'Teacher created successfully with NIG: ' . $teacher->nig);

                            // Log action
                            $this->log_library->info('Admin created teacher account', [
                                'admin_id' => $this->user->id,
                                'teacher_id' => $teacher_id
                            ]);

                            // Redirect to teacher list
                            redirect('admin/teachers');
                        } else {
                            // Rollback transaction
                            $this->db->trans_rollback();

                            $this->session->set_flashdata('error', 'Failed to create teacher profile. Please try again.');
                            redirect('admin/teachers/create');
                        }
                    } else {
                        // Rollback transaction
                        $this->db->trans_rollback();

                        $this->session->set_flashdata('error', 'Failed to create user account. Please try again.');
                        redirect('admin/teachers/create');
                    }
                } catch (Exception $e) {
                    // Rollback transaction
                    $this->db->trans_rollback();

                    $this->session->set_flashdata('error', 'Error creating teacher: ' . $e->getMessage());
                    redirect('admin/teachers/create');
                }
            }
        }

        // Set view data
        $data = [
            'title' => 'Create Teacher'
        ];

        // Render view
        $this->render('admin/teachers/create', $data);
    }

    /**
     * Edit teacher
     * 
     * @param int $id Teacher ID
     */
    public function edit($id)
    {
        // Get teacher details
        $teacher = $this->Teacher_model->get_with_details($id);

        if (!$teacher) {
            $this->session->set_flashdata('error', 'Teacher not found.');
            redirect('admin/teachers');
        }

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('full_name', 'Full Name', 'required|trim');
            $this->form_validation->set_rules('gender', 'Gender', 'required|trim|in_list[male,female,other]');
            $this->form_validation->set_rules('phone_number', 'Phone Number', 'required|trim');
            $this->form_validation->set_rules('qualification', 'Qualification', 'required|trim');
            $this->form_validation->set_rules('specialization', 'Specialization', 'required|trim');
            $this->form_validation->set_rules('experience_years', 'Experience Years', 'required|trim|numeric');
            $this->form_validation->set_rules('is_active', 'Active Status', 'trim|in_list[0,1]');

            if ($this->form_validation->run() === TRUE) {
                // Update teacher data
                $teacher_data = [
                    'full_name' => $this->input->post('full_name'),
                    'gender' => $this->input->post('gender'),
                    'phone_number' => $this->input->post('phone_number'),
                    'qualification' => $this->input->post('qualification'),
                    'specialization' => $this->input->post('specialization'),
                    'experience_years' => $this->input->post('experience_years')
                ];

                // Update teacher
                $updated = $this->Teacher_model->update($id, $teacher_data);

                // Update user active status
                $is_active = $this->input->post('is_active') ? 1 : 0;
                $this->User_model->update($teacher->user_id, ['is_active' => $is_active]);

                if ($updated) {
                    // Set flash message
                    $this->session->set_flashdata('success', 'Teacher updated successfully.');

                    // Log action
                    $this->log_library->info('Admin updated teacher account', [
                        'admin_id' => $this->user->id,
                        'teacher_id' => $id
                    ]);

                    // Redirect to teacher list
                    redirect('admin/teachers');
                } else {
                    $this->session->set_flashdata('error', 'Failed to update teacher. Please try again.');
                }
            }
        }

        // Set view data
        $data = [
            'title' => 'Edit Teacher',
            'teacher' => $teacher
        ];

        // Render view
        $this->render('admin/teachers/edit', $data);
    }

    /**
     * Delete teacher
     * 
     * @param int $id Teacher ID
     */
    public function delete($id)
    {
        // Get teacher details
        $teacher = $this->Teacher_model->get($id);

        if (!$teacher) {
            $this->session->set_flashdata('error', 'Teacher not found.');
            redirect('admin/teachers');
        }

        // Delete teacher (will cascade to user through foreign key)
        $deleted = $this->Teacher_model->delete($id);

        if ($deleted) {
            // Set flash message
            $this->session->set_flashdata('success', 'Teacher deleted successfully.');

            // Log action
            $this->log_library->info('Admin deleted teacher account', [
                'admin_id' => $this->user->id,
                'teacher_id' => $id
            ]);
        } else {
            $this->session->set_flashdata('error', 'Failed to delete teacher. Please try again.');
        }

        // Redirect to teacher list
        redirect('admin/teachers');
    }

    /**
     * Assign course to teacher
     * 
     * @param int $id Teacher ID
     */
    public function assign_course($id)
    {
        // Get teacher details
        $teacher = $this->Teacher_model->get($id);

        if (!$teacher) {
            $this->session->set_flashdata('error', 'Teacher not found.');
            redirect('admin/teachers');
        }

        // Get available courses
        $courses = $this->Course_model->get_active();

        // Prepare course options
        $course_options = ['' => '-- Select Course --'];
        foreach ($courses as $course) {
            $course_options[$course->id] = $course->name . ' (' . $course->code . ')';
        }

        // Get current academic year
        $current_year = $this->Teacher_course_model->get_current_academic_year();

        // Get academic years for dropdown
        $years = [];
        $current_year_parts = explode('/', $current_year);
        $start_year = (int)$current_year_parts[0];

        for ($i = 0; $i < 5; $i++) {
            $year = ($start_year - $i) . '/' . ($start_year - $i + 1);
            $years[$year] = $year;
        }

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('course_id', 'Course', 'required|numeric');
            $this->form_validation->set_rules('academic_year', 'Academic Year', 'required');
            $this->form_validation->set_rules('semester', 'Semester', 'required|in_list[1,2,summer]');

            if ($this->form_validation->run() === TRUE) {
                $course_id = $this->input->post('course_id');
                $academic_year = $this->input->post('academic_year');
                $semester = $this->input->post('semester');

                // Check if course is already assigned to this teacher for the selected period
                if ($this->Teacher_course_model->is_course_assigned($id, $course_id, $academic_year, $semester)) {
                    $this->session->set_flashdata('error', 'This course is already assigned to this teacher for the selected period.');
                    redirect('admin/teachers/assign_course/' . $id);
                }

                // Get admin details for the assigned_by field
                $admin_id = $this->user->admin->id;

                // Prepare assignment data
                $assignment_data = [
                    'teacher_id' => $id,
                    'course_id' => $course_id,
                    'academic_year' => $academic_year,
                    'semester' => $semester,
                    'assigned_by' => $admin_id,
                    'status' => 'active'
                ];

                // Assign course to teacher
                $assigned = $this->Teacher_course_model->insert($assignment_data);

                if ($assigned) {
                    // Set flash message
                    $this->session->set_flashdata('success', 'Course assigned successfully to teacher.');

                    // Log action
                    $this->log_library->info('Admin assigned course to teacher', [
                        'admin_id' => $this->user->id,
                        'teacher_id' => $id,
                        'course_id' => $course_id
                    ]);

                    // Redirect to teacher details
                    redirect('admin/teachers/view/' . $id);
                } else {
                    $this->session->set_flashdata('error', 'Failed to assign course. Please try again.');
                }
            }
        }

        // Set view data
        $data = [
            'title' => 'Assign Course to Teacher',
            'teacher' => $teacher,
            'course_options' => $course_options,
            'academic_years' => $years,
            'current_year' => $current_year,
            'current_semester' => $this->Teacher_course_model->get_current_semester()
        ];

        // Render view
        $this->render('admin/teachers/assign_course', $data);
    }

    /**
     * Unassign course from teacher
     * 
     * @param int $assignment_id Assignment ID
     */
    public function unassign_course($assignment_id)
    {
        // Get assignment details
        $assignment = $this->Teacher_course_model->get($assignment_id);

        if (!$assignment) {
            $this->session->set_flashdata('error', 'Course assignment not found.');
            redirect('admin/teachers');
        }

        // Unassign course (set status to inactive)
        $unassigned = $this->Teacher_model->unassign_course($assignment_id);

        if ($unassigned) {
            // Set flash message
            $this->session->set_flashdata('success', 'Course unassigned successfully from teacher.');

            // Log action
            $this->log_library->info('Admin unassigned course from teacher', [
                'admin_id' => $this->user->id,
                'teacher_id' => $assignment->teacher_id,
                'course_id' => $assignment->course_id
            ]);
        } else {
            $this->session->set_flashdata('error', 'Failed to unassign course. Please try again.');
        }

        // Redirect to teacher details
        redirect('admin/teachers/view/' . $assignment->teacher_id);
    }

    /**
     * Reset teacher password
     * 
     * @param int $id Teacher ID
     */
    public function reset_password($id)
    {
        // Get teacher details
        $teacher = $this->Teacher_model->get_with_details($id);

        if (!$teacher) {
            $this->session->set_flashdata('error', 'Teacher not found.');
            redirect('admin/teachers');
        }

        // Generate new password
        $password = $this->User_model->generate_password();

        // Update user password
        $updated = $this->User_model->update_password($teacher->user_id, $password);

        if ($updated) {
            // Send password to user
            try {
                $this->Email_library->send_nig_and_password(
                    $teacher->user->email,
                    $teacher->full_name,
                    $teacher->nig,
                    $password
                );

                // Set flash message
                $this->session->set_flashdata('success', 'Teacher password reset successfully. New password has been sent to the teacher\'s email.');
            } catch (Exception $e) {
                // Set flash message with password for admin to communicate
                $this->session->set_flashdata('success', 'Teacher password reset successfully. Failed to send email. New password: ' . $password);
            }

            // Log action
            $this->log_library->info('Admin reset teacher password', [
                'admin_id' => $this->user->id,
                'teacher_id' => $id
            ]);
        } else {
            $this->session->set_flashdata('error', 'Failed to reset teacher password. Please try again.');
        }

        // Redirect to teacher details
        redirect('admin/teachers/view/' . $id);
    }

    /**
     * Get specialization options for filter
     * 
     * @return array Specialization options
     */
    private function _get_specialization_options()
    {
        $this->db->select('DISTINCT(specialization)');
        $this->db->from('teachers');
        $this->db->order_by('specialization', 'ASC');

        $query = $this->db->get();
        $results = $query->result();

        $options = ['' => '-- All Specializations --'];
        foreach ($results as $row) {
            $options[$row->specialization] = $row->specialization;
        }

        return $options;
    }
}
