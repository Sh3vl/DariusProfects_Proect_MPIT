"""
Простые тесты для проверки AI сервисов
"""

import asyncio
import sys
import os

# Добавляем родительскую папку в путь для импорта
sys.path.append(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

from utils.database import db
from ai_services.ai_router import ai_router
from utils.logger import get_logger

logger = get_logger(__name__)


async def test_database():
    """Тест подключения к базе данных"""
    try:
        logger.info("🧪 Тестируем базу данных...")

        # Проверяем подключение
        is_connected = await db.check_connection()
        if is_connected:
            logger.success("✅ База данных: OK")
        else:
            logger.error("❌ База данных: FAILED")
            return False

        # Проверяем количество пользователей
        users = await db.fetch_one("SELECT COUNT(*) as count FROM users")
        logger.info(f"👥 Пользователей в базе: {users.get('count', 0)}")

        return True

    except Exception as e:
        logger.error(f"❌ Ошибка теста БД: {e}")
        return False


async def test_ai_providers():
    """Тест AI провайдеров"""
    try:
        logger.info("🤖 Тестируем AI провайдеров...")

        # Проверяем доступных провайдеров
        providers = await ai_router.get_available_providers()
        logger.info(f"🔍 Найдено провайдеров: {providers}")

        # Тестируем отправку сообщения (если есть настроенные провайдеры)
        available = [name for name, status in providers.items() if status]
        if available:
            test_provider = available[0]
            logger.info(f"📤 Тестируем сообщение через {test_provider}")

            result = await ai_router.send_message(
                message="Привет! Это тестовое сообщение.",
                provider=test_provider,
                user_id=1,
                create_session=True
            )

            if result["success"]:
                logger.success(f"✅ Ответ получен: {result['response'][:50]}...")
                return True
            else:
                logger.warning(f"⚠️ Ошибка AI: {result['error']}")
                return False
        else:
            logger.warning("⚠️ Нет настроенных AI провайдеров")
            return False

    except Exception as e:
        logger.error(f"❌ Ошибка теста AI: {e}")
        return False


async def test_full_chat_flow():
    """Тест полного цикла чата"""
    try:
        logger.info("🔄 Тестируем полный цикл чата...")

        # 1. Создаем сессию и отправляем первое сообщение
        result1 = await ai_router.send_message(
            message="Привет! Как дела?",
            provider="gigachat",
            user_id=1
        )

        if not result1["success"]:
            logger.warning(f"⚠️ Первое сообщение не отправлено: {result1['error']}")
            return False

        session_id = result1["session_id"]
        logger.info(f"✅ Создана сессия: {session_id}")

        # 2. Отправляем второе сообщение в ту же сессию
        result2 = await ai_router.send_message(
            message="Расскажи короткую историю",
            session_id=session_id,
            user_id=1
        )

        if not result2["success"]:
            logger.warning(f"⚠️ Второе сообщение не отправлено: {result2['error']}")
            return False

        logger.success("✅ Второе сообщение отправлено")

        # 3. Получаем историю чата
        history = await ai_router.get_chat_history(session_id, limit=10)
        logger.info(f"📜 История чата: {len(history)} сообщений")

        # 4. Получаем список сессий пользователя
        sessions = await ai_router.get_user_sessions(user_id=1, limit=5)
        logger.info(f"📂 Сессий пользователя: {len(sessions)}")

        return True

    except Exception as e:
        logger.error(f"❌ Ошибка теста полного цикла: {e}")
        return False


async def run_all_tests():
    """Запустить все тесты"""
    logger.info("🧪 Запуск всех тестов...")

    tests = [
        ("База данных", test_database),
        ("AI провайдеры", test_ai_providers),
        ("Полный цикл чата", test_full_chat_flow)
    ]

    results = {}

    for test_name, test_func in tests:
        try:
            logger.info(f"\n--- Тест: {test_name} ---")
            result = await test_func()
            results[test_name] = result

            if result:
                logger.success(f"✅ {test_name}: PASSED")
            else:
                logger.error(f"❌ {test_name}: FAILED")

        except Exception as e:
            logger.error(f"💥 {test_name}: ERROR - {e}")
            results[test_name] = False

    # Итоги
    logger.info("\n🏁 РЕЗУЛЬТАТЫ ТЕСТОВ:")
    passed = sum(1 for result in results.values() if result)
    total = len(results)

    for test_name, result in results.items():
        status = "✅ PASSED" if result else "❌ FAILED"
        logger.info(f"{test_name}: {status}")

    logger.info(f"\nИтого: {passed}/{total} тестов пройдено")

    if passed == total:
        logger.success("🎉 Все тесты пройдены!")
    else:
        logger.warning("⚠️ Некоторые тесты провалены")

    return passed == total


if __name__ == "__main__":
    asyncio.run(run_all_tests())
