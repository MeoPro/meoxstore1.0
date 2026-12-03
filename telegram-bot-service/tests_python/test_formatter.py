import unittest

from python_bot.formatter import AccountListingFormatter


class AccountListingFormatterTests(unittest.TestCase):
    def setUp(self) -> None:
        self.formatter = AccountListingFormatter()
        self.rates = {"idr_per_myr": 3600, "idr_per_usd": 15000}

    def test_blox_fruit_highlights_v4_but_keeps_v3_in_account_details(self) -> None:
        output = self.formatter.telegram_html(
            {
                "account_template": "blox_fruit",
                "status_label": "READY",
                "username": "player <one>",
                "race": "V3 HUMAN",
                "fruit": "Leopard",
                "melee": "Godhuman",
                "sword": "Cursed Dual Katana",
                "gun": "-",
                "accessories": "-",
                "price_idr": 50000,
                "stat_refund": 2,
            },
            self.rates,
        )

        self.assertIn(
            "<b>Leopard + 🔴 Godhuman + ⚔️ Cursed Dual Katana</b>", output
        )
        self.assertNotIn("<b>Leopard + V3 HUMAN", output)
        self.assertIn("𝙍𝘼𝘾𝙀 :</b> V3 HUMAN", output)
        self.assertIn("player &lt;one&gt;", output)

    def test_generic_listing_includes_website_link_and_escapes_title(self) -> None:
        output = self.formatter.telegram_html(
            {
                "account_template": "generic",
                "game_category_name": "Example Game",
                "website_title": 'Account "A"',
                "username": "player",
                "details": "rare items",
                "price_idr": 50000,
            },
            self.rates,
            "https://meoxstore.com/products/4",
        )

        self.assertIn("Account &quot;A&quot;", output)
        self.assertIn('href="https://meoxstore.com/products/4"', output)

    def test_generic_listing_converts_robux_wording_to_bobux(self) -> None:
        output = self.formatter.telegram_html(
            {
                "account_template": "generic",
                "game_category_name": "Robux Game",
                "website_title": "ROBUX Account",
                "username": "player",
                "details": "Has Robux and robuxes.",
                "price_idr": 50000,
            },
            self.rates,
        )

        self.assertIn("Bobux Game", output)
        self.assertIn("Bobux Account", output)
        self.assertIn("Has Bobux and robuxes.", output)
        self.assertNotIn("Robux", output)
        self.assertNotIn("ROBUX", output)

    def test_fisch_listing_adds_hour_suffix_and_keeps_values_unbolded(self) -> None:
        output = self.formatter.telegram_html(
            {
                "account_template": "fisch",
                "status_label": "READY✅",
                "account_status": "100% SAFE ANTI HB, NO VERIFIKASI",
                "username": "Jeremoser",
                "level": "1054",
                "rod": "Requiem",
                "money": "10M",
                "aquarium_money": "108K",
                "aquarium_exp": "5,8K /hour",
                "aquarium_item": "..",
                "gamepass": "-",
                "price_idr": 70000,
            },
            self.rates,
        )

        self.assertIn("<b>AQUARIUM MONEY :</b> 108K /hour", output)
        self.assertIn("<b>AQUARIUM EXP :</b> 5,8K /hour", output)
        self.assertIn("<b>AQUARIUM ITEM :</b> .. /hour", output)
        self.assertNotIn("5,8K /hour /hour", output)
        self.assertIn("<b>ROD :</b> Requiem", output)
        self.assertIn("<b>MONEY :</b> 💰10M", output)
        self.assertIn("<b>Telegram :</b> t.me/MeoXStores💖", output)
        self.assertIn(
            "<b>Instagram :</b> instagram.com/akunfisch.store", output
        )

    def test_blox_fruit_listing_adds_missing_item_icons_without_duplicating_them(self) -> None:
        output = self.formatter.telegram_html(
            {
                "account_template": "blox_fruit",
                "fruit": "T-Rex",
                "melee": "Sanguine Art",
                "sword": "⚔️ CDK",
                "gun": "Skull Guitar",
                "accessories": "Limited",
                "price_idr": 80000,
            },
            self.rates,
        )

        self.assertIn(
            "<b>T-Rex + 🔴 Sanguine Art + ⚔️ CDK + 🎸 Skull Guitar + ⚜️ Limited</b>",
            output,
        )


if __name__ == "__main__":
    unittest.main()
