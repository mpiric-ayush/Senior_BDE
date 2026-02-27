from langchain_openai import ChatOpenAI
from langchain_core.prompts import ChatPromptTemplate
from langchain_core.output_parsers import StrOutputParser
from langchain.agents import create_react_agent, AgentExecutor
from langchain import hub

# Simple ReAct agent example (reason + act)
def create_agent():
    llm = ChatOpenAI(model="gpt-4o-mini", temperature=0)
    prompt = hub.pull("hwchase17/react")  # ReAct prompt template
    agent = create_react_agent(llm, [], prompt)  # Add tools if needed (e.g., for web search)
    return AgentExecutor(agent=agent, verbose=True)

agent_executor = create_agent()