import tempfile
import unittest
from pathlib import Path

import httpx

from python_bot.telegram_api import TelegramApi, TelegramApiError


class TelegramApiTests(unittest.TestCase):
    def setUp(self) -> None:
        self.temporary_directory = tempfile.TemporaryDirectory()
        self.api = TelegramApi("test-token", Path(self.temporary_directory.name))
        self.requests: list[httpx.Request] = []
        self.api.client.close()
        self.api.client = httpx.Client(
            timeout=httpx.Timeout(connect=5, read=60, write=60, pool=5),
            transport=httpx.MockTransport(self.handle_request),
        )

    def tearDown(self) -> None:
        self.api.close()
        self.temporary_directory.cleanup()

    def handle_request(self, request: httpx.Request) -> httpx.Response:
        self.requests.append(request)
        return httpx.Response(200, json={"ok": True, "result": []})

    def test_long_polling_uses_bounded_timeout_and_requested_offset(self) -> None:
        updates = self.api.get_updates(123)

        self.assertEqual([], updates)
        self.assertEqual(
            "https://api.telegram.org/bottest-token/getUpdates",
            str(self.requests[0].url),
        )
        self.assertIn("offset=123", self.requests[0].read().decode())
        self.assertEqual(
            {"connect": 5, "read": 40, "write": 10, "pool": 5},
            self.requests[0].extensions["timeout"],
        )

    def test_regular_api_calls_keep_the_client_timeout(self) -> None:
        self.api.call("getMe")

        self.assertEqual(
            {"connect": 5, "read": 60, "write": 60, "pool": 5},
            self.requests[0].extensions["timeout"],
        )

    def test_request_errors_do_not_expose_the_bot_token_in_the_api_url(self) -> None:
        def fail_with_token_in_url(_request: httpx.Request) -> httpx.Response:
            request = httpx.Request(
                "POST",
                "https://api.telegram.org/bottest-token/getMe",
            )
            raise httpx.ConnectError("connection failed", request=request)

        self.api.client.close()
        self.api.client = httpx.Client(
            transport=httpx.MockTransport(fail_with_token_in_url)
        )

        with self.assertRaises(TelegramApiError) as raised:
            self.api.call("getMe")

        self.assertNotIn("test-token", str(raised.exception))
        self.assertIsNone(raised.exception.__cause__)


if __name__ == "__main__":
    unittest.main()
