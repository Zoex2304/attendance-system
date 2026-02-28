<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Class Attendance_model
 * Handles database operations for attendance records.
 * It primarily uses the 'v_attendance_complete' view for reading data
 * and the 'attendance_records' table for writing data (create, update, delete).
 */
class Attendance_model extends CI_Model {

    // The view used for DataTables and reading comprehensive data
    private $view_name = 'v_attendance_complete';
    // The actual table for CUD (Create, Update, Delete) operations
    private $table_name = 'attendance_records';

    // --- DataTables Properties ---
    var $column_order = [
        null, // Checkbox for bulk actions
        'attendance_date',
        'student_name',
        'nim',
        'course_name',
        'teacher_name',
        'attendance_status',
        'attendance_method',
        null // Actions column
    ];
    var $column_search = [
        'student_name',
        'nim',
        'course_name',
        'teacher_name',
        'attendance_status',
        'attendance_method',
        'DATE_FORMAT(attendance_time, "%Y-%m-%d")' // Allows searching by date 'YYYY-MM-DD'
    ];
    var $order = ['attendance_time' => 'desc']; // Default order

    public function __construct() {
        parent::__construct();
        $this->load->database();
    }

    // --- DataTables Methods ---

    /**
     * Builds the base query for DataTables.
     * This query is used by get_datatables, count_filtered, and count_all.
     */
    private function _get_datatables_query() {
        $this->db->from($this->view_name);

        $i = 0;
        // Loop through searchable columns
        foreach ($this->column_search as $item) {
            // If there's a search value
            if ($this->input->post('search')['value']) {
                if ($i === 0) {
                    $this->db->group_start();
                    $this->db->like($item, $this->input->post('search')['value']);
                } else {
                    $this->db->or_like($item, $this->input->post('search')['value']);
                }
                if (count($this->column_search) - 1 == $i)
                    $this->db->group_end();
            }
            $i++;
        }

        // Handle ordering
        if ($this->input->post('order')) {
            $this->db->order_by($this->column_order[$this->input->post('order')['0']['column']], $this->input->post('order')['0']['dir']);
        } else if (isset($this->order)) {
            $order = $this->order;
            $this->db->order_by(key($order), $order[key($order)]);
        }
    }

    /**
     * Get data for DataTables.
     * @return array
     */
    function get_datatables() {
        $this->_get_datatables_query();
        if ($this->input->post('length') != -1) {
            $this->db->limit($this->input->post('length'), $this->input->post('start'));
        }
        $query = $this->db->get();
        return $query->result();
    }

    /**
     * Count filtered records for DataTables.
     * @return int
     */
    function count_filtered() {
        $this->_get_datatables_query();
        $query = $this->db->get();
        return $query->num_rows();
    }

    /**
     * Count all records in the view.
     * @return int
     */
    public function count_all() {
        $this->db->from($this->view_name);
        return $this->db->count_all_results();
    }
    
    // --- End DataTables Methods ---


    // --- CRUD Methods ---

    /**
     * Get a single attendance record by its ID from the base table.
     * @param int $id The ID of the attendance record.
     * @return object|null The record object or null if not found.
     */
    public function get_record_by_id($id) {
        $query = $this->db->get_where($this->table_name, ['id' => $id]);
        return $query->row();
    }
    
    /**
     * Get a single attendance record with all details from the view.
     * @param int $id The ID of the attendance record.
     * @return object|null The record object or null if not found.
     */
    public function get_view_details($id) {
        $query = $this->db->get_where($this->view_name, ['attendance_id' => $id]);
        return $query->row();
    }

    /**
     * Insert a new attendance record into the database.
     * @param array $data The data to insert.
     * @return int|bool The ID of the new record, or false on failure.
     */
    public function insert_record($data) {
        $this->db->insert($this->table_name, $data);
        return $this->db->insert_id();
    }

    /**
     * Update an existing attendance record.
     * @param int $id The ID of the record to update.
     * @param array $data The new data.
     * @return bool True on success, false on failure.
     */
    public function update_record($id, $data) {
        $this->db->where('id', $id);
        return $this->db->update($this->table_name, $data);
    }

    /**
     * Delete a single attendance record.
     * @param int $id The ID of the record to delete.
     * @return bool True on success, false on failure.
     */
    public function delete_record($id) {
        $this->db->where('id', $id);
        return $this->db->delete($this->table_name);
    }
    
    /**
     * Delete multiple records at once.
     * @param array $ids An array of record IDs to delete.
     * @return int The number of affected rows.
     */
    public function delete_bulk($ids) {
        if (is_array($ids) && count($ids) > 0) {
            $this->db->where_in('id', $ids);
            $this->db->delete($this->table_name);
            return $this->db->affected_rows();
        }
        return 0;
    }
}
