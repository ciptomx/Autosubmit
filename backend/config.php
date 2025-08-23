<?php
// Configuration for API keys and endpoints
// Set GEMINI_API_KEY as an environment variable in production

if (!defined('GEMINI_API_KEY')) {
    define('GEMINI_API_KEY', getenv('GEMINI_API_KEY') ?: '');
}

if (!defined('GEMINI_MODEL')) {
    define('GEMINI_MODEL', getenv('GEMINI_MODEL') ?: 'gemini-1.5-pro');
}

if (!defined('SEMANTIC_SCHOLAR_BASE')) {
    define('SEMANTIC_SCHOLAR_BASE', 'https://api.semanticscholar.org/graph/v1');
}

date_default_timezone_set('UTC+7');
