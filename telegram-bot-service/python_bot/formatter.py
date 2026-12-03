from __future__ import annotations

import html
import re
import unicodedata
from decimal import Decimal, ROUND_HALF_UP
from typing import Any

_STYLIZED_UPPERCASE = dict(
    zip(
        "ABCDEFGHIJKLMNOPQRSTUVWXYZ",
        "𝘼𝘽𝘾𝘿𝙀𝙁𝙂𝙃𝙄𝙅𝙆𝙇𝙈𝙉𝙊𝙋𝙌𝙍𝙎𝙏𝙐𝙑𝙒𝙓𝙔𝙕",
        strict=True,
    )
)


class AccountListingFormatter:
    def plain_text(
        self,
        data: dict[str, Any],
        rates: dict[str, Any],
        product_url: str | None = None,
    ) -> str:
        rendered = self._render_html(data, rates, product_url)
        return html.unescape(re.sub(r"<[^>]*>", "", rendered))

    def telegram_html(
        self,
        data: dict[str, Any],
        rates: dict[str, Any],
        product_url: str | None = None,
    ) -> str:
        return self._render_html(data, rates, product_url)

    def stylize_category_name(self, category: str) -> str:
        return category.upper().translate(str.maketrans(_STYLIZED_UPPERCASE))

    def stylize_account_category_labels(self, description: str) -> str:
        pattern = re.compile(r"^➡️([A-Z][A-Z0-9 &_-]*)( : )", re.MULTILINE)
        return pattern.sub(
            lambda match: "➡️"
            + self.stylize_category_name(match.group(1))
            + match.group(2),
            description,
        )

    def _render_html(
        self,
        data: dict[str, Any],
        rates: dict[str, Any],
        product_url: str | None,
    ) -> str:
        template = data.get("account_template", "blox_fruit")
        if template == "generic":
            rendered = self._generic_html(data, rates, product_url)
        elif template == "fisch":
            rendered = self._fisch_html(data, rates)
        else:
            rendered = self._blox_fruit_html(data, rates, product_url)
        return re.sub(
            r"(?<!\w)robux(?!\w)", "Bobux", rendered, flags=re.IGNORECASE
        )

    def _blox_fruit_html(
        self,
        data: dict[str, Any],
        rates: dict[str, Any],
        product_url: str | None,
    ) -> str:
        race = str(data.get("race", "-"))
        highlight_items = [str(data.get("fruit", "-"))]
        if re.search(r"\bV4\b", race, re.IGNORECASE):
            highlight_items.append(race)
        for field, icon in (
            ("melee", "🔴"),
            ("sword", "⚔️"),
            ("gun", "🎸"),
            ("accessories", "⚜️"),
        ):
            item = str(data.get(field, "-"))
            if item.strip() not in ("", "-"):
                highlight_items.append(
                    item
                    if unicodedata.category(item[0]) == "So"
                    else f"{icon} {item}"
                )
        highlight_items = [
            item for item in highlight_items if item.strip() not in ("", "-")
        ]

        lines = [f"<b>#{self._escape(data.get('status_label', 'READY✅'))}</b>"]
        if highlight_items:
            lines.extend(
                [
                    "",
                    "<b>"
                    + " + ".join(self._escape(item) for item in highlight_items)
                    + "</b>",
                ]
            )

        stat_refund = str(data.get("stat_refund", "-")).strip()
        if stat_refund not in ("", "-"):
            stat_refund += " (KODE)"
        else:
            stat_refund = "-"

        lines.extend(
            [
                "",
                f"💵<b>𝙋𝙍𝙄𝘾𝙀 :</b> {self._formatted_price(float(data.get('price_idr', 0)), rates)}",
                "",
                "⚙️<b>𝙎𝙏𝘼𝙏𝙐𝙎 :</b> 🛡"
                + self._escape(
                    data.get(
                        "account_status",
                        "100% SAFE ANTI HB, NO VERIFIKASI",
                    )
                ),
                "❌<b>𝙉𝙊𝙍𝙀𝙁𝙁</b>",
                "👀<b>𝙉𝘼𝙈𝙀 :</b> " + self._escape(str(data.get("username", ""))),
                "➡️<b>𝙇𝙀𝙑𝙀𝙇 :</b> " + self._escape(str(data.get("level", "-"))),
                "➡️<b>𝙁𝙍𝙐𝙄𝙏 :</b> " + self._escape(str(data.get("fruit", "-"))),
                "➡️<b>𝘽𝙀𝙇𝙇𝙔 :</b> " + self._escape(str(data.get("belly", "-"))),
                "➡️<b>𝙁𝙍𝘼𝙂𝙈𝙀𝙉𝙏 :</b> "
                + self._escape(str(data.get("fragment", "-"))),
                "",
                "➡️<b>𝙍𝘼𝘾𝙀 :</b> " + self._escape(race),
                "➡️<b>𝘼𝙒𝙀𝙆𝙀𝙉 :</b> " + self._escape(str(data.get("awaken", "-"))),
                "➡️<b>𝙋𝙀𝙍𝙈𝘼𝙉𝙀𝙉𝙏 :</b> "
                + self._escape(str(data.get("permanent", "-"))),
                "➡️<b>𝙂𝘼𝙈𝙀𝙋𝘼𝙎𝙎 :</b> "
                + self._escape(str(data.get("gamepass", "-"))),
                "➡️<b>𝙎𝙏𝘼𝙏 𝙍𝙀𝙁𝙐𝙉𝘿 :</b> " + self._escape(stat_refund),
                "",
                "🌐<b>CHAT :</b> t.me/Meoxstores",
                "📷<b>@akunbloxfruit.store</b>",
            ]
        )
        self._append_product_link(lines, product_url)
        return "\n".join(lines)

    def _fisch_html(self, data: dict[str, Any], rates: dict[str, Any]) -> str:
        return "\n".join(
            [
                f"<b>#{self._escape(data.get('status_label', 'READY✅'))}</b>",
                "",
                f"💵<b>𝙋𝙍𝙄𝘾𝙀 :</b> {self._formatted_price(float(data.get('price_idr', 0)), rates)}",
                "",
                "⚙️<b>𝙎𝙏𝘼𝙏𝙐𝙎 :</b> 🛡"
                + self._escape(
                    data.get(
                        "account_status",
                        "100% SAFE ANTI HB, NO VERIFIKASI",
                    )
                ),
                "❌<b>𝙉𝙊𝙍𝙀𝙁𝙁</b>",
                "👀<b>𝙉𝘼𝙈𝙀 :</b> " + self._escape(str(data["username"])),
                "➡️<b>𝙇𝙀𝙑𝙀𝙇 :</b> " + self._escape(str(data.get("level", "-"))),
                "➡️<b>ROD :</b> " + self._escape(str(data.get("rod", "-"))),
                "➡️<b>MONEY :</b> 💰" + self._escape(str(data.get("money", "-"))),
                "➡️<b>AQUARIUM MONEY :</b> "
                + self._escape(self._per_hour(data.get("aquarium_money", "-"))),
                "➡️<b>AQUARIUM EXP :</b> "
                + self._escape(self._per_hour(data.get("aquarium_exp", "-"))),
                "➡️<b>AQUARIUM ITEM :</b> "
                + self._escape(self._per_hour(data.get("aquarium_item", ".."))),
                "➡️<b>𝙂𝘼𝙈𝙀𝙋𝘼𝙎𝙎 :</b> "
                + self._escape(str(data.get("gamepass", "-"))),
                "",
                "💬<b>Telegram :</b> t.me/MeoXStores💖",
                "<b>Instagram :</b> instagram.com/akunfisch.store",
            ]
        )

    @staticmethod
    def _per_hour(value: Any) -> str:
        normalized = str(value).strip()
        if normalized in ("", "-"):
            return "-"
        normalized = re.sub(r"\s*/\s*hour$", "", normalized, flags=re.IGNORECASE).rstrip()
        if normalized in ("", "-"):
            return "-"
        return f"{normalized} /hour"

    def _generic_html(
        self,
        data: dict[str, Any],
        rates: dict[str, Any],
        product_url: str | None,
    ) -> str:
        game_name = str(data.get("game_category_name", "Game"))
        website_title = str(
            data.get(
                "website_title",
                f"{game_name} Account - {data.get('username', '')}",
            )
        )
        lines = [
            f"<b>{self._escape(game_name)} ACCOUNT</b>",
            "",
            f"➡️<b>{self._escape(website_title)}</b>",
            f"👤<b>ACCOUNT : {self._escape(str(data.get('username', '')))}</b>",
            f"📝<b>DETAIL : {self._escape(str(data.get('details', '-')))}</b>",
            "",
            "💵<b>𝙋𝙍𝙄𝘾𝙀 : "
            + self._formatted_price(float(data.get("price_idr", 0)), rates)
            + "</b>",
        ]
        if data.get("post_chat", ""):
            lines.append(f"🌐<b>CHAT : {self._escape(str(data['post_chat']))}</b>")
        if data.get("post_instagram", ""):
            lines.append(f"📷<b>{self._escape(str(data['post_instagram']))}</b>")
        self._append_product_link(lines, product_url)
        return "\n".join(lines)

    def _formatted_price(self, price: float, rates: dict[str, Any]) -> str:
        price_in_thousands = f"{price / 1000:,.2f}".rstrip("0").rstrip(".")
        myr = self._round_to_five_cents(
            Decimal(str(price)) / Decimal(str(rates["idr_per_myr"]))
        )
        usd = self._round_to_five_cents(
            (Decimal(str(price)) + Decimal("10000"))
            / Decimal(str(rates["idr_per_usd"]))
        )
        return f"{price_in_thousands}K | RM {myr:.2f} | ${usd:.2f}"

    @staticmethod
    def _round_to_five_cents(amount: Decimal) -> Decimal:
        return (amount * Decimal("20")).quantize(
            Decimal("1"), rounding=ROUND_HALF_UP
        ) / Decimal("20")

    @staticmethod
    def _escape(value: Any) -> str:
        return html.escape(str(value), quote=True)

    def _append_product_link(self, lines: list[str], product_url: str | None) -> None:
        if product_url is not None:
            lines.extend(
                [
                    "",
                    f'🛒 <a href="{self._escape(product_url)}">Lihat di website</a>',
                ]
            )
