# Setup Guide for MCP Stock Market Server

## Quick Setup

1. **Clone the repository**
   ```bash
   git clone <your-repo-url>
   cd mcp-stock-market
   ```

2. **Configure environment**
   ```bash
   cp .env.example .env
   nano .env  # Add your Alpha Vantage API key
   ```

3. **Test setup**
   ```bash
   php test.php
   ```

4. **Run server**
   ```bash
   php server.php
   ```

## Environment Variables

| Variable | Required | Default | Description |
|----------|----------|---------|-------------|
| `ALPHA_VANTAGE_API_KEY` | No | demo key | Your Alpha Vantage API key |

## Getting Alpha Vantage API Key

1. Visit: https://www.alphavantage.co/support/#api-key
2. Sign up for free account
3. Copy your API key
4. Add to `.env` file:
   ```
   ALPHA_VANTAGE_API_KEY=your_actual_api_key_here
   ```

## VS Code Integration

1. Open VS Code
2. Press `Ctrl+Shift+P`
3. Type "MCP" and select "MCP: Add Server"
4. Configure:
   - Name: `mcp-stock-market`
   - Command: `php`
   - Args: `["./server.php"]`
   - Working Directory: Your project path

## Troubleshooting

- **API Rate Limits**: Free accounts have 25 requests/day limit
- **Environment Issues**: Run `php test.php` to diagnose
- **Permission Errors**: Run `chmod +x server.php`
