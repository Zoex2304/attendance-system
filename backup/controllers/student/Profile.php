<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\controllers\student\Profile.php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Student Profile Controller
 * Handles student profile functionality
 */
class Profile extends Student_Controller {
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct();
        
        // Load models
        $this->load->model([
            'Student_model',
            'User_model',
            'Program_model',
            'Preference_model'
        ]);
        
        // Load libraries
        $this->load->library(['form_validation', 'Email_library']);
    }
    
    /**
     * Profile index
     */
    public function index() {
        // Get student details
        $student = $this->Student_model->get_by_user_id($this->session->userdata('user_id'));
        
        if (!$student) {
            show_error('Student profile not found.');
        }
        
        // Get preferences
        $preferences = $this->Preference_model->get_by_user_id($this->session->userdata('user_id'));
        
        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('full_name', 'Full Name', 'trim|required|min_length[3]|max_length[100]');
            $this->form_validation->set_rules('gender', 'Gender', 'trim|required|in_list[male,female,other]');
            $this->form_validation->set_rules('phone_number', 'Phone Number', 'trim|required|min_length[10]|max_length[20]');
            $this->form_validation->set_rules('current_school', 'Current School', 'trim|required|max_length[100]');
            $this->form_validation->set_rules('previous_school', 'Previous School', 'trim|required|max_length[100]');
            
            if ($this->form_validation->run() === TRUE) {
                // Update student data
                $student_data = [
                    'full_name' => $this->input->post('full_name'),
                    'gender' => $this->input->post('gender'),
                    'phone_number' => $this->input->post('phone_number'),
                    'current_school' => $this->input->post('current_school'),
                    'previous_school' => $this->input->post('previous_school')
                ];
                
                $updated = $this->Student_model->update($student->id, $student_data);
                
                if ($updated) {
                    // Set flash message
                    $this->session->set_flashdata('success', 'Profile updated successfully.');
                    
                    // Log action
                    $this->log_library->info('Student updated profile', [
                        'student_id' => $student->id,
                        'user_id' => $this->session->userdata('user_id')
                    ]);
                    
                    // Redirect to refresh
                    redirect('student/profile');
                } else {
                    $this->session->set_flashdata('error', 'Failed to update profile. Please try again.');
                }
            }
        }
        
        // Set view data
        $data = [
            'title' => 'My Profile',
            'student' => $student,
            'preferences' => $preferences
        ];
        
        // Render view
        $this->render('student/profile/index', $data);
    }
    
    /**
     * Change password
     */
    public function change_password() {
        // Get student details
        $student = $this->Student_model->get_by_user_id($this->session->userdata('user_id'));
        
        if (!$student) {
            show_error('Student profile not found.');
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
                    redirect('student/profile/change_password');
                }
                
                // Update password
                $updated = $this->User_model->update_password($user->id, $this->input->post('new_password'));
                
                if ($updated) {
                    // Set flash message
                    $this->session->set_flashdata('success', 'Password changed successfully.');
                    
                    // Log action
                    $this->log_library->info('Student changed password', [
                        'user_id' => $user->id
                    ]);
                    
                    // Redirect to profile
                    redirect('student/profile');
                } else {
                    $this->session->set_flashdata('error', 'Failed to change password. Please try again.');
                    redirect('student/profile/change_password');
                }
            }
        }
        
        // Set view data
        $data = [
            'title' => 'Change Password',
            'student' => $student
        ];
        
        // Render view
        $this->render('student/profile/change_password', $data);
    }
    
    /**
     * Preferences
     */
    public function preferences() {
        // Get student details
        $student = $this->Student_model->get_by_user_id($this->session->userdata('user_id'));
        
        if (!$student) {
            show_error('Student profile not found.');
        }
        
        // Get current preferences
        $preferences = $this->Preference_model->get_by_user_id($this->session->userdata('user_id'));
        
        // If no preferences exist, create default
        if (!$preferences) {
            $pref_data = [
                'user_id' => $this->session->userdata('user_id'),
                'theme' => 'light',
                'notifications_email' => 1,
                'notifications_browser' => 1
            ];
            
            $pref_id = $this->Preference_model->insert($pref_data);
            $preferences = $this->Preference_model->get($pref_id);
        }
        
        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('theme', 'Theme', 'trim|required|in_list[light,dark,system]');
            $this->form_validation->set_rules('notifications_email', 'Email Notifications', 'trim|in_list[0,1]');
            $this->form_validation->set_rules('notifications_browser', 'Browser Notifications', 'trim|in_list[0,1]');
            
            if ($this->form_validation->run() === TRUE) {
                // Update preferences
                $pref_data = [
                    'theme' => $this->input->post('theme'),
                    'notifications_email' => $this->input->post('notifications_email') ? 1 : 0,
                    'notifications_browser' => $this->input->post('notifications_browser') ? 1 : 0
                ];
                
                $updated = $this->Preference_model->update($preferences->id, $pref_data);
                
                if ($updated) {
                    // Update session theme
                    $this->session->set_userdata('theme', $pref_data['theme']);
                    
                    // Set flash message
                    $this->session->set_flashdata('success', 'Preferences updated successfully.');
                    
                    // Log action
                    $this->log_library->info('Student updated preferences', [
                        'user_id' => $this->session->userdata('user_id')
                    ]);
                    
                    // Redirect to refresh
                    redirect('student/profile/preferences');
                } else {
                    $this->session->set_flashdata('error', 'Failed to update preferences. Please try again.');
                }
            }
        }
        
        // Set view data
        $data = [
            'title' => 'My Preferences',
            'student' => $student,
            'preferences' => $preferences
        ];
        
        // Render view
        $this->render('student/profile/preferences', $data);
    }
}