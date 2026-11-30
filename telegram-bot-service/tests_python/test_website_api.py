import tempfile
import unittest
from pathlib import Path

import httpx

from python_bot.website_api import WebsiteApi, WebsiteApiError


class WebsiteApiTests(unittest.TestCase):
    def setUp(self) -> None:
        self.temporary_directory = tempfile.TemporaryDirectory()
        self.media_directory = Path(self.temporary_directory.name)
        self.api = WebsiteApi(
            "https://meoxstore.com",
            "test-token",
            self.media_directory,
        )
        self.requests: list[httpx.Request] = []

    def tearDown(self) -> None:
        self.api.close()
        self.temporary_directory.cleanup()

    def use_mock_transport(self, handler) -> None:
        self.api.client.close()
        self.api.client = httpx.Client(
            base_url=self.api.base_url,
            headers={
                "Authorization": "Bearer test-token",
                "Accept": "application/json",
            },
            timeout=httpx.Timeout(connect=5, read=30, write=30, pool=5),
            transport=httpx.MockTransport(handler),
        )

    def test_game_categories_use_versioned_api_path_and_bearer_auth(self) -> None:
        def handler(request: httpx.Request) -> httpx.Response:
            self.requests.append(request)
            return httpx.Response(
                200,
                json={"data": [{"id": 3, "name": "Blox Fruits", "slug": "blox-fruits"}]},
            )

        self.use_mock_transport(handler)

        categories = self.api.game_categories()

        self.assertEqual("Blox Fruits", categories[0]["name"])
        self.assertEqual("/api/v1/telegram-bot/games", self.requests[0].url.path)
        self.assertEqual(
            "Bearer test-token",
            self.requests[0].headers["Authorization"],
        )
        self.assertEqual(
            {"connect": 5, "read": 30, "write": 30, "pool": 5},
            self.requests[0].extensions["timeout"],
        )

    def test_product_creation_uploads_images_to_versioned_api_path(self) -> None:
        image_path = self.media_directory / "photo.jpg"
        image_path.write_bytes(b"fake-jpeg-data")

        def handler(request: httpx.Request) -> httpx.Response:
            self.requests.append(request)
            body = request.read()
            self.assertIn(b"fake-jpeg-data", body)
            return httpx.Response(
                200,
                json={
                    "data": {
                        "product_id": 18,
                        "product_url": "https://meoxstore.com/products/18",
                    }
                },
            )

        self.use_mock_transport(handler)

        product = self.api.create_account_product(
            {
                "external_id": "request-18",
                "telegram_user_id": "admin-1",
                "chat_id": "chat-1",
                "images": [str(image_path)],
                "data": {
                    "game_category_id": 3,
                    "username": "account",
                    "website_title": "Account",
                    "description": "Details",
                    "price_idr": 50000,
                },
            }
        )

        self.assertEqual(18, product["product_id"])
        self.assertEqual(
            "/api/v1/telegram-bot/products",
            self.requests[0].url.path,
        )

    def test_invalid_category_response_is_rejected(self) -> None:
        self.use_mock_transport(
            lambda _request: httpx.Response(200, json={"data": [{"name": "invalid"}]})
        )

        with self.assertRaises(WebsiteApiError):
            self.api.game_categories()


if __name__ == "__main__":
    unittest.main()
