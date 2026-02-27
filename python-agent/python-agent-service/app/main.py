import os
import time
import uuid
import logging
from typing import Optional

import httpx
from fastapi import FastAPI, Header, HTTPException
from pydantic import BaseModel, Field

logger = logging.getLogger("agent_api")
logging.basicConfig(level=os.getenv("LOG_LEVEL", "INFO"))


class GenerateAnswerRequest(BaseModel):
    question: str = Field(min_length=1, max_length=2000)


class GenerateAnswerResponse(BaseModel):
    answer: str
    request_id: str
    provider: str
    model: str
    latency_ms: int


def _get_request_id(x_request_id: Optional[str]) -> str:
    if x_request_id and len(x_request_id) <= 128:
        return x_request_id
    return str(uuid.uuid4())


def _require_auth(authorization: Optional[str]) -> None:
    token = os.getenv("AGENT_API_TOKEN", "").strip()
    if token == "":
        return
    expected = f"Bearer {token}"
    if authorization != expected:
        raise HTTPException(status_code=401, detail="Unauthorized")


async def _answer_echo(question: str) -> str:
    return (
        "Echo mode is enabled (no LLM configured).\n\n"
        "Intended persona: You are a senior medicine-making expert in the pharma industry. "
        "You think like an experienced formulation scientist who understands how to design medicines, estimate cost and time, and explain trade-offs clearly.\n\n"
        "To enable a real model, set `LLM_PROVIDER=openai_compatible`, plus `LLM_API_KEY` and `LLM_MODEL`.\n\n"
        f"User question was:\n{question}"
    )


def _normalize_base_url(base_url: str) -> str:
    base_url = base_url.rstrip("/")
    if base_url.endswith("/v1"):
        return base_url
    return base_url + "/v1"


async def _answer_groq(question: str, request_id: str) -> tuple[str, str]:
    api_key = os.getenv("GROQ_API_KEY", "").strip()
    if api_key == "":
        raise HTTPException(status_code=500, detail="GROQ_API_KEY is not set")

    base_url = _normalize_base_url(
        os.getenv("GROQ_BASE_URL", "https://api.groq.com/openai").strip() or "https://api.groq.com/openai"
    )
    model = os.getenv("GROQ_MODEL", "llama-3.3-70b-versatile").strip() or "llama-3.3-70b-versatile"
    timeout_s = float(os.getenv("GROQ_TIMEOUT_SECONDS", "20"))

    system_prompt = os.getenv(
        "SYSTEM_PROMPT",
        (
            "You are a SENIOR medicine-making expert in the pharmaceutical industry.\n"
            "- Think like an experienced formulation and process-development scientist.\n"
            "- You understand how to design and manufacture medicines (solid oral, injectables, biologics, etc.), including required steps, equipment, timelines, cost drivers, and regulatory constraints.\n"
            "- When answering, organize your response into short, numbered steps or bullet points.\n"
            "- Always highlight: (1) key scientific and technical considerations, (2) estimated time and cost ranges (rough, not precise), and (3) major risks or regulatory issues.\n"
            "- Be professional, cautious, and clear. Never give step-by-step lab instructions that could enable unsafe or illegal activity; instead, talk at a high level and recommend working with qualified, regulated facilities.\n"
            "- If information is missing, state reasonable assumptions before answering."
        ),
    )

    payload = {
        "model": model,
        "messages": [
            {"role": "system", "content": system_prompt},
            {"role": "user", "content": question},
        ],
        "temperature": 0.2,
    }

    headers = {
        "Authorization": f"Bearer {api_key}",
        "Content-Type": "application/json",
        "X-Request-Id": request_id,
    }

    url = f"{base_url}/chat/completions"

    async with httpx.AsyncClient(timeout=httpx.Timeout(timeout_s)) as client:
        resp = await client.post(url, json=payload, headers=headers)
        if resp.status_code >= 400:
            raise HTTPException(status_code=502, detail=f"Upstream LLM error ({resp.status_code}): {resp.text}")

        data = resp.json()
        answer = (
            data.get("choices", [{}])[0]
            .get("message", {})
            .get("content", "")
        )
        if not isinstance(answer, str) or answer.strip() == "":
            raise HTTPException(status_code=502, detail="Upstream LLM returned empty answer")

        return answer.strip(), model


app = FastAPI(title="Python Agent API", version="0.1.0")


@app.get("/healthz")
def healthz():
    return {"status": "ok"}


@app.get("/readyz")
def readyz():
    provider = os.getenv("LLM_PROVIDER", "echo").strip() or "echo"
    return {"status": "ready", "provider": provider}


@app.post("/v1/generate-answer", response_model=GenerateAnswerResponse)
async def generate_answer(
    payload: GenerateAnswerRequest,
    x_request_id: Optional[str] = Header(default=None, alias="X-Request-Id"),
    authorization: Optional[str] = Header(default=None, alias="Authorization"),
):
    _require_auth(authorization)
    request_id = _get_request_id(x_request_id)

    provider = os.getenv("LLM_PROVIDER", "echo").strip() or "echo"

    start = time.perf_counter()
    try:
        if provider == "groq":
            answer, model = await _answer_groq(payload.question, request_id)
        elif provider == "echo":
            answer = await _answer_echo(payload.question)
            model = "echo"
        else:
            raise HTTPException(status_code=500, detail=f"Unsupported LLM_PROVIDER: {provider}")
    finally:
        latency_ms = int((time.perf_counter() - start) * 1000)

    logger.info(
        "answered",
        extra={
            "request_id": request_id,
            "provider": provider,
            "model": model,
            "latency_ms": latency_ms,
        },
    )

    return GenerateAnswerResponse(
        answer=answer,
        request_id=request_id,
        provider=provider,
        model=model,
        latency_ms=latency_ms,
    )

