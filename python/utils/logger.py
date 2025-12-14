import sys
import os
from loguru import logger
from pathlib import Path


def setup_logger():
    """Настройка системы логирования"""

    # Создаем папку для логов если её нет
    log_dir = Path("logs")
    log_dir.mkdir(exist_ok=True)

    # Убираем стандартный обработчик
    logger.remove()

    # Консольный вывод с красивым форматом
    logger.add(
        sys.stdout,
        format="<green>{time:HH:mm:ss}</green> | <level>{level: <8}</level> | <cyan>{name}</cyan> - <level>{message}</level>",
        level="DEBUG",
        colorize=True
    )

    # Файловое логирование
    logger.add(
        "logs/ai_service_{time:YYYY-MM-DD}.log",
        format="{time:YYYY-MM-DD HH:mm:ss} | {level: <8} | {name}:{function}:{line} - {message}",
        level="INFO",
        rotation="1 day",
        retention="7 days",
        compression="zip"
    )

    return logger


def get_logger(name: str = None):
    """Получить логгер для модуля"""
    if name:
        return logger.bind(name=name)
    return logger


# Инициализируем логгер при импорте
setup_logger()