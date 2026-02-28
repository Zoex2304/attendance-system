<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Class Attendance
 * @property Attendance_model $Attendance_model
 * @property Student_model $Student_model
 * @property Course_schedule_model $Course_schedule_model
 * @property CI_Form_validation $form_validation
 * @property CI_Input $input
 */
class Attendancee extends Admin_Controller {

    public function __construct() {
        parent::__construct();
        // Authentication check should be handled by Admin_Controller
        $this->load->model('Attendance_model', 'attendance_model');
        // Load other models needed for dropdowns in the modal
        $this->load->model('Student_model', 'student_model'); 
        $this->load->model('Course_schedule_model', 'course_schedule_model');
        $this->load->library('form_validation');
    }

    /**
     * Displays the main page for managing attendance records.
     */
    public function records() {
        $this->data['title'] = 'Attendance Records';
        
        // Data for dropdowns in the Add/Edit modal
        $this->data['students_options'] = $this->student_model->get_students_dropdown();
        $this->data['schedules_options'] = $this->course_schedule_model->get_schedules_dropdown();

        // The 'render' method from Admin_Controller handles header, footer, and passing data.
        $this->render('admin/attendance/records/index', $this->data);
    }

    /**
     * Provides data for DataTables via AJAX.
     */
    public function get_records_ajax() {
        if (!$this->input->is_ajax_request()) {
            exit('No direct script access allowed');
        }

        $list = $this->attendance_model->get_datatables();
        $data = [];
        foreach ($list as $record) {
            $row = [];
            // Checkbox for bulk actions
            $row[] = '<input type="checkbox" class="row-checkbox" value="' . $record->attendance_id . '">';
            
            // Data columns
            $row[] = date('d M Y, H:i', strtotime($record->attendance_time));
            $row[] = $record->student_name;
            $row[] = $record->nim;
            $row[] = $record->course_name;
            $row[] = $record->teacher_name;

            // Status badge
            $status_class = '';
            switch ($record->attendance_status) {
                case 'present': $status_class = 'bg-success'; break;
                case 'late': $status_class = 'bg-warning'; break;
                case 'absent': $status_class = 'bg-danger'; break;
                case 'excused': $status_class = 'bg-info'; break;
                default: $status_class = 'bg-secondary'; break;
            }
            $row[] = '<span class="badge ' . $status_class . '">' . ucfirst($record->attendance_status) . '</span>';
            
            $row[] = ucwords(str_replace('_', ' ', $record->attendance_method));

            // Action buttons
            $buttons = '<div class="btn-group">';
            $buttons .= '<button class="btn btn-sm btn-info viewBtn" data-id="' . $record->attendance_id . '" title="View"><i class="fas fa-eye"></i></button>';
            $buttons .= '<button class="btn btn-sm btn-primary editBtn" data-id="' . $record->attendance_id . '" title="Edit"><i class="fas fa-edit"></i></button>';
            $buttons .= '<button class="btn btn-sm btn-danger deleteBtn" data-id="' . $record->attendance_id . '" title="Delete"><i class="fas fa-trash"></i></button>';
            $buttons .= '</div>';
            $row[] = $buttons;

            $data[] = $row;
        }

        $output = [
            "draw" => $this->input->post('draw'),
            "recordsTotal" => $this->attendance_model->count_all(),
            "recordsFiltered" => $this->attendance_model->count_filtered(),
            "data" => $data,
        ];

        echo json_encode($output);
    }

    /**
     * Saves a new or edited attendance record.
     */
    public function save_record() {
        if (!$this->input->is_ajax_request()) {
            exit('No direct script access allowed');
        }

        $this->form_validation->set_rules('student_id', 'Student', 'required|numeric');
        $this->form_validation->set_rules('schedule_id', 'Course Schedule', 'required|numeric');
        $this->form_validation->set_rules('attendance_time', 'Attendance Time', 'required');
        $this->form_validation->set_rules('status', 'Status', 'required|in_list[present,late,absent,excused]');
        $this->form_validation->set_rules('attendance_method', 'Attendance Method', 'required');

        if ($this->form_validation->run() == FALSE) {
            $response = ['status' => 'error', 'errors' => validation_errors()];
        } else {
            $id = $this->input->post('attendance_id');
            $data = [
                'student_id' => $this->input->post('student_id'),
                'schedule_id' => $this->input->post('schedule_id'),
                'attendance_time' => $this->input->post('attendance_time'),
                'status' => $this->input->post('status'),
                'attendance_method' => $this->input->post('attendance_method'),
            ];

            if ($id) { // Update existing record
                $success = $this->attendance_model->update_record($id, $data);
                $message = 'Attendance record successfully updated.';
            } else { // Insert new record
                $success = $this->attendance_model->insert_record($data);
                $message = 'New attendance record successfully created.';
            }

            if ($success) {
                $response = ['status' => 'success', 'message' => $message];
            } else {
                $response = ['status' => 'error', 'message' => 'Failed to save the record to the database.'];
            }
        }

        echo json_encode($response);
    }

    /**
     * Gets details of a single record for the edit form.
     * @param int $id The record ID.
     */
    public function get_record_details($id) {
        if (!$this->input->is_ajax_request()) {
            exit('No direct script access allowed');
        }
        $record = $this->attendance_model->get_record_by_id($id);
        if ($record) {
            echo json_encode(['status' => 'success', 'record' => $record]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Record not found.']);
        }
    }
    
    /**
     * Gets full details of a single record from the view for the view modal.
     * @param int $id The record ID.
     */
    public function get_view_details($id) {
        if (!$this->input->is_ajax_request()) {
            exit('No direct script access allowed');
        }
        $record = $this->attendance_model->get_view_details($id);
        if ($record) {
            echo json_encode(['status' => 'success', 'record' => $record]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Record details not found.']);
        }
    }

    /**
     * Deletes a single attendance record.
     */
    public function delete_record() {
        if (!$this->input->is_ajax_request()) {
            exit('No direct script access allowed');
        }
        $id = $this->input->post('id');
        if ($this->attendance_model->delete_record($id)) {
            echo json_encode(['status' => 'success', 'message' => 'Record successfully deleted.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete record.']);
        }
    }
    
    /**
     * Deletes multiple attendance records in bulk.
     */
    public function bulk_delete() {
        if (!$this->input->is_ajax_request()) {
            exit('No direct script access allowed');
        }
        $ids = $this->input->post('ids');
        if (!empty($ids) && is_array($ids)) {
            $deleted_count = $this->attendance_model->delete_bulk($ids);
            if ($deleted_count > 0) {
                echo json_encode(['status' => 'success', 'message' => $deleted_count . ' records successfully deleted.']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Failed to delete records.']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'No record IDs provided.']);
        }
    }
}
