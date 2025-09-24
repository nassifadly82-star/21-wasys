<?php

/**
 * =====================================================
 * WaSys - Campaigns Management API
 * =====================================================
 * API إدارة الحملات التسويقية عبر WhatsApp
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
 * فئة API إدارة الحملات
 */
class CampaignsAPI {
    
    private $db;
    private $allowedActions;
    private $user;
    private $maxRecipients;
    private $allowedMessageTypes;
    private $campaignStatuses;
    private $priorities;
    
    public function __construct() {
        // التحقق من المصادقة
        requireLogin();
        
        // إعداد قاعدة البيانات
        $this->db = new Database();
        $this->user = getCurrentUser();
        
        // الإجراءات المسموحة لكل HTTP method
        $this->allowedActions = [
            'GET' => ['list', 'get', 'stats', 'preview', 'templates', 'recipients', 'logs', 'analytics'],
            'POST' => ['create', 'duplicate', 'test', 'send', 'schedule', 'import_recipients'],
            'PUT' => ['update', 'pause', 'resume', 'reschedule', 'update_recipients'],
            'DELETE' => ['delete', 'cancel', 'delete_bulk']
        ];
        
        // إعدادات الحملات
        $this->maxRecipients = 10000; // أقصى عدد مستقبلين
        $this->allowedMessageTypes = ['text', 'image', 'document', 'template'];
        $this->campaignStatuses = ['draft', 'scheduled', 'running', 'paused', 'completed', 'cancelled', 'failed'];
        $this->priorities = ['low', 'normal', 'high', 'urgent'];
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
            logActivity("Campaigns API: $method $action", $this->user['id']);
            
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
            logError("Campaigns API Error: " . $e->getMessage());
            $this->sendError('خطأ داخلي في الخادم', 500);
        }
    }
    
    /**
     * معالجة طلبات GET
     */
    private function handleGet($action) {
        switch ($action) {
            case 'list':
                $this->getCampaignsList();
                break;
            case 'get':
                $this->getCampaign();
                break;
            case 'stats':
                $this->getCampaignsStats();
                break;
            case 'preview':
                $this->previewCampaign();
                break;
            case 'templates':
                $this->getMessageTemplates();
                break;
            case 'recipients':
                $this->getCampaignRecipients();
                break;
            case 'logs':
                $this->getCampaignLogs();
                break;
            case 'analytics':
                $this->getCampaignAnalytics();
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
            case 'create':
                $this->createCampaign();
                break;
            case 'duplicate':
                $this->duplicateCampaign();
                break;
            case 'test':
                $this->testCampaign();
                break;
            case 'send':
                $this->sendCampaign();
                break;
            case 'schedule':
                $this->scheduleCampaign();
                break;
            case 'import_recipients':
                $this->importRecipients();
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
                $this->updateCampaign();
                break;
            case 'pause':
                $this->pauseCampaign();
                break;
            case 'resume':
                $this->resumeCampaign();
                break;
            case 'reschedule':
                $this->rescheduleCampaign();
                break;
            case 'update_recipients':
                $this->updateCampaignRecipients();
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
                $this->deleteCampaign();
                break;
            case 'cancel':
                $this->cancelCampaign();
                break;
            case 'delete_bulk':
                $this->deleteBulkCampaigns();
                break;
            default:
                $this->sendError('إجراء غير صحيح', 400);
        }
    }
    
    /**
     * جلب قائمة الحملات
     */
    private function getCampaignsList() {
        $page = (int)($_GET['page'] ?? 1);
        $limit = (int)($_GET['limit'] ?? 20);
        $status = $_GET['status'] ?? '';
        $priority = $_GET['priority'] ?? '';
        $dateFrom = $_GET['date_from'] ?? '';
        $dateTo = $_GET['date_to'] ?? '';
        $sortBy = $_GET['sort_by'] ?? 'created_at';
        $sortOrder = $_GET['sort_order'] ?? 'DESC';
        
        // بناء شروط البحث
        $where = "user_id = :user_id";
        $params = ['user_id' => $this->user['id']];
        
        if ($status) {
            $where .= " AND status = :status";
            $params['status'] = $status;
        }
        
        if ($priority) {
            $where .= " AND priority = :priority";
            $params['priority'] = $priority;
        }
        
        if ($dateFrom) {
            $where .= " AND created_at >= :date_from";
            $params['date_from'] = $dateFrom;
        }
        
        if ($dateTo) {
            $where .= " AND created_at <= :date_to";
            $params['date_to'] = $dateTo . ' 23:59:59';
        }
        
        // جلب البيانات مع ترقيم الصفحات
        $result = $this->db->paginate(
            'campaigns',
            $page,
            $limit,
            $where,
            $params,
            "$sortBy $sortOrder"
        );
        
        // إضافة معلومات إضافية لكل حملة
        foreach ($result['data'] as &$campaign) {
            $campaign = $this->enrichCampaignData($campaign);
        }
        
        $this->sendSuccess($result);
    }
    
    /**
     * جلب حملة محددة
     */
    private function getCampaign() {
        $id = (int)($_GET['id'] ?? 0);
        
        if (!$id) {
            $this->sendError('معرف الحملة مطلوب', 400);
            return;
        }
        
        $campaign = $this->db->fetch(
            "SELECT * FROM campaigns WHERE id = :id AND user_id = :user_id",
            ['id' => $id, 'user_id' => $this->user['id']]
        );
        
        if (!$campaign) {
            $this->sendError('الحملة غير موجودة', 404);
            return;
        }
        
        // إثراء البيانات
        $campaign = $this->enrichCampaignData($campaign);
        
        // جلب المستقبلين
        $campaign['recipients'] = $this->db->fetchAll(
            "SELECT * FROM campaign_recipients WHERE campaign_id = :id ORDER BY id",
            ['id' => $id]
        );
        
        // جلب آخر الإحصائيات
        $campaign['latest_stats'] = $this->getCampaignStatsById($id);
        
        $this->sendSuccess($campaign);
    }
    
    /**
     * إنشاء حملة جديدة
     */
    private function createCampaign() {
        $data = $this->getJsonInput();
        
        // التحقق من البيانات المطلوبة
        $required = ['name', 'message_content', 'recipients'];
        if (!$this->validateRequired($data, $required)) {
            $this->sendError('البيانات المطلوبة ناقصة', 400);
            return;
        }
        
        // تحضير البيانات
        $campaignData = $this->prepareCampaignData($data);
        
        // التحقق من صحة البيانات
        $validation = $this->validateCampaignData($campaignData);
        if (!$validation['valid']) {
            $this->sendError($validation['message'], 400);
            return;
        }
        
        try {
            $this->db->beginTransaction();
            
            // إنشاء الحملة
            $campaignId = $this->db->insert('campaigns', [
                'name' => $campaignData['name'],
                'description' => $campaignData['description'],
                'message_content' => $campaignData['message_content'],
                'message_type' => $campaignData['message_type'],
                'media_path' => $campaignData['media_path'],
                'template_id' => $campaignData['template_id'],
                'priority' => $campaignData['priority'],
                'status' => $campaignData['status'],
                'scheduled_at' => $campaignData['scheduled_at'],
                'send_rate' => $campaignData['send_rate'],
                'delay_between_messages' => $campaignData['delay_between_messages'],
                'settings' => json_encode($campaignData['settings']),
                'user_id' => $this->user['id'],
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            // إضافة المستقبلين
            $recipientsAdded = $this->addCampaignRecipients($campaignId, $data['recipients']);
            
            // تحديث عدد المستقبلين
            $this->db->update('campaigns', [
                'total_recipients' => $recipientsAdded
            ], 'id = :id', ['id' => $campaignId]);
            
            $this->db->commit();
            
            // جلب الحملة المنشأة
            $campaign = $this->db->fetch(
                "SELECT * FROM campaigns WHERE id = :id",
                ['id' => $campaignId]
            );
            
            logActivity("Campaign created: {$campaign['name']}", $this->user['id']);
            
            $this->sendSuccess([
                'campaign' => $this->enrichCampaignData($campaign),
                'recipients_added' => $recipientsAdded,
                'message' => 'تم إنشاء الحملة بنجاح'
            ]);
            
        } catch (Exception $e) {
            $this->db->rollback();
            logError("Error creating campaign: " . $e->getMessage());
            $this->sendError('خطأ في إنشاء الحملة', 500);
        }
    }
    
    /**
     * تحديث حملة
     */
    private function updateCampaign() {
        $id = (int)($_GET['id'] ?? 0);
        $data = $this->getJsonInput();
        
        if (!$id) {
            $this->sendError('معرف الحملة مطلوب', 400);
            return;
        }
        
        // التحقق من وجود الحملة
        $campaign = $this->db->fetch(
            "SELECT * FROM campaigns WHERE id = :id AND user_id = :user_id",
            ['id' => $id, 'user_id' => $this->user['id']]
        );
        
        if (!$campaign) {
            $this->sendError('الحملة غير موجودة', 404);
            return;
        }
        
        // التحقق من إمكانية التعديل
        if (!$this->canEditCampaign($campaign['status'])) {
            $this->sendError('لا يمكن تعديل هذه الحملة في الحالة الحالية', 400);
            return;
        }
        
        // تحضير البيانات للتحديث
        $updateData = $this->prepareUpdateData($data, $campaign);
        
        if (empty($updateData)) {
            $this->sendError('لا توجد بيانات للتحديث', 400);
            return;
        }
        
        try {
            $this->db->beginTransaction();
            
            $updateData['updated_at'] = date('Y-m-d H:i:s');
            
            // تحديث الحملة
            $this->db->update(
                'campaigns',
                $updateData,
                'id = :id AND user_id = :user_id',
                ['id' => $id, 'user_id' => $this->user['id']]
            );
            
            // تحديث المستقبلين إذا تم تحديدهم
            if (isset($data['recipients'])) {
                // حذف المستقبلين الحاليين
                $this->db->delete('campaign_recipients', 'campaign_id = :id', ['id' => $id]);
                
                // إضافة المستقبلين الجدد
                $recipientsAdded = $this->addCampaignRecipients($id, $data['recipients']);
                
                // تحديث العدد
                $this->db->update('campaigns', [
                    'total_recipients' => $recipientsAdded
                ], 'id = :id', ['id' => $id]);
            }
            
            $this->db->commit();
            
            // جلب الحملة المحدثة
            $updatedCampaign = $this->db->fetch(
                "SELECT * FROM campaigns WHERE id = :id",
                ['id' => $id]
            );
            
            logActivity("Campaign updated: {$updatedCampaign['name']}", $this->user['id']);
            
            $this->sendSuccess([
                'campaign' => $this->enrichCampaignData($updatedCampaign),
                'message' => 'تم تحديث الحملة بنجاح'
            ]);
            
        } catch (Exception $e) {
            $this->db->rollback();
            logError("Error updating campaign: " . $e->getMessage());
            $this->sendError('خطأ في تحديث الحملة', 500);
        }
    }
    
    /**
     * إرسال حملة
     */
    private function sendCampaign() {
        $id = (int)($_GET['id'] ?? 0);
        
        if (!$id) {
            $this->sendError('معرف الحملة مطلوب', 400);
            return;
        }
        
        $campaign = $this->db->fetch(
            "SELECT * FROM campaigns WHERE id = :id AND user_id = :user_id",
            ['id' => $id, 'user_id' => $this->user['id']]
        );
        
        if (!$campaign) {
            $this->sendError('الحملة غير موجودة', 404);
            return;
        }
        
        // التحقق من إمكانية الإرسال
        if (!in_array($campaign['status'], ['draft', 'scheduled', 'paused'])) {
            $this->sendError('لا يمكن إرسال هذه الحملة في الحالة الحالية', 400);
            return;
        }
        
        // التحقق من وجود مستقبلين
        $recipientsCount = $this->db->fetchColumn(
            "SELECT COUNT(*) FROM campaign_recipients WHERE campaign_id = :id",
            ['id' => $id]
        );
        
        if ($recipientsCount == 0) {
            $this->sendError('لا توجد مستقبلين للحملة', 400);
            return;
        }
        
        try {
            // تحديث حالة الحملة
            $this->db->update('campaigns', [
                'status' => 'running',
                'started_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ], 'id = :id', ['id' => $id]);
            
            // بدء عملية الإرسال (يمكن تنفيذها في background job)
            $result = $this->processCampaignSending($campaign);
            
            logActivity("Campaign started: {$campaign['name']}", $this->user['id']);
            
            $this->sendSuccess([
                'campaign_id' => $id,
                'status' => 'running',
                'message' => 'تم بدء إرسال الحملة بنجاح',
                'estimated_completion' => $result['estimated_completion']
            ]);
            
        } catch (Exception $e) {
            logError("Error starting campaign: " . $e->getMessage());
            $this->sendError('خطأ في بدء الحملة', 500);
        }
    }
    
    /**
     * جدولة حملة
     */
    private function scheduleCampaign() {
        $id = (int)($_GET['id'] ?? 0);
        $data = $this->getJsonInput();
        
        if (!$id) {
            $this->sendError('معرف الحملة مطلوب', 400);
            return;
        }
        
        if (empty($data['scheduled_at'])) {
            $this->sendError('تاريخ الجدولة مطلوب', 400);
            return;
        }
        
        $scheduledAt = $data['scheduled_at'];
        
        // التحقق من صحة التاريخ
        if (strtotime($scheduledAt) <= time()) {
            $this->sendError('تاريخ الجدولة يجب أن يكون في المستقبل', 400);
            return;
        }
        
        $campaign = $this->db->fetch(
            "SELECT * FROM campaigns WHERE id = :id AND user_id = :user_id",
            ['id' => $id, 'user_id' => $this->user['id']]
        );
        
        if (!$campaign) {
            $this->sendError('الحملة غير موجودة', 404);
            return;
        }
        
        if (!in_array($campaign['status'], ['draft', 'scheduled'])) {
            $this->sendError('لا يمكن جدولة هذه الحملة في الحالة الحالية', 400);
            return;
        }
        
        try {
            // تحديث الجدولة
            $this->db->update('campaigns', [
                'status' => 'scheduled',
                'scheduled_at' => $scheduledAt,
                'updated_at' => date('Y-m-d H:i:s')
            ], 'id = :id', ['id' => $id]);
            
            logActivity("Campaign scheduled: {$campaign['name']} for $scheduledAt", $this->user['id']);
            
            $this->sendSuccess([
                'campaign_id' => $id,
                'status' => 'scheduled',
                'scheduled_at' => $scheduledAt,
                'message' => 'تم جدولة الحملة بنجاح'
            ]);
            
        } catch (Exception $e) {
            logError("Error scheduling campaign: " . $e->getMessage());
            $this->sendError('خطأ في جدولة الحملة', 500);
        }
    }
    
    /**
     * إيقاف حملة مؤقتاً
     */
    private function pauseCampaign() {
        $id = (int)($_GET['id'] ?? 0);
        
        if (!$id) {
            $this->sendError('معرف الحملة مطلوب', 400);
            return;
        }
        
        $this->updateCampaignStatus($id, 'paused', 'تم إيقاف الحملة مؤقتاً');
    }
    
    /**
     * استئناف حملة
     */
    private function resumeCampaign() {
        $id = (int)($_GET['id'] ?? 0);
        
        if (!$id) {
            $this->sendError('معرف الحملة مطلوب', 400);
            return;
        }
        
        $this->updateCampaignStatus($id, 'running', 'تم استئناف الحملة');
    }
    
    /**
     * إلغاء حملة
     */
    private function cancelCampaign() {
        $id = (int)($_GET['id'] ?? 0);
        
        if (!$id) {
            $this->sendError('معرف الحملة مطلوب', 400);
            return;
        }
        
        $this->updateCampaignStatus($id, 'cancelled', 'تم إلغاء الحملة');
    }
    
    /**
     * حذف حملة
     */
    private function deleteCampaign() {
        $id = (int)($_GET['id'] ?? 0);
        
        if (!$id) {
            $this->sendError('معرف الحملة مطلوب', 400);
            return;
        }
        
        $campaign = $this->db->fetch(
            "SELECT * FROM campaigns WHERE id = :id AND user_id = :user_id",
            ['id' => $id, 'user_id' => $this->user['id']]
        );
        
        if (!$campaign) {
            $this->sendError('الحملة غير موجودة', 404);
            return;
        }
        
        // التحقق من إمكانية الحذف
        if (in_array($campaign['status'], ['running'])) {
            $this->sendError('لا يمكن حذف حملة قيد التشغيل', 400);
            return;
        }
        
        try {
            $this->db->beginTransaction();
            
            // حذف المستقبلين
            $this->db->delete('campaign_recipients', 'campaign_id = :id', ['id' => $id]);
            
            // حذف السجلات
            $this->db->delete('campaign_logs', 'campaign_id = :id', ['id' => $id]);
            
            // حذف الحملة
            $this->db->delete(
                'campaigns',
                'id = :id AND user_id = :user_id',
                ['id' => $id, 'user_id' => $this->user['id']]
            );
            
            // حذف ملف الوسائط إن وجد
            if ($campaign['media_path'] && file_exists($campaign['media_path'])) {
                unlink($campaign['media_path']);
            }
            
            $this->db->commit();
            
            logActivity("Campaign deleted: {$campaign['name']}", $this->user['id']);
            
            $this->sendSuccess(['message' => 'تم حذف الحملة بنجاح']);
            
        } catch (Exception $e) {
            $this->db->rollback();
            logError("Error deleting campaign: " . $e->getMessage());
            $this->sendError('خطأ في حذف الحملة', 500);
        }
    }
    
    /**
     * إحصائيات الحملات
     */
    private function getCampaignsStats() {
        $period = $_GET['period'] ?? '30'; // days
        $dateFrom = date('Y-m-d', strtotime("-$period days"));
        
        // إحصائيات عامة
        $generalStats = $this->db->fetch("
            SELECT 
                COUNT(*) as total_campaigns,
                COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_campaigns,
                COUNT(CASE WHEN status = 'running' THEN 1 END) as running_campaigns,
                COUNT(CASE WHEN status = 'scheduled' THEN 1 END) as scheduled_campaigns,
                COUNT(CASE WHEN status = 'paused' THEN 1 END) as paused_campaigns,
                COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_campaigns,
                SUM(total_recipients) as total_recipients,
                SUM(sent_count) as total_sent,
                SUM(delivered_count) as total_delivered,
                SUM(read_count) as total_read,
                SUM(failed_count) as total_failed
            FROM campaigns 
            WHERE user_id = :user_id AND created_at >= :date_from
        ", [
            'user_id' => $this->user['id'],
            'date_from' => $dateFrom
        ]);
        
        // معدلات النجاح
        $successRates = [];
        if ($generalStats['total_sent'] > 0) {
            $successRates = [
                'delivery_rate' => round(($generalStats['total_delivered'] / $generalStats['total_sent']) * 100, 2),
                'read_rate' => round(($generalStats['total_read'] / $generalStats['total_sent']) * 100, 2),
                'failure_rate' => round(($generalStats['total_failed'] / $generalStats['total_sent']) * 100, 2)
            ];
        }
        
        // إحصائيات يومية
        $dailyStats = $this->db->fetchAll("
            SELECT 
                DATE(created_at) as date,
                COUNT(*) as campaigns_created,
                SUM(total_recipients) as recipients_targeted,
                SUM(sent_count) as messages_sent
            FROM campaigns 
            WHERE user_id = :user_id AND created_at >= :date_from
            GROUP BY DATE(created_at)
            ORDER BY date ASC
        ", [
            'user_id' => $this->user['id'],
            'date_from' => $dateFrom
        ]);
        
        // أفضل الحملات أداءً
        $topPerforming = $this->db->fetchAll("
            SELECT 
                name,
                total_recipients,
                sent_count,
                delivered_count,
                read_count,
                CASE 
                    WHEN sent_count > 0 THEN (delivered_count / sent_count) * 100 
                    ELSE 0 
                END as delivery_rate
            FROM campaigns 
            WHERE user_id = :user_id AND status = 'completed' AND sent_count > 0
            ORDER BY delivery_rate DESC
            LIMIT 5
        ", ['user_id' => $this->user['id']]);
        
        $this->sendSuccess([
            'general' => $generalStats,
            'success_rates' => $successRates,
            'daily_stats' => $dailyStats,
            'top_performing' => $topPerforming,
            'period' => $period
        ]);
    }
    
    /**
     * دوال مساعدة
     */
    
    /**
     * إثراء بيانات الحملة
     */
    private function enrichCampaignData($campaign) {
        // فك تشفير الإعدادات
        $campaign['settings'] = $campaign['settings'] ? json_decode($campaign['settings'], true) : [];
        
        // حساب التقدم
        $campaign['progress'] = 0;
        if ($campaign['total_recipients'] > 0) {
            $campaign['progress'] = round(($campaign['sent_count'] / $campaign['total_recipients']) * 100, 2);
        }
        
        // حساب معدلات النجاح
        $campaign['delivery_rate'] = 0;
        $campaign['read_rate'] = 0;
        
        if ($campaign['sent_count'] > 0) {
            $campaign['delivery_rate'] = round(($campaign['delivered_count'] / $campaign['sent_count']) * 100, 2);
            $campaign['read_rate'] = round(($campaign['read_count'] / $campaign['sent_count']) * 100, 2);
        }
        
        // تنسيق التواريخ
        $campaign['created_at_formatted'] = date('Y-m-d H:i:s', strtotime($campaign['created_at']));
        $campaign['scheduled_at_formatted'] = $campaign['scheduled_at'] ? 
            date('Y-m-d H:i:s', strtotime($campaign['scheduled_at'])) : null;
        
        // معلومات الحالة
        $campaign['status_label'] = $this->getStatusLabel($campaign['status']);
        $campaign['priority_label'] = $this->getPriorityLabel($campaign['priority']);
        
        // تقدير وقت الإكمال
        if ($campaign['status'] === 'running' && $campaign['send_rate'] > 0) {
            $remainingMessages = $campaign['total_recipients'] - $campaign['sent_count'];
            $estimatedMinutes = ceil($remainingMessages / $campaign['send_rate']);
            $campaign['estimated_completion'] = date('Y-m-d H:i:s', strtotime("+$estimatedMinutes minutes"));
        }
        
        return $campaign;
    }
    
    /**
     * تحضير بيانات الحملة
     */
    private function prepareCampaignData($data) {
        return [
            'name' => trim($data['name']),
            'description' => trim($data['description'] ?? ''),
            'message_content' => trim($data['message_content']),
            'message_type' => $data['message_type'] ?? 'text',
            'media_path' => $data['media_path'] ?? null,
            'template_id' => $data['template_id'] ?? null,
            'priority' => $data['priority'] ?? 'normal',
            'status' => $data['status'] ?? 'draft',
            'scheduled_at' => $data['scheduled_at'] ?? null,
            'send_rate' => (int)($data['send_rate'] ?? 10), // رسائل في الدقيقة
            'delay_between_messages' => (int)($data['delay_between_messages'] ?? 5), // ثوان
            'settings' => $data['settings'] ?? []
        ];
    }
    
    /**
     * التحقق من صحة بيانات الحملة
     */
    private function validateCampaignData($data) {
        // التحقق من الاسم
        if (empty($data['name']) || mb_strlen($data['name']) > 255) {
            return ['valid' => false, 'message' => 'اسم الحملة مطلوب ويجب أن يكون أقل من 255 حرف'];
        }
        
        // التحقق من المحتوى
        if (empty($data['message_content'])) {
            return ['valid' => false, 'message' => 'محتوى الرسالة مطلوب'];
        }
        
        // التحقق من نوع الرسالة
        if (!in_array($data['message_type'], $this->allowedMessageTypes)) {
            return ['valid' => false, 'message' => 'نوع الرسالة غير صحيح'];
        }
        
        // التحقق من الأولوية
        if (!in_array($data['priority'], $this->priorities)) {
            return ['valid' => false, 'message' => 'مستوى الأولوية غير صحيح'];
        }
        
        // التحقق من الحالة
        if (!in_array($data['status'], ['draft', 'scheduled'])) {
            return ['valid' => false, 'message' => 'حالة الحملة غير صحيحة'];
        }
        
        // التحقق من تاريخ الجدولة
        if ($data['status'] === 'scheduled') {
            if (empty($data['scheduled_at'])) {
                return ['valid' => false, 'message' => 'تاريخ الجدولة مطلوب للحملات المجدولة'];
            }
            
            if (strtotime($data['scheduled_at']) <= time()) {
                return ['valid' => false, 'message' => 'تاريخ الجدولة يجب أن يكون في المستقبل'];
            }
        }
        
        // التحقق من معدل الإرسال
        if ($data['send_rate'] < 1 || $data['send_rate'] > 60) {
            return ['valid' => false, 'message' => 'معدل الإرسال يجب أن يكون بين 1 و 60 رسالة في الدقيقة'];
        }
        
        return ['valid' => true];
    }
    
    /**
     * إضافة مستقبلين للحملة
     */
    private function addCampaignRecipients($campaignId, $recipients) {
        $added = 0;
        
        foreach ($recipients as $recipient) {
            $phone = $this->cleanPhone($recipient['phone']);
            
            if (!$this->isValidPhone($phone)) {
                continue;
            }
            
            try {
                $this->db->insert('campaign_recipients', [
                    'campaign_id' => $campaignId,
                    'phone' => $phone,
                    'name' => trim($recipient['name'] ?? ''),
                    'status' => 'pending',
                    'created_at' => date('Y-m-d H:i:s')
                ]);
                
                $added++;
                
                if ($added >= $this->maxRecipients) {
                    break;
                }
                
            } catch (Exception $e) {
                // تجاهل الأخطاء الفردية وإكمال باقي المستقبلين
                continue;
            }
        }
        
        return $added;
    }
    
    /**
     * معالجة إرسال الحملة
     */
    private function processCampaignSending($campaign) {
        // هذه الدالة يمكن تطويرها لتشغيل عملية الإرسال في background
        // أو استدعاء خدمة WhatsApp API
        
        $sendRate = $campaign['send_rate']; // رسائل في الدقيقة
        $delay = 60 / $sendRate; // تأخير بالثواني
        
        $estimatedMinutes = ceil($campaign['total_recipients'] * $delay / 60);
        $estimatedCompletion = date('Y-m-d H:i:s', strtotime("+$estimatedMinutes minutes"));
        
        // هنا يمكن إضافة الحملة إلى queue للمعالجة
        // أو بدء عملية الإرسال مباشرة
        
        return [
            'estimated_completion' => $estimatedCompletion,
            'send_rate' => $sendRate,
            'total_recipients' => $campaign['total_recipients']
        ];
    }
    
    /**
     * تحديث حالة الحملة
     */
    private function updateCampaignStatus($id, $status, $message) {
        $campaign = $this->db->fetch(
            "SELECT * FROM campaigns WHERE id = :id AND user_id = :user_id",
            ['id' => $id, 'user_id' => $this->user['id']]
        );
        
        if (!$campaign) {
            $this->sendError('الحملة غير موجودة', 404);
            return;
        }
        
        try {
            $updateData = [
                'status' => $status,
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            if ($status === 'paused') {
                $updateData['paused_at'] = date('Y-m-d H:i:s');
            } elseif ($status === 'running' && $campaign['status'] === 'paused') {
                $updateData['resumed_at'] = date('Y-m-d H:i:s');
            } elseif ($status === 'cancelled') {
                $updateData['cancelled_at'] = date('Y-m-d H:i:s');
            }
            
            $this->db->update(
                'campaigns',
                $updateData,
                'id = :id AND user_id = :user_id',
                ['id' => $id, 'user_id' => $this->user['id']]
            );
            
            logActivity("Campaign status changed: {$campaign['name']} -> $status", $this->user['id']);
            
            $this->sendSuccess([
                'campaign_id' => $id,
                'status' => $status,
                'message' => $message
            ]);
            
        } catch (Exception $e) {
            logError("Error updating campaign status: " . $e->getMessage());
            $this->sendError('خطأ في تحديث حالة الحملة', 500);
        }
    }
    
    /**
     * دوال مساعدة أخرى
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
    
    private function canEditCampaign($status) {
        return in_array($status, ['draft', 'scheduled', 'paused']);
    }
    
    private function getStatusLabel($status) {
        $labels = [
            'draft' => 'مسودة',
            'scheduled' => 'مجدولة',
            'running' => 'قيد التشغيل',
            'paused' => 'متوقفة مؤقتاً',
            'completed' => 'مكتملة',
            'cancelled' => 'ملغية',
            'failed' => 'فاشلة'
        ];
        
        return $labels[$status] ?? $status;
    }
    
    private function getPriorityLabel($priority) {
        $labels = [
            'low' => 'منخفضة',
            'normal' => 'عادية',
            'high' => 'عالية',
            'urgent' => 'عاجلة'
        ];
        
        return $labels[$priority] ?? $priority;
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
    $api = new CampaignsAPI();
    $api->handleRequest();
} catch (Exception $e) {
    logError("Campaigns API Fatal Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'خطأ داخلي في الخادم',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}

?>