from __future__ import annotations

import json
import sqlite3
import time
from contextlib import contextmanager
from pathlib import Path
from typing import Any, Iterator

DEFAULT_CATEGORIES = {
    "sword": "Sword",
    "gun": "Gun",
    "fruit": "Fruit",
    "gamepass": "Gamepass",
    "perm": "Perm",
    "awaken": "Awaken",
    "race": "Race",
}

DEFAULT_ACCOUNT_VALUES: dict[str, Any] = {
    "account_status": "100% SAFE ANTI HB, NO VERIFIKASI",
    "status_label": "READY✅",
    "level": "-",
    "rod": "-",
    "money": "-",
    "aquarium_money": "-",
    "aquarium_exp": "-",
    "aquarium_item": "..",
    "fruit": "-",
    "melee": "-",
    "sword": "-",
    "gun": "-",
    "accessories": "-",
    "belly": "-",
    "fragment": "-",
    "race": "V3 HUMAN",
    "awaken": "-",
    "permanent": "-",
    "gamepass": "-",
    "stat_refund": 2,
}


class Database:
    def __init__(self, path: Path) -> None:
        self.path = path
        self.path.parent.mkdir(parents=True, exist_ok=True)
        self.initialize()

    @contextmanager
    def connect(self) -> Iterator[sqlite3.Connection]:
        connection = sqlite3.connect(self.path, timeout=30)
        connection.row_factory = sqlite3.Row
        connection.execute("PRAGMA busy_timeout = 30000")
        connection.execute("PRAGMA foreign_keys = ON")
        try:
            with connection:
                yield connection
        finally:
            connection.close()

    def initialize(self) -> None:
        with self.connect() as connection:
            connection.execute("PRAGMA journal_mode = WAL")
            connection.executescript(
                """
                CREATE TABLE IF NOT EXISTS bot_state (
                    key TEXT PRIMARY KEY,
                    value TEXT NOT NULL
                );
                CREATE TABLE IF NOT EXISTS telegram_updates (
                    update_id INTEGER PRIMARY KEY,
                    payload TEXT NOT NULL,
                    status TEXT NOT NULL DEFAULT 'pending',
                    attempts INTEGER NOT NULL DEFAULT 0,
                    available_at REAL NOT NULL DEFAULT 0,
                    created_at REAL NOT NULL
                );
                CREATE INDEX IF NOT EXISTS telegram_updates_ready
                    ON telegram_updates(status, available_at, update_id);
                CREATE TABLE IF NOT EXISTS account_drafts (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    external_id TEXT NOT NULL UNIQUE,
                    telegram_user_id TEXT NOT NULL,
                    chat_id TEXT NOT NULL,
                    status TEXT NOT NULL DEFAULT 'active',
                    step TEXT NOT NULL DEFAULT 'game',
                    data TEXT NOT NULL,
                    images TEXT NOT NULL DEFAULT '[]',
                    processed_message_ids TEXT NOT NULL DEFAULT '[]',
                    last_update_id INTEGER,
                    channel_media_offset INTEGER NOT NULL DEFAULT 0,
                    channel_text_sent INTEGER NOT NULL DEFAULT 0,
                    product_id INTEGER,
                    product_url TEXT,
                    created_at REAL NOT NULL,
                    updated_at REAL NOT NULL
                );
                CREATE INDEX IF NOT EXISTS account_drafts_user_status
                    ON account_drafts(telegram_user_id, status, id);
                CREATE TABLE IF NOT EXISTS account_items (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    category TEXT NOT NULL,
                    name TEXT NOT NULL,
                    emoji TEXT,
                    UNIQUE(category, name)
                );
                CREATE INDEX IF NOT EXISTS account_items_category
                    ON account_items(category, name);
                CREATE TABLE IF NOT EXISTS store_settings (
                    id INTEGER PRIMARY KEY CHECK(id = 1),
                    account_defaults TEXT NOT NULL DEFAULT '{}',
                    account_rates TEXT NOT NULL DEFAULT '{}',
                    account_categories TEXT NOT NULL DEFAULT '{}'
                );
                CREATE TABLE IF NOT EXISTS pending_inputs (
                    telegram_user_id TEXT PRIMARY KEY,
                    payload TEXT NOT NULL,
                    expires_at REAL NOT NULL
                );
                CREATE TABLE IF NOT EXISTS publish_jobs (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    draft_id INTEGER NOT NULL UNIQUE,
                    status TEXT NOT NULL DEFAULT 'pending',
                    attempts INTEGER NOT NULL DEFAULT 0,
                    available_at REAL NOT NULL DEFAULT 0,
                    last_error TEXT,
                    created_at REAL NOT NULL,
                    FOREIGN KEY(draft_id) REFERENCES account_drafts(id)
                );
                CREATE INDEX IF NOT EXISTS publish_jobs_ready
                    ON publish_jobs(status, available_at, id);
                """
            )
            connection.execute(
                "INSERT OR IGNORE INTO store_settings (id) VALUES (1)"
            )

    def get_state(self, key: str, default: str = "") -> str:
        with self.connect() as connection:
            row = connection.execute(
                "SELECT value FROM bot_state WHERE key = ?", (key,)
            ).fetchone()
        return str(row["value"]) if row else default

    def set_state(self, key: str, value: str) -> None:
        with self.connect() as connection:
            connection.execute(
                """
                INSERT INTO bot_state (key, value) VALUES (?, ?)
                ON CONFLICT(key) DO UPDATE SET value = excluded.value
                """,
                (key, value),
            )

    def enqueue_update(self, payload: dict[str, Any]) -> None:
        update_id = int(payload["update_id"])
        with self.connect() as connection:
            connection.execute(
                """
                INSERT OR IGNORE INTO telegram_updates
                    (update_id, payload, created_at)
                VALUES (?, ?, ?)
                """,
                (update_id, json.dumps(payload, ensure_ascii=False), time.time()),
            )

    def claim_update(self) -> dict[str, Any] | None:
        now = time.time()
        with self.connect() as connection:
            connection.execute("BEGIN IMMEDIATE")
            row = connection.execute(
                """
                SELECT update_id, payload, attempts
                FROM telegram_updates
                WHERE status = 'pending' AND available_at <= ?
                ORDER BY update_id LIMIT 1
                """,
                (now,),
            ).fetchone()
            if row is None:
                return None
            connection.execute(
                """
                UPDATE telegram_updates
                SET status = 'processing', attempts = attempts + 1
                WHERE update_id = ?
                """,
                (row["update_id"],),
            )
        return {
            "update_id": int(row["update_id"]),
            "payload": json.loads(row["payload"]),
            "attempts": int(row["attempts"]) + 1,
        }

    def finish_update(self, update_id: int) -> None:
        with self.connect() as connection:
            connection.execute(
                "UPDATE telegram_updates SET status = 'processed' WHERE update_id = ?",
                (update_id,),
            )

    def retry_update(self, update_id: int, attempts: int) -> None:
        delay = (5, 15, 60, 120)[min(max(attempts - 1, 0), 3)]
        status = "failed" if attempts >= 5 else "pending"
        with self.connect() as connection:
            connection.execute(
                """
                UPDATE telegram_updates
                SET status = ?, available_at = ?
                WHERE update_id = ?
                """,
                (status, time.time() + delay, update_id),
            )

    def recover_processing(self) -> None:
        with self.connect() as connection:
            connection.execute(
                "UPDATE telegram_updates SET status = 'pending' WHERE status = 'processing'"
            )
            connection.execute(
                "UPDATE publish_jobs SET status = 'pending' WHERE status = 'processing'"
            )

    def current_settings(self) -> dict[str, dict[str, Any]]:
        with self.connect() as connection:
            row = connection.execute(
                "SELECT account_defaults, account_rates, account_categories "
                "FROM store_settings WHERE id = 1"
            ).fetchone()
        assert row is not None
        return {
            "account_defaults": json.loads(row["account_defaults"]),
            "account_rates": json.loads(row["account_rates"]),
            "account_categories": {
                **DEFAULT_CATEGORIES,
                **json.loads(row["account_categories"]),
            },
        }

    def update_setting(self, field: str, value: dict[str, Any]) -> None:
        allowed = {
            "account_defaults": "account_defaults",
            "account_rates": "account_rates",
            "account_categories": "account_categories",
        }
        column = allowed.get(field)
        if column is None:
            raise ValueError(f"Unsupported setting: {field}")
        encoded = json.dumps(value, ensure_ascii=False)
        with self.connect() as connection:
            connection.execute(
                f"UPDATE store_settings SET {column} = ? WHERE id = 1", (encoded,)
            )

    def get_pending_input(self, telegram_user_id: str) -> dict[str, Any] | None:
        with self.connect() as connection:
            row = connection.execute(
                "SELECT payload, expires_at FROM pending_inputs WHERE telegram_user_id = ?",
                (telegram_user_id,),
            ).fetchone()
        if row is None:
            return None
        if float(row["expires_at"]) <= time.time():
            self.clear_pending_input(telegram_user_id)
            return None
        return json.loads(row["payload"])

    def set_pending_input(
        self, telegram_user_id: str, payload: dict[str, Any], lifetime: int = 600
    ) -> None:
        with self.connect() as connection:
            connection.execute(
                """
                INSERT INTO pending_inputs (telegram_user_id, payload, expires_at)
                VALUES (?, ?, ?)
                ON CONFLICT(telegram_user_id) DO UPDATE SET
                    payload = excluded.payload, expires_at = excluded.expires_at
                """,
                (telegram_user_id, json.dumps(payload, ensure_ascii=False), time.time() + lifetime),
            )

    def clear_pending_input(self, telegram_user_id: str) -> None:
        with self.connect() as connection:
            connection.execute(
                "DELETE FROM pending_inputs WHERE telegram_user_id = ?",
                (telegram_user_id,),
            )

    def create_draft(
        self,
        external_id: str,
        telegram_user_id: str,
        chat_id: str,
        data: dict[str, Any],
        update_id: int,
    ) -> dict[str, Any]:
        now = time.time()
        with self.connect() as connection:
            cursor = connection.execute(
                """
                INSERT INTO account_drafts
                    (external_id, telegram_user_id, chat_id, data, last_update_id, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?)
                """,
                (
                    external_id,
                    telegram_user_id,
                    chat_id,
                    json.dumps(data, ensure_ascii=False),
                    update_id,
                    now,
                    now,
                ),
            )
            draft_id = int(cursor.lastrowid)
        return self.get_draft(draft_id)

    def get_draft(self, draft_id: int) -> dict[str, Any]:
        with self.connect() as connection:
            row = connection.execute(
                "SELECT * FROM account_drafts WHERE id = ?", (draft_id,)
            ).fetchone()
        if row is None:
            raise LookupError(f"Draft {draft_id} does not exist.")
        return self._decode_draft(row)

    def latest_active_draft(self, telegram_user_id: str) -> dict[str, Any] | None:
        with self.connect() as connection:
            row = connection.execute(
                """
                SELECT * FROM account_drafts
                WHERE telegram_user_id = ? AND status = 'active'
                ORDER BY id DESC LIMIT 1
                """,
                (telegram_user_id,),
            ).fetchone()
        return self._decode_draft(row) if row else None

    def update_draft(self, draft_id: int, **fields: Any) -> dict[str, Any]:
        allowed = {
            "chat_id",
            "status",
            "step",
            "data",
            "images",
            "processed_message_ids",
            "last_update_id",
            "channel_media_offset",
            "channel_text_sent",
            "product_id",
            "product_url",
        }
        if not fields or set(fields) - allowed:
            raise ValueError("Invalid draft fields.")
        encoded: dict[str, Any] = {}
        for key, value in fields.items():
            encoded[key] = (
                json.dumps(value, ensure_ascii=False)
                if key in {"data", "images", "processed_message_ids"}
                else int(value)
                if key == "channel_text_sent"
                else value
            )
        assignments = ", ".join(f"{key} = ?" for key in encoded)
        values = [*encoded.values(), time.time(), draft_id]
        with self.connect() as connection:
            connection.execute(
                f"UPDATE account_drafts SET {assignments}, updated_at = ? WHERE id = ?",
                values,
            )
        return self.get_draft(draft_id)

    def claim_draft_for_publishing(
        self, draft_id: int, data: dict[str, Any]
    ) -> bool:
        with self.connect() as connection:
            connection.execute("BEGIN IMMEDIATE")
            cursor = connection.execute(
                """
                UPDATE account_drafts
                SET status = 'publishing', data = ?, updated_at = ?
                WHERE id = ? AND status = 'active' AND step = 'preview'
                """,
                (json.dumps(data, ensure_ascii=False), time.time(), draft_id),
            )
        return cursor.rowcount == 1

    def list_items(self, category: str | None = None) -> list[dict[str, Any]]:
        with self.connect() as connection:
            if category is None:
                rows = connection.execute(
                    "SELECT * FROM account_items ORDER BY category, name"
                ).fetchall()
            else:
                rows = connection.execute(
                    "SELECT * FROM account_items WHERE category = ? ORDER BY name",
                    (category,),
                ).fetchall()
        return [dict(row) for row in rows]

    def get_item(self, item_id: int) -> dict[str, Any] | None:
        with self.connect() as connection:
            row = connection.execute(
                "SELECT * FROM account_items WHERE id = ?", (item_id,)
            ).fetchone()
        return dict(row) if row else None

    def delete_item(self, item_id: int) -> bool:
        with self.connect() as connection:
            cursor = connection.execute(
                "DELETE FROM account_items WHERE id = ?", (item_id,)
            )
        return cursor.rowcount == 1

    def upsert_item(self, category: str, name: str, emoji: str) -> dict[str, Any]:
        with self.connect() as connection:
            connection.execute(
                """
                INSERT INTO account_items (category, name, emoji) VALUES (?, ?, ?)
                ON CONFLICT(category, name) DO UPDATE SET
                    emoji = CASE WHEN excluded.emoji = '' THEN account_items.emoji
                                 ELSE excluded.emoji END
                """,
                (category, name, emoji or None),
            )
            row = connection.execute(
                "SELECT * FROM account_items WHERE category = ? AND name = ?",
                (category, name),
            ).fetchone()
        assert row is not None
        return dict(row)

    def enqueue_publish(self, draft_id: int) -> None:
        with self.connect() as connection:
            connection.execute(
                """
                INSERT OR IGNORE INTO publish_jobs (draft_id, created_at)
                VALUES (?, ?)
                """,
                (draft_id, time.time()),
            )

    def claim_publish(self) -> dict[str, Any] | None:
        now = time.time()
        with self.connect() as connection:
            connection.execute("BEGIN IMMEDIATE")
            row = connection.execute(
                """
                SELECT id, draft_id, attempts FROM publish_jobs
                WHERE status = 'pending' AND available_at <= ?
                ORDER BY id LIMIT 1
                """,
                (now,),
            ).fetchone()
            if row is None:
                return None
            connection.execute(
                "UPDATE publish_jobs SET status = 'processing', attempts = attempts + 1 WHERE id = ?",
                (row["id"],),
            )
        return {
            "id": int(row["id"]),
            "draft_id": int(row["draft_id"]),
            "attempts": int(row["attempts"]) + 1,
        }

    def complete_publish(self, job_id: int) -> None:
        with self.connect() as connection:
            connection.execute(
                "UPDATE publish_jobs SET status = 'published' WHERE id = ?", (job_id,)
            )

    def retry_publish(self, job_id: int, draft_id: int, attempts: int, error: str) -> None:
        delay = (10, 30, 120)[min(max(attempts - 1, 0), 2)]
        status = "failed" if attempts >= 5 else "pending"
        with self.connect() as connection:
            connection.execute(
                """
                UPDATE publish_jobs
                SET status = ?, available_at = ?, last_error = ?
                WHERE id = ?
                """,
                (status, time.time() + delay, error[:1000], job_id),
            )
            if status == "failed":
                connection.execute(
                    "UPDATE account_drafts SET status = 'failed', updated_at = ? WHERE id = ?",
                    (time.time(), draft_id),
                )

    @staticmethod
    def _decode_draft(row: sqlite3.Row) -> dict[str, Any]:
        draft = dict(row)
        for field in ("data", "images", "processed_message_ids"):
            draft[field] = json.loads(draft[field])
        draft["channel_text_sent"] = bool(draft["channel_text_sent"])
        return draft
