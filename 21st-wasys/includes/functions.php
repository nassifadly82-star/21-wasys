<?php
/**
 * WaSys Helper Functions
 * 
 * مجموعة شاملة من الدوال المساعدة للنظام
 * تحتوي على دوال الأمان، التسجيل، التحقق، والتنسيق
 * 
 * @package WaSys
 * @author WaSys Team
 * @version 1.0
 */

// منع الوصول المباشر
if (!defined('WASYS_SECURE')) {
    die('Direct access not allowed');
}

/**
 * ==========================================
 * دوال الأمان والحماية
 * ==========================================
 */

/**
 * الحصول على عنوان IP الحقيقي للمستخدم
 */
function getRealIP() {
    $ipKeys = [
        'HTTP_CF_CONNECTING_IP',     // Cloudflare
        'HTTP_X_REAL_IP',            // Nginx proxy
        'HTTP_X_FORWARDED_FOR',      // Load balancer/proxy
        'HTTP_CLIENT_IP',            // Proxy
        'HTTP_X_FORWARDED',          // Proxy
        'HTTP_X_CLUSTER_CLIENT_IP',  // Cluster
        'HTTP_FORWARDED_FOR',        // Proxy
        'HTTP_FORWARDED',            // Proxy
        'REMOTE_ADDR'                // Standard
    ];
    
    foreach ($ipKeys as $key) {
        if (isset($_SERVER[$key]) && !empty($_SERVER[$key])) {
            $ips = explode(',', $_SERVER[$key]);
            $ip = trim($ips[0]);
            
            // التحقق من صحة IP
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return $ip;
            }
        }
    }
    
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

/**
 * توليد رمز آمن
 */
function generateSecureToken($length = 32) {
    if (function_exists('random_bytes')) {
        try {
            return bin2hex(random_bytes($length / 2));
        } catch (Exception $e) {
            // Fallback
        }
    }
    
    if (function_exists('openssl_random_pseudo_bytes')) {
        $bytes = openssl_random_pseudo_bytes($length / 2, $strong);
        if ($strong) {
            return bin2hex($bytes);
        }
    }
    
    // Fallback للأنظمة القديمة
    $chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $token = '';
    for ($i = 0; $i < $length; $i++) {
        $token .= $chars[mt_rand(0, strlen($chars) - 1)];
    }
    return $token;
}

/**
 * إنشاء CSRF Token
 */
function generateCSRFToken() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $token = generateSecureToken(64);
    $_SESSION['csrf_token'] = $token;
    $_SESSION['csrf_time'] = time();
    
    return $token;
}

/**
 * التحقق من CSRF Token
 */
function validateCSRF($token, $maxAge = 3600) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (empty($_SESSION['csrf_token']) || empty($_SESSION['csrf_time'])) {
        return false;
    }
    
    // التحقق من انتهاء الصلاحية
    if ((time() - $_SESSION['csrf_time']) > $maxAge) {
        unset($_SESSION['csrf_token'], $_SESSION['csrf_time']);
        return false;
    }
    
    // التحقق من تطابق الرمز
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        return false;
    }
    
    return true;
}

/**
 * تنظيف المدخلات من المحتوى الضار
 */
function sanitizeInput($input, $type = 'string') {
    if (is_array($input)) {
        return array_map(function($item) use ($type) {
            return sanitizeInput($item, $type);
        }, $input);
    }
    
    // إزالة المسافات الزائدة
    $input = trim($input);
    
    switch ($type) {
        case 'email':
            return filter_var($input, FILTER_SANITIZE_EMAIL);
            
        case 'url':
            return filter_var($input, FILTER_SANITIZE_URL);
            
        case 'int':
            return filter_var($input, FILTER_SANITIZE_NUMBER_INT);
            
        case 'float':
            return filter_var($input, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
            
        case 'alpha':
            return preg_replace('/[^a-zA-Z\s]/', '', $input);
            
        case 'alphanumeric':
            return preg_replace('/[^a-zA-Z0-9\s]/', '', $input);
            
        case 'filename':
            return preg_replace('/[^a-zA-Z0-9._-]/', '', $input);
            
        case 'html':
            return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
            
        case 'sql':
            return addslashes($input);
            
        default: // string
            return htmlspecialchars(strip_tags($input), ENT_QUOTES, 'UTF-8');
    }
}

/**
 * التحقق من صحة كلمة المرور
 */
function validatePassword($password, $minLength = 8) {
    $errors = [];
    
    if (strlen($password) < $minLength) {
        $errors[] = "كلمة المرور يجب أن تكون {$minLength} أحرف على الأقل";
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "كلمة المرور يجب أن تحتوي على حرف كبير واحد على الأقل";
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "كلمة المرور يجب أن تحتوي على حرف صغير واحد على الأقل";
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "كلمة المرور يجب أن تحتوي على رقم واحد على الأقل";
    }
    
    if (!preg_match('/[^a-zA-Z0-9]/', $password)) {
        $errors[] = "كلمة المرور يجب أن تحتوي على رمز خاص واحد على الأقل";
    }
    
    return empty($errors) ? true : $errors;
}

/**
 * تشفير كلمة المرور
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_ARGON2ID, [
        'memory_cost' => 65536, // 64 MB
        'time_cost' => 4,       // 4 iterations
        'threads' => 3,         // 3 threads
    ]);
}

/**
 * التحقق من كلمة المرور
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * ==========================================
 * دوال التسجيل والإشعارات
 * ==========================================
 */

/**
 * تسجيل رسالة في ملف السجل
 */
function logMessage($message, $level = 'INFO', $category = 'general') {
    $logDir = defined('LOG_DIR') ? LOG_DIR : __DIR__ . '/../logs/';
    
    // إنشاء مجلد السجلات إذا لم يكن موجوداً
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $logFile = $logDir . $category . '_' . date('Y-m-d') . '.log';
    $timestamp = date('Y-m-d H:i:s');
    $ip = getRealIP();
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    
    $logEntry = "[{$timestamp}] [{$level}] [IP: {$ip}] {$message}" . PHP_EOL;
    $logEntry .= "[USER_AGENT] {$userAgent}" . PHP_EOL;
    
    // إضافة معلومات إضافية للأخطاء
    if ($level === 'ERROR') {
        $logEntry .= "[STACK_TRACE] " . debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5) . PHP_EOL;
    }
    
    $logEntry .= str_repeat('-', 80) . PHP_EOL;
    
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

/**
 * تسجيل خطأ
 */
function logError($message, $file = null) {
    $category = $file ? str_replace('.log', '', $file) : 'error';
    logMessage($message, 'ERROR', $category);
    
    // إرسال إشعار فوري للمطورين في البيئة الإنتاجية
    if (defined('ENVIRONMENT') && ENVIRONMENT === 'production') {
        // يمكن إضافة إرسال بريد إلكتروني أو webhook هنا
    }
}

/**
 * تسجيل نشاط المستخدم
 */
function logActivity($userId, $action, $details = '', $ip = null) {
    try {
        $db = Database::getInstance();
        
        $data = [
            'user_id' => $userId,
            'action' => $action,
            'details' => $details,
            'ip_address' => $ip ?: getRealIP(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $db->insert('user_activities', $data);
        
        // تسجيل في ملف السجل أيضاً
        logMessage("User {$userId} performed: {$action} - {$details}", 'INFO', 'activity');
        
    } catch (Exception $e) {
        logError('Failed to log user activity: ' . $e->getMessage());
    }
}

/**
 * ==========================================
 * دوال التحقق والتصديق
 * ==========================================
 */

/**
 * التحقق من صحة البريد الإلكتروني
 */
function validateEmail($email) {
    $email = filter_var($email, FILTER_SANITIZE_EMAIL);
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * التحقق من صحة رقم الهاتف
 */
function validatePhone($phone, $countryCode = null) {
    // إزالة الرموز غير الرقمية
    $phone = preg_replace('/[^0-9+]/', '', $phone);
    
    // التحقق من الحد الأدنى والأقصى للطول
    if (strlen($phone) < 10 || strlen($phone) > 15) {
        return false;
    }
    
    // التحقق من أنماط محددة حسب الدولة
    if ($countryCode) {
        switch ($countryCode) {
            case 'EG': // مصر
                return preg_match('/^(\+20|0020|20)?[1][0-9]{9}$/', $phone);
            case 'SA': // السعودية
                return preg_match('/^(\+966|00966|966)?[59][0-9]{8}$/', $phone);
            case 'AE': // الإمارات
                return preg_match('/^(\+971|00971|971)?[56789][0-9]{8}$/', $phone);
        }
    }
    
    // التحقق العام
    return preg_match('/^(\+|00)?[1-9][0-9]{9,14}$/', $phone);
}

/**
 * التحقق من صحة URL
 */
function validateURL($url) {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

/**
 * التحقق من صحة التاريخ
 */
function validateDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

/**
 * ==========================================
 * دوال التنسيق والعرض
 * ==========================================
 */

/**
 * تنسيق حجم الملف
 */
function formatFileSize($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
    
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    
    $bytes /= pow(1024, $pow);
    
    return round($bytes, $precision) . ' ' . $units[$pow];
}

/**
 * تنسيق الوقت منذ
 */
function timeAgo($datetime, $full = false) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    
    $weeks = floor($diff->d / 7);
    $diff->d -= $weeks * 7;
    
    $string = [
        'y' => 'سنة',
        'm' => 'شهر', 
        'w' => 'أسبوع',
        'd' => 'يوم',
        'h' => 'ساعة',
        'i' => 'دقيقة',
        's' => 'ثانية'
    ];
    
    $periods = [
        'y' => $diff->y,
        'm' => $diff->m,
        'w' => $weeks,
        'd' => $diff->d,
        'h' => $diff->h,
        'i' => $diff->i,
        's' => $diff->s
    ];
    
    if (!$full) {
        $periods = array_filter($periods);
    }
    
    $result = [];
    foreach ($periods as $k => $v) {
        if ($v) {
            $result[] = $v . ' ' . $string[$k] . ($v > 1 ? '' : '');
        }
    }
    
    if (empty($result)) {
        return 'الآن';
    }
    
    if (!$full) {
        $result = array_slice($result, 0, 1);
    }
    
    return 'منذ ' . implode(', ', $result);
}

/**
 * تنسيق الرقم
 */
function formatNumber($number, $decimals = 0, $arabicNumbers = false) {
    $formatted = number_format($number, $decimals, '.', ',');
    
    if ($arabicNumbers) {
        $western = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $formatted = str_replace($western, $arabic, $formatted);
    }
    
    return $formatted;
}

/**
 * تنسيق العملة
 */
function formatCurrency($amount, $currency = 'EGP', $arabicNumbers = false) {
    $symbols = [
        'USD' => '$',
        'EUR' => '€',
        'EGP' => 'ج.م',
        'SAR' => 'ر.س',
        'AED' => 'د.إ'
    ];
    
    $symbol = $symbols[$currency] ?? $currency;
    $formatted = formatNumber($amount, 2, $arabicNumbers);
    
    return $formatted . ' ' . $symbol;
}

/**
 * ==========================================
 * دوال المساعدة العامة
 * ==========================================
 */

/**
 * إنشاء كلمة مرور عشوائية
 */
function generateRandomPassword($length = 12) {
    $lowercase = 'abcdefghijklmnopqrstuvwxyz';
    $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $numbers = '0123456789';
    $symbols = '!@#$%^&*()_+-=[]{}|;:,.<>?';
    
    $password = '';
    $password .= $lowercase[random_int(0, strlen($lowercase) - 1)];
    $password .= $uppercase[random_int(0, strlen($uppercase) - 1)];
    $password .= $numbers[random_int(0, strlen($numbers) - 1)];
    $password .= $symbols[random_int(0, strlen($symbols) - 1)];
    
    $allChars = $lowercase . $uppercase . $numbers . $symbols;
    for ($i = 4; $i < $length; $i++) {
        $password .= $allChars[random_int(0, strlen($allChars) - 1)];
    }
    
    return str_shuffle($password);
}

/**
 * قطع النص مع الحفاظ على الكلمات
 */
function truncateText($text, $limit, $ellipsis = '...') {
    if (mb_strlen($text) <= $limit) {
        return $text;
    }
    
    $truncated = mb_substr($text, 0, $limit);
    $lastSpace = mb_strrpos($truncated, ' ');
    
    if ($lastSpace !== false) {
        $truncated = mb_substr($truncated, 0, $lastSpace);
    }
    
    return $truncated . $ellipsis;
}

/**
 * تحويل النص إلى رابط ودود
 */
function slugify($text) {
    // تحويل الأحرف العربية
    $arabic = ['ا', 'ب', 'ت', 'ث', 'ج', 'ح', 'خ', 'د', 'ذ', 'ر', 'ز', 'س', 'ش', 'ص', 'ض', 'ط', 'ظ', 'ع', 'غ', 'ف', 'ق', 'ك', 'ل', 'م', 'ن', 'ه', 'و', 'ي'];
    $latin = ['a', 'b', 't', 'th', 'j', 'h', 'kh', 'd', 'th', 'r', 'z', 's', 'sh', 's', 'd', 't', 'th', 'a', 'gh', 'f', 'q', 'k', 'l', 'm', 'n', 'h', 'w', 'y'];
    
    $text = str_replace($arabic, $latin, $text);
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9-]/', '-', $text);
    $text = preg_replace('/-+/', '-', $text);
    
    return trim($text, '-');
}

/**
 * إنشاء مصفوفة من نص مفصول بفواصل
 */
function explodeAndTrim($delimiter, $string) {
    return array_filter(array_map('trim', explode($delimiter, $string)));
}

/**
 * دمج المصفوفات مع إزالة التكرار
 */
function arrayMergeUnique(...$arrays) {
    return array_unique(array_merge(...$arrays));
}

/**
 * ==========================================
 * دوال الملفات والمجلدات
 * ==========================================
 */

/**
 * إنشاء مجلد بصلاحيات آمنة
 */
function createSecureDirectory($path, $permissions = 0755) {
    if (!is_dir($path)) {
        mkdir($path, $permissions, true);
        
        // إنشاء ملف index.php للحماية
        $indexContent = '<?php header("HTTP/1.0 403 Forbidden"); exit; ?>';
        file_put_contents($path . '/index.php', $indexContent);
        
        // إنشاء ملف .htaccess للحماية
        $htaccessContent = "Order deny,allow\nDeny from all";
        file_put_contents($path . '/.htaccess', $htaccessContent);
    }
}

/**
 * حذف مجلد بمحتوياته
 */
function deleteDirectory($dir) {
    if (!is_dir($dir)) {
        return false;
    }
    
    $files = array_diff(scandir($dir), ['.', '..']);
    
    foreach ($files as $file) {
        $path = $dir . '/' . $file;
        is_dir($path) ? deleteDirectory($path) : unlink($path);
    }
    
    return rmdir($dir);
}

/**
 * الحصول على امتداد الملف
 */
function getFileExtension($filename) {
    return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
}

/**
 * التحقق من نوع الملف المسموح
 */
function isAllowedFileType($filename, $allowedTypes = null) {
    $allowedTypes = $allowedTypes ?: [
        'jpg', 'jpeg', 'png', 'gif', 'webp',  // صور
        'pdf', 'doc', 'docx', 'txt', 'rtf',   // مستندات
        'mp3', 'wav', 'ogg', 'm4a',           // صوت
        'mp4', 'avi', 'mov', 'wmv'            // فيديو
    ];
    
    $extension = getFileExtension($filename);
    return in_array($extension, $allowedTypes);
}

/**
 * ==========================================
 * دوال الجلسة والكوكيز
 * ==========================================
 */

/**
 * بدء جلسة آمنة
 */
function startSecureSession() {
    if (session_status() === PHP_SESSION_NONE) {
        // إعدادات الأمان
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_secure', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_samesite', 'Strict');
        
        session_start();
        
        // التحقق من صحة الجلسة
        if (!isset($_SESSION['initiated'])) {
            session_regenerate_id(true);
            $_SESSION['initiated'] = true;
            $_SESSION['created'] = time();
            $_SESSION['last_activity'] = time();
        }
        
        // التحقق من انتهاء صلاحية الجلسة
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
            session_unset();
            session_destroy();
            session_start();
        }
        
        $_SESSION['last_activity'] = time();
    }
}

/**
 * تنظيف الجلسة
 */
function cleanupSession() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_unset();
        session_destroy();
        setcookie(session_name(), '', time() - 3600, '/');
    }
}

/**
 * ==========================================
 * دوال التشفير والفك
 * ==========================================
 */

/**
 * تشفير البيانات
 */
function encryptData($data, $key = null) {
    $key = $key ?: (defined('ENCRYPTION_KEY') ? ENCRYPTION_KEY : 'default_key');
    $method = 'AES-256-CBC';
    $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($method));
    
    $encrypted = openssl_encrypt($data, $method, $key, 0, $iv);
    return base64_encode($encrypted . '::' . $iv);
}

/**
 * فك تشفير البيانات
 */
function decryptData($data, $key = null) {
    $key = $key ?: (defined('ENCRYPTION_KEY') ? ENCRYPTION_KEY : 'default_key');
    $method = 'AES-256-CBC';
    
    list($encrypted_data, $iv) = explode('::', base64_decode($data), 2);
    return openssl_decrypt($encrypted_data, $method, $key, 0, $iv);
}

/**
 * ==========================================
 * دوال التحقق من البيئة
 * ==========================================
 */

/**
 * التحقق من متطلبات النظام
 */
function checkSystemRequirements() {
    $requirements = [
        'php_version' => version_compare(PHP_VERSION, '7.4.0', '>='),
        'mysqli_extension' => extension_loaded('mysqli'),
        'pdo_extension' => extension_loaded('pdo'),
        'openssl_extension' => extension_loaded('openssl'),
        'curl_extension' => extension_loaded('curl'),
        'gd_extension' => extension_loaded('gd'),
        'json_extension' => extension_loaded('json'),
        'uploads_writable' => is_writable(dirname(__FILE__) . '/../uploads/'),
        'logs_writable' => is_writable(dirname(__FILE__) . '/../logs/')
    ];
    
    return $requirements;
}

/**
 * فحص حالة قاعدة البيانات
 */
function checkDatabaseStatus() {
    try {
        $db = Database::getInstance();
        $result = $db->select("SELECT 1 as status");
        return $result !== false;
    } catch (Exception $e) {
        logError('Database check failed: ' . $e->getMessage());
        return false;
    }
}

/**
 * إرسال استجابة JSON
 */
function sendJSONResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-cache, must-revalidate');
    
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

/**
 * معاينة المتغير للتطوير
 */
function dd($var) {
    echo '<pre>';
    var_dump($var);
    echo '</pre>';
    die();
}

// تحديد قيم افتراضية للثوابت إذا لم تكن معرفة
if (!defined('LOG_DIR')) {
    define('LOG_DIR', __DIR__ . '/../logs/');
}

if (!defined('UPLOAD_DIR')) {
    define('UPLOAD_DIR', __DIR__ . '/../uploads/');
}

if (!defined('TEMP_DIR')) {
    define('TEMP_DIR', __DIR__ . '/../temp/');
}