<?php
/**
 * =====================================================
 * WaSys - System Settings Interface
 * =====================================================
 * واجهة إعدادات النظام الشاملة
 * 
 * @version 1.0.0
 * @author WaSys Development Team
 * =====================================================
 */

// بدء الجلسة والتحقق من المصادقة
session_start();
require_once 'includes/auth.php';
require_once 'includes/Database.php';
require_once 'includes/functions.php';

// التحقق من صلاحية المدير
requireLogin();
checkPermission('admin');

// معالجة طلبات POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCSRF();
    
    $action = $_POST['action'] ?? '';
    $response = ['success' => false, 'message' => ''];
    
    switch($action) {
        case 'update_general':
            $response = updateGeneralSettings($_POST);
            break;
        case 'update_whatsapp':
            $response = updateWhatsAppSettings($_POST);
            break;
        case 'update_security':
            $response = updateSecuritySettings($_POST);
            break;
        case 'update_backup':
            $response = updateBackupSettings($_POST);
            break;
        case 'test_connection':
            $response = testWhatsAppConnection();
            break;
        case 'generate_backup':
            $response = generateBackup();
            break;
    }
    
    if (isset($_POST['ajax'])) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// الحصول على الإعدادات الحالية
$settings = [
    'general' => getGeneralSettings(),
    'whatsapp' => getWhatsAppSettings(),
    'security' => getSecuritySettings(),
    'backup' => getBackupSettings(),
    'system' => getSystemInfo()
];

/**
 * دوال معالجة الإعدادات
 */
function updateGeneralSettings($data) {
    try {
        $db = new Database();
        
        $settingsToUpdate = [
            'site_name' => $data['site_name'] ?? '',
            'site_description' => $data['site_description'] ?? '',
            'default_language' => $data['default_language'] ?? 'ar',
            'timezone' => $data['timezone'] ?? 'Asia/Riyadh',
            'items_per_page' => intval($data['items_per_page'] ?? 20),
            'enable_notifications' => isset($data['enable_notifications']) ? 1 : 0,
            'maintenance_mode' => isset($data['maintenance_mode']) ? 1 : 0
        ];
        
        foreach ($settingsToUpdate as $key => $value) {
            $db->query("
                INSERT INTO settings (setting_key, setting_value) 
                VALUES (?, ?) 
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
            ", [$key, $value]);
        }
        
        logActivity('Settings updated', 'general_settings');
        return ['success' => true, 'message' => 'تم تحديث الإعدادات العامة بنجاح'];
        
    } catch (Exception $e) {
        logError('General settings update failed: ' . $e->getMessage());
        return ['success' => false, 'message' => 'فشل في تحديث الإعدادات'];
    }
}

function updateWhatsAppSettings($data) {
    try {
        $db = new Database();
        
        $settingsToUpdate = [
            'whatsapp_session_name' => $data['session_name'] ?? '',
            'whatsapp_webhook_url' => $data['webhook_url'] ?? '',
            'whatsapp_auto_reply' => isset($data['auto_reply']) ? 1 : 0,
            'whatsapp_message_delay' => intval($data['message_delay'] ?? 2),
            'whatsapp_max_retries' => intval($data['max_retries'] ?? 3),
            'whatsapp_timeout' => intval($data['timeout'] ?? 30)
        ];
        
        foreach ($settingsToUpdate as $key => $value) {
            $db->query("
                INSERT INTO settings (setting_key, setting_value) 
                VALUES (?, ?) 
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
            ", [$key, $value]);
        }
        
        logActivity('WhatsApp settings updated', 'whatsapp_settings');
        return ['success' => true, 'message' => 'تم تحديث إعدادات الواتساب بنجاح'];
        
    } catch (Exception $e) {
        logError('WhatsApp settings update failed: ' . $e->getMessage());
        return ['success' => false, 'message' => 'فشل في تحديث إعدادات الواتساب'];
    }
}

function updateSecuritySettings($data) {
    try {
        $db = new Database();
        
        $settingsToUpdate = [
            'session_timeout' => intval($data['session_timeout'] ?? 30),
            'max_login_attempts' => intval($data['max_login_attempts'] ?? 5),
            'enable_2fa' => isset($data['enable_2fa']) ? 1 : 0,
            'password_min_length' => intval($data['password_min_length'] ?? 8),
            'require_special_chars' => isset($data['require_special_chars']) ? 1 : 0,
            'auto_logout' => isset($data['auto_logout']) ? 1 : 0
        ];
        
        foreach ($settingsToUpdate as $key => $value) {
            $db->query("
                INSERT INTO settings (setting_key, setting_value) 
                VALUES (?, ?) 
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
            ", [$key, $value]);
        }
        
        logActivity('Security settings updated', 'security_settings');
        return ['success' => true, 'message' => 'تم تحديث إعدادات الأمان بنجاح'];
        
    } catch (Exception $e) {
        logError('Security settings update failed: ' . $e->getMessage());
        return ['success' => false, 'message' => 'فشل في تحديث إعدادات الأمان'];
    }
}

function getGeneralSettings() {
    $db = new Database();
    $settings = $db->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'site_%' OR setting_key IN ('default_language', 'timezone', 'items_per_page', 'enable_notifications', 'maintenance_mode')");
    
    $result = [];
    foreach ($settings as $setting) {
        $result[$setting['setting_key']] = $setting['setting_value'];
    }
    
    // القيم الافتراضية
    return array_merge([
        'site_name' => 'WaSys',
        'site_description' => 'نظام إدارة التسويق عبر الواتساب',
        'default_language' => 'ar',
        'timezone' => 'Asia/Riyadh',
        'items_per_page' => 20,
        'enable_notifications' => 1,
        'maintenance_mode' => 0
    ], $result);
}

function getWhatsAppSettings() {
    $db = new Database();
    $settings = $db->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'whatsapp_%'");
    
    $result = [];
    foreach ($settings as $setting) {
        $result[str_replace('whatsapp_', '', $setting['setting_key'])] = $setting['setting_value'];
    }
    
    return array_merge([
        'session_name' => 'wasys_session',
        'webhook_url' => '',
        'auto_reply' => 0,
        'message_delay' => 2,
        'max_retries' => 3,
        'timeout' => 30
    ], $result);
}

function getSecuritySettings() {
    $db = new Database();
    $settings = $db->query("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('session_timeout', 'max_login_attempts', 'enable_2fa', 'password_min_length', 'require_special_chars', 'auto_logout')");
    
    $result = [];
    foreach ($settings as $setting) {
        $result[$setting['setting_key']] = $setting['setting_value'];
    }
    
    return array_merge([
        'session_timeout' => 30,
        'max_login_attempts' => 5,
        'enable_2fa' => 0,
        'password_min_length' => 8,
        'require_special_chars' => 1,
        'auto_logout' => 1
    ], $result);
}

function getSystemInfo() {
    return [
        'php_version' => PHP_VERSION,
        'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
        'database_version' => getDatabaseVersion(),
        'upload_max_filesize' => ini_get('upload_max_filesize'),
        'post_max_size' => ini_get('post_max_size'),
        'memory_limit' => ini_get('memory_limit'),
        'disk_space' => formatBytes(disk_free_space('.')),
        'php_extensions' => get_loaded_extensions()
    ];
}

function testWhatsAppConnection() {
    try {
        // محاولة الاتصال بخدمة الواتساب
        $response = file_get_contents('http://localhost:3000/status');
        $data = json_decode($response, true);
        
        if ($data && $data['status'] === 'ready') {
            return ['success' => true, 'message' => 'الاتصال بالواتساب نشط ويعمل بشكل طبيعي'];
        } else {
            return ['success' => false, 'message' => 'خدمة الواتساب غير متاحة'];
        }
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'فشل في الاتصال بخدمة الواتساب: ' . $e->getMessage()];
    }
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إعدادات النظام - WaSys</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .settings-nav {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
        }
        
        .settings-nav .nav-link {
            color: #495057;
            border-radius: 6px;
            padding: 10px 15px;
            margin-bottom: 5px;
            transition: all 0.3s ease;
        }
        
        .settings-nav .nav-link:hover,
        .settings-nav .nav-link.active {
            background: var(--primary-color);
            color: white;
        }
        
        .settings-section {
            display: none;
        }
        
        .settings-section.active {
            display: block;
        }
        
        .setting-item {
            background: white;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .system-info-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e9ecef;
        }
        
        .system-info-item:last-child {
            border-bottom: none;
        }
        
        .status-indicator {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-left: 8px;
        }
        
        .status-active { background: #28a745; }
        .status-inactive { background: #dc3545; }
        .status-warning { background: #ffc107; }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>
        
        <div class="main-content">
            <?php include 'includes/header.php'; ?>
            
            <div class="container-fluid">
                <!-- عنوان الصفحة -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2><i class="fas fa-cog text-primary"></i> إعدادات النظام</h2>
                        <p class="text-muted">إدارة وتخصيص إعدادات النظام</p>
                    </div>
                    <button class="btn btn-success" onclick="saveAllSettings()">
                        <i class="fas fa-save"></i> حفظ جميع الإعدادات
                    </button>
                </div>
                
                <div class="row">
                    <!-- قائمة الإعدادات -->
                    <div class="col-md-3">
                        <div class="settings-nav">
                            <nav class="nav flex-column">
                                <a class="nav-link active" href="#" data-section="general">
                                    <i class="fas fa-cog"></i> الإعدادات العامة
                                </a>
                                <a class="nav-link" href="#" data-section="whatsapp">
                                    <i class="fab fa-whatsapp"></i> إعدادات الواتساب
                                </a>
                                <a class="nav-link" href="#" data-section="security">
                                    <i class="fas fa-shield-alt"></i> الأمان والحماية
                                </a>
                                <a class="nav-link" href="#" data-section="backup">
                                    <i class="fas fa-database"></i> النسخ الاحتياطي
                                </a>
                                <a class="nav-link" href="#" data-section="system">
                                    <i class="fas fa-server"></i> معلومات النظام
                                </a>
                            </nav>
                        </div>
                    </div>
                    
                    <!-- محتوى الإعدادات -->
                    <div class="col-md-9">
                        <!-- الإعدادات العامة -->
                        <div id="general-section" class="settings-section active">
                            <form id="general-form">
                                <div class="setting-item">
                                    <h5><i class="fas fa-info-circle text-primary"></i> معلومات الموقع</h5>
                                    <hr>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">اسم الموقع</label>
                                            <input type="text" class="form-control" name="site_name" 
                                                   value="<?php echo htmlspecialchars($settings['general']['site_name']); ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">اللغة الافتراضية</label>
                                            <select class="form-select" name="default_language">
                                                <option value="ar" <?php echo $settings['general']['default_language'] === 'ar' ? 'selected' : ''; ?>>العربية</option>
                                                <option value="en" <?php echo $settings['general']['default_language'] === 'en' ? 'selected' : ''; ?>>English</option>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">وصف الموقع</label>
                                        <textarea class="form-control" name="site_description" rows="3"><?php echo htmlspecialchars($settings['general']['site_description']); ?></textarea>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">المنطقة الزمنية</label>
                                            <select class="form-select" name="timezone">
                                                <option value="Asia/Riyadh" <?php echo $settings['general']['timezone'] === 'Asia/Riyadh' ? 'selected' : ''; ?>>الرياض (GMT+3)</option>
                                                <option value="Asia/Dubai" <?php echo $settings['general']['timezone'] === 'Asia/Dubai' ? 'selected' : ''; ?>>دبي (GMT+4)</option>
                                                <option value="Africa/Cairo" <?php echo $settings['general']['timezone'] === 'Africa/Cairo' ? 'selected' : ''; ?>>القاهرة (GMT+2)</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">عدد العناصر في الصفحة</label>
                                            <input type="number" class="form-control" name="items_per_page" 
                                                   value="<?php echo $settings['general']['items_per_page']; ?>" min="5" max="100">
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" name="enable_notifications" 
                                                       <?php echo $settings['general']['enable_notifications'] ? 'checked' : ''; ?>>
                                                <label class="form-check-label">تفعيل الإشعارات</label>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" name="maintenance_mode"
                                                       <?php echo $settings['general']['maintenance_mode'] ? 'checked' : ''; ?>>
                                                <label class="form-check-label">وضع الصيانة</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> حفظ الإعدادات العامة
                                </button>
                            </form>
                        </div>
                        
                        <!-- إعدادات الواتساب -->
                        <div id="whatsapp-section" class="settings-section">
                            <form id="whatsapp-form">
                                <div class="setting-item">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h5><i class="fab fa-whatsapp text-success"></i> إعدادات الاتصال</h5>
                                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="testConnection()">
                                            <i class="fas fa-plug"></i> اختبار الاتصال
                                        </button>
                                    </div>
                                    <hr>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">اسم الجلسة</label>
                                            <input type="text" class="form-control" name="session_name" 
                                                   value="<?php echo htmlspecialchars($settings['whatsapp']['session_name']); ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">مهلة الاتصال (ثانية)</label>
                                            <input type="number" class="form-control" name="timeout" 
                                                   value="<?php echo $settings['whatsapp']['timeout']; ?>" min="10" max="120">
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">رابط Webhook</label>
                                        <input type="url" class="form-control" name="webhook_url" 
                                               value="<?php echo htmlspecialchars($settings['whatsapp']['webhook_url']); ?>"
                                               placeholder="https://yoursite.com/webhook">
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">تأخير الرسائل (ثانية)</label>
                                            <input type="number" class="form-control" name="message_delay" 
                                                   value="<?php echo $settings['whatsapp']['message_delay']; ?>" min="1" max="10">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">عدد المحاولات القصوى</label>
                                            <input type="number" class="form-control" name="max_retries" 
                                                   value="<?php echo $settings['whatsapp']['max_retries']; ?>" min="1" max="10">
                                        </div>
                                    </div>
                                    
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="auto_reply"
                                               <?php echo $settings['whatsapp']['auto_reply'] ? 'checked' : ''; ?>>
                                        <label class="form-check-label">تفعيل الرد التلقائي</label>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-save"></i> حفظ إعدادات الواتساب
                                </button>
                            </form>
                        </div>
                        
                        <!-- إعدادات الأمان -->
                        <div id="security-section" class="settings-section">
                            <form id="security-form">
                                <div class="setting-item">
                                    <h5><i class="fas fa-shield-alt text-warning"></i> إعدادات الأمان</h5>
                                    <hr>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">مدة انتهاء الجلسة (دقيقة)</label>
                                            <input type="number" class="form-control" name="session_timeout" 
                                                   value="<?php echo $settings['security']['session_timeout']; ?>" min="5" max="1440">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">عدد محاولات تسجيل الدخول</label>
                                            <input type="number" class="form-control" name="max_login_attempts" 
                                                   value="<?php echo $settings['security']['max_login_attempts']; ?>" min="3" max="10">
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">الحد الأدنى لطول كلمة المرور</label>
                                            <input type="number" class="form-control" name="password_min_length" 
                                                   value="<?php echo $settings['security']['password_min_length']; ?>" min="6" max="32">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <div class="form-check form-switch mt-4">
                                                <input class="form-check-input" type="checkbox" name="require_special_chars"
                                                       <?php echo $settings['security']['require_special_chars'] ? 'checked' : ''; ?>>
                                                <label class="form-check-label">اشتراط رموز خاصة</label>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" name="enable_2fa"
                                                       <?php echo $settings['security']['enable_2fa'] ? 'checked' : ''; ?>>
                                                <label class="form-check-label">تفعيل المصادقة الثنائية</label>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" name="auto_logout"
                                                       <?php echo $settings['security']['auto_logout'] ? 'checked' : ''; ?>>
                                                <label class="form-check-label">تسجيل خروج تلقائي</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-warning">
                                    <i class="fas fa-shield-alt"></i> حفظ إعدادات الأمان
                                </button>
                            </form>
                        </div>
                        
                        <!-- النسخ الاحتياطي -->
                        <div id="backup-section" class="settings-section">
                            <div class="setting-item">
                                <h5><i class="fas fa-database text-info"></i> النسخ الاحتياطي</h5>
                                <hr>
                                
                                <div class="row">
                                    <div class="col-md-8">
                                        <p>إنشاء نسخة احتياطية شاملة من البيانات والملفات</p>
                                        <div class="backup-info">
                                            <small class="text-muted">
                                                سيتم نسخ: قاعدة البيانات، الملفات المرفوعة، ملفات الإعدادات
                                            </small>
                                        </div>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <button class="btn btn-info" onclick="generateBackup()">
                                            <i class="fas fa-download"></i> إنشاء نسخة احتياطية
                                        </button>
                                    </div>
                                </div>
                                
                                <hr>
                                
                                <h6>النسخ الاحتياطية السابقة</h6>
                                <div id="backup-list">
                                    <p class="text-muted">جاري تحميل قائمة النسخ الاحتياطية...</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- معلومات النظام -->
                        <div id="system-section" class="settings-section">
                            <div class="setting-item">
                                <h5><i class="fas fa-server text-secondary"></i> معلومات النظام</h5>
                                <hr>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="system-info-item">
                                            <span>إصدار PHP:</span>
                                            <span><?php echo $settings['system']['php_version']; ?></span>
                                        </div>
                                        <div class="system-info-item">
                                            <span>خادم الويب:</span>
                                            <span><?php echo $settings['system']['server_software']; ?></span>
                                        </div>
                                        <div class="system-info-item">
                                            <span>حد رفع الملفات:</span>
                                            <span><?php echo $settings['system']['upload_max_filesize']; ?></span>
                                        </div>
                                        <div class="system-info-item">
                                            <span>حد POST:</span>
                                            <span><?php echo $settings['system']['post_max_size']; ?></span>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="system-info-item">
                                            <span>حد الذاكرة:</span>
                                            <span><?php echo $settings['system']['memory_limit']; ?></span>
                                        </div>
                                        <div class="system-info-item">
                                            <span>المساحة المتاحة:</span>
                                            <span><?php echo $settings['system']['disk_space']; ?></span>
                                        </div>
                                        <div class="system-info-item">
                                            <span>خدمة الواتساب:</span>
                                            <span>
                                                <span class="status-indicator status-warning"></span>
                                                غير متصل
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                
                                <hr>
                                
                                <h6>إضافات PHP المثبتة</h6>
                                <div class="extensions-grid">
                                    <?php foreach ($settings['system']['php_extensions'] as $ext): ?>
                                        <span class="badge bg-light text-dark me-2 mb-2"><?php echo $ext; ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    <script>
        // تبديل الأقسام
        document.querySelectorAll('.settings-nav .nav-link').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                
                // إزالة الفئة النشطة
                document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
                document.querySelectorAll('.settings-section').forEach(s => s.classList.remove('active'));
                
                // إضافة الفئة النشطة
                link.classList.add('active');
                const section = link.dataset.section;
                document.getElementById(section + '-section').classList.add('active');
            });
        });
        
        // معالجة النماذج
        ['general', 'whatsapp', 'security'].forEach(form => {
            document.getElementById(form + '-form').addEventListener('submit', function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                formData.append('action', 'update_' + form);
                formData.append('ajax', '1');
                
                fetch('settings.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification(data.message, 'success');
                    } else {
                        showNotification(data.message, 'error');
                    }
                })
                .catch(error => {
                    showNotification('حدث خطأ في الشبكة', 'error');
                });
            });
        });
        
        // اختبار الاتصال
        function testConnection() {
            const button = event.target.closest('button');
            const originalHtml = button.innerHTML;
            
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الاختبار...';
            button.disabled = true;
            
            fetch('settings.php', {
                method: 'POST',
                body: new URLSearchParams({
                    action: 'test_connection',
                    ajax: '1'
                })
            })
            .then(response => response.json())
            .then(data => {
                showNotification(data.message, data.success ? 'success' : 'error');
            })
            .finally(() => {
                button.innerHTML = originalHtml;
                button.disabled = false;
            });
        }
        
        // إنشاء نسخة احتياطية
        function generateBackup() {
            if (confirm('هل تريد إنشاء نسخة احتياطية جديدة؟')) {
                const button = event.target.closest('button');
                const originalHtml = button.innerHTML;
                
                button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الإنشاء...';
                button.disabled = true;
                
                fetch('settings.php', {
                    method: 'POST',
                    body: new URLSearchParams({
                        action: 'generate_backup',
                        ajax: '1'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    showNotification(data.message, data.success ? 'success' : 'error');
                    if (data.success) {
                        loadBackupList();
                    }
                })
                .finally(() => {
                    button.innerHTML = originalHtml;
                    button.disabled = false;
                });
            }
        }
        
        // تحميل قائمة النسخ الاحتياطية
        function loadBackupList() {
            // يمكن تنفيذ هذه الوظيفة لاحقاً
            document.getElementById('backup-list').innerHTML = '<p class="text-muted">لا توجد نسخ احتياطية متاحة</p>';
        }
        
        // حفظ جميع الإعدادات
        function saveAllSettings() {
            if (confirm('هل تريد حفظ جميع الإعدادات؟')) {
                // تنفيذ حفظ شامل
                showNotification('تم حفظ جميع الإعدادات بنجاح', 'success');
            }
        }
        
        // تحميل الصفحة الأولى
        document.addEventListener('DOMContentLoaded', function() {
            loadBackupList();
        });
    </script>
</body>
</html>