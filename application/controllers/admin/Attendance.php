<?php
// Windows path: D:\xamp\htdocs\attendance-system\application\controllers\admin\Attendance.php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Admin Attendance Controller
 * Handles attendance management functionality
 */
class Attendance extends Admin_Controller {
    
    /**
     * Constructor
     */
    public function __construct() {
        parent::__construct();
        
        // Load models
        $this->load->model([
            'Course_model',
            'Student_model',
            'Attendance_session_model',
            'Attendance_record_model',
            'Qr_code_model'
        ]);
        
        // Load libraries
        $this->load->library(['form_validation', 'Qrcode_library']);
    }
    
    /**
     * Attendance index
     */
    public function index() {
        // Get active sessions
        $active_sessions = $this->Attendance_session_model->get_active_sessions();
        
        // Get today's sessions
        $today_sessions = $this->Attendance_session_model->get_sessions_for_today();
        
        // Get course options
        $course_options = $this->Course_model->get_dropdown_options(true);
        
        // Set view data
        $data = [
            'title' => 'Attendance Management',
            'active_sessions' => $active_sessions,
            'today_sessions' => $today_sessions,
            'course_options' => $course_options
        ];
        
        // Render view
        $this->render('admin/attendance/index', $data);
    }
    
    /**
     * Create attendance session
     */
    public function create_session() {
        // Check if form is submitted
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('course_id', 'Course', 'required|numeric');
            $this->form_validation->set_rules('session_name', 'Session Name', 'required|trim');
            $this->form_validation->set_rules('session_date', 'Session Date', 'required|trim');
            $this->form_validation->set_rules('start_time', 'Start Time', 'required|trim');
            $this->form_validation->set_rules('end_time', 'End Time', 'required|trim');
            $this->form_validation->set_rules('interval_minutes', 'QR Code Interval', 'required|numeric');
            
            if ($this->form_validation->run() === TRUE) {
                // Prepare session data
                $session_data = [
                    'course_id' => $this->input->post('course_id'),
                    'admin_id' => $this->user->details->id,
                    'session_name' => $this->input->post('session_name'),
                    'session_date' => $this->input->post('session_date'),
                    'start_time' => $this->input->post('start_time'),
                    'end_time' => $this->input->post('end_time'),
                    'interval_minutes' => $this->input->post('interval_minutes')
                ];
                
                // Create session
                $session_id = $this->Attendance_session_model->create_session($session_data);
                
                if ($session_id) {
                    // Set flash message
                    $this->session->set_flashdata('success', 'Attendance session created successfully.');
                    
                    // Log action
                    $this->log_library->info('Created attendance session', [
                        'session_id' => $session_id,
                        'course_id' => $session_data['course_id']
                    ]);
                    
                    // Redirect to session page
                    redirect('admin/attendance/session/' . $session_id);
                } else {
                    $this->session->set_flashdata('error', 'Failed to create attendance session.');
                }
            }
        }
        
        // Get course options
        $course_options = $this->Course_model->get_dropdown_options(true);
        
        // Set view data
        $data = [
            'title' => 'Create Attendance Session',
            'course_options' => $course_options
        ];
        
        // Render view
        $this->render('admin/attendance/create_session', $data);
    }
    
    /**
     * View attendance session
     * 
     * @param int $session_id Session ID
     */
    public function session($session_id) {
        // Get session with details
        $session = $this->Attendance_session_model->get_session_with_details($session_id);
        
        if (!$session) {
            show_error('Attendance session not found.');
        }
        
        // Get attendance records for this session
        $attendance_records = $this->Attendance_record_model->get_session_report($session_id);
        
        // Generate QR code if session is active
        $qr_code = null;
        $random_code = null;
        
        if ($session->is_active) {
            // Check if valid QR code exists
            $existing_qr = $this->Qr_code_model->get_valid_for_session($session_id);
            
            if ($existing_qr) {
                // Use existing QR code
                $qr_code = $existing_qr;
                $random_code = $existing_qr->random_code;
            } else {
                // Generate new QR code
                $new_qr = $this->Qr_code_model->generate_for_session($session_id, $session->interval_minutes);
                
                if ($new_qr) {
                    $qr_code = $new_qr;
                    $random_code = $new_qr->random_code;
                }
            }
        }
        
        // Set view data
        $data = [
            'title' => 'Attendance Session: ' . $session->session_name,
            'session' => $session,
            'attendance_records' => $attendance_records,
            'qr_code' => $qr_code,
            'random_code' => $random_code
        ];
        
        // Render view
        $this->render('admin/attendance/view_session', $data);
    }
    
    /**
     * Activate attendance session
     * 
     * @param int $session_id Session ID
     */
    public function activate_session($session_id) {
        // Activate session
        $activated = $this->Attendance_session_model->activate_session($session_id);
        
        if ($activated) {
            // Set flash message
            $this->session->set_flashdata('success', 'Attendance session activated successfully.');
            
            // Log action
            $this->log_library->info('Activated attendance session', ['session_id' => $session_id]);
        } else {
            $this->session->set_flashdata('error', 'Failed to activate attendance session.');
        }
        
        // Redirect back to session page
        redirect('admin/attendance/session/' . $session_id);
    }
    
    /**
     * Deactivate attendance session
     * 
     * @param int $session_id Session ID
     */
    public function deactivate_session($session_id) {
        // Deactivate session
        $deactivated = $this->Attendance_session_model->deactivate_session($session_id);
        
        if ($deactivated) {
            // Set flash message
            $this->session->set_flashdata('success', 'Attendance session deactivated successfully.');
            
            // Log action
            $this->log_library->info('Deactivated attendance session', ['session_id' => $session_id]);
        } else {
            $this->session->set_flashdata('error', 'Failed to deactivate attendance session.');
        }
        
        // Redirect back to session page
        redirect('admin/attendance/session/' . $session_id);
    }
    
    /**
     * Generate new QR code
     * 
     * @param int $session_id Session ID
     */
    public function generate_qr($session_id) {
        // Check if session is active
        if (!$this->Attendance_session_model->is_session_active($session_id)) {
            $this->session->set_flashdata('error', 'Cannot generate QR code for inactive session.');
            redirect('admin/attendance/session/' . $session_id);
        }
        
        // Generate new QR code
        $qr_code = $this->Qr_code_model->generate_for_session($session_id);
        
        if ($qr_code) {
            // Set flash message
            $this->session->set_flashdata('success', 'New QR code generated successfully.');
            
            // Log action
            $this->log_library->info('Generated new QR code', ['session_id' => $session_id, 'qr_code_id' => $qr_code->id]);
        } else {
            $this->session->set_flashdata('error', 'Failed to generate new QR code.');
        }
        
        // Redirect back to session page
        redirect('admin/attendance/session/' . $session_id);
    }
    
    /**
     * Record attendance by NIM input
     * 
     * @param int $session_id Session ID
     */
    public function record_by_nim() {
        // Check if form is submitted
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('session_id', 'Session', 'required|numeric');
            $this->form_validation->set_rules('nim', 'Student ID (NIM)', 'required|trim');
            
            if ($this->form_validation->run() === TRUE) {
                $session_id = $this->input->post('session_id');
                $nim = $this->input->post('nim');
                
                // Check if session is active
                if (!$this->Attendance_session_model->is_session_active($session_id)) {
                    $this->session->set_flashdata('error', 'Cannot record attendance for inactive session.');
                    redirect('admin/attendance/session/' . $session_id);
                }
                
                // Check if session is in time range
                if (!$this->Attendance_session_model->is_session_in_time_range($session_id)) {
                    $this->session->set_flashdata('error', 'Cannot record attendance outside session time range.');
                    redirect('admin/attendance/session/' . $session_id);
                }
                
                // Get student by NIM
                $student = $this->Student_model->get_by_nim($nim);
                
                if (!$student) {
                    $this->session->set_flashdata('error', 'Student with NIM ' . $nim . ' not found.');
                    redirect('admin/attendance/session/' . $session_id);
                }
                
                // Check if student has already attended this session
                if ($this->Attendance_record_model->has_attended($session_id, $student->id)) {
                    $this->session->set_flashdata('error', 'Student has already attended this session.');
                    redirect('admin/attendance/session/' . $session_id);
                }
                
                // Record attendance
                $attendance_data = [
                    'session_id' => $session_id,
                    'student_id' => $student->id,
                    'attendance_method' => 'nim_input',
                    'attendance_time' => date('Y-m-d H:i:s')
                ];
                
                $record_id = $this->Attendance_record_model->record_attendance($attendance_data);
                
                if ($record_id) {
                    // Set flash message
                    $this->session->set_flashdata('success', 'Attendance recorded successfully for ' . $student->full_name . '.');
                    
                    // Log action
                    $this->log_library->info('Recorded attendance by NIM input', [
                        'session_id' => $session_id,
                        'student_id' => $student->id,
                        'record_id' => $record_id
                    ]);
                } else {
                    $this->session->set_flashdata('error', 'Failed to record attendance.');
                }
                
                // Redirect back to session page
                redirect('admin/attendance/session/' . $session_id);
            }
        }
        
        // Redirect back to attendance index if direct access
        redirect('admin/attendance');
    }
    
    /**
     * Record attendance by random code
     */
    public function record_by_code() {
        // Check if form is submitted
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('session_id', 'Session', 'required|numeric');
            $this->form_validation->set_rules('code', 'Random Code', 'required|trim');
            $this->form_validation->set_rules('nim', 'Student ID (NIM)', 'required|trim');
            
            if ($this->form_validation->run() === TRUE) {
                $session_id = $this->input->post('session_id');
                $code = $this->input->post('code');
                $nim = $this->input->post('nim');
                
                // Check if session is active
                if (!$this->Attendance_session_model->is_session_active($session_id)) {
                    $this->output->set_content_type('application/json');
                    $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Session is not active.']));
                    return;
                }
                
                // Check if session is in time range
                if (!$this->Attendance_session_model->is_session_in_time_range($session_id)) {
                    $this->output->set_content_type('application/json');
                    $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Session is outside time range.']));
                    return;
                }
                
                // Verify random code
                $qr_code = $this->Qr_code_model->verify_random_code($code, $session_id);
                
                if (!$qr_code) {
                    $this->output->set_content_type('application/json');
                    $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Invalid or expired code.']));
                    return;
                }
                
                // Get student by NIM
                $student = $this->Student_model->get_by_nim($nim);
                
                if (!$student) {
                    $this->output->set_content_type('application/json');
                    $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Student with NIM ' . $nim . ' not found.']));
                    return;
                }
                
                // Check if student has already attended this session
                if ($this->Attendance_record_model->has_attended($session_id, $student->id)) {
                    $this->output->set_content_type('application/json');
                    $this->output->set_output(json_encode(['status' => 'error', 'message' => 'You have already attended this session.']));
                    return;
                }
                
                // Record attendance
                $attendance_data = [
                    'session_id' => $session_id,
                    'student_id' => $student->id,
                    'qr_code_id' => $qr_code->id,
                    'attendance_method' => 'random_code',
                    'attendance_time' => date('Y-m-d H:i:s')
                ];
                
                $record_id = $this->Attendance_record_model->record_attendance($attendance_data);
                
                if ($record_id) {
                    // Log action
                    $this->log_library->info('Recorded attendance by random code', [
                        'session_id' => $session_id,
                        'student_id' => $student->id,
                        'record_id' => $record_id
                    ]);
                    
                    $this->output->set_content_type('application/json');
                    $this->output->set_output(json_encode([
                        'status' => 'success', 
                        'message' => 'Attendance recorded successfully for ' . $student->full_name . '.'
                    ]));
                } else {
                    $this->output->set_content_type('application/json');
                    $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Failed to record attendance.']));
                }
            } else {
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Invalid form data.']));
            }
        } else {
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Invalid request method.']));
        }
    }
    
    /**
     * Record attendance by QR code
     */
    public function record_by_qr() {
        // Check if form is submitted via AJAX
        if ($this->input->is_ajax_request() && $this->input->method() === 'post') {
            // Get QR code data from request
            $qr_data = $this->input->post('qr_data');
            $nim = $this->input->post('nim');
            
            if (empty($qr_data) || empty($nim)) {
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Invalid QR code or NIM.']));
                return;
            }
            
            // Verify QR code
            $verified = $this->Qr_code_model->verify_qr_value($qr_data);
            
            if (!$verified) {
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Invalid or expired QR code.']));
                return;
            }
            
            $session_id = $verified['session_id'];
            $qr_code_id = $verified['qr_code_id'];
            
            // Check if session is active
            if (!$this->Attendance_session_model->is_session_active($session_id)) {
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Session is not active.']));
                return;
            }
            
            // Check if session is in time range
            if (!$this->Attendance_session_model->is_session_in_time_range($session_id)) {
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Session is outside time range.']));
                return;
            }
            
            // Get student by NIM
            $student = $this->Student_model->get_by_nim($nim);
            
            if (!$student) {
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Student with NIM ' . $nim . ' not found.']));
                return;
            }
            
            // Check if student has already attended this session
            if ($this->Attendance_record_model->has_attended($session_id, $student->id)) {
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode(['status' => 'error', 'message' => 'You have already attended this session.']));
                return;
            }
            
            // Record attendance
            $attendance_data = [
                'session_id' => $session_id,
                'student_id' => $student->id,
                'qr_code_id' => $qr_code_id,
                'attendance_method' => 'qr_code',
                'attendance_time' => date('Y-m-d H:i:s')
            ];
            
            $record_id = $this->Attendance_record_model->record_attendance($attendance_data);
            
            if ($record_id) {
                // Get session details for response
                $session = $this->Attendance_session_model->get_session_with_details($session_id);
                
                // Log action
                $this->log_library->info('Recorded attendance by QR code', [
                    'session_id' => $session_id,
                    'student_id' => $student->id,
                    'record_id' => $record_id
                ]);
                
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode([
                    'status' => 'success',
                    'message' => 'Attendance recorded successfully for ' . $student->full_name . '.',
                    'session' => [
                        'name' => $session->session_name,
                        'course' => $session->course->name,
                        'date' => date('d F Y', strtotime($session->session_date)),
                        'time' => date('H:i', strtotime($session->start_time)) . ' - ' . date('H:i', strtotime($session->end_time))
                    ]
                ]));
            } else {
                $this->output->set_content_type('application/json');
                $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Failed to record attendance.']));
            }
        } else {
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode(['status' => 'error', 'message' => 'Invalid request method.']));
        }
    }
    
    /**
     * Sessions list
     */
    public function sessions() {
        // Get filters from query string
        $filters = [
            'search' => $this->input->get('search'),
            'course_id' => $this->input->get('course_id'),
            'admin_id' => $this->input->get('admin_id'),
            'date_from' => $this->input->get('date_from'),
            'date_to' => $this->input->get('date_to'),
            'is_active' => $this->input->get('is_active')
        ];
        
        // Get pagination parameters
        $limit = 10;
        $page = $this->input->get('page') ? $this->input->get('page') : 1;
        $offset = ($page - 1) * $limit;
        
        // Get sessions with filters
        $sessions = $this->Attendance_session_model->get_sessions_with_filters($filters, $limit, $offset);
        $total = $this->Attendance_session_model->count_sessions_with_filters($filters);
        
        // Get options for filters
        $course_options = $this->Course_model->get_dropdown_options(true);
        
        // Set view data
        $data = [
            'title' => 'Attendance Sessions',
            'sessions' => $sessions,
            'total' => $total,
            'filters' => $filters,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total / $limit)
            ],
            'course_options' => $course_options
        ];
        
        // Render view
        $this->render('admin/attendance/sessions', $data);
    }
    
    /**
     * Records list
     */
    public function records() {
        // Get filters from query string
        $filters = [
            'search' => $this->input->get('search'),
            'session_id' => $this->input->get('session_id'),
            'student_id' => $this->input->get('student_id'),
            'course_id' => $this->input->get('course_id'),
            'date_from' => $this->input->get('date_from'),
            'date_to' => $this->input->get('date_to'),
            'attendance_method' => $this->input->get('attendance_method')
        ];
        
        // Get pagination parameters
        $limit = 10;
        $page = $this->input->get('page') ? $this->input->get('page') : 1;
        $offset = ($page - 1) * $limit;
        
        // Get records with filters
        $records = $this->Attendance_record_model->get_records_with_filters($filters, $limit, $offset);
        $total = $this->Attendance_record_model->count_records_with_filters($filters);
        
        // Get options for filters
        $course_options = $this->Course_model->get_dropdown_options(true);
        $session_options = [];
        
        if (!empty($filters['course_id'])) {
            // Get sessions for selected course
            $this->db->select('id, session_name, session_date');
            $this->db->from('attendance_sessions');
            $this->db->where('course_id', $filters['course_id']);
            $this->db->order_by('session_date', 'DESC');
            $this->db->order_by('start_time', 'DESC');
            $query = $this->db->get();
            $sessions = $query->result();
            
            foreach ($sessions as $session) {
                $session_options[$session->id] = $session->session_name . ' (' . date('d M Y', strtotime($session->session_date)) . ')';
            }
        }
        
        // Set view data
        $data = [
            'title' => 'Attendance Records',
            'records' => $records,
            'total' => $total,
            'filters' => $filters,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total / $limit)
            ],
            'course_options' => $course_options,
            'session_options' => $session_options,
            'method_options' => [
                '' => '-- All Methods --',
                'qr_code' => 'QR Code',
                'random_code' => 'Random Code',
                'nim_input' => 'NIM Input'
            ]
        ];
        
        // Render view
        $this->render('admin/attendance/records', $data);
    }
    
    /**
     * Export attendance report
     * 
     * @param int $session_id Session ID
     */
    public function export($session_id) {
        // Get session with details
        $session = $this->Attendance_session_model->get_session_with_details($session_id);
        
        if (!$session) {
            show_error('Attendance session not found.');
        }
        
        // Get attendance records for this session
        $attendance_records = $this->Attendance_record_model->get_session_report($session_id);
        
        // Load PHPSpreadsheet library
        $this->load->library('PHPExcel');
        
        // Create new PHPExcel object
        $objPHPExcel = new PHPExcel();
        
        // Set document properties
        $objPHPExcel->getProperties()->setCreator("Attendance System")
                                     ->setLastModifiedBy("Attendance System")
                                     ->setTitle("Attendance Report")
                                     ->setSubject("Attendance Report")
                                     ->setDescription("Attendance Report for " . $session->session_name);
        
        // Add header data
        $objPHPExcel->setActiveSheetIndex(0)
                    ->setCellValue('A1', 'Attendance Report')
                    ->setCellValue('A2', 'Course: ' . $session->course->name . ' (' . $session->course->code . ')')
                    ->setCellValue('A3', 'Session: ' . $session->session_name)
                    ->setCellValue('A4', 'Date: ' . date('d F Y', strtotime($session->session_date)))
                    ->setCellValue('A5', 'Time: ' . date('H:i', strtotime($session->start_time)) . ' - ' . date('H:i', strtotime($session->end_time)))
                    ->setCellValue('A7', 'No')
                    ->setCellValue('B7', 'NIM')
                    ->setCellValue('C7', 'Name')
                    ->setCellValue('D7', 'Time')
                    ->setCellValue('E7', 'Method');
        
        // Add attendance data
        $row = 8;
        $no = 1;
        
        foreach ($attendance_records as $record) {
            $objPHPExcel->setActiveSheetIndex(0)
                        ->setCellValue('A' . $row, $no)
                        ->setCellValue('B' . $row, $record->nim)
                        ->setCellValue('C' . $row, $record->full_name)
                        ->setCellValue('D' . $row, date('H:i:s', strtotime($record->attendance_time)))
                        ->setCellValue('E' . $row, ucwords(str_replace('_', ' ', $record->attendance_method)));
            
            $row++;
            $no++;
        }
        
        // Set column widths
        $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setWidth(5);
        $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(15);
        $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(30);
        $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth(12);
        $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setWidth(15);
        
        // Set styles
        $objPHPExcel->getActiveSheet()->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $objPHPExcel->getActiveSheet()->getStyle('A7:E7')->getFont()->setBold(true);
        $objPHPExcel->getActiveSheet()->getStyle('A7:E7')->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
        
        // Add summary
        $total_row = $row + 1;
        $objPHPExcel->setActiveSheetIndex(0)
                    ->setCellValue('A' . $total_row, 'Total Students: ' . count($attendance_records));
        
        // Rename worksheet
        $objPHPExcel->getActiveSheet()->setTitle('Attendance Report');
        
       // Set active sheet index to the first sheet
       $objPHPExcel->setActiveSheetIndex(0);
        
       // Redirect output to a client's web browser (Excel2007)
       header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
       header('Content-Disposition: attachment;filename="Attendance_Report_' . $session_id . '.xlsx"');
       header('Cache-Control: max-age=0');
       
       $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
       $objWriter->save('php://output');
       exit;
   }
   
   /**
    * Delete attendance record
    * 
    * @param int $record_id Record ID
    * @param int $session_id Session ID for redirect
    */
   public function delete_record($record_id, $session_id) {
       // Check if record exists
       $record = $this->Attendance_record_model->get($record_id);
       
       if (!$record) {
           $this->session->set_flashdata('error', 'Attendance record not found.');
           redirect('admin/attendance/session/' . $session_id);
       }
       
       // Delete record
       $deleted = $this->Attendance_record_model->delete($record_id);
       
       if ($deleted) {
           // Set flash message
           $this->session->set_flashdata('success', 'Attendance record deleted successfully.');
           
           // Log action
           $this->log_library->info('Deleted attendance record', [
               'record_id' => $record_id,
               'session_id' => $session_id
           ]);
       } else {
           $this->session->set_flashdata('error', 'Failed to delete attendance record.');
       }
       
       // Redirect back to session page
       redirect('admin/attendance/session/' . $session_id);
   }
   
   /**
    * Get sessions for course (AJAX)
    */
   public function get_sessions_for_course() {
       if (!$this->input->is_ajax_request()) {
           redirect('admin/attendance');
       }
       
       $course_id = $this->input->post('course_id');
       
       if (!$course_id) {
           echo json_encode([]);
           return;
       }
       
       // Get sessions for course
       $this->db->select('id, session_name, session_date');
       $this->db->from('attendance_sessions');
       $this->db->where('course_id', $course_id);
       $this->db->order_by('session_date', 'DESC');
       $this->db->order_by('start_time', 'DESC');
       $query = $this->db->get();
       $sessions = $query->result();
       
       $session_options = [];
       
       foreach ($sessions as $session) {
           $session_options[] = [
               'id' => $session->id,
               'text' => $session->session_name . ' (' . date('d M Y', strtotime($session->session_date)) . ')'
           ];
       }
       
       echo json_encode($session_options);
   }
}