<?php

namespace App\Http\Controllers;

use App\Services\PythonAgentService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AgentController extends Controller
{
    protected PythonAgentService $agentService;

    public function __construct(PythonAgentService $agentService)
    {
        $this->agentService = $agentService;
    }

    public function showForm(): View
    {
        return view('agent.form');
    }

    public function execute(Request $request)
    {
        $request->validate([
            'query' => 'required|string|min:3|max:1000',
        ]);

        $requestId = $request->header('X-Request-Id') ?: (string) Str::uuid();
        $query = (string) $request->input('query');

        $result = $this->agentService->execute($query, $requestId);

        if (isset($result['error']) && $result['error']) {
            return back()
                ->withInput()
                ->with('error', $result['message'] ?? 'Something went wrong')
                ->with('request_id', $result['request_id'] ?? $requestId);
        }

        return back()
            ->withInput()
            ->with('result', $result)
            ->with('query', $query)
            ->with('request_id', $result['request_id'] ?? $requestId);
    }
}