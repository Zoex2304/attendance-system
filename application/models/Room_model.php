<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Room_model extends MY_Model
{
    // Database table
    protected $table = 'rooms';

    // Fillable fields
    protected $fillable = [
        'building_id',
        'name',
        'room_number',
        'capacity',
        'room_type',
        'is_active',
        'notes'
    ];

    // Validation rules
    protected $rules = [
        'building_id' => 'required|numeric',
        'name' => 'required|max_length[50]',
        'room_number' => 'required|max_length[20]',
        'capacity' => 'numeric',
        'room_type' => 'in_list[classroom,lab,lecture_hall,office,other]',
        'is_active' => 'in_list[0,1]'
    ];

    // Relationships
    protected $with = [
        'building' => [
            'model' => 'Building_model',
            'type' => 'belongs_to',
            'foreign_key' => 'building_id'
        ],
        'schedules' => [
            'model' => 'Course_schedule_model',
            'type' => 'has_many',
            'foreign_key' => 'room_id'
        ]
    ];

    /**
     * Get rooms by building
     * 
     * @param int $building_id Building ID
     * @param bool $active_only Get only active rooms
     * @return array Rooms
     */
    public function get_by_building($building_id, $active_only = true)
    {
        $this->db->where('building_id', $building_id);

        if ($active_only) {
            $this->db->where('is_active', 1);
        }

        $this->db->order_by('room_number', 'ASC');
        return $this->db->get($this->table)->result();
    }

    /**
     * Get dropdown options
     * 
     * @param int $building_id Building ID to filter by (optional)
     * @param bool $include_empty Include empty option
     * @return array Dropdown options
     */
    public function get_dropdown_options($building_id = null, $include_empty = true)
    {
        $this->db->select('
            rooms.*,
            buildings.name as building_name,
            buildings.code as building_code
        ');
        $this->db->from($this->table);
        $this->db->join('buildings', 'buildings.id = rooms.building_id');
        $this->db->where('rooms.is_active', 1);

        if ($building_id) {
            $this->db->where('rooms.building_id', $building_id);
        }

        $this->db->order_by('buildings.name', 'ASC');
        $this->db->order_by('rooms.room_number', 'ASC');

        $rooms = $this->db->get()->result();

        $options = $include_empty ? ['' => '-- Select Room --'] : [];

        foreach ($rooms as $room) {
            $options[$room->id] = "{$room->building_name} - {$room->room_number}: {$room->name}" .
                ($room->capacity ? " ({$room->capacity} capacity)" : "");
        }

        return $options;
    }

    /**
     * Check if room number is unique within building
     * 
     * @param string $room_number Room number
     * @param int $building_id Building ID
     * @param int $exclude_id Room ID to exclude (for editing)
     * @return bool True if unique, false otherwise
     */
    public function is_room_number_unique($room_number, $building_id, $exclude_id = null)
    {
        $this->db->where('room_number', $room_number);
        $this->db->where('building_id', $building_id);

        if ($exclude_id) {
            $this->db->where('id !=', $exclude_id);
        }

        $count = $this->db->count_all_results($this->table);

        return $count === 0;
    }

    /**
     * Get rooms with usage data
     * 
     * @param array $filters Filters
     * @param int $limit Limit
     * @param int $offset Offset
     * @return array Rooms with usage data
     */
    public function get_with_usage_data($filters = [], $limit = 10, $offset = 0)
    {
        $this->db->select('
            rooms.*,
            buildings.name as building_name,
            buildings.code as building_code,
            (
                SELECT COUNT(*) FROM course_schedules
                WHERE course_schedules.room_id = rooms.id
            ) as schedule_count
        ');
        $this->db->from($this->table);
        $this->db->join('buildings', 'buildings.id = rooms.building_id');

        // Apply filters
        if (!empty($filters['building_id'])) {
            $this->db->where('rooms.building_id', $filters['building_id']);
        }

        if (!empty($filters['name'])) {
            $this->db->like('rooms.name', $filters['name']);
        }

        if (!empty($filters['room_number'])) {
            $this->db->like('rooms.room_number', $filters['room_number']);
        }

        if (!empty($filters['room_type'])) {
            $this->db->where('rooms.room_type', $filters['room_type']);
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('rooms.is_active', $filters['is_active']);
        }

        // Count total before applying limit
        $total = $this->db->count_all_results('', false);

        // Order by
        $this->db->order_by('buildings.name', 'ASC');
        $this->db->order_by('rooms.room_number', 'ASC');

        // Apply limit
        if ($limit) {
            $this->db->limit($limit, $offset);
        }

        $records = $this->db->get()->result();

        return [
            'records' => $records,
            'total' => $total
        ];
    }
}
