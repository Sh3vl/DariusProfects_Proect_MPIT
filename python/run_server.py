import asyncio
import uvicorn
from config.settings import Settings
from utils.logger import get_logger

logger = get_logger(__name__)
settings = Settings()


def main():
    """Запуск сервера"""
    try:
        logger.info("🚀 Запуск AI Content Platform сервера...")
        logger.info(f"🌐 Адрес: http://{settings.HOST}:{settings.PORT}")
        logger.info(f"🔧 Режим отладки: {settings.DEBUG}")

        uvicorn.run(
            "main:app",
            host=settings.HOST,
            port=settings.PORT,
            reload=settings.DEBUG,
            workers=1,
            log_level="debug" if settings.DEBUG else "info"
        )

    except KeyboardInterrupt:
        logger.info("🛑 Сервер остановлен пользователем")
    except Exception as e:
        logger.error(f"❌ Ошибка запуска сервера: {e}")


if __name__ == "__main__":
    main()