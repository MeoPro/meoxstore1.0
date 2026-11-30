from __future__ import annotations

import hashlib
import json
import logging
import mimetypes
from pathlib import Path
from typing import Any

import httpx

logger = logging.getLogger(__name__)


class TelegramApiError(RuntimeError):
    pass


class TelegramApi:
    def __init__(self, token: str, media_directory: Path) -> None:
        self.token = token
        self.media_directory = media_directory
        self.media_directory.mkdir(parents=True, exist_ok=True)
        self.api_base = f"https://api.telegram.org/bot{token}"
        self.file_base = f"https://api.telegram.org/file/bot{token}"
        self.client = httpx.Client(
            timeout=httpx.Timeout(connect=5, read=60, write=60, pool=5),
            follow_redirects=False,
        )

    def close(self) -> None:
        self.client.close()

    def call(
        self,
        method: str,
        data: dict[str, Any] | None = None,
        files: list[tuple[str, tuple[str, Any, str]]] | None = None,
        timeout: float | httpx.Timeout | None = None,
    ) -> Any:
        request_options = {} if timeout is None else {"timeout": timeout}
        try:
            response = self.client.post(
                f"{self.api_base}/{method}",
                data=data or {},
                files=files,
                **request_options,
            )
            response.raise_for_status()
            payload = response.json()
        except (httpx.HTTPError, ValueError) as error:
            raise TelegramApiError(
                f"Telegram {method} request failed ({type(error).__name__})."
            ) from None

        if not isinstance(payload, dict) or payload.get("ok") is not True:
            description = payload.get("description", "invalid Telegram response") if isinstance(payload, dict) else "invalid Telegram response"
            raise TelegramApiError(f"Telegram {method} was rejected: {description}")
        return payload.get("result")

    def get_updates(self, offset: int | None) -> list[dict[str, Any]]:
        data: dict[str, Any] = {
            "timeout": 30,
            "allowed_updates": json.dumps(["message", "callback_query"]),
        }
        if offset is not None:
            data["offset"] = offset
        result = self.call(
            "getUpdates",
            data,
            timeout=httpx.Timeout(connect=5, read=40, write=10, pool=5),
        )
        if not isinstance(result, list):
            raise TelegramApiError("Telegram getUpdates returned an invalid result.")
        return [update for update in result if isinstance(update, dict)]

    def delete_webhook(self) -> None:
        self.call("deleteWebhook", {"drop_pending_updates": "false"})

    def send_message(
        self,
        chat_id: str,
        text: str,
        reply_markup: dict[str, Any] | None = None,
        parse_mode: str | None = None,
    ) -> dict[str, Any]:
        data: dict[str, Any] = {
            "chat_id": chat_id,
            "text": text,
            "disable_web_page_preview": "true",
        }
        if reply_markup is not None:
            data["reply_markup"] = json.dumps(reply_markup, ensure_ascii=False)
        if parse_mode is not None:
            data["parse_mode"] = parse_mode
        result = self.call("sendMessage", data)
        return result if isinstance(result, dict) else {}

    def edit_message_text(
        self,
        chat_id: str,
        message_id: int,
        text: str,
        reply_markup: dict[str, Any] | None = None,
    ) -> dict[str, Any]:
        data: dict[str, Any] = {
            "chat_id": chat_id,
            "message_id": message_id,
            "text": text,
            "disable_web_page_preview": "true",
        }
        if reply_markup is not None:
            data["reply_markup"] = json.dumps(reply_markup, ensure_ascii=False)
        result = self.call("editMessageText", data)
        return result if isinstance(result, dict) else {}

    def edit_message_reply_markup(
        self, chat_id: str, message_id: int, reply_markup: dict[str, Any]
    ) -> dict[str, Any]:
        result = self.call(
            "editMessageReplyMarkup",
            {
                "chat_id": chat_id,
                "message_id": message_id,
                "reply_markup": json.dumps(reply_markup, ensure_ascii=False),
            },
        )
        return result if isinstance(result, dict) else {}

    def answer_callback_query(self, callback_query_id: str, text: str | None = None) -> None:
        data: dict[str, Any] = {"callback_query_id": callback_query_id}
        if text:
            data["text"] = text
        self.call("answerCallbackQuery", data, timeout=10)

    def download_photo(self, file_id: str) -> str:
        file_info = self.call("getFile", {"file_id": file_id})
        file_path = file_info.get("file_path") if isinstance(file_info, dict) else None
        if not isinstance(file_path, str) or not file_path:
            raise TelegramApiError("Telegram did not return a photo file path.")

        extension = Path(file_path).suffix.lower()
        if extension not in {".jpg", ".jpeg", ".png", ".webp"}:
            extension = ".jpg"
        safe_file_id = hashlib.sha256(file_id.encode("utf-8")).hexdigest()
        relative_path = f"{Path('products') / f'telegram-{safe_file_id}{extension}'}"
        target = self.media_directory / relative_path
        target.parent.mkdir(parents=True, exist_ok=True)

        try:
            with self.client.stream(
                "GET",
                f"{self.file_base}/{file_path}",
                timeout=httpx.Timeout(connect=5, read=60, write=60, pool=5),
            ) as response:
                response.raise_for_status()
                size = 0
                with target.open("wb") as file:
                    for chunk in response.iter_bytes():
                        size += len(chunk)
                        if size > 20 * 1024 * 1024:
                            raise TelegramApiError("The Telegram photo exceeds the 20 MB limit.")
                        file.write(chunk)
        except TelegramApiError:
            target.unlink(missing_ok=True)
            raise
        except (httpx.HTTPError, OSError) as error:
            target.unlink(missing_ok=True)
            raise TelegramApiError(
                f"Unable to download Telegram photo ({type(error).__name__})."
            ) from None

        if target.stat().st_size == 0:
            target.unlink(missing_ok=True)
            raise TelegramApiError("Telegram returned an empty photo.")
        return str(target)

    def send_photo_group(
        self, chat_id: str, image_paths: list[str], caption: str | None = None
    ) -> list[dict[str, Any]]:
        if not 1 <= len(image_paths) <= 10:
            raise ValueError("Telegram photo batches must contain between 1 and 10 images.")
        files: list[tuple[str, tuple[str, Any, str]]] = []
        opened_files = []
        try:
            for index, image_path in enumerate(image_paths):
                path = Path(image_path)
                stream = path.open("rb")
                opened_files.append(stream)
                attachment = f"image{index}"
                mime_type = mimetypes.guess_type(path.name)[0] or "image/jpeg"
                files.append((attachment, (path.name, stream, mime_type)))

            if len(image_paths) == 1:
                data: dict[str, Any] = {"chat_id": chat_id}
                if caption is not None:
                    data["caption"] = caption
                    data["parse_mode"] = "HTML"
                result = self.call("sendPhoto", data, [("photo", files[0][1])])
                return [result] if isinstance(result, dict) else []

            media = []
            for index in range(len(image_paths)):
                entry: dict[str, Any] = {
                    "type": "photo",
                    "media": f"attach://image{index}",
                }
                if index == 0 and caption is not None:
                    entry["caption"] = caption
                    entry["parse_mode"] = "HTML"
                media.append(entry)
            result = self.call(
                "sendMediaGroup",
                {"chat_id": chat_id, "media": json.dumps(media, ensure_ascii=False)},
                files,
            )
            return result if isinstance(result, list) else []
        finally:
            for stream in opened_files:
                stream.close()
