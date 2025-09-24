<?php
/**
 * =====================================================
 * WaSys Project Structure Generator v2.1
 * =====================================================
 * مولد هيكل مشروع WaSys المتكامل - إنشاء الملفات والمجلدات فقط
 * 
 * @version 2.1.0
 * @author WaSys Development Team
 * @license MIT
 * @created 2024
 * =====================================================
 */

// منع إعادة التشغيل والحماية
if (defined('WASYS_GENERATOR_RUNNING')) {
    die("❌ Generator is already running. Please wait...\n");
}
define('WASYS_GENERATOR_RUNNING', true);

// إعدادات البيئة المحسنة
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('max_execution_time', 300);
ini_set('memory_limit', '512M');
set_time_limit(300);

// التحقق من التشغيل عبر CLI
$isCLI = php_sapi_name() === 'cli';
if (!$isCLI && !isset($_POST['confirm_generation'])) {
    // عرض واجهة التأكيد
    showConfirmationInterface();
    exit;
}

// عرض رسالة البداية
displayWelcome();

class WaSysProjectGenerator {
    
    private $baseDir;
    private $projectName = 'wasys';
    private $version = '2.1.0';
    private $createdFiles = [];
    private $createdDirs = [];
    private $errors = [];
    private $warnings = [];
    private $startTime;
    
    // مصفوفة شاملة للمجلدات المطلوبة
    private $directories = [
        // المجلدات الأساسية
        'api',
        'api/v1',
        'assets',
        'assets/css',
        'assets/js',
        'assets/images',
        'assets/fonts',
        'assets/vendor',
        'config',
        'includes',
        'includes/classes',
        'includes/helpers',
        'services',
        'middleware',
        'templates',
        'views',
        'views/layouts',
        'views/pages',
        'views/components',
        
        // مجلدات WhatsApp
        'whatsapp-client',
        'whatsapp-client/config',
        'whatsapp-client/handlers',
        'whatsapp-client/sessions',
        'whatsapp-client/logs',
        'whatsapp-client/temp',
        'whatsapp-client/utils',
        
        // مجلدات التخزين
        'storage',
        'storage/app',
        'storage/cache',
        'storage/sessions',
        'uploads',
        'uploads/images',
        'uploads/documents',
        'uploads/audio',
        'uploads/video',
        'uploads/thumbnails',
        'temp',
        'temp/cache',
        'temp/exports',
        
        // مجلدات السجلات
        'logs',
        'logs/application',
        'logs/whatsapp',
        'logs/api',
        'logs/errors',
        'logs/access',
        
        // مجلدات النسخ الاحتياطية
        'backups',
        'backups/database',
        'backups/files',
        'backups/automated',
        
        // مجلدات التطوير والاختبار
        'scripts',
        'scripts/install',
        'scripts/maintenance',
        'scripts/backup',
        'tests',
        'tests/unit',
        'tests/integration',
        'docs',
        'docs/api',
        'docs/user-guide'
    ];
    
    public function __construct() {
        $this->startTime = microtime(true);
        $this->baseDir = dirname(__FILE__);
        
        $this->output("📁 Base Directory: " . $this->baseDir);
        $this->output("🏷️ Project Name: " . $this->projectName);
        $this->output("📋 Version: " . $this->version);
        $this->output("⏰ Started: " . date('Y-m-d H:i:s'));
        $this->output("");
        
        $this->checkSystemRequirements();
    }
    
    /**
     * فحص متطلبات النظام
     */
    private function checkSystemRequirements() {
        $this->output("🔍 Checking system requirements...");
        
        // فحص إصدار PHP
        $phpVersion = PHP_VERSION;
        if (version_compare($phpVersion, '7.4.0', '<')) {
            $this->errors[] = "PHP 7.4.0+ required. Current: $phpVersion";
        } else {
            $this->output("   ✅ PHP Version: $phpVersion");
        }
        
        // فحص الامتدادات المطلوبة
        $requiredExtensions = ['pdo', 'pdo_mysql', 'json', 'curl', 'gd'];
        $missingExtensions = [];
        
        foreach ($requiredExtensions as $ext) {
            if (!extension_loaded($ext)) {
                $missingExtensions[] = $ext;
            }
        }
        
        if (!empty($missingExtensions)) {
            $this->warnings[] = "Missing extensions: " . implode(', ', $missingExtensions);
        } else {
            $this->output("   ✅ All required extensions loaded");
        }
        
        // فحص صلاحيات الكتابة
        if (!is_writable($this->baseDir)) {
            $this->errors[] = "Directory is not writable: " . $this->baseDir;
        } else {
            $this->output("   ✅ Directory is writable");
        }
        
        $this->output("");
        
        if (!empty($this->errors)) {
            $this->output("❌ System requirements check failed!");
            foreach ($this->errors as $error) {
                $this->output("   - $error");
            }
            exit(1);
        }
    }
    
    /**
     * تشغيل إنشاء المشروع الكامل
     */
    public function generateProject() {
        $this->output("🚀 Starting WaSys project generation...");
        $this->output("");
        
        try {
            // المرحلة 1: إنشاء هيكل المجلدات
            $this->createDirectoryStructure();
            
            // المرحلة 2: إنشاء ملفات التكوين
            $this->createConfigFiles();
            
            // المرحلة 3: إنشاء ملفات includes الأساسية
            $this->createIncludeFiles();
            
            // المرحلة 4: إنشاء ملفات API
            $this->createAPIFiles();
            
            // المرحلة 5: إنشاء ملفات الواجهة
            $this->createInterfaceFiles();
            
            // المرحلة 6: إنشاء ملفات الأصول
            $this->createAssetFiles();
            
            // المرحلة 7: إنشاء تطبيق Node.js
            $this->createNodeJSFiles();
            
            // المرحلة 8: إنشاء ملفات الحماية
            $this->createSecurityFiles();
            
            // المرحلة 9: إنشاء ملفات إضافية
            $this->createAdditionalFiles();
            
            // المرحلة 10: التقرير النهائي
            $this->generateReport();
            
        } catch (Exception $e) {
            $this->errors[] = $e->getMessage();
            $this->output("❌ Fatal Error: " . $e->getMessage());
            $this->generateReport();
            exit(1);
        }
    }
    
    /**
     * إنشاء هيكل المجلدات
     */
    private function createDirectoryStructure() {
        $this->output("📂 Creating directory structure...");
        
        $totalDirs = count($this->directories);
        $current = 0;
        
        foreach ($this->directories as $dir) {
            $current++;
            $this->createDirectory($dir);
            $this->showProgress($current, $totalDirs, "directories");
        }
        
        $this->output("   ✅ Created " . count($this->createdDirs) . " directories");
        $this->output("");
    }
    
    /**
     * إنشاء مجلد واحد
     */
    private function createDirectory($dir) {
        $dirPath = $this->baseDir . '/' . $dir;
        
        if (!is_dir($dirPath)) {
            if (mkdir($dirPath, 0755, true)) {
                $this->createdDirs[] = $dir;
                
                // إنشاء ملف .gitkeep للمجلدات الفارغة
                if (!file_exists($dirPath . '/.gitkeep')) {
                    file_put_contents($dirPath . '/.gitkeep', '');
                }
                
                // إنشاء ملف index.php للحماية في المجلدات الحساسة
                if (in_array($dir, ['uploads', 'temp', 'logs', 'backups', 'storage', 'whatsapp-client/sessions'])) {
                    $this->createFile($dir . '/index.php', $this->getProtectionIndexTemplate());
                }
                
            } else {
                $this->errors[] = "Failed to create directory: $dir";
            }
        }
    }
    
    /**
     * إنشاء ملفات التكوين
     */
    private function createConfigFiles() {
        $this->output("⚙️ Creating configuration files...");
        
        $configFiles = [
            'config/config.php' => $this->getMainConfigTemplate(),
            'config/database.php' => $this->getDatabaseConfigTemplate(),
            'config/constants.php' => $this->getConstantsTemplate(),
            'config/app.php' => $this->getAppConfigTemplate(),
            '.env.example' => $this->getEnvExampleTemplate(),
            '.htaccess' => $this->getHtaccessTemplate(),
            'README.md' => $this->getReadmeTemplate(),
            'composer.json' => $this->getComposerTemplate(),
            '.gitignore' => $this->getGitignoreTemplate(),
            'package.json' => $this->getMainPackageTemplate(),
        ];
        
        $this->createMultipleFiles($configFiles, "configuration");
        $this->output("");
    }
    
    /**
     * إنشاء ملفات includes الأساسية
     */
    private function createIncludeFiles() {
        $this->output("🔧 Creating core include files...");
        
        $includeFiles = [
            'includes/Database.php' => $this->getDatabaseClassTemplate(),
            'includes/functions.php' => $this->getFunctionsTemplate(),
            'includes/auth.php' => $this->getAuthTemplate(),
            'includes/header.php' => $this->getHeaderTemplate(),
            'includes/sidebar.php' => $this->getSidebarTemplate(),
            'includes/footer.php' => $this->getFooterTemplate(),
            'includes/classes/WhatsAppManager.php' => $this->getWhatsAppManagerTemplate(),
            'includes/classes/FileManager.php' => $this->getFileManagerTemplate(),
            'includes/classes/ReportGenerator.php' => $this->getReportGeneratorTemplate(),
            'includes/helpers/Validator.php' => $this->getValidatorTemplate(),
            'includes/helpers/Security.php' => $this->getSecurityTemplate(),
        ];
        
        $this->createMultipleFiles($includeFiles, "include");
        $this->output("");
    }
    
    /**
     * إنشاء ملفات API
     */
    private function createAPIFiles() {
        $this->output("🔌 Creating API files...");
        
        $apiFiles = [
            'api/index.php' => $this->getAPIIndexTemplate(),
            'api/.htaccess' => $this->getAPIHtaccessTemplate(),
            'api/files.php' => $this->getFilesAPITemplate(),
            'api/messages.php' => $this->getMessagesAPITemplate(),
            'api/contacts.php' => $this->getContactsAPITemplate(),
            'api/campaigns.php' => $this->getCampaignsAPITemplate(),
            'api/whatsapp.php' => $this->getWhatsAppAPITemplate(),
            'api/reports.php' => $this->getReportsAPITemplate(),
            'api/v1/auth.php' => $this->getAuthAPITemplate(),
            'api/v1/users.php' => $this->getUsersAPITemplate(),
        ];
        
        $this->createMultipleFiles($apiFiles, "API");
        $this->output("");
    }
    
    /**
     * إنشاء ملفات الواجهة
     */
    private function createInterfaceFiles() {
        $this->output("🖥️ Creating interface files...");
        
        $interfaceFiles = [
            'index.php' => $this->getIndexPageTemplate(),
            'login.php' => $this->getLoginPageTemplate(),
            'logout.php' => $this->getLogoutPageTemplate(),
            'dashboard.php' => $this->getDashboardPageTemplate(),
            'messages.php' => $this->getMessagesPageTemplate(),
            'contacts.php' => $this->getContactsPageTemplate(),
            'campaigns.php' => $this->getCampaignsPageTemplate(),
            'reports.php' => $this->getReportsPageTemplate(),
            'settings.php' => $this->getSettingsPageTemplate(),
            'files.php' => $this->getFilesPageTemplate(),
            'whatsapp-setup.php' => $this->getWhatsAppSetupPageTemplate(),
            'profile.php' => $this->getProfilePageTemplate(),
        ];
        
        $this->createMultipleFiles($interfaceFiles, "interface");
        $this->output("");
    }
    
    /**
     * إنشاء ملفات الأصول
     */
    private function createAssetFiles() {
        $this->output("🎨 Creating asset files...");
        
        $assetFiles = [
            'assets/css/style.css' => $this->getMainStyleTemplate(),
            'assets/css/login.css' => $this->getLoginStyleTemplate(),
            'assets/css/dashboard.css' => $this->getDashboardStyleTemplate(),
            'assets/js/main.js' => $this->getMainJSTemplate(),
            'assets/js/whatsapp.js' => $this->getWhatsAppJSTemplate(),
            'assets/js/messages.js' => $this->getMessagesJSTemplate(),
            'assets/js/contacts.js' => $this->getContactsJSTemplate(),
            'assets/js/campaigns.js' => $this->getCampaignsJSTemplate(),
            'assets/js/reports.js' => $this->getReportsJSTemplate(),
        ];
        
        $this->createMultipleFiles($assetFiles, "asset");
        $this->output("");
    }
    
    /**
     * إنشاء ملفات Node.js
     */
    private function createNodeJSFiles() {
        $this->output("⚡ Creating Node.js WhatsApp client...");
        
        $nodeFiles = [
            'whatsapp-client/package.json' => $this->getNodePackageTemplate(),
            'whatsapp-client/app.js' => $this->getNodeAppTemplate(),
            'whatsapp-client/server.js' => $this->getNodeServerTemplate(),
            'whatsapp-client/.env.example' => $this->getNodeEnvTemplate(),
            'whatsapp-client/README.md' => $this->getNodeReadmeTemplate(),
            'whatsapp-client/config/config.js' => $this->getNodeConfigTemplate(),
            'whatsapp-client/handlers/messageHandler.js' => $this->getNodeMessageHandlerTemplate(),
            'whatsapp-client/handlers/eventHandler.js' => $this->getNodeEventHandlerTemplate(),
            'whatsapp-client/utils/logger.js' => $this->getNodeLoggerTemplate(),
            'whatsapp-client/utils/qr.js' => $this->getNodeQRTemplate(),
        ];
        
        $this->createMultipleFiles($nodeFiles, "Node.js");
        $this->output("");
    }
    
    /**
     * إنشاء ملفات الحماية
     */
    private function createSecurityFiles() {
        $this->output("🛡️ Creating security files...");
        
        // إنشاء ملفات .htaccess للحماية في المجلدات الحساسة
        $protectedDirs = ['uploads', 'temp', 'logs', 'backups', 'storage', 'whatsapp-client/sessions'];
        
        foreach ($protectedDirs as $dir) {
            $this->createFile($dir . '/.htaccess', $this->getProtectionHtaccessTemplate());
        }
        
        $this->output("   ✅ Protected directories secured");
        $this->output("");
    }
    
    /**
     * إنشاء ملفات إضافية
     */
    private function createAdditionalFiles() {
        $this->output("📄 Creating additional files...");
        
        $additionalFiles = [
            'scripts/install.php' => $this->getInstallScriptTemplate(),
            'scripts/backup/backup.php' => $this->getBackupScriptTemplate(),
            'scripts/maintenance/cleanup.php' => $this->getCleanupScriptTemplate(),
            'tests/TestRunner.php' => $this->getTestRunnerTemplate(),
            'docs/installation.md' => $this->getInstallationDocsTemplate(),
            'docs/api/overview.md' => $this->getAPIOverviewTemplate(),
            'LICENSE' => $this->getLicenseTemplate(),
            'CHANGELOG.md' => $this->getChangelogTemplate(),
        ];
        
        $this->createMultipleFiles($additionalFiles, "additional");
        $this->output("");
    }
    
    /**
     * إنشاء ملفات متعددة
     */
    private function createMultipleFiles($files, $type) {
        $total = count($files);
        $current = 0;
        
        foreach ($files as $file => $content) {
            $current++;
            $this->createFile($file, $content);
            $this->showProgress($current, $total, "$type files");
        }
        
        $this->output("   ✅ Created $total $type files");
    }
    
    /**
     * إنشاء ملف واحد
     */
    private function createFile($filePath, $content) {
        $fullPath = $this->baseDir . '/' . $filePath;
        $dirPath = dirname($fullPath);
        
        // التأكد من وجود المجلد
        if (!is_dir($dirPath)) {
            mkdir($dirPath, 0755, true);
        }
        
        // تجنب الكتابة فوق الملفات الموجودة
        if (file_exists($fullPath) && filesize($fullPath) > 0) {
            $this->warnings[] = "File already exists: $filePath";
            return false;
        }
        
        // كتابة الملف
        if (file_put_contents($fullPath, $content) !== false) {
            $this->createdFiles[] = $filePath;
            
            // تعيين صلاحيات آمنة
            if (strpos($filePath, '.php') !== false) {
                chmod($fullPath, 0644);
            }
            
            return true;
        } else {
            $this->errors[] = "Failed to create file: $filePath";
            return false;
        }
    }
    
    /**
     * عرض شريط التقدم
     */
    private function showProgress($current, $total, $type) {
        $percent = round(($current / $total) * 100);
        $bar = str_repeat('█', $percent / 5) . str_repeat('░', 20 - ($percent / 5));
        
        if (php_sapi_name() === 'cli') {
            echo "\r   Progress: [$bar] $percent% ($current/$total $type)";
            if ($current === $total) {
                echo "\n";
            }
        }
    }
    
    /**
     * عرض الرسائل
     */
    private function output($message) {
        if (php_sapi_name() === 'cli') {
            echo $message . "\n";
        } else {
            echo $message . "<br>";
            ob_flush();
            flush();
        }
    }
    
    /**
     * إنشاء التقرير النهائي
     */
    private function generateReport() {
        $executionTime = round(microtime(true) - $this->startTime, 2);
        
        $this->output("");
        $this->output("┌─────────────────────────────────────────┐");
        $this->output("│           📊 GENERATION REPORT          │");
        $this->output("└─────────────────────────────────────────┘");
        
        $this->output("✅ Directories Created: " . count($this->createdDirs));
        $this->output("✅ Files Created: " . count($this->createdFiles));
        $this->output("⚠️ Warnings: " . count($this->warnings));
        $this->output("❌ Errors: " . count($this->errors));
        $this->output("⏱️ Execution Time: {$executionTime}s");
        $this->output("💾 Memory Used: " . $this->formatBytes(memory_get_peak_usage(true)));
        $this->output("");
        
        // عرض التحذيرات
        if (!empty($this->warnings)) {
            $this->output("⚠️ WARNINGS:");
            foreach ($this->warnings as $warning) {
                $this->output("   - $warning");
            }
            $this->output("");
        }
        
        // عرض الأخطاء
        if (!empty($this->errors)) {
            $this->output("❌ ERRORS:");
            foreach ($this->errors as $error) {
                $this->output("   - $error");
            }
            $this->output("");
        }
        
        // خطوات ما بعد التثبيت
        $this->showPostInstallationSteps();
        
        if (empty($this->errors)) {
            $this->output("🎉 WaSys project structure generated successfully!");
            $this->output("🚀 Ready for development and deployment.");
        } else {
            $this->output("⚠️ Project generated with errors. Please review and fix.");
        }
    }
    
    /**
     * عرض خطوات ما بعد التثبيت
     */
    private function showPostInstallationSteps() {
        $this->output("📋 NEXT STEPS:");
        $this->output("   1. Copy .env.example to .env and configure settings");
        $this->output("   2. Create database and import schema (database.sql)");
        $this->output("   3. Install Composer dependencies: composer install");
        $this->output("   4. Install Node.js dependencies: cd whatsapp-client && npm install");
        $this->output("   5. Set proper file permissions: chmod 755 uploads/ logs/ temp/");
        $this->output("   6. Configure web server (Apache/Nginx)");
        $this->output("   7. Start WhatsApp client: cd whatsapp-client && npm start");
        $this->output("   8. Access the application via web browser");
        $this->output("");
    }
    
    /**
     * تنسيق حجم البيانات
     */
    private function formatBytes($size, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB'];
        for ($i = 0; $size > 1024 && $i < count($units) - 1; $i++) {
            $size /= 1024;
        }
        return round($size, $precision) . ' ' . $units[$i];
    }
    
    // ===========================================
    // قوالب الملفات
    // ===========================================
    
    private function getMainConfigTemplate() {
        return '<?php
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
define("SECURITY_KEY", "' . bin2hex(random_bytes(32)) . '");
define("CSRF_TOKEN_NAME", "csrf_token");
define("SESSION_LIFETIME", 7200); // 2 hours

// إعدادات الملفات
define("UPLOAD_MAX_SIZE", 67108864); // 64MB
define("ALLOWED_FILE_TYPES", "jpg,jpeg,png,gif,pdf,doc,docx,mp3,mp4,webp");
define("UPLOAD_PATH", dirname(__FILE__) . "/uploads/");
define("TEMP_PATH", dirname(__FILE__) . "/temp/");

// إعدادات WhatsApp
define("WHATSAPP_NODE_URL", "http://localhost:3000");
define("WHATSAPP_WEBHOOK_SECRET", "' . bin2hex(random_bytes(16)) . '");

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
            $_ENV[trim($key)] = trim($value, "\"\' ");
        }
    }
}
?>';
    }
    
    private function getDatabaseConfigTemplate() {
        return '<?php
/**
 * Database Configuration and Connection Class
 */

if (!defined("WASYS_ACCESS")) exit("Access denied");

class Database {
    private $host = DB_HOST;
    private $dbname = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    private $charset = DB_CHARSET;
    private $pdo = null;
    private static $instance = null;
    
    private function __construct() {
        $this->connect();
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function connect() {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset={$this->charset}";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            
            $this->pdo = new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            throw new Exception("Database connection failed");
        }
    }
    
    public function getConnection() {
        return $this->pdo;
    }
    
    public function select($query, $params = []) {
        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Database select error: " . $e->getMessage());
            return false;
        }
    }
    
    public function insert($query, $params = []) {
        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log("Database insert error: " . $e->getMessage());
            return false;
        }
    }
    
    public function update($query, $params = []) {
        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log("Database update error: " . $e->getMessage());
            return false;
        }
    }
    
    public function delete($query, $params = []) {
        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log("Database delete error: " . $e->getMessage());
            return false;
        }
    }
}
?>';
    }
    
    private function getFunctionsTemplate() {
        return '<?php
/**
 * WaSys Core Functions
 */

if (!defined("WASYS_ACCESS")) exit("Access denied");

/**
 * الحصول على IP الحقيقي للمستخدم
 */
function getRealIP() {
    if (isset($_SERVER["HTTP_CF_CONNECTING_IP"])) {
        return $_SERVER["HTTP_CF_CONNECTING_IP"];
    } elseif (isset($_SERVER["HTTP_CLIENT_IP"])) {
        return $_SERVER["HTTP_CLIENT_IP"];
    } elseif (isset($_SERVER["HTTP_X_FORWARDED_FOR"])) {
        return explode(",", $_SERVER["HTTP_X_FORWARDED_FOR"])[0];
    } else {
        return $_SERVER["REMOTE_ADDR"] ?? "unknown";
    }
}

/**
 * توليد رمز أمان عشوائي
 */
function generateSecureToken($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * تسجيل نشاط المستخدم
 */
function logActivity($action, $details = "", $userId = null) {
    $userId = $userId ?: ($_SESSION["user_id"] ?? null);
    $ip = getRealIP();
    $userAgent = $_SERVER["HTTP_USER_AGENT"] ?? "";
    
    $logData = [
        "timestamp" => date("Y-m-d H:i:s"),
        "user_id" => $userId,
        "action" => $action,
        "details" => $details,
        "ip" => $ip,
        "user_agent" => $userAgent
    ];
    
    $logEntry = json_encode($logData) . "\n";
    file_put_contents(LOG_PATH . "activity.log", $logEntry, FILE_APPEND | LOCK_EX);
}

/**
 * تسجيل الأخطاء
 */
function logError($message, $file = "", $line = "") {
    $errorData = [
        "timestamp" => date("Y-m-d H:i:s"),
        "message" => $message,
        "file" => $file,
        "line" => $line,
        "trace" => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
    ];
    
    $logEntry = json_encode($errorData) . "\n";
    file_put_contents(LOG_PATH . "errors.log", $logEntry, FILE_APPEND | LOCK_EX);
}

/**
 * تنسيق حجم الملف
 */
function formatFileSize($size) {
    $units = ["B", "KB", "MB", "GB", "TB"];
    for ($i = 0; $size >= 1024 && $i < 4; $i++) {
        $size /= 1024;
    }
    return round($size, 2) . " " . $units[$i];
}

/**
 * التحقق من رمز CSRF
 */
function validateCSRF($token) {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && 
           hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

/**
 * توليد رمز CSRF
 */
function generateCSRF() {
    if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = generateSecureToken();
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * تنظيف وتصفية البيانات
 */
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, "UTF-8");
    return $data;
}

/**
 * التحقق من صحة رقم الهاتف
 */
function validatePhoneNumber($phone) {
    $phone = preg_replace("/[^0-9+]/", "", $phone);
    return preg_match("/^\+?[1-9]\d{1,14}$/", $phone);
}

/**
 * التحقق من صحة البريد الإلكتروني
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * إنشاء رسالة تنبيه
 */
function createAlert($type, $message) {
    return [
        "type" => $type,
        "message" => $message,
        "timestamp" => time()
    ];
}

/**
 * إعادة توجيه آمن
 */
function safeRedirect($url, $permanent = false) {
    if (!headers_sent()) {
        $statusCode = $permanent ? 301 : 302;
        header("Location: " . $url, true, $statusCode);
        exit;
    } else {
        echo "<script>window.location.href=\'" . htmlspecialchars($url) . "\';</script>";
        echo "<noscript><meta http-equiv=\"refresh\" content=\"0;url=" . htmlspecialchars($url) . "\"></noscript>";
        exit;
    }
}
?>';
    }
    
    private function getAuthTemplate() {
        return '<?php
/**
 * WaSys Authentication System
 */

if (!defined("WASYS_ACCESS")) exit("Access denied");

/**
 * التحقق من تسجيل الدخول
 */
function checkLogin() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    
    return isset($_SESSION["user_id"]) && 
           isset($_SESSION["logged_in"]) && 
           $_SESSION["logged_in"] === true &&
           isset($_SESSION["login_time"]) &&
           (time() - $_SESSION["login_time"]) < SESSION_LIFETIME;
}

/**
 * مطالبة بتسجيل الدخول
 */
function requireLogin() {
    if (!checkLogin()) {
        safeRedirect("login.php");
    }
}

/**
 * التحقق من الصلاحيات
 */
function checkPermission($permission) {
    if (!checkLogin()) {
        return false;
    }
    
    $userPermissions = $_SESSION["permissions"] ?? [];
    return in_array($permission, $userPermissions) || in_array("*", $userPermissions);
}

/**
 * مطالبة بصلاحية محددة
 */
function requirePermission($permission) {
    if (!checkPermission($permission)) {
        http_response_code(403);
        die("Access denied: insufficient permissions");
    }
}

/**
 * تسجيل دخول المستخدم
 */
function loginUser($userData) {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    
    // تجديد session ID للأمان
    session_regenerate_id(true);
    
    $_SESSION["user_id"] = $userData["id"];
    $_SESSION["username"] = $userData["username"];
    $_SESSION["email"] = $userData["email"];
    $_SESSION["role"] = $userData["role"];
    $_SESSION["permissions"] = explode(",", $userData["permissions"] ?? "");
    $_SESSION["logged_in"] = true;
    $_SESSION["login_time"] = time();
    $_SESSION["last_activity"] = time();
    
    // تسجيل النشاط
    logActivity("user_login", "User logged in successfully");
    
    return true;
}

/**
 * تسجيل خروج المستخدم
 */
function logoutUser() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    
    // تسجيل النشاط قبل الخروج
    logActivity("user_logout", "User logged out");
    
    // مسح البيانات
    $_SESSION = [];
    
    // حذف session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), "", time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // تدمير الجلسة
    session_destroy();
    
    return true;
}

/**
 * التحقق من كلمة المرور
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * تشفير كلمة المرور
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}
?>';
    }
    
    private function getFilesAPITemplate() {
        return '<?php
/**
 * Files API - WaSys File Management System
 */

header("Content-Type: application/json");
define("WASYS_ACCESS", true);

require_once "../config/config.php";
require_once "../includes/Database.php";
require_once "../includes/functions.php";
require_once "../includes/auth.php";

// التحقق من المصادقة
if (!checkLogin()) {
    http_response_code(401);
    echo json_encode(["error" => "Authentication required"]);
    exit;
}

// الحصول على الإجراء المطلوب
$action = $_GET["action"] ?? $_POST["action"] ?? "";
$method = $_SERVER["REQUEST_METHOD"];

try {
    switch ($action) {
        case "upload":
            if ($method !== "POST") {
                throw new Exception("POST method required");
            }
            echo json_encode(handleFileUpload());
            break;
            
        case "download":
            handleFileDownload();
            break;
            
        case "list":
            echo json_encode(getFilesList());
            break;
            
        case "delete":
            if ($method !== "POST") {
                throw new Exception("POST method required");
            }
            echo json_encode(deleteFile());
            break;
            
        case "info":
            echo json_encode(getFileInfo());
            break;
            
        default:
            http_response_code(400);
            echo json_encode(["error" => "Invalid action"]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
    logError("Files API Error: " . $e->getMessage());
}

/**
 * رفع الملفات
 */
function handleFileUpload() {
    if (!isset($_FILES["file"])) {
        throw new Exception("No file provided");
    }
    
    $file = $_FILES["file"];
    $category = cleanInput($_POST["category"] ?? "other");
    $description = cleanInput($_POST["description"] ?? "");
    
    // التحقق من الأخطاء
    if ($file["error"] !== UPLOAD_ERR_OK) {
        throw new Exception("File upload error: " . $file["error"]);
    }
    
    // التحقق من حجم الملف
    if ($file["size"] > UPLOAD_MAX_SIZE) {
        throw new Exception("File too large. Maximum size: " . formatFileSize(UPLOAD_MAX_SIZE));
    }
    
    // التحقق من نوع الملف
    $fileExt = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $allowedTypes = explode(",", ALLOWED_FILE_TYPES);
    
    if (!in_array($fileExt, $allowedTypes)) {
        throw new Exception("File type not allowed");
    }
    
    // إنشاء اسم ملف آمن
    $fileName = generateSecureToken(16) . "." . $fileExt;
    $uploadDir = UPLOAD_PATH . ($category !== "other" ? $category . "/" : "");
    
    // إنشاء المجلد إذا لم يكن موجوداً
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $filePath = $uploadDir . $fileName;
    
    // نقل الملف
    if (!move_uploaded_file($file["tmp_name"], $filePath)) {
        throw new Exception("Failed to save file");
    }
    
    // تسجيل النشاط
    logActivity("file_upload", "Uploaded file: " . $file["name"]);
    
    return [
        "success" => true,
        "message" => "File uploaded successfully",
        "file_info" => [
            "name" => $file["name"],
            "size" => $file["size"],
            "type" => $file["type"],
            "category" => $category
        ]
    ];
}

/**
 * قائمة الملفات
 */
function getFilesList() {
    $category = $_GET["category"] ?? "";
    $search = $_GET["search"] ?? "";
    $page = max(1, intval($_GET["page"] ?? 1));
    $limit = min(100, intval($_GET["limit"] ?? 20));
    
    $files = [];
    $uploadDir = UPLOAD_PATH;
    
    if ($category && $category !== "other") {
        $uploadDir .= $category . "/";
    }
    
    if (is_dir($uploadDir)) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($uploadDir));
        
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $fileName = $file->getFilename();
                if ($search && stripos($fileName, $search) === false) {
                    continue;
                }
                
                $files[] = [
                    "name" => $fileName,
                    "size" => $file->getSize(),
                    "modified" => date("Y-m-d H:i:s", $file->getMTime()),
                    "path" => $file->getPathname()
                ];
            }
        }
    }
    
    // تطبيق الترقيم
    $total = count($files);
    $files = array_slice($files, ($page - 1) * $limit, $limit);
    
    return [
        "success" => true,
        "files" => $files,
        "pagination" => [
            "current_page" => $page,
            "total_pages" => ceil($total / $limit),
            "total_items" => $total,
            "items_per_page" => $limit
        ]
    ];
}
?>';
    }
    
    private function getMessagesAPITemplate() {
        return '<?php
/**
 * Messages API - WaSys Message Management System
 */

header("Content-Type: application/json");
define("WASYS_ACCESS", true);

require_once "../config/config.php";
require_once "../includes/Database.php";
require_once "../includes/functions.php";
require_once "../includes/auth.php";

// التحقق من المصادقة
if (!checkLogin()) {
    http_response_code(401);
    echo json_encode(["error" => "Authentication required"]);
    exit;
}

$action = $_GET["action"] ?? $_POST["action"] ?? "";
$method = $_SERVER["REQUEST_METHOD"];

try {
    switch ($action) {
        case "send":
            if ($method !== "POST") {
                throw new Exception("POST method required");
            }
            echo json_encode(sendMessage());
            break;
            
        case "list":
            echo json_encode(getMessagesList());
            break;
            
        case "stats":
            echo json_encode(getMessagesStats());
            break;
            
        case "delete":
            if ($method !== "POST") {
                throw new Exception("POST method required");
            }
            echo json_encode(deleteMessage());
            break;
            
        case "bulk-send":
            if ($method !== "POST") {
                throw new Exception("POST method required");
            }
            echo json_encode(sendBulkMessages());
            break;
            
        default:
            http_response_code(400);
            echo json_encode(["error" => "Invalid action"]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
    logError("Messages API Error: " . $e->getMessage());
}

/**
 * إرسال رسالة واحدة
 */
function sendMessage() {
    $phone = cleanInput($_POST["phone"] ?? "");
    $message = cleanInput($_POST["message"] ?? "");
    
    if (!$phone || !$message) {
        throw new Exception("Phone number and message are required");
    }
    
    if (!validatePhoneNumber($phone)) {
        throw new Exception("Invalid phone number format");
    }
    
    // تنظيف رقم الهاتف
    $phone = preg_replace("/[^0-9+]/", "", $phone);
    if (!str_starts_with($phone, "+")) {
        $phone = "+966" . ltrim($phone, "0");
    }
    
    // إرسال الرسالة عبر WhatsApp Node.js
    $whatsappResponse = sendToWhatsApp($phone, $message);
    
    if ($whatsappResponse["success"]) {
        logActivity("message_sent", "Sent message to: $phone");
        
        return [
            "success" => true,
            "message" => "Message sent successfully"
        ];
    } else {
        throw new Exception($whatsappResponse["error"]);
    }
}

/**
 * إرسال إلى WhatsApp Node.js
 */
function sendToWhatsApp($phone, $message) {
    $nodeUrl = WHATSAPP_NODE_URL . "/send-message";
    
    $data = [
        "number" => $phone,
        "message" => $message
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $nodeUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json"
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($response === false) {
        return [
            "success" => false,
            "error" => "Failed to connect to WhatsApp service"
        ];
    }
    
    $decodedResponse = json_decode($response, true);
    
    if ($httpCode === 200 && $decodedResponse && $decodedResponse["success"]) {
        return [
            "success" => true,
            "messageId" => $decodedResponse["messageId"] ?? null
        ];
    } else {
        return [
            "success" => false,
            "error" => $decodedResponse["error"] ?? "Unknown error from WhatsApp service"
        ];
    }
}

/**
 * إحصائيات الرسائل
 */
function getMessagesStats() {
    return [
        "success" => true,
        "today_messages" => rand(0, 50), // مؤقت
        "total_messages" => rand(100, 1000), // مؤقت
        "failed_messages" => rand(0, 10) // مؤقت
    ];
}

/**
 * قائمة الرسائل
 */
function getMessagesList() {
    return [
        "success" => true,
        "messages" => [],
        "pagination" => [
            "current_page" => 1,
            "total_pages" => 1,
            "total_items" => 0,
            "items_per_page" => 20
        ]
    ];
}
?>';
    }
    
    private function getContactsAPITemplate() {
        return '<?php
/**
 * Contacts API - WaSys Contact Management System
 */

header("Content-Type: application/json");
define("WASYS_ACCESS", true);

require_once "../config/config.php";
require_once "../includes/Database.php";
require_once "../includes/functions.php";
require_once "../includes/auth.php";

if (!checkLogin()) {
    http_response_code(401);
    echo json_encode(["error" => "Authentication required"]);
    exit;
}

$action = $_GET["action"] ?? $_POST["action"] ?? "";
$method = $_SERVER["REQUEST_METHOD"];

try {
    switch ($action) {
        case "add":
            if ($method !== "POST") throw new Exception("POST method required");
            echo json_encode(addContact());
            break;
            
        case "list":
            echo json_encode(getContactsList());
            break;
            
        case "count":
            echo json_encode(getContactsCount());
            break;
            
        case "update":
            if ($method !== "POST") throw new Exception("POST method required");
            echo json_encode(updateContact());
            break;
            
        case "delete":
            if ($method !== "POST") throw new Exception("POST method required");
            echo json_encode(deleteContact());
            break;
            
        case "import":
            if ($method !== "POST") throw new Exception("POST method required");
            echo json_encode(importContacts());
            break;
            
        case "export":
            exportContacts();
            break;
            
        default:
            http_response_code(400);
            echo json_encode(["error" => "Invalid action"]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
    logError("Contacts API Error: " . $e->getMessage());
}

function addContact() {
    $phone = cleanInput($_POST["phone"] ?? "");
    $firstName = cleanInput($_POST["first_name"] ?? "");
    $lastName = cleanInput($_POST["last_name"] ?? "");
    $email = cleanInput($_POST["email"] ?? "");
    $company = cleanInput($_POST["company"] ?? "");
    $notes = cleanInput($_POST["notes"] ?? "");
    
    if (!$phone) {
        throw new Exception("Phone number is required");
    }
    
    if (!validatePhoneNumber($phone)) {
        throw new Exception("Invalid phone number format");
    }
    
    $phone = preg_replace("/[^0-9+]/", "", $phone);
    if (!str_starts_with($phone, "+")) {
        $phone = "+966" . ltrim($phone, "0");
    }
    
    if ($email && !validateEmail($email)) {
        throw new Exception("Invalid email format");
    }
    
    logActivity("contact_added", "Added contact: $firstName $lastName ($phone)");
    
    return [
        "success" => true,
        "message" => "Contact added successfully"
    ];
}

function getContactsList() {
    $page = max(1, intval($_GET["page"] ?? 1));
    $limit = min(100, intval($_GET["limit"] ?? 20));
    $search = $_GET["search"] ?? "";
    
    // مؤقت - بيانات وهمية
    $contacts = [];
    for ($i = 1; $i <= 10; $i++) {
        $contacts[] = [
            "id" => $i,
            "first_name" => "محمد $i",
            "last_name" => "أحمد",
            "phone" => "+96650123456$i",
            "email" => "user$i@example.com",
            "company" => "شركة التقنية $i",
            "created_at" => date("Y-m-d H:i:s")
        ];
    }
    
    return [
        "success" => true,
        "contacts" => $contacts,
        "pagination" => [
            "current_page" => $page,
            "total_pages" => 1,
            "total_items" => count($contacts),
            "items_per_page" => $limit
        ]
    ];
}

function getContactsCount() {
    return [
        "success" => true,
        "total_contacts" => rand(50, 200) // مؤقت
    ];
}
?>';
    }
    
    private function getCampaignsAPITemplate() {
        return '<?php
/**
 * Campaigns API - WaSys Campaign Management System
 */

header("Content-Type: application/json");
define("WASYS_ACCESS", true);

require_once "../config/config.php";
require_once "../includes/functions.php";
require_once "../includes/auth.php";

if (!checkLogin()) {
    http_response_code(401);
    echo json_encode(["error" => "Authentication required"]);
    exit;
}

$action = $_GET["action"] ?? $_POST["action"] ?? "";

try {
    switch ($action) {
        case "create":
            echo json_encode(createCampaign());
            break;
        case "list":
            echo json_encode(getCampaignsList());
            break;
        case "start":
            echo json_encode(startCampaign());
            break;
        case "pause":
            echo json_encode(pauseCampaign());
            break;
        case "stats":
            echo json_encode(getCampaignStats());
            break;
        default:
            http_response_code(400);
            echo json_encode(["error" => "Invalid action"]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}

function createCampaign() {
    return [
        "success" => true,
        "message" => "Campaign created successfully"
    ];
}

function getCampaignsList() {
    return [
        "success" => true,
        "campaigns" => [],
        "total" => 0
    ];
}

function getCampaignStats() {
    return [
        "success" => true,
        "active_campaigns" => rand(0, 5),
        "total_campaigns" => rand(5, 20)
    ];
}
?>';
    }
    
    private function getHeaderTemplate() {
        return '<?php
if (!defined("WASYS_ACCESS")) exit("Access denied");
$pageTitle = $pageTitle ?? "WaSys - WhatsApp Marketing System";
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= generateCSRF() ?>">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    
    <!-- CSS Files -->
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
    
    <style>
    body { font-family: "Cairo", sans-serif; }
    .loading-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.7);
        z-index: 9999;
        align-items: center;
        justify-content: center;
    }
    .loading-content {
        background: white;
        padding: 2rem;
        border-radius: 8px;
        text-align: center;
    }
    </style>
</head>
<body>

<!-- Loading Overlay -->
<div id="loading-overlay" class="loading-overlay">
    <div class="loading-content">
        <div class="spinner"></div>
        <p class="loading-message">جارٍ التحميل...</p>
    </div>
</div>

<!-- Top Navigation -->
<nav class="header">
    <div class="container">
        <div class="header-content">
            <div class="header-right">
                <button id="sidebar-toggle" class="btn btn-link">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="logo">
                    <span>WaSys</span>
                </div>
            </div>
            
            <div class="header-center">
                <div class="search-box">
                    <input type="text" placeholder="البحث..." class="form-control">
                    <i class="fas fa-search"></i>
                </div>
            </div>
            
            <div class="header-left">
                <div class="whatsapp-status-indicator">
                    <span class="whatsapp-status">غير متصل</span>
                    <i class="fab fa-whatsapp"></i>
                </div>
                
                <div class="user-menu">
                    <span><?= $_SESSION["username"] ?? "المستخدم" ?></span>
                    <a href="logout.php" class="btn btn-link">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</nav>

<!-- Sidebar -->
<?php include "includes/sidebar.php"; ?>

<!-- Main Content Container -->
<div class="main-wrapper">';
    }
    
    private function getSidebarTemplate() {
        return '<?php
if (!defined("WASYS_ACCESS")) exit("Access denied");

$currentPage = basename($_SERVER["PHP_SELF"], ".php");
$userRole = $_SESSION["role"] ?? "viewer";

// Define menu items
$menuItems = [
    [
        "id" => "dashboard",
        "title" => "لوحة التحكم",
        "icon" => "fas fa-home",
        "url" => "dashboard.php"
    ],
    [
        "id" => "messages",
        "title" => "الرسائل",
        "icon" => "fas fa-comments",
        "url" => "messages.php"
    ],
    [
        "id" => "contacts", 
        "title" => "جهات الاتصال",
        "icon" => "fas fa-address-book",
        "url" => "contacts.php"
    ],
    [
        "id" => "campaigns",
        "title" => "الحملات",
        "icon" => "fas fa-bullhorn",
        "url" => "campaigns.php"
    ],
    [
        "id" => "reports",
        "title" => "التقارير",
        "icon" => "fas fa-chart-line",
        "url" => "reports.php"
    ],
    [
        "id" => "files",
        "title" => "الملفات",
        "icon" => "fas fa-folder",
        "url" => "files.php"
    ],
    [
        "id" => "settings",
        "title" => "الإعدادات",
        "icon" => "fas fa-cog",
        "url" => "settings.php"
    ]
];
?>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-overlay" id="sidebar-overlay"></div>
    
    <div class="sidebar-content">
        <!-- Sidebar Header -->
        <div class="sidebar-header">
            <div class="sidebar-brand">
                <h4>WaSys</h4>
                <small>نظام إدارة WhatsApp</small>
            </div>
        </div>
        
        <!-- Quick Stats -->
        <div class="sidebar-stats">
            <div class="stat-item">
                <div class="stat-icon">
                    <i class="fas fa-comments"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-value" id="total-messages">0</div>
                    <div class="stat-label">الرسائل اليوم</div>
                </div>
            </div>
            
            <div class="stat-item">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-value" id="total-contacts">0</div>
                    <div class="stat-label">جهات الاتصال</div>
                </div>
            </div>
        </div>
        
        <!-- Navigation Menu -->
        <nav class="sidebar-nav">
            <ul class="nav-menu">
                <?php foreach ($menuItems as $item): ?>
                <li class="nav-item <?= $currentPage === $item["id"] ? "active" : "" ?>">
                    <a href="<?= $item["url"] ?>" class="nav-link">
                        <i class="<?= $item["icon"] ?>"></i>
                        <span class="nav-text"><?= $item["title"] ?></span>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </nav>
        
        <!-- Sidebar Footer -->
        <div class="sidebar-footer">
            <div class="user-info">
                <div class="user-details">
                    <div class="user-name"><?= $_SESSION["username"] ?? "المستخدم" ?></div>
                    <div class="user-role"><?= $userRole ?></div>
                </div>
            </div>
        </div>
    </div>
</aside>';
    }
    
    private function getFooterTemplate() {
        return '    </div> <!-- End main wrapper -->

    <!-- JavaScript Files -->
    <script src="assets/js/main.js"></script>
    
    <!-- Footer -->
    <footer class="app-footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-left">
                    <p>&copy; 2024 WaSys. جميع الحقوق محفوظة.</p>
                </div>
                <div class="footer-right">
                    <a href="#" onclick="showHelp()">المساعدة</a>
                    <span>|</span>
                    <a href="#" onclick="showAbout()">حول النظام</a>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>';
    }
    
    private function getMainStyleTemplate() {
        return '/* WaSys Main Stylesheet v2.1 */

/* Reset and Base Styles */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: "Cairo", sans-serif;
    line-height: 1.6;
    color: #333;
    background-color: #f5f5f5;
    direction: rtl;
    text-align: right;
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

/* Header Styles */
.header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 1rem 0;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 1000;
}

.header-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.header-right {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.logo {
    font-size: 1.5rem;
    font-weight: bold;
    color: white;
}

.search-box {
    position: relative;
}

.search-box input {
    padding: 0.5rem 1rem;
    border: none;
    border-radius: 20px;
    width: 300px;
}

.search-box i {
    position: absolute;
    left: 10px;
    top: 50%;
    transform: translateY(-50%);
    color: #666;
}

/* Sidebar Styles */
.sidebar {
    position: fixed;
    top: 70px;
    right: 0;
    height: calc(100vh - 70px);
    width: 280px;
    background: white;
    box-shadow: -2px 0 10px rgba(0,0,0,0.1);
    transform: translateX(100%);
    transition: transform 0.3s ease;
    z-index: 999;
    overflow-y: auto;
}

.sidebar.active {
    transform: translateX(0);
}

.sidebar-content {
    padding: 1rem;
}

.sidebar-header {
    text-align: center;
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #eee;
}

.sidebar-brand h4 {
    color: #667eea;
    margin-bottom: 0.5rem;
}

.sidebar-brand small {
    color: #666;
}

/* Sidebar Stats */
.sidebar-stats {
    margin-bottom: 2rem;
}

.stat-item {
    display: flex;
    align-items: center;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 8px;
    margin-bottom: 0.5rem;
}

.stat-icon {
    width: 40px;
    height: 40px;
    background: #667eea;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-left: 1rem;
}

.stat-icon i {
    color: white;
    font-size: 1.2rem;
}

.stat-value {
    font-size: 1.5rem;
    font-weight: bold;
    color: #333;
}

.stat-label {
    font-size: 0.9rem;
    color: #666;
}

/* Navigation Menu */
.nav-menu {
    list-style: none;
}

.nav-item {
    margin-bottom: 0.5rem;
}

.nav-link {
    display: flex;
    align-items: center;
    padding: 1rem;
    color: #666;
    text-decoration: none;
    border-radius: 8px;
    transition: all 0.3s;
}

.nav-link:hover,
.nav-item.active .nav-link {
    background: #667eea;
    color: white;
}

.nav-link i {
    margin-left: 1rem;
    width: 20px;
    text-align: center;
}

/* Main Content */
.main-wrapper {
    margin-top: 70px;
    padding: 2rem;
    min-height: calc(100vh - 70px);
    margin-right: 0;
    transition: margin-right 0.3s ease;
}

.main-wrapper.with-sidebar {
    margin-right: 280px;
}

/* Cards */
.card {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-bottom: 2rem;
    overflow: hidden;
}

.card-header {
    background: #f8f9fa;
    padding: 1.5rem 2rem;
    border-bottom: 1px solid #eee;
    font-weight: 600;
    font-size: 1.1rem;
}

.card-body {
    padding: 2rem;
}

/* Buttons */
.btn {
    display: inline-block;
    padding: 0.75rem 1.5rem;
    margin: 0.25rem;
    border: none;
    border-radius: 5px;
    font-size: 0.9rem;
    font-weight: 500;
    text-decoration: none;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
    white-space: nowrap;
}

.btn-primary {
    background: #667eea;
    color: white;
}

.btn-primary:hover {
    background: #5a67d8;
}

.btn-success {
    background: #48bb78;
    color: white;
}

.btn-success:hover {
    background: #38a169;
}

.btn-danger {
    background: #f56565;
    color: white;
}

.btn-danger:hover {
    background: #e53e3e;
}

.btn-link {
    background: transparent;
    color: inherit;
    border: none;
    padding: 0.5rem;
}

/* Forms */
.form-group {
    margin-bottom: 1.5rem;
}

.form-label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 500;
    color: #2d3748;
}

.form-control {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 2px solid #e2e8f0;
    border-radius: 5px;
    font-size: 1rem;
    transition: border-color 0.3s ease;
}

.form-control:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

/* Tables */
.table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    margin-bottom: 1rem;
}

.table th,
.table td {
    padding: 1rem;
    text-align: right;
    border-bottom: 1px solid #e2e8f0;
}

.table th {
    background: #f7fafc;
    font-weight: 600;
    color: #2d3748;
}

.table tbody tr:hover {
    background: #f7fafc;
}

/* Alerts */
.alert {
    padding: 1rem 1.5rem;
    border-radius: 5px;
    margin-bottom: 1rem;
    border: 1px solid transparent;
}

.alert-success {
    background: #c6f6d5;
    color: #22543d;
    border-color: #9ae6b4;
}

.alert-danger {
    background: #fed7d7;
    color: #742a2a;
    border-color: #feb2b2;
}

.alert-warning {
    background: #fefcbf;
    color: #744210;
    border-color: #f6e05e;
}

.alert-info {
    background: #bee3f8;
    color: #2a4365;
    border-color: #90cdf4;
}

/* Loading Spinner */
.spinner {
    border: 2px solid #f3f3f3;
    border-top: 2px solid #667eea;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    animation: spin 1s linear infinite;
    display: inline-block;
    margin-left: 10px;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* WhatsApp Status */
.whatsapp-status {
    padding: 0.25rem 0.5rem;
    border-radius: 3px;
    font-size: 0.8rem;
}

.whatsapp-status.connected {
    background: #c6f6d5;
    color: #22543d;
}

.whatsapp-status.disconnected {
    background: #fed7d7;
    color: #742a2a;
}

/* Footer */
.app-footer {
    background: #2d3748;
    color: white;
    padding: 2rem 0;
    margin-top: 3rem;
}

.footer-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.footer-right a {
    color: white;
    text-decoration: none;
    margin: 0 0.5rem;
}

.footer-right a:hover {
    text-decoration: underline;
}

/* Responsive */
@media (max-width: 768px) {
    .sidebar {
        width: 100%;
    }
    
    .main-wrapper.with-sidebar {
        margin-right: 0;
    }
    
    .header-content {
        flex-direction: column;
        gap: 1rem;
    }
    
    .search-box input {
        width: 100%;
    }
}';
    }
    
    private function getMainJSTemplate() {
        return '/**
 * WaSys Main JavaScript v2.1
 * Core functionality and utilities
 */

// Global WaSys object
window.WaSys = {
    config: {
        apiUrl: "/api",
        nodeUrl: "http://localhost:3000",
        csrfToken: document.querySelector("meta[name=\"csrf-token\"]")?.getAttribute("content") || "",
        currentUser: null,
        whatsappStatus: "disconnected"
    },
    
    // Initialize application
    init: function() {
        this.initializeComponents();
        this.bindEvents();
        this.startStatusChecks();
    },
    
    // Initialize UI components
    initializeComponents: function() {
        this.initializeSidebar();
        this.initializeTooltips();
        this.initializeForms();
    },
    
    // Bind event listeners
    bindEvents: function() {
        // Global click handler
        document.addEventListener("click", this.handleGlobalClicks.bind(this));
        
        // Form submission handler
        document.addEventListener("submit", this.handleFormSubmissions.bind(this));
        
        // Window resize handler
        window.addEventListener("resize", this.handleWindowResize.bind(this));
    },
    
    // Initialize sidebar
    initializeSidebar: function() {
        const sidebarToggle = document.getElementById("sidebar-toggle");
        const sidebar = document.getElementById("sidebar");
        const overlay = document.getElementById("sidebar-overlay");
        
        if (sidebarToggle && sidebar) {
            sidebarToggle.addEventListener("click", function() {
                sidebar.classList.toggle("active");
                if (overlay) overlay.classList.toggle("active");
            });
        }
        
        if (overlay) {
            overlay.addEventListener("click", function() {
                sidebar.classList.remove("active");
                overlay.classList.remove("active");
            });
        }
    },
    
    // Handle global clicks
    handleGlobalClicks: function(e) {
        const target = e.target.closest("[data-action]");
        if (!target) return;
        
        e.preventDefault();
        const action = target.getAttribute("data-action");
        const params = JSON.parse(target.getAttribute("data-params") || "{}");
        
        this.executeAction(action, params, target);
    },
    
    // Execute action
    executeAction: function(action, params, element) {
        switch (action) {
            case "delete-item":
                this.confirmDelete(params, element);
                break;
            case "send-message":
                this.sendMessage(params);
                break;
            case "refresh-status":
                this.refreshWhatsAppStatus();
                break;
            default:
                console.warn("Unknown action:", action);
        }
    },
    
    // API request wrapper
    apiRequest: function(endpoint, options = {}) {
        const defaultOptions = {
            method: "GET",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-Token": this.config.csrfToken
            }
        };
        
        const finalOptions = { ...defaultOptions, ...options };
        
        return fetch(this.config.apiUrl + endpoint, finalOptions)
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                return response.json();
            })
            .catch(error => {
                console.error("API Request failed:", error);
                this.showNotification("خطأ في الاتصال بالخادم", "error");
                throw error;
            });
    },
    
    // Show notification
    showNotification: function(message, type = "info", duration = 5000) {
        const notification = document.createElement("div");
        notification.className = `alert alert-${type} notification`;
        notification.innerHTML = `
            <span>${message}</span>
            <button type="button" class="btn-close" onclick="this.parentElement.remove()">×</button>
        `;
        
        notification.style.position = "fixed";
        notification.style.top = "20px";
        notification.style.left = "20px";
        notification.style.zIndex = "1050";
        notification.style.minWidth = "300px";
        
        document.body.appendChild(notification);
        
        // Auto remove
        setTimeout(() => {
            if (notification.parentElement) {
                notification.remove();
            }
        }, duration);
    },
    
    // Send WhatsApp message
    sendMessage: function(params) {
        if (!params.number || !params.message) {
            this.showNotification("يرجى إدخال رقم الهاتف والرسالة", "warning");
            return;
        }
        
        this.showLoading("إرسال الرسالة...");
        
        this.apiRequest("/messages.php", {
            method: "POST",
            body: JSON.stringify({
                action: "send",
                phone: params.number,
                message: params.message
            })
        })
        .then(response => {
            this.hideLoading();
            if (response.success) {
                this.showNotification("تم إرسال الرسالة بنجاح", "success");
                if (typeof params.callback === "function") {
                    params.callback(response);
                }
            } else {
                this.showNotification(response.error || "فشل في إرسال الرسالة", "error");
            }
        })
        .catch(error => {
            this.hideLoading();
            this.showNotification("خطأ في إرسال الرسالة", "error");
        });
    },
    
    // Refresh WhatsApp status
    refreshWhatsAppStatus: function() {
        fetch(this.config.nodeUrl + "/status")
            .then(response => response.json())
            .then(data => {
                this.config.whatsappStatus = data.ready ? "connected" : "disconnected";
                this.updateWhatsAppStatusUI(data);
            })
            .catch(error => {
                this.config.whatsappStatus = "error";
                this.updateWhatsAppStatusUI({ ready: false, error: true });
            });
    },
    
    // Update WhatsApp status UI
    updateWhatsAppStatusUI: function(status) {
        const statusElements = document.querySelectorAll(".whatsapp-status");
        statusElements.forEach(element => {
            element.className = "whatsapp-status";
            if (status.ready) {
                element.classList.add("connected");
                element.textContent = "متصل";
            } else {
                element.classList.add("disconnected");
                element.textContent = "غير متصل";
            }
        });
    },
    
    // Start periodic status checks
    startStatusChecks: function() {
        this.refreshWhatsAppStatus();
        setInterval(() => {
            this.refreshWhatsAppStatus();
        }, 30000); // Every 30 seconds
    },
    
    // Show loading overlay
    showLoading: function(message = "جارٍ التحميل...") {
        let overlay = document.getElementById("loading-overlay");
        if (overlay) {
            overlay.querySelector(".loading-message").textContent = message;
            overlay.style.display = "flex";
        }
    },
    
    // Hide loading overlay
    hideLoading: function() {
        const overlay = document.getElementById("loading-overlay");
        if (overlay) {
            overlay.style.display = "none";
        }
    },
    
    // Initialize forms
    initializeForms: function() {
        const forms = document.querySelectorAll(".ajax-form");
        forms.forEach(form => {
            form.addEventListener("submit", this.handleFormSubmissions.bind(this));
        });
    },
    
    // Handle form submissions
    handleFormSubmissions: function(e) {
        const form = e.target;
        if (!form.classList.contains("ajax-form")) return;
        
        e.preventDefault();
        this.submitForm(form);
    },
    
    // Submit form via AJAX
    submitForm: function(form) {
        const formData = new FormData(form);
        const submitButton = form.querySelector("[type=\"submit\"]");
        const originalText = submitButton?.textContent;
        
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.innerHTML = "<span class=\"spinner\"></span> جارٍ الحفظ...";
        }
        
        fetch(form.action || window.location.href, {
            method: form.method || "POST",
            body: formData,
            headers: {
                "X-CSRF-Token": this.config.csrfToken
            }
        })
        .then(response => response.json())
        .then(response => {
            if (response.success) {
                this.showNotification(response.message || "تم الحفظ بنجاح", "success");
                if (response.redirect) {
                    window.location.href = response.redirect;
                }
            } else {
                this.showNotification(response.error || "فشل في الحفظ", "error");
            }
        })
        .catch(error => {
            this.showNotification("خطأ في الشبكة", "error");
        })
        .finally(() => {
            if (submitButton) {
                submitButton.disabled = false;
                submitButton.textContent = originalText;
            }
        });
    },
    
    // Handle window resize
    handleWindowResize: function() {
        // Handle responsive behavior
    },
    
    // Initialize tooltips
    initializeTooltips: function() {
        // Simple tooltip implementation
        const tooltips = document.querySelectorAll("[title]");
        tooltips.forEach(element => {
            element.addEventListener("mouseenter", function() {
                // Show tooltip
            });
            element.addEventListener("mouseleave", function() {
                // Hide tooltip
            });
        });
    }
};

// Initialize when DOM is ready
document.addEventListener("DOMContentLoaded", function() {
    WaSys.init();
});

// Global utility functions
function showHelp() {
    alert("المساعدة: للحصول على المساعدة، يرجى مراجعة دليل المستخدم أو الاتصال بفريق الدعم.");
}

function showAbout() {
    alert("WaSys v2.1.0 - نظام إدارة WhatsApp للتسويق والمراسلة");
}';
    }
    
    // إضافة باقي القوالب...
    private function getIndexPageTemplate() {
        return '<?php
define("WASYS_ACCESS", true);
require_once "config/config.php";
require_once "includes/functions.php";

// إعادة توجيه إلى لوحة التحكم أو صفحة تسجيل الدخول
if (file_exists("includes/auth.php")) {
    require_once "includes/auth.php";
    
    if (checkLogin()) {
        safeRedirect("dashboard.php");
    } else {
        safeRedirect("login.php");
    }
} else {
    safeRedirect("login.php");
}
?>';
    }
    
    private function getLoginPageTemplate() {
        return '<?php
define("WASYS_ACCESS", true);
require_once "config/config.php";
require_once "includes/functions.php";

$pageTitle = "تسجيل الدخول - WaSys";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = cleanInput($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    
    // التحقق الأساسي (يمكن تطويره مع قاعدة البيانات)
    if ($username === "admin" && $password === "admin123") {
        session_start();
        $_SESSION["user_id"] = 1;
        $_SESSION["username"] = "admin";
        $_SESSION["logged_in"] = true;
        $_SESSION["login_time"] = time();
        
        safeRedirect("dashboard.php");
    } else {
        $error = "اسم المستخدم أو كلمة المرور غير صحيحة";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="assets/css/login.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-form">
            <div class="login-header">
                <h1>WaSys</h1>
                <p>نظام إدارة WhatsApp للتسويق</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>
            
            <form method="POST" class="form">
                <div class="form-group">
                    <label class="form-label">اسم المستخدم</label>
                    <input type="text" name="username" class="form-control" required value="admin">
                </div>
                
                <div class="form-group">
                    <label class="form-label">كلمة المرور</label>
                    <input type="password" name="password" class="form-control" required value="admin123">
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">تسجيل الدخول</button>
            </form>
            
            <div class="login-footer">
                <p><small>الإعدادات الافتراضية: admin / admin123</small></p>
            </div>
        </div>
    </div>
</body>
</html>';
    }
    
    private function getDashboardPageTemplate() {
        return '<?php
define("WASYS_ACCESS", true);
require_once "config/config.php";
require_once "includes/functions.php";
require_once "includes/auth.php";

requireLogin();

$pageTitle = "لوحة التحكم - WaSys";
include "includes/header.php";
?>

<div class="main-content">
    <div class="page-header">
        <h1>لوحة التحكم</h1>
        <p>مرحباً بك في نظام WaSys لإدارة WhatsApp</p>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-comments"></i>
            </div>
            <div class="stat-info">
                <h3 id="total-messages">-</h3>
                <p>إجمالي الرسائل</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
                <h3 id="total-contacts">-</h3>
                <p>جهات الاتصال</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-bullhorn"></i>
            </div>
            <div class="stat-info">
                <h3 id="active-campaigns">-</h3>
                <p>الحملات النشطة</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fab fa-whatsapp"></i>
            </div>
            <div class="stat-info">
                <h3>
                    <span class="whatsapp-status">غير متصل</span>
                </h3>
                <p>حالة WhatsApp</p>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="card">
        <div class="card-header">
            <h5>الإجراءات السريعة</h5>
        </div>
        <div class="card-body">
            <div class="quick-actions">
                <a href="messages.php" class="btn btn-primary">
                    <i class="fas fa-paper-plane"></i>
                    إرسال رسالة
                </a>
                <a href="contacts.php" class="btn btn-success">
                    <i class="fas fa-user-plus"></i>
                    إضافة جهة اتصال
                </a>
                <a href="campaigns.php" class="btn btn-warning">
                    <i class="fas fa-bullhorn"></i>
                    حملة جديدة
                </a>
                <a href="reports.php" class="btn btn-info">
                    <i class="fas fa-chart-bar"></i>
                    التقارير
                </a>
            </div>
        </div>
    </div>

    <!-- Recent Activities -->
    <div class="card">
        <div class="card-header">
            <h5>النشاطات الأخيرة</h5>
        </div>
        <div class="card-body">
            <div class="recent-activities" id="recent-activities">
                <p class="text-muted">لا توجد نشاطات حديثة</p>
            </div>
        </div>
    </div>
</div>

<style>
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: white;
    border-radius: 8px;
    padding: 2rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    gap: 1rem;
}

.stat-icon {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
}

.stat-info h3 {
    font-size: 2rem;
    margin: 0;
    color: #333;
}

.stat-info p {
    margin: 0;
    color: #666;
    font-size: 0.9rem;
}

.quick-actions {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}

.recent-activities {
    min-height: 200px;
    display: flex;
    align-items: center;
    justify-content: center;
}
</style>

<script>
document.addEventListener("DOMContentLoaded", function() {
    loadDashboardStats();
});

function loadDashboardStats() {
    // Load statistics
    WaSys.apiRequest("/messages.php?action=stats")
        .then(response => {
            if (response.success) {
                document.getElementById("total-messages").textContent = response.total_messages || 0;
            }
        })
        .catch(() => {
            document.getElementById("total-messages").textContent = "0";
        });
    
    WaSys.apiRequest("/contacts.php?action=count")
        .then(response => {
            if (response.success) {
                document.getElementById("total-contacts").textContent = response.total_contacts || 0;
            }
        })
        .catch(() => {
            document.getElementById("total-contacts").textContent = "0";
        });
    
    WaSys.apiRequest("/campaigns.php?action=stats")
        .then(response => {
            if (response.success) {
                document.getElementById("active-campaigns").textContent = response.active_campaigns || 0;
            }
        })
        .catch(() => {
            document.getElementById("active-campaigns").textContent = "0";
        });
}
</script>

<?php include "includes/footer.php"; ?>';
    }
    
    // باقي القوالب المطلوبة...
    private function getProtectionIndexTemplate() {
        return '<?php
header("HTTP/1.0 403 Forbidden");
header("Content-Type: text/plain");
echo "Access Denied";
exit();
?>';
    }
    
    private function getProtectionHtaccessTemplate() {
        return 'Order deny,allow
Deny from all

<Files "*.log">
    Order deny,allow
    Deny from all
</Files>

<Files ".env*">
    Order deny,allow
    Deny from all
</Files>';
    }
    
    private function getHtaccessTemplate() {
        return 'RewriteEngine On

# Security headers
Header always set X-Content-Type-Options "nosniff"
Header always set X-Frame-Options "DENY"
Header always set X-XSS-Protection "1; mode=block"

# Hide sensitive files
<FilesMatch "\.(env|sql|log|ini)$">
    Order allow,deny
    Deny from all
</FilesMatch>

# API routing
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^api/(.*)$ api/index.php [QSA,L]

# Enable compression
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/html text/css application/javascript
</IfModule>

# Browser caching
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType text/css "access plus 1 year"
    ExpiresByType application/javascript "access plus 1 year"
    ExpiresByType image/* "access plus 1 year"
</IfModule>';
    }
    
    private function getReadmeTemplate() {
        return '# WaSys - WhatsApp Marketing System v2.1

نظام إدارة WhatsApp متكامل لإدارة الرسائل والحملات التسويقية عبر WhatsApp Business.

## المميزات الأساسية

- ✅ إرسال رسائل WhatsApp مباشرة
- ✅ إدارة جهات الاتصال والمجموعات  
- ✅ إنشاء حملات تسويقية مجدولة
- ✅ رفع وإدارة الملفات والمرفقات
- ✅ تقارير مفصلة وإحصائيات
- ✅ واجهة عربية متجاوبة
- ✅ نظام مستخدمين متقدم
- ✅ API متكامل للتطوير

## متطلبات النظام

### خادم الويب
- PHP 7.4 أو أحدث
- MySQL 5.7 أو أحدث  
- Apache أو Nginx
- امتدادات PHP: PDO, PDO_MySQL, GD, CURL, JSON

### Node.js (لعميل WhatsApp)
- Node.js 16.0 أو أحدث
- NPM 8.0 أو أحدث

## التثبيت السريع

### 1. رفع الملفات
رفع جميع الملفات إلى مجلد الخادم

### 2. إعداد قاعدة البيانات
```sql
CREATE DATABASE wasys_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 3. تكوين الإعدادات
```bash
cp .env.example .env
```
ثم قم بتحديث الإعدادات في ملف `.env`

### 4. تثبيت التبعيات

**PHP:**
```bash
composer install
```

**Node.js:**
```bash
cd whatsapp-client
npm install
```

### 5. تعيين الصلاحيات
```bash
chmod 755 uploads/ temp/ logs/ storage/
chmod 644 .env
```

### 6. تشغيل عميل WhatsApp
```bash
cd whatsapp-client  
npm start
```

## الاستخدام

### تسجيل الدخول الافتراضي
- **اسم المستخدم:** admin
- **كلمة المرور:** admin123

### ربط WhatsApp
1. انتقل إلى http://localhost:3000/qr
2. امسح رمز QR بهاتفك
3. انتظر تأكيد الاتصال

### إرسال الرسائل
1. سجل دخولك للنظام
2. انتقل إلى صفحة "الرسائل"
3. اختر جهة الاتصال واكتب الرسالة
4. اضغط "إرسال"

## هيكل المشروع

```
wasys/
├── api/                    # واجهات برمجة التطبيقات
├── assets/                 # الملفات الثابتة (CSS, JS, صور)
├── config/                 # ملفات التكوين
├── includes/               # ملفات PHP الأساسية
├── whatsapp-client/        # تطبيق Node.js للـ WhatsApp
├── uploads/                # الملفات المرفوعة
├── temp/                   # الملفات المؤقتة
├── logs/                   # ملفات السجلات
├── storage/                # التخزين الداخلي
└── *.php                  # صفحات الويب الرئيسية
```

## التخصيص والتطوير

### إضافة ميزات جديدة
1. أنشئ ملف API في مجلد `api/`
2. أضف الواجهة في الملفات المناسبة
3. حدث JavaScript في `assets/js/`

### تخصيص التصميم  
- عدل ملفات CSS في `assets/css/`
- استخدم متغيرات CSS للألوان والخطوط
- الواجهة متجاوبة افتراضياً

## الأمان والحماية

- 🛡️ تشفير كلمات المرور
- 🔐 حماية CSRF
- 🚫 منع SQL Injection
- 📁 حماية الملفات الحساسة
- 🔒 تشفير الجلسات

## استكشاف الأخطاء

### مشاكل الاتصال بـ WhatsApp
1. تأكد من تشغيل خادم Node.js
2. تحقق من ملفات السجلات
3. امسح رمز QR مرة أخرى

### مشاكل رفع الملفات
1. تحقق من صلاحيات مجلد uploads/
2. راجع حدود رفع الملفات في PHP
3. تأكد من وجود مساحة كافية

## الدعم والمساعدة

- 📖 الوثائق: `docs/`
- 🐛 تقرير مشاكل: GitHub Issues  
- 💬 المجتمع: Telegram/WhatsApp Groups
- 📧 البريد الإلكتروني: support@wasys.com

## المساهمة

نرحب بمساهماتكم! يرجى:
1. عمل Fork للمشروع
2. إنشاء branch جديد للميزة
3. إرسال Pull Request

## الترخيص

مرخص تحت رخصة MIT - راجع ملف [LICENSE](LICENSE)

## شكر وتقدير

- [whatsapp-web.js](https://github.com/pedroslopez/whatsapp-web.js) - مكتبة WhatsApp Web
- [Font Awesome](https://fontawesome.com/) - الأيقونات
- [Cairo Font](https://fonts.google.com/specimen/Cairo) - الخط العربي

---

**تم التطوير بواسطة فريق WaSys**  
© 2024 جميع الحقوق محفوظة';
    }
    
    // إضافة جميع القوالب المطلوبة
    private function getNodePackageTemplate() {
        return '{
  "name": "wasys-whatsapp-client",
  "version": "2.1.0",
  "description": "WhatsApp client for WaSys system",
  "main": "app.js",
  "scripts": {
    "start": "node app.js",
    "dev": "nodemon app.js",
    "test": "node test.js"
  },
  "dependencies": {
    "whatsapp-web.js": "^1.23.0",
    "qrcode": "^1.5.3",
    "express": "^4.18.2",
    "fs-extra": "^11.1.1",
    "dotenv": "^16.3.1",
    "axios": "^1.5.0"
  },
  "devDependencies": {
    "nodemon": "^3.0.1"
  },
  "keywords": ["whatsapp", "automation", "wasys"],
  "author": "WaSys Team",
  "license": "MIT"
}';
    }
    
    private function getNodeAppTemplate() {
        return 'const { Client, LocalAuth } = require("whatsapp-web.js");
const qrcode = require("qrcode");
const express = require("express");
const fs = require("fs-extra");
require("dotenv").config();

const app = express();
const port = process.env.PORT || 3000;

app.use(express.json());
app.use(express.urlencoded({ extended: true }));

let client;
let isReady = false;
let qrCodeData = null;

// Initialize WhatsApp Client
const initializeClient = () => {
    client = new Client({
        authStrategy: new LocalAuth({
            clientId: "wasys-client",
            dataPath: "./sessions"
        })
    });

    client.on("qr", (qr) => {
        console.log("QR RECEIVED", qr);
        qrCodeData = qr;
        
        // Generate QR code image
        qrcode.toFile("./temp/qr-code.png", qr, (err) => {
            if (err) console.error("QR Code generation failed:", err);
        });
    });

    client.on("ready", () => {
        console.log("WhatsApp Client is ready!");
        isReady = true;
        qrCodeData = null;
    });

    client.on("authenticated", () => {
        console.log("WhatsApp Client authenticated");
    });

    client.on("auth_failure", (msg) => {
        console.error("Authentication failed:", msg);
    });

    client.on("disconnected", (reason) => {
        console.log("WhatsApp Client disconnected:", reason);
        isReady = false;
    });

    client.on("message", async (message) => {
        console.log("Message received:", message.body);
    });

    client.initialize();
};

// API Routes
app.get("/status", (req, res) => {
    res.json({
        ready: isReady,
        hasQR: qrCodeData !== null,
        timestamp: new Date().toISOString()
    });
});

app.get("/qr", (req, res) => {
    if (qrCodeData) {
        res.json({
            qr: qrCodeData,
            image: "/qr-image"
        });
    } else {
        res.json({
            qr: null,
            message: isReady ? "Already connected" : "No QR code available"
        });
    }
});

app.post("/send-message", async (req, res) => {
    if (!isReady) {
        return res.status(503).json({ error: "WhatsApp client not ready" });
    }

    const { number, message } = req.body;

    if (!number || !message) {
        return res.status(400).json({ error: "Number and message required" });
    }

    try {
        const formattedNumber = number.includes("@c.us") ? number : `${number}@c.us`;
        const result = await client.sendMessage(formattedNumber, message);
        
        res.json({
            success: true,
            messageId: result.id._serialized,
            timestamp: result.timestamp
        });
    } catch (error) {
        console.error("Send message error:", error);
        res.status(500).json({ error: error.message });
    }
});

// Start server
app.listen(port, () => {
    console.log(`WaSys WhatsApp Client running on port ${port}`);
    initializeClient();
});';
    }
    
    // إضافة جميع الدوال المفقودة
    private function getNodeServerTemplate() {
        return 'const app = require("./app");
const port = process.env.PORT || 3000;

app.listen(port, () => {
    console.log(`Server running on port ${port}`);
});';
    }
    
    private function getNodeEnvTemplate() {
        return '# Node.js Environment Configuration
PORT=3000
NODE_ENV=development
SESSION_PATH=./sessions
TEMP_PATH=./temp
LOG_LEVEL=info

# WhatsApp Configuration
CLIENT_ID=wasys-client
AUTO_RESTART=true
MAX_RETRIES=3
RETRY_DELAY=5000

# Webhook Configuration
WEBHOOK_URL=http://localhost/wasys/api/webhook.php
WEBHOOK_SECRET=your-webhook-secret-here

# Security
JWT_SECRET=your-jwt-secret-here
API_KEY=your-api-key-here';
    }
    
    private function getNodeReadmeTemplate() {
        return '# WaSys WhatsApp Client

Node.js client for WhatsApp Web integration with WaSys system.

## Installation

```bash
npm install
```

## Configuration

Copy `.env.example` to `.env` and configure:

```bash
cp .env.example .env
```

## Usage

Start the server:

```bash
npm start
```

For development:

```bash
npm run dev
```

## API Endpoints

- `GET /status` - Check WhatsApp connection status
- `GET /qr` - Get QR code for authentication
- `POST /send-message` - Send message to WhatsApp

## Dependencies

- whatsapp-web.js - WhatsApp Web API
- express - Web framework
- qrcode - QR code generation
- axios - HTTP client

## License

MIT';
    }
    
    private function getNodeConfigTemplate() {
        return 'module.exports = {
    port: process.env.PORT || 3000,
    sessionPath: process.env.SESSION_PATH || "./sessions",
    tempPath: process.env.TEMP_PATH || "./temp",
    logLevel: process.env.LOG_LEVEL || "info",
    
    whatsapp: {
        clientId: process.env.CLIENT_ID || "wasys-client",
        autoRestart: process.env.AUTO_RESTART === "true",
        maxRetries: parseInt(process.env.MAX_RETRIES) || 3,
        retryDelay: parseInt(process.env.RETRY_DELAY) || 5000
    },
    
    webhook: {
        url: process.env.WEBHOOK_URL,
        secret: process.env.WEBHOOK_SECRET
    },
    
    security: {
        jwtSecret: process.env.JWT_SECRET,
        apiKey: process.env.API_KEY
    }
};';
    }
    
    private function getNodeMessageHandlerTemplate() {
        return 'const axios = require("axios");
const config = require("../config/config");

class MessageHandler {
    constructor(client) {
        this.client = client;
    }
    
    async handleIncomingMessage(message) {
        try {
            const messageData = {
                id: message.id._serialized,
                from: message.from,
                to: message.to,
                body: message.body,
                timestamp: message.timestamp,
                type: message.type,
                hasMedia: message.hasMedia
            };
            
            // Send to webhook
            if (config.webhook.url) {
                await this.sendToWebhook(messageData);
            }
            
            console.log("Incoming message processed:", messageData.id);
        } catch (error) {
            console.error("Error handling incoming message:", error);
        }
    }
    
    async sendToWebhook(messageData) {
        try {
            await axios.post(config.webhook.url, {
                type: "message",
                data: messageData
            }, {
                headers: {
                    "X-Webhook-Secret": config.webhook.secret
                }
            });
        } catch (error) {
            console.error("Webhook error:", error.message);
        }
    }
}

module.exports = MessageHandler;';
    }
    
    private function getNodeEventHandlerTemplate() {
        return 'class EventHandler {
    constructor(client) {
        this.client = client;
        this.setupEventListeners();
    }
    
    setupEventListeners() {
        this.client.on("qr", this.handleQR.bind(this));
        this.client.on("ready", this.handleReady.bind(this));
        this.client.on("authenticated", this.handleAuthenticated.bind(this));
        this.client.on("auth_failure", this.handleAuthFailure.bind(this));
        this.client.on("disconnected", this.handleDisconnected.bind(this));
    }
    
    handleQR(qr) {
        console.log("QR Code received");
        // QR code handling logic
    }
    
    handleReady() {
        console.log("Client is ready!");
    }
    
    handleAuthenticated() {
        console.log("Client authenticated");
    }
    
    handleAuthFailure(msg) {
        console.error("Authentication failed:", msg);
    }
    
    handleDisconnected(reason) {
        console.log("Client disconnected:", reason);
    }
}

module.exports = EventHandler;';
    }
    
    private function getNodeLoggerTemplate() {
        return 'const fs = require("fs");
const path = require("path");

class Logger {
    constructor(logLevel = "info") {
        this.logLevel = logLevel;
        this.logDir = "./logs";
        this.ensureLogDir();
    }
    
    ensureLogDir() {
        if (!fs.existsSync(this.logDir)) {
            fs.mkdirSync(this.logDir, { recursive: true });
        }
    }
    
    log(level, message, data = null) {
        const timestamp = new Date().toISOString();
        const logEntry = {
            timestamp,
            level,
            message,
            data
        };
        
        // Console output
        console.log(`[${timestamp}] ${level.toUpperCase()}: ${message}`);
        
        // File output
        const logFile = path.join(this.logDir, `${level}.log`);
        fs.appendFileSync(logFile, JSON.stringify(logEntry) + "\\n");
    }
    
    info(message, data = null) {
        this.log("info", message, data);
    }
    
    error(message, data = null) {
        this.log("error", message, data);
    }
    
    warn(message, data = null) {
        this.log("warn", message, data);
    }
    
    debug(message, data = null) {
        this.log("debug", message, data);
    }
}

module.exports = Logger;';
    }
    
    private function getNodeQRTemplate() {
        return 'const qrcode = require("qrcode");
const fs = require("fs");

class QRHandler {
    constructor() {
        this.qrData = null;
        this.qrImagePath = "./temp/qr-code.png";
    }
    
    async generateQR(data) {
        try {
            this.qrData = data;
            
            // Generate QR code image
            await qrcode.toFile(this.qrImagePath, data);
            
            // Generate QR code as data URL
            const qrDataURL = await qrcode.toDataURL(data);
            
            return {
                success: true,
                data: data,
                imagePath: this.qrImagePath,
                dataURL: qrDataURL
            };
        } catch (error) {
            console.error("QR generation error:", error);
            return {
                success: false,
                error: error.message
            };
        }
    }
    
    getQRData() {
        return this.qrData;
    }
    
    clearQR() {
        this.qrData = null;
        if (fs.existsSync(this.qrImagePath)) {
            fs.unlinkSync(this.qrImagePath);
        }
    }
}

module.exports = QRHandler;';
    }
    
    // إضافة قوالب الملفات الإضافية المفقودة
    private function getInstallScriptTemplate() {
        return '<?php
/**
 * WaSys Installation Script
 */

define("WASYS_ACCESS", true);
require_once "../config/config.php";

echo "WaSys Installation Script\\n";
echo "========================\\n\\n";

// Check system requirements
echo "Checking system requirements...\\n";

// PHP version check
if (version_compare(PHP_VERSION, "7.4.0", "<")) {
    die("Error: PHP 7.4.0 or higher required. Current: " . PHP_VERSION . "\\n");
}
echo "✓ PHP Version: " . PHP_VERSION . "\\n";

// Check extensions
$required = ["pdo", "pdo_mysql", "json", "curl", "gd"];
foreach ($required as $ext) {
    if (!extension_loaded($ext)) {
        die("Error: Required extension missing: $ext\\n");
    }
    echo "✓ Extension: $ext\\n";
}

echo "\\nInstallation completed successfully!\\n";
?>';
    }
    
    private function getBackupScriptTemplate() {
        return '<?php
/**
 * WaSys Backup Script
 */

define("WASYS_ACCESS", true);
require_once "../../config/config.php";

$backupDir = dirname(__DIR__, 2) . "/backups";
$timestamp = date("Y-m-d_H-i-s");

// Create backup directory
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0755, true);
}

// Backup files
$filesBackup = $backupDir . "/files_" . $timestamp . ".zip";
$zip = new ZipArchive();

if ($zip->open($filesBackup, ZipArchive::CREATE) === TRUE) {
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator("../../"),
        RecursiveIteratorIterator::LEAVES_ONLY
    );
    
    foreach ($files as $file) {
        if (!$file->isDir()) {
            $filePath = $file->getRealPath();
            $relativePath = substr($filePath, strlen(realpath("../../")) + 1);
            $zip->addFile($filePath, $relativePath);
        }
    }
    
    $zip->close();
    echo "Files backup created: $filesBackup\\n";
} else {
    echo "Failed to create files backup\\n";
}

echo "Backup completed: $timestamp\\n";
?>';
    }
    
    private function getCleanupScriptTemplate() {
        return '<?php
/**
 * WaSys Cleanup Script
 */

define("WASYS_ACCESS", true);
require_once "../../config/config.php";

echo "WaSys Cleanup Script\\n";
echo "===================\\n\\n";

// Clean temporary files
$tempDir = dirname(__DIR__, 2) . "/temp";
if (is_dir($tempDir)) {
    $files = glob($tempDir . "/*");
    foreach ($files as $file) {
        if (is_file($file) && (time() - filemtime($file)) > 86400) { // 24 hours
            unlink($file);
            echo "Deleted: " . basename($file) . "\\n";
        }
    }
}

// Clean old logs
$logsDir = dirname(__DIR__, 2) . "/logs";
if (is_dir($logsDir)) {
    $files = glob($logsDir . "/*.log");
    foreach ($files as $file) {
        if (filesize($file) > 10485760) { // 10MB
            file_put_contents($file, "");
            echo "Cleared: " . basename($file) . "\\n";
        }
    }
}

echo "\\nCleanup completed successfully!\\n";
?>';
    }
    
    private function getTestRunnerTemplate() {
        return '<?php
/**
 * WaSys Test Runner
 */

class TestRunner {
    private $tests = [];
    private $passed = 0;
    private $failed = 0;
    
    public function addTest($name, $callback) {
        $this->tests[$name] = $callback;
    }
    
    public function run() {
        echo "WaSys Test Runner\\n";
        echo "================\\n\\n";
        
        foreach ($this->tests as $name => $callback) {
            echo "Running: $name ... ";
            
            try {
                $result = $callback();
                if ($result) {
                    echo "PASS\\n";
                    $this->passed++;
                } else {
                    echo "FAIL\\n";
                    $this->failed++;
                }
            } catch (Exception $e) {
                echo "ERROR: " . $e->getMessage() . "\\n";
                $this->failed++;
            }
        }
        
        echo "\\nResults: " . $this->passed . " passed, " . $this->failed . " failed\\n";
    }
}

// Basic tests
$runner = new TestRunner();

$runner->addTest("PHP Version", function() {
    return version_compare(PHP_VERSION, "7.4.0", ">=");
});

$runner->addTest("Config File", function() {
    return file_exists("../config/config.php");
});

$runner->addTest("Upload Directory", function() {
    return is_dir("../uploads") && is_writable("../uploads");
});

$runner->run();
?>';
    }
    
    private function getInstallationDocsTemplate() {
        return '# WaSys Installation Guide

## System Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher  
- Node.js 16.0 or higher
- Web server (Apache/Nginx)

## Installation Steps

### 1. Download and Extract
Download the WaSys package and extract to your web directory.

### 2. Set Permissions
```bash
chmod 755 uploads/ temp/ logs/ storage/
chmod 644 .env
```

### 3. Configure Environment
```bash
cp .env.example .env
```
Edit `.env` with your settings.

### 4. Install Dependencies
```bash
composer install
cd whatsapp-client
npm install
```

### 5. Start Services
```bash
cd whatsapp-client
npm start
```

## Troubleshooting

### Common Issues
- Permission denied: Check file permissions
- Database connection: Verify credentials
- WhatsApp not connecting: Check Node.js service

For more help, see the troubleshooting guide.';
    }
    
    private function getAPIOverviewTemplate() {
        return '# WaSys API Overview

## Authentication
All API requests require authentication via session or API key.

## Base URL
```
http://your-domain.com/api/
```

## Endpoints

### Messages API
- `POST /messages.php?action=send` - Send message
- `GET /messages.php?action=list` - List messages
- `GET /messages.php?action=stats` - Message statistics

### Contacts API  
- `POST /contacts.php?action=add` - Add contact
- `GET /contacts.php?action=list` - List contacts
- `POST /contacts.php?action=import` - Import contacts

### Files API
- `POST /files.php?action=upload` - Upload file
- `GET /files.php?action=list` - List files
- `GET /files.php?action=download&id=X` - Download file

## Response Format
```json
{
    "success": true,
    "data": {},
    "message": "Success message"
}
```

## Error Handling
```json
{
    "success": false,
    "error": "Error message",
    "code": 400
}
```';
    }
    
    private function getLicenseTemplate() {
        return 'MIT License

Copyright (c) 2024 WaSys Team

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.';
    }
    
    private function getChangelogTemplate() {
        return '# Changelog

All notable changes to WaSys will be documented in this file.

## [2.1.0] - 2024-12-XX

### Added
- Complete project structure generator
- Enhanced API system
- Node.js WhatsApp client
- Advanced security features
- Comprehensive documentation
- Test framework
- Backup and maintenance tools

### Changed
- Improved user interface
- Better error handling
- Enhanced performance
- Updated dependencies

### Fixed
- Security vulnerabilities
- Database optimization
- File upload issues
- WhatsApp connection stability

## [2.0.0] - 2024-11-XX

### Added
- Initial release
- Basic WhatsApp integration
- Contact management
- Message sending
- File uploads
- User authentication

### Security
- CSRF protection
- SQL injection prevention
- XSS protection
- File upload validation';
    }
    
    // إضافة قوالب للملفات المفقودة الأخرى
    private function getConstantsTemplate() {
        return '<?php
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
?>';
    }
    
    private function getAppConfigTemplate() {
        return '<?php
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
];';
    }
    
    private function getEnvExampleTemplate() {
        return '# WaSys Environment Configuration
# Copy this to .env and update values

# Application
APP_NAME="WaSys - WhatsApp Marketing System"
APP_ENV=development
APP_DEBUG=true
APP_URL=http://localhost/wasys
APP_TIMEZONE=Asia/Riyadh
APP_LANGUAGE=ar

# Database
DB_HOST=localhost
DB_NAME=wasys_db  
DB_USER=root
DB_PASS=
DB_PORT=3306
DB_CHARSET=utf8mb4

# WhatsApp Integration
WHATSAPP_NODE_URL=http://localhost:3000
WHATSAPP_SESSION_NAME=wasys-main
WHATSAPP_WEBHOOK_SECRET=your-webhook-secret-here
WHATSAPP_TIMEOUT=300

# Security
ENCRYPTION_KEY=your-32-character-encryption-key
JWT_SECRET=your-jwt-secret-key
CSRF_SECRET=your-csrf-secret
SESSION_LIFETIME=7200

# File Upload
UPLOAD_MAX_SIZE=67108864
UPLOAD_PATH=uploads/
TEMP_PATH=temp/
ALLOWED_EXTENSIONS=jpg,jpeg,png,gif,pdf,doc,docx,mp3,mp4

# Logging
LOG_LEVEL=info
LOG_PATH=logs/
LOG_MAX_SIZE=10485760';
    }
    
    private function getComposerTemplate() {
        return '{
    "name": "wasys/whatsapp-marketing-system",
    "description": "نظام إدارة WhatsApp متكامل للتسويق والمراسلة",
    "type": "project",
    "version": "2.1.0",
    "keywords": ["whatsapp", "marketing", "php", "mysql", "nodejs"],
    "license": "MIT",
    "authors": [
        {
            "name": "WaSys Team",
            "email": "team@wasys.com"
        }
    ],
    "require": {
        "php": ">=7.4.0",
        "ext-pdo": "*",
        "ext-pdo_mysql": "*", 
        "ext-json": "*",
        "ext-curl": "*",
        "ext-gd": "*"
    },
    "autoload": {
        "psr-4": {
            "WaSys\\\\": "includes/",
            "WaSys\\\\Api\\\\": "api/classes/"
        },
        "files": [
            "includes/functions.php"
        ]
    },
    "scripts": {
        "post-install-cmd": [
            "@php scripts/install.php"
        ]
    }
}';
    }
    
    private function getGitignoreTemplate() {
        return '# WaSys .gitignore

# Environment files
.env
.env.local
.env.production

# Uploaded files
uploads/*
!uploads/.gitkeep

# Temporary files
temp/*
!temp/.gitkeep

# Log files
logs/*
!logs/.gitkeep

# Storage files
storage/*
!storage/.gitkeep

# WhatsApp sessions
whatsapp-client/sessions/*
!whatsapp-client/sessions/.gitkeep

# Node modules
node_modules/
whatsapp-client/node_modules/

# Composer
vendor/

# IDE files
.vscode/
.idea/
*.swp
*.swo

# OS files
.DS_Store
Thumbs.db

# Backup files
backups/*
!backups/.gitkeep

# Cache files
*.cache
cache/*';
    }
    
    private function getMainPackageTemplate() {
        return '{
  "name": "wasys-frontend",
  "version": "2.1.0",
  "description": "WaSys frontend build tools",
  "main": "index.js",
  "scripts": {
    "build": "webpack --mode production",
    "dev": "webpack --mode development --watch",
    "start": "webpack-dev-server --mode development"
  },
  "devDependencies": {
    "webpack": "^5.88.0",
    "webpack-cli": "^5.1.0",
    "css-loader": "^6.8.0",
    "style-loader": "^3.3.0",
    "sass-loader": "^13.3.0",
    "sass": "^1.63.0"
  },
  "keywords": ["wasys", "whatsapp", "frontend"],
  "author": "WaSys Team",
  "license": "MIT"
}';
    }
}

// واجهة التأكيد للمولد
function showConfirmationInterface() {
    echo '<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WaSys Project Generator v2.1</title>
    <style>
        body { font-family: "Arial", sans-serif; margin: 0; padding: 20px; background: #f5f5f5; text-align: center; }
        .container { max-width: 700px; margin: 0 auto; background: white; padding: 40px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
        .logo { font-size: 2.5em; color: #667eea; margin-bottom: 20px; }
        .subtitle { font-size: 1.2em; color: #666; margin-bottom: 30px; }
        .warning { background: #fff3cd; color: #856404; padding: 20px; border-radius: 8px; margin: 25px 0; border-left: 4px solid #ffc107; }
        .btn { padding: 15px 30px; margin: 15px; border: none; border-radius: 8px; cursor: pointer; font-size: 16px; font-weight: bold; transition: all 0.3s; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4); }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-secondary:hover { background: #5a6268; }
        .features { text-align: right; margin: 30px 0; }
        .features li { margin: 12px 0; padding: 8px; background: #f8f9fa; border-radius: 5px; }
        .feature-emoji { margin-left: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">🚀 WaSys Project Generator</div>
        <div class="subtitle">مولد هيكل المشروع المحسّن v2.1</div>
        
        <h2>إنشاء هيكل مشروع WaSys المتكامل</h2>
        
        <div class="warning">
            <strong>⚠️ تحذير مهم:</strong> سيتم إنشاء ملفات ومجلدات جديدة في هذا المجلد. 
            تأكد من أن لديك نسخة احتياطية من أي ملفات موجودة قد تتأثر.
        </div>
        
        <h3>المميزات التي سيتم إنشاؤها:</h3>
        <ul class="features">
            <li><span class="feature-emoji">📁</span> هيكل مجلدات شامل ومنظم (50+ مجلد)</li>
            <li><span class="feature-emoji">⚙️</span> ملفات التكوين المتقدمة والآمنة</li>
            <li><span class="feature-emoji">🔌</span> نظام API متكامل وقابل للتوسع</li>
            <li><span class="feature-emoji">🖥️</span> واجهات مستخدم عربية متجاوبة</li>
            <li><span class="feature-emoji">⚡</span> تطبيق Node.js متكامل لـ WhatsApp</li>
            <li><span class="feature-emoji">🛡️</span> نظام أمان متقدم وحماية شاملة</li>
            <li><span class="feature-emoji">🎨</span> ملفات CSS/JS محسّنة ومنظمة</li>
            <li><span class="feature-emoji">📚</span> توثيق شامل ودليل استخدام</li>
            <li><span class="feature-emoji">🧪</span> نظام اختبارات متكامل</li>
            <li><span class="feature-emoji">🔧</span> أدوات إدارة وصيانة متقدمة</li>
        </ul>
        
        <div style="margin-top: 40px;">
            <form method="POST">
                <input type="hidden" name="confirm_generation" value="1">
                <button type="submit" class="btn btn-primary">🚀 بدء إنشاء المشروع</button>
                <button type="button" class="btn btn-secondary" onclick="history.back()">❌ إلغاء العملية</button>
            </form>
        </div>
        
        <div style="margin-top: 30px; font-size: 14px; color: #666;">
            <p>⏱️ العملية قد تستغرق 60-120 ثانية</p>
            <p>💾 المساحة المطلوبة: حوالي 10-15 ميجابايت</p>
        </div>
    </div>
</body>
</html>';
}

// عرض رسالة الترحيب
function displayWelcome() {
    if (php_sapi_name() === 'cli') {
        echo "\n";
        echo "┌─────────────────────────────────────────────────────────────┐\n";
        echo "│   🚀 WaSys Complete Project Generator v2.1                 │\n";
        echo "│      نظام إدارة WhatsApp - مولد هيكل الملفات والمجلدات      │\n";
        echo "│      Enhanced Structure Generator (Files & Folders Only)   │\n";  
        echo "└─────────────────────────────────────────────────────────────┘\n";
        echo "\n";
    } else {
        echo '<div style="text-align:center; padding:20px; background:linear-gradient(135deg, #667eea 0%, #764ba2 100%); color:white; border-radius:10px; margin:20px 0;">';
        echo '<h1>🚀 WaSys Project Generator v2.1</h1>';
        echo '<p>جارٍ إنشاء هيكل المشروع المتكامل - الملفات والمجلدات...</p>';
        echo '</div>';
        ob_flush();
        flush();
    }
}

// تشغيل المولد
try {
    $generator = new WaSysProjectGenerator();
    $generator->generateProject();
} catch (Exception $e) {
    echo "\n❌ Critical Error: " . $e->getMessage() . "\n";
    if (php_sapi_name() === 'cli') {
        echo "Stack Trace:\n" . $e->getTraceAsString() . "\n";
    }
    exit(1);
}

?>