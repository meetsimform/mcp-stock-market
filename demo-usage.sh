#!/bin/bash

echo "🚀 MCP Stock Server Usage Examples"
echo "================================="
echo ""

# Function to test MCP tool
test_mcp_tool() {
    local tool_name="$1"
    local params="$2"
    local description="$3"
    
    echo "📊 $description"
    echo "Tool: $tool_name"
    echo "Parameters: $params"
    echo "Response:"
    
    request="{\"jsonrpc\":\"2.0\",\"method\":\"tools/call\",\"id\":$(date +%s),\"params\":{\"name\":\"$tool_name\",\"arguments\":$params}}"
    echo "$request" | timeout 15 php server.php | jq -r '.result.content[0].text' 2>/dev/null || echo "Raw response: $(echo "$request" | timeout 15 php server.php)"
    
    echo ""
    echo "----------------------------------------"
    echo ""
}

# Example 1: Get Apple stock quote
test_mcp_tool "get_stock_quote" '{"symbol":"AAPL"}' "Get Apple (AAPL) Stock Quote"

# Example 2: Search for stocks
test_mcp_tool "search_stocks" '{"query":"Microsoft"}' "Search for Microsoft Stocks"

# Example 3: Get company overview
test_mcp_tool "get_company_overview" '{"symbol":"TSLA"}' "Get Tesla Company Overview"

# Example 4: Get intraday data
test_mcp_tool "get_intraday_data" '{"symbol":"GOOGL","interval":"5min"}' "Get Google 5-minute Intraday Data"

# Example 5: Get market status
test_mcp_tool "get_market_status" '{}' "Get Current Market Status"

# Example 6: Get top gainers and losers
test_mcp_tool "get_top_gainers_losers" '{}' "Get Top Gainers and Losers"

echo "✅ All examples completed!"
echo ""
echo "🔧 How to use in VS Code:"
echo "1. Open VS Code with MCP extension"
echo "2. Use Ctrl+Shift+P → 'MCP: Use Tool'"
echo "3. Select one of the above tools"
echo "4. Enter the parameters as JSON"
echo ""
echo "💡 Or ask an AI assistant: 'Get me Apple stock price' and it will use these tools automatically!"
