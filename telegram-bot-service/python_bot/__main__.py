from __future__ import annotations

import logging
import signal
import threading

from .bot_service import TelegramAccountBot
from .config import load_settings
from .database import Database
from .formatter import AccountListingFormatter
from .telegram_api import TelegramApi
from .website_api import WebsiteApi

logger = logging.getLogger("telegram_bot")
STOP_EVENT = threading.Event()


def _configure_logging(log_level: str) -> None:
    logging.basicConfig(
        level=getattr(logging, log_level, logging.INFO),
        format="%(asctime)s %(levelname)s %(name)s: %(message)s",
    )
    logging.getLogger("httpx").setLevel(logging.WARNING)
    logging.getLogger("httpcore").setLevel(logging.WARNING)


def _process_updates(bot: TelegramAccountBot, database: Database) -> None:
    while not STOP_EVENT.is_set():
        job = database.claim_update()
        if job is None:
            STOP_EVENT.wait(0.25)
            continue
        try:
            bot.handle_update(job["payload"])
            database.finish_update(job["update_id"])
        except Exception:
            logger.exception(
                "Telegram update %s failed (attempt %s).",
                job["update_id"],
                job["attempts"],
            )
            database.retry_update(job["update_id"], job["attempts"])


def _publish_listings(bot: TelegramAccountBot, database: Database) -> None:
    while not STOP_EVENT.is_set():
        job = database.claim_publish()
        if job is None:
            STOP_EVENT.wait(1)
            continue
        try:
            bot.publish_listing(job["draft_id"])
            database.complete_publish(job["id"])
        except Exception as error:
            logger.exception(
                "Telegram listing for draft %s failed (attempt %s).",
                job["draft_id"],
                job["attempts"],
            )
            database.retry_publish(
                job["id"], job["draft_id"], job["attempts"], str(error)
            )


def _poll_telegram(telegram: TelegramApi, database: Database) -> None:
    saved_offset = database.get_state("update_offset")
    offset = int(saved_offset) if saved_offset else None
    retry_delay = 1
    while not STOP_EVENT.is_set():
        try:
            updates = telegram.get_updates(offset)
            for update in updates:
                database.enqueue_update(update)
            if updates:
                offset = max(int(update["update_id"]) for update in updates) + 1
                database.set_state("update_offset", str(offset))
            retry_delay = 1
        except Exception:
            logger.exception("Telegram long polling failed; reconnecting.")
            STOP_EVENT.wait(retry_delay)
            retry_delay = min(retry_delay * 2, 30)


def main() -> None:
    settings = load_settings()
    _configure_logging(settings.log_level)
    settings.media_directory.mkdir(parents=True, exist_ok=True)
    database = Database(settings.database_path)
    database.recover_processing()
    telegram = TelegramApi(settings.bot_token, settings.media_directory)
    website = WebsiteApi(
        settings.website_api_url,
        settings.website_api_token,
        settings.media_directory,
    )
    bot = TelegramAccountBot(
        settings,
        database,
        telegram,
        website,
        AccountListingFormatter(),
    )

    def request_shutdown(signum: int, _frame: object) -> None:
        logger.info("Received signal %s; shutting down.", signum)
        STOP_EVENT.set()

    signal.signal(signal.SIGTERM, request_shutdown)
    signal.signal(signal.SIGINT, request_shutdown)
    workers: list[threading.Thread] = []
    try:
        telegram.delete_webhook()
        logger.info("Long polling started; Telegram webhook cleared.")
        workers = [
            threading.Thread(
                target=_process_updates,
                args=(bot, database),
                name="telegram-updates",
                daemon=True,
            ),
            threading.Thread(
                target=_publish_listings,
                args=(bot, database),
                name="telegram-publisher",
                daemon=True,
            ),
        ]
        for worker in workers:
            worker.start()
        _poll_telegram(telegram, database)
    finally:
        STOP_EVENT.set()
        for worker in workers:
            worker.join(timeout=360)
        telegram.close()
        website.close()


if __name__ == "__main__":
    main()
