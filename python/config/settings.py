import os
from typing import List
from pydantic_settings import BaseSettings
from pydantic import Field
import pytz
from datetime import datetime


class Settings(BaseSettings):
    """Настройки приложения из .env файла"""

    # Основные настройки сервера
    DEBUG: bool = Field(default=True)
    HOST: str = Field(default="127.0.0.1")
    PORT: int = Field(default=8000)
    WORKERS: int = Field(default=1)

    # Настройки базы данных
    DB_HOST: str = Field(default="localhost")
    DB_PORT: int = Field(default=3306)
    DB_USER: str = Field(default="root")
    DB_PASSWORD: str = Field(default="")
    DB_NAME: str = Field(default="ai_content_platform")

    # Настройки AI сервисов
    GIGACHAT_TOKEN: str = Field(default="")
    GIGACHAT_API_URL: str = Field(default="https://gigachat.devices.sberbank.ru/api/v1")

    ALICE_TOKEN: str = Field(default="")
    ALICE_API_URL: str = Field(default="https://dialogs.yandex.net/api/v1")

    # Безопасность
    JWT_SECRET: str = Field(default="change-me-in-production")
    CORS_ORIGINS: List[str] = Field(default=["http://127.0.0.1:5500", "http://localhost:5500", "*"])
    ALLOWED_HOSTS: List[str] = Field(default=["*"])

    # Дополнительные настройки
    LOG_LEVEL: str = Field(default="DEBUG")
    REDIS_URL: str = Field(default="redis://localhost:6379")

    class Config:
        # Откуда читать настройки
        env_file = ".env"
        env_file_encoding = "utf-8"
        case_sensitive = True

    def get_timestamp(self) -> str:
        """Получить текущую временную метку (московское время)"""
        moscow_tz = pytz.timezone('Europe/Moscow')
        return datetime.now(moscow_tz).isoformat()

    @property
    def database_url(self) -> str:
        """Полный URL для подключения к MySQL"""
        return f"mysql+pymysql://{self.DB_USER}:{self.DB_PASSWORD}@{self.DB_HOST}:{self.DB_PORT}/{self.DB_NAME}"

    def is_production(self) -> bool:
        """Проверить, запущено ли в продакшене"""
        return not self.DEBUG