## Laravel AI Connector (UI)

This is a small Laravel web UI that sends a user question to the Python agent API and renders the answer.

### Routes

- `GET /agent`: Q&A form
- `POST /agent/execute`: validates input and calls the agent API

### Configuration

Environment variables:

- `PYTHON_AGENT_URL`: base URL of the Python agent service (default `http://127.0.0.1:8000`)
- `PYTHON_AGENT_TOKEN`: optional Bearer token shared with the Python service (`AGENT_API_TOKEN`)

### Run with Docker Compose (recommended)

From the repo root (one level above this folder):

```bash
docker compose up --build
```

Then open:

- Laravel UI: `http://localhost:8080/agent`
- Agent API health: `http://localhost:8000/healthz`

