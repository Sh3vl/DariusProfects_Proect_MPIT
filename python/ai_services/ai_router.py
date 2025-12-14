import uuid
from typing import Dict, List, Any, Optional
from config.settings import Settings
from utils.logger import get_logger
from utils.database import db
from ai_services.gigachat_client import gigachat_client
from ai_services.alice_ai_client import alice_client

settings = Settings()
logger = get_logger(__name__)


class AIRouter:
    """Роутер для управления различными AI сервисами"""

    def __init__(self):
        self.providers = {
            'gigachat': gigachat_client,
            'alice': alice_client
        }
        self.default_provider = 'gigachat'

    async def send_message(self,
                           message: str,
                           provider: str = None,
                           user_id: int = None,
                           session_id: str = None,
                           create_session: bool = True) -> Dict[str, Any]:
        """Отправить сообщение через выбранного AI провайдера"""

        # Определяем провайдера
        if not provider:
            provider = self.default_provider

        if provider not in self.providers:
            logger.error(f"❌ Неизвестный провайдер: {provider}")
            return {
                "success": False,
                "error": f"Неизвестный провайдер: {provider}",
                "response": "Извините, выбранный AI сервис недоступен."
            }

        try:
            # Создаем сессию если нужно
            if create_session and not session_id:
                session_id = await self._create_chat_session(user_id, provider)

            logger.info(f"🤖 Отправляем сообщение через {provider}")

            # Отправляем сообщение
            client = self.providers[provider]
            result = await client.send_message(
                message=message,
                session_id=session_id,
                user_id=user_id
            )

            # Добавляем информацию о сессии
            result['session_id'] = session_id
            result['provider'] = provider

            return result

        except Exception as e:
            logger.error(f"❌ Ошибка в AI Router: {e}")
            return {
                "success": False,
                "error": str(e),
                "response": "Извините, произошла ошибка при обработке запроса."
            }

    async def get_available_providers(self) -> Dict[str, bool]:
        """Получить список доступных провайдеров"""
        result = {}
        for name, client in self.providers.items():
            try:
                result[name] = await client.is_configured()
            except Exception as e:
                logger.error(f"❌ Ошибка проверки провайдера {name}: {e}")
                result[name] = False

        return result

    async def _create_chat_session(self, user_id: int, provider: str) -> str:
        """Создать новую сессию чата"""
        try:
            session_id = str(uuid.uuid4())

            await db.insert(
                """INSERT INTO ai_chat_sessions 
                   (id, user_id, provider, title, created_at) 
                   VALUES (%s, %s, %s, %s, NOW())""",
                {
                    'id': session_id,
                    'user_id': user_id,
                    'provider': provider,
                    'title': 'Новый чат'
                }
            )

            logger.debug(f"✅ Создана новая сессия: {session_id}")
            return session_id

        except Exception as e:
            logger.error(f"❌ Ошибка создания сессии: {e}")
            # Возвращаем временный ID если не удалось создать в БД
            return str(uuid.uuid4())

    async def get_chat_history(self, session_id: str, limit: int = 50) -> List[Dict]:
        """Получить историю чата"""
        try:
            messages = await db.fetch_all(
                """SELECT role, content, tokens_used, created_at 
                   FROM ai_chat_messages 
                   WHERE session_id = %s 
                   ORDER BY created_at ASC 
                   LIMIT %s""",
                {'session_id': session_id, 'limit': limit}
            )

            return messages

        except Exception as e:
            logger.error(f"❌ Ошибка получения истории чата: {e}")
            return []

    async def _create_chat_session(self, user_id: int, provider: str) -> str:
        """Создать новую сессию чата"""
        try:
            session_id = str(uuid.uuid4())

            await db.insert(
                """INSERT INTO ai_chat_sessions 
                   (id, user_id, provider, title, created_at) 
                   VALUES (%s, %s, %s, %s, NOW())""",
                (session_id, user_id, provider, 'Новый чат')  # Используем tuple вместо dict
            )

            logger.debug(f"✅ Создана новая сессия: {session_id}")
            return session_id

        except Exception as e:
            logger.error(f"❌ Ошибка создания сессии: {e}")
            # Возвращаем временный ID если не удалось создать в БД
            return str(uuid.uuid4())

# Создаем глобальный экземпляр
ai_router = AIRouter()