<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class Agent extends BaseModel
{
    protected $fillable = [
        'name',
        'address',
        'phone_number',
        'company',
        'discount',
        'created_by',
    ];

    protected $casts = [
        'discount' => 'float',
        'created_by' => 'int',
    ];

    /**
     * Get a paginated list of agents with search support.
     */
    public static function getAgentList($columnName, $columnSortedBy, $limit, $offset, $searchValue)
    {
        $query = Agent::select('id', 'name', 'address', 'phone_number', 'company', 'discount', 'created_at');

        if (!empty($searchValue)) {
            $query->where(function ($q) use ($searchValue) {
                $q->where('name', 'LIKE', '%' . $searchValue . '%')
                  ->orWhere('phone_number', 'LIKE', '%' . $searchValue . '%')
                  ->orWhere('company', 'LIKE', '%' . $searchValue . '%');
            });
        }

        $count = $query->count();
        $data  = $query->orderBy($columnName, $columnSortedBy)->take($limit)->skip($offset)->get();

        return ['data' => $data, 'count' => $count];
    }

    /**
     * Get all agents for dropdown selection.
     */
    public static function getAllAgents()
    {
        return Agent::select('id', 'name', 'discount', 'phone_number', 'address', 'company')->get();
    }

    /**
     * Get single agent data by id.
     */
    public static function getAgentData($id)
    {
        return Agent::select('id', 'name', 'address', 'phone_number', 'company', 'discount')->find($id);
    }
}
