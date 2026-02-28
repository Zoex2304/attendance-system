<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\controllers\Theme.php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Theme Controller
 * Handles theme-related actions
 */
class Theme extends CI_Controller {
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct();
        $this->load->helper('theme');
        $this->load->library(['user_agent', 'form_validation']); // Added form_validation library
    }
    
    /**
     * Set theme
     * 
     * @param string $theme Theme name (light/dark/system)
     */
    public function set($theme) {
        // Validate theme
        if (!in_array($theme, ['light', 'dark', 'system'])) {
            $this->session->set_flashdata('error', 'Invalid theme selection.');
            redirect($this->agent->referrer() ?: base_url());
            return;
        }
        
        // Set theme in session
        $this->session->set_userdata('theme', $theme);
        
        // Update user preference if logged in
        if ($this->session->userdata('user_id')) {
            $this->load->model('Preference_model');
            
            try {
                // Get existing preference
                $preference = $this->Preference_model->get_by_user_id($this->session->userdata('user_id'));
                
                if ($preference) {
                    // Update existing preference
                    $this->Preference_model->update($preference->id, ['theme' => $theme]);
                } else {
                    // Create new preference - with error handling
                    $data = [
                        'user_id' => $this->session->userdata('user_id'),
                        'theme' => $theme
                    ];
                    
                    // Set validation rules manually to avoid issues
                    $this->form_validation->set_rules('user_id', 'User ID', 'required|numeric');
                    $this->form_validation->set_rules('theme', 'Theme', 'required|in_list[light,dark,system]');
                    
                    // Validate the data
                    foreach ($data as $key => $value) {
                        $_POST[$key] = $value;
                    }
                    
                    if ($this->form_validation->run() === FALSE) {
                        log_message('error', 'Theme preference validation failed: ' . validation_errors());
                    } else {
                        $this->Preference_model->insert($data);
                    }
                }
            } catch (Exception $e) {
                log_message('error', 'Error saving theme preference: ' . $e->getMessage());
                // Don't fail the theme change if preference saving fails
            }
        }
        
        // Set success flash message
        $this->session->set_flashdata('success', 'Theme changed successfully.');
        
        // Redirect back to previous page
        redirect($this->agent->referrer() ?: base_url());
    }
    
    /**
     * Toggle theme between light and dark
     */
    public function toggle() {
        $current_theme = $this->session->userdata('theme') ?: 'light';
        $new_theme = ($current_theme === 'light') ? 'dark' : 'light';
        
        // Redirect to set method
        redirect('theme/set/' . $new_theme);
    }
}