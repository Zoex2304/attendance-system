<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Admin Programs Controller
 * Handles program management for administrators
 */
class Programs extends Admin_Controller
{

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load required models
        $this->load->model([
            'Program_model',
            'Course_model',
            'Credit_definition_model'
        ]);

        // Load form validation library
        $this->load->library('form_validation');
    }

    /**
     * Program list
     */
    public function index()
    {
        // Get filters from query string
        $filters = [
            'name' => $this->input->get('name'),
            'code' => $this->input->get('code'),
            'is_active' => $this->input->get('is_active')
        ];

        // Set up pagination
        $page = $this->input->get('page') ? $this->input->get('page') : 1;
        $limit = 10;
        $offset = ($page - 1) * $limit;

        // Get programs with stats
        $programs_data = $this->Program_model->get_with_stats($filters, $limit, $offset);

        // Set view data
        $data = [
            'title' => 'Programs',
            'programs' => $programs_data['records'],
            'filters' => $filters,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total_records' => $programs_data['total'],
                'total_pages' => ceil($programs_data['total'] / $limit)
            ]
        ];

        // Render view
        $this->render('admin/programs/index', $data);
    }

    /**
     * Create new program
     */
    public function create()
    {
        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('name', 'Program Name', 'trim|required|max_length[100]');
            $this->form_validation->set_rules('code', 'Program Code', 'trim|required|max_length[20]|is_unique[programs.code]');
            $this->form_validation->set_rules('level', 'Program Level', 'trim|required');
            $this->form_validation->set_rules('duration_years', 'Duration (Years)', 'required|numeric');

            if ($this->form_validation->run() === TRUE) {
                // Prepare program data
                $program_data = [
                    'name' => $this->input->post('name'),
                    'code' => $this->input->post('code'),
                    'level' => $this->input->post('level'),
                    'duration_years' => $this->input->post('duration_years'),
                    'description' => $this->input->post('description'),
                    'is_active' => $this->input->post('is_active') ? 1 : 0
                ];

                // Insert program
                $program_id = $this->Program_model->insert($program_data);

                if ($program_id) {
                    $this->session->set_flashdata('success', 'Program created successfully.');

                    // Check if the user wants to define credits
                    if ($this->input->post('define_credits')) {
                        redirect('admin/credits/create_for_program/' . $program_id);
                    } else {
                        redirect('admin/programs');
                    }
                } else {
                    $this->session->set_flashdata('error', 'Failed to create program. Please try again.');
                }
            }
        }

        // Set view data
        $data = [
            'title' => 'Create Program',
            'program_levels' => [
                'undergraduate' => 'Undergraduate',
                'graduate' => 'Graduate',
                'doctorate' => 'Doctorate',
                'certificate' => 'Certificate',
                'diploma' => 'Diploma'
            ]
        ];

        // Render view
        $this->render('admin/programs/create', $data);
    }

    /**
     * Edit program
     * 
     * @param int $id Program ID
     */
    public function edit($id)
    {
        // Get program details
        $program = $this->Program_model->get($id);

        if (!$program) {
            $this->session->set_flashdata('error', 'Program not found.');
            redirect('admin/programs');
        }

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('name', 'Program Name', 'trim|required|max_length[100]');
            $this->form_validation->set_rules('code', 'Program Code', 'trim|required|max_length[20]|callback_check_code_unique[' . $id . ']');
            $this->form_validation->set_rules('level', 'Program Level', 'trim|required');
            $this->form_validation->set_rules('duration_years', 'Duration (Years)', 'required|numeric');

            if ($this->form_validation->run() === TRUE) {
                // Prepare program data
                $program_data = [
                    'name' => $this->input->post('name'),
                    'code' => $this->input->post('code'),
                    'level' => $this->input->post('level'),
                    'duration_years' => $this->input->post('duration_years'),
                    'description' => $this->input->post('description'),
                    'is_active' => $this->input->post('is_active') ? 1 : 0
                ];

                // Update program
                $updated = $this->Program_model->update($id, $program_data);

                if ($updated) {
                    $this->session->set_flashdata('success', 'Program updated successfully.');
                    redirect('admin/programs');
                } else {
                    $this->session->set_flashdata('error', 'Failed to update program. Please try again.');
                }
            }
        }

        // Get credit definitions for this program
        $credit_definitions = $this->Credit_definition_model->get_by_program($id);

        // Get courses for this program
        $courses = $this->Course_model->get_by_program($id);

        // Set view data
        $data = [
            'title' => 'Edit Program',
            'program' => $program,
            'program_levels' => [
                'undergraduate' => 'Undergraduate',
                'graduate' => 'Graduate',
                'doctorate' => 'Doctorate',
                'certificate' => 'Certificate',
                'diploma' => 'Diploma'
            ],
            'credit_definitions' => $credit_definitions,
            'courses' => $courses
        ];

        // Render view
        $this->render('admin/programs/edit', $data);
    }

    /**
     * View program details
     * 
     * @param int $id Program ID
     */
    public function view($id)
    {
        // Get program with full details
        $program = $this->Program_model->get_with_details($id);

        if (!$program) {
            $this->session->set_flashdata('error', 'Program not found.');
            redirect('admin/programs');
        }

        // Get credit definitions for this program
        $credit_definitions = $this->Credit_definition_model->get_by_program($id);

        // Get courses for this program
        $courses = $this->Course_model->get_by_program($id);

        // Set view data
        $data = [
            'title' => 'Program Details',
            'program' => $program,
            'credit_definitions' => $credit_definitions,
            'courses' => $courses
        ];

        // Render view
        $this->render('admin/programs/view', $data);
    }

    /**
     * Delete program
     * 
     * @param int $id Program ID
     */
    public function delete($id)
    {
        // Get program details
        $program = $this->Program_model->get($id);

        if (!$program) {
            $this->session->set_flashdata('error', 'Program not found.');
            redirect('admin/programs');
        }

        // Check if there are any courses for this program
        $this->db->where('program_id', $id);
        $courses_count = $this->db->count_all_results('courses');

        if ($courses_count > 0) {
            $this->session->set_flashdata('error', 'Cannot delete program with existing courses. Set it to inactive instead.');
            redirect('admin/programs');
        }

        // Check if there are any credit definitions for this program
        $this->db->where('program_id', $id);
        $credits_count = $this->db->count_all_results('credit_definitions');

        if ($credits_count > 0) {
            // Delete related credit definitions
            $this->db->where('program_id', $id)->delete('credit_definitions');
        }

        // Delete the program
        $deleted = $this->Program_model->delete($id);

        if ($deleted) {
            $this->session->set_flashdata('success', 'Program deleted successfully.');
        } else {
            $this->session->set_flashdata('error', 'Failed to delete program. Please try again.');
        }

        redirect('admin/programs');
    }

    /**
     * Check if program code is unique (for edit validation)
     * 
     * @param string $code Program code
     * @param int $id Program ID
     * @return bool True if unique, false otherwise
     */
    public function check_code_unique($code, $id)
    {
        $existing = $this->Program_model->get_by(['code' => $code]);

        if ($existing && $existing->id != $id) {
            $this->form_validation->set_message('check_code_unique', 'The {field} must be unique.');
            return FALSE;
        }

        return TRUE;
    }
}
