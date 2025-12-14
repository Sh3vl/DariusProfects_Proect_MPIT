import httpx
import json
import asyncio
from typing import Dict, List, Optional, Any
from config.settings import Settings
from utils.logger import get_logger
from utils.database import db

settings = Settings()
logger = get_logger(__name__)


class AliceAIClient:
    """Клиент для работы с Alice AI (YandexGPT)"""

    def __init__(self):
        self.api_url = settings.ALICE_API_URL
        self.token = settings.ALICE_TOKEN
        self.headers = {
            "Authorization": f"Bearer {self.token}",
            "Content-Type": "application/json"
        }

    async def is_configured(self) -> bool:
        """Проверить, настроен ли клиент"""
        return bool(self.token and self.token.strip())

    async def send_message(self, message: str, session_id: str = None, user_id: int = None) -> Dict[str, Any]:
        """Отправить сообщение в Alice AI"""

        if not await self.is_configured():
            logger.warning("⚠️ Alice AI не настроен (нет токена)")
            return {
                "success": False,
                "error": "Alice AI не настроен. Добавьте ALICE_TOKEN в .env файл",
                "response": "Извините, Alice AI временно недоступен. Проверьте настройки API."
            }

        try:
            # Формируем запрос для Alice AI
            payload = {
                "model": "yandexgpt",
                "generation_options": {
                    "partial_results": False,
                    "temperature": 0.6,
                    "max_tokens": 2000
                },
                "messages": [
                    {
                        "role": "user",
                        "text": message
                    }
                ]
            }

            logger.info(f"🚀 Отправляем запрос в Alice AI: {message[:50]}...")

            # Отправляем запрос
            async with httpx.AsyncClient(timeout=30.0) as client:
                response = await client.post(
                    f"{self.api_url}/generate",
                    headers=self.headers,
                    json=payload
                )

                if response.status_code == 200:
                    data = response.json()
                    ai_response = data.get("result", {}).get("alternatives", [{}])[0].get("message", {}).get("text", "")
                    tokens_used = data.get("result", {}).get("usage", {}).get("total_tokens", 0)

                    logger.success(f"✅ Получен ответ от Alice AI: {ai_response[:50]}...")

                    # Сохраняем в базу данных
                    if session_id and user_id:
                        await self._save_to_database(session_id, user_id, message, ai_response, tokens_used)

                    return {
                        "success": True,
                        "response": ai_response,
                        "tokens_used": tokens_used,
                        "provider": "alice"
                    }

                else:
                    logger.error(f"❌ Ошибка Alice AI API: {response.status_code} - {response.text}")
                    return {
                        "success": False,
                        "error": f"Ошибка API: {response.status_code}",
                        "response": "Извините, произошла ошибка при обращении к Alice AI."
                    }

        except httpx.TimeoutException:
            logger.error("⏱️ Таймаут запроса к Alice AI")
            return {
                "success": False,
                "error": "Таймаут запроса",
                "response": "Извините, запрос занял слишком много времени. Попробуйте позже."
            }

        except Exception as e:
            logger.error(f"❌ Неожиданная ошибка Alice AI: {e}")
            return {
                "success": False,
                "error": str(e),
                "response": "Извините, произошла неожиданная ошибка."
            }

    async def _save_to_database(self, session_id: str, user_id: int, user_message: str,
                                ai_response: str, tokens_used: int):
        """Сохранить переписку в базу данных"""
        try:
            # Сохраняем сообщение пользователя
            await db.insert(
                "INSERT INTO ai_chat_messages (session_id, role, content, created_at) VALUES (%s, %s, %s, NOW())",
                {
                    'session_id': session_id,
                    'role': 'user',
                    'content': user_message
                }
            )

            # Сохраняем ответ AI
            await db.insert(
                "INSERT INTO ai_chat_messages (session_id, role, content, tokens_used, created_at) VALUES (%s, %s, %s, %s, NOW())",
                {
                    'session_id': session_id,
                    'role': 'assistant',
                    'content': ai_response,
                    'tokens_used': tokens_used
                }
            )

            # Логируем использование
            await db.insert(
                "INSERT INTO ai_usage_logs (user_id, provider, action_type, tokens_used, session_id, created_at) VALUES (%s, %s, %s, %s, %s, NOW())",
                {
                    'user_id': user_id,
                    'provider': 'alice',
                    'action_type': 'chat',
                    'tokens_used': tokens_used,
                    'session_id': session_id
                }
            )

            logger.debug(f"💾 Сохранили переписку в БД для сессии {session_id}")

        except Exception as e:
            logger.error(f"❌ Ошибка сохранения в БД: {e}")


# Создаем глобальный экземпляр
alice_client = AliceAIClient()