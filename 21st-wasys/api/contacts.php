<?php

/**
 * =====================================================
 * WaSys - Contacts Management API
 * =====================================================
 * API إدارة جهات الاتصال مع دعم الاستيراد والتصدير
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
 * فئة API إدارة جهات الاتصال
 */
class ContactsAPI {
    
    private $db;
    private $allowedActions;
    private $user;
    private $maxFileSize;
    private $allowedFileTypes;
    private $uploadDir;
    
    public function __construct() {
        // التحقق من المصادقة
        requireLogin();
        
        // إعداد قاعدة البيانات
        $this->db = new Database();
        $this->user = getCurrentUser();
        
        // الإجراءات المسموحة لكل HTTP method
        $this->allowedActions = [
            'GET' => ['list', 'get', 'search', 'export', 'stats', 'groups', 'duplicates', 'validate'],
            'POST' => ['add', 'import', 'bulk_add', 'create_group', 'send_message'],
            'PUT' => ['update', 'update_group', 'merge', 'bulk_update', 'add_to_group'],
            'DELETE' => ['delete', 'bulk_delete', 'delete_group', 'remove_from_group', 'clear_all']
        ];
        
        // إعدادات الملفات
        $this->maxFileSize = 10 * 1024 * 1024; // 10MB
        $this->allowedFileTypes = ['csv', 'xlsx', 'xls', 'vcf'];
        $this->uploadDir = UPLOAD_DIR . '/contacts/';
        
        // إنشاء مجلد الرفع إذا لم يكن موجود
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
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
            logActivity("Contacts API: $method $action", $this->user['id']);
            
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
            logError("Contacts API Error: " . $e->getMessage());
            $this->sendError('خطأ داخلي في الخادم', 500);
        }
    }
    
    /**
     * معالجة طلبات GET
     */
    private function handleGet($action) {
        switch ($action) {
            case 'list':
                $this->getContactsList();
                break;
            case 'get':
                $this->getContact();
                break;
            case 'search':
                $this->searchContacts();
                break;
            case 'export':
                $this->exportContacts();
                break;
            case 'stats':
                $this->getContactsStats();
                break;
            case 'groups':
                $this->getContactGroups();
                break;
            case 'duplicates':
                $this->findDuplicates();
                break;
            case 'validate':
                $this->validateContacts();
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
            case 'add':
                $this->addContact();
                break;
            case 'import':
                $this->importContacts();
                break;
            case 'bulk_add':
                $this->bulkAddContacts();
                break;
            case 'create_group':
                $this->createContactGroup();
                break;
            case 'send_message':
                $this->sendMessageToContacts();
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
                $this->updateContact();
                break;
            case 'update_group':
                $this->updateContactGroup();
                break;
            case 'merge':
                $this->mergeContacts();
                break;
            case 'bulk_update':
                $this->bulkUpdateContacts();
                break;
            case 'add_to_group':
                $this->addContactToGroup();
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
                $this->deleteContact();
                break;
            case 'bulk_delete':
                $this->bulkDeleteContacts();
                break;
            case 'delete_group':
                $this->deleteContactGroup();
                break;
            case 'remove_from_group':
                $this->removeContactFromGroup();
                break;
            case 'clear_all':
                $this->clearAllContacts();
                break;
            default:
                $this->sendError('إجراء غير صحيح', 400);
        }
    }
    
    /**
     * جلب قائمة جهات الاتصال
     */
    private function getContactsList() {
        $page = (int)($_GET['page'] ?? 1);
        $limit = (int)($_GET['limit'] ?? 20);
        $group = $_GET['group'] ?? '';
        $status = $_GET['status'] ?? '';
        $tag = $_GET['tag'] ?? '';
        $sortBy = $_GET['sort_by'] ?? 'name';
        $sortOrder = $_GET['sort_order'] ?? 'ASC';
        
        // بناء شروط البحث
        $where = "c.user_id = :user_id";
        $params = ['user_id' => $this->user['id']];
        
        if ($group) {
            $where .= " AND cg.group_id = :group_id";
            $params['group_id'] = $group;
        }
        
        if ($status) {
            $where .= " AND c.status = :status";
            $params['status'] = $status;
        }
        
        if ($tag) {
            $where .= " AND c.tags LIKE :tag";
            $params['tag'] = "%$tag%";
        }
        
        // استعلام مع الـ joins
        $baseQuery = "
            FROM contacts c
            LEFT JOIN contact_groups_members cg ON c.id = cg.contact_id
            LEFT JOIN contact_groups g ON cg.group_id = g.id
            WHERE $where
        ";
        
        // عد النتائج الإجمالية
        $totalCount = $this->db->fetchColumn("SELECT COUNT(DISTINCT c.id) $baseQuery", $params);
        
        // جلب البيانات
        $offset = ($page - 1) * $limit;
        $contacts = $this->db->fetchAll("
            SELECT DISTINCT
                c.*,
                GROUP_CONCAT(g.name SEPARATOR ', ') as groups,
                (SELECT COUNT(*) FROM messages WHERE contact_phone = c.phone) as message_count,
                (SELECT MAX(created_at) FROM messages WHERE contact_phone = c.phone) as last_message
            $baseQuery
            GROUP BY c.id
            ORDER BY c.$sortBy $sortOrder
            LIMIT $limit OFFSET $offset
        ", $params);
        
        // إضافة معلومات إضافية
        foreach ($contacts as &$contact) {
            $contact['tags_array'] = $contact['tags'] ? explode(',', $contact['tags']) : [];
            $contact['groups_array'] = $contact['groups'] ? explode(', ', $contact['groups']) : [];
            $contact['last_message_formatted'] = $contact['last_message'] ? 
                date('Y-m-d H:i:s', strtotime($contact['last_message'])) : null;
            $contact['is_active'] = $contact['status'] === 'active';
        }
        
        $this->sendSuccess([
            'data' => $contacts,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $totalCount,
                'total_pages' => ceil($totalCount / $limit),
                'has_next' => $page < ceil($totalCount / $limit),
                'has_prev' => $page > 1
            ]
        ]);
    }
    
    /**
     * جلب جهة اتصال محددة
     */
    private function getContact() {
        $id = (int)($_GET['id'] ?? 0);
        
        if (!$id) {
            $this->sendError('معرف جهة الاتصال مطلوب', 400);
            return;
        }
        
        $contact = $this->db->fetch("
            SELECT c.*,
                   GROUP_CONCAT(g.name SEPARATOR ', ') as groups,
                   (SELECT COUNT(*) FROM messages WHERE contact_phone = c.phone) as total_messages,
                   (SELECT COUNT(*) FROM messages WHERE contact_phone = c.phone AND type = 'sent') as sent_messages,
                   (SELECT COUNT(*) FROM messages WHERE contact_phone = c.phone AND type = 'received') as received_messages,
                   (SELECT MAX(created_at) FROM messages WHERE contact_phone = c.phone) as last_message,
                   (SELECT created_at FROM messages WHERE contact_phone = c.phone ORDER BY created_at ASC LIMIT 1) as first_message
            FROM contacts c
            LEFT JOIN contact_groups_members cgm ON c.id = cgm.contact_id
            LEFT JOIN contact_groups g ON cgm.group_id = g.id
            WHERE c.id = :id AND c.user_id = :user_id
            GROUP BY c.id
        ", [
            'id' => $id,
            'user_id' => $this->user['id']
        ]);
        
        if (!$contact) {
            $this->sendError('جهة الاتصال غير موجودة', 404);
            return;
        }
        
        // إضافة معلومات إضافية
        $contact['tags_array'] = $contact['tags'] ? explode(',', $contact['tags']) : [];
        $contact['groups_array'] = $contact['groups'] ? explode(', ', $contact['groups']) : [];
        $contact['custom_fields'] = $contact['custom_fields'] ? json_decode($contact['custom_fields'], true) : [];
        
        // جلب آخر الرسائل
        $contact['recent_messages'] = $this->db->fetchAll("
            SELECT id, content, type, status, created_at, media_path
            FROM messages 
            WHERE contact_phone = :phone 
            ORDER BY created_at DESC 
            LIMIT 5
        ", ['phone' => $contact['phone']]);
        
        $this->sendSuccess($contact);
    }
    
    /**
     * البحث في جهات الاتصال
     */
    private function searchContacts() {
        $query = $_GET['q'] ?? '';
        $page = (int)($_GET['page'] ?? 1);
        $limit = (int)($_GET['limit'] ?? 20);
        $fields = $_GET['fields'] ?? 'name,phone,email'; // الحقول المراد البحث فيها
        
        if (mb_strlen($query) < 2) {
            $this->sendError('يجب أن يكون النص المطلوب البحث عنه أكثر من حرفين', 400);
            return;
        }
        
        // بناء شروط البحث
        $searchFields = explode(',', $fields);
        $whereParts = [];
        $params = ['user_id' => $this->user['id']];
        
        foreach ($searchFields as $field) {
            $field = trim($field);
            if (in_array($field, ['name', 'phone', 'email', 'company', 'notes'])) {
                $whereParts[] = "$field LIKE :query";
            }
        }
        
        if (empty($whereParts)) {
            $whereParts[] = "name LIKE :query OR phone LIKE :query";
        }
        
        $whereClause = "user_id = :user_id AND (" . implode(' OR ', $whereParts) . ")";
        $params['query'] = "%$query%";
        
        // جلب النتائج مع ترقيم الصفحات
        $result = $this->db->paginate(
            'contacts',
            $page,
            $limit,
            $whereClause,
            $params,
            'name ASC'
        );
        
        // تمييز النص المطلوب البحث عنه
        foreach ($result['data'] as &$contact) {
            $contact['highlighted_name'] = $this->highlightText($contact['name'], $query);
            $contact['highlighted_phone'] = $this->highlightText($contact['phone'], $query);
            $contact['tags_array'] = $contact['tags'] ? explode(',', $contact['tags']) : [];
        }
        
        $this->sendSuccess($result);
    }
    
    /**
     * إضافة جهة اتصال جديدة
     */
    private function addContact() {
        $data = $this->getJsonInput();
        
        // التحقق من البيانات المطلوبة
        $required = ['name', 'phone'];
        if (!$this->validateRequired($data, $required)) {
            $this->sendError('الاسم ورقم الهاتف مطلوبان', 400);
            return;
        }
        
        // تنظيف وتحضير البيانات
        $phone = $this->cleanPhone($data['phone']);
        $name = trim($data['name']);
        $email = trim($data['email'] ?? '');
        $company = trim($data['company'] ?? '');
        $position = trim($data['position'] ?? '');
        $notes = trim($data['notes'] ?? '');
        $tags = isset($data['tags']) ? implode(',', $data['tags']) : '';
        $customFields = isset($data['custom_fields']) ? json_encode($data['custom_fields']) : null;
        $status = $data['status'] ?? 'active';
        
        // التحقق من صحة رقم الهاتف
        if (!$this->isValidPhone($phone)) {
            $this->sendError('رقم الهاتف غير صحيح', 400);
            return;
        }
        
        // التحقق من عدم تكرار رقم الهاتف
        $existingContact = $this->db->fetch(
            "SELECT id FROM contacts WHERE phone = :phone AND user_id = :user_id",
            ['phone' => $phone, 'user_id' => $this->user['id']]
        );
        
        if ($existingContact) {
            $this->sendError('رقم الهاتف موجود بالفعل', 409);
            return;
        }
        
        // التحقق من صحة البريد الإلكتروني
        if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->sendError('البريد الإلكتروني غير صحيح', 400);
            return;
        }
        
        try {
            // إضافة جهة الاتصال
            $contactId = $this->db->insert('contacts', [
                'name' => $name,
                'phone' => $phone,
                'email' => $email,
                'company' => $company,
                'position' => $position,
                'notes' => $notes,
                'tags' => $tags,
                'custom_fields' => $customFields,
                'status' => $status,
                'user_id' => $this->user['id'],
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            // إضافة إلى المجموعات إذا تم تحديدها
            if (!empty($data['groups'])) {
                foreach ($data['groups'] as $groupId) {
                    $this->db->insert('contact_groups_members', [
                        'contact_id' => $contactId,
                        'group_id' => (int)$groupId,
                        'added_at' => date('Y-m-d H:i:s')
                    ]);
                }
            }
            
            // جلب جهة الاتصال المضافة
            $contact = $this->db->fetch(
                "SELECT * FROM contacts WHERE id = :id",
                ['id' => $contactId]
            );
            
            logActivity("Contact added: $name ($phone)", $this->user['id']);
            
            $this->sendSuccess([
                'id' => $contactId,
                'contact' => $contact,
                'message' => 'تم إضافة جهة الاتصال بنجاح'
            ]);
            
        } catch (Exception $e) {
            logError("Error adding contact: " . $e->getMessage());
            $this->sendError('خطأ في إضافة جهة الاتصال', 500);
        }
    }
    
    /**
     * تحديث جهة اتصال
     */
    private function updateContact() {
        $id = (int)($_GET['id'] ?? 0);
        $data = $this->getJsonInput();
        
        if (!$id) {
            $this->sendError('معرف جهة الاتصال مطلوب', 400);
            return;
        }
        
        // التحقق من وجود جهة الاتصال
        $existingContact = $this->db->fetch(
            "SELECT * FROM contacts WHERE id = :id AND user_id = :user_id",
            ['id' => $id, 'user_id' => $this->user['id']]
        );
        
        if (!$existingContact) {
            $this->sendError('جهة الاتصال غير موجودة', 404);
            return;
        }
        
        // تحضير البيانات للتحديث
        $updateData = [];
        $allowedFields = ['name', 'phone', 'email', 'company', 'position', 'notes', 'status'];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = trim($data[$field]);
            }
        }
        
        // معالجة Tags
        if (isset($data['tags'])) {
            $updateData['tags'] = is_array($data['tags']) ? implode(',', $data['tags']) : $data['tags'];
        }
        
        // معالجة Custom Fields
        if (isset($data['custom_fields'])) {
            $updateData['custom_fields'] = json_encode($data['custom_fields']);
        }
        
        // التحقق من رقم الهاتف الجديد
        if (isset($updateData['phone'])) {
            $phone = $this->cleanPhone($updateData['phone']);
            
            if (!$this->isValidPhone($phone)) {
                $this->sendError('رقم الهاتف غير صحيح', 400);
                return;
            }
            
            // التحقق من عدم تكرار رقم الهاتف
            $duplicateContact = $this->db->fetch(
                "SELECT id FROM contacts WHERE phone = :phone AND user_id = :user_id AND id != :id",
                ['phone' => $phone, 'user_id' => $this->user['id'], 'id' => $id]
            );
            
            if ($duplicateContact) {
                $this->sendError('رقم الهاتف موجود بالفعل', 409);
                return;
            }
            
            $updateData['phone'] = $phone;
        }
        
        // التحقق من البريد الإلكتروني
        if (isset($updateData['email']) && $updateData['email'] && !filter_var($updateData['email'], FILTER_VALIDATE_EMAIL)) {
            $this->sendError('البريد الإلكتروني غير صحيح', 400);
            return;
        }
        
        if (empty($updateData)) {
            $this->sendError('لا توجد بيانات للتحديث', 400);
            return;
        }
        
        try {
            $updateData['updated_at'] = date('Y-m-d H:i:s');
            
            // تحديث جهة الاتصال
            $updated = $this->db->update(
                'contacts',
                $updateData,
                'id = :id AND user_id = :user_id',
                ['id' => $id, 'user_id' => $this->user['id']]
            );
            
            if ($updated) {
                // تحديث المجموعات إذا تم تحديدها
                if (isset($data['groups'])) {
                    // حذف المجموعات الحالية
                    $this->db->delete('contact_groups_members', 'contact_id = :id', ['id' => $id]);
                    
                    // إضافة المجموعات الجديدة
                    foreach ($data['groups'] as $groupId) {
                        $this->db->insert('contact_groups_members', [
                            'contact_id' => $id,
                            'group_id' => (int)$groupId,
                            'added_at' => date('Y-m-d H:i:s')
                        ]);
                    }
                }
                
                // جلب جهة الاتصال المحدثة
                $contact = $this->db->fetch(
                    "SELECT * FROM contacts WHERE id = :id",
                    ['id' => $id]
                );
                
                logActivity("Contact updated: {$contact['name']} ({$contact['phone']})", $this->user['id']);
                
                $this->sendSuccess([
                    'contact' => $contact,
                    'message' => 'تم تحديث جهة الاتصال بنجاح'
                ]);
            } else {
                $this->sendError('فشل في تحديث جهة الاتصال', 500);
            }
            
        } catch (Exception $e) {
            logError("Error updating contact: " . $e->getMessage());
            $this->sendError('خطأ في تحديث جهة الاتصال', 500);
        }
    }
    
    /**
     * حذف جهة اتصال
     */
    private function deleteContact() {
        $id = (int)($_GET['id'] ?? 0);
        
        if (!$id) {
            $this->sendError('معرف جهة الاتصال مطلوب', 400);
            return;
        }
        
        // التحقق من وجود جهة الاتصال
        $contact = $this->db->fetch(
            "SELECT * FROM contacts WHERE id = :id AND user_id = :user_id",
            ['id' => $id, 'user_id' => $this->user['id']]
        );
        
        if (!$contact) {
            $this->sendError('جهة الاتصال غير موجودة', 404);
            return;
        }
        
        try {
            // حذف من المجموعات
            $this->db->delete('contact_groups_members', 'contact_id = :id', ['id' => $id]);
            
            // حذف جهة الاتصال
            $deleted = $this->db->delete(
                'contacts',
                'id = :id AND user_id = :user_id',
                ['id' => $id, 'user_id' => $this->user['id']]
            );
            
            if ($deleted) {
                logActivity("Contact deleted: {$contact['name']} ({$contact['phone']})", $this->user['id']);
                $this->sendSuccess(['message' => 'تم حذف جهة الاتصال بنجاح']);
            } else {
                $this->sendError('فشل في حذف جهة الاتصال', 500);
            }
            
        } catch (Exception $e) {
            logError("Error deleting contact: " . $e->getMessage());
            $this->sendError('خطأ في حذف جهة الاتصال', 500);
        }
    }
    
    /**
     * استيراد جهات الاتصال
     */
    private function importContacts() {
        if (!isset($_FILES['file'])) {
            $this->sendError('ملف الاستيراد مطلوب', 400);
            return;
        }
        
        $file = $_FILES['file'];
        
        // التحقق من حجم الملف
        if ($file['size'] > $this->maxFileSize) {
            $this->sendError('حجم الملف كبير جداً', 400);
            return;
        }
        
        // التحقق من نوع الملف
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $this->allowedFileTypes)) {
            $this->sendError('نوع الملف غير مدعوم', 400);
            return;
        }
        
        // رفع الملف
        $fileName = uniqid() . '.' . $extension;
        $filePath = $this->uploadDir . $fileName;
        
        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            $this->sendError('فشل في رفع الملف', 500);
            return;
        }
        
        try {
            $contacts = [];
            
            // معالجة الملف حسب النوع
            switch ($extension) {
                case 'csv':
                    $contacts = $this->parseCsvFile($filePath);
                    break;
                case 'xlsx':
                case 'xls':
                    $contacts = $this->parseExcelFile($filePath);
                    break;
                case 'vcf':
                    $contacts = $this->parseVcfFile($filePath);
                    break;
            }
            
            // معالجة البيانات المستوردة
            $result = $this->processImportedContacts($contacts);
            
            // حذف الملف المؤقت
            unlink($filePath);
            
            logActivity("Contacts imported: {$result['success']} successful, {$result['failed']} failed", $this->user['id']);
            
            $this->sendSuccess($result);
            
        } catch (Exception $e) {
            // حذف الملف في حالة الخطأ
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            
            logError("Import error: " . $e->getMessage());
            $this->sendError('خطأ في استيراد البيانات: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * تصدير جهات الاتصال
     */
    private function exportContacts() {
        $format = $_GET['format'] ?? 'csv'; // csv, xlsx, vcf
        $group = $_GET['group'] ?? '';
        $status = $_GET['status'] ?? '';
        
        // بناء شروط التصدير
        $where = "user_id = :user_id";
        $params = ['user_id' => $this->user['id']];
        
        if ($group) {
            $where .= " AND id IN (SELECT contact_id FROM contact_groups_members WHERE group_id = :group_id)";
            $params['group_id'] = $group;
        }
        
        if ($status) {
            $where .= " AND status = :status";
            $params['status'] = $status;
        }
        
        // جلب البيانات
        $contacts = $this->db->fetchAll("SELECT * FROM contacts WHERE $where ORDER BY name", $params);
        
        // تصدير حسب التنسيق المطلوب
        switch ($format) {
            case 'csv':
                $this->exportToCsv($contacts);
                break;
            case 'xlsx':
                $this->exportToExcel($contacts);
                break;
            case 'vcf':
                $this->exportToVcf($contacts);
                break;
            default:
                $this->sendError('تنسيق التصدير غير مدعوم', 400);
        }
    }
    
    /**
     * إحصائيات جهات الاتصال
     */
    private function getContactsStats() {
        // إحصائيات عامة
        $generalStats = $this->db->fetch("
            SELECT 
                COUNT(*) as total_contacts,
                COUNT(CASE WHEN status = 'active' THEN 1 END) as active_contacts,
                COUNT(CASE WHEN status = 'inactive' THEN 1 END) as inactive_contacts,
                COUNT(CASE WHEN status = 'blocked' THEN 1 END) as blocked_contacts,
                COUNT(CASE WHEN email IS NOT NULL AND email != '' THEN 1 END) as contacts_with_email,
                COUNT(CASE WHEN company IS NOT NULL AND company != '' THEN 1 END) as contacts_with_company,
                COUNT(CASE WHEN tags IS NOT NULL AND tags != '' THEN 1 END) as contacts_with_tags
            FROM contacts 
            WHERE user_id = :user_id
        ", ['user_id' => $this->user['id']]);
        
        // أكثر الشركات تكراراً
        $topCompanies = $this->db->fetchAll("
            SELECT company, COUNT(*) as count
            FROM contacts 
            WHERE user_id = :user_id AND company IS NOT NULL AND company != ''
            GROUP BY company
            ORDER BY count DESC
            LIMIT 10
        ", ['user_id' => $this->user['id']]);
        
        // أكثر Tags استخداماً
        $popularTags = $this->getPopularTags();
        
        // إحصائيات المجموعات
        $groupStats = $this->db->fetchAll("
            SELECT 
                g.name,
                COUNT(cgm.contact_id) as member_count
            FROM contact_groups g
            LEFT JOIN contact_groups_members cgm ON g.id = cgm.group_id
            WHERE g.user_id = :user_id
            GROUP BY g.id
            ORDER BY member_count DESC
        ", ['user_id' => $this->user['id']]);
        
        $this->sendSuccess([
            'general' => $generalStats,
            'top_companies' => $topCompanies,
            'popular_tags' => $popularTags,
            'group_stats' => $groupStats
        ]);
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
    
    private function highlightText($text, $query) {
        return str_ireplace($query, "<mark>$query</mark>", $text);
    }
    
    private function parseCsvFile($filePath) {
        $contacts = [];
        $handle = fopen($filePath, 'r');
        
        // قراءة الرأس
        $header = fgetcsv($handle);
        if (!$header) {
            throw new Exception('ملف CSV فارغ أو تالف');
        }
        
        // قراءة البيانات
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) >= count($header)) {
                $contact = array_combine($header, $row);
                $contacts[] = $contact;
            }
        }
        
        fclose($handle);
        return $contacts;
    }
    
    private function processImportedContacts($contacts) {
        $success = 0;
        $failed = 0;
        $errors = [];
        $duplicates = 0;
        
        foreach ($contacts as $contactData) {
            try {
                // تطبيع أسماء الحقول
                $normalizedData = $this->normalizeContactData($contactData);
                
                // التحقق من البيانات الأساسية
                if (empty($normalizedData['name']) || empty($normalizedData['phone'])) {
                    $failed++;
                    $errors[] = "صف مفقود الاسم أو الهاتف";
                    continue;
                }
                
                $phone = $this->cleanPhone($normalizedData['phone']);
                
                // التحقق من صحة رقم الهاتف
                if (!$this->isValidPhone($phone)) {
                    $failed++;
                    $errors[] = "رقم هاتف غير صحيح: {$normalizedData['phone']}";
                    continue;
                }
                
                // التحقق من التكرار
                $existing = $this->db->fetch(
                    "SELECT id FROM contacts WHERE phone = :phone AND user_id = :user_id",
                    ['phone' => $phone, 'user_id' => $this->user['id']]
                );
                
                if ($existing) {
                    $duplicates++;
                    continue;
                }
                
                // إضافة جهة الاتصال
                $this->db->insert('contacts', [
                    'name' => trim($normalizedData['name']),
                    'phone' => $phone,
                    'email' => trim($normalizedData['email'] ?? ''),
                    'company' => trim($normalizedData['company'] ?? ''),
                    'position' => trim($normalizedData['position'] ?? ''),
                    'notes' => trim($normalizedData['notes'] ?? ''),
                    'status' => 'active',
                    'user_id' => $this->user['id'],
                    'created_at' => date('Y-m-d H:i:s')
                ]);
                
                $success++;
                
            } catch (Exception $e) {
                $failed++;
                $errors[] = "خطأ في معالجة جهة اتصال: " . $e->getMessage();
            }
        }
        
        return [
            'total' => count($contacts),
            'success' => $success,
            'failed' => $failed,
            'duplicates' => $duplicates,
            'errors' => array_slice($errors, 0, 10) // عرض أول 10 أخطاء فقط
        ];
    }
    
    private function normalizeContactData($data) {
        // تطبيع أسماء الحقول المختلفة
        $fieldMap = [
            'name' => ['name', 'الاسم', 'Name', 'full_name', 'contact_name'],
            'phone' => ['phone', 'الهاتف', 'Phone', 'mobile', 'cell', 'telephone'],
            'email' => ['email', 'البريد الإلكتروني', 'Email', 'e-mail'],
            'company' => ['company', 'الشركة', 'Company', 'organization', 'org'],
            'position' => ['position', 'المنصب', 'Position', 'job_title', 'title'],
            'notes' => ['notes', 'ملاحظات', 'Notes', 'note', 'comment', 'description']
        ];
        
        $normalized = [];
        
        foreach ($fieldMap as $standardField => $possibleNames) {
            foreach ($possibleNames as $name) {
                if (isset($data[$name]) && !empty($data[$name])) {
                    $normalized[$standardField] = $data[$name];
                    break;
                }
            }
        }
        
        return $normalized;
    }
    
    private function getPopularTags() {
        $contacts = $this->db->fetchAll(
            "SELECT tags FROM contacts WHERE user_id = :user_id AND tags IS NOT NULL AND tags != ''",
            ['user_id' => $this->user['id']]
        );
        
        $tagCounts = [];
        
        foreach ($contacts as $contact) {
            $tags = explode(',', $contact['tags']);
            foreach ($tags as $tag) {
                $tag = trim($tag);
                if ($tag) {
                    $tagCounts[$tag] = ($tagCounts[$tag] ?? 0) + 1;
                }
            }
        }
        
        arsort($tagCounts);
        
        return array_slice($tagCounts, 0, 20, true);
    }
    
    private function exportToCsv($contacts) {
        $filename = 'contacts_' . date('Y-m-d_H-i-s') . '.csv';
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        // BOM للدعم UTF-8 في Excel
        fputs($output, "\xEF\xBB\xBF");
        
        // كتابة الرأس
        fputcsv($output, ['الاسم', 'الهاتف', 'البريد الإلكتروني', 'الشركة', 'المنصب', 'ملاحظات', 'العلامات', 'الحالة']);
        
        // كتابة البيانات
        foreach ($contacts as $contact) {
            fputcsv($output, [
                $contact['name'],
                $contact['phone'],
                $contact['email'],
                $contact['company'],
                $contact['position'],
                $contact['notes'],
                $contact['tags'],
                $contact['status']
            ]);
        }
        
        fclose($output);
        exit;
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
    $api = new ContactsAPI();
    $api->handleRequest();
} catch (Exception $e) {
    logError("Contacts API Fatal Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'خطأ داخلي في الخادم',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}

?>