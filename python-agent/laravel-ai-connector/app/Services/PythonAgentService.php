<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Str;

class PythonAgentService
{
    public function execute(string $question, ?string $requestId = null): array
    {
        $requestId = $requestId ?: (string) Str::uuid();

        $baseUrl = (string) config('agent.base_url');
        $token = (string) config('agent.token');
        $timeoutSeconds = (int) config('agent.timeout_seconds', 20);
        $connectTimeoutSeconds = (int) config('agent.connect_timeout_seconds', 3);

        try {
            $client = Http::baseUrl($baseUrl)
                ->acceptJson()
                ->asJson()
                ->timeout($timeoutSeconds)
                ->connectTimeout($connectTimeoutSeconds)
                ->retry(
                    times: 2,
                    sleepMilliseconds: 250,
                    when: fn ($exception) => $exception instanceof RequestException
                )
                ->withHeaders([
                    'X-Request-Id' => $requestId,
                ]);

            if ($token !== '') {
                $client = $client->withToken($token);
            }

            $response = $client->post('/v1/generate-answer', [
                'question' => $question,
            ]);

            $response->throw();

            $json = $response->json();
            if (!is_array($json)) {
                return [
                    'error' => true,
                    'request_id' => $requestId,
                    'message' => 'Agent service returned invalid JSON',
                ];
            }

            $json['request_id'] = $json['request_id'] ?? $requestId;
            return $json;
        } catch (RequestException $e) {
            $status = $e->response?->status() ?? 500;
            $body = $e->response?->body() ?? 'No response from agent service';

            return [
                'error' => true,
                'request_id' => $requestId,
                'status' => $status,
                'message' => "Agent service failed ({$status}): " . $body,
            ];
        } catch (\Throwable $e) {
            return [
                'error' => true,
                'request_id' => $requestId,
                'message' => 'Unexpected error: ' . $e->getMessage(),
            ];
        }
    }
}