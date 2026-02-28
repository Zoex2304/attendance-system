<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\controllers\teacher\Teacher.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Main Teacher Controller
 * This controller serves as the base for all teacher-related operations
 */
class Teacher extends Teacher_Controller
{

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load models specific to teacher functionality
        $this->load->model([
            'Teacher_course_model',
            'Course_model',
            'Program_model'
        ]);
        
    }

    /**
     * Default method - redirect to dashboard
     */
    public function index()
    {
        redirect('teacher/Dashboard');
    }

    /**
     * Terminate an active attendance session
     * 
     * @param int $session_id The session ID to terminate
     * @param string $action Action to take: 'deactivate' or 'delete'
     * @return void
     */
    public function terminate_session($session_id, $action = 'deactivate')
    {
        // Verify session ID
        if (!$session_id) {
            $this->session->set_flashdata('error', 'Session ID is required.');
            redirect('teacher/attendance/sessions');
            return;
        }

        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));
        if (!$teacher) {
            $this->session->set_flashdata('error', 'Teacher profile not found.');
            redirect('teacher/dashboard');
            return;
        }

        // Get session
        $session = $this->Attendance_session_model->get($session_id);
        if (!$session) {
            $this->session->set_flashdata('error', 'Attendance session not found.');
            redirect('teacher/attendance/sessions');
            return;
        }

        // Check if session belongs to this teacher
        if ($session->created_by_teacher_id != $teacher->id) {
            $this->session->set_flashdata('error', 'You do not have permission to terminate this session.');
            redirect('teacher/attendance/sessions');
            return;
        }

        // Get course info for the notification
        $course = $this->Course_model->get($session->course_id);
        $course_info = $course ? $course->name . ' (' . $course->code . ')' : 'Unknown Course';

        // Perform the selected action
        if ($action === 'delete') {
            // First, deactivate all QR codes for this session
            $this->Qr_code_model->deactivate_all_for_session($session_id);

            // Delete the session
            $deleted = $this->Attendance_session_model->delete($session_id);

            if ($deleted) {
                // Log action
                $this->log_library->info('Teacher deleted attendance session', [
                    'teacher_id' => $teacher->id,
                    'session_id' => $session_id,
                    'session_name' => $session->session_name,
                    'course' => $course_info
                ]);

                $this->session->set_flashdata('success', 'Attendance session deleted successfully.');

                // Clear active session from user data if it matches the deleted session
                if ($this->session->userdata('active_session_id') == $session_id) {
                    $this->session->unset_userdata('active_session_id');
                }
            } else {
                $this->session->set_flashdata('error', 'Failed to delete attendance session.');
            }
        } else {
            // Deactivate the session
            $updated = $this->Attendance_session_model->update($session_id, ['is_active' => 0]);

            // Deactivate all QR codes for this session
            $this->Qr_code_model->deactivate_all_for_session($session_id);

            if ($updated) {
                // Log action
                $this->log_library->info('Teacher deactivated attendance session', [
                    'teacher_id' => $teacher->id,
                    'session_id' => $session_id,
                    'session_name' => $session->session_name,
                    'course' => $course_info
                ]);

                $this->session->set_flashdata('success', 'Attendance session deactivated successfully.');

                // Clear active session from user data if it matches the deactivated session
                if ($this->session->userdata('active_session_id') == $session_id) {
                    $this->session->unset_userdata('active_session_id');
                }
            } else {
                $this->session->set_flashdata('error', 'Failed to deactivate attendance session.');
            }
        }

        // Redirect based on where the request came from
        $redirect_url = $this->input->get('redirect');
        if ($redirect_url && in_array($redirect_url, ['sessions', 'dashboard', 'generate_qr_code'])) {
            redirect('teacher/attendance/' . $redirect_url);
        } else {
            redirect('teacher/attendance/sessions');
        }
    }

    /**
     * Teacher profile
     */
    public function profile()
    {
        // Handle form submission for profile update
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('full_name', 'Full Name', 'trim|required|min_length[3]|max_length[100]');
            $this->form_validation->set_rules('gender', 'Gender', 'trim|required|in_list[male,female,other]');
            $this->form_validation->set_rules('phone_number', 'Phone Number', 'trim|required|min_length[10]|max_length[20]');
            $this->form_validation->set_rules('specialization', 'Specialization', 'trim|max_length[100]');
            $this->form_validation->set_rules('education', 'Education', 'trim|max_length[100]');
            $this->form_validation->set_rules('teaching_since', 'Teaching Since', 'trim|numeric|exact_length[4]');
            $this->form_validation->set_rules('position', 'Position', 'trim|required|max_length[100]');

            if ($this->form_validation->run() === TRUE) {
                // Prepare teacher data
                $teacher_data = [
                    'full_name' => $this->input->post('full_name'),
                    'gender' => $this->input->post('gender'),
                    'phone_number' => $this->input->post('phone_number'),
                    'specialization' => $this->input->post('specialization'),
                    'education' => $this->input->post('education'),
                    'teaching_since' => $this->input->post('teaching_since'),
                    'position' => $this->input->post('position')
                ];

                // Update teacher data
                $updated = $this->Teacher_model->update($this->teacher->id, $teacher_data);

                if ($updated) {
                    // Set success message
                    $this->session->set_flashdata('success', 'Profile updated successfully.');

                    // Log profile update
                    $this->log_library->info('Teacher updated profile', [
                        'teacher_id' => $this->teacher->id,
                        'user_id' => $this->user->id
                    ]);

                    // Redirect to refresh data
                    redirect('teacher/profile');
                } else {
                    $this->session->set_flashdata('error', 'Failed to update profile. Please try again.');
                }
            }
        }

        // Prepare view data
        $data = [
            'title' => 'My Profile'
        ];

        // Render view
        $this->render('teacher/profile', $data);
    }

    /**
     * Change password
     */
    public function change_password()
    {
        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('current_password', 'Current Password', 'trim|required');
            $this->form_validation->set_rules('new_password', 'New Password', 'trim|required|min_length[8]');
            $this->form_validation->set_rules('confirm_password', 'Confirm Password', 'trim|required|matches[new_password]');

            if ($this->form_validation->run() === TRUE) {
                // Verify current password
                if (!password_verify($this->input->post('current_password'), $this->user->password)) {
                    $this->session->set_flashdata('error', 'Current password is incorrect.');
                    redirect('teacher/change_password');
                }

                // Update password
                $updated = $this->User_model->update_password($this->user->id, $this->input->post('new_password'));

                if ($updated) {
                    // Set success message
                    $this->session->set_flashdata('success', 'Password changed successfully.');

                    // Log password change
                    $this->log_library->info('Teacher changed password', [
                        'user_id' => $this->user->id
                    ]);

                    // Redirect to profile
                    redirect('teacher/profile');
                } else {
                    $this->session->set_flashdata('error', 'Failed to change password. Please try again.');
                }
            }
        }

        // Prepare view data
        $data = [
            'title' => 'Change Password'
        ];

        // Render view
        $this->render('teacher/change_password', $data);
    }

    /**
     * Teacher preferences
     */
    public function preferences()
    {
        // Get current preferences
        $preferences = $this->Preference_model->get_by_user_id($this->user->id);

        // Create default preferences if none exist
        if (!$preferences) {
            $pref_data = [
                'user_id' => $this->user->id,
                'theme' => 'light'
            ];

            $this->Preference_model->insert($pref_data);
            $preferences = $this->Preference_model->get_by_user_id($this->user->id);
        }

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('theme', 'Theme', 'trim|required|in_list[light,dark,system]');

            if ($this->form_validation->run() === TRUE) {
                // Update preferences
                $updated = $this->Preference_model->update($preferences->id, [
                    'theme' => $this->input->post('theme')
                ]);

                if ($updated) {
                    // Update session theme
                    $this->session->set_userdata('theme', $this->input->post('theme'));

                    // Set success message
                    $this->session->set_flashdata('success', 'Preferences updated successfully.');

                    // Log preference update
                    $this->log_library->info('Teacher updated preferences', [
                        'user_id' => $this->user->id,
                        'theme' => $this->input->post('theme')
                    ]);

                    // Redirect to refresh
                    redirect('teacher/preferences');
                } else {
                    $this->session->set_flashdata('error', 'Failed to update preferences. Please try again.');
                }
            }
        }

        // Prepare view data
        $data = [
            'title' => 'My Preferences',
            'preferences' => $preferences
        ];

        // Render view
        $this->render('teacher/preferences', $data);
    }

    /**
     * My courses
     */
    public function courses()
    {
        // Get current academic period
        $current_period = $this->Teacher_course_model->get_current_period();

        // Get filter parameters
        $filters = [
            'academic_year' => $this->input->get('academic_year') ?: $current_period->academic_year,
            'semester' => $this->input->get('semester') ?: $current_period->semester
        ];

        // Get courses assigned to this teacher
        $courses = $this->Teacher_model->get_courses($this->teacher->id, $filters);

        // Get academic years for filter
        $academic_years = $this->Teacher_course_model->get_academic_years();

        // Get semesters for filter
        $semesters = $this->Teacher_course_model->get_semesters();

        // Prepare view data
        $data = [
            'title' => 'My Courses',
            'courses' => $courses,
            'filters' => $filters,
            'academic_years' => $academic_years,
            'semesters' => $semesters,
            'current_period' => $current_period
        ];

        // Render view
        $this->render('teacher/courses', $data);
    }
}
