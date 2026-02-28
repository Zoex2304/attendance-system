<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Admin Credits Controller
 * Handles credit hour definitions management
 */
class Credits extends Admin_Controller
{
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Load models
        $this->load->model([
            'Credit_definition_model',
            'Program_model'
        ]);

        // Load libraries
        $this->load->library(['form_validation']);
    }

    /**
     * Credit definitions list
     */
    public function index()
    {
        // Get credit definitions with program details
        $credits = $this->Credit_definition_model->get_all_with_program();

        // Set view data
        $data = [
            'title' => 'Credit Hour Definitions',
            'credits' => $credits
        ];

        // Render view
        $this->render('admin/credits/index', $data);
    }

    /**
     * Create new credit definition
     */
    public function create()
    {
        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('program_id', 'Program', 'required|numeric');
            $this->form_validation->set_rules('name', 'Name', 'required|max_length[50]');
            $this->form_validation->set_rules('credit_hours', 'Credit Hours', 'required|numeric');
            $this->form_validation->set_rules('minutes_per_credit', 'Minutes Per Credit', 'required|numeric');
            $this->form_validation->set_rules('description', 'Description', 'trim');

            if ($this->form_validation->run() === TRUE) {
                // Prepare credit data
                $credit_data = [
                    'program_id' => $this->input->post('program_id'),
                    'name' => $this->input->post('name'),
                    'credit_hours' => $this->input->post('credit_hours'),
                    'minutes_per_credit' => $this->input->post('minutes_per_credit'),
                    'description' => $this->input->post('description')
                ];

                // Insert credit definition
                $credit_id = $this->Credit_definition_model->insert($credit_data);

                if ($credit_id) {
                    $this->session->set_flashdata('success', 'Credit hour definition created successfully.');

                    // Log action
                    $this->log_library->info('Admin created credit hour definition', [
                        'admin_id' => $this->user->id,
                        'credit_id' => $credit_id
                    ]);

                    // Redirect to credit list
                    redirect('admin/credits');
                } else {
                    $this->session->set_flashdata('error', 'Failed to create credit hour definition. Please try again.');
                }
            }
        }

        // Get program options
        $program_options = $this->Program_model->get_dropdown_options();

        // Set view data
        $data = [
            'title' => 'Create Credit Hour Definition',
            'program_options' => $program_options
        ];

        // Render view
        $this->render('admin/credits/create', $data);
    }

    /**
     * Edit credit definition
     * 
     * @param int $id Credit definition ID
     */
    public function edit($id)
    {
        // Get credit definition details
        $credit = $this->Credit_definition_model->get($id, ['with' => ['program']]);

        if (!$credit) {
            $this->session->set_flashdata('error', 'Credit hour definition not found.');
            redirect('admin/credits');
        }

        // Handle form submission
        if ($this->input->method() === 'post') {
            // Set validation rules
            $this->form_validation->set_rules('program_id', 'Program', 'required|numeric');
            $this->form_validation->set_rules('name', 'Name', 'required|max_length[50]');
            $this->form_validation->set_rules('credit_hours', 'Credit Hours', 'required|numeric');
            $this->form_validation->set_rules('minutes_per_credit', 'Minutes Per Credit', 'required|numeric');
            $this->form_validation->set_rules('description', 'Description', 'trim');

            if ($this->form_validation->run() === TRUE) {
                // Prepare credit data
                $credit_data = [
                    'program_id' => $this->input->post('program_id'),
                    'name' => $this->input->post('name'),
                    'credit_hours' => $this->input->post('credit_hours'),
                    'minutes_per_credit' => $this->input->post('minutes_per_credit'),
                    'description' => $this->input->post('description')
                ];

                // Update credit definition
                $updated = $this->Credit_definition_model->update($id, $credit_data);

                if ($updated) {
                    $this->session->set_flashdata('success', 'Credit hour definition updated successfully.');

                    // Log action
                    $this->log_library->info('Admin updated credit hour definition', [
                        'admin_id' => $this->user->id,
                        'credit_id' => $id
                    ]);

                    // Redirect to credit list
                    redirect('admin/credits');
                } else {
                    $this->session->set_flashdata('error', 'Failed to update credit hour definition. Please try again.');
                }
            }
        }

        // Get program options
        $program_options = $this->Program_model->get_dropdown_options();

        // Set view data
        $data = [
            'title' => 'Edit Credit Hour Definition',
            'credit' => $credit,
            'program_options' => $program_options
        ];

        // Render view
        $this->render('admin/credits/edit', $data);
    }
    /**
     * Get credit definitions by program (AJAX)
     * Used in courses create/edit form
     */
    public function get_by_program()
    {
        // Check if this is an AJAX request
        if (!$this->input->is_ajax_request()) {
            show_404();
        }

        // Get program_id from POST
        $program_id = $this->input->post('program_id');

        if (!$program_id) {
            $this->output->set_status_header(400);
            $this->output->set_content_type('application/json');
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => 'Program ID is required'
            ]));
            return;
        }

        // Get credit definitions for this program
        $credit_definitions = $this->Credit_definition_model->get_by_program($program_id);

        // Return JSON response
        $this->output->set_content_type('application/json');
        $this->output->set_output(json_encode([
            'status' => 'success',
            'data' => $credit_definitions
        ]));
    }
    /**
     * Delete credit definition
     * 
     * @param int $id Credit definition ID
     */
    public function delete($id)
    {
        // Get credit definition
        $credit = $this->Credit_definition_model->get($id);

        if (!$credit) {
            $this->session->set_flashdata('error', 'Credit hour definition not found.');
            redirect('admin/credits');
        }

        // Delete credit definition
        $deleted = $this->Credit_definition_model->delete($id);

        if ($deleted) {
            $this->session->set_flashdata('success', 'Credit hour definition deleted successfully.');

            // Log action
            $this->log_library->info('Admin deleted credit hour definition', [
                'admin_id' => $this->user->id,
                'credit_id' => $id
            ]);
        } else {
            $this->session->set_flashdata('error', 'Failed to delete credit hour definition. Please try again.');
        }

        // Redirect to credit list
        redirect('admin/credits');
    }
}
