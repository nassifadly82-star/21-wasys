<?php
/**
 * WaSys System Constants
 */

if (!defined("WASYS_ACCESS")) exit("Access denied");

// File upload constants
define("MAX_FILE_SIZE", 67108864); // 64MB
define("ALLOWED_IMAGE_TYPES", ["jpg", "jpeg", "png", "gif", "webp"]);
define("ALLOWED_DOCUMENT_TYPES", ["pdf", "doc", "docx", "txt", "csv", "xlsx"]);
define("ALLOWED_MEDIA_TYPES", ["mp3", "mp4", "wav", "avi"]);

// User roles and permissions
define("USER_ROLES", [
    "super_admin" => "مدير النظام",
    "admin" => "مدير", 
    "manager" => "مدير فرع",
    "operator" => "مشغل",
    "viewer" => "مشاهد"
]);

// Message status
define("MESSAGE_STATUS", [
    "pending" => "في الانتظار",
    "sent" => "تم الإرسال", 
    "delivered" => "تم التسليم",
    "read" => "تمت القراءة",
    "failed" => "فشل الإرسال"
]);

// Campaign status  
define("CAMPAIGN_STATUS", [
    "draft" => "مسودة",
    "scheduled" => "مجدولة",
    "running" => "قيد التشغيل",
    "paused" => "متوقفة",
    "completed" => "مكتملة",
    "cancelled" => "ملغاة"
]);

// File categories
define("FILE_CATEGORIES", [
    "images" => "الصور",
    "documents" => "المستندات",
    "audio" => "الصوتيات", 
    "video" => "المقاطع المرئية",
    "other" => "أخرى"
]);

// API response codes
define("API_SUCCESS", 200);
define("API_CREATED", 201);  
define("API_BAD_REQUEST", 400);
define("API_UNAUTHORIZED", 401);
define("API_FORBIDDEN", 403);
define("API_NOT_FOUND", 404);
define("API_SERVER_ERROR", 500);
?>