"""
Фоновый воркер для обработки очереди задач
"""

import asyncio
import json
from typing import Dict, Any
from utils.database import db
from utils.logger import get_logger
from ai_services.ai_router import ai_router

logger = get_logger(__name__)


class QueueWorker:
    """Воркер для обработки фоновых задач"""

    def __init__(self):
        self.is_running = False
        self.check_interval = 5  # секунд

    async def start(self):
        """Запустить воркер"""
        if self.is_running:
            logger.warning("⚠️ Воркер уже запущен")
            return

        self.is_running = True
        logger.info("🔄 Запуск воркера очереди...")

        try:
            while self.is_running:
                await self.process_queue()
                await asyncio.sleep(self.check_interval)
        except Exception as e:
            logger.error(f"❌ Критическая ошибка воркера: {e}")
        finally:
            self.is_running = False
            logger.info("🛑 Воркер остановлен")

    async def stop(self):
        """Остановить воркер"""
        logger.info("🛑 Остановка воркера...")
        self.is_running = False

    async def process_queue(self):
        """Обработать задачи из очереди"""
        try:
            # Ищем необработанные задачи
            tasks = await db.fetch_all(
                """SELECT id, task_type, task_data, user_id, created_at 
                   FROM ai_queue 
                   WHERE status = 'pending' 
                   ORDER BY created_at ASC 
                   LIMIT 10"""
            )

            if not tasks:
                return  # Нет задач

            logger.info(f"📋 Найдено задач: {len(tasks)}")

            for task in tasks:
                await self.process_task(task)

        except Exception as e:
            logger.error(f"❌ Ошибка обработки очереди: {e}")

    async def process_task(self, task: Dict[str, Any]):
        """Обработать одну задачу"""
        task_id = task['id']
        task_type = task['task_type']

        try:
            # Отмечаем задачу как обрабатываемую
            await db.execute(
                "UPDATE ai_queue SET status = 'processing', updated_at = NOW() WHERE id = %s",
                {'id': task_id}
            )

            logger.info(f"🔄 Обрабатываем задачу {task_id} типа {task_type}")

            # Обрабатываем задачу по типу
            if task_type == 'ai_chat':
                await self._process_chat_task(task)
            elif task_type == 'ai_generation':
                await self._process_generation_task(task)
            else:
                logger.warning(f"⚠️ Неизвестный тип задачи: {task_type}")
                await self._mark_task_failed(task_id, "Неизвестный тип задачи")
                return

            # Отмечаем как выполненную
            await db.execute(
                """UPDATE ai_queue 
                                      SET status = 'completed', completed_at = NOW(), updated_at = NOW() 
                   WHERE id = %s""",
                {'id': task_id}
            )

            logger.success(f"✅ Задача {task_id} выполнена")

        except Exception as e:
            logger.error(f"❌ Ошибка выполнения задачи {task_id}: {e}")
            await self._mark_task_failed(task_id, str(e))

    async def _process_chat_task(self, task: Dict[str, Any]):
        """Обработать задачу чата"""
        try:
            task_data = json.loads(task['task_data'])

            result = await ai_router.send_message(
                message=task_data.get('message'),
                provider=task_data.get('provider', 'gigachat'),
                user_id=task['user_id'],
                session_id=task_data.get('session_id')
            )

            if not result['success']:
                raise Exception(result.get('error', 'Неизвестная ошибка AI'))

        except Exception as e:
            raise Exception(f"Ошибка чат-задачи: {e}")

    async def _process_generation_task(self, task: Dict[str, Any]):
        """Обработать задачу генерации контента"""
        try:
            task_data = json.loads(task['task_data'])

            # Здесь можно добавить специфичную логику для генерации
            result = await ai_router.send_message(
                message=task_data.get('prompt'),
                provider=task_data.get('provider', 'gigachat'),
                user_id=task['user_id']
            )

            if not result['success']:
                raise Exception(result.get('error', 'Неизвестная ошибка AI'))

        except Exception as e:
            raise Exception(f"Ошибка генерации: {e}")

    async def _mark_task_failed(self, task_id: int, error_message: str):
        """Отметить задачу как провалившуюся"""
        try:
            await db.execute(
                """UPDATE ai_queue 
                   SET status = 'failed', error_message = %s, updated_at = NOW() 
                   WHERE id = %s""",
                {'error_message': error_message, 'id': task_id}
            )
        except Exception as e:
            logger.error(f"❌ Не удалось отметить задачу как провалившуюся: {e}")

    async def add_task(self, task_type: str, task_data: Dict, user_id: int) -> int:
        """Добавить задачу в очередь"""
        try:
            task_id = await db.insert(
                """INSERT INTO ai_queue (task_type, task_data, user_id, status, created_at) 
                   VALUES (%s, %s, %s, 'pending', NOW())""",
                {
                    'task_type': task_type,
                    'task_data': json.dumps(task_data),
                    'user_id': user_id
                }
            )

            logger.info(f"📝 Добавлена задача {task_id} типа {task_type}")
            return task_id

        except Exception as e:
            logger.error(f"❌ Ошибка добавления задачи: {e}")
            raise

# Создаем глобальный экземпляр
queue_worker = QueueWorker()

# Функция для запуска воркера в отдельном процессе
async def run_worker():
    """Запустить воркер"""
    try:
        await queue_worker.start()
    except KeyboardInterrupt:
        logger.info("🛑 Получен сигнал остановки")
        await queue_worker.stop()

if __name__ == "__main__":
    asyncio.run(run_worker())