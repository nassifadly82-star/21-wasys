<?php
/**
 * WaSys Authentication System
 * 
 * نظام المصادقة والتحقق من الهوية والصلاحيات
 * يوفر آليات آمنة لتسجيل الدخول والخروج وإدارة الجلسات
 * 
 * @package WaSys
 * @author WaSys Team
 * @version 1.0
 */

// منع الوصول المباشر
if (!defined('WASYS_SECURE')) {
    die('Direct access not allowed');
}

class Auth {
    private $db;
    private $sessionName = 'wasys_session';
    private $cookieName = 'wasys_remember';
    private $maxLoginAttempts = 5;
    private $lockoutTime = 900; // 15 دقيقة
    private $sessionLifetime = 1800; // 30 دقيقة
    private $rememberLifetime = 2592000; // 30 يوم
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->db = Database::getInstance();
        $this->initializeSession();
    }
    
    /**
     * بدء الجلسة الآمنة
     */
    private function initializeSession() {
        // إعدادات الجلسة الآمنة
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', 1);
            ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
            ini_set('session.use_only_cookies', 1);
            ini_set('session.cookie_samesite', 'Strict');
            ini_set('session.gc_maxlifetime', $this->sessionLifetime);
            
            session_name($this->sessionName);
            session_start();
            
            // التحقق من صحة الجلسة
            $this->validateSession();
        }
    }
    
    /**
     * التحقق من صحة الجلسة
     */
    private function validateSession() {
        $currentTime = time();
        
        // إذا كانت الجلسة جديدة
        if (!isset($_SESSION['initiated'])) {
            session_regenerate_id(true);
            $_SESSION['initiated'] = true;
            $_SESSION['created'] = $currentTime;
            $_SESSION['last_activity'] = $currentTime;
            $_SESSION['ip_address'] = getRealIP();
            $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
            return;
        }
        
        // التحقق من انتهاء صلاحية الجلسة
        if (isset($_SESSION['last_activity']) && 
            ($currentTime - $_SESSION['last_activity']) > $this->sessionLifetime) {
            $this->logout('session_expired');
            return;
        }
        
        // التحقق من تغيير IP أو User Agent (أمان إضافي)
        if (isset($_SESSION['ip_address']) && $_SESSION['ip_address'] !== getRealIP()) {
            logError('Session hijack attempt detected: IP changed from ' . 
                    $_SESSION['ip_address'] . ' to ' . getRealIP());
            $this->logout('security_violation');
            return;
        }
        
        if (isset($_SESSION['user_agent']) && 
            $_SESSION['user_agent'] !== ($_SERVER['HTTP_USER_AGENT'] ?? '')) {
            logError('Session hijack attempt detected: User Agent changed');
            $this->logout('security_violation');
            return;
        }
        
        // تحديث وقت آخر نشاط
        $_SESSION['last_activity'] = $currentTime;
        
        // تجديد معرف الجلسة دورياً (كل 30 دقيقة)
        if (isset($_SESSION['created']) && 
            ($currentTime - $_SESSION['created']) > 1800) {
            session_regenerate_id(true);
            $_SESSION['created'] = $currentTime;
        }
    }
    
    /**
     * تسجيل الدخول
     */
    public function login($email, $password, $remember = false) {
        try {
            // تنظيف المدخلات
            $email = sanitizeInput($email, 'email');
            $password = trim($password);
            
            // التحقق من صحة المدخلات
            if (empty($email) || empty($password)) {
                return [
                    'success' => false,
                    'message' => 'يرجى إدخال البريد الإلكتروني وكلمة المرور'
                ];
            }
            
            if (!validateEmail($email)) {
                return [
                    'success' => false,
                    'message' => 'البريد الإلكتروني غير صحيح'
                ];
            }
            
            // التحقق من محاولات تسجيل الدخول
            if ($this->isAccountLocked($email)) {
                return [
                    'success' => false,
                    'message' => 'الحساب مقفل مؤقتاً بسبب محاولات تسجيل دخول فاشلة متعددة'
                ];
            }
            
            // البحث عن المستخدم
            $user = $this->getUserByEmail($email);
            
            if (!$user) {
                $this->recordFailedAttempt($email);
                return [
                    'success' => false,
                    'message' => 'بيانات تسجيل الدخول غير صحيحة'
                ];
            }
            
            // التحقق من حالة المستخدم
            if ($user['status'] !== 'active') {
                return [
                    'success' => false,
                    'message' => 'الحساب غير مفعل أو معطل'
                ];
            }
            
            // التحقق من كلمة المرور
            if (!verifyPassword($password, $user['password'])) {
                $this->recordFailedAttempt($email);
                return [
                    'success' => false,
                    'message' => 'بيانات تسجيل الدخول غير صحيحة'
                ];
            }
            
            // نجح تسجيل الدخول
            $this->createUserSession($user);
            $this->clearFailedAttempts($email);
            $this->updateLastLogin($user['id']);
            
            // إنشاء رمز "تذكرني" إذا طُلب
            if ($remember) {
                $this->createRememberToken($user['id']);
            }
            
            // تسجيل النشاط
            logActivity($user['id'], 'login', 'تسجيل دخول ناجح');
            
            return [
                'success' => true,
                'message' => 'تم تسجيل الدخول بنجاح',
                'user' => [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role']
                ]
            ];
            
        } catch (Exception $e) {
            logError('Login error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء تسجيل الدخول'
            ];
        }
    }
    
    /**
     * تسجيل الخروج
     */
    public function logout($reason = 'user_action') {
        $userId = $this->getUserId();
        
        if ($userId) {
            // تسجيل النشاط
            $logMessage = $reason === 'user_action' ? 'تسجيل خروج' : "تسجيل خروج: $reason";
            logActivity($userId, 'logout', $logMessage);
            
            // حذف رمز التذكر
            $this->deleteRememberToken($userId);
        }
        
        // تنظيف الجلسة
        $_SESSION = [];
        
        // حذف كوكيز الجلسة
        if (isset($_COOKIE[$this->sessionName])) {
            setcookie($this->sessionName, '', time() - 3600, '/');
        }
        
        // حذف كوكيز التذكر
        if (isset($_COOKIE[$this->cookieName])) {
            setcookie($this->cookieName, '', time() - 3600, '/');
        }
        
        session_destroy();
        
        return true;
    }
    
    /**
     * التحقق من تسجيل الدخول
     */
    public function isLoggedIn() {
        // التحقق من الجلسة
        if (isset($_SESSION['user_id']) && isset($_SESSION['user_authenticated'])) {
            return true;
        }
        
        // التحقق من رمز التذكر
        if (isset($_COOKIE[$this->cookieName])) {
            return $this->validateRememberToken($_COOKIE[$this->cookieName]);
        }
        
        return false;
    }
    
    /**
     * طلب تسجيل الدخول
     */
    public function requireLogin($redirectUrl = null) {
        if (!$this->isLoggedIn()) {
            $redirectUrl = $redirectUrl ?: '/login.php';
            
            // حفظ الصفحة المطلوبة للعودة إليها بعد تسجيل الدخول
            if (!isset($_SESSION['redirect_after_login'])) {
                $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '/dashboard.php';
            }
            
            if (headers_sent()) {
                echo '<script>window.location.href="' . $redirectUrl . '";</script>';
            } else {
                header('Location: ' . $redirectUrl);
            }
            exit;
        }
    }
    
    /**
     * التحقق من الصلاحيات
     */
    public function checkPermission($permission, $redirect = true) {
        if (!$this->isLoggedIn()) {
            if ($redirect) {
                $this->requireLogin();
            }
            return false;
        }
        
        $user = $this->getCurrentUser();
        if (!$user) {
            return false;
        }
        
        // صلاحيات الأدمن الكاملة
        if ($user['role'] === 'admin') {
            return true;
        }
        
        // التحقق من الصلاحيات المحددة
        $userPermissions = $this->getUserPermissions($user['id']);
        
        if (in_array($permission, $userPermissions)) {
            return true;
        }
        
        if ($redirect) {
            header('HTTP/1.0 403 Forbidden');
            include 'errors/403.php';
            exit;
        }
        
        return false;
    }
    
    /**
     * الحصول على المستخدم الحالي
     */
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        $userId = $this->getUserId();
        if (!$userId) {
            return null;
        }
        
        // التحقق من وجود البيانات في الجلسة
        if (isset($_SESSION['user_data'])) {
            return $_SESSION['user_data'];
        }
        
        // جلب البيانات من قاعدة البيانات
        $user = $this->getUserById($userId);
        if ($user) {
            // حفظ البيانات في الجلسة لتحسين الأداء
            $_SESSION['user_data'] = $user;
        }
        
        return $user;
    }
    
    /**
     * الحصول على معرف المستخدم
     */
    public function getUserId() {
        return $_SESSION['user_id'] ?? null;
    }
    
    /**
     * تحديث بيانات المستخدم في الجلسة
     */
    public function refreshUserData() {
        $userId = $this->getUserId();
        if ($userId) {
            $user = $this->getUserById($userId);
            if ($user) {
                $_SESSION['user_data'] = $user;
                return true;
            }
        }
        return false;
    }
    
    /**
     * تغيير كلمة المرور
     */
    public function changePassword($currentPassword, $newPassword) {
        try {
            $userId = $this->getUserId();
            if (!$userId) {
                return [
                    'success' => false,
                    'message' => 'غير مسموح'
                ];
            }
            
            $user = $this->getUserById($userId);
            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'المستخدم غير موجود'
                ];
            }
            
            // التحقق من كلمة المرور الحالية
            if (!verifyPassword($currentPassword, $user['password'])) {
                return [
                    'success' => false,
                    'message' => 'كلمة المرور الحالية غير صحيحة'
                ];
            }
            
            // التحقق من قوة كلمة المرور الجديدة
            $passwordValidation = validatePassword($newPassword);
            if ($passwordValidation !== true) {
                return [
                    'success' => false,
                    'message' => 'كلمة المرور الجديدة لا تلبي متطلبات الأمان',
                    'errors' => $passwordValidation
                ];
            }
            
            // تحديث كلمة المرور
            $hashedPassword = hashPassword($newPassword);
            $result = $this->db->update('users', 
                ['password' => $hashedPassword, 'updated_at' => date('Y-m-d H:i:s')],
                'id = ?',
                [$userId]
            );
            
            if ($result) {
                // تسجيل النشاط
                logActivity($userId, 'password_change', 'تم تغيير كلمة المرور');
                
                return [
                    'success' => true,
                    'message' => 'تم تغيير كلمة المرور بنجاح'
                ];
            }
            
            return [
                'success' => false,
                'message' => 'فشل في تحديث كلمة المرور'
            ];
            
        } catch (Exception $e) {
            logError('Change password error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء تغيير كلمة المرور'
            ];
        }
    }
    
    /**
     * إعادة تعيين كلمة المرور
     */
    public function resetPassword($email) {
        try {
            $email = sanitizeInput($email, 'email');
            
            if (!validateEmail($email)) {
                return [
                    'success' => false,
                    'message' => 'البريد الإلكتروني غير صحيح'
                ];
            }
            
            $user = $this->getUserByEmail($email);
            if (!$user) {
                // لأسباب أمنية، نرسل نفس الرسالة حتى لو لم يكن البريد موجود
                return [
                    'success' => true,
                    'message' => 'إذا كان البريد الإلكتروني موجود، ستصلك رسالة إعادة تعيين كلمة المرور'
                ];
            }
            
            // إنشاء رمز إعادة التعيين
            $resetToken = generateSecureToken(64);
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // حفظ الرمز في قاعدة البيانات
            $this->db->insert('password_resets', [
                'email' => $email,
                'token' => hash('sha256', $resetToken),
                'expires_at' => $expiry,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            // إرسال البريد الإلكتروني (يجب تنفيذ دالة الإرسال)
            $this->sendPasswordResetEmail($email, $resetToken);
            
            // تسجيل النشاط
            logActivity($user['id'], 'password_reset_request', 'طلب إعادة تعيين كلمة المرور');
            
            return [
                'success' => true,
                'message' => 'تم إرسال رابط إعادة تعيين كلمة المرور إلى بريدك الإلكتروني'
            ];
            
        } catch (Exception $e) {
            logError('Password reset error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء معالجة طلب إعادة التعيين'
            ];
        }
    }
    
    /**
     * التحقق من رمز إعادة التعيين
     */
    public function validateResetToken($token) {
        try {
            $hashedToken = hash('sha256', $token);
            
            $reset = $this->db->selectOne(
                "SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW() AND used = 0",
                [$hashedToken]
            );
            
            return $reset !== false;
            
        } catch (Exception $e) {
            logError('Reset token validation error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * تأكيد إعادة تعيين كلمة المرور
     */
    public function confirmPasswordReset($token, $newPassword) {
        try {
            $hashedToken = hash('sha256', $token);
            
            // التحقق من صحة الرمز
            $reset = $this->db->selectOne(
                "SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW() AND used = 0",
                [$hashedToken]
            );
            
            if (!$reset) {
                return [
                    'success' => false,
                    'message' => 'رمز إعادة التعيين غير صحيح أو منتهي الصلاحية'
                ];
            }
            
            // التحقق من قوة كلمة المرور
            $passwordValidation = validatePassword($newPassword);
            if ($passwordValidation !== true) {
                return [
                    'success' => false,
                    'message' => 'كلمة المرور لا تلبي متطلبات الأمان',
                    'errors' => $passwordValidation
                ];
            }
            
            // الحصول على المستخدم
            $user = $this->getUserByEmail($reset['email']);
            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'المستخدم غير موجود'
                ];
            }
            
            // تحديث كلمة المرور
            $hashedPassword = hashPassword($newPassword);
            
            $this->db->beginTransaction();
            
            // تحديث كلمة المرور
            $this->db->update('users',
                ['password' => $hashedPassword, 'updated_at' => date('Y-m-d H:i:s')],
                'id = ?',
                [$user['id']]
            );
            
            // تحديد الرمز كمستخدم
            $this->db->update('password_resets',
                ['used' => 1, 'used_at' => date('Y-m-d H:i:s')],
                'token = ?',
                [$hashedToken]
            );
            
            $this->db->commit();
            
            // تسجيل النشاط
            logActivity($user['id'], 'password_reset_confirm', 'تم إعادة تعيين كلمة المرور');
            
            return [
                'success' => true,
                'message' => 'تم إعادة تعيين كلمة المرور بنجاح'
            ];
            
        } catch (Exception $e) {
            $this->db->rollback();
            logError('Password reset confirm error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء إعادة تعيين كلمة المرور'
            ];
        }
    }
    
    /**
     * إنشاء جلسة المستخدم
     */
    private function createUserSession($user) {
        session_regenerate_id(true);
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_authenticated'] = true;
        $_SESSION['user_data'] = $user;
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();
    }
    
    /**
     * الحصول على المستخدم بالبريد الإلكتروني
     */
    private function getUserByEmail($email) {
        return $this->db->selectOne(
            "SELECT * FROM users WHERE email = ? AND deleted_at IS NULL",
            [$email]
        );
    }
    
    /**
     * الحصول على المستخدم بالمعرف
     */
    private function getUserById($id) {
        return $this->db->selectOne(
            "SELECT * FROM users WHERE id = ? AND deleted_at IS NULL",
            [$id]
        );
    }
    
    /**
     * التحقق من قفل الحساب
     */
    private function isAccountLocked($email) {
        $attempts = $this->db->selectOne(
            "SELECT COUNT(*) as count, MAX(attempted_at) as last_attempt 
             FROM login_attempts 
             WHERE email = ? AND attempted_at > DATE_SUB(NOW(), INTERVAL ? SECOND)",
            [$email, $this->lockoutTime]
        );
        
        if ($attempts && $attempts['count'] >= $this->maxLoginAttempts) {
            return true;
        }
        
        return false;
    }
    
    /**
     * تسجيل محاولة فاشلة
     */
    private function recordFailedAttempt($email) {
        $this->db->insert('login_attempts', [
            'email' => $email,
            'ip_address' => getRealIP(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'attempted_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    /**
     * مسح محاولات فاشلة
     */
    private function clearFailedAttempts($email) {
        $this->db->delete('login_attempts', 'email = ?', [$email]);
    }
    
    /**
     * تحديث وقت آخر تسجيل دخول
     */
    private function updateLastLogin($userId) {
        $this->db->update('users',
            ['last_login' => date('Y-m-d H:i:s')],
            'id = ?',
            [$userId]
        );
    }
    
    /**
     * إنشاء رمز التذكر
     */
    private function createRememberToken($userId) {
        $token = generateSecureToken(64);
        $hashedToken = hash('sha256', $token);
        
        // حذف الرموز القديمة
        $this->db->delete('remember_tokens', 'user_id = ?', [$userId]);
        
        // إنشاء رمز جديد
        $this->db->insert('remember_tokens', [
            'user_id' => $userId,
            'token' => $hashedToken,
            'expires_at' => date('Y-m-d H:i:s', time() + $this->rememberLifetime),
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        // تعيين الكوكيز
        setcookie($this->cookieName, $token, time() + $this->rememberLifetime, '/', '', true, true);
    }
    
    /**
     * التحقق من رمز التذكر
     */
    private function validateRememberToken($token) {
        $hashedToken = hash('sha256', $token);
        
        $rememberToken = $this->db->selectOne(
            "SELECT rt.*, u.* FROM remember_tokens rt 
             JOIN users u ON rt.user_id = u.id 
             WHERE rt.token = ? AND rt.expires_at > NOW() AND u.status = 'active'",
            [$hashedToken]
        );
        
        if ($rememberToken) {
            // إنشاء جلسة جديدة
            $this->createUserSession($rememberToken);
            
            // تجديد رمز التذكر
            $this->createRememberToken($rememberToken['user_id']);
            
            return true;
        }
        
        return false;
    }
    
    /**
     * حذف رمز التذكر
     */
    private function deleteRememberToken($userId) {
        $this->db->delete('remember_tokens', 'user_id = ?', [$userId]);
    }
    
    /**
     * الحصول على صلاحيات المستخدم
     */
    private function getUserPermissions($userId) {
        $permissions = $this->db->select(
            "SELECT p.name FROM permissions p 
             JOIN role_permissions rp ON p.id = rp.permission_id 
             JOIN user_roles ur ON rp.role_id = ur.role_id 
             WHERE ur.user_id = ?",
            [$userId]
        );
        
        return array_column($permissions ?: [], 'name');
    }
    
    /**
     * إرسال بريد إعادة تعيين كلمة المرور
     */
    private function sendPasswordResetEmail($email, $token) {
        // يجب تنفيذ نظام إرسال البريد الإلكتروني
        // هذا مثال أساسي
        $resetUrl = APP_URL . "/reset-password.php?token=" . urlencode($token);
        
        $subject = "إعادة تعيين كلمة المرور - WaSys";
        $message = "
        <html>
        <body dir='rtl'>
            <h2>إعادة تعيين كلمة المرور</h2>
            <p>تم طلب إعادة تعيين كلمة المرور لحسابك.</p>
            <p>اضغط على الرابط التالي لإعادة تعيين كلمة المرور:</p>
            <p><a href='{$resetUrl}'>إعادة تعيين كلمة المرور</a></p>
            <p>هذا الرابط صالح لمدة ساعة واحدة فقط.</p>
            <p>إذا لم تطلب إعادة تعيين كلمة المرور، يرجى تجاهل هذا البريد.</p>
        </body>
        </html>
        ";
        
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: noreply@wasys.com" . "\r\n";
        
        mail($email, $subject, $message, $headers);
    }
}

// إنشاء نسخة عامة للوصول السريع
$auth = new Auth();

// دوال مساعدة للوصول السريع
function isLoggedIn() {
    global $auth;
    return $auth->isLoggedIn();
}

function requireLogin($redirectUrl = null) {
    global $auth;
    return $auth->requireLogin($redirectUrl);
}

function checkPermission($permission, $redirect = true) {
    global $auth;
    return $auth->checkPermission($permission, $redirect);
}

function getCurrentUser() {
    global $auth;
    return $auth->getCurrentUser();
}

function getUserId() {
    global $auth;
    return $auth->getUserId();
}

function logout($reason = 'user_action') {
    global $auth;
    return $auth->logout($reason);
}