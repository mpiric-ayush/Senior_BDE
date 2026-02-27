## Laravel ↔ Python AI Agent (Q&A Bot)

This repo contains:

- `laravel-ai-connector/`: Laravel UI that accepts a question and shows the answer
- `python-agent-service/`: FastAPI service that generates the answer (LLM or echo fallback)

### Run (Docker)

```bash
docker compose up --build
```

Open:

- **Laravel UI**: `http://localhost:8080/agent`
- **Python agent health**: `http://localhost:8000/healthz`

### Enable a real LLM (Groq)

Set environment variables before starting:

```bash
export LLM_PROVIDER=groq
export GROQ_API_KEY="YOUR_GROQ_API_KEY"
export GROQ_MODEL="llama-3.3-70b-versatile"
export AGENT_API_TOKEN="optional-shared-token"
docker compose up --build
```

If `AGENT_API_TOKEN` is set, Laravel will send `Authorization: Bearer ...` and the Python service will require it.

