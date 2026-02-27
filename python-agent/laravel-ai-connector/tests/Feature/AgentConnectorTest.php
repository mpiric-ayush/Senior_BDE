<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AgentConnectorTest extends TestCase
{
    public function test_agent_form_renders(): void
    {
        $this->get('/agent')->assertOk();
    }

    public function test_agent_execute_posts_to_python_service_and_returns_answer(): void
    {
        Http::fake([
            'http://127.0.0.1:8000/v1/generate-answer' => Http::response([
                'answer' => 'Hello from agent',
                'request_id' => 'test-request-id',
                'model' => 'echo',
            ], 200),
        ]);

        $response = $this->post('/agent/execute', [
            'query' => 'Hello',
        ]);

        $response->assertRedirect('/agent');
        $response->assertSessionHas('result');
        $this->assertSame('Hello from agent', data_get(session('result'), 'answer'));
    }
}

