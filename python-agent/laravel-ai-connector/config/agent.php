<?php

return [
    'base_url' => rtrim((string) env('PYTHON_AGENT_URL', 'http://127.0.0.1:8000'), '/'),
    'token' => (string) env('PYTHON_AGENT_TOKEN', ''),
    'timeout_seconds' => (int) env('PYTHON_AGENT_TIMEOUT_SECONDS', 20),
    'connect_timeout_seconds' => (int) env('PYTHON_AGENT_CONNECT_TIMEOUT_SECONDS', 3),
];

