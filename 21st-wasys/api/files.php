<?php
/**
 * WaSys Files API
 * 
 * API متكامل لإدارة رفع وتحميل وحذف الملفات
 * يدعم جميع أنواع الملفات مع إجراءات أمان متقدمة
 * 
 * @package WaSys
 * @author WaSys Team
 * @version 1.0
 */

// تعريف الأمان
define('WASYS_SECURE', true);

// تحميل الملفات المطلوبة
require_once '../config/config.php';
require_once '../includes/Database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

class FilesAPI {
    private $db;
    private $auth;
    private $uploadDir;
    private $maxFileSize;
    private $allowedTypes;
    private $startTime;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->startTime = microtime(true);
        $this->db = Database::getInstance();
        $this->auth = new Auth();
        
        // إعدادات الرفع
        $this->uploadDir = UPLOAD_DIR;
        $this->maxFileSize = 64 * 1024 * 1024; // 64 MB
        
        // الأنواع المسموحة
        $this->allowedTypes = [
            'images' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'],
            'documents' => ['pdf', 'doc', 'docx', 'txt', 'rtf', 'odt', 'xls', 'xlsx', 'ppt', 'pptx'],
            'audio' => ['mp3', 'wav', 'ogg', 'm4a', 'aac', 'flac'],
            'video' => ['mp4', 'avi', 'mov', 'wmv', 'flv', 'webm', 'mkv'],
            'archives' => ['zip', 'rar', '7z', 'tar', 'gz'],
            'other' => ['csv', 'json', 'xml', 'log']
        ];
        
        // إنشاء المجلدات إذا لم تكن موجودة
        $this->createDirectories();
    }
    
    /**
     * معالجة الطلبات
     */
    public function handleRequest() {
        // تعيين headers الاستجابة
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-cache, must-revalidate');
        
        try {
            // فحص طريقة الطلب
            $method = $_SERVER['REQUEST_METHOD'];
            $action = $_GET['action'] ?? '';
            
            // تسجيل الطلب
            $this->logRequest($action, $method);
            
            // التحقق من تسجيل الدخول للعمليات المحمية
            if (!in_array($action, ['download', 'view']) && !$this->auth->isLoggedIn()) {
                return $this->errorResponse('غير مسموح - يجب تسجيل الدخول أولاً', 401);
            }
            
            // توجيه العمليات
            switch ($action) {
                case 'upload':
                    return $this->handleUpload();
                    
                case 'download':
                    return $this->handleDownload();
                    
                case 'view':
                    return $this->handleView();
                    
                case 'delete':
                    return $this->handleDelete();
                    
                case 'list':
                    return $this->handleList();
                    
                case 'info':
                    return $this->handleInfo();
                    
                case 'thumbnail':
                    return $this->handleThumbnail();
                    
                case 'search':
                    return $this->handleSearch();
                    
                case 'move':
                    return $this->handleMove();
                    
                case 'copy':
                    return $this->handleCopy();
                    
                case 'rename':
                    return $this->handleRename();
                    
                default:
                    return $this->errorResponse('عملية غير مدعومة', 400);
            }
            
        } catch (Exception $e) {
            $this->logError('API Error: ' . $e->getMessage());
            return $this->errorResponse('حدث خطأ في الخادم', 500);
        }
    }
    
    /**
     * رفع الملفات
     */
    private function handleUpload() {
        try {
            // التحقق من الصلاحيات
            if (!$this->auth->checkPermission('upload_files', false)) {
                return $this->errorResponse('غير مسموح برفع الملفات', 403);
            }
            
            // التحقق من وجود ملفات
            if (empty($_FILES['files'])) {
                return $this->errorResponse('لم يتم تحديد ملفات للرفع', 400);
            }
            
            // معالجة الملفات (دعم الرفع المتعدد)
            $files = $this->normalizeFilesArray($_FILES['files']);
            $results = [];
            $successCount = 0;
            $errorCount = 0;
            
            foreach ($files as $file) {
                $result = $this->processUpload($file);
                $results[] = $result;
                
                if ($result['success']) {
                    $successCount++;
                } else {
                    $errorCount++;
                }
            }
            
            // تسجيل النشاط
            $userId = $this->auth->getUserId();
            logActivity($userId, 'file_upload', "رفع {$successCount} ملف بنجاح، {$errorCount} فشل");
            
            return $this->successResponse('تم رفع الملفات', [
                'uploaded' => $successCount,
                'failed' => $errorCount,
                'files' => $results
            ]);
            
        } catch (Exception $e) {
            $this->logError('Upload error: ' . $e->getMessage());
            return $this->errorResponse('فشل في رفع الملفات', 500);
        }
    }
    
    /**
     * معالجة رفع ملف واحد
     */
    private function processUpload($file) {
        try {
            // التحقق من الأخطاء
            if ($file['error'] !== UPLOAD_ERR_OK) {
                return [
                    'success' => false,
                    'filename' => $file['name'],
                    'error' => $this->getUploadErrorMessage($file['error'])
                ];
            }
            
            // التحقق من حجم الملف
            if ($file['size'] > $this->maxFileSize) {
                return [
                    'success' => false,
                    'filename' => $file['name'],
                    'error' => 'حجم الملف كبير جداً (الحد الأقصى: ' . formatFileSize($this->maxFileSize) . ')'
                ];
            }
            
            // التحقق من نوع الملف
            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $category = $this->getFileCategory($extension);
            
            if (!$category) {
                return [
                    'success' => false,
                    'filename' => $file['name'],
                    'error' => 'نوع الملف غير مدعوم'
                ];
            }
            
            // التحقق من المحتوى (Mime Type)
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            
            if (!$this->isValidMimeType($mimeType, $extension)) {
                return [
                    'success' => false,
                    'filename' => $file['name'],
                    'error' => 'نوع محتوى الملف غير متطابق مع الامتداد'
                ];
            }
            
            // إنشاء اسم ملف فريد
            $originalName = $file['name'];
            $safeFilename = $this->generateSafeFilename($originalName);
            $fullPath = $this->uploadDir . $category . '/' . $safeFilename;
            
            // التأكد من عدم وجود الملف
            $counter = 1;
            $baseName = pathinfo($safeFilename, PATHINFO_FILENAME);
            $extension = pathinfo($safeFilename, PATHINFO_EXTENSION);
            
            while (file_exists($fullPath)) {
                $safeFilename = $baseName . '_' . $counter . '.' . $extension;
                $fullPath = $this->uploadDir . $category . '/' . $safeFilename;
                $counter++;
            }
            
            // نقل الملف
            if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
                return [
                    'success' => false,
                    'filename' => $file['name'],
                    'error' => 'فشل في حفظ الملف'
                ];
            }
            
            // تعيين صلاحيات آمنة
            chmod($fullPath, 0644);
            
            // إنشاء thumbnail للصور
            $thumbnailPath = null;
            if ($category === 'images') {
                $thumbnailPath = $this->createThumbnail($fullPath, $safeFilename);
            }
            
            // حفظ معلومات الملف في قاعدة البيانات
            $fileId = $this->saveFileInfo([
                'original_name' => $originalName,
                'file_name' => $safeFilename,
                'file_path' => $category . '/' . $safeFilename,
                'file_size' => $file['size'],
                'file_type' => $extension,
                'mime_type' => $mimeType,
                'category' => $category,
                'thumbnail_path' => $thumbnailPath,
                'uploaded_by' => $this->auth->getUserId(),
                'uploaded_at' => date('Y-m-d H:i:s')
            ]);
            
            return [
                'success' => true,
                'filename' => $originalName,
                'file_id' => $fileId,
                'safe_filename' => $safeFilename,
                'size' => $file['size'],
                'formatted_size' => formatFileSize($file['size']),
                'category' => $category,
                'mime_type' => $mimeType,
                'download_url' => $this->getDownloadUrl($fileId),
                'view_url' => $this->getViewUrl($fileId),
                'thumbnail_url' => $thumbnailPath ? $this->getThumbnailUrl($fileId) : null
            ];
            
        } catch (Exception $e) {
            $this->logError('Process upload error: ' . $e->getMessage());
            return [
                'success' => false,
                'filename' => $file['name'] ?? 'unknown',
                'error' => 'خطأ في معالجة الملف'
            ];
        }
    }
    
    /**
     * تحميل الملفات
     */
    private function handleDownload() {
        try {
            $fileId = sanitizeInput($_GET['id'] ?? '', 'int');
            $token = sanitizeInput($_GET['token'] ?? '', 'string');
            
            if (empty($fileId)) {
                return $this->errorResponse('معرف الملف مطلوب', 400);
            }
            
            // جلب معلومات الملف
            $fileInfo = $this->getFileInfo($fileId);
            if (!$fileInfo) {
                return $this->errorResponse('الملف غير موجود', 404);
            }
            
            // التحقق من الصلاحيات أو الرمز المؤقت
            if (!$this->canAccessFile($fileInfo, $token)) {
                return $this->errorResponse('غير مسموح بتحميل هذا الملف', 403);
            }
            
            $filePath = $this->uploadDir . $fileInfo['file_path'];
            
            // التحقق من وجود الملف فعلياً
            if (!file_exists($filePath)) {
                return $this->errorResponse('الملف غير موجود على الخادم', 404);
            }
            
            // تسجيل التحميل
            $this->logFileAccess($fileId, 'download');
            
            // إعداد headers التحميل
            $this->setDownloadHeaders($fileInfo);
            
            // إرسال الملف
            readfile($filePath);
            exit;
            
        } catch (Exception $e) {
            $this->logError('Download error: ' . $e->getMessage());
            return $this->errorResponse('فشل في تحميل الملف', 500);
        }
    }
    
    /**
     * عرض الملفات (للمعاينة)
     */
    private function handleView() {
        try {
            $fileId = sanitizeInput($_GET['id'] ?? '', 'int');
            
            if (empty($fileId)) {
                return $this->errorResponse('معرف الملف مطلوب', 400);
            }
            
            $fileInfo = $this->getFileInfo($fileId);
            if (!$fileInfo) {
                return $this->errorResponse('الملف غير موجود', 404);
            }
            
            $filePath = $this->uploadDir . $fileInfo['file_path'];
            
            if (!file_exists($filePath)) {
                return $this->errorResponse('الملف غير موجود على الخادم', 404);
            }
            
            // تسجيل المعاينة
            $this->logFileAccess($fileId, 'view');
            
            // إعداد headers المعاينة
            $this->setViewHeaders($fileInfo);
            
            // إرسال الملف
            readfile($filePath);
            exit;
            
        } catch (Exception $e) {
            $this->logError('View error: ' . $e->getMessage());
            return $this->errorResponse('فشل في عرض الملف', 500);
        }
    }
    
    /**
     * حذف الملفات
     */
    private function handleDelete() {
        try {
            // التحقق من الصلاحيات
            if (!$this->auth->checkPermission('delete_files', false)) {
                return $this->errorResponse('غير مسموح بحذف الملفات', 403);
            }
            
            $fileId = sanitizeInput($_POST['id'] ?? $_GET['id'] ?? '', 'int');
            
            if (empty($fileId)) {
                return $this->errorResponse('معرف الملف مطلوب', 400);
            }
            
            $fileInfo = $this->getFileInfo($fileId);
            if (!$fileInfo) {
                return $this->errorResponse('الملف غير موجود', 404);
            }
            
            // التحقق من الملكية أو صلاحية المدير
            $currentUser = $this->auth->getCurrentUser();
            if ($currentUser['role'] !== 'admin' && $fileInfo['uploaded_by'] != $currentUser['id']) {
                return $this->errorResponse('غير مسموح بحذف هذا الملف', 403);
            }
            
            // حذف الملف الفعلي
            $filePath = $this->uploadDir . $fileInfo['file_path'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            
            // حذف thumbnail إن وجد
            if ($fileInfo['thumbnail_path']) {
                $thumbnailPath = $this->uploadDir . 'thumbnails/' . $fileInfo['thumbnail_path'];
                if (file_exists($thumbnailPath)) {
                    unlink($thumbnailPath);
                }
            }
            
            // حذف من قاعدة البيانات
            $this->db->update('files', 
                ['deleted_at' => date('Y-m-d H:i:s')],
                'id = ?',
                [$fileId]
            );
            
            // تسجيل النشاط
            logActivity($this->auth->getUserId(), 'file_delete', "حذف الملف: {$fileInfo['original_name']}");
            
            return $this->successResponse('تم حذف الملف بنجاح');
            
        } catch (Exception $e) {
            $this->logError('Delete error: ' . $e->getMessage());
            return $this->errorResponse('فشل في حذف الملف', 500);
        }
    }
    
    /**
     * عرض قائمة الملفات
     */
    private function handleList() {
        try {
            // معاملات البحث والفلترة
            $page = max(1, (int)($_GET['page'] ?? 1));
            $limit = min(100, max(10, (int)($_GET['limit'] ?? 20)));
            $offset = ($page - 1) * $limit;
            
            $category = sanitizeInput($_GET['category'] ?? '', 'string');
            $search = sanitizeInput($_GET['search'] ?? '', 'string');
            $sortBy = sanitizeInput($_GET['sort'] ?? 'uploaded_at', 'string');
            $sortOrder = strtoupper(sanitizeInput($_GET['order'] ?? 'DESC', 'string'));
            
            // بناء الاستعلام
            $whereConditions = ['deleted_at IS NULL'];
            $params = [];
            
            if ($category && $category !== 'all') {
                $whereConditions[] = 'category = ?';
                $params[] = $category;
            }
            
            if (!empty($search)) {
                $whereConditions[] = '(original_name LIKE ? OR file_name LIKE ?)';
                $searchTerm = "%$search%";
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            // التحقق من صحة الترتيب
            $allowedSorts = ['original_name', 'file_size', 'uploaded_at', 'file_type'];
            $sortBy = in_array($sortBy, $allowedSorts) ? $sortBy : 'uploaded_at';
            $sortOrder = in_array($sortOrder, ['ASC', 'DESC']) ? $sortOrder : 'DESC';
            
            $whereClause = implode(' AND ', $whereConditions);
            
            // الحصول على إجمالي العدد
            $totalCount = $this->db->count('files', $whereClause, $params);
            
            // جلب الملفات
            $query = "SELECT f.*, u.name as uploader_name 
                      FROM files f 
                      LEFT JOIN users u ON f.uploaded_by = u.id 
                      WHERE $whereClause 
                      ORDER BY $sortBy $sortOrder 
                      LIMIT $limit OFFSET $offset";
                      
            $files = $this->db->select($query, $params);
            
            // تنسيق البيانات
            $formattedFiles = [];
            foreach ($files as $file) {
                $formattedFiles[] = $this->formatFileData($file);
            }
            
            return $this->successResponse('تم جلب قائمة الملفات', [
                'files' => $formattedFiles,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $totalCount,
                    'pages' => ceil($totalCount / $limit)
                ],
                'filters' => [
                    'category' => $category,
                    'search' => $search,
                    'sort' => $sortBy,
                    'order' => $sortOrder
                ]
            ]);
            
        } catch (Exception $e) {
            $this->logError('List error: ' . $e->getMessage());
            return $this->errorResponse('فشل في جلب قائمة الملفات', 500);
        }
    }
    
    /**
     * الحصول على معلومات ملف
     */
    private function handleInfo() {
        try {
            $fileId = sanitizeInput($_GET['id'] ?? '', 'int');
            
            if (empty($fileId)) {
                return $this->errorResponse('معرف الملف مطلوب', 400);
            }
            
            $fileInfo = $this->getFileInfo($fileId);
            if (!$fileInfo) {
                return $this->errorResponse('الملف غير موجود', 404);
            }
            
            // إضافة إحصائيات الوصول
            $stats = $this->getFileStats($fileId);
            $fileInfo['stats'] = $stats;
            
            return $this->successResponse('معلومات الملف', $this->formatFileData($fileInfo));
            
        } catch (Exception $e) {
            $this->logError('Info error: ' . $e->getMessage());
            return $this->errorResponse('فشل في جلب معلومات الملف', 500);
        }
    }
    
    /**
     * إنشاء المجلدات المطلوبة
     */
    private function createDirectories() {
        $directories = [
            $this->uploadDir,
            $this->uploadDir . 'images/',
            $this->uploadDir . 'documents/',
            $this->uploadDir . 'audio/',
            $this->uploadDir . 'video/',
            $this->uploadDir . 'thumbnails/',
            $this->uploadDir . 'temp/'
        ];
        
        foreach ($directories as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
                
                // إنشاء ملف .htaccess للحماية
                $htaccessContent = "Options -Indexes\n";
                $htaccessContent .= "Order deny,allow\n";
                $htaccessContent .= "Allow from all\n";
                $htaccessContent .= "<Files ~ \"\\.(php|php3|php4|php5|phtml|pl|py|jsp|asp|sh|cgi)$\">\n";
                $htaccessContent .= "    Order allow,deny\n";
                $htaccessContent .= "    Deny from all\n";
                $htaccessContent .= "</Files>\n";
                
                file_put_contents($dir . '.htaccess', $htaccessContent);
            }
        }
    }
    
    /**
     * تحديد فئة الملف حسب الامتداد
     */
    private function getFileCategory($extension) {
        foreach ($this->allowedTypes as $category => $types) {
            if (in_array($extension, $types)) {
                return $category;
            }
        }
        return null;
    }
    
    /**
     * التحقق من صحة نوع MIME
     */
    private function isValidMimeType($mimeType, $extension) {
        $validMimes = [
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'gif' => ['image/gif'],
            'pdf' => ['application/pdf'],
            'doc' => ['application/msword'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'mp3' => ['audio/mpeg'],
            'mp4' => ['video/mp4'],
            'zip' => ['application/zip']
        ];
        
        if (isset($validMimes[$extension])) {
            return in_array($mimeType, $validMimes[$extension]);
        }
        
        return true; // السماح للأنواع غير المحددة
    }
    
    /**
     * إنشاء اسم ملف آمن
     */
    private function generateSafeFilename($originalName) {
        $pathInfo = pathinfo($originalName);
        $name = $pathInfo['filename'];
        $extension = $pathInfo['extension'] ?? '';
        
        // تنظيف اسم الملف
        $name = preg_replace('/[^a-zA-Z0-9\-_\.]/', '_', $name);
        $name = preg_replace('/_+/', '_', $name);
        $name = trim($name, '_');
        
        // إضافة timestamp للتأكد من التفرد
        $name = $name . '_' . time() . '_' . mt_rand(1000, 9999);
        
        return $name . ($extension ? '.' . $extension : '');
    }
    
    /**
     * إنشاء thumbnail للصور
     */
    private function createThumbnail($imagePath, $filename) {
        try {
            $thumbDir = $this->uploadDir . 'thumbnails/';
            $thumbPath = $thumbDir . 'thumb_' . $filename;
            
            // أبعاد thumbnail
            $thumbWidth = 150;
            $thumbHeight = 150;
            
            // معلومات الصورة الأصلية
            list($width, $height, $type) = getimagesize($imagePath);
            
            // إنشاء الصورة الأصلية
            switch ($type) {
                case IMAGETYPE_JPEG:
                    $source = imagecreatefromjpeg($imagePath);
                    break;
                case IMAGETYPE_PNG:
                    $source = imagecreatefrompng($imagePath);
                    break;
                case IMAGETYPE_GIF:
                    $source = imagecreatefromgif($imagePath);
                    break;
                default:
                    return null;
            }
            
            // حساب الأبعاد الجديدة مع الحفاظ على النسبة
            $ratio = min($thumbWidth / $width, $thumbHeight / $height);
            $newWidth = $width * $ratio;
            $newHeight = $height * $ratio;
            
            // إنشاء thumbnail
            $thumb = imagecreatetruecolor($thumbWidth, $thumbHeight);
            
            // خلفية شفافة للـ PNG
            if ($type == IMAGETYPE_PNG) {
                imagealphablending($thumb, false);
                imagesavealpha($thumb, true);
                $transparent = imagecolorallocatealpha($thumb, 255, 255, 255, 127);
                imagefill($thumb, 0, 0, $transparent);
            } else {
                $white = imagecolorallocate($thumb, 255, 255, 255);
                imagefill($thumb, 0, 0, $white);
            }
            
            // نسخ الصورة المصغرة
            $x = ($thumbWidth - $newWidth) / 2;
            $y = ($thumbHeight - $newHeight) / 2;
            
            imagecopyresampled($thumb, $source, $x, $y, 0, 0, $newWidth, $newHeight, $width, $height);
            
            // حفظ thumbnail
            imagejpeg($thumb, $thumbPath, 85);
            
            // تنظيف الذاكرة
            imagedestroy($source);
            imagedestroy($thumb);
            
            return 'thumb_' . $filename;
            
        } catch (Exception $e) {
            $this->logError('Thumbnail creation error: ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * حفظ معلومات الملف في قاعدة البيانات
     */
    private function saveFileInfo($data) {
        return $this->db->insert('files', $data);
    }
    
    /**
     * جلب معلومات الملف
     */
    private function getFileInfo($fileId) {
        return $this->db->selectOne(
            "SELECT f.*, u.name as uploader_name 
             FROM files f 
             LEFT JOIN users u ON f.uploaded_by = u.id 
             WHERE f.id = ? AND f.deleted_at IS NULL",
            [$fileId]
        );
    }
    
    /**
     * تنسيق بيانات الملف للإرسال
     */
    private function formatFileData($file) {
        return [
            'id' => $file['id'],
            'original_name' => $file['original_name'],
            'file_name' => $file['file_name'],
            'file_size' => $file['file_size'],
            'formatted_size' => formatFileSize($file['file_size']),
            'file_type' => $file['file_type'],
            'mime_type' => $file['mime_type'],
            'category' => $file['category'],
            'uploaded_by' => $file['uploaded_by'],
            'uploader_name' => $file['uploader_name'] ?? 'غير معروف',
            'uploaded_at' => $file['uploaded_at'],
            'uploaded_ago' => timeAgo($file['uploaded_at']),
            'download_url' => $this->getDownloadUrl($file['id']),
            'view_url' => $this->getViewUrl($file['id']),
            'thumbnail_url' => $file['thumbnail_path'] ? $this->getThumbnailUrl($file['id']) : null,
            'stats' => $file['stats'] ?? null
        ];
    }
    
    /**
     * تطبيع مصفوفة الملفات لدعم الرفع المتعدد
     */
    private function normalizeFilesArray($files) {
        $normalized = [];
        
        if (is_array($files['name'])) {
            $count = count($files['name']);
            for ($i = 0; $i < $count; $i++) {
                $normalized[] = [
                    'name' => $files['name'][$i],
                    'type' => $files['type'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error' => $files['error'][$i],
                    'size' => $files['size'][$i]
                ];
            }
        } else {
            $normalized[] = $files;
        }
        
        return $normalized;
    }
    
    /**
     * رسائل أخطاء الرفع
     */
    private function getUploadErrorMessage($errorCode) {
        $errors = [
            UPLOAD_ERR_INI_SIZE => 'الملف كبير جداً (php.ini)',
            UPLOAD_ERR_FORM_SIZE => 'الملف كبير جداً (form)',
            UPLOAD_ERR_PARTIAL => 'تم رفع الملف جزئياً فقط',
            UPLOAD_ERR_NO_FILE => 'لم يتم رفع أي ملف',
            UPLOAD_ERR_NO_TMP_DIR => 'مجلد مؤقت مفقود',
            UPLOAD_ERR_CANT_WRITE => 'فشل في كتابة الملف',
            UPLOAD_ERR_EXTENSION => 'امتداد PHP أوقف رفع الملف'
        ];
        
        return $errors[$errorCode] ?? 'خطأ غير معروف في رفع الملف';
    }
    
    /**
     * روابط الملفات
     */
    private function getDownloadUrl($fileId) {
        return APP_URL . '/api/files.php?action=download&id=' . $fileId;
    }
    
    private function getViewUrl($fileId) {
        return APP_URL . '/api/files.php?action=view&id=' . $fileId;
    }
    
    private function getThumbnailUrl($fileId) {
        return APP_URL . '/api/files.php?action=thumbnail&id=' . $fileId;
    }
    
    /**
     * التحقق من إمكانية الوصول للملف
     */
    private function canAccessFile($fileInfo, $token = null) {
        // الملفات العامة
        if ($fileInfo['is_public'] ?? false) {
            return true;
        }
        
        // التحقق من تسجيل الدخول
        if (!$this->auth->isLoggedIn()) {
            // التحقق من الرمز المؤقت
            return $this->validateAccessToken($token, $fileInfo['id']);
        }
        
        $currentUser = $this->auth->getCurrentUser();
        
        // المدير يمكنه الوصول لجميع الملفات
        if ($currentUser['role'] === 'admin') {
            return true;
        }
        
        // المالك يمكنه الوصول
        if ($fileInfo['uploaded_by'] == $currentUser['id']) {
            return true;
        }
        
        // التحقق من الصلاحيات
        return $this->auth->checkPermission('access_all_files', false);
    }
    
    /**
     * تعيين headers التحميل
     */
    private function setDownloadHeaders($fileInfo) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $fileInfo['original_name'] . '"');
        header('Content-Length: ' . $fileInfo['file_size']);
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
    }
    
    /**
     * تعيين headers المعاينة
     */
    private function setViewHeaders($fileInfo) {
        header('Content-Type: ' . $fileInfo['mime_type']);
        header('Content-Length: ' . $fileInfo['file_size']);
        header('Cache-Control: public, max-age=3600');
        header('Content-Disposition: inline; filename="' . $fileInfo['original_name'] . '"');
    }
    
    /**
     * تسجيل وصول الملف
     */
    private function logFileAccess($fileId, $action) {
        try {
            $this->db->insert('file_access_logs', [
                'file_id' => $fileId,
                'user_id' => $this->auth->getUserId(),
                'action' => $action,
                'ip_address' => getRealIP(),
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                'accessed_at' => date('Y-m-d H:i:s')
            ]);
        } catch (Exception $e) {
            // تجاهل أخطاء التسجيل
        }
    }
    
    /**
     * إحصائيات الملف
     */
    private function getFileStats($fileId) {
        try {
            $downloads = $this->db->count('file_access_logs', 'file_id = ? AND action = ?', [$fileId, 'download']);
            $views = $this->db->count('file_access_logs', 'file_id = ? AND action = ?', [$fileId, 'view']);
            
            return [
                'downloads' => $downloads,
                'views' => $views,
                'total_access' => $downloads + $views
            ];
        } catch (Exception $e) {
            return ['downloads' => 0, 'views' => 0, 'total_access' => 0];
        }
    }
    
    /**
     * تسجيل الطلب
     */
    private function logRequest($action, $method) {
        $ip = getRealIP();
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        logMessage("Files API: {$method} {$action} from {$ip}", 'INFO', 'api');
    }
    
    /**
     * تسجيل الأخطاء
     */
    private function logError($message) {
        logError($message, 'files_api.log');
    }
    
    /**
     * حساب وقت التنفيذ
     */
    private function getExecutionTime() {
        return round((microtime(true) - $this->startTime) * 1000, 2);
    }
    
    /**
     * استجابة النجاح
     */
    private function successResponse($message, $data = null) {
        $response = [
            'success' => true,
            'message' => $message,
            'timestamp' => date('Y-m-d H:i:s'),
            'execution_time' => $this->getExecutionTime() . ' ms'
        ];
        
        if ($data !== null) {
            $response['data'] = $data;
        }
        
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
    
    /**
     * استجابة الخطأ
     */
    private function errorResponse($message, $code = 400) {
        http_response_code($code);
        
        $response = [
            'success' => false,
            'error' => [
                'message' => $message,
                'code' => $code
            ],
            'timestamp' => date('Y-m-d H:i:s'),
            'execution_time' => $this->getExecutionTime() . ' ms'
        ];
        
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}

// تشغيل API
$api = new FilesAPI();
$api->handleRequest();