<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\models\Qr_code_model.php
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
        'schedule_id',
        'qr_value',
        'random_code',
        'expires_at',
        'is_active'
    ];
    
    // Validation rules
    protected $rules = [
        'schedule_id' => 'required|numeric',
        'qr_value' => 'required',
        'random_code' => 'required',
        'expires_at' => 'required'
    ];
    
    // Relationships
    protected $with = [
        'schedule' => [
            'model' => 'Course_schedule_model',
            'type' => 'belongs_to',
            'foreign_key' => 'schedule_id'
        ]
    ];
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct();
        $this->load->model('Course_schedule_model');
        $this->load->model('Course_enrolment_model');
    }
    
    /**
     * Generate QR code for a schedule
     * 
     * @param int $schedule_id Schedule ID
     * @param int $expiry_minutes Minutes until expiration
     * @return object|bool QR code object or false on failure
     */
    public function generate_for_schedule($schedule_id, $expiry_minutes = 5) {
        // Validate schedule
        $schedule = $this->Course_schedule_model->get($schedule_id);
        if (!$schedule || !$schedule->is_active) {
            return false;
        }
        
        // Generate unique value for QR code
        $qr_value = $this->generate_unique_value();
        
        // Generate random code (6 digits)
        $random_code = $this->generate_random_code();
        
        // Calculate expiry time
        $expires_at = date('Y-m-d H:i:s', strtotime("+{$expiry_minutes} minutes"));
        
        // Deactivate existing active QR codes for this schedule
        $this->db->where('schedule_id', $schedule_id);
        $this->db->where('is_active', 1);
        $this->db->update($this->table, ['is_active' => 0]);
        
        // Create new QR code
        $qr_data = [
            'schedule_id' => $schedule_id,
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
     * @return array|bool Schedule ID and QR code ID or false on failure
     */
    public function verify_qr_value($qr_value) {
        // Log QR value for debugging
        log_message('debug', 'Verifying QR value: ' . substr($qr_value, 0, 20) . '...');
        
        try {
            // First, try to decode if it's a JSON string
            if (substr($qr_value, 0, 1) === '{' || substr($qr_value, 0, 1) === '[') {
                $decoded = json_decode($qr_value, true);
                
                // If we have a valid JSON with expected fields
                if (json_last_error() === JSON_ERROR_NONE && isset($decoded['schedule_id']) && isset($decoded['code'])) {
                    log_message('debug', 'QR value decoded as JSON: ' . print_r($decoded, true));
                    
                    // Look up QR code by schedule ID and random code
                    $this->db->select('*');
                    $this->db->from($this->table);
                    $this->db->where('schedule_id', $decoded['schedule_id']);
                    $this->db->where('random_code', $decoded['code']);
                    $this->db->where('is_active', 1);
                    $this->db->where('expires_at >', date('Y-m-d H:i:s'));
                    $query = $this->db->get();
                    $qr_code = $query->row();
                    
                    if ($qr_code) {
                        return [
                            'schedule_id' => $qr_code->schedule_id,
                            'qr_code_id' => $qr_code->id
                        ];
                    }
                    
                    // We didn't find a match with JSON data, but we'll continue to try direct lookup
                }
            }
            
            // Direct lookup by qr_value
            $qr_code = $this->get_by([
                'qr_value' => $qr_value,
                'is_active' => 1
            ]);
            
            // Check if QR code exists and is not expired
            if ($qr_code && strtotime($qr_code->expires_at) > time()) {
                return [
                    'schedule_id' => $qr_code->schedule_id,
                    'qr_code_id' => $qr_code->id
                ];
            }
            
            log_message('debug', 'QR code verification failed - not found or expired');
            return false;
            
        } catch (Exception $e) {
            log_message('error', 'Error in verify_qr_value: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Verify random code
     * 
     * @param string $code Random code
     * @param int $schedule_id Schedule ID
     * @return object|bool QR code object or false on failure
     */
    public function verify_random_code($code, $schedule_id) {
        // Get QR code by random code and schedule ID
        $qr_code = $this->get_by([
            'random_code' => $code,
            'schedule_id' => $schedule_id,
            'is_active' => 1
        ]);
        
        // Check if QR code exists and is not expired
        if ($qr_code && strtotime($qr_code->expires_at) > time()) {
            return $qr_code;
        }
        
        return false;
    }
    
    /**
     * Verify if student is enrolled for a schedule's course
     * 
     * @param int $student_id Student ID
     * @param int $schedule_id Schedule ID
     * @return bool True if enrolled, false otherwise
     */
    public function verify_student_enrollment($student_id, $schedule_id) {
        // Get schedule details
        $schedule = $this->Course_schedule_model->get($schedule_id);
        if (!$schedule) {
            return false;
        }
        
        // Check if student is enrolled in the course
        $this->load->model('Course_enrolment_model');
        return $this->Course_enrolment_model->is_enrolled(
            $student_id,
            $schedule->course_id,
            $schedule->academic_year,
            $schedule->semester,
            true, // active enrollment
            true  // approved enrollment
        );
    }
    
    /**
     * Get active QR code for schedule
     * 
     * @param int $schedule_id Schedule ID
     * @return object|bool QR code object or false if not found
     */
    public function get_active_for_schedule($schedule_id) {
        // Get active QR code for schedule
        $qr_code = $this->get_by([
            'schedule_id' => $schedule_id,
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
        
        // Add schedule ID and timestamp for uniqueness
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
    
    /**
     * Clean up expired QR codes
     * 
     * @return int Number of rows updated
     */
    public function cleanup_expired() {
        $this->db->where('expires_at <', date('Y-m-d H:i:s'));
        $this->db->where('is_active', 1);
        $this->db->update($this->table, ['is_active' => 0]);
        
        return $this->db->affected_rows();
    }
    
    /**
     * Deactivate all QR codes for a schedule
     * 
     * @param int $schedule_id Schedule ID
     * @return int Number of rows updated
     */
    public function deactivate_all_for_schedule($schedule_id) {
        $this->db->where('schedule_id', $schedule_id);
        $this->db->where('is_active', 1);
        $this->db->update($this->table, ['is_active' => 0]);
        
        return $this->db->affected_rows();
    }
    
    /**
     * Get QR code by ID with validation
     * 
     * @param int $qr_code_id QR code ID
     * @return object|bool QR code object or false if not valid
     */
    public function get_valid($qr_code_id) {
        $qr_code = $this->get($qr_code_id);
        
        if ($qr_code && $qr_code->is_active && strtotime($qr_code->expires_at) > time()) {
            return $qr_code;
        }
        
        return false;
    }

    /**
     * Get QR code statistics
     * 
     * @param int $schedule_id Schedule ID (optional)
     * @param int $days Number of days to look back (default 30)
     * @return array Statistics
     */
    public function get_statistics($schedule_id = null, $days = 30) {
        // Set date range
        $end_date = date('Y-m-d H:i:s');
        $start_date = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        
        // Base query
        $this->db->select('
            COUNT(*) as total_generated,
            SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as expired_count,
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_count,
            (
                SELECT COUNT(DISTINCT schedule_id) FROM ' . $this->table . '
                WHERE created_at BETWEEN "' . $start_date . '" AND "' . $end_date . '"
                ' . ($schedule_id ? 'AND schedule_id = ' . $schedule_id : '') . '
            ) as unique_schedules
        ');
        
        $this->db->from($this->table);
        $this->db->where('created_at BETWEEN "' . $start_date . '" AND "' . $end_date . '"');
        
        if ($schedule_id) {
            $this->db->where('schedule_id', $schedule_id);
        }
        
        $main_query = $this->db->get();
        $main_stats = $main_query->row();
        
        // Get usage stats - QR codes used for attendance
        $this->db->select('
            COUNT(*) as used_for_attendance
        ');
        $this->db->from('attendance_records');
        $this->db->join($this->table, $this->table . '.id = attendance_records.qr_code_id');
        $this->db->where('attendance_records.attendance_time BETWEEN "' . $start_date . '" AND "' . $end_date . '"');
        $this->db->where('attendance_records.attendance_method', 'qr_code');
        
        if ($schedule_id) {
            $this->db->where('attendance_records.schedule_id', $schedule_id);
        }
        
        $usage_query = $this->db->get();
        $usage_stats = $usage_query->row();
        
        // Get QR code generation by day
        $this->db->select('
            DATE(created_at) as generation_date,
            COUNT(*) as count
        ');
        $this->db->from($this->table);
        $this->db->where('created_at BETWEEN "' . $start_date . '" AND "' . $end_date . '"');
        
        if ($schedule_id) {
            $this->db->where('schedule_id', $schedule_id);
        }
        
        $this->db->group_by('generation_date');
        $this->db->order_by('generation_date', 'ASC');
        
        $daily_query = $this->db->get();
        $daily_stats = $daily_query->result();
        
        // Format daily stats
        $by_day = [];
        foreach ($daily_stats as $day) {
            $by_day[$day->generation_date] = (int)$day->count;
        }
        
        // Return statistics
        return [
            'total_generated' => (int)$main_stats->total_generated,
            'expired_count' => (int)$main_stats->expired_count,
            'active_count' => (int)$main_stats->active_count,
            'unique_schedules' => (int)$main_stats->unique_schedules,
            'used_for_attendance' => (int)$usage_stats->used_for_attendance,
            'by_day' => $by_day,
            'days_range' => $days
        ];
    }

    /**
     * Generate QR code for attendance
     * 
     * @param int $schedule_id Schedule ID
     * @param array $options Options for QR code
     * @return array QR code data with student info
     */
    public function generate_attendance_qr($schedule_id, $options = []) {
        // Default options
        $default_options = [
            'expiry_minutes' => 5,
            'include_course_info' => true,
            'include_enrolled_students' => true
        ];
        
        $options = array_merge($default_options, $options);
        
        // Generate QR code
        $qr_code = $this->generate_for_schedule($schedule_id, $options['expiry_minutes']);
        
        if (!$qr_code) {
            return false;
        }
        
        // Prepare response data
        $response = [
            'qr_code' => $qr_code,
            'json_data' => json_encode([
                'schedule_id' => $qr_code->schedule_id,
                'code' => $qr_code->random_code
            ]),
            'expires_in_seconds' => strtotime($qr_code->expires_at) - time()
        ];
        
        // Include course info if requested
        if ($options['include_course_info']) {
            $this->load->model('Course_schedule_model');
            $schedule = $this->Course_schedule_model->get($schedule_id, ['with' => ['course', 'teacher']]);
            
            if ($schedule) {
                $response['schedule'] = $schedule;
            }
        }
        
        // Include enrolled students if requested
        if ($options['include_enrolled_students']) {
            $this->load->model('Course_schedule_model');
            $enrolled_students = $this->Course_schedule_model->get_enrolled_students($schedule_id);
            
            $response['enrolled_students'] = $enrolled_students;
            $response['enrolled_count'] = count($enrolled_students);
            
            // Get students who already attended
            $this->db->select('student_id');
            $this->db->from('attendance_records');
            $this->db->where('schedule_id', $schedule_id);
            $attendance_query = $this->db->get();
            $attended_ids = [];
            
            foreach ($attendance_query->result() as $row) {
                $attended_ids[] = $row->student_id;
            }
            
            $response['attended_count'] = count($attended_ids);
        }
        
        return $response;
    }
}