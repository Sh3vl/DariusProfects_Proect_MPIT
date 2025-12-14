import pymysql
import asyncio
from typing import Optional, Dict, Any, List
from contextlib import asynccontextmanager
from config.settings import Settings
from utils.logger import get_logger

# Инициализируем настройки и логгер
settings = Settings()
logger = get_logger(__name__)


class DatabaseError(Exception):
    """Кастомное исключение для ошибок БД"""
    pass


class Database:
    """Простой класс для работы с MySQL базой данных"""

    def __init__(self):
        self.connection_params = {
            'host': settings.DB_HOST,
            'port': settings.DB_PORT,
            'user': settings.DB_USER,
            'password': settings.DB_PASSWORD,
            'database': settings.DB_NAME,
            'charset': 'utf8mb4',
            'autocommit': False
        }

    @asynccontextmanager
    async def get_connection(self):
        """Контекстный менеджер для безопасной работы с соединением"""
        connection = None
        try:
            connection = pymysql.connect(**self.connection_params)
            logger.debug("🔌 Установлено соединение с БД")
            yield connection

        except pymysql.Error as e:
            logger.error(f"❌ Ошибка MySQL: {e}")
            if connection:
                connection.rollback()
            raise DatabaseError(f"Ошибка базы данных: {e}")

        except Exception as e:
            logger.error(f"❌ Неожиданная ошибка: {e}")
            if connection:
                connection.rollback()
            raise DatabaseError(f"Неожиданная ошибка: {e}")

        finally:
            if connection:
                connection.close()
                logger.debug("🔌 Соединение с БД закрыто")

    async def check_connection(self) -> bool:
        """Проверка подключения к базе данных"""
        try:
            async with self.get_connection() as conn:
                with conn.cursor() as cursor:
                    cursor.execute("SELECT 1")
                    result = cursor.fetchone()
                    return result[0] == 1
        except Exception as e:
            logger.error(f"❌ Проверка подключения провалена: {e}")
            return False

    async def fetch_all(self, query: str, params: Dict = None) -> List[Dict]:
        """Выполнить SELECT запрос и вернуть все результаты"""
        try:
            async with self.get_connection() as conn:
                with conn.cursor(pymysql.cursors.DictCursor) as cursor:
                    cursor.execute(query, params or {})
                    results = cursor.fetchall()
                    logger.debug(f"📊 Выполнен SELECT, найдено записей: {len(results)}")
                    return results

        except Exception as e:
            logger.error(f"❌ Ошибка SELECT запроса: {e}")
            raise DatabaseError(f"Ошибка выполнения запроса: {e}")

    async def fetch_one(self, query: str, params: Dict = None) -> Optional[Dict]:
        """Выполнить SELECT запрос и вернуть одну запись"""
        try:
            async with self.get_connection() as conn:
                with conn.cursor(pymysql.cursors.DictCursor) as cursor:
                    cursor.execute(query, params or {})
                    result = cursor.fetchone()
                    logger.debug(f"📊 Выполнен SELECT, найдена запись: {'Да' if result else 'Нет'}")
                    return result

        except Exception as e:
            logger.error(f"❌ Ошибка SELECT запроса: {e}")
            raise DatabaseError(f"Ошибка выполнения запроса: {e}")

    async def execute(self, query: str, params: Dict = None) -> int:
        """Выполнить INSERT/UPDATE/DELETE запрос"""
        try:
            async with self.get_connection() as conn:
                with conn.cursor() as cursor:
                    affected_rows = cursor.execute(query, params or {})
                    conn.commit()
                    logger.debug(f"✅ Выполнен запрос, затронуто строк: {affected_rows}")
                    return affected_rows

        except Exception as e:
            logger.error(f"❌ Ошибка выполнения запроса: {e}")
            raise DatabaseError(f"Ошибка выполнения запроса: {e}")

    async def insert(self, query: str, params: Dict = None) -> int:
        """Выполнить INSERT запрос и вернуть ID новой записи"""
        try:
            async with self.get_connection() as conn:
                with conn.cursor() as cursor:
                    # Используем %s вместо форматирования
                    cursor.execute(query, tuple(params.values()) if params else ())
                    conn.commit()
                    insert_id = cursor.lastrowid
                    logger.debug(f"✅ Выполнен INSERT, новый ID: {insert_id}")
                    return insert_id

        except Exception as e:
            logger.error(f"❌ Ошибка INSERT запроса: {e}")
            raise DatabaseError(f"Ошибка выполнения запроса: {e}")

        # Создаем глобальный экземпляр для использования в других модулях

db = Database()