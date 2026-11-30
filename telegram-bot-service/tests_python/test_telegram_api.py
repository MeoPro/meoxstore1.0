import io
import logging
import tempfile
import unittest
from pathlib import Path

import httpx

from python_bot.__main__ import _configure_logging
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

    def test_httpx_request_logs_do_not_emit_tokenized_api_urls(self) -> None:
        root_logger = logging.getLogger()
        httpx_logger = logging.getLogger("httpx")
        previous_root_level = root_logger.level
        previous_httpx_level = httpx_logger.level
        output = io.StringIO()
        handler = logging.StreamHandler(output)
        httpx_logger.addHandler(handler)
        try:
            _configure_logging("INFO")
            root_logger.setLevel(logging.INFO)
            self.api.call("getMe")
            self.assertEqual("", output.getvalue())
        finally:
            httpx_logger.removeHandler(handler)
            httpx_logger.setLevel(previous_httpx_level)
            root_logger.setLevel(previous_root_level)


if __name__ == "__main__":
    unittest.main()
