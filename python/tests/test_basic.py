"""
Базовые тесты без AI токенов
"""

import asyncio
import sys
import os

sys.path.append(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

from utils.database import db
from utils.logger import get_logger
import httpx

logger = get_logger(__name__)


async def test_api_endpoints():
    """Тест API эндпоинтов"""
    base_url = "http://127.0.0.1:8000"

    try:
        async with httpx.AsyncClient() as client:

            # Тест главной страницы
            response = await client.get(f"{base_url}/")
            assert response.status_code == 200
            logger.success("✅ GET / - OK")

            # Тест проверки здоровья
            response = await client.get(f"{base_url}/health")
            assert response.status_code == 200
            data = response.json()
            logger.info(f"🏥 Health check: {data['status']}")
            logger.success("✅ GET /health - OK")

            # Тест списка провайдеров
            response = await client.get(f"{base_url}/providers")
            assert response.status_code == 200
            data = response.json()
            logger.info(f"🤖 Провайдеры: {data['providers']}")
            logger.success("✅ GET /providers - OK")

            # Тест эндпоинта
            response = await client.get(f"{base_url}/test")
            assert response.status_code == 200
            logger.success("✅ GET /test - OK")

            return True

    except Exception as e:
        logger.error(f"❌ Ошибка тестирования API: {e}")
        return False


async def test_simple_chat():
    """Тест отправки сообщения (ожидаем ошибку но проверяем структуру)"""
    base_url = "http://127.0.0.1:8000"

    try:
        async with httpx.AsyncClient() as client:
            response = await client.post(
                f"{base_url}/chat",
                json={
                    "message": "Привет!",
                    "provider": "gigachat",
                    "user_id": 1
                }
            )

            # Ожидаем 200 даже если AI не настроен
            assert response.status_code == 200
            data = response.json()

            # Проверяем структуру ответа
            assert "success" in data
            assert "response" in data
            assert "provider" in data

            logger.info(f"💬 Ответ чата: {data['response'][:100]}...")
            logger.success("✅ POST /chat - структура OK")

            return True

    except Exception as e:
        logger.error(f"❌ Ошибка тестирования чата: {e}")
        return False


async def main():
    """Запустить простые тесты"""
    logger.info("🧪 Запуск базовых тестов...")

    tests = [
        ("API эндпоинты", test_api_endpoints),
        ("Структура чата", test_simple_chat)
    ]

    results = []
    for test_name, test_func in tests:
        logger.info(f"\n--- {test_name} ---")
        try:
            result = await test_func()
            results.append(result)
            status = "✅ PASSED" if result else "❌ FAILED"
            logger.info(f"{test_name}: {status}")
        except Exception as e:
            logger.error(f"💥 {test_name}: ERROR - {e}")
            results.append(False)

    passed = sum(results)
    total = len(results)
    logger.info(f"\n🏁 Результат: {passed}/{total} тестов пройдено")

    if passed == total:
        logger.success("🎉 Все базовые тесты пройдены!")

    return passed == total


if __name__ == "__main__":
    print("🚨 ВАЖНО: Убедитесь что сервер запущен на http://127.0.0.1:8000")
    print("Запустите: python run_server.py")
    input("Нажмите Enter когда сервер будет запущен...")

    asyncio.run(main())