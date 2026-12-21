from __future__ import annotations

import hashlib
import logging
import re
import uuid
from collections import defaultdict
from pathlib import Path
from typing import Any

from .config import Settings
from .database import DEFAULT_ACCOUNT_VALUES, Database
from .formatter import AccountListingFormatter
from .telegram_api import TelegramApi
from .website_api import WebsiteApi

logger = logging.getLogger(__name__)

MAX_IMAGES = 20
MAX_LISTING_ITEMS = 20
MAX_CATEGORIES = 20

SETTING_LABELS = {
    "account_status": "Status akun",
    "status_label": "Label posting",
    "race": "Race",
    "awaken": "Awaken",
    "permanent": "Permanent",
    "gamepass": "Gamepass",
    "stat_refund": "Stat Refund",
    "post_chat": "Chat",
    "post_instagram": "Instagram",
}


class TelegramAccountBot:
    def __init__(
        self,
        settings: Settings,
        database: Database,
        telegram: TelegramApi,
        website: WebsiteApi,
        formatter: AccountListingFormatter,
    ) -> None:
        self.settings = settings
        self.database = database
        self.telegram = telegram
        self.website = website
        self.formatter = formatter

    def handle_update(self, payload: dict[str, Any]) -> None:
        message = payload.get("message")
        callback = payload.get("callback_query")
        actor = (
            message.get("from")
            if isinstance(message, dict)
            else callback.get("from")
            if isinstance(callback, dict)
            else None
        )
        if not isinstance(actor, dict):
            return

        telegram_user_id = str(actor.get("id", ""))
        if telegram_user_id not in self.settings.admin_ids:
            return
        update_id = int(payload["update_id"])

        if isinstance(callback, dict):
            self._handle_callback(callback, update_id, telegram_user_id)
            return
        if not isinstance(message, dict):
            return
        chat = message.get("chat")
        if not isinstance(chat, dict) or chat.get("type") != "private":
            return

        chat_id = str(chat["id"])
        text = str(message.get("text", "")).strip()
        command, arguments = self._parse_command(text)

        if command in {"start", "help"}:
            self._send_help(chat_id)
            return
        if command == "menu":
            self.database.clear_pending_input(telegram_user_id)
            self._send_main_menu(chat_id)
            return
        if command == "settings":
            self.database.clear_pending_input(telegram_user_id)
            self._send_settings_menu(chat_id)
            return
        if command in {"rates", "rate"}:
            self.database.clear_pending_input(telegram_user_id)
            self._send_rates_menu(chat_id)
            return
        if command == "setrate":
            self.database.clear_pending_input(telegram_user_id)
            match = re.fullmatch(r"([a-zA-Z]+)\s+([0-9]+(?:[.,][0-9]+)?)", arguments)
            if match:
                self._set_rate(chat_id, match.group(1), match.group(2))
            else:
                self.telegram.send_message(
                    chat_id, "Format: /setrate RM 3600 atau /setrate USD 15000."
                )
            return
        if command == "new":
            self.database.clear_pending_input(telegram_user_id)
            self._start_draft(telegram_user_id, chat_id, update_id)
            return
        if command == "cancel":
            if self.database.get_pending_input(telegram_user_id) is not None:
                self._cancel_pending_input(telegram_user_id, chat_id)
                return

        if self.database.get_pending_input(telegram_user_id) is not None and text:
            self._handle_pending_input(telegram_user_id, chat_id, text)
            return

        draft = self.database.latest_active_draft(telegram_user_id)
        if draft is None:
            self.telegram.send_message(chat_id, "Belum ada draft. Kirim /new untuk mulai.")
            return
        if draft["last_update_id"] is not None and update_id <= draft["last_update_id"]:
            return
        if command == "cancel":
            self.database.update_draft(
                draft["id"], last_update_id=update_id, chat_id=chat_id
            )
            self._cancel_draft(self.database.get_draft(draft["id"]))
            return
        if isinstance(message.get("photo"), list):
            self._receive_photo(draft, message, update_id)
            return

        self.database.update_draft(
            draft["id"], last_update_id=update_id, chat_id=chat_id
        )
        draft = self.database.get_draft(draft["id"])
        if command == "done":
            self._finish_current_step(draft)
            return
        self._receive_text(draft, text)

    @staticmethod
    def _parse_command(text: str) -> tuple[str | None, str]:
        match = re.fullmatch(r"/([a-zA-Z0-9_]+)(?:@[a-zA-Z0-9_]+)?(?:\s+(.*))?", text)
        if match is None:
            return None, ""
        return match.group(1).lower(), (match.group(2) or "").strip()

    def _send_help(self, chat_id: str) -> None:
        text = (
            "Perintah bot:\n"
            "/start atau /help — tampilkan bantuan\n"
            "/menu — buka menu utama\n"
            "/new — mulai posting akun\n"
            "/done — selesai mengirim foto atau memilih item\n"
            "/skip — gunakan nilai default untuk kolom opsional\n"
            "/cancel — batalkan draft atau pengaturan yang sedang diedit\n"
            "/settings — atur nilai default untuk posting baru\n"
            "/rates — lihat kurs saat ini\n"
            "/setrate RM 3600 — atur kurs Telegram IDR per 1 RM\n"
            "/setrate USD 15000 — atur kurs Telegram IDR per 1 USD\n\n"
            "Kelola kategori dan jenis item dari menu utama. Nilai default Race, Awaken, "
            "Permanent, Gamepass, dan Stat Refund dipakai jika kamu mengirim /skip; "
            "ubah kapan saja lewat /settings."
        )
        self.telegram.send_message(chat_id, text, self._main_menu_markup())

    @staticmethod
    def _main_menu_markup() -> dict[str, Any]:
        return {
            "inline_keyboard": [
                [{"text": "➕ Posting akun", "callback_data": "menu:new"}],
                [{"text": "🗂 Kategori & item", "callback_data": "menu:catalog"}],
                [
                    {"text": "⚙️ Default posting", "callback_data": "menu:settings"},
                    {"text": "💱 Kurs", "callback_data": "menu:rates"},
                ],
                [{"text": "❔ Bantuan", "callback_data": "menu:help"}],
            ]
        }

    def _send_main_menu(self, chat_id: str) -> None:
        self.telegram.send_message(
            chat_id, "Menu utama bot posting akun:", self._main_menu_markup()
        )

    def _account_defaults(self) -> dict[str, Any]:
        defaults = {
            **DEFAULT_ACCOUNT_VALUES,
            "post_chat": self.settings.post_chat,
            "post_instagram": self.settings.post_instagram,
        }
        defaults.update(self.database.current_settings()["account_defaults"])
        return defaults

    def _send_settings_menu(
        self, chat_id: str, message_id: int | None = None, notice: str | None = None
    ) -> None:
        defaults = self._account_defaults()
        lines = ["Default untuk posting baru:"]
        lines.extend(
            f"{label}: {defaults.get(field, '-')}"
            for field, label in SETTING_LABELS.items()
        )
        text = (notice + "\n\n" if notice else "") + "\n".join(lines)
        text += "\n\nPilih nilai yang ingin diubah. Kirim /skip untuk mengembalikan default awal."
        buttons = [
            [
                {"text": label, "callback_data": f"settings:edit:{field}"}
                for field, label in list(SETTING_LABELS.items())[index : index + 2]
            ]
            for index in range(0, len(SETTING_LABELS), 2)
        ]
        buttons.append([{"text": "⬅️ Menu utama", "callback_data": "menu:main"}])
        self._send_or_edit(
            chat_id, message_id, text, {"inline_keyboard": buttons}
        )

    def _current_rates(self) -> dict[str, Any]:
        stored = self.database.current_settings()["account_rates"]
        website_rates = self.website.rates()
        return {
            "idr_per_myr": str(stored.get("idr_per_myr", website_rates["idr_per_myr"])),
            "idr_per_usd": str(stored.get("idr_per_usd", website_rates["idr_per_usd"])),
        }

    def _send_rates_menu(
        self, chat_id: str, message_id: int | None = None, notice: str | None = None
    ) -> None:
        rates = self._current_rates()
        text = (notice + "\n\n" if notice else "")
        text += (
            "Kurs Telegram saat ini:\n"
            f"RM 1 = Rp {self._format_rate(rates['idr_per_myr'])}\n"
            f"USD 1 = Rp {self._format_rate(rates['idr_per_usd'])}\n\n"
            "Kurs ini hanya untuk posting Telegram. Kurs website diatur di Admin > Rates."
        )
        markup = {
            "inline_keyboard": [
                [
                    {"text": "Atur kurs RM", "callback_data": "rates:edit:myr"},
                    {"text": "Atur kurs USD", "callback_data": "rates:edit:usd"},
                ],
                [{"text": "⬅️ Menu utama", "callback_data": "menu:main"}],
            ]
        }
        self._send_or_edit(chat_id, message_id, text, markup)

    @staticmethod
    def _format_rate(value: Any) -> str:
        return f"{float(value):,.4f}".rstrip("0").rstrip(".")

    def _set_rate(
        self, chat_id: str, currency: str, value: str, message_id: int | None = None
    ) -> bool:
        field = {
            "rm": "idr_per_myr",
            "myr": "idr_per_myr",
            "usd": "idr_per_usd",
        }.get(currency.lower())
        normalized = value.strip().replace(",", ".")
        try:
            number = float(normalized)
        except ValueError:
            number = 0
        if (
            field is None
            or re.fullmatch(r"\d+(?:\.\d{1,4})?", normalized) is None
            or number <= 0
            or number > 9_999_999_999.9999
        ):
            error = "Nilai kurs tidak valid. Masukkan angka positif (maksimal 4 desimal), misalnya 3600."
            if message_id is None:
                self.telegram.send_message(chat_id, error)
            else:
                self.telegram.edit_message_text(
                    chat_id, message_id, error, {"inline_keyboard": []}
                )
            return False

        rates = self._current_rates()
        rates[field] = normalized
        self.database.update_setting("account_rates", rates)
        label = "RM 1" if field == "idr_per_myr" else "USD 1"
        notice = (
            f"Kurs Telegram tersimpan: {label} = "
            f"Rp {number:,.0f}."
        )
        if message_id is None:
            self.telegram.send_message(chat_id, notice)
        else:
            self._send_rates_menu(chat_id, message_id, notice)
        return True

    def _send_catalog_menu(
        self, chat_id: str, message_id: int | None = None, notice: str | None = None
    ) -> None:
        categories = self.database.current_settings()["account_categories"]
        buttons = []
        item_counts: dict[str, int] = defaultdict(int)
        for item in self.database.list_items():
            item_counts[item["category"]] += 1
        for key, label in categories.items():
            buttons.append(
                {
                    "text": f"{label} ({item_counts[label]})",
                    "callback_data": f"catalog:category:{key}",
                }
            )
        keyboard = [
            *[buttons[index : index + 2] for index in range(0, len(buttons), 2)],
            [{"text": "➕ Tambah kategori", "callback_data": "catalog:add-category"}],
            [{"text": "⬅️ Menu utama", "callback_data": "menu:main"}],
        ]
        text = (
            (notice + "\n\n" if notice else "")
            + "Kategori dan jenis item untuk posting. Pilih kategori untuk melihat atau menambahkan jenis item."
        )
        self._send_or_edit(
            chat_id, message_id, text, {"inline_keyboard": keyboard}
        )

    def _send_catalog_category(
        self,
        chat_id: str,
        message_id: int | None,
        category_key: str,
        notice: str | None = None,
    ) -> None:
        categories = self.database.current_settings()["account_categories"]
        category = categories.get(category_key)
        if category is None:
            self._send_catalog_menu(chat_id, message_id, "Kategori tidak ditemukan.")
            return
        items = self.database.list_items(category)
        item_lines = [f"• {item.get('emoji') or ''}{item['name']}" for item in items]
        text = (notice + "\n\n" if notice else "")
        text += (
            f"Kategori: {category}\n\nJenis item:\n"
            + ("\n".join(item_lines) if item_lines else "Belum ada. Tambahkan jenis item di bawah.")
        )
        delete_buttons = [
            [{
                "text": f"Hapus: {item.get('emoji') or ''}{item['name'][:40]}",
                "callback_data": f"catalog:delete:{item['id']}",
            }]
            for item in items
        ]
        markup = {
            "inline_keyboard": [
                *delete_buttons,
                [{"text": "Tambah jenis item", "callback_data": f"catalog:add-item:{category_key}"}],
                [{"text": "Kembali ke kategori", "callback_data": "catalog:main"}],
                [{"text": "Menu utama", "callback_data": "menu:main"}],
            ]
        }
        self._send_or_edit(chat_id, message_id, text, markup)

    def _send_or_edit(
        self,
        chat_id: str,
        message_id: int | None,
        text: str,
        markup: dict[str, Any] | None = None,
    ) -> dict[str, Any]:
        if message_id is None:
            return self.telegram.send_message(chat_id, text, markup)
        return self.telegram.edit_message_text(chat_id, message_id, text, markup)

    def _send_draft_message(
        self,
        draft: dict[str, Any],
        text: str,
        markup: dict[str, Any] | None = None,
    ) -> None:
        data = draft["data"]
        message_id = data.get("bot_message_id")
        if isinstance(message_id, int):
            actual_markup = markup or data.get(
                "bot_message_markup", {"inline_keyboard": []}
            )
            if (
                data.get("bot_message_text") == text
                and data.get("bot_message_markup") == actual_markup
            ):
                return
            try:
                self.telegram.edit_message_text(
                    draft["chat_id"], message_id, text, actual_markup
                )
            except Exception as error:
                if "message is not modified" not in str(error).lower():
                    raise
            data["bot_message_text"] = text
            data["bot_message_markup"] = actual_markup
            self.database.update_draft(draft["id"], data=data)
            return

        result = self.telegram.send_message(draft["chat_id"], text, markup)
        result_id = result.get("message_id")
        if isinstance(result_id, int):
            data["bot_message_id"] = result_id
            data["bot_message_text"] = text
            data["bot_message_markup"] = markup
            self.database.update_draft(draft["id"], data=data)

    def _edit_pending_prompt(
        self, chat_id: str, message_id: int | None, text: str
    ) -> None:
        if message_id is None:
            self.telegram.send_message(chat_id, text)
        else:
            self.telegram.edit_message_text(
                chat_id, message_id, text, {"inline_keyboard": []}
            )

    def _start_draft(self, telegram_user_id: str, chat_id: str, update_id: int) -> None:
        existing = self.database.latest_active_draft(telegram_user_id)
        if existing is not None:
            self.database.update_draft(
                existing["id"], last_update_id=update_id, chat_id=chat_id
            )
            existing = self.database.get_draft(existing["id"])
            if existing["step"] == "game":
                self._send_game_category_keyboard(
                    existing, "Lanjutkan draft aktif dengan memilih kategori game."
                )
            else:
                self._send_draft_message(
                    existing,
                    "Masih ada draft aktif. Lanjutkan draft tersebut atau kirim /cancel untuk membatalkan.",
                    {"inline_keyboard": []},
                )
            return

        categories = self.website.game_categories()
        if not categories:
            self.telegram.send_message(
                chat_id,
                "Belum ada kategori game aktif. Aktifkan kategori game di Admin sebelum membuat posting.",
            )
            return
        defaults = self._account_defaults()
        data = {
            "items": [],
            "category_options": self.database.current_settings()["account_categories"],
            "selected_categories": [],
            **defaults,
        }
        draft = self.database.create_draft(
            str(uuid.uuid4()), telegram_user_id, chat_id, data, update_id
        )
        self._send_game_category_keyboard(draft, game_categories=categories)

    def _receive_photo(
        self, draft: dict[str, Any], message: dict[str, Any], update_id: int
    ) -> None:
        if draft["step"] != "photos":
            self._send_draft_message(
                draft,
                "Foto hanya bisa ditambahkan pada langkah pertama. Lanjutkan dengan jawaban yang diminta atau kirim /cancel.",
            )
            return
        message_id = int(message.get("message_id", 0))
        if message_id in draft["processed_message_ids"]:
            return
        if len(draft["images"]) >= MAX_IMAGES:
            self._send_draft_message(
                draft, "Batas 20 foto tercapai. Kirim /done untuk melanjutkan."
            )
            return
        photo_sizes = message.get("photo", [])
        if not photo_sizes or not isinstance(photo_sizes[-1], dict):
            self._send_draft_message(draft, "Foto tidak terbaca. Coba kirim ulang.")
            return
        file_id = photo_sizes[-1].get("file_id")
        if not isinstance(file_id, str) or not file_id:
            self._send_draft_message(draft, "Foto tidak terbaca. Coba kirim ulang.")
            return
        image_path = self.telegram.download_photo(file_id)
        self.database.update_draft(
            draft["id"],
            images=[*draft["images"], image_path],
            processed_message_ids=[*draft["processed_message_ids"], message_id],
            last_update_id=update_id,
        )

    def _finish_current_step(self, draft: dict[str, Any]) -> None:
        step = draft["step"]
        if step == "game":
            self._send_game_category_keyboard(
                draft, "Pilih kategori game melalui tombol sebelum melanjutkan."
            )
        elif step == "photos":
            if not draft["images"]:
                self._send_draft_message(draft, "Kirim minimal satu foto sebelum melanjutkan.")
                return
            draft = self.database.update_draft(draft["id"], step="username")
            self._ask_for_step(draft, "username")
        elif step == "categories":
            self._finish_category_selection(draft)
        elif step == "items":
            self._finish_item_selection(draft)
        else:
            self._send_draft_message(draft, "Kirim jawaban untuk melanjutkan langkah ini.")

    def _receive_text(self, draft: dict[str, Any], text: str) -> None:
        step = draft["step"]
        if step == "game":
            self._send_game_category_keyboard(
                draft, "Pilih kategori game melalui tombol di bawah."
            )
        elif step == "photos":
            self._send_draft_message(draft, "Kirim foto, lalu /done jika sudah selesai.")
        elif step == "categories":
            self._send_draft_message(
                draft, "Pilih kategori melalui tombol di bawah, lalu tekan Selesai."
            )
        elif step == "new_category":
            self._add_category(draft, text)
        elif step == "items":
            self._send_item_keyboard(draft)
        elif step == "new_item_name":
            self._save_new_item_name(draft, text)
        elif step == "new_item_emoji":
            self._save_new_item_emoji(draft, text)
        elif step == "preview":
            self._send_draft_message(
                draft, "Periksa preview, lalu pilih Posting atau Batal melalui tombol."
            )
        else:
            self._save_step_value(draft, text)

    def _save_step_value(self, draft: dict[str, Any], text: str) -> None:
        data = draft["data"]
        step = draft["step"]
        if step == "username" and (not text or len(text) > 40):
            self._send_draft_message(draft, "Nama akun wajib diisi (maksimal 40 karakter).")
            return
        if step == "level" and not self._is_command(text, "skip"):
            if not text.isdigit() or not 1 <= int(text) <= 100_000:
                self._send_draft_message(draft, "Level harus berupa angka antara 1 dan 100000.")
                return
        if step == "website_title":
            title = self._default_website_title(data) if self._is_command(text, "skip") else text.strip()
            if not title or len(title) > 255:
                self._send_draft_message(
                    draft,
                    "Judul website wajib diisi (maksimal 255 karakter), atau /skip untuk memakai judul otomatis.",
                )
                return
            data["website_title"] = title
        elif step == "details":
            details = "-" if self._is_command(text, "skip") else text.strip()
            if not details or len(details) > 3000:
                self._send_draft_message(
                    draft,
                    "Detail akun wajib diisi (maksimal 3000 karakter), atau /skip untuk melewati.",
                )
                return
            data["details"] = details
        elif step == "stat_refund":
            if self._is_command(text, "skip"):
                data["stat_refund"] = self._account_defaults()["stat_refund"]
            elif not text.isdigit() or int(text) > 100:
                self._send_draft_message(
                    draft, "Stat refund harus angka 0–100, atau /skip untuk memakai default."
                )
                return
            else:
                data["stat_refund"] = int(text)
        elif step == "price":
            price = self._parse_price(text)
            if price is None:
                self._send_draft_message(
                    draft,
                    "Masukkan harga dalam ribuan, misalnya 50 untuk Rp50.000 (atau 50.5 untuk Rp50.500).",
                )
                return
            data["price_idr"] = price
        else:
            defaults = {"belly": "-", "fragment": "-"}
            data[step] = (
                data.get(step, defaults.get(step, "-"))
                if self._is_command(text, "skip")
                else text
            )
            if len(str(data[step])) > 255:
                self._send_draft_message(draft, "Jawaban maksimal 255 karakter.")
                return
            if step == "username":
                data["website_title"] = self._default_website_title(
                    {**data, "username": data[step]}
                )

        next_step = self._next_step(step, data.get("account_template", "blox_fruit"))
        draft = self.database.update_draft(
            draft["id"], data=data, step=next_step
        )
        if next_step == "preview":
            self._send_preview(draft)
        else:
            self._ask_for_step(draft, next_step)

    @staticmethod
    def _next_step(step: str, account_template: str) -> str:
        if account_template == "generic":
            return {
                "username": "website_title",
                "website_title": "details",
                "details": "price",
                "price": "preview",
            }.get(step, "preview")
        if account_template == "fisch":
            return {
                "username": "website_title",
                "website_title": "level",
                "level": "rod",
                "rod": "money",
                "money": "aquarium_money",
                "aquarium_money": "aquarium_exp",
                "aquarium_exp": "aquarium_item",
                "aquarium_item": "gamepass",
                "gamepass": "price",
                "price": "preview",
            }.get(step, "preview")
        return {
            "username": "website_title",
            "website_title": "categories",
            "categories": "items",
            "items": "level",
            "level": "belly",
            "belly": "fragment",
            "fragment": "stat_refund",
            "stat_refund": "price",
            "price": "preview",
        }.get(step, "preview")

    def _ask_for_step(self, draft: dict[str, Any], step: str) -> None:
        prompts = {
            "username": "Masukkan nama akun yang akan ditampilkan.",
            "website_title": (
                "Masukkan judul produk untuk website (maksimal 255 karakter), "
                f"atau /skip untuk memakai judul otomatis: "
                f"{draft['data'].get('website_title', self._default_website_title(draft['data']))}"
            ),
            "details": "Masukkan detail akun (fitur, item, progres, dan informasi penting lainnya), atau /skip jika tidak ada.",
            "level": "Masukkan Level akun Blox Fruit (angka), atau /skip jika tidak ada.",
            "rod": "Masukkan nama Rod akun Fisch, atau /skip jika tidak ada.",
            "money": "Masukkan jumlah Money Fisch, atau /skip jika tidak ada.",
            "aquarium_money": "Masukkan Aquarium Money per jam (tanpa /hour; otomatis ditambahkan), atau /skip jika tidak ada.",
            "aquarium_exp": "Masukkan Aquarium EXP per jam (tanpa /hour; otomatis ditambahkan), atau /skip jika tidak ada.",
            "aquarium_item": "Masukkan Aquarium Item per jam (tanpa /hour; otomatis ditambahkan), atau /skip jika tidak ada.",
            "fruit": "Masukkan Fruit akun Blox Fruit, atau /skip jika tidak ada.",
            "melee": "Masukkan Melee unggulan (contoh: Sanguine Art; ikon 🔴 ditambahkan otomatis), atau /skip jika tidak ada.",
            "sword": "Masukkan Sword unggulan (contoh: CDK; ikon ⚔️ ditambahkan otomatis), atau /skip jika tidak ada.",
            "gun": "Masukkan Gun unggulan (contoh: Skull Guitar; ikon 🎸 ditambahkan otomatis), atau /skip jika tidak ada.",
            "accessories": "Masukkan aksesoris unggulan (contoh: Limited; ikon ⚜️ ditambahkan otomatis), atau /skip jika tidak ada.",
            "belly": "Masukkan jumlah Belly, atau /skip jika kosong.",
            "fragment": "Masukkan jumlah Fragment, atau /skip jika kosong.",
            "race": "Masukkan Race. Default: V3 HUMAN. Kirim /skip untuk memakai default.",
            "awaken": 'Masukkan status Awaken, atau /skip untuk "-".',
            "permanent": 'Masukkan Permanent, atau /skip untuk "-".',
            "gamepass": 'Masukkan Gamepass, atau /skip untuk "-".',
            "stat_refund": "Masukkan Stat Refund. Default 2; kirim /skip untuk memakai 2.",
            "price": "Masukkan harga dalam ribuan (contoh 50 = Rp50.000). Nilai RM dan USD dihitung dari Admin > Rates.",
        }
        if step == "categories":
            self._send_category_keyboard(draft)
            return
        if step == "items":
            self._send_item_keyboard(draft)
            return
        photo_notice = f"Foto tersimpan: {len(draft['images'])}.\n" if step == "username" else ""
        previous = self._previous_step(
            step, draft["data"].get("account_template", "blox_fruit")
        )
        markup = (
            {"inline_keyboard": []}
            if previous is None
            else {"inline_keyboard": [self._draft_back_button_row()]}
        )
        prompt = prompts.get(step, "Kirim jawaban untuk melanjutkan.")
        if step == "level" and draft["data"].get("account_template") != "fisch":
            prompt = "Masukkan Level akun Blox Fruit (angka), atau /skip jika tidak ada."
        self._send_draft_message(draft, photo_notice + prompt, markup)

    @staticmethod
    def _default_website_title(data: dict[str, Any]) -> str:
        game_name = str(data.get("game_category_name", "Blox Fruit")).strip()
        username = str(data.get("username", "akun")).strip()
        return f"{game_name} Account - {username}"

    @staticmethod
    def _parse_price(text: str) -> float | None:
        normalized = text.strip().replace(",", ".")
        if normalized.lower().endswith("k"):
            normalized = normalized[:-1]
        try:
            price = float(normalized) * 1000
        except ValueError:
            return None
        return round(price, 2) if 0 < price <= 1_000_000_000 else None

    @staticmethod
    def _is_command(text: str, command: str) -> bool:
        return re.fullmatch(rf"/{re.escape(command)}(?:@[a-zA-Z0-9_]+)?", text) is not None

    def _handle_pending_input(
        self, telegram_user_id: str, chat_id: str, value: str
    ) -> None:
        pending = self.database.get_pending_input(telegram_user_id)
        if pending is None:
            return
        message_id = pending.get("message_id")
        if not isinstance(message_id, int):
            message_id = None
        input_type = pending.get("type")

        if input_type == "default":
            field = pending.get("field", "")
            if self._is_command(value, "skip"):
                self._save_default_value(field, None)
                self.database.clear_pending_input(telegram_user_id)
                self._send_settings_menu(
                    chat_id, message_id, "Default dikembalikan ke nilai awal."
                )
                return
            if field not in SETTING_LABELS or not value or len(value) > 255:
                self._edit_pending_prompt(
                    chat_id,
                    message_id,
                    "Nilai tidak valid. Maksimal 255 karakter; kirim /skip untuk mengembalikan default.",
                )
                return
            if field == "stat_refund" and (
                not value.isdigit() or int(value) > 100
            ):
                self._edit_pending_prompt(
                    chat_id,
                    message_id,
                    "Stat Refund harus angka 0–100, atau /skip untuk mengembalikan default.",
                )
                return
            self._save_default_value(
                field, int(value) if field == "stat_refund" else value
            )
            self.database.clear_pending_input(telegram_user_id)
            self._send_settings_menu(
                chat_id,
                message_id,
                "Default berhasil disimpan untuk posting berikutnya.",
            )
            return

        if input_type == "rate":
            currency = str(pending.get("field", ""))
            if self._set_rate(chat_id, currency, value, message_id):
                self.database.clear_pending_input(telegram_user_id)
            return
        if input_type == "catalog_category":
            self._save_catalog_category_input(
                telegram_user_id, chat_id, pending, value
            )
            return
        if input_type == "catalog_item_name":
            self._save_catalog_item_name_input(
                telegram_user_id, chat_id, pending, value
            )
            return
        if input_type == "catalog_item_emoji":
            self._save_catalog_item_emoji_input(
                telegram_user_id, chat_id, pending, value
            )

    def _save_default_value(self, field: str, value: Any) -> None:
        defaults = self.database.current_settings()["account_defaults"]
        if value is None:
            defaults.pop(field, None)
        else:
            defaults[field] = value
        self.database.update_setting("account_defaults", defaults)

    def _cancel_pending_input(self, telegram_user_id: str, chat_id: str) -> None:
        pending = self.database.get_pending_input(telegram_user_id)
        self.database.clear_pending_input(telegram_user_id)
        if pending is None:
            return
        message_id = pending.get("message_id")
        if not isinstance(message_id, int):
            message_id = None
        input_type = pending.get("type")
        if input_type == "rate":
            self._send_rates_menu(chat_id, message_id, "Pengaturan dibatalkan.")
        elif input_type == "catalog_category":
            self._send_catalog_menu(chat_id, message_id, "Pengaturan dibatalkan.")
        elif input_type in {"catalog_item_name", "catalog_item_emoji"}:
            self._send_catalog_category(
                chat_id,
                message_id,
                str(pending.get("category_key", "")),
                "Pengaturan dibatalkan.",
            )
        else:
            self._send_settings_menu(chat_id, message_id, "Pengaturan dibatalkan.")

    def _save_catalog_category_input(
        self,
        telegram_user_id: str,
        chat_id: str,
        pending: dict[str, Any],
        value: str,
    ) -> None:
        category = value.strip()
        message_id = pending.get("message_id")
        if not isinstance(message_id, int):
            message_id = None
        if not category or len(category) > 30 or ":" in category:
            self._edit_pending_prompt(
                chat_id,
                message_id,
                "Nama kategori harus 1–30 karakter dan tidak boleh berisi titik dua. Kirim ulang atau /cancel.",
            )
            return
        categories = self.database.current_settings()["account_categories"]
        existing = next(
            (
                label
                for label in categories.values()
                if label.casefold() == category.casefold()
            ),
            None,
        )
        if existing is not None:
            self.database.clear_pending_input(telegram_user_id)
            self._send_catalog_menu(
                chat_id, message_id, f"Kategori {existing} sudah tersedia."
            )
            return
        if len(categories) >= MAX_CATEGORIES:
            self._edit_pending_prompt(
                chat_id,
                message_id,
                "Maksimal 20 kategori dapat disimpan. Kirim /cancel untuk kembali.",
            )
            return
        key = "custom_" + hashlib.sha1(category.casefold().encode()).hexdigest()[:12]
        categories[key] = category
        self.database.update_setting("account_categories", categories)
        self.database.clear_pending_input(telegram_user_id)
        self._send_catalog_menu(
            chat_id, message_id, f"Kategori {category} berhasil ditambahkan."
        )

    def _save_catalog_item_name_input(
        self,
        telegram_user_id: str,
        chat_id: str,
        pending: dict[str, Any],
        value: str,
    ) -> None:
        name = value.strip()
        message_id = pending.get("message_id")
        if not isinstance(message_id, int):
            message_id = None
        if not name or len(name) > 80:
            self._edit_pending_prompt(
                chat_id,
                message_id,
                "Nama jenis item wajib diisi dan maksimal 80 karakter. Kirim ulang atau /cancel.",
            )
            return
        category = self.database.current_settings()["account_categories"].get(
            str(pending.get("category_key", ""))
        )
        if category is None:
            self.database.clear_pending_input(telegram_user_id)
            self._send_catalog_menu(chat_id, message_id, "Kategori tidak ditemukan.")
            return
        pending["type"] = "catalog_item_emoji"
        pending["item_name"] = name
        self.database.set_pending_input(telegram_user_id, pending)
        self._edit_pending_prompt(
            chat_id,
            message_id,
            f"Kirim emoji/icon untuk {name} di kategori {category}, atau /skip jika tanpa emoji.",
        )

    def _save_catalog_item_emoji_input(
        self,
        telegram_user_id: str,
        chat_id: str,
        pending: dict[str, Any],
        value: str,
    ) -> None:
        emoji = value.strip()
        if self._is_command(emoji, "skip") or emoji == "-":
            emoji = ""
        message_id = pending.get("message_id")
        if not isinstance(message_id, int):
            message_id = None
        if len(emoji) > 8:
            self._edit_pending_prompt(
                chat_id,
                message_id,
                "Emoji maksimal 8 karakter, atau /skip untuk tanpa emoji.",
            )
            return
        category_key = str(pending.get("category_key", ""))
        category = self.database.current_settings()["account_categories"].get(
            category_key
        )
        if category is None:
            self.database.clear_pending_input(telegram_user_id)
            self._send_catalog_menu(chat_id, message_id, "Kategori tidak ditemukan.")
            return
        item = self.database.upsert_item(category, str(pending["item_name"]), emoji)
        self.database.clear_pending_input(telegram_user_id)
        self._send_catalog_category(
            chat_id,
            message_id,
            category_key,
            f"Jenis item {item['name']} berhasil disimpan.",
        )

    def _add_category(self, draft: dict[str, Any], category: str) -> None:
        category = category.strip()
        if not category or len(category) > 30 or ":" in category:
            self._send_draft_message(
                draft, "Nama kategori harus 1–30 karakter dan tidak boleh berisi titik dua."
            )
            return
        settings = self.database.current_settings()
        options = settings["account_categories"]
        existing_key = next(
            (
                key
                for key, label in options.items()
                if label.casefold() == category.casefold()
            ),
            None,
        )
        key = existing_key
        if key is None and len(options) >= MAX_CATEGORIES:
            self._send_draft_message(
                draft, "Maksimal 20 kategori dapat dipilih atau ditambahkan."
            )
            return
        if key is None:
            key = "custom_" + hashlib.sha1(category.casefold().encode()).hexdigest()[:12]
            options[key] = category
            self.database.update_setting("account_categories", options)

        data = draft["data"]
        data["category_options"] = {**options, **data.get("category_options", {})}
        data["category_options"][key] = category
        selected = data.get("selected_categories", [])
        if key not in selected:
            selected.append(key)
        data["selected_categories"] = selected
        draft = self.database.update_draft(
            draft["id"], data=data, step="categories"
        )
        self._send_category_keyboard(draft, "Kategori ditambahkan dan dipilih.")

    def _finish_category_selection(self, draft: dict[str, Any]) -> None:
        data = draft["data"]
        selected = data.get("selected_categories", [])
        category_names = {
            data["category_options"].get(key, "") for key in selected
        }
        selected_ids = {
            int(item_id) for item_id in data.get("selected_item_ids", [])
        }
        data["selected_item_ids"] = [
            item["id"]
            for item in self.database.list_items()
            if item["id"] in selected_ids and item["category"] in category_names
        ]
        draft = self.database.update_draft(draft["id"], data=data, step="items")
        self._send_item_keyboard(draft)

    def _send_category_keyboard(
        self, draft: dict[str, Any], notice: str | None = None
    ) -> None:
        data = draft["data"]
        selected = data.get("selected_categories", [])
        options = {
            **data.get("category_options", {}),
            **self.database.current_settings()["account_categories"],
        }
        data["category_options"] = options
        draft = self.database.update_draft(draft["id"], data=data)
        buttons = [
            [
                {
                    "text": ("✅ " if key in selected else "") + label,
                    "callback_data": f"cat:{key}",
                }
            ]
            for key, label in options.items()
        ]
        keyboard = [
            *buttons,
            [{"text": "➕ Tambah kategori", "callback_data": "cat:add"}],
            [{"text": "✅ Selesai memilih", "callback_data": "cat:done"}],
            self._draft_back_button_row(),
        ]
        self._send_draft_message(
            draft,
            (notice + "\n" if notice else "")
            + "Pilih kategori yang dipakai. Tekan kategori untuk memilih atau membatalkan pilihan.",
            {"inline_keyboard": keyboard},
        )

    def _send_item_keyboard(
        self, draft: dict[str, Any], notice: str | None = None
    ) -> None:
        data = draft["data"]
        categories = {
            **data.get("category_options", {}),
            **self.database.current_settings()["account_categories"],
        }
        data["category_options"] = categories
        draft = self.database.update_draft(draft["id"], data=data)
        selected_keys = data.get("selected_categories", [])
        selected_categories = [categories[key] for key in selected_keys if key in categories]
        selected_items = {int(item_id) for item_id in data.get("selected_item_ids", [])}
        items_by_category: dict[str, list[dict[str, Any]]] = defaultdict(list)
        for item in self.database.list_items():
            if item["category"] in selected_categories:
                items_by_category[item["category"]].append(item)
        buttons = []
        for key in selected_keys:
            category = categories.get(key)
            if category is None:
                continue
            category_items = items_by_category[category]
            selected_count = sum(
                item["id"] in selected_items for item in category_items
            )
            buttons.append(
                [
                    {
                        "text": f"{category} ({selected_count}/{len(category_items)})",
                        "callback_data": f"item:category:{key}",
                    }
                ]
            )
        keyboard = [
            *buttons,
            [{"text": "✅ Selesai memilih item", "callback_data": "item:done"}],
            self._draft_back_button_row(),
        ]
        self._send_draft_message(
            draft,
            (notice + "\n" if notice else "")
            + "Pilih kategori untuk membuka daftar jenis item. Di dalam kategori, tandai semua item yang dimiliki; kamu bisa memilih lebih dari satu.",
            {"inline_keyboard": keyboard},
        )

    def _send_category_items_keyboard(
        self,
        draft: dict[str, Any],
        category_key: str,
        notice: str | None = None,
    ) -> None:
        data = draft["data"]
        categories = data.get(
            "category_options", self.database.current_settings()["account_categories"]
        )
        category = categories.get(category_key)
        if category is None or category_key not in data.get("selected_categories", []):
            self._send_item_keyboard(draft, "Kategori tidak tersedia untuk posting ini.")
            return
        selected_ids = {int(item_id) for item_id in data.get("selected_item_ids", [])}
        buttons = [
            [
                {
                    "text": ("✅ " if item["id"] in selected_ids else "")
                    + (item.get("emoji") or "")
                    + item["name"][:60],
                    "callback_data": f"item:select:{item['id']}",
                }
            ]
            for item in self.database.list_items(category)
        ]
        keyboard = [
            *buttons,
            [{"text": "➕ Tambah jenis item", "callback_data": f"item:add:{category_key}"}],
            [{"text": "⬅️ Kembali ke kategori", "callback_data": "item:back"}],
            self._draft_back_button_row(),
            [{"text": "✅ Selesai memilih item", "callback_data": "item:done"}],
        ]
        self._send_draft_message(
            draft,
            (notice + "\n" if notice else "")
            + f"Pilih satu atau beberapa jenis {category}. Tekan item lagi untuk membatalkan pilihannya.",
            {"inline_keyboard": keyboard},
        )

    def _start_adding_item(
        self, draft: dict[str, Any], category_key: str
    ) -> None:
        data = draft["data"]
        if category_key not in data.get("selected_categories", []):
            return
        category = data.get("category_options", {}).get(category_key)
        if category is None:
            return
        data["pending_item_category"] = category
        data["active_item_category_key"] = category_key
        draft = self.database.update_draft(
            draft["id"], data=data, step="new_item_name"
        )
        self._send_draft_message(
            draft,
            f"Kirim nama item baru untuk kategori {category} (maksimal 80 karakter).",
            {"inline_keyboard": [self._draft_back_button_row()]},
        )

    def _save_new_item_name(self, draft: dict[str, Any], value: str) -> None:
        name = value.strip()
        if not name or len(name) > 80:
            self._send_draft_message(
                draft, "Nama item wajib diisi dan maksimal 80 karakter."
            )
            return
        data = draft["data"]
        data["pending_item_name"] = name
        draft = self.database.update_draft(
            draft["id"], data=data, step="new_item_emoji"
        )
        self._send_draft_message(
            draft,
            "Kirim emoji/icon untuk item ini, atau /skip jika tanpa emoji.",
            {"inline_keyboard": [self._draft_back_button_row()]},
        )

    def _save_new_item_emoji(self, draft: dict[str, Any], value: str) -> None:
        emoji = value.strip()
        if self._is_command(emoji, "skip") or emoji == "-":
            emoji = ""
        if len(emoji) > 8:
            self._send_draft_message(
                draft, "Emoji maksimal 8 karakter, atau /skip untuk tanpa emoji."
            )
            return
        data = draft["data"]
        item = self.database.upsert_item(
            data["pending_item_category"], data["pending_item_name"], emoji
        )
        selected = [int(item_id) for item_id in data.get("selected_item_ids", [])]
        notice = "Item tersimpan ke daftar dan dipilih untuk posting ini."
        if len(selected) >= MAX_LISTING_ITEMS:
            notice = "Item tersimpan di daftar, tetapi maksimal 20 item dapat dipilih per posting."
        elif item["id"] not in selected:
            selected.append(item["id"])
        data["selected_item_ids"] = selected
        data.pop("pending_item_category", None)
        data.pop("pending_item_name", None)
        active_key = data.get("active_item_category_key", "")
        draft = self.database.update_draft(draft["id"], data=data, step="items")
        if active_key:
            self._send_category_items_keyboard(draft, active_key, notice)
        else:
            self._send_item_keyboard(draft, notice)

    def _finish_item_selection(self, draft: dict[str, Any]) -> None:
        selected_ids = [int(item_id) for item_id in draft["data"].get("selected_item_ids", [])]
        selected = set(selected_ids)
        selected_items = [
            item for item in self.database.list_items() if item["id"] in selected
        ]
        data = draft["data"]
        data["items"] = [
            {"category": item["category"], "name": (item.get("emoji") or "") + item["name"]}
            for item in selected_items
        ]
        field_by_category = {
            "fruit": "fruit",
            "melee": "melee",
            "fighting style": "melee",
            "fightingstyle": "melee",
            "sword": "sword",
            "gun": "gun",
            "accessories": "accessories",
            "race": "race",
            "awaken": "awaken",
            "perm": "permanent",
            "permanent": "permanent",
            "gamepass": "gamepass",
        }
        selected_by_field: dict[str, list[str]] = defaultdict(list)
        for item in selected_items:
            normalized_category = re.sub(
                r"[ _-]+", " ", item["category"].casefold()
            ).strip()
            target_field = field_by_category.get(normalized_category)
            if target_field is not None:
                selected_by_field[target_field].append(
                    (item.get("emoji") or "") + item["name"]
                )
        for field in (
            "fruit",
            "melee",
            "sword",
            "gun",
            "accessories",
            "race",
            "awaken",
            "permanent",
            "gamepass",
        ):
            data[field] = ", ".join(selected_by_field[field]) or "-"
        draft = self.database.update_draft(draft["id"], data=data, step="level")
        self._ask_for_step(draft, "level")

    def _send_preview(self, draft: dict[str, Any]) -> None:
        rates = self._current_rates()
        title = draft["data"].get(
            "website_title", self._default_website_title(draft["data"])
        )
        text = (
            f"Judul website: {title}\n\n"
            f"{self.formatter.plain_text(draft['data'], rates)}\n\n"
            "Posting akan membuat produk aktif di website dan mengirim foto serta detail ke channel."
        )
        markup = {
            "inline_keyboard": [
                self._draft_back_button_row(),
                [
                    {"text": "✅ Posting Website + Telegram", "callback_data": "publish"},
                    {"text": "❌ Batal", "callback_data": "cancel"},
                ],
            ]
        }
        self._send_draft_message(draft, text, markup)

    @staticmethod
    def _draft_back_button_row() -> list[dict[str, str]]:
        return [{"text": "⬅️ Kembali", "callback_data": "draft:back"}]

    def _previous_step(self, step: str, account_template: str) -> str | None:
        if account_template == "generic":
            return {
                "photos": "game",
                "username": "photos",
                "website_title": "username",
                "details": "website_title",
                "price": "details",
                "preview": "price",
            }.get(step)
        if account_template == "fisch":
            return {
                "photos": "game",
                "username": "photos",
                "website_title": "username",
                "level": "website_title",
                "rod": "level",
                "money": "rod",
                "aquarium_money": "money",
                "aquarium_exp": "aquarium_money",
                "aquarium_item": "aquarium_exp",
                "gamepass": "aquarium_item",
                "price": "gamepass",
                "preview": "price",
            }.get(step)
        return {
            "photos": "game",
            "username": "photos",
            "website_title": "username",
            "categories": "website_title",
            "items": "categories",
            "level": "items",
            "belly": "level",
            "fragment": "belly",
            "stat_refund": "fragment",
            "price": "stat_refund",
            "preview": "price",
        }.get(step)

    def _go_back(self, draft: dict[str, Any]) -> None:
        previous = self._previous_step(
            draft["step"], draft["data"].get("account_template", "blox_fruit")
        )
        if previous is None:
            self._send_draft_message(draft, "Tidak ada langkah sebelumnya.")
            return
        draft = self.database.update_draft(draft["id"], step=previous)
        if previous == "game":
            self._send_game_category_keyboard(draft)
        elif previous == "photos":
            self._send_draft_message(
                draft,
                "Kirim foto akun (maksimal 20 foto). Setelah semua foto terkirim, kirim /done.",
                {"inline_keyboard": [self._draft_back_button_row()]},
            )
        elif previous == "categories":
            self._send_category_keyboard(draft)
        elif previous == "items":
            data = draft["data"]
            data.pop("active_item_category_key", None)
            draft = self.database.update_draft(draft["id"], data=data)
            self._send_item_keyboard(draft)
        elif previous == "new_item_name":
            self._send_draft_message(
                draft,
                f"Nama item saat ini: {draft['data'].get('pending_item_name', '')}. Kirim nama baru untuk mengubahnya.",
                {"inline_keyboard": [self._draft_back_button_row()]},
            )
        else:
            self._ask_for_step(draft, previous)

    def _handle_callback(
        self,
        callback: dict[str, Any],
        update_id: int,
        telegram_user_id: str,
    ) -> None:
        callback_id = str(callback.get("id", ""))
        if callback_id:
            self.telegram.answer_callback_query(callback_id)
        message = callback.get("message")
        if not isinstance(message, dict):
            return
        chat = message.get("chat")
        if not isinstance(chat, dict) or chat.get("type") != "private":
            return
        chat_id = str(chat.get("id", ""))
        message_id = message.get("message_id")
        if not isinstance(message_id, int):
            message_id = None
        callback_data = str(callback.get("data", ""))

        if self._handle_menu_callback(
            callback_data, telegram_user_id, chat_id, message_id, update_id
        ):
            return

        draft = self.database.latest_active_draft(telegram_user_id)
        if (
            draft is None
            or (
                draft["last_update_id"] is not None
                and update_id <= draft["last_update_id"]
            )
        ):
            return
        draft = self.database.update_draft(
            draft["id"], last_update_id=update_id
        )

        if callback_data.startswith("cat:"):
            self._handle_category_callback(draft, callback_data[4:])
        elif callback_data.startswith("game:"):
            self._handle_game_callback(draft, callback_data[5:])
        elif callback_data.startswith("item:"):
            self._handle_item_callback(draft, callback_data[5:])
        elif callback_data == "draft:back":
            self._go_back(draft)
        elif draft["step"] == "preview" and callback_data == "cancel":
            self._cancel_draft(draft)
        elif draft["step"] == "preview" and callback_data == "publish":
            self._publish_product(draft)

    def _handle_menu_callback(
        self,
        callback_data: str,
        telegram_user_id: str,
        chat_id: str,
        message_id: int | None,
        update_id: int,
    ) -> bool:
        if callback_data == "menu:new":
            self.database.clear_pending_input(telegram_user_id)
            self._start_draft(telegram_user_id, chat_id, update_id)
            return True
        if callback_data == "menu:main":
            self._send_or_edit(
                chat_id,
                message_id,
                "Menu utama bot posting akun:",
                self._main_menu_markup(),
            )
            return True
        if callback_data == "menu:settings":
            self.database.clear_pending_input(telegram_user_id)
            self._send_settings_menu(chat_id, message_id)
            return True
        if callback_data == "menu:rates":
            self.database.clear_pending_input(telegram_user_id)
            self._send_rates_menu(chat_id, message_id)
            return True
        if callback_data == "menu:catalog":
            self.database.clear_pending_input(telegram_user_id)
            self._send_catalog_menu(chat_id, message_id)
            return True
        if callback_data == "menu:help":
            self._send_or_edit(
                chat_id,
                message_id,
                self._help_text(),
                self._main_menu_markup(),
            )
            return True
        if callback_data == "catalog:main":
            self._send_catalog_menu(chat_id, message_id)
            return True
        if callback_data.startswith("catalog:delete-confirm:"):
            item_id = self._catalog_item_id(callback_data, "catalog:delete-confirm:")
            item = self.database.get_item(item_id) if item_id is not None else None
            if item is None:
                self._send_catalog_menu(chat_id, message_id, "Item tidak ditemukan atau sudah dihapus.")
                return True
            categories = self.database.current_settings()["account_categories"]
            category_key = next(
                (key for key, label in categories.items() if label == item["category"]),
                None,
            )
            if self.database.delete_item(item["id"]):
                if category_key is None:
                    self._send_catalog_menu(chat_id, message_id, "Item berhasil dihapus.")
                else:
                    self._send_catalog_category(
                        chat_id,
                        message_id,
                        category_key,
                        f"Item {item.get('emoji') or ''}{item['name']} berhasil dihapus.",
                    )
            elif category_key is None:
                self._send_catalog_menu(chat_id, message_id, "Item tidak ditemukan atau sudah dihapus.")
            else:
                self._send_catalog_category(
                    chat_id, message_id, category_key, "Item tidak ditemukan atau sudah dihapus."
                )
            return True
        if callback_data.startswith("catalog:delete:"):
            item_id = self._catalog_item_id(callback_data, "catalog:delete:")
            item = self.database.get_item(item_id) if item_id is not None else None
            if item is None:
                self._send_catalog_menu(chat_id, message_id, "Item tidak ditemukan atau sudah dihapus.")
                return True
            categories = self.database.current_settings()["account_categories"]
            category_key = next(
                (key for key, label in categories.items() if label == item["category"]),
                None,
            )
            markup = {
                "inline_keyboard": [
                    [{"text": "Ya, hapus item", "callback_data": f"catalog:delete-confirm:{item['id']}"}],
                    [{
                        "text": "Batal",
                        "callback_data": f"catalog:category:{category_key}" if category_key else "catalog:main",
                    }],
                ]
            }
            self._send_or_edit(
                chat_id,
                message_id,
                f"Hapus {item.get('emoji') or ''}{item['name']} dari kategori {item['category']}?",
                markup,
            )
            return True
        if callback_data == "catalog:add-category":
            self.database.set_pending_input(
                telegram_user_id,
                {"type": "catalog_category", "message_id": message_id},
            )
            self._edit_pending_prompt(
                chat_id,
                message_id,
                "Kirim nama kategori baru (maksimal 30 karakter), atau /cancel untuk batal.",
            )
            return True
        if callback_data.startswith("catalog:category:"):
            self._send_catalog_category(
                chat_id, message_id, callback_data[len("catalog:category:") :]
            )
            return True
        if callback_data.startswith("catalog:add-item:"):
            category_key = callback_data[len("catalog:add-item:") :]
            category = self.database.current_settings()["account_categories"].get(
                category_key
            )
            if category is None:
                self._send_catalog_menu(chat_id, message_id, "Kategori tidak ditemukan.")
                return True
            self.database.set_pending_input(
                telegram_user_id,
                {
                    "type": "catalog_item_name",
                    "category_key": category_key,
                    "message_id": message_id,
                },
            )
            self._edit_pending_prompt(
                chat_id,
                message_id,
                f"Kirim nama jenis item untuk kategori {category} (maksimal 80 karakter), atau /cancel untuk batal.",
            )
            return True
        if callback_data.startswith("settings:edit:"):
            field = callback_data[len("settings:edit:") :]
            if field not in SETTING_LABELS:
                return True
            self.database.set_pending_input(
                telegram_user_id,
                {"type": "default", "field": field, "message_id": message_id},
            )
            current_value = self._account_defaults().get(field, "-")
            self._edit_pending_prompt(
                chat_id,
                message_id,
                f"Kirim nilai default untuk {SETTING_LABELS[field]}. Saat ini: {current_value}. /skip untuk mengembalikan default awal, /cancel untuk batal.",
            )
            return True
        if callback_data.startswith("rates:edit:"):
            currency = callback_data[len("rates:edit:") :]
            if currency not in {"myr", "usd"}:
                return True
            self.database.set_pending_input(
                telegram_user_id,
                {"type": "rate", "field": currency, "message_id": message_id},
            )
            sample = "3600" if currency == "myr" else "15000"
            label = "RM" if currency == "myr" else "USD"
            self._edit_pending_prompt(
                chat_id,
                message_id,
                f"Kirim nilai IDR untuk 1 {label}, misalnya {sample}. /cancel untuk batal.",
            )
            return True
        return False

    def _catalog_item_id(self, callback_data: str, prefix: str) -> int | None:
        raw_item_id = callback_data[len(prefix) :]
        if not raw_item_id.isdecimal():
            return None
        return int(raw_item_id)

    def _help_text(self) -> str:
        return (
            "Perintah bot:\n"
            "/start atau /help — tampilkan bantuan\n"
            "/menu — buka menu utama\n"
            "/new — mulai posting akun\n"
            "/done — selesai mengirim foto atau memilih item\n"
            "/skip — gunakan nilai default untuk kolom opsional\n"
            "/cancel — batalkan draft atau pengaturan yang sedang diedit\n"
            "/settings — atur nilai default untuk posting baru\n"
            "/rates — lihat kurs saat ini\n"
            "/setrate RM 3600 — atur kurs Telegram IDR per 1 RM\n"
            "/setrate USD 15000 — atur kurs Telegram IDR per 1 USD\n\n"
            "Kelola kategori dan jenis item dari menu utama. Nilai default Race, Awaken, "
            "Permanent, Gamepass, dan Stat Refund dipakai jika kamu mengirim /skip; "
            "ubah kapan saja lewat /settings."
        )

    def _handle_category_callback(
        self, draft: dict[str, Any], action: str
    ) -> None:
        if draft["step"] != "categories":
            return
        if action == "add":
            draft = self.database.update_draft(draft["id"], step="new_category")
            self._send_draft_message(
                draft,
                "Kirim nama kategori baru (maksimal 30 karakter).",
                {"inline_keyboard": [self._draft_back_button_row()]},
            )
            return
        if action == "done":
            self._finish_category_selection(draft)
            return
        data = draft["data"]
        if action not in data.get("category_options", {}):
            return
        selected = data.get("selected_categories", [])
        if action in selected:
            selected = [key for key in selected if key != action]
        else:
            selected.append(action)
        data["selected_categories"] = selected
        draft = self.database.update_draft(draft["id"], data=data)
        self._send_category_keyboard(draft)

    def _handle_game_callback(self, draft: dict[str, Any], action: str) -> None:
        if draft["step"] != "game" or not action.isdigit():
            return
        game_id = int(action)
        game = next(
            (
                category
                for category in self.website.game_categories()
                if category["id"] == game_id
            ),
            None,
        )
        if game is None:
            self._send_game_category_keyboard(
                draft, "Kategori game tidak ditemukan atau tidak aktif."
            )
            return
        data = draft["data"]
        game_name = game["name"]
        normalized = game_name.strip().casefold()
        data.update(
            {
                "game_category_id": game["id"],
                "game_category_name": game_name,
                "account_template": (
                    "blox_fruit"
                    if normalized == "blox fruit"
                    else "fisch"
                    if normalized == "fisch"
                    else "generic"
                ),
            }
        )
        draft = self.database.update_draft(
            draft["id"], data=data, step="photos"
        )
        self._send_draft_message(
            draft,
            f"Game dipilih: {game_name}. Kirim foto akun (maksimal 20 foto). Setelah semua foto terkirim, kirim /done. Kirim /cancel untuk membatalkan.",
            {"inline_keyboard": [self._draft_back_button_row()]},
        )

    def _send_game_category_keyboard(
        self,
        draft: dict[str, Any],
        notice: str | None = None,
        game_categories: list[dict[str, Any]] | None = None,
    ) -> None:
        categories = game_categories or self.website.game_categories()
        buttons = [
            [
                {
                    "text": category["name"][:50],
                    "callback_data": f"game:{category['id']}",
                }
            ]
            for category in categories
        ]
        if not buttons:
            self._send_draft_message(
                draft,
                "Belum ada kategori game aktif. Aktifkan kategori game di Admin, lalu kirim /cancel sebelum membuat draft baru.",
                {"inline_keyboard": []},
            )
            return
        self._send_draft_message(
            draft,
            (notice + "\n" if notice else "") + "Pilih kategori game untuk akun ini:",
            {"inline_keyboard": buttons},
        )

    def _handle_item_callback(self, draft: dict[str, Any], action: str) -> None:
        if draft["step"] != "items":
            return
        if action == "done":
            self._finish_item_selection(draft)
            return
        if action == "back":
            data = draft["data"]
            data.pop("active_item_category_key", None)
            draft = self.database.update_draft(draft["id"], data=data)
            self._send_item_keyboard(draft)
            return
        if action.startswith("category:"):
            category_key = action[len("category:") :]
            if category_key not in draft["data"].get("selected_categories", []):
                return
            data = draft["data"]
            data["active_item_category_key"] = category_key
            draft = self.database.update_draft(draft["id"], data=data)
            self._send_category_items_keyboard(draft, category_key)
            return
        if action.startswith("add:"):
            self._start_adding_item(draft, action[4:])
            return
        if not action.startswith("select:") or not action[7:].isdigit():
            return
        item_id = int(action[7:])
        item = self.database.get_item(item_id)
        data = draft["data"]
        categories = data.get("category_options", {})
        selected_category_labels = {
            categories[key]
            for key in data.get("selected_categories", [])
            if key in categories
        }
        active_key = data.get("active_item_category_key", "")
        active_label = categories.get(active_key)
        if (
            item is None
            or item["category"] not in selected_category_labels
            or (active_label is not None and item["category"] != active_label)
        ):
            return
        selected = [int(value) for value in data.get("selected_item_ids", [])]
        if item_id in selected:
            selected.remove(item_id)
        elif len(selected) >= MAX_LISTING_ITEMS:
            self._send_draft_message(
                draft, "Maksimal 20 item dapat dipilih per posting."
            )
            return
        else:
            selected.append(item_id)
        data["selected_item_ids"] = selected
        draft = self.database.update_draft(draft["id"], data=data)
        if active_label is not None:
            self._send_category_items_keyboard(draft, active_key)
        else:
            self._send_item_keyboard(draft)

    def _publish_product(self, draft: dict[str, Any]) -> None:
        data = draft["data"]
        rates = self._current_rates()
        data["description"] = self.formatter.plain_text(data, rates)
        if not self.database.claim_draft_for_publishing(draft["id"], data):
            return
        draft = self.database.get_draft(draft["id"])
        product_created = False
        try:
            product = self.website.create_account_product(draft)
            product_created = True
        finally:
            if not product_created:
                self.database.update_draft(draft["id"], status="active")
        draft = self.database.update_draft(
            draft["id"],
            product_id=product["product_id"],
            product_url=product["product_url"],
        )
        self.database.enqueue_publish(draft["id"])
        self._send_draft_message(
            draft,
            "Produk sudah tayang di website: "
            + product["product_url"]
            + "\nPosting foto dan detail ke channel sedang diproses.",
            {"inline_keyboard": []},
        )

    def publish_listing(self, draft_id: int) -> None:
        draft = self.database.get_draft(draft_id)
        if draft["status"] == "published":
            return
        if not self.settings.channel_id:
            raise RuntimeError("TELEGRAM_CHANNEL_ID is not configured.")
        if not draft.get("product_url"):
            raise RuntimeError("The account listing has no website product.")
        images = draft["images"]
        if not images:
            raise RuntimeError("The account listing has no photos to publish.")

        rates = self._current_rates()
        while draft["channel_media_offset"] < len(images):
            offset = draft["channel_media_offset"]
            batch = images[offset : offset + 10]
            caption = None
            if not draft["channel_text_sent"] and offset == 0:
                caption = self.formatter.telegram_html(
                    draft["data"], rates, draft["product_url"]
                )
            self.telegram.send_photo_group(
                self.settings.channel_id, batch, caption
            )
            draft = self.database.update_draft(
                draft["id"],
                channel_media_offset=offset + len(batch),
                channel_text_sent=draft["channel_text_sent"] or caption is not None,
            )

        if not draft["channel_text_sent"]:
            text = self.formatter.telegram_html(
                draft["data"], rates, draft["product_url"]
            )
            self.telegram.send_message(
                self.settings.channel_id, text, parse_mode="HTML"
            )
            draft = self.database.update_draft(
                draft["id"], channel_text_sent=True
            )

        self.website.mark_listing_published(draft["external_id"])
        self.telegram.send_message(
            draft["chat_id"],
            "Posting selesai. Produk website dan channel sudah tayang: "
            + draft["product_url"],
        )
        self.database.update_draft(draft["id"], status="published")

    def _cancel_draft(self, draft: dict[str, Any]) -> None:
        for image in draft["images"]:
            try:
                target = Path(image).resolve()
                target.relative_to(self.settings.media_directory.resolve())
                target.unlink(missing_ok=True)
            except OSError:
                logger.exception("Could not remove canceled Telegram draft photo.")
            except ValueError:
                logger.error("Refusing to remove a photo outside the bot media directory.")
        draft = self.database.update_draft(draft["id"], status="cancelled")
        self._send_draft_message(
            draft, "Draft dibatalkan.", {"inline_keyboard": []}
        )
