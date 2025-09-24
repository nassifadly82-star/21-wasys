<?php
/**
 * Application Configuration
 */

return [
    "name" => "WaSys",
    "version" => "2.1.0",
    "description" => "WhatsApp Marketing System",
    "author" => "WaSys Team",
    "license" => "MIT",
    
    "features" => [
        "whatsapp_integration" => true,
        "contact_management" => true,
        "campaign_management" => true,
        "file_uploads" => true,
        "reporting" => true,
        "api_access" => true
    ],
    
    "limits" => [
        "max_contacts" => 10000,
        "max_file_size" => 67108864,
        "max_messages_per_day" => 1000,
        "session_timeout" => 7200
    ],
    
    "security" => [
        "enable_csrf" => true,
        "enable_rate_limiting" => true,
        "max_login_attempts" => 5,
        "password_min_length" => 8
    ]
];