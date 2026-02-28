<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\controllers\teacher\Profile.php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Teacher Profile Controller
 * Handles teacher profile functionality
 */
class Profile extends Teacher_Controller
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
            'Preference_model'
        ]);

        // Load libraries
        $this->load->library(['form_validation', 'Email_library']);
    }

    /**
     * Profile index
     */
    public function index()
    {
        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$teacher) {
            show_error('Teacher profile not found.');
        }

        // Get preferences
        $preferences = $this->Preference_model->get_by_user_id($this->session->userdata('user_id'));

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('full_name', 'Full Name', 'trim|required|min_length[3]|max_length[100]');
            $this->form_validation->set_rules('gender', 'Gender', 'trim|required|in_list[male,female,other]');
            $this->form_validation->set_rules('phone_number', 'Phone Number', 'trim|required|min_length[10]|max_length[20]');
            $this->form_validation->set_rules('qualification', 'Qualification', 'trim|required|max_length[100]');
            $this->form_validation->set_rules('specialization', 'Specialization', 'trim|required|max_length[100]');
            $this->form_validation->set_rules('experience_years', 'Experience Years', 'trim|required|numeric');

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

                $updated = $this->Teacher_model->update($teacher->id, $teacher_data);

                if ($updated) {
                    // Set flash message
                    $this->session->set_flashdata('success', 'Profile updated successfully.');

                    // Log action
                    $this->log_library->info('Teacher updated profile', [
                        'teacher_id' => $teacher->id,
                        'user_id' => $this->session->userdata('user_id')
                    ]);

                    // Redirect to refresh
                    redirect('teacher/profile');
                } else {
                    $this->session->set_flashdata('error', 'Failed to update profile. Please try again.');
                }
            }
        }

        // Set view data
        $data = [
            'title' => 'My Profile',
            'teacher' => $teacher,
            'preferences' => $preferences
        ];

        // Render view
        $this->render('teacher/profile/index', $data);
    }

    /**
     * Change password
     */
    public function change_password()
    {
        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$teacher) {
            show_error('Teacher profile not found.');
        }

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('current_password', 'Current Password', 'trim|required');
            $this->form_validation->set_rules('new_password', 'New Password', 'trim|required|min_length[8]');
            $this->form_validation->set_rules('confirm_password', 'Confirm Password', 'trim|required|matches[new_password]');

            if ($this->form_validation->run() === TRUE) {
                // Get user
                $user = $this->User_model->get($this->session->userdata('user_id'));

                // Verify current password
                if (!password_verify($this->input->post('current_password'), $user->password)) {
                    $this->session->set_flashdata('error', 'Current password is incorrect.');
                    redirect('teacher/profile/change_password');
                }

                // Update password
                $updated = $this->User_model->update_password($user->id, $this->input->post('new_password'));

                if ($updated) {
                    // Set flash message
                    $this->session->set_flashdata('success', 'Password changed successfully.');

                    // Log action
                    $this->log_library->info('Teacher changed password', [
                        'user_id' => $user->id
                    ]);

                    // Redirect to profile
                    redirect('teacher/profile');
                } else {
                    $this->session->set_flashdata('error', 'Failed to change password. Please try again.');
                    redirect('teacher/profile/change_password');
                }
            }
        }

        // Set view data
        $data = [
            'title' => 'Change Password',
            'teacher' => $teacher
        ];

        // Render view
        $this->render('teacher/profile/change_password', $data);
    }

    /**
     * Preferences
     */
    public function preferences()
    {
        // Get teacher details
        $teacher = $this->Teacher_model->get_by_user_id($this->session->userdata('user_id'));

        if (!$teacher) {
            show_error('Teacher profile not found.');
        }

        // Get current preferences
        $preferences = $this->Preference_model->get_by_user_id($this->session->userdata('user_id'));

        // If no preferences exist, create default
        if (!$preferences) {
            $pref_data = [
                'user_id' => $this->session->userdata('user_id'),
                'theme' => 'light'
            ];

            $pref_id = $this->Preference_model->insert($pref_data);
            $preferences = $this->Preference_model->get($pref_id);
        }

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('theme', 'Theme', 'trim|required|in_list[light,dark,system]');

            if ($this->form_validation->run() === TRUE) {
                // Update preferences
                $pref_data = [
                    'theme' => $this->input->post('theme')
                ];

                $updated = $this->Preference_model->update($preferences->id, $pref_data);

                if ($updated) {
                    // Update session theme
                    $this->session->set_userdata('theme', $pref_data['theme']);

                    // Set flash message
                    $this->session->set_flashdata('success', 'Preferences updated successfully.');

                    // Log action
                    $this->log_library->info('Teacher updated preferences', [
                        'user_id' => $this->session->userdata('user_id')
                    ]);

                    // Redirect to refresh
                    redirect('teacher/profile/preferences');
                } else {
                    $this->session->set_flashdata('error', 'Failed to update preferences. Please try again.');
                }
            }
        }

        // Set view data
        $data = [
            'title' => 'My Preferences',
            'teacher' => $teacher,
            'preferences' => $preferences
        ];

        // Render view
        $this->render('teacher/profile/preferences', $data);
    }

    /**
     * Set theme
     * 
     * @param string $theme Theme to set
     */
    public function set_theme($theme = 'light')
    {
        // Validate theme
        if (!in_array($theme, ['light', 'dark', 'system'])) {
            $theme = 'light';
        }

        // Set theme in session
        $this->session->set_userdata('theme', $theme);

        // Save theme preference if logged in
        if ($this->session->userdata('user_id')) {
            $this->Preference_model->set_theme($this->session->userdata('user_id'), $theme);
        }

        // Redirect back
        redirect($this->agent->referrer() ?: 'teacher/dashboard');
    }
}
