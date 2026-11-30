from __future__ import annotations

import os
from dataclasses import dataclass
from pathlib import Path

from dotenv import load_dotenv

SERVICE_ROOT = Path(__file__).resolve().parents[1]


@dataclass(frozen=True)
class Settings:
    bot_token: str
    admin_ids: frozenset[str]
    channel_id: str
    website_api_url: str
    website_api_token: str
    database_path: Path
    media_directory: Path
    post_chat: str
    post_instagram: str
    log_level: str


def load_settings() -> Settings:
    load_dotenv(SERVICE_ROOT / ".env")

    bot_token = os.getenv("TELEGRAM_BOT_TOKEN", "").strip()
    admin_ids = frozenset(
        value.strip()
        for value in os.getenv("TELEGRAM_ADMIN_IDS", "").split(",")
        if value.strip()
    )
    channel_id = os.getenv("TELEGRAM_CHANNEL_ID", "").strip()
    website_api_url = os.getenv("WEBSITE_API_URL", "https://meoxstore.com").strip().rstrip("/")
    website_api_token = os.getenv("WEBSITE_API_TOKEN", "").strip()

    missing = [
        name
        for name, value in (
            ("TELEGRAM_BOT_TOKEN", bot_token),
            ("TELEGRAM_ADMIN_IDS", ",".join(admin_ids)),
            ("TELEGRAM_CHANNEL_ID", channel_id),
            ("WEBSITE_API_TOKEN", website_api_token),
        )
        if not value
    ]
    if missing:
        raise RuntimeError("Missing required environment values: " + ", ".join(missing))

    if not website_api_url.startswith("https://"):
        raise RuntimeError("WEBSITE_API_URL must use HTTPS.")

    database_path = Path(os.getenv("BOT_DATABASE_PATH", "data/telegram-bot.sqlite3"))
    if not database_path.is_absolute():
        database_path = SERVICE_ROOT / database_path

    media_directory = Path(os.getenv("BOT_MEDIA_DIRECTORY", "data/media"))
    if not media_directory.is_absolute():
        media_directory = SERVICE_ROOT / media_directory

    return Settings(
        bot_token=bot_token,
        admin_ids=admin_ids,
        channel_id=channel_id,
        website_api_url=website_api_url,
        website_api_token=website_api_token,
        database_path=database_path,
        media_directory=media_directory,
        post_chat=os.getenv("TELEGRAM_POST_CHAT", "").strip(),
        post_instagram=os.getenv("TELEGRAM_POST_INSTAGRAM", "").strip(),
        log_level=os.getenv("LOG_LEVEL", "INFO").upper(),
    )
