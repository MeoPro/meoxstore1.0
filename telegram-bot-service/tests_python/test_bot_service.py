import tempfile
import unittest
from pathlib import Path
from typing import Any

from python_bot.bot_service import TelegramAccountBot
from python_bot.config import Settings
from python_bot.database import Database
from python_bot.formatter import AccountListingFormatter


class FakeTelegram:
    def __init__(self) -> None:
        self.messages: list[tuple[Any, ...]] = []
        self.photo_groups: list[tuple[str, list[str], str | None]] = []
        self.answered_callbacks: list[str] = []

    def send_message(self, *args: Any, **kwargs: Any) -> dict[str, Any]:
        self.messages.append((*args, kwargs))
        return {"message_id": len(self.messages)}

    def edit_message_text(self, *args: Any, **kwargs: Any) -> dict[str, Any]:
        self.messages.append((*args, kwargs))
        return {"message_id": args[1]}

    def answer_callback_query(self, callback_id: str) -> None:
        self.answered_callbacks.append(callback_id)

    def download_photo(self, file_id: str) -> str:
        return str(self.media_directory / f"{file_id}.jpg")

    def send_photo_group(
        self, chat_id: str, images: list[str], caption: str | None = None
    ) -> list[dict[str, Any]]:
        self.photo_groups.append((chat_id, images, caption))
        return []


class FakeWebsite:
    def __init__(self) -> None:
        self.category_requests = 0
        self.created_product_draft_ids: list[str] = []
        self.published_request_ids: list[str] = []

    def game_categories(self) -> list[dict[str, Any]]:
        self.category_requests += 1
        return [{"id": 7, "name": "Blox Fruits", "slug": "blox-fruits"}]

    def rates(self) -> dict[str, str]:
        return {"idr_per_myr": "3600", "idr_per_usd": "15000"}

    def create_account_product(self, draft: dict[str, Any]) -> dict[str, Any]:
        self.created_product_draft_ids.append(draft["external_id"])
        return {
            "product_id": 50,
            "product_url": "https://meoxstore.com/products/50",
        }

    def mark_listing_published(self, request_id: str) -> None:
        self.published_request_ids.append(request_id)


class TelegramAccountBotTests(unittest.TestCase):
    def setUp(self) -> None:
        self.temporary_directory = tempfile.TemporaryDirectory()
        root = Path(self.temporary_directory.name)
        self.database = Database(root / "data" / "bot.sqlite3")
        self.telegram = FakeTelegram()
        self.telegram.media_directory = root / "data" / "media"
        self.telegram.media_directory.mkdir(parents=True)
        self.website = FakeWebsite()
        settings = Settings(
            bot_token="test-token",
            admin_ids=frozenset({"12345"}),
            channel_id="-10012345",
            website_api_url="https://meoxstore.com",
            website_api_token="service-token",
            database_path=root / "data" / "bot.sqlite3",
            media_directory=self.telegram.media_directory,
            post_chat="t.me/MeoXStores",
            post_instagram="@akunbloxfruit.store",
            log_level="INFO",
        )
        self.bot = TelegramAccountBot(
            settings,
            self.database,
            self.telegram,
            self.website,
            AccountListingFormatter(),
        )

    def tearDown(self) -> None:
        self.temporary_directory.cleanup()

    def test_only_configured_admin_can_start_a_draft(self) -> None:
        self.bot.handle_update(
            {
                "update_id": 1,
                "message": {
                    "from": {"id": 99999},
                    "chat": {"id": 99999, "type": "private"},
                    "text": "/new",
                },
            }
        )

        self.assertIsNone(self.database.latest_active_draft("99999"))
        self.assertEqual(0, self.website.category_requests)
        self.assertEqual([], self.telegram.messages)

    def test_admin_can_start_and_select_a_website_game_category(self) -> None:
        self.bot.handle_update(
            {
                "update_id": 2,
                "message": {
                    "from": {"id": 12345},
                    "chat": {"id": 12345, "type": "private"},
                    "text": "/new",
                },
            }
        )
        draft = self.database.latest_active_draft("12345")

        self.assertEqual("game", draft["step"])
        self.assertEqual(1, self.website.category_requests)
        self.assertEqual(
            "game:7",
            self.telegram.messages[-1][2]["inline_keyboard"][0][0]["callback_data"],
        )

        self.bot.handle_update(
            {
                "update_id": 3,
                "callback_query": {
                    "id": "callback-1",
                    "from": {"id": 12345},
                    "message": {
                        "message_id": 1,
                        "chat": {"id": 12345, "type": "private"},
                    },
                    "data": "game:7",
                },
            }
        )
        draft = self.database.latest_active_draft("12345")

        self.assertEqual("photos", draft["step"])
        self.assertEqual("Blox Fruits", draft["data"]["game_category_name"])
        self.assertEqual(["callback-1"], self.telegram.answered_callbacks)

    def test_double_clicking_publish_creates_only_one_website_product(self) -> None:
        draft = self.database.create_draft(
            "request-double-click",
            "12345",
            "12345",
            {
                "account_template": "generic",
                "game_category_name": "Blox Fruits",
                "username": "sample",
                "details": "rare items",
                "price_idr": 50000,
            },
            1,
        )
        draft = self.database.update_draft(draft["id"], step="preview")

        for update_id, callback_id in ((2, "publish-1"), (3, "publish-2")):
            self.bot.handle_update(
                {
                    "update_id": update_id,
                    "callback_query": {
                        "id": callback_id,
                        "from": {"id": 12345},
                        "message": {
                            "message_id": 1,
                            "chat": {"id": 12345, "type": "private"},
                        },
                        "data": "publish",
                    },
                }
            )

        published_draft = self.database.get_draft(draft["id"])
        self.assertEqual(["request-double-click"], self.website.created_product_draft_ids)
        self.assertEqual("publishing", published_draft["status"])
        self.assertEqual(50, published_draft["product_id"])
        self.assertEqual(draft["id"], self.database.claim_publish()["draft_id"])
        self.assertIsNone(self.database.claim_publish())

    def test_publishing_resumes_channel_delivery_and_notifies_website(self) -> None:
        image_path = self.telegram.media_directory / "account.jpg"
        image_path.write_bytes(b"photo")
        draft = self.database.create_draft(
            "request-50",
            "12345",
            "12345",
            {
                "username": "sample",
                "price_idr": 50000,
                "game_category_name": "Blox Fruits",
                "account_template": "generic",
            },
            4,
        )
        draft = self.database.update_draft(
            draft["id"],
            status="publishing",
            images=[str(image_path)],
            product_id=50,
            product_url="https://meoxstore.com/products/50",
        )

        self.bot.publish_listing(draft["id"])

        published = self.database.get_draft(draft["id"])
        self.assertEqual("published", published["status"])
        self.assertEqual(1, published["channel_media_offset"])
        self.assertEqual(["request-50"], self.website.published_request_ids)
        self.assertEqual("-10012345", self.telegram.photo_groups[0][0])
        self.assertIn("Lihat di website", self.telegram.photo_groups[0][2])
        self.assertIn("Posting selesai", self.telegram.messages[-1][1])

    def test_fisch_flow_collects_aquarium_item_before_gamepass(self) -> None:
        draft = self.database.create_draft(
            "fisch-request",
            "12345",
            "12345",
            {
                "account_template": "fisch",
                "game_category_name": "Fisch",
                "username": "Jeremoser",
            },
            10,
        )
        self.database.update_draft(draft["id"], step="aquarium_exp")

        self.bot.handle_update(
            {
                "update_id": 11,
                "message": {
                    "from": {"id": 12345},
                    "chat": {"id": 12345, "type": "private"},
                    "text": "5,8K",
                },
            }
        )

        draft = self.database.get_draft(draft["id"])
        self.assertEqual("aquarium_item", draft["step"])
        self.assertIn("Aquarium Item", self.telegram.messages[-1][1])

        self.bot.handle_update(
            {
                "update_id": 12,
                "message": {
                    "from": {"id": 12345},
                    "chat": {"id": 12345, "type": "private"},
                    "text": "2",
                },
            }
        )

        draft = self.database.get_draft(draft["id"])
        self.assertEqual("gamepass", draft["step"])
        self.assertEqual("2", draft["data"]["aquarium_item"])


if __name__ == "__main__":
    unittest.main()
