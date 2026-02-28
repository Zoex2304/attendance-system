<?php
// Path: application/controllers/Cron.php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Cron Controller
 * Handles scheduled tasks that run via cron job
 */
class Cron extends CI_Controller {
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct();
        
        // Load models
        $this->load->model([
            'Attendance_session_model',
            'Qr_code_model'
        ]);
    }
    
    /**
     * Cleanup expired sessions and QR codes
     * This should be called via cron job every minute
     * Example cron entry: * * * * * php /path/to/index.php cron cleanup_expired_sessions
     */
    public function cleanup_expired_sessions() {
        // Check if running from CLI
        if (!$this->input->is_cli_request()) {
            show_error('This method can only be accessed via CLI');
        }
        
        // Get current date and time
        $current_date = date('Y-m-d');
        $current_time = date('H:i:s');
        
        // Find sessions that have ended
        $this->db->where("(session_date < '$current_date' OR (session_date = '$current_date' AND end_time < '$current_time'))");
        $this->db->where('is_active', 1); // Only process active sessions
        $query = $this->db->get('attendance_sessions');
        $expired_sessions = $query->result();
        
        // If there are expired sessions
        if (count($expired_sessions) > 0) {
            echo "Found " . count($expired_sessions) . " expired sessions to deactivate.\n";
            
            foreach ($expired_sessions as $session) {
                // Deactivate session
                $this->Attendance_session_model->update($session->id, ['is_active' => 0]);
                echo "Deactivated session ID: {$session->id} - {$session->session_name}\n";
                
                // Deactivate its QR codes
                $this->db->where('session_id', $session->id);
                $this->db->where('is_active', 1);
                $this->db->update('qr_codes', ['is_active' => 0]);
                
                echo "Deactivated QR codes for session ID: {$session->id}\n";
            }
            
            echo "Session cleanup completed.\n";
        } else {
            echo "No expired sessions found.\n";
        }
    }
}