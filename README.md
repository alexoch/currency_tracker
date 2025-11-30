# Currency Tracker

A PHP-based currency tracking application that monitors EUR/UAH exchange rates and sends notifications via Telegram when significant changes occur.

## Features

- **Automated Currency Monitoring**: Fetches exchange rates daily via the Monobank API
- **Change Detection**: Compares current rates with previous day's data
- **Telegram Notifications**: Sends alerts when rate changes exceed a configured threshold
- **Rate Tracking**: Maintains historical data of exchange rates
- **Cron-Friendly**: Designed to run via cron jobs (scheduled at 9 AM GMT+0)

## Requirements

- PHP 7.0 or higher
- cURL or stream context support for HTTP requests
- Telegram Bot Token (for notifications)
- Telegram Chat ID (destination for messages)

## Installation

1. Clone this repository
2. Copy `.env.example` to `.env` and configure your settings:
   ```bash
   cp .env.example .env
   ```
3. Edit `.env` with your Telegram credentials and API settings

## Configuration

Edit the `.env` file with your settings:

```env
# API endpoint for currency data
API_URL=https://api.monobank.ua/bank/currency

# Telegram Bot Configuration
TELEGRAM_BOT_TOKEN=your_bot_token_here
TELEGRAM_CHAT_ID=your_chat_id_here

# Currency to track
TRACKED_CURRENCIES=EUR

# Percentage change threshold for notifications (0.01 = 1%)
CHANGE_THRESHOLD=0.01
```

### How to Get Telegram Credentials

1. **Create a Bot**: Talk to [@BotFather](https://t.me/botfather) on Telegram
2. **Get Bot Token**: Follow the instructions and copy your bot token
3. **Get Chat ID**:
   - Send a message to your bot
   - Visit `https://api.telegram.org/bot<YOUR_BOT_TOKEN>/getUpdates`
   - Find your Chat ID in the response

## Usage

### Manual Execution
```bash
php currency_tracker.php
```

### Cron Job Setup
To run automatically at 9 AM GMT+0:

```bash
0 9 * * * /usr/bin/php /path/to/currency_tracker.php
```

## How It Works

1. **Fetches current exchange rates** from the configured API
2. **Saves data** with timestamp and date
3. **Compares** with previous day's data
4. **Sends Telegram notification** if change exceeds threshold
5. **Logs all activities** to `currency_tracker.log`

## Output

- **Historical data**: Stored in `currency_history/` directory (one JSON file per day)
- **Log file**: `currency_tracker.log` tracks all executions and errors
- **Telegram messages**: Real-time notifications on rate changes

## File Structure

```
currency_tracker/
├── currency_tracker.php          # Main script
├── .env                          # Configuration (do not commit)
├── .env.example                  # Configuration template
├── .gitignore                    # Git ignore rules
├── README.md                     # This file
├── currency_tracker.log          # Activity log
├── currency_history/             # Historical rate data
│   ├── 2025-11-30.json
│   └── 2025-12-01.json
└── example_response.json         # Sample API response
```

## Error Handling

The script includes comprehensive error handling:
- Catches API connection failures
- Validates API response structure
- Handles file I/O errors
- Logs all errors to log file and Telegram

## Notifications

### Threshold-Based Alerts
- **Increase**: Sends "📈" message when rate rises above threshold
- **Decrease**: Sends "📉" message when rate falls below threshold
- Includes today's rate, previous day's rate, and percentage change

### First Run
On the first run, a confirmation message is sent indicating the tracker is active.

## Troubleshooting

### No notifications received?
1. Check `.env` file exists and has correct Telegram credentials
2. Check `currency_tracker.log` for errors
3. Verify bot has permission to send messages to the chat

### API errors?
1. Check internet connection
2. Verify API_URL is accessible
3. Check API response format in `example_response.json`

### Files not created?
1. Verify directory permissions
2. Check disk space
3. Review logs for file I/O errors

## License

This project is provided as-is for personal use.

## Support

For issues or questions, check the logs or review the PHP source code comments.
