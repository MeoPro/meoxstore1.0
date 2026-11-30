# MeoXStore Telegram Bot

This service runs the Telegram bot with Python long polling. It does not need a public domain or inbound ports; it makes outbound HTTPS requests to Telegram and the MeoXStore API.

## Configure

1. Copy `.env.example` to `.env`.
2. Set `TELEGRAM_BOT_TOKEN` from BotFather.
3. Set `TELEGRAM_ADMIN_IDS` to your numeric Telegram user ID(s), separated by commas.
4. Set `TELEGRAM_CHANNEL_ID` to the destination channel ID (often a negative `-100...` ID); make the bot an administrator there.
5. Set `WEBSITE_API_TOKEN` to the same value as `TELEGRAM_SERVICE_TOKEN` on the website.

`TELEGRAM_POST_CHAT` and `TELEGRAM_POST_INSTAGRAM` are optional contact details shown in listings. Long polling does not need `TELEGRAM_WEBHOOK_URL` or a separate domain.

Keep `.env` private and do not commit it.

## Run continuously on a VPS

Install Python 3.11 or newer, place this project at `/opt/telegram-bot-service`, and run:

```sh
cd /opt/telegram-bot-service
cp -n .env.example .env
nano .env
python3 -m venv .venv
.venv/bin/pip install -r requirements.txt
sudo useradd --system --home /opt/telegram-bot-service --shell /usr/sbin/nologin telegrambot
sudo mkdir -p data
sudo chown telegrambot:telegrambot data
sudo chown telegrambot:telegrambot .env
sudo chmod 600 .env
sudo cp systemd/telegram-bot.service /etc/systemd/system/
sudo systemctl daemon-reload
sudo systemctl enable --now telegram-bot
sudo systemctl status telegram-bot
```

Create and edit `.env` before starting the service. The systemd unit runs one bot process, restarts it after failures, and stores its SQLite database and downloaded photos under `data/`.

On the first start, the bot removes its Telegram webhook and switches to long polling. Stop any previous bot process before enabling this service so Telegram updates are not handled twice.

After pulling an update to an existing installation, refresh the Python dependencies with `.venv/bin/pip install -r requirements.txt` before restarting the service.

## Run locally

```sh
python -m venv .venv
.venv/bin/pip install -r requirements.txt
.venv/bin/python -m python_bot
```

Run tests with `python -m unittest discover -s tests_python -v`.
