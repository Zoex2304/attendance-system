<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * QR Code Model
 * Handles QR code generation and verification for attendance
 */
class Qr_code_model extends MY_Model {
    
    // Database table
    protected $table = 'qr_codes';
    
    // Fillable fields
    protected $fillable = [
        'session_id', 'qr_value', 'random_code', 'expires_at', 'is_active'
    ];
    
    // Validation rules
    protected $rules = [
        'session_id' => 'required|numeric',
        'qr_value' => 'required',
        'random_code' => 'required',
        'expires_at' => 'required'
    ];
    
    // Relationships
    protected $with = [
        'session' => [
            'model' => 'Attendance_session_model',
            'type' => 'belongs_to',
            'foreign_key' => 'session_id'
        ]
    ];
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct();
        $this->load->model('Attendance_session_model');
    }
    
    /**
     * Generate QR code for a session
     * 
     * @param int $session_id Session ID
     * @param int $expiry_minutes Minutes until expiration
     * @return object|bool QR code object or false on failure
     */
    public function generate_for_session($session_id, $expiry_minutes = 5) {
        // Validate session
        $session = $this->Attendance_session_model->get($session_id);
        if (!$session || !$session->is_active) {
            return false;
        }
        
        // Generate unique value for QR code
        $qr_value = $this->generate_unique_value();
        
        // Generate random code (6 digits)
        $random_code = $this->generate_random_code();
        
        // Calculate expiry time
        $expires_at = date('Y-m-d H:i:s', strtotime("+{$expiry_minutes} minutes"));
        
        // Deactivate existing active QR codes for this session
        $this->db->where('session_id', $session_id);
        $this->db->where('is_active', 1);
        $this->db->update($this->table, ['is_active' => 0]);
        
        // Create new QR code
        $qr_data = [
            'session_id' => $session_id,
            'qr_value' => $qr_value,
            'random_code' => $random_code,
            'expires_at' => $expires_at,
            'is_active' => 1
        ];
        
        $qr_id = $this->insert($qr_data);
        
        if ($qr_id) {
            return $this->get($qr_id);
        }
        
        return false;
    }
    
    /**
     * Verify QR code value
     * 
     * @param string $qr_value QR code value
     * @return array|bool Session ID and QR code ID or false on failure
     */
    public function verify_qr_value($qr_value) {
        // Get QR code by value
        $qr_code = $this->get_by([
            'qr_value' => $qr_value,
            'is_active' => 1
        ]);
        
        // Check if QR code exists and is not expired
        if ($qr_code && strtotime($qr_code->expires_at) > time()) {
            return [
                'session_id' => $qr_code->session_id,
                'qr_code_id' => $qr_code->id
            ];
        }
        
        return false;
    }
    
    /**
     * Verify random code
     * 
     * @param string $code Random code
     * @param int $session_id Session ID
     * @return object|bool QR code object or false on failure
     */
    public function verify_random_code($code, $session_id) {
        // Get QR code by random code and session ID
        $qr_code = $this->get_by([
            'random_code' => $code,
            'session_id' => $session_id,
            'is_active' => 1
        ]);
        
        // Check if QR code exists and is not expired
        if ($qr_code && strtotime($qr_code->expires_at) > time()) {
            return $qr_code;
        }
        
        return false;
    }
    
    /**
     * Get active QR code for session
     * 
     * @param int $session_id Session ID
     * @return object|bool QR code object or false if not found
     */
    public function get_active_for_session($session_id) {
        // Get active QR code for session
        $qr_code = $this->get_by([
            'session_id' => $session_id,
            'is_active' => 1
        ]);
        
        // Check if QR code exists and is not expired
        if ($qr_code && strtotime($qr_code->expires_at) > time()) {
            return $qr_code;
        }
        
        return false;
    }
    
    /**
     * Generate unique value for QR code
     * 
     * @return string Unique value
     */
    private function generate_unique_value() {
        // Generate random token
        $token = bin2hex(random_bytes(16));
        
        // Add session ID and timestamp for uniqueness
        return $token . '_' . time();
    }
    
    /**
     * Generate random code (6 digits)
     * 
     * @return string Random code
     */
    private function generate_random_code() {
        return str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    }
}