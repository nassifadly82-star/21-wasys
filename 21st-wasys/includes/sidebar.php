<?php
/**
 * WaSys Sidebar Navigation
 * 
 * شريط التنقل الجانبي مع الإحصائيات والقوائم
 * يدعم الأدوار والصلاحيات والحالة النشطة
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

// جلب الإحصائيات السريعة
$stats = getSidebarStats();
?>

<div class="sidebar" id="sidebar">
    <!-- شعار النظام -->
    <div class="sidebar-header">
        <div class="logo">
            <img src="<?php echo APP_URL; ?>/assets/images/logo.png" alt="WaSys" class="logo-image">
            <span class="logo-text">WaSys</span>
        </div>
        <button class="sidebar-toggle" id="sidebarToggle">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <!-- معلومات المستخدم -->
    <div class="user-info">
        <div class="user-avatar">
            <?php if (!empty($currentUser['avatar'])): ?>
                <img src="<?php echo $currentUser['avatar']; ?>" alt="<?php echo htmlspecialchars($currentUser['name']); ?>">
            <?php else: ?>
                <div class="avatar-placeholder">
                    <i class="fas fa-user"></i>
                </div>
            <?php endif; ?>
        </div>
        <div class="user-details">
            <div class="user-name"><?php echo htmlspecialchars($currentUser['name']); ?></div>
            <div class="user-role"><?php echo getRoleDisplayName($currentUser['role']); ?></div>
        </div>
        <div class="user-status">
            <span class="status-indicator online" title="متصل"></span>
        </div>
    </div>

    <!-- إحصائيات سريعة -->
    <div class="quick-stats">
        <div class="stat-item">
            <div class="stat-icon messages">
                <i class="fas fa-comment-dots"></i>
            </div>
            <div class="stat-details">
                <div class="stat-number"><?php echo formatNumber($stats['messages_today']); ?></div>
                <div class="stat-label">رسائل اليوم</div>
            </div>
        </div>

        <div class="stat-item">
            <div class="stat-icon contacts">
                <i class="fas fa-address-book"></i>
            </div>
            <div class="stat-details">
                <div class="stat-number"><?php echo formatNumber($stats['total_contacts']); ?></div>
                <div class="stat-label">جهات الاتصال</div>
            </div>
        </div>

        <div class="stat-item">
            <div class="stat-icon campaigns">
                <i class="fas fa-bullhorn"></i>
            </div>
            <div class="stat-details">
                <div class="stat-number"><?php echo formatNumber($stats['active_campaigns']); ?></div>
                <div class="stat-label">حملات نشطة</div>
            </div>
        </div>
    </div>

    <!-- قائمة التنقل الرئيسية -->
    <nav class="sidebar-nav">
        <ul class="nav-menu">
            <!-- لوحة التحكم -->
            <li class="nav-item <?php echo ($currentPage === 'dashboard') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/dashboard.php" class="nav-link">
                    <i class="fas fa-tachometer-alt nav-icon"></i>
                    <span class="nav-text">لوحة التحكم</span>
                </a>
            </li>

            <!-- الرسائل -->
            <li class="nav-item <?php echo ($currentPage === 'messages') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/messages.php" class="nav-link">
                    <i class="fas fa-comments nav-icon"></i>
                    <span class="nav-text">الرسائل</span>
                    <?php if ($stats['unread_messages'] > 0): ?>
                        <span class="nav-badge"><?php echo $stats['unread_messages']; ?></span>
                    <?php endif; ?>
                </a>
            </li>

            <!-- جهات الاتصال -->
            <li class="nav-item <?php echo ($currentPage === 'contacts') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/contacts.php" class="nav-link">
                    <i class="fas fa-address-book nav-icon"></i>
                    <span class="nav-text">جهات الاتصال</span>
                </a>
            </li>

            <!-- الحملات -->
            <li class="nav-item <?php echo ($currentPage === 'campaigns') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/campaigns.php" class="nav-link">
                    <i class="fas fa-bullhorn nav-icon"></i>
                    <span class="nav-text">الحملات</span>
                    <?php if ($stats['pending_campaigns'] > 0): ?>
                        <span class="nav-badge pending"><?php echo $stats['pending_campaigns']; ?></span>
                    <?php endif; ?>
                </a>
            </li>

            <!-- الملفات -->
            <li class="nav-item <?php echo ($currentPage === 'files') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/files.php" class="nav-link">
                    <i class="fas fa-folder nav-icon"></i>
                    <span class="nav-text">إدارة الملفات</span>
                </a>
            </li>

            <!-- التقارير -->
            <li class="nav-item <?php echo ($currentPage === 'reports') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/reports.php" class="nav-link">
                    <i class="fas fa-chart-bar nav-icon"></i>
                    <span class="nav-text">التقارير</span>
                </a>
            </li>

            <!-- فاصل -->
            <li class="nav-divider">
                <span class="divider-text">أدوات متقدمة</span>
            </li>

            <!-- القوالب -->
            <li class="nav-item <?php echo ($currentPage === 'templates') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/templates.php" class="nav-link">
                    <i class="fas fa-file-alt nav-icon"></i>
                    <span class="nav-text">قوالب الرسائل</span>
                </a>
            </li>

            <!-- الجدولة -->
            <li class="nav-item <?php echo ($currentPage === 'scheduler') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/scheduler.php" class="nav-link">
                    <i class="fas fa-clock nav-icon"></i>
                    <span class="nav-text">جدولة الرسائل</span>
                </a>
            </li>

            <!-- التحليلات -->
            <?php if (checkPermission('view_analytics', false)): ?>
            <li class="nav-item <?php echo ($currentPage === 'analytics') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/analytics.php" class="nav-link">
                    <i class="fas fa-chart-line nav-icon"></i>
                    <span class="nav-text">التحليلات</span>
                </a>
            </li>
            <?php endif; ?>

            <!-- قائمة الإدارة (للمدراء فقط) -->
            <?php if ($currentUser['role'] === 'admin'): ?>
            <li class="nav-divider">
                <span class="divider-text">الإدارة</span>
            </li>

            <li class="nav-item has-submenu <?php echo in_array($currentPage, ['users', 'roles', 'permissions']) ? 'active' : ''; ?>">
                <a href="#" class="nav-link">
                    <i class="fas fa-users-cog nav-icon"></i>
                    <span class="nav-text">إدارة المستخدمين</span>
                    <i class="fas fa-chevron-down nav-arrow"></i>
                </a>
                <ul class="submenu">
                    <li><a href="<?php echo APP_URL; ?>/users.php" class="<?php echo ($currentPage === 'users') ? 'active' : ''; ?>">المستخدمين</a></li>
                    <li><a href="<?php echo APP_URL; ?>/roles.php" class="<?php echo ($currentPage === 'roles') ? 'active' : ''; ?>">الأدوار</a></li>
                    <li><a href="<?php echo APP_URL; ?>/permissions.php" class="<?php echo ($currentPage === 'permissions') ? 'active' : ''; ?>">الصلاحيات</a></li>
                </ul>
            </li>

            <li class="nav-item <?php echo ($currentPage === 'settings') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/settings.php" class="nav-link">
                    <i class="fas fa-cog nav-icon"></i>
                    <span class="nav-text">إعدادات النظام</span>
                </a>
            </li>

            <li class="nav-item <?php echo ($currentPage === 'logs') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/logs.php" class="nav-link">
                    <i class="fas fa-list-alt nav-icon"></i>
                    <span class="nav-text">سجلات النظام</span>
                </a>
            </li>

            <li class="nav-item <?php echo ($currentPage === 'backup') ? 'active' : ''; ?>">
                <a href="<?php echo APP_URL; ?>/backup.php" class="nav-link">
                    <i class="fas fa-database nav-icon"></i>
                    <span class="nav-text">النسخ الاحتياطي</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </nav>

    <!-- حالة WhatsApp -->
    <div class="whatsapp-status">
        <div class="status-header">
            <i class="fab fa-whatsapp status-icon"></i>
            <span class="status-text">حالة WhatsApp</span>
        </div>
        <div class="status-content" id="whatsappStatus">
            <div class="status-indicator connecting">
                <span class="indicator-dot"></span>
                <span class="indicator-text">جاري الاتصال...</span>
            </div>
        </div>
        <div class="status-actions">
            <button class="btn-status" id="reconnectWhatsApp" title="إعادة الاتصال">
                <i class="fas fa-sync-alt"></i>
            </button>
            <button class="btn-status" id="qrCodeModal" title="QR Code">
                <i class="fas fa-qrcode"></i>
            </button>
        </div>
    </div>

    <!-- إشعارات سريعة -->
    <div class="quick-notifications">
        <div class="notifications-header">
            <i class="fas fa-bell"></i>
            <span>آخر الإشعارات</span>
        </div>
        <div class="notifications-list" id="sidebarNotifications">
            <!-- سيتم تحميل الإشعارات عبر JavaScript -->
        </div>
        <div class="notifications-footer">
            <a href="<?php echo APP_URL; ?>/notifications.php" class="view-all">
                عرض جميع الإشعارات
            </a>
        </div>
    </div>

    <!-- معلومات النظام -->
    <div class="system-info">
        <div class="info-item">
            <small class="text-muted">
                <i class="fas fa-clock"></i>
                آخر تحديث: <span id="lastUpdate"><?php echo date('H:i'); ?></span>
            </small>
        </div>
        <div class="info-item">
            <small class="text-muted">
                <i class="fas fa-server"></i>
                الإصدار: <?php echo SYSTEM_VERSION ?? '1.0.0'; ?>
            </small>
        </div>
    </div>
</div>

<!-- أزرار تحكم الشريط الجانبي للموبايل -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // تفعيل/إخفاء الشريط الجانبي
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            document.body.classList.toggle('sidebar-collapsed');
        });
    }
    
    // إخفاء الشريط الجانبي عند النقر على الخلفية (موبايل)
    if (overlay) {
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        });
    }
    
    // القوائم الفرعية
    const submenuItems = document.querySelectorAll('.nav-item.has-submenu > .nav-link');
    submenuItems.forEach(function(item) {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            const parent = this.parentElement;
            parent.classList.toggle('open');
        });
    });
    
    // تحديث حالة WhatsApp
    updateWhatsAppStatus();
    setInterval(updateWhatsAppStatus, 30000); // كل 30 ثانية
    
    // تحديث الإشعارات
    updateSidebarNotifications();
    setInterval(updateSidebarNotifications, 60000); // كل دقيقة
    
    // تحديث الوقت
    updateLastUpdateTime();
    setInterval(updateLastUpdateTime, 60000); // كل دقيقة
    
    // أزرار WhatsApp
    const reconnectBtn = document.getElementById('reconnectWhatsApp');
    const qrCodeBtn = document.getElementById('qrCodeModal');
    
    if (reconnectBtn) {
        reconnectBtn.addEventListener('click', function() {
            reconnectWhatsApp();
        });
    }
    
    if (qrCodeBtn) {
        qrCodeBtn.addEventListener('click', function() {
            showQRCodeModal();
        });
    }
});

// تحديث حالة WhatsApp
function updateWhatsAppStatus() {
    fetch('/api/whatsapp.php?action=status')
        .then(response => response.json())
        .then(data => {
            const statusElement = document.getElementById('whatsappStatus');
            if (statusElement && data.success) {
                const status = data.data.status;
                let statusHTML = '';
                
                switch(status) {
                    case 'connected':
                        statusHTML = `
                            <div class="status-indicator connected">
                                <span class="indicator-dot"></span>
                                <span class="indicator-text">متصل</span>
                            </div>
                        `;
                        break;
                    case 'disconnected':
                        statusHTML = `
                            <div class="status-indicator disconnected">
                                <span class="indicator-dot"></span>
                                <span class="indicator-text">غير متصل</span>
                            </div>
                        `;
                        break;
                    case 'qr':
                        statusHTML = `
                            <div class="status-indicator qr">
                                <span class="indicator-dot"></span>
                                <span class="indicator-text">في انتظار المسح</span>
                            </div>
                        `;
                        break;
                    default:
                        statusHTML = `
                            <div class="status-indicator connecting">
                                <span class="indicator-dot"></span>
                                <span class="indicator-text">جاري الاتصال...</span>
                            </div>
                        `;
                }
                
                statusElement.innerHTML = statusHTML;
            }
        })
        .catch(error => {
            console.error('Error updating WhatsApp status:', error);
        });
}

// إعادة اتصال WhatsApp
function reconnectWhatsApp() {
    const btn = document.getElementById('reconnectWhatsApp');
    const originalHTML = btn.innerHTML;
    
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    btn.disabled = true;
    
    fetch('/api/whatsapp.php?action=reconnect', {
        method: 'POST'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('تم بدء إعادة الاتصال', 'success');
            updateWhatsAppStatus();
        } else {
            showToast('فشل في إعادة الاتصال: ' + data.message, 'error');
        }
    })
    .catch(error => {
        showToast('خطأ في الاتصال', 'error');
    })
    .finally(() => {
        btn.innerHTML = originalHTML;
        btn.disabled = false;
    });
}

// عرض QR Code
function showQRCodeModal() {
    // سيتم تنفيذ هذه الدالة في ملف منفصل
    if (typeof showWhatsAppQR === 'function') {
        showWhatsAppQR();
    }
}

// تحديث الإشعارات
function updateSidebarNotifications() {
    fetch('/api/notifications.php?action=recent&limit=3')
        .then(response => response.json())
        .then(data => {
            const notificationsElement = document.getElementById('sidebarNotifications');
            if (notificationsElement && data.success) {
                const notifications = data.data.notifications;
                
                if (notifications.length === 0) {
                    notificationsElement.innerHTML = '<div class="no-notifications">لا توجد إشعارات جديدة</div>';
                    return;
                }
                
                let notificationsHTML = '';
                notifications.forEach(notification => {
                    notificationsHTML += `
                        <div class="notification-item ${notification.is_read ? '' : 'unread'}">
                            <div class="notification-icon ${notification.type}">
                                <i class="${getNotificationIcon(notification.type)}"></i>
                            </div>
                            <div class="notification-content">
                                <div class="notification-title">${notification.title}</div>
                                <div class="notification-time">${notification.created_ago}</div>
                            </div>
                        </div>
                    `;
                });
                
                notificationsElement.innerHTML = notificationsHTML;
            }
        })
        .catch(error => {
            console.error('Error updating notifications:', error);
        });
}

// الحصول على أيقونة الإشعار
function getNotificationIcon(type) {
    const icons = {
        'message': 'fas fa-comment',
        'campaign': 'fas fa-bullhorn',
        'system': 'fas fa-cog',
        'warning': 'fas fa-exclamation-triangle',
        'error': 'fas fa-times-circle',
        'success': 'fas fa-check-circle'
    };
    
    return icons[type] || 'fas fa-bell';
}

// تحديث وقت آخر تحديث
function updateLastUpdateTime() {
    const timeElement = document.getElementById('lastUpdate');
    if (timeElement) {
        const now = new Date();
        const hours = now.getHours().toString().padStart(2, '0');
        const minutes = now.getMinutes().toString().padStart(2, '0');
        timeElement.textContent = `${hours}:${minutes}`;
    }
}

// عرض رسالة toast
function showToast(message, type = 'info') {
    // سيتم تنفيذ هذه الدالة في ملف JavaScript منفصل
    if (typeof toast !== 'undefined') {
        toast(message, type);
    } else {
        alert(message);
    }
}
</script>

<?php
/**
 * جلب إحصائيات الشريط الجانبي
 */
function getSidebarStats() {
    try {
        $db = Database::getInstance();
        $userId = getUserId();
        
        // رسائل اليوم
        $messagesQuery = "SELECT COUNT(*) as count FROM messages WHERE DATE(created_at) = CURDATE()";
        if (!checkPermission('view_all_messages', false)) {
            $messagesQuery .= " AND (sent_by = $userId OR received_by = $userId)";
        }
        $messagesResult = $db->selectOne($messagesQuery);
        $messagesToday = $messagesResult['count'] ?? 0;
        
        // الرسائل غير المقروءة
        $unreadQuery = "SELECT COUNT(*) as count FROM messages WHERE is_read = 0";
        if (!checkPermission('view_all_messages', false)) {
            $unreadQuery .= " AND received_by = $userId";
        }
        $unreadResult = $db->selectOne($unreadQuery);
        $unreadMessages = $unreadResult['count'] ?? 0;
        
        // إجمالي جهات الاتصال
        $contactsResult = $db->selectOne("SELECT COUNT(*) as count FROM contacts WHERE deleted_at IS NULL");
        $totalContacts = $contactsResult['count'] ?? 0;
        
        // الحملات النشطة
        $campaignsResult = $db->selectOne("SELECT COUNT(*) as count FROM campaigns WHERE status = 'active'");
        $activeCampaigns = $campaignsResult['count'] ?? 0;
        
        // الحملات المعلقة
        $pendingResult = $db->selectOne("SELECT COUNT(*) as count FROM campaigns WHERE status = 'pending'");
        $pendingCampaigns = $pendingResult['count'] ?? 0;
        
        return [
            'messages_today' => $messagesToday,
            'unread_messages' => $unreadMessages,
            'total_contacts' => $totalContacts,
            'active_campaigns' => $activeCampaigns,
            'pending_campaigns' => $pendingCampaigns
        ];
        
    } catch (Exception $e) {
        logError('Sidebar stats error: ' . $e->getMessage());
        return [
            'messages_today' => 0,
            'unread_messages' => 0,
            'total_contacts' => 0,
            'active_campaigns' => 0,
            'pending_campaigns' => 0
        ];
    }
}

/**
 * الحصول على اسم الدور للعرض
 */
function getRoleDisplayName($role) {
    $roles = [
        'admin' => 'مدير النظام',
        'manager' => 'مدير',
        'operator' => 'مشغل',
        'user' => 'مستخدم'
    ];
    
    return $roles[$role] ?? 'غير محدد';
}
?>