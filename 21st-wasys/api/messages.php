<?php

/**
 * =====================================================
 * WaSys - Messages Management API
 * =====================================================
 * API إدارة الرسائل مع دعم الإرسال والاستقبال
 * 
 * @version 1.0.0
 * @author WaSys Development Team
 * @license MIT
 * =====================================================
 */

// منع الوصول المباشر
if (!defined('WASYS_ACCESS')) {
    define('WASYS_ACCESS', true);
}

// Headers الأمان والـ CORS
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// معالجة OPTIONS request للـ CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// تضمين الملفات المطلوبة
require_once '../config/config.php';
require_once '../includes/Database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

/**
 * فئة API إدارة الرسائل
 */
class MessagesAPI {
    
    private $db;
    private $allowedActions;
    private $user;
    private $maxFileSize;
    private $allowedFileTypes;
    
    public function __construct() {
        // التحقق من المصادقة
        requireLogin();
        
        // إعداد قاعدة البيانات
        $this->db = new Database();
        $this->user = getCurrentUser();
        
        // الإجراءات المسموحة لكل HTTP method
        $this->allowedActions = [
            'GET' => ['list', 'get', 'history', 'search', 'stats', 'export'],
            'POST' => ['send', 'send_bulk', 'forward', 'schedule', 'import'],
            'PUT' => ['update', 'mark_read', 'mark_unread', 'update_status'],
            'DELETE' => ['delete', 'delete_bulk', 'clear_history']
        ];
        
        // إعدادات الملفات
        $this->maxFileSize = 16 * 1024 * 1024; // 16MB
        $this->allowedFileTypes = [
            'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
            'document' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt'],
            'audio' => ['mp3', 'wav', 'ogg', 'aac', 'opus'],
            'video' => ['mp4', 'avi', 'mov', 'wmv', 'webm']
        ];
    }
    
    /**
     * معالجة الطلب الرئيسي
     */
    public function handleRequest() {
        try {
            $method = $_SERVER['REQUEST_METHOD'];
            $action = $_GET['action'] ?? '';
            
            // التحقق من صحة الإجراء
            if (!$this->isActionAllowed($method, $action)) {
                $this->sendError('إجراء غير مسموح', 405);
                return;
            }
            
            // تسجيل النشاط
            logActivity("Messages API: $method $action", $this->user['id']);
            
            // توجيه الطلب حسب النوع
            switch ($method) {
                case 'GET':
                    $this->handleGet($action);
                    break;
                case 'POST':
                    $this->handlePost($action);
                    break;
                case 'PUT':
                    $this->handlePut($action);
                    break;
                case 'DELETE':
                    $this->handleDelete($action);
                    break;
                default:
                    $this->sendError('طريقة غير مدعومة', 405);
            }
            
        } catch (Exception $e) {
            logError("Messages API Error: " . $e->getMessage());
            $this->sendError('خطأ داخلي في الخادم', 500);
        }
    }
    
    /**
     * معالجة طلبات GET
     */
    private function handleGet($action) {
        switch ($action) {
            case 'list':
                $this->getMessagesList();
                break;
            case 'get':
                $this->getMessage();
                break;
            case 'history':
                $this->getConversationHistory();
                break;
            case 'search':
                $this->searchMessages();
                break;
            case 'stats':
                $this->getMessagesStats();
                break;
            case 'export':
                $this->exportMessages();
                break;
            default:
                $this->sendError('إجراء غير صحيح', 400);
        }
    }
    
    /**
     * معالجة طلبات POST
     */
    private function handlePost($action) {
        switch ($action) {
            case 'send':
                $this->sendMessage();
                break;
            case 'send_bulk':
                $this->sendBulkMessages();
                break;
            case 'forward':
                $this->forwardMessage();
                break;
            case 'schedule':
                $this->scheduleMessage();
                break;
            case 'import':
                $this->importMessages();
                break;
            default:
                $this->sendError('إجراء غير صحيح', 400);
        }
    }
    
    /**
     * معالجة طلبات PUT
     */
    private function handlePut($action) {
        switch ($action) {
            case 'update':
                $this->updateMessage();
                break;
            case 'mark_read':
                $this->markAsRead();
                break;
            case 'mark_unread':
                $this->markAsUnread();
                break;
            case 'update_status':
                $this->updateMessageStatus();
                break;
            default:
                $this->sendError('إجراء غير صحيح', 400);
        }
    }
    
    /**
     * معالجة طلبات DELETE
     */
    private function handleDelete($action) {
        switch ($action) {
            case 'delete':
                $this->deleteMessage();
                break;
            case 'delete_bulk':
                $this->deleteBulkMessages();
                break;
            case 'clear_history':
                $this->clearConversationHistory();
                break;
            default:
                $this->sendError('إجراء غير صحيح', 400);
        }
    }
    
    /**
     * جلب قائمة الرسائل
     */
    private function getMessagesList() {
        $page = (int)($_GET['page'] ?? 1);
        $limit = (int)($_GET['limit'] ?? 20);
        $type = $_GET['type'] ?? 'all'; // all, sent, received, scheduled
        $contact = $_GET['contact'] ?? '';
        $status = $_GET['status'] ?? '';
        
        // بناء شروط البحث
        $where = "1=1";
        $params = [];
        
        if ($type !== 'all') {
            $where .= " AND type = :type";
            $params['type'] = $type;
        }
        
        if ($contact) {
            $where .= " AND (contact_phone LIKE :contact OR contact_name LIKE :contact)";
            $params['contact'] = "%$contact%";
        }
        
        if ($status) {
            $where .= " AND status = :status";
            $params['status'] = $status;
        }
        
        // جلب البيانات مع ترقيم الصفحات
        $result = $this->db->paginate(
            'messages', 
            $page, 
            $limit, 
            $where, 
            $params, 
            'created_at DESC'
        );
        
        // إضافة معلومات إضافية لكل رسالة
        foreach ($result['data'] as &$message) {
            $message['formatted_date'] = date('Y-m-d H:i:s', strtotime($message['created_at']));
            $message['has_media'] = !empty($message['media_path']);
            $message['media_type'] = $this->getMediaType($message['media_path']);
            $message['character_count'] = mb_strlen($message['content']);
            
            // إخفاء المعلومات الحساسة
            unset($message['api_response']);
        }
        
        $this->sendSuccess($result);
    }
    
    /**
     * جلب رسالة محددة
     */
    private function getMessage() {
        $id = (int)($_GET['id'] ?? 0);
        
        if (!$id) {
            $this->sendError('معرف الرسالة مطلوب', 400);
            return;
        }
        
        $message = $this->db->fetch(
            "SELECT * FROM messages WHERE id = :id", 
            ['id' => $id]
        );
        
        if (!$message) {
            $this->sendError('الرسالة غير موجودة', 404);
            return;
        }
        
        // إضافة معلومات إضافية
        $message['formatted_date'] = date('Y-m-d H:i:s', strtotime($message['created_at']));
        $message['has_media'] = !empty($message['media_path']);
        $message['media_type'] = $this->getMediaType($message['media_path']);
        $message['character_count'] = mb_strlen($message['content']);
        
        // جلب تاريخ المحادثة مع نفس جهة الاتصال
        $history = $this->db->fetchAll(
            "SELECT id, content, type, status, created_at, media_path 
             FROM messages 
             WHERE contact_phone = :phone AND id != :id 
             ORDER BY created_at DESC LIMIT 10",
            [
                'phone' => $message['contact_phone'],
                'id' => $id
            ]
        );
        
        $message['conversation_history'] = $history;
        
        $this->sendSuccess($message);
    }
    
    /**
     * جلب تاريخ المحادثة
     */
    private function getConversationHistory() {
        $phone = $_GET['phone'] ?? '';
        $page = (int)($_GET['page'] ?? 1);
        $limit = (int)($_GET['limit'] ?? 50);
        
        if (!$phone) {
            $this->sendError('رقم الهاتف مطلوب', 400);
            return;
        }
        
        $result = $this->db->paginate(
            'messages',
            $page,
            $limit,
            'contact_phone = :phone',
            ['phone' => $phone],
            'created_at ASC'
        );
        
        // تجميع الرسائل حسب التاريخ
        $groupedMessages = [];
        foreach ($result['data'] as $message) {
            $date = date('Y-m-d', strtotime($message['created_at']));
            if (!isset($groupedMessages[$date])) {
                $groupedMessages[$date] = [];
            }
            
            $message['formatted_time'] = date('H:i', strtotime($message['created_at']));
            $message['has_media'] = !empty($message['media_path']);
            $groupedMessages[$date][] = $message;
        }
        
        $result['grouped_data'] = $groupedMessages;
        
        $this->sendSuccess($result);
    }
    
    /**
     * البحث في الرسائل
     */
    private function searchMessages() {
        $query = $_GET['q'] ?? '';
        $type = $_GET['type'] ?? 'all';
        $dateFrom = $_GET['date_from'] ?? '';
        $dateTo = $_GET['date_to'] ?? '';
        $page = (int)($_GET['page'] ?? 1);
        $limit = (int)($_GET['limit'] ?? 20);
        
        if (mb_strlen($query) < 2) {
            $this->sendError('يجب أن يكون النص المطلوب البحث عنه أكثر من حرفين', 400);
            return;
        }
        
        // بناء شروط البحث
        $where = "(content LIKE :query OR contact_name LIKE :query OR contact_phone LIKE :query)";
        $params = ['query' => "%$query%"];
        
        if ($type !== 'all') {
            $where .= " AND type = :type";
            $params['type'] = $type;
        }
        
        if ($dateFrom) {
            $where .= " AND created_at >= :date_from";
            $params['date_from'] = $dateFrom;
        }
        
        if ($dateTo) {
            $where .= " AND created_at <= :date_to";
            $params['date_to'] = $dateTo . ' 23:59:59';
        }
        
        $result = $this->db->paginate(
            'messages',
            $page,
            $limit,
            $where,
            $params,
            'created_at DESC'
        );
        
        // تمييز النص المطلوب البحث عنه
        foreach ($result['data'] as &$message) {
            $message['highlighted_content'] = $this->highlightText($message['content'], $query);
            $message['highlighted_contact'] = $this->highlightText($message['contact_name'], $query);
        }
        
        $this->sendSuccess($result);
    }
    
    /**
     * إحصائيات الرسائل
     */
    private function getMessagesStats() {
        $period = $_GET['period'] ?? '30'; // days
        $dateFrom = date('Y-m-d', strtotime("-$period days"));
        
        // إحصائيات عامة
        $generalStats = $this->db->fetch("
            SELECT 
                COUNT(*) as total_messages,
                COUNT(CASE WHEN type = 'sent' THEN 1 END) as sent_messages,
                COUNT(CASE WHEN type = 'received' THEN 1 END) as received_messages,
                COUNT(CASE WHEN status = 'delivered' THEN 1 END) as delivered_messages,
                COUNT(CASE WHEN status = 'read' THEN 1 END) as read_messages,
                COUNT(CASE WHEN status = 'failed' THEN 1 END) as failed_messages,
                COUNT(CASE WHEN media_path IS NOT NULL THEN 1 END) as media_messages,
                COUNT(DISTINCT contact_phone) as unique_contacts,
                AVG(CHAR_LENGTH(content)) as avg_message_length
            FROM messages 
            WHERE created_at >= :date_from
        ", ['date_from' => $dateFrom]);
        
        // إحصائيات يومية
        $dailyStats = $this->db->fetchAll("
            SELECT 
                DATE(created_at) as date,
                COUNT(*) as total,
                COUNT(CASE WHEN type = 'sent' THEN 1 END) as sent,
                COUNT(CASE WHEN type = 'received' THEN 1 END) as received
            FROM messages 
            WHERE created_at >= :date_from
            GROUP BY DATE(created_at)
            ORDER BY date ASC
        ", ['date_from' => $dateFrom]);
        
        // أكثر جهات الاتصال تفاعلاً
        $topContacts = $this->db->fetchAll("
            SELECT 
                contact_phone,
                contact_name,
                COUNT(*) as message_count,
                MAX(created_at) as last_message
            FROM messages 
            WHERE created_at >= :date_from
            GROUP BY contact_phone
            ORDER BY message_count DESC
            LIMIT 10
        ", ['date_from' => $dateFrom]);
        
        // أوقات الذروة
        $peakHours = $this->db->fetchAll("
            SELECT 
                HOUR(created_at) as hour,
                COUNT(*) as message_count
            FROM messages 
            WHERE created_at >= :date_from
            GROUP BY HOUR(created_at)
            ORDER BY hour ASC
        ", ['date_from' => $dateFrom]);
        
        $this->sendSuccess([
            'general' => $generalStats,
            'daily' => $dailyStats,
            'top_contacts' => $topContacts,
            'peak_hours' => $peakHours,
            'period' => $period
        ]);
    }
    
    /**
     * إرسال رسالة جديدة
     */
    private function sendMessage() {
        $data = $this->getJsonInput();
        
        // التحقق من البيانات المطلوبة
        $required = ['phone', 'message'];
        if (!$this->validateRequired($data, $required)) {
            $this->sendError('البيانات المطلوبة ناقصة', 400);
            return;
        }
        
        // تنظيف وتحضير البيانات
        $phone = $this->cleanPhone($data['phone']);
        $message = trim($data['message']);
        $mediaPath = $data['media_path'] ?? null;
        $priority = $data['priority'] ?? 'normal';
        $scheduledAt = $data['scheduled_at'] ?? null;
        
        // التحقق من صحة رقم الهاتف
        if (!$this->isValidPhone($phone)) {
            $this->sendError('رقم الهاتف غير صحيح', 400);
            return;
        }
        
        try {
            // حفظ الرسالة في قاعدة البيانات
            $messageId = $this->db->insert('messages', [
                'contact_phone' => $phone,
                'contact_name' => $data['contact_name'] ?? '',
                'content' => $message,
                'type' => 'sent',
                'status' => $scheduledAt ? 'scheduled' : 'pending',
                'priority' => $priority,
                'media_path' => $mediaPath,
                'media_type' => $this->getMediaType($mediaPath),
                'scheduled_at' => $scheduledAt,
                'user_id' => $this->user['id'],
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            // إرسال فوري أو جدولة
            if (!$scheduledAt) {
                $result = $this->sendToWhatsApp($messageId, $phone, $message, $mediaPath);
                
                // تحديث حالة الرسالة
                $this->db->update('messages', [
                    'status' => $result['success'] ? 'sent' : 'failed',
                    'whatsapp_id' => $result['whatsapp_id'] ?? null,
                    'sent_at' => $result['success'] ? date('Y-m-d H:i:s') : null,
                    'error_message' => $result['error'] ?? null
                ], 'id = :id', ['id' => $messageId]);
                
                $this->sendSuccess([
                    'id' => $messageId,
                    'status' => $result['success'] ? 'sent' : 'failed',
                    'message' => $result['success'] ? 'تم إرسال الرسالة بنجاح' : 'فشل في إرسال الرسالة',
                    'whatsapp_id' => $result['whatsapp_id'] ?? null
                ]);
            } else {
                $this->sendSuccess([
                    'id' => $messageId,
                    'status' => 'scheduled',
                    'message' => 'تم جدولة الرسالة بنجاح',
                    'scheduled_at' => $scheduledAt
                ]);
            }
            
        } catch (Exception $e) {
            logError("Error sending message: " . $e->getMessage());
            $this->sendError('خطأ في إرسال الرسالة', 500);
        }
    }
    
    /**
     * إرسال رسائل متعددة
     */
    private function sendBulkMessages() {
        $data = $this->getJsonInput();
        
        $contacts = $data['contacts'] ?? [];
        $message = trim($data['message'] ?? '');
        $mediaPath = $data['media_path'] ?? null;
        $delay = (int)($data['delay'] ?? 5); // ثوان بين الرسائل
        
        if (empty($contacts) || empty($message)) {
            $this->sendError('جهات الاتصال والرسالة مطلوبة', 400);
            return;
        }
        
        $results = [];
        $successCount = 0;
        $failedCount = 0;
        
        foreach ($contacts as $contact) {
            $phone = $this->cleanPhone($contact['phone']);
            
            if (!$this->isValidPhone($phone)) {
                $results[] = [
                    'phone' => $phone,
                    'status' => 'failed',
                    'error' => 'رقم الهاتف غير صحيح'
                ];
                $failedCount++;
                continue;
            }
            
            try {
                // حفظ الرسالة
                $messageId = $this->db->insert('messages', [
                    'contact_phone' => $phone,
                    'contact_name' => $contact['name'] ?? '',
                    'content' => $message,
                    'type' => 'sent',
                    'status' => 'pending',
                    'media_path' => $mediaPath,
                    'media_type' => $this->getMediaType($mediaPath),
                    'user_id' => $this->user['id'],
                    'created_at' => date('Y-m-d H:i:s')
                ]);
                
                // إرسال الرسالة
                $result = $this->sendToWhatsApp($messageId, $phone, $message, $mediaPath);
                
                // تحديث الحالة
                $this->db->update('messages', [
                    'status' => $result['success'] ? 'sent' : 'failed',
                    'whatsapp_id' => $result['whatsapp_id'] ?? null,
                    'sent_at' => $result['success'] ? date('Y-m-d H:i:s') : null,
                    'error_message' => $result['error'] ?? null
                ], 'id = :id', ['id' => $messageId]);
                
                $results[] = [
                    'phone' => $phone,
                    'message_id' => $messageId,
                    'status' => $result['success'] ? 'sent' : 'failed',
                    'whatsapp_id' => $result['whatsapp_id'] ?? null
                ];
                
                if ($result['success']) {
                    $successCount++;
                } else {
                    $failedCount++;
                }
                
                // تأخير بين الرسائل
                if ($delay > 0) {
                    sleep($delay);
                }
                
            } catch (Exception $e) {
                logError("Bulk message error for $phone: " . $e->getMessage());
                $results[] = [
                    'phone' => $phone,
                    'status' => 'failed',
                    'error' => 'خطأ في الإرسال'
                ];
                $failedCount++;
            }
        }
        
        $this->sendSuccess([
            'total' => count($contacts),
            'success' => $successCount,
            'failed' => $failedCount,
            'results' => $results
        ]);
    }
    
    /**
     * حذف رسالة
     */
    private function deleteMessage() {
        $id = (int)($_GET['id'] ?? 0);
        
        if (!$id) {
            $this->sendError('معرف الرسالة مطلوب', 400);
            return;
        }
        
        $message = $this->db->fetch("SELECT * FROM messages WHERE id = :id", ['id' => $id]);
        
        if (!$message) {
            $this->sendError('الرسالة غير موجودة', 404);
            return;
        }
        
        // حذف الملف المرفق إن وجد
        if ($message['media_path'] && file_exists($message['media_path'])) {
            unlink($message['media_path']);
        }
        
        // حذف الرسالة
        $deleted = $this->db->delete('messages', 'id = :id', ['id' => $id]);
        
        if ($deleted) {
            logActivity("Message deleted: ID $id", $this->user['id']);
            $this->sendSuccess(['message' => 'تم حذف الرسالة بنجاح']);
        } else {
            $this->sendError('فشل في حذف الرسالة', 500);
        }
    }
    
    /**
     * إرسال الرسالة إلى WhatsApp
     */
    private function sendToWhatsApp($messageId, $phone, $message, $mediaPath = null) {
        // هذه الدالة تتصل بـ Node.js client أو WhatsApp API
        // يمكن تخصيصها حسب نوع التكامل المستخدم
        
        $data = [
            'phone' => $phone,
            'message' => $message,
            'media_path' => $mediaPath,
            'message_id' => $messageId
        ];
        
        // إرسال إلى WhatsApp API أو Node.js client
        $response = $this->callWhatsAppAPI('send', $data);
        
        return [
            'success' => $response['success'] ?? false,
            'whatsapp_id' => $response['id'] ?? null,
            'error' => $response['error'] ?? null
        ];
    }
    
    /**
     * استدعاء WhatsApp API
     */
    private function callWhatsAppAPI($action, $data) {
        // يمكن تخصيص هذه الدالة حسب نوع API المستخدم
        $url = API_BASE_URL . '/whatsapp.php';
        
        $postData = json_encode(array_merge($data, ['action' => $action]));
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . (API_TOKEN ?? '')
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($response === false || $httpCode !== 200) {
            return ['success' => false, 'error' => 'فشل في الاتصال بخدمة WhatsApp'];
        }
        
        return json_decode($response, true) ?: ['success' => false, 'error' => 'استجابة غير صحيحة'];
    }
    
    /**
     * دوال مساعدة
     */
    private function isActionAllowed($method, $action) {
        return isset($this->allowedActions[$method]) && in_array($action, $this->allowedActions[$method]);
    }
    
    private function getJsonInput() {
        $input = file_get_contents('php://input');
        return json_decode($input, true) ?: [];
    }
    
    private function validateRequired($data, $required) {
        foreach ($required as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                return false;
            }
        }
        return true;
    }
    
    private function cleanPhone($phone) {
        return preg_replace('/[^0-9+]/', '', $phone);
    }
    
    private function isValidPhone($phone) {
        return preg_match('/^\+?[1-9]\d{1,14}$/', $phone);
    }
    
    private function getMediaType($path) {
        if (!$path) return null;
        
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        
        foreach ($this->allowedFileTypes as $type => $extensions) {
            if (in_array($extension, $extensions)) {
                return $type;
            }
        }
        
        return 'other';
    }
    
    private function highlightText($text, $query) {
        return str_ireplace($query, "<mark>$query</mark>", $text);
    }
    
    private function sendSuccess($data, $message = 'نجح العملية') {
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit;
    }
    
    private function sendError($message, $code = 400) {
        http_response_code($code);
        echo json_encode([
            'success' => false,
            'message' => $message,
            'error_code' => $code,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit;
    }
}

// تشغيل API
try {
    $api = new MessagesAPI();
    $api->handleRequest();
} catch (Exception $e) {
    logError("Messages API Fatal Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'خطأ داخلي في الخادم',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}

?>