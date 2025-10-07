#!/usr/bin/env php
<?php

/**
 * PHP MCP Server for Stock Market Data
 * Uses Alpha Vantage API to provide real-time stock information
 * Compatible with VS Code MCP integration
 */

class StockMCPServer {
    private $alphaVantageApiKey;
    private const ALPHA_VANTAGE_BASE_URL = "https://www.alphavantage.co/query";
    
    private $capabilities = [
        'tools' => []
    ];
    
    private $tools = [
        'get_stock_quote' => [
            'name' => 'get_stock_quote',
            'description' => 'Get real-time stock quote for a given symbol',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'symbol' => [
                        'type' => 'string',
                        'description' => 'Stock symbol (e.g., AAPL, GOOGL, TSLA)'
                    ]
                ],
                'required' => ['symbol']
            ]
        ],
        'search_stocks' => [
            'name' => 'search_stocks',
            'description' => 'Search for stocks by company name or symbol',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'query' => [
                        'type' => 'string',
                        'description' => 'Company name or symbol to search for'
                    ]
                ],
                'required' => ['query']
            ]
        ],
        'get_company_overview' => [
            'name' => 'get_company_overview',
            'description' => 'Get detailed company information and financial metrics',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'symbol' => [
                        'type' => 'string',
                        'description' => 'Stock symbol (e.g., AAPL, GOOGL, TSLA)'
                    ]
                ],
                'required' => ['symbol']
            ]
        ],
        'get_intraday_data' => [
            'name' => 'get_intraday_data',
            'description' => 'Get intraday stock price data with different intervals',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'symbol' => [
                        'type' => 'string',
                        'description' => 'Stock symbol (e.g., AAPL, GOOGL, TSLA)'
                    ],
                    'interval' => [
                        'type' => 'string',
                        'description' => 'Time interval: 1min, 5min, 15min, 30min, 60min',
                        'enum' => ['1min', '5min', '15min', '30min', '60min'],
                        'default' => '5min'
                    ]
                ],
                'required' => ['symbol']
            ]
        ],
        'get_market_status' => [
            'name' => 'get_market_status',
            'description' => 'Get current market status and trading hours',
            'inputSchema' => [
                'type' => 'object'
            ]
        ],
        'get_top_gainers_losers' => [
            'name' => 'get_top_gainers_losers',
            'description' => 'Get top gaining and losing stocks of the day',
            'inputSchema' => [
                'type' => 'object'
            ]
        ]
    ];

    public function __construct() {
        $this->loadEnvironmentConfig();
        $this->logMessage("Stock MCP Server starting...");
    }
    
    /**
     * Load configuration from environment variables or fallback to defaults
     */
    private function loadEnvironmentConfig() {
        // Load .env file if it exists
        $envFile = __DIR__ . '/.env';
        if (file_exists($envFile)) {
            $this->loadEnvFile($envFile);
        }
        
        // Get API key from environment or use demo key
        $this->alphaVantageApiKey = getenv('ALPHA_VANTAGE_API_KEY') ?: 'demo';
        
        if ($this->alphaVantageApiKey === 'demo') {
            $this->logMessage("WARNING: Using demo API key with limited functionality. Please set ALPHA_VANTAGE_API_KEY environment variable for full access.");
        }
    }
    
    /**
     * Simple .env file parser
     */
    private function loadEnvFile($filePath) {
        if (!file_exists($filePath)) {
            return;
        }
        
        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos(trim($line), '#') === 0) {
                continue; // Skip comments
            }
            
            if (strpos($line, '=') !== false) {
                list($name, $value) = explode('=', $line, 2);
                $name = trim($name);
                $value = trim($value);
                
                // Remove quotes if present
                if (preg_match('/^["\'](.*)["\']\z/', $value, $matches)) {
                    $value = $matches[1];
                }
                
                putenv("$name=$value");
                $_ENV[$name] = $value;
            }
        }
    }

    /**
     * Main server loop - handles stdio communication
     */
    public function run() {
        while (true) {
            $input = fgets(STDIN);
            if ($input === false) {
                break;
            }

            $input = trim($input);
            if (empty($input)) {
                continue;
            }

            try {
                $request = json_decode($input, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $this->sendError(-32700, "Parse error", null);
                    continue;
                }

                $response = $this->handleRequest($request);
                if ($response !== null) {
                    echo json_encode($response) . "\n";
                    flush();
                }
            } catch (Exception $e) {
                $this->logMessage("Error handling request: " . $e->getMessage());
                $this->sendError(-32603, "Internal error", $request['id'] ?? null);
            }
        }
    }

    /**
     * Handle incoming MCP requests
     */
    private function handleRequest($request) {
        $method = $request['method'] ?? '';
        $id = $request['id'] ?? null;
        $params = $request['params'] ?? [];

        switch ($method) {
            case 'initialize':
                return $this->handleInitialize($id, $params);
            
            case 'initialized':
                return null; // No response needed
            
            case 'tools/list':
                return $this->handleListTools($id);
            
            case 'tools/call':
                return $this->handleToolCall($id, $params);
            
            default:
                return $this->createErrorResponse($id, -32601, "Method not found");
        }
    }

    /**
     * Handle initialize request
     */
    private function handleInitialize($id, $params) {
        return [
            'jsonrpc' => '2.0',
            'id' => $id,
            'result' => [
                'protocolVersion' => '2024-11-05',
                'capabilities' => $this->capabilities,
                'serverInfo' => [
                    'name' => 'mcp-stock-market',
                    'version' => '1.0.0'
                ]
            ]
        ];
    }

    /**
     * Handle tools/list request
     */
    private function handleListTools($id) {
        return [
            'jsonrpc' => '2.0',
            'id' => $id,
            'result' => [
                'tools' => array_values($this->tools)
            ]
        ];
    }

    /**
     * Handle tools/call request
     */
    private function handleToolCall($id, $params) {
        $name = $params['name'] ?? '';
        $arguments = $params['arguments'] ?? [];

        try {
            switch ($name) {
                case 'get_stock_quote':
                    $result = $this->getStockQuote($arguments['symbol'] ?? '');
                    break;
                
                case 'search_stocks':
                    $result = $this->searchStocks($arguments['query'] ?? '');
                    break;
                
                case 'get_company_overview':
                    $result = $this->getCompanyOverview($arguments['symbol'] ?? '');
                    break;
                
                case 'get_intraday_data':
                    $result = $this->getIntradayData(
                        $arguments['symbol'] ?? '',
                        $arguments['interval'] ?? '5min'
                    );
                    break;
                
                case 'get_market_status':
                    $result = $this->getMarketStatus();
                    break;
                
                case 'get_top_gainers_losers':
                    $result = $this->getTopGainersLosers();
                    break;
                
                default:
                    return $this->createErrorResponse($id, -32601, "Unknown tool: $name");
            }

            return [
                'jsonrpc' => '2.0',
                'id' => $id,
                'result' => [
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => json_encode($result, JSON_PRETTY_PRINT)
                        ]
                    ]
                ]
            ];
        } catch (Exception $e) {
            return $this->createErrorResponse($id, -32603, $e->getMessage());
        }
    }

    /**
     * Make Alpha Vantage API request
     */
    private function makeAlphaVantageRequest($params) {
        $url = self::ALPHA_VANTAGE_BASE_URL . '?' . http_build_query(array_merge([
            'apikey' => $this->alphaVantageApiKey
        ], $params));

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_USERAGENT => 'PHP MCP Stock Server/1.0',
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_FOLLOWLOCATION => true
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false || $httpCode !== 200) {
            throw new Exception("API request failed with HTTP code: $httpCode");
        }

        $data = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Invalid JSON response from API");
        }

        if (isset($data['Error Message'])) {
            throw new Exception("Alpha Vantage API Error: " . $data['Error Message']);
        }

        if (isset($data['Note'])) {
            throw new Exception("API Rate Limit: " . $data['Note']);
        }

        return $data;
    }

    /**
     * Get stock quote
     */
    private function getStockQuote($symbol) {
        if (empty($symbol)) {
            throw new Exception("Symbol is required");
        }

        $data = $this->makeAlphaVantageRequest([
            'function' => 'GLOBAL_QUOTE',
            'symbol' => strtoupper($symbol)
        ]);

        $quote = $data['Global Quote'] ?? null;
        if (!$quote || empty($quote)) {
            throw new Exception("No data found for symbol: $symbol");
        }

        return [
            'symbol' => $quote['01. symbol'] ?? '',
            'price' => $quote['05. price'] ?? '',
            'change' => $quote['09. change'] ?? '',
            'changePercent' => $quote['10. change percent'] ?? '',
            'lastUpdated' => $quote['07. latest trading day'] ?? ''
        ];
    }

    /**
     * Search stocks
     */
    private function searchStocks($query) {
        if (empty($query)) {
            throw new Exception("Query is required");
        }

        $data = $this->makeAlphaVantageRequest([
            'function' => 'SYMBOL_SEARCH',
            'keywords' => $query
        ]);

        $matches = $data['bestMatches'] ?? [];
        $results = [];

        foreach (array_slice($matches, 0, 10) as $match) {
            $results[] = [
                'symbol' => $match['1. symbol'] ?? '',
                'name' => $match['2. name'] ?? '',
                'type' => $match['3. type'] ?? '',
                'region' => $match['4. region'] ?? '',
                'marketOpen' => $match['5. marketOpen'] ?? '',
                'marketClose' => $match['6. marketClose'] ?? '',
                'timezone' => $match['7. timezone'] ?? '',
                'currency' => $match['8. currency'] ?? '',
                'matchScore' => $match['9. matchScore'] ?? ''
            ];
        }

        return $results;
    }

    /**
     * Get company overview
     */
    private function getCompanyOverview($symbol) {
        if (empty($symbol)) {
            throw new Exception("Symbol is required");
        }

        $data = $this->makeAlphaVantageRequest([
            'function' => 'OVERVIEW',
            'symbol' => strtoupper($symbol)
        ]);

        if (!isset($data['Symbol']) || empty($data['Symbol'])) {
            throw new Exception("No company overview found for symbol: $symbol");
        }

        return [
            'symbol' => $data['Symbol'] ?? '',
            'name' => $data['Name'] ?? '',
            'description' => $data['Description'] ?? '',
            'sector' => $data['Sector'] ?? '',
            'industry' => $data['Industry'] ?? '',
            'marketCap' => $data['MarketCapitalization'] ?? '',
            'peRatio' => $data['PERatio'] ?? '',
            'dividendYield' => $data['DividendYield'] ?? '',
            'week52High' => $data['52WeekHigh'] ?? '',
            'week52Low' => $data['52WeekLow'] ?? ''
        ];
    }

    /**
     * Get intraday data
     */
    private function getIntradayData($symbol, $interval = '5min') {
        if (empty($symbol)) {
            throw new Exception("Symbol is required");
        }

        $data = $this->makeAlphaVantageRequest([
            'function' => 'TIME_SERIES_INTRADAY',
            'symbol' => strtoupper($symbol),
            'interval' => $interval
        ]);

        $metaData = $data['Meta Data'] ?? null;
        $timeSeriesKey = "Time Series ($interval)";
        $timeSeries = $data[$timeSeriesKey] ?? null;

        if (!$timeSeries) {
            throw new Exception("No intraday data found for symbol: $symbol");
        }

        $result = [
            'symbol' => $metaData['2. Symbol'] ?? '',
            'lastRefreshed' => $metaData['3. Last Refreshed'] ?? '',
            'interval' => $metaData['4. Interval'] ?? '',
            'timeSeries' => []
        ];

        $count = 0;
        foreach ($timeSeries as $timestamp => $values) {
            if ($count >= 20) break; // Limit to 20 latest data points
            
            $result['timeSeries'][] = [
                'timestamp' => $timestamp,
                'open' => $values['1. open'] ?? '',
                'high' => $values['2. high'] ?? '',
                'low' => $values['3. low'] ?? '',
                'close' => $values['4. close'] ?? '',
                'volume' => $values['5. volume'] ?? ''
            ];
            $count++;
        }

        return $result;
    }

    /**
     * Get market status
     */
    private function getMarketStatus() {
        $data = $this->makeAlphaVantageRequest([
            'function' => 'MARKET_STATUS'
        ]);

        return $data;
    }

    /**
     * Get top gainers and losers
     */
    private function getTopGainersLosers() {
        $data = $this->makeAlphaVantageRequest([
            'function' => 'TOP_GAINERS_LOSERS'
        ]);

        return $data;
    }

    /**
     * Create error response
     */
    private function createErrorResponse($id, $code, $message) {
        return [
            'jsonrpc' => '2.0',
            'id' => $id,
            'error' => [
                'code' => $code,
                'message' => $message
            ]
        ];
    }

    /**
     * Send error to stdout
     */
    private function sendError($code, $message, $id) {
        echo json_encode($this->createErrorResponse($id, $code, $message)) . "\n";
        flush();
    }

    /**
     * Log message to stderr
     */
    private function logMessage($message) {
        fwrite(STDERR, "[" . date('Y-m-d H:i:s') . "] $message\n");
    }
}

// Start the server
$server = new StockMCPServer();
$server->run();
