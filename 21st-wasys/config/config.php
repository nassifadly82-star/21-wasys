<?php
/**
 * WaSys Main Configuration File
 * 
 * @version 2.1.0
 */

// منع الوصول المباشر
if (!defined("WASYS_ACCESS")) define("WASYS_ACCESS", true);

// إعدادات التطبيق
define("APP_NAME", "WaSys - WhatsApp Marketing System");
define("APP_VERSION", "2.1.0");
define("APP_URL", "http://localhost/wasys");
define("APP_TIMEZONE", "Asia/Riyadh");

// إعدادات قاعدة البيانات
define("DB_HOST", "localhost");
define("DB_NAME", "wasys_db");
define("DB_USER", "root");
define("DB_PASS", "");
define("DB_CHARSET", "utf8mb4");

// إعدادات الأمان
define("SECURITY_KEY", "766a7578f1360c2730bfbcbf153abcebb218b981ad1d084c9e40b330180a4417");
define("CSRF_TOKEN_NAME", "csrf_token");
define("SESSION_LIFETIME", 7200); // 2 hours

// إعدادات الملفات
define("UPLOAD_MAX_SIZE", 67108864); // 64MB
define("ALLOWED_FILE_TYPES", "jpg,jpeg,png,gif,pdf,doc,docx,mp3,mp4,webp");
define("UPLOAD_PATH", dirname(__FILE__) . "/uploads/");
define("TEMP_PATH", dirname(__FILE__) . "/temp/");

// إعدادات WhatsApp
define("WHATSAPP_NODE_URL", "http://localhost:3000");
define("WHATSAPP_WEBHOOK_SECRET", "597b1f79ee6d3e41f078d390c4dce593");

// إعدادات السجلات
define("LOG_PATH", dirname(__FILE__) . "/logs/");
define("LOG_LEVEL", "INFO");
define("LOG_MAX_SIZE", 10485760); // 10MB

// وضع التطوير
define("DEVELOPMENT_MODE", true);
define("DEBUG_MODE", true);

// تحميل الإعدادات الإضافية
if (file_exists(__DIR__ . "/.env")) {
    $env = file(__DIR__ . "/.env", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($env as $line) {
        if (strpos($line, "=") !== false && strpos($line, "#") !== 0) {
            list($key, $value) = explode("=", $line, 2);
            $_ENV[trim($key)] = trim($value, "\"' ");
        }
    }
}
?>