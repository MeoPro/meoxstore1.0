import json
import tempfile
import unittest
from pathlib import Path

from python_bot.database import Database


class DatabaseTests(unittest.TestCase):
    def setUp(self) -> None:
        self.temporary_directory = tempfile.TemporaryDirectory()
        self.database = Database(Path(self.temporary_directory.name) / "bot.sqlite3")

    def tearDown(self) -> None:
        self.temporary_directory.cleanup()

    def test_update_queue_deduplicates_and_claims_persistently(self) -> None:
        payload = {"update_id": 41, "message": {"text": "/start"}}
        self.database.enqueue_update(payload)
        self.database.enqueue_update(payload)

        job = self.database.claim_update()

        self.assertEqual(
            {"update_id": 41, "payload": payload, "attempts": 1},
            job,
        )
        self.database.finish_update(41)
        self.assertIsNone(self.database.claim_update())

    def test_publish_job_is_linked_to_draft_and_claimed_once(self) -> None:
        draft = self.database.create_draft(
            "request-1", "admin-1", "chat-1", {"username": "sample"}, 1
        )
        self.database.enqueue_publish(draft["id"])
        self.database.enqueue_publish(draft["id"])

        job = self.database.claim_publish()

        self.assertEqual(draft["id"], job["draft_id"])
        self.assertEqual(1, job["attempts"])
        self.assertIsNone(self.database.claim_publish())

    def test_only_one_confirmation_can_claim_a_preview_draft(self) -> None:
        draft = self.database.create_draft(
            "request-claim",
            "admin-1",
            "chat-1",
            {"username": "sample"},
            1,
        )
        self.database.update_draft(draft["id"], step="preview")

        self.assertTrue(
            self.database.claim_draft_for_publishing(
                draft["id"], {"username": "sample", "description": "listing"}
            )
        )
        self.assertFalse(
            self.database.claim_draft_for_publishing(
                draft["id"], {"username": "sample", "description": "listing"}
            )
        )
        self.assertEqual("publishing", self.database.get_draft(draft["id"])["status"])

    def test_pending_input_expires_and_is_removed(self) -> None:
        self.database.set_pending_input("admin-1", {"field": "rate"}, lifetime=0)

        self.assertIsNone(self.database.get_pending_input("admin-1"))

    def test_draft_payload_round_trips_as_json(self) -> None:
        data = {"username": "sample", "items": ["fruit", "sword"]}
        draft = self.database.create_draft("request-2", "admin-1", "chat-1", data, 2)

        self.assertEqual(json.loads(json.dumps(data)), draft["data"])


if __name__ == "__main__":
    unittest.main()
