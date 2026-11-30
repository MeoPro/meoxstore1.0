from __future__ import annotations

import tempfile
from contextlib import ExitStack
from pathlib import Path
from typing import Any

import httpx
from PIL import Image, ImageOps


class WebsiteApiError(RuntimeError):
    pass


class WebsiteApi:
    def __init__(self, base_url: str, token: str, media_directory: Path) -> None:
        self.base_url = base_url.rstrip("/") + "/api/v1/telegram-bot/"
        self.media_directory = media_directory
        self.client = httpx.Client(
            base_url=self.base_url,
            headers={"Authorization": f"Bearer {token}", "Accept": "application/json"},
            timeout=httpx.Timeout(connect=5, read=30, write=30, pool=5),
            follow_redirects=False,
        )

    def close(self) -> None:
        self.client.close()

    def game_categories(self) -> list[dict[str, Any]]:
        response = self._request("GET", "/games")
        categories = response.get("data")
        if not isinstance(categories, list):
            raise WebsiteApiError("Website API returned an invalid game category list.")

        parsed = []
        for category in categories:
            if (
                not isinstance(category, dict)
                or not isinstance(category.get("id"), int)
                or not isinstance(category.get("name"), str)
                or not isinstance(category.get("slug"), str)
            ):
                raise WebsiteApiError("Website API returned an invalid game category.")
            parsed.append(category)
        return parsed

    def rates(self) -> dict[str, str | int | float]:
        response = self._request("GET", "/rates")
        rates = response.get("data")
        if (
            not isinstance(rates, dict)
            or not self._is_number(rates.get("idr_per_myr"))
            or not self._is_number(rates.get("idr_per_usd"))
        ):
            raise WebsiteApiError("Website API returned invalid currency rates.")
        return {
            "idr_per_myr": rates["idr_per_myr"],
            "idr_per_usd": rates["idr_per_usd"],
        }

    def create_account_product(self, draft: dict[str, Any]) -> dict[str, Any]:
        external_id = draft.get("external_id")
        images = draft.get("images")
        if not isinstance(external_id, str) or not external_id:
            raise WebsiteApiError("The account draft has no external request ID.")
        if not isinstance(images, list) or not 1 <= len(images) <= 20:
            raise WebsiteApiError("The account draft must contain between 1 and 20 photos.")

        data = draft["data"]
        self.media_directory.mkdir(parents=True, exist_ok=True)
        with tempfile.TemporaryDirectory(
            prefix="website-webp-",
            dir=self.media_directory,
        ) as temporary_directory:
            webp_paths = []
            for index, image_path in enumerate(images):
                if not isinstance(image_path, str) or not image_path:
                    raise WebsiteApiError("The account draft contains an invalid photo path.")
                path = Path(image_path)
                if not path.is_file():
                    raise WebsiteApiError(f"Account photo is missing: {path.name}")
                webp_path = Path(temporary_directory) / f"image-{index}.webp"
                self._convert_image_to_webp(path, webp_path)
                webp_paths.append(webp_path)

            with ExitStack() as stack:
                files = [
                    (
                        f"images[{index}]",
                        (
                            path.name,
                            stack.enter_context(path.open("rb")),
                            "image/webp",
                        ),
                    )
                    for index, path in enumerate(webp_paths)
                ]
                response = self._request(
                    "POST",
                    "products",
                    data={
                        "request_id": external_id,
                        "telegram_user_id": draft["telegram_user_id"],
                        "chat_id": draft["chat_id"],
                        "game_category_id": data.get("game_category_id"),
                        "username": data.get("username"),
                        "website_title": data.get("website_title"),
                        "description": data.get("description"),
                        "price_idr": data.get("price_idr"),
                    },
                    files=files,
                    timeout=180,
                )

        product = response.get("data")
        if (
            not isinstance(product, dict)
            or not isinstance(product.get("product_id"), int)
            or not isinstance(product.get("product_url"), str)
        ):
            raise WebsiteApiError("Website API returned an invalid product response.")
        return product

    @staticmethod
    def _convert_image_to_webp(source_path: Path, destination_path: Path) -> None:
        try:
            with Image.open(source_path) as source:
                oriented = ImageOps.exif_transpose(source)
                if oriented is source:
                    oriented = source.copy()
                try:
                    has_alpha = "A" in oriented.getbands() or "transparency" in oriented.info
                    converted = oriented.convert("RGBA" if has_alpha else "RGB")
                    try:
                        converted.save(destination_path, format="WEBP", quality=84, method=6)
                    finally:
                        converted.close()
                finally:
                    oriented.close()
        except (Image.DecompressionBombError, OSError, ValueError) as error:
            raise WebsiteApiError(
                f"Unable to convert account photo {source_path.name} to WebP."
            ) from error

    def mark_listing_published(self, request_id: str) -> None:
        self._request("POST", f"listings/{request_id}/published", timeout=15)

    def _request(
        self,
        method: str,
        path: str,
        data: dict[str, Any] | None = None,
        files: list[tuple[str, tuple[str, Any, str]]] | None = None,
        timeout: float | None = None,
    ) -> dict[str, Any]:
        request_options = {} if timeout is None else {"timeout": timeout}
        try:
            response = self.client.request(
                method,
                path.lstrip("/"),
                data=data,
                files=files,
                **request_options,
            )
            response.raise_for_status()
            payload = response.json()
        except (httpx.HTTPError, ValueError) as error:
            raise WebsiteApiError(f"Website API {method} {path} failed: {error}") from error
        if not isinstance(payload, dict):
            raise WebsiteApiError(f"Website API {method} {path} returned invalid JSON.")
        return payload

    @staticmethod
    def _is_number(value: Any) -> bool:
        if isinstance(value, bool):
            return False
        if isinstance(value, (int, float)):
            return True
        if isinstance(value, str):
            try:
                float(value)
            except ValueError:
                return False
            return True
        return False
