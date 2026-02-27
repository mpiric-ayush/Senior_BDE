from fastapi import FastAPI, HTTPException
from pydantic import BaseModel
from agent import agent_executor  # Import your agent

app = FastAPI(title="Python Agent API")

class QueryRequest(BaseModel):
    query: str

@app.post("/agent/execute")
async def execute_agent(request: QueryRequest):
    try:
        result = agent_executor.invoke({"input": request.query})
        return {"result": result["output"]}
    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))

if __name__ == "__main__":
    import uvicorn
    uvicorn.run(app, host="0.0.0.0", port=8000)