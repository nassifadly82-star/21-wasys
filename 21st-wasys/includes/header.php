<?php
/**
 * WaSys Header Component
 * 
 * شريط العلوي مع الإشعارات والبحث وإعدادات المستخدم
 * يدعم التنبيهات الفورية ومعلومات النظام
 * 
 * @package WaSys
 * @author WaSys Team
 * @version 1.0
 */

// منع الوصول المباشر
if (!defined('WASYS_SECURE')) {
    die('Direct access not allowed');
}

// التأكد من تسجيل الدخول
if (!isLoggedIn()) {
    return;
}

$currentUser = getCurrentUser();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

// جلب الإشعارات غير المقروءة
$unreadNotifications = getUnreadNotifications();
$systemAlerts = getSystemAlerts();
?>

<header class="main-header" id="mainHeader">
    <!-- شريط علوي للحالة -->
    <div class="status-bar">
        <div class="status-left">
            <!-- حالة الاتصال -->
            <div class="connection-status">
                <span class="status-indicator online" id="connectionStatus" title="متصل"></span>
                <span class="status-text">النظام متصل</span>
            </div>
            
            <!-- معلومات الخادم -->
            <div class="server-info">
                <i class="fas fa-server"></i>
                <span id="serverTime"><?php echo date('Y-m-d H:i:s'); ?></span>
            </div>
        </div>
        
        <div class="status-right">
            <!-- تنبيهات النظام -->
            <?php if (!empty($systemAlerts)): ?>
            <div class="system-alerts">
                <?php foreach ($systemAlerts as $alert): ?>
                <div class="alert alert-<?php echo $alert['type']; ?>">
                    <i class="fas fa-<?php echo getAlertIcon($alert['type']); ?>"></i>
                    <span><?php echo htmlspecialchars($alert['message']); ?></span>
                    <button class="alert-close" data-alert-id="<?php echo $alert['id']; ?>">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <!-- معلومات الاستخدام -->
            <div class="usage-info">
                <span class="usage-item">
                    <i class="fas fa-memory"></i>
                    <span id="memoryUsage"><?php echo getMemoryUsage(); ?></span>
                </span>
                <span class="usage-item">
                    <i class="fas fa-users"></i>
                    <span id="activeUsers"><?php echo getActiveUsersCount(); ?></span>
                </span>
            </div>
        </div>
    </div>

    <!-- الشريط الرئيسي -->
    <div class="header-main">
        <div class="header-left">
            <!-- زر القائمة للموبايل -->
            <button class="mobile-menu-toggle" id="mobileMenuToggle">
                <i class="fas fa-bars"></i>
            </button>
            
            <!-- مسار التنقل -->
            <nav class="breadcrumb">
                <ol class="breadcrumb-list">
                    <li class="breadcrumb-item">
                        <a href="<?php echo APP_URL; ?>/dashboard.php">
                            <i class="fas fa-home"></i>
                            الرئيسية
                        </a>
                    </li>
                    <?php echo generateBreadcrumb($currentPage); ?>
                </ol>
            </nav>
        </div>

        <div class="header-center">
            <!-- شريط البحث الشامل -->
            <div class="global-search">
                <div class="search-container">
                    <input type="text" 
                           class="search-input" 
                           id="globalSearch" 
                           placeholder="البحث في الرسائل، جهات الاتصال، الحملات..."
                           autocomplete="off">
                    <button class="search-btn" id="searchBtn">
                        <i class="fas fa-search"></i>
                    </button>
                    <button class="search-filter-btn" id="searchFilterBtn">
                        <i class="fas fa-filter"></i>
                    </button>
                </div>
                
                <!-- نتائج البحث السريع -->
                <div class="search-results" id="searchResults" style="display: none;">
                    <div class="search-loading">
                        <i class="fas fa-spinner fa-spin"></i>
                        جاري البحث...
                    </div>
                </div>
                
                <!-- فلاتر البحث -->
                <div class="search-filters" id="searchFilters" style="display: none;">
                    <div class="filter-group">
                        <label>البحث في:</label>
                        <div class="filter-options">
                            <label class="filter-option">
                                <input type="checkbox" name="search_type" value="messages" checked>
                                <span>الرسائل</span>
                            </label>
                            <label class="filter-option">
                                <input type="checkbox" name="search_type" value="contacts" checked>
                                <span>جهات الاتصال</span>
                            </label>
                            <label class="filter-option">
                                <input type="checkbox" name="search_type" value="campaigns">
                                <span>الحملات</span>
                            </label>
                            <label class="filter-option">
                                <input type="checkbox" name="search_type" value="files">
                                <span>الملفات</span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="filter-group">
                        <label>فترة زمنية:</label>
                        <select name="date_range" class="filter-select">
                            <option value="">جميع الأوقات</option>
                            <option value="today">اليوم</option>
                            <option value="week">هذا الأسبوع</option>
                            <option value="month">هذا الشهر</option>
                            <option value="custom">فترة مخصصة</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="header-right">
            <!-- الإجراءات السريعة -->
            <div class="quick-actions">
                <button class="quick-action-btn" id="newMessage" title="رسالة جديدة">
                    <i class="fas fa-plus"></i>
                    <span class="btn-text">رسالة جديدة</span>
                </button>
                
                <div class="action-divider"></div>
                
                <button class="quick-action-btn" id="newCampaign" title="حملة جديدة">
                    <i class="fas fa-bullhorn"></i>
                    <span class="btn-text">حملة جديدة</span>
                </button>
            </div>

            <!-- الإشعارات -->
            <div class="notifications-dropdown">
                <button class="notifications-btn" id="notificationsBtn">
                    <i class="fas fa-bell"></i>
                    <?php if (count($unreadNotifications) > 0): ?>
                    <span class="notification-badge"><?php echo min(count($unreadNotifications), 99); ?></span>
                    <?php endif; ?>
                </button>
                
                <div class="notifications-menu" id="notificationsMenu">
                    <div class="notifications-header">
                        <h4>الإشعارات</h4>
                        <div class="notifications-actions">
                            <button class="mark-all-read" id="markAllRead">
                                تحديد الكل كمقروء
                            </button>
                            <button class="notifications-settings" id="notificationsSettings">
                                <i class="fas fa-cog"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="notifications-list" id="notificationsList">
                        <?php if (empty($unreadNotifications)): ?>
                        <div class="no-notifications">
                            <i class="fas fa-bell-slash"></i>
                            <p>لا توجد إشعارات جديدة</p>
                        </div>
                        <?php else: ?>
                        <?php foreach ($unreadNotifications as $notification): ?>
                        <div class="notification-item <?php echo $notification['is_read'] ? 'read' : 'unread'; ?>" 
                             data-notification-id="<?php echo $notification['id']; ?>">
                            <div class="notification-icon <?php echo $notification['type']; ?>">
                                <i class="<?php echo getNotificationIcon($notification['type']); ?>"></i>
                            </div>
                            <div class="notification-content">
                                <div class="notification-title"><?php echo htmlspecialchars($notification['title']); ?></div>
                                <div class="notification-message"><?php echo htmlspecialchars($notification['message']); ?></div>
                                <div class="notification-time"><?php echo timeAgo($notification['created_at']); ?></div>
                            </div>
                            <div class="notification-actions">
                                <button class="mark-read" title="تحديد كمقروء">
                                    <i class="fas fa-check"></i>
                                </button>
                                <button class="delete-notification" title="حذف">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <div class="notifications-footer">
                        <a href="<?php echo APP_URL; ?>/notifications.php" class="view-all-notifications">
                            عرض جميع الإشعارات
                        </a>
                    </div>
                </div>
            </div>

            <!-- إعدادات المستخدم -->
            <div class="user-dropdown">
                <button class="user-btn" id="userBtn">
                    <div class="user-avatar">
                        <?php if (!empty($currentUser['avatar'])): ?>
                            <img src="<?php echo $currentUser['avatar']; ?>" alt="<?php echo htmlspecialchars($currentUser['name']); ?>">
                        <?php else: ?>
                            <div class="avatar-placeholder">
                                <i class="fas fa-user"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="user-info">
                        <div class="user-name"><?php echo htmlspecialchars($currentUser['name']); ?></div>
                        <div class="user-role"><?php echo getRoleDisplayName($currentUser['role']); ?></div>
                    </div>
                    <i class="fas fa-chevron-down user-arrow"></i>
                </button>
                
                <div class="user-menu" id="userMenu">
                    <div class="user-menu-header">
                        <div class="user-details">
                            <div class="user-name"><?php echo htmlspecialchars($currentUser['name']); ?></div>
                            <div class="user-email"><?php echo htmlspecialchars($currentUser['email']); ?></div>
                            <div class="user-last-login">
                                آخر دخول: <?php echo $currentUser['last_login'] ? timeAgo($currentUser['last_login']) : 'غير محدد'; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="user-menu-body">
                        <a href="<?php echo APP_URL; ?>/profile.php" class="menu-item">
                            <i class="fas fa-user"></i>
                            <span>الملف الشخصي</span>
                        </a>
                        
                        <a href="<?php echo APP_URL; ?>/settings.php" class="menu-item">
                            <i class="fas fa-cog"></i>
                            <span>الإعدادات</span>
                        </a>
                        
                        <a href="<?php echo APP_URL; ?>/notifications.php" class="menu-item">
                            <i class="fas fa-bell"></i>
                            <span>الإشعارات</span>
                            <?php if (count($unreadNotifications) > 0): ?>
                            <span class="menu-badge"><?php echo count($unreadNotifications); ?></span>
                            <?php endif; ?>
                        </a>
                        
                        <div class="menu-divider"></div>
                        
                        <a href="<?php echo APP_URL; ?>/help.php" class="menu-item">
                            <i class="fas fa-question-circle"></i>
                            <span>المساعدة</span>
                        </a>
                        
                        <a href="<?php echo APP_URL; ?>/support.php" class="menu-item">
                            <i class="fas fa-life-ring"></i>
                            <span>الدعم الفني</span>
                        </a>
                        
                        <div class="menu-divider"></div>
                        
                        <!-- تبديل المظهر -->
                        <div class="theme-toggle menu-item">
                            <i class="fas fa-palette"></i>
                            <span>المظهر</span>
                            <div class="theme-options">
                                <button class="theme-option" data-theme="light">
                                    <i class="fas fa-sun"></i>
                                </button>
                                <button class="theme-option active" data-theme="dark">
                                    <i class="fas fa-moon"></i>
                                </button>
                                <button class="theme-option" data-theme="auto">
                                    <i class="fas fa-desktop"></i>
                                </button>
                            </div>
                        </div>
                        
                        <!-- تبديل اللغة -->
                        <div class="language-toggle menu-item">
                            <i class="fas fa-globe"></i>
                            <span>اللغة</span>
                            <select class="language-select">
                                <option value="ar" selected>العربية</option>
                                <option value="en">English</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="user-menu-footer">
                        <button class="logout-btn" id="logoutBtn">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>تسجيل الخروج</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- شريط التقدم للعمليات -->
    <div class="progress-bar" id="progressBar" style="display: none;">
        <div class="progress-fill" id="progressFill"></div>
    </div>
</header>

<!-- نافذة تأكيد تسجيل الخروج -->
<div class="modal fade" id="logoutModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">تأكيد تسجيل الخروج</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>هل أنت متأكد من رغبتك في تسجيل الخروج؟</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">إلغاء</button>
                <button type="button" class="btn btn-danger" id="confirmLogout">تسجيل الخروج</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // تفعيل القوائم المنسدلة
    initDropdowns();
    
    // البحث الشامل
    initGlobalSearch();
    
    // الإشعارات
    initNotifications();
    
    // تبديل المظهر
    initThemeToggle();
    
    // تسجيل الخروج
    initLogout();
    
    // تحديث الوقت والحالة
    updateServerTime();
    updateConnectionStatus();
    
    // تحديث دوري
    setInterval(updateServerTime, 1000);
    setInterval(updateConnectionStatus, 30000);
    setInterval(updateNotifications, 60000);
    
    // الإجراءات السريعة
    document.getElementById('newMessage')?.addEventListener('click', function() {
        window.location.href = '/messages.php?action=new';
    });
    
    document.getElementById('newCampaign')?.addEventListener('click', function() {
        window.location.href = '/campaigns.php?action=new';
    });
    
    // إخفاء التنبيهات
    document.querySelectorAll('.alert-close').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const alertId = this.dataset.alertId;
            dismissAlert(alertId);
        });
    });
});

// تفعيل القوائم المنسدلة
function initDropdowns() {
    // قائمة المستخدم
    const userBtn = document.getElementById('userBtn');
    const userMenu = document.getElementById('userMenu');
    
    if (userBtn && userMenu) {
        userBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            userMenu.classList.toggle('show');
            
            // إغلاق القوائم الأخرى
            document.getElementById('notificationsMenu')?.classList.remove('show');
        });
    }
    
    // قائمة الإشعارات
    const notificationsBtn = document.getElementById('notificationsBtn');
    const notificationsMenu = document.getElementById('notificationsMenu');
    
    if (notificationsBtn && notificationsMenu) {
        notificationsBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            notificationsMenu.classList.toggle('show');
            
            // إغلاق القوائم الأخرى
            userMenu?.classList.remove('show');
        });
    }
    
    // إغلاق القوائم عند النقر خارجها
    document.addEventListener('click', function() {
        userMenu?.classList.remove('show');
        notificationsMenu?.classList.remove('show');
        document.getElementById('searchResults')?.style.setProperty('display', 'none');
        document.getElementById('searchFilters')?.style.setProperty('display', 'none');
    });
}

// البحث الشامل
function initGlobalSearch() {
    const searchInput = document.getElementById('globalSearch');
    const searchResults = document.getElementById('searchResults');
    const searchFilterBtn = document.getElementById('searchFilterBtn');
    const searchFilters = document.getElementById('searchFilters');
    
    let searchTimeout;
    
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.trim();
            
            clearTimeout(searchTimeout);
            
            if (query.length >= 2) {
                searchTimeout = setTimeout(() => performSearch(query), 300);
                searchResults.style.display = 'block';
            } else {
                searchResults.style.display = 'none';
            }
        });
        
        searchInput.addEventListener('focus', function() {
            if (this.value.trim().length >= 2) {
                searchResults.style.display = 'block';
            }
        });
    }
    
    if (searchFilterBtn) {
        searchFilterBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            searchFilters.style.display = searchFilters.style.display === 'block' ? 'none' : 'block';
        });
    }
}

// تنفيذ البحث
function performSearch(query) {
    const searchResults = document.getElementById('searchResults');
    
    // إظهار مؤشر التحميل
    searchResults.innerHTML = '<div class="search-loading"><i class="fas fa-spinner fa-spin"></i> جاري البحث...</div>';
    
    // جمع فلاتر البحث
    const searchTypes = Array.from(document.querySelectorAll('input[name="search_type"]:checked')).map(cb => cb.value);
    const dateRange = document.querySelector('select[name="date_range"]')?.value || '';
    
    // إرسال طلب البحث
    fetch('/api/search.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            query: query,
            types: searchTypes,
            date_range: dateRange
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displaySearchResults(data.data.results);
        } else {
            searchResults.innerHTML = '<div class="search-error">خطأ في البحث: ' + data.message + '</div>';
        }
    })
    .catch(error => {
        searchResults.innerHTML = '<div class="search-error">خطأ في الاتصال</div>';
    });
}

// عرض نتائج البحث
function displaySearchResults(results) {
    const searchResults = document.getElementById('searchResults');
    
    if (results.length === 0) {
        searchResults.innerHTML = '<div class="no-results">لا توجد نتائج</div>';
        return;
    }
    
    let html = '<div class="search-results-list">';
    
    results.forEach(result => {
        html += `
            <div class="search-result-item" data-type="${result.type}" data-id="${result.id}">
                <div class="result-icon">
                    <i class="${getResultIcon(result.type)}"></i>
                </div>
                <div class="result-content">
                    <div class="result-title">${result.title}</div>
                    <div class="result-description">${result.description}</div>
                    <div class="result-meta">
                        <span class="result-type">${getResultTypeName(result.type)}</span>
                        <span class="result-date">${result.date}</span>
                    </div>
                </div>
            </div>
        `;
    });
    
    html += '</div>';
    searchResults.innerHTML = html;
    
    // إضافة مستمعي الأحداث للنتائج
    document.querySelectorAll('.search-result-item').forEach(item => {
        item.addEventListener('click', function() {
            const type = this.dataset.type;
            const id = this.dataset.id;
            navigateToResult(type, id);
        });
    });
}

// الانتقال لنتيجة البحث
function navigateToResult(type, id) {
    const urls = {
        'messages': '/messages.php?id=',
        'contacts': '/contacts.php?id=',
        'campaigns': '/campaigns.php?id=',
        'files': '/files.php?id='
    };
    
    if (urls[type]) {
        window.location.href = urls[type] + id;
    }
}

// تهيئة الإشعارات
function initNotifications() {
    // تحديد الكل كمقروء
    document.getElementById('markAllRead')?.addEventListener('click', function() {
        markAllNotificationsRead();
    });
    
    // تحديد إشعار واحد كمقروء
    document.querySelectorAll('.mark-read').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            const notificationId = this.closest('.notification-item').dataset.notificationId;
            markNotificationRead(notificationId);
        });
    });
    
    // حذف إشعار
    document.querySelectorAll('.delete-notification').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            const notificationId = this.closest('.notification-item').dataset.notificationId;
            deleteNotification(notificationId);
        });
    });
}

// تحديث الإشعارات
function updateNotifications() {
    fetch('/api/notifications.php?action=unread')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateNotificationsBadge(data.data.count);
                updateNotificationsList(data.data.notifications);
            }
        })
        .catch(error => {
            console.error('Error updating notifications:', error);
        });
}

// تحديث عداد الإشعارات
function updateNotificationsBadge(count) {
    const badge = document.querySelector('.notification-badge');
    if (count > 0) {
        if (badge) {
            badge.textContent = Math.min(count, 99);
            badge.style.display = 'block';
        } else {
            // إنشاء badge جديد
            const btn = document.getElementById('notificationsBtn');
            const newBadge = document.createElement('span');
            newBadge.className = 'notification-badge';
            newBadge.textContent = Math.min(count, 99);
            btn.appendChild(newBadge);
        }
    } else {
        if (badge) {
            badge.style.display = 'none';
        }
    }
}

// تسجيل الخروج
function initLogout() {
    const logoutBtn = document.getElementById('logoutBtn');
    const logoutModal = document.getElementById('logoutModal');
    const confirmLogout = document.getElementById('confirmLogout');
    
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function() {
            // عرض نافذة التأكيد
            logoutModal.style.display = 'block';
        });
    }
    
    if (confirmLogout) {
        confirmLogout.addEventListener('click', function() {
            // تنفيذ تسجيل الخروج
            window.location.href = '/logout.php';
        });
    }
}

// تحديث وقت الخادم
function updateServerTime() {
    const serverTime = document.getElementById('serverTime');
    if (serverTime) {
        const now = new Date();
        const timeString = now.toLocaleString('ar-EG', {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        });
        serverTime.textContent = timeString;
    }
}

// تحديث حالة الاتصال
function updateConnectionStatus() {
    fetch('/api/system.php?action=status')
        .then(response => response.json())
        .then(data => {
            const statusIndicator = document.getElementById('connectionStatus');
            const statusText = statusIndicator.nextElementSibling;
            
            if (data.success && data.data.status === 'online') {
                statusIndicator.className = 'status-indicator online';
                statusText.textContent = 'النظام متصل';
            } else {
                statusIndicator.className = 'status-indicator offline';
                statusText.textContent = 'مشاكل في الاتصال';
            }
        })
        .catch(error => {
            const statusIndicator = document.getElementById('connectionStatus');
            const statusText = statusIndicator.nextElementSibling;
            statusIndicator.className = 'status-indicator offline';
            statusText.textContent = 'خطأ في الاتصال';
        });
}

// تبديل المظهر
function initThemeToggle() {
    const themeOptions = document.querySelectorAll('.theme-option');
    
    themeOptions.forEach(option => {
        option.addEventListener('click', function() {
            const theme = this.dataset.theme;
            setTheme(theme);
            
            // تحديث الحالة النشطة
            themeOptions.forEach(opt => opt.classList.remove('active'));
            this.classList.add('active');
        });
    });
}

// تطبيق المظهر
function setTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem('theme', theme);
}

// دوال مساعدة
function getResultIcon(type) {
    const icons = {
        'messages': 'fas fa-comment',
        'contacts': 'fas fa-user',
        'campaigns': 'fas fa-bullhorn',
        'files': 'fas fa-file'
    };
    return icons[type] || 'fas fa-search';
}

function getResultTypeName(type) {
    const names = {
        'messages': 'رسالة',
        'contacts': 'جهة اتصال',
        'campaigns': 'حملة',
        'files': 'ملف'
    };
    return names[type] || type;
}

// إخفاء التنبيه
function dismissAlert(alertId) {
    fetch('/api/alerts.php?action=dismiss', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ alert_id: alertId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.querySelector(`[data-alert-id="${alertId}"]`).closest('.alert').remove();
        }
    });
}
</script>

<?php
/**
 * جلب الإشعارات غير المقروءة
 */
function getUnreadNotifications($limit = 10) {
    try {
        $db = Database::getInstance();
        $userId = getUserId();
        
        return $db->select(
            "SELECT * FROM notifications 
             WHERE user_id = ? AND is_read = 0 
             ORDER BY created_at DESC 
             LIMIT ?",
            [$userId, $limit]
        );
        
    } catch (Exception $e) {
        logError('Get unread notifications error: ' . $e->getMessage());
        return [];
    }
}

/**
 * جلب تنبيهات النظام
 */
function getSystemAlerts() {
    try {
        $db = Database::getInstance();
        
        return $db->select(
            "SELECT * FROM system_alerts 
             WHERE is_active = 1 AND expires_at > NOW() 
             ORDER BY priority DESC, created_at DESC"
        );
        
    } catch (Exception $e) {
        logError('Get system alerts error: ' . $e->getMessage());
        return [];
    }
}

/**
 * توليد مسار التنقل
 */
function generateBreadcrumb($currentPage) {
    $pages = [
        'messages' => 'الرسائل',
        'contacts' => 'جهات الاتصال', 
        'campaigns' => 'الحملات',
        'files' => 'إدارة الملفات',
        'reports' => 'التقارير',
        'settings' => 'الإعدادات',
        'profile' => 'الملف الشخصي'
    ];
    
    if (isset($pages[$currentPage])) {
        return '<li class="breadcrumb-item active">' . $pages[$currentPage] . '</li>';
    }
    
    return '';
}

/**
 * الحصول على أيقونة التنبيه
 */
function getAlertIcon($type) {
    $icons = [
        'success' => 'check-circle',
        'warning' => 'exclamation-triangle',
        'error' => 'times-circle',
        'info' => 'info-circle'
    ];
    
    return $icons[$type] ?? 'bell';
}

/**
 * استخدام الذاكرة
 */
function getMemoryUsage() {
    $memory = memory_get_usage(true);
    return formatFileSize($memory);
}

/**
 * عدد المستخدمين النشطين
 */
function getActiveUsersCount() {
    try {
        $db = Database::getInstance();
        $result = $db->selectOne(
            "SELECT COUNT(*) as count FROM users 
             WHERE last_activity > DATE_SUB(NOW(), INTERVAL 30 MINUTE) 
             AND status = 'active'"
        );
        
        return $result['count'] ?? 0;
        
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * أيقونة الإشعار حسب النوع
 */
function getNotificationIcon($type) {
    $icons = [
        'message' => 'fas fa-comment',
        'campaign' => 'fas fa-bullhorn',
        'system' => 'fas fa-cog',
        'warning' => 'fas fa-exclamation-triangle',
        'error' => 'fas fa-times-circle',
        'success' => 'fas fa-check-circle',
        'info' => 'fas fa-info-circle'
    ];
    
    return $icons[$type] ?? 'fas fa-bell';
}
?>