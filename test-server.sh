#!/bin/bash

echo "Testing PHP MCP Server functionality..."

# Test 1: Initialize request
echo "Test 1: Initialize request"
echo '{"jsonrpc":"2.0","method":"initialize","id":1,"params":{"protocolVersion":"2024-11-05","capabilities":{}}}' | timeout 5 php server.php | head -1

echo ""

# Test 2: List tools request  
echo "Test 2: List tools request"
echo '{"jsonrpc":"2.0","method":"tools/list","id":2}' | timeout 5 php server.php | head -1

echo ""

# Test 3: Tool call request
echo "Test 3: Get stock quote for AAPL"
echo '{"jsonrpc":"2.0","method":"tools/call","id":3,"params":{"name":"get_stock_quote","arguments":{"symbol":"AAPL"}}}' | timeout 10 php server.php | head -1

echo ""
echo "Manual testing complete! If you see JSON responses above, the server is working correctly."
echo ""
echo "To add to VS Code:"
echo "1. Press Ctrl+Shift+P"
echo "2. Search for 'MCP: Add Server'"
echo "3. Use these settings:"
echo "   Name: php-stock-server"  
echo "   Command: php"
echo "   Args: [\"/home/meet.h@simform.dom/MCP-POC/php-mcp-server/server.php\"]"
