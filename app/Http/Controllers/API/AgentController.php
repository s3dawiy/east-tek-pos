<?php

namespace App\Http\Controllers\API;

use App\Models\Agent;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class AgentController extends Controller
{
    /**
     * Get paginated list of agents.
     */
    public function getAgentList(Request $request)
    {
        $columnName     = $request->columnName ?? 'id';
        $columnSortedBy = $request->columnSortedBy ?? 'desc';
        $limit          = $request->limit ?? 25;
        $offset         = $request->offset ?? 0;
        $searchValue    = $request->searchValue ?? '';

        $data = Agent::getAgentList($columnName, $columnSortedBy, $limit, $offset, $searchValue);

        return response()->json([
            'datarows' => $data['data'],
            'count'    => $data['count']
        ], 200);
    }

    /**
     * Get all agents for dropdown.
     */
    public function getAllAgents()
    {
        return response()->json(Agent::getAllAgents(), 200);
    }

    /**
     * Get single agent data.
     */
    public function getAgentData($id)
    {
        $agent = Agent::getAgentData($id);

        if (!$agent) {
            return response()->json(['message' => trans('lang.agent_not_found')], 404);
        }

        return response()->json($agent, 200);
    }

    /**
     * Store a new agent.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'         => 'required|string|max:255',
            'phone_number' => 'nullable|string|max:50',
            'address'      => 'nullable|string',
            'company'      => 'nullable|string|max:255',
            'discount'     => 'required|numeric|min:0|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $agent = Agent::create([
            'name'         => $request->name,
            'phone_number' => $request->phone_number,
            'address'      => $request->address,
            'company'      => $request->company,
            'discount'     => $request->discount,
            'created_by'   => Auth::id(),
        ]);

        return response()->json(['agent' => $agent, 'message' => trans('lang.agent_saved')], 200);
    }

    /**
     * Update an existing agent.
     */
    public function updateAgent(Request $request, $id)
    {
        $agent = Agent::find($id);

        if (!$agent) {
            return response()->json(['message' => trans('lang.agent_not_found')], 404);
        }

        $validator = Validator::make($request->all(), [
            'name'         => 'required|string|max:255',
            'phone_number' => 'nullable|string|max:50',
            'address'      => 'nullable|string',
            'company'      => 'nullable|string|max:255',
            'discount'     => 'required|numeric|min:0|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $agent->update([
            'name'         => $request->name,
            'phone_number' => $request->phone_number,
            'address'      => $request->address,
            'company'      => $request->company,
            'discount'     => $request->discount,
        ]);

        return response()->json(['agent' => $agent, 'message' => trans('lang.agent_updated')], 200);
    }

    /**
     * Delete an agent.
     */
    public function deleteAgent($id)
    {
        $agent = Agent::find($id);

        if (!$agent) {
            return response()->json(['message' => trans('lang.agent_not_found')], 404);
        }

        $agent->delete();

        return response()->json(['message' => trans('lang.agent_deleted')], 200);
    }
}
