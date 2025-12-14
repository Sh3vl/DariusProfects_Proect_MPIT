from fastapi import FastAPI, HTTPException, Depends
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel
from typing import Optional, Dict, Any
import uvicorn
import asyncio

from config.settings import Settings
from utils.logger import get_logger
from utils.database import db
from ai_services.ai_router import ai_router

# Инициализация
settings = Settings()
logger = get_logger(__name__)

# Создаем FastAPI приложение
app = FastAPI(
    title="AI Content Platform",
    description="API для работы с различными AI сервисами",
    version="1.0.0",
    debug=settings.DEBUG
)

# Настраиваем CORS
app.add_middleware(
    CORSMiddleware,
    allow_origins=settings.CORS_ORIGINS,
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)


# Модели данных для API
class ChatRequest(BaseModel):
    message: str
    provider: Optional[str] = "gigachat"
    session_id: Optional[str] = None
    user_id: Optional[int] = 1  # Пока что по умолчанию


class ChatResponse(BaseModel):
    success: bool
    response: str
    session_id: str
    provider: str
    tokens_used: Optional[int] = None
    error: Optional[str] = None


# События приложения
@app.on_event("startup")
async def startup_event():
    """Выполняется при запуске приложения"""
    logger.info("🚀 Запуск AI Content Platform...")

    # Проверяем соединение с базой данных
    if await db.check_connection():
        logger.success("✅ База данных подключена")
    else:
        logger.error("❌ Не удалось подключиться к базе данных")
        raise Exception("Ошибка подключения к БД")

    # Проверяем доступных провайдеров
    providers = await ai_router.get_available_providers()
    logger.info(f"🤖 Доступные AI провайдеры: {providers}")


@app.on_event("shutdown")
async def shutdown_event():
    """Выполняется при остановке приложения"""
    logger.info("🛑 Остановка AI Content Platform...")


# API маршруты
@app.get("/")
async def root():
    """Главная страница API"""
    return {
        "message": "AI Content Platform API",
        "version": "1.0.0",
        "status": "running"
    }


@app.get("/health")
async def health_check():
    """Проверка состояния сервиса"""
    db_status = await db.check_connection()
    providers = await ai_router.get_available_providers()

    return {
        "status": "healthy" if db_status else "unhealthy",
        "database": db_status,
        "ai_providers": providers,
                "timestamp": settings.get_timestamp()
    }

@app.post("/chat", response_model=ChatResponse)
async def chat_with_ai(request: ChatRequest):
    """Отправить сообщение AI"""
    try:
        logger.info(f"💬 Новое сообщение: {request.message[:50]}...")

        # Отправляем сообщение через роутер
        result = await ai_router.send_message(
            message=request.message,
            provider=request.provider,
            user_id=request.user_id,
            session_id=request.session_id
        )

        if result["success"]:
            return ChatResponse(
                success=True,
                response=result["response"],
                session_id=result["session_id"],
                provider=result["provider"],
                tokens_used=result.get("tokens_used")
            )
        else:
            return ChatResponse(
                success=False,
                response=result["response"],
                session_id=result.get("session_id", ""),
                provider=request.provider,
                error=result.get("error")
            )

    except Exception as e:
        logger.error(f"❌ Ошибка в /chat: {e}")
        raise HTTPException(status_code=500, detail=str(e))

@app.get("/providers")
async def get_providers():
    """Получить список доступных AI провайдеров"""
    try:
        providers = await ai_router.get_available_providers()
        return {
            "providers": providers,
            "default": ai_router.default_provider
        }
    except Exception as e:
        logger.error(f"❌ Ошибка в /providers: {e}")
        raise HTTPException(status_code=500, detail=str(e))

@app.get("/sessions/{user_id}")
async def get_user_sessions(user_id: int):
    """Получить список сессий пользователя"""
    try:
        sessions = await ai_router.get_user_sessions(user_id)
        return {"sessions": sessions}
    except Exception as e:
        logger.error(f"❌ Ошибка в /sessions: {e}")
        raise HTTPException(status_code=500, detail=str(e))

@app.get("/chat/history/{session_id}")
async def get_chat_history(session_id: str, limit: int = 50):
    """Получить историю сообщений в сессии"""
    try:
        history = await ai_router.get_chat_history(session_id, limit)
        return {"history": history}
    except Exception as e:
        logger.error(f"❌ Ошибка в /chat/history: {e}")
        raise HTTPException(status_code=500, detail=str(e))

@app.get("/test")
async def test_endpoint():
    """Тестовый эндпоинт для проверки работы"""
    try:
        # Тестируем базу данных
        db_test = await db.fetch_one("SELECT COUNT(*) as count FROM users")

        return {
            "message": "Тест прошел успешно!",
            "database": "OK",
            "users_count": db_test.get("count", 0) if db_test else 0,
            "timestamp": settings.get_timestamp()
        }
    except Exception as e:
        logger.error(f"❌ Ошибка в /test: {e}")
        return {
            "message": "Тест провален",
            "error": str(e),
            "timestamp": settings.get_timestamp()
        }

# Запуск приложения
if __name__ == "__main__":
    uvicorn.run(
        "main:app",
        host=settings.HOST,
        port=settings.PORT,
        reload=settings.DEBUG,
        workers=1 if settings.DEBUG else settings.WORKERS
    )