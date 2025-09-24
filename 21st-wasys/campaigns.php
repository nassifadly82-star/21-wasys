<?php
/**
 * =====================================================
 * WaSys - Campaign Management Interface
 * =====================================================
 * واجهة إدارة الحملات التسويقية عبر WhatsApp
 * 
 * @version 1.0.0
 * @author WaSys Development Team
 * @license MIT
 * =====================================================
 */

// بدء الجلسة وتضمين الملفات المطلوبة
session_start();
require_once 'config/config.php';
require_once 'includes/Database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// التحقق من تسجيل الدخول
requireLogin();

// إعداد قاعدة البيانات
$db = new Database();
$user = getCurrentUser();
$current_page = 'campaigns';

// معالجة المتغيرات
$action = $_GET['action'] ?? 'list';
$campaignId = (int)($_GET['id'] ?? 0);
$tab = $_GET['tab'] ?? 'active';

// تحديد العنوان حسب الإجراء
$pageTitle = 'إدارة الحملات';
switch ($action) {
    case 'create':
        $pageTitle = 'إنشاء حملة جديدة';
        break;
    case 'edit':
        $pageTitle = 'تعديل الحملة';
        break;
    case 'view':
        $pageTitle = 'عرض الحملة';
        break;
    case 'analytics':
        $pageTitle = 'تحليلات الحملات';
        break;
}

// جلب إحصائيات سريعة
$quickStats = $db->fetch("
    SELECT 
        COUNT(*) as total_campaigns,
        COUNT(CASE WHEN status = 'running' THEN 1 END) as running_campaigns,
        COUNT(CASE WHEN status = 'scheduled' THEN 1 END) as scheduled_campaigns,
        COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_campaigns,
        SUM(total_recipients) as total_recipients,
        SUM(sent_count) as total_sent
    FROM campaigns 
    WHERE user_id = :user_id
", ['user_id' => $user['id']]);

// جلب قوالب الرسائل
$messageTemplates = $db->fetchAll("
    SELECT id, name, content, type 
    FROM message_templates 
    WHERE user_id = :user_id OR user_id IS NULL 
    ORDER BY name
", ['user_id' => $user['id']]);

// جلب مجموعات جهات الاتصال
$contactGroups = $db->fetchAll("
    SELECT id, name, 
           (SELECT COUNT(*) FROM contact_groups_members WHERE group_id = contact_groups.id) as member_count
    FROM contact_groups 
    WHERE user_id = :user_id 
    ORDER BY name
", ['user_id' => $user['id']]);

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - WaSys</title>
    
    <!-- CSS Files -->
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/font-awesome.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="assets/css/campaigns.css" rel="stylesheet">
    
    <!-- Additional CSS for specific actions -->
    <?php if ($action === 'analytics'): ?>
    <link href="assets/css/charts.css" rel="stylesheet">
    <?php endif; ?>
</head>
<body class="<?= $action ?>-page">

<?php include 'includes/header.php'; ?>

<div class="main-wrapper">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="content-area">
        <div class="container-fluid">
            
            <!-- Page Header -->
            <div class="page-header">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="page-title">
                            <i class="fas fa-bullhorn"></i>
                            <?= $pageTitle ?>
                        </h1>
                        <p class="page-subtitle">إدارة وتتبع حملاتك التسويقية عبر الواتساب</p>
                    </div>
                    <div class="col-md-4 text-end">
                        <?php if ($action === 'list'): ?>
                        <a href="campaigns.php?action=create" class="btn btn-primary">
                            <i class="fas fa-plus"></i> حملة جديدة
                        </a>
                        <a href="campaigns.php?action=analytics" class="btn btn-info">
                            <i class="fas fa-chart-bar"></i> التحليلات
                        </a>
                        <?php elseif ($action === 'create' || $action === 'edit'): ?>
                        <a href="campaigns.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-right"></i> العودة للقائمة
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Stats Cards -->
            <?php if ($action === 'list' || $action === 'analytics'): ?>
            <div class="row stats-cards">
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card bg-primary">
                        <div class="stat-icon">
                            <i class="fas fa-bullhorn"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?= number_format($quickStats['total_campaigns']) ?></h3>
                            <p>إجمالي الحملات</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card bg-success">
                        <div class="stat-icon">
                            <i class="fas fa-play"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?= number_format($quickStats['running_campaigns']) ?></h3>
                            <p>قيد التشغيل</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card bg-warning">
                        <div class="stat-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?= number_format($quickStats['scheduled_campaigns']) ?></h3>
                            <p>مجدولة</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card bg-info">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?= number_format($quickStats['total_recipients']) ?></h3>
                            <p>إجمالي المستقبلين</p>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Main Content -->
            <div class="main-content">
                
                <?php if ($action === 'list'): ?>
                <!-- Campaigns List -->
                <div class="campaigns-list">
                    
                    <!-- Filters and Search -->
                    <div class="filter-section">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="search-box">
                                    <input type="text" id="searchCampaigns" class="form-control" placeholder="البحث في الحملات...">
                                    <i class="fas fa-search search-icon"></i>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="filter-controls">
                                    <select id="statusFilter" class="form-select">
                                        <option value="">جميع الحالات</option>
                                        <option value="draft">مسودة</option>
                                        <option value="scheduled">مجدولة</option>
                                        <option value="running">قيد التشغيل</option>
                                        <option value="paused">متوقفة</option>
                                        <option value="completed">مكتملة</option>
                                        <option value="cancelled">ملغية</option>
                                    </select>
                                    <select id="priorityFilter" class="form-select">
                                        <option value="">جميع الأولويات</option>
                                        <option value="low">منخفضة</option>
                                        <option value="normal">عادية</option>
                                        <option value="high">عالية</option>
                                        <option value="urgent">عاجلة</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Campaigns Table -->
                    <div class="table-responsive">
                        <table id="campaignsTable" class="table table-striped">
                            <thead>
                                <tr>
                                    <th>اسم الحملة</th>
                                    <th>الحالة</th>
                                    <th>الأولوية</th>
                                    <th>المستقبلين</th>
                                    <th>التقدم</th>
                                    <th>معدل التسليم</th>
                                    <th>تاريخ الإنشاء</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- سيتم ملؤها بـ JavaScript -->
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="pagination-wrapper">
                        <nav>
                            <ul class="pagination" id="campaignsPagination">
                                <!-- سيتم ملؤها بـ JavaScript -->
                            </ul>
                        </nav>
                    </div>
                </div>

                <?php elseif ($action === 'create' || $action === 'edit'): ?>
                <!-- Campaign Form -->
                <div class="campaign-form">
                    <form id="campaignForm" class="needs-validation" novalidate>
                        <input type="hidden" id="campaignId" value="<?= $campaignId ?>">
                        
                        <!-- Basic Information -->
                        <div class="form-section">
                            <h3>المعلومات الأساسية</h3>
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="mb-3">
                                        <label for="campaignName" class="form-label">اسم الحملة *</label>
                                        <input type="text" id="campaignName" class="form-control" required>
                                        <div class="invalid-feedback">يرجى إدخال اسم الحملة</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="campaignPriority" class="form-label">الأولوية</label>
                                        <select id="campaignPriority" class="form-select">
                                            <option value="low">منخفضة</option>
                                            <option value="normal" selected>عادية</option>
                                            <option value="high">عالية</option>
                                            <option value="urgent">عاجلة</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="campaignDescription" class="form-label">وصف الحملة</label>
                                <textarea id="campaignDescription" class="form-control" rows="3"></textarea>
                            </div>
                        </div>

                        <!-- Message Content -->
                        <div class="form-section">
                            <h3>محتوى الرسالة</h3>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="messageType" class="form-label">نوع الرسالة</label>
                                        <select id="messageType" class="form-select">
                                            <option value="text">نص فقط</option>
                                            <option value="image">صورة + نص</option>
                                            <option value="document">مستند + نص</option>
                                            <option value="template">قالب محفوظ</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3" id="templateSection" style="display: none;">
                                        <label for="messageTemplate" class="form-label">اختر القالب</label>
                                        <select id="messageTemplate" class="form-select">
                                            <option value="">اختر قالب...</option>
                                            <?php foreach ($messageTemplates as $template): ?>
                                            <option value="<?= $template['id'] ?>"><?= htmlspecialchars($template['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3" id="mediaSection" style="display: none;">
                                <label for="mediaFile" class="form-label">رفع الملف</label>
                                <input type="file" id="mediaFile" class="form-control" accept="image/*,application/pdf,.doc,.docx">
                                <div class="form-text">أحجام مدعومة: صور، PDF، Word. حد أقصى: 16MB</div>
                            </div>

                            <div class="mb-3">
                                <label for="messageContent" class="form-label">محتوى الرسالة *</label>
                                <textarea id="messageContent" class="form-control" rows="5" required></textarea>
                                <div class="message-preview">
                                    <small class="text-muted">معاينة: <span id="characterCount">0</span> حرف</small>
                                </div>
                                <div class="invalid-feedback">يرجى إدخال محتوى الرسالة</div>
                            </div>
                        </div>

                        <!-- Recipients -->
                        <div class="form-section">
                            <h3>المستقبلين</h3>
                            
                            <div class="recipient-tabs">
                                <ul class="nav nav-tabs">
                                    <li class="nav-item">
                                        <a class="nav-link active" data-bs-toggle="tab" href="#groups-tab">المجموعات</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" data-bs-toggle="tab" href="#manual-tab">إدخال يدوي</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" data-bs-toggle="tab" href="#import-tab">استيراد ملف</a>
                                    </li>
                                </ul>
                                
                                <div class="tab-content">
                                    <div class="tab-pane active" id="groups-tab">
                                        <div class="groups-selection">
                                            <?php foreach ($contactGroups as $group): ?>
                                            <div class="form-check">
                                                <input class="form-check-input group-checkbox" type="checkbox" 
                                                       value="<?= $group['id'] ?>" id="group<?= $group['id'] ?>">
                                                <label class="form-check-label" for="group<?= $group['id'] ?>">
                                                    <?= htmlspecialchars($group['name']) ?>
                                                    <span class="badge bg-secondary"><?= $group['member_count'] ?> عضو</span>
                                                </label>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="tab-pane" id="manual-tab">
                                        <div class="manual-recipients">
                                            <textarea id="manualRecipients" class="form-control" rows="6" 
                                                      placeholder="أدخل أرقام الهواتف، كل رقم في سطر منفصل:&#10;+966501234567&#10;+966501234568"></textarea>
                                            <div class="form-text">
                                                أدخل رقم هاتف واحد في كل سطر. يجب أن تبدأ الأرقام بـ + ورمز الدولة
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="tab-pane" id="import-tab">
                                        <div class="import-recipients">
                                            <input type="file" id="recipientsFile" class="form-control" accept=".csv,.xlsx,.txt">
                                            <div class="form-text">
                                                تنسيقات مدعومة: CSV, Excel, TXT. يجب أن يحتوي الملف على عمود "phone" أو "الهاتف"
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="recipients-summary">
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i>
                                    إجمالي المستقبلين المحددين: <strong id="totalRecipients">0</strong>
                                </div>
                            </div>
                        </div>

                        <!-- Sending Settings -->
                        <div class="form-section">
                            <h3>إعدادات الإرسال</h3>
                            
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="sendRate" class="form-label">معدل الإرسال (رسالة/دقيقة)</label>
                                        <input type="number" id="sendRate" class="form-control" value="10" min="1" max="60">
                                        <div class="form-text">لتجنب الحظر، يُنصح بـ 10-20 رسالة في الدقيقة</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="delayBetween" class="form-label">التأخير بين الرسائل (ثانية)</label>
                                        <input type="number" id="delayBetween" class="form-control" value="5" min="1" max="60">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="campaignStatus" class="form-label">حالة الحملة</label>
                                        <select id="campaignStatus" class="form-select">
                                            <option value="draft">حفظ كمسودة</option>
                                            <option value="scheduled">جدولة للإرسال</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row" id="scheduleSection" style="display: none;">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="scheduleDate" class="form-label">تاريخ الإرسال</label>
                                        <input type="date" id="scheduleDate" class="form-control">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="scheduleTime" class="form-label">وقت الإرسال</label>
                                        <input type="time" id="scheduleTime" class="form-control">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                <?= $action === 'create' ? 'إنشاء الحملة' : 'تحديث الحملة' ?>
                            </button>
                            
                            <button type="button" class="btn btn-secondary" id="testCampaign">
                                <i class="fas fa-vial"></i> إرسال تجريبي
                            </button>
                            
                            <a href="campaigns.php" class="btn btn-light">
                                <i class="fas fa-times"></i> إلغاء
                            </a>
                        </div>
                    </form>
                </div>

                <?php elseif ($action === 'view'): ?>
                <!-- Campaign Details -->
                <div class="campaign-details" id="campaignDetails">
                    <!-- سيتم ملؤها بـ JavaScript -->
                </div>

                <?php elseif ($action === 'analytics'): ?>
                <!-- Analytics Dashboard -->
                <div class="analytics-dashboard">
                    
                    <!-- Date Range Filter -->
                    <div class="filter-section">
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label">نطاق التاريخ:</label>
                                <div class="input-group">
                                    <input type="date" id="analyticsDateFrom" class="form-control">
                                    <span class="input-group-text">إلى</span>
                                    <input type="date" id="analyticsDateTo" class="form-control">
                                    <button class="btn btn-primary" id="updateAnalytics">تحديث</button>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">فترة سريعة:</label>
                                <div class="btn-group quick-period" role="group">
                                    <button type="button" class="btn btn-outline-primary" data-period="7">آخر 7 أيام</button>
                                    <button type="button" class="btn btn-outline-primary active" data-period="30">آخر 30 يوم</button>
                                    <button type="button" class="btn btn-outline-primary" data-period="90">آخر 3 أشهر</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Charts Row -->
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="chart-card">
                                <h4>أداء الحملات مع الوقت</h4>
                                <canvas id="campaignPerformanceChart"></canvas>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="chart-card">
                                <h4>توزيع حالات الحملات</h4>
                                <canvas id="campaignStatusChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-6">
                            <div class="chart-card">
                                <h4>معدلات النجاح</h4>
                                <canvas id="successRatesChart"></canvas>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="chart-card">
                                <h4>أفضل الحملات أداءً</h4>
                                <div id="topCampaignsList">
                                    <!-- سيتم ملؤها بـ JavaScript -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modals -->

<!-- Test Campaign Modal -->
<div class="modal fade" id="testCampaignModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">إرسال تجريبي</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="testPhone" class="form-label">رقم الهاتف للاختبار</label>
                    <input type="tel" id="testPhone" class="form-control" placeholder="+966501234567">
                </div>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    سيتم إرسال الرسالة إلى الرقم المحدد للتأكد من صحة المحتوى والتنسيق
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                <button type="button" class="btn btn-primary" id="sendTestMessage">إرسال</button>
            </div>
        </div>
    </div>
</div>

<!-- Campaign Actions Modal -->
<div class="modal fade" id="campaignActionsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="actionModalTitle">إجراء الحملة</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="actionModalBody">
                <!-- محتوى ديناميكي -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                <button type="button" class="btn btn-primary" id="confirmAction">تأكيد</button>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript Files -->
<script src="assets/js/jquery.min.js"></script>
<script src="assets/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/chart.js"></script>
<script src="assets/js/main.js"></script>

<!-- Page Specific JavaScript -->
<script>
// متغيرات عامة
let currentCampaignId = <?= $campaignId ?>;
let currentAction = '<?= $action ?>';
let currentPage = 1;
let currentFilters = {};

// تشغيل الصفحة
$(document).ready(function() {
    initializePage();
});

// تهيئة الصفحة
function initializePage() {
    switch(currentAction) {
        case 'list':
            initializeCampaignsList();
            break;
        case 'create':
        case 'edit':
            initializeCampaignForm();
            break;
        case 'view':
            initializeCampaignDetails();
            break;
        case 'analytics':
            initializeAnalytics();
            break;
    }
    
    // تهيئة الأحداث العامة
    initializeGlobalEvents();
}

// تهيئة قائمة الحملات
function initializeCampaignsList() {
    loadCampaigns();
    
    // البحث
    $('#searchCampaigns').on('input', debounce(function() {
        currentFilters.search = $(this).val();
        loadCampaigns();
    }, 300));
    
    // الفلاتر
    $('#statusFilter, #priorityFilter').on('change', function() {
        currentFilters.status = $('#statusFilter').val();
        currentFilters.priority = $('#priorityFilter').val();
        loadCampaigns();
    });
}

// تحميل الحملات
function loadCampaigns(page = 1) {
    currentPage = page;
    
    const params = {
        action: 'list',
        page: page,
        limit: 20,
        ...currentFilters
    };
    
    showLoading('#campaignsTable tbody');
    
    $.get('api/campaigns.php', params)
    .done(function(response) {
        if (response.success) {
            renderCampaignsTable(response.data.data);
            renderPagination(response.data.pagination);
        } else {
            showAlert('error', 'خطأ في تحميل الحملات: ' + response.message);
        }
    })
    .fail(function() {
        showAlert('error', 'خطأ في الاتصال بالخادم');
    })
    .always(function() {
        hideLoading('#campaignsTable tbody');
    });
}

// عرض جدول الحملات
function renderCampaignsTable(campaigns) {
    const tbody = $('#campaignsTable tbody');
    tbody.empty();
    
    if (campaigns.length === 0) {
        tbody.append(`
            <tr>
                <td colspan="8" class="text-center text-muted">
                    <i class="fas fa-inbox fa-3x mb-3"></i>
                    <p>لا توجد حملات متاحة</p>
                </td>
            </tr>
        `);
        return;
    }
    
    campaigns.forEach(campaign => {
        const row = `
            <tr data-id="${campaign.id}">
                <td>
                    <div class="campaign-name">
                        <strong>${escapeHtml(campaign.name)}</strong>
                        ${campaign.description ? `<small class="text-muted d-block">${escapeHtml(campaign.description)}</small>` : ''}
                    </div>
                </td>
                <td>
                    <span class="badge bg-${getStatusColor(campaign.status)}">${campaign.status_label}</span>
                </td>
                <td>
                    <span class="badge bg-${getPriorityColor(campaign.priority)}">${campaign.priority_label}</span>
                </td>
                <td>
                    <span class="recipients-count">${campaign.total_recipients}</span>
                </td>
                <td>
                    <div class="progress" style="height: 20px;">
                        <div class="progress-bar" style="width: ${campaign.progress}%">${campaign.progress}%</div>
                    </div>
                </td>
                <td>
                    ${campaign.delivery_rate}%
                </td>
                <td>
                    ${formatDate(campaign.created_at)}
                </td>
                <td>
                    <div class="action-buttons">
                        <button class="btn btn-sm btn-outline-primary" onclick="viewCampaign(${campaign.id})">
                            <i class="fas fa-eye"></i>
                        </button>
                        ${canEditCampaign(campaign.status) ? `
                            <button class="btn btn-sm btn-outline-secondary" onclick="editCampaign(${campaign.id})">
                                <i class="fas fa-edit"></i>
                            </button>
                        ` : ''}
                        ${canControlCampaign(campaign.status) ? `
                            <div class="btn-group">
                                <button class="btn btn-sm btn-outline-success dropdown-toggle" data-bs-toggle="dropdown">
                                    <i class="fas fa-cog"></i>
                                </button>
                                <ul class="dropdown-menu">
                                    ${getCampaignActions(campaign)}
                                </ul>
                            </div>
                        ` : ''}
                    </div>
                </td>
            </tr>
        `;
        tbody.append(row);
    });
}

// إجراءات الحملة حسب الحالة
function getCampaignActions(campaign) {
    let actions = [];
    
    switch(campaign.status) {
        case 'draft':
        case 'scheduled':
            actions.push(`<li><a class="dropdown-item" href="#" onclick="sendCampaign(${campaign.id})"><i class="fas fa-play"></i> إرسال</a></li>`);
            actions.push(`<li><a class="dropdown-item" href="#" onclick="scheduleCampaign(${campaign.id})"><i class="fas fa-clock"></i> جدولة</a></li>`);
            break;
        case 'running':
            actions.push(`<li><a class="dropdown-item" href="#" onclick="pauseCampaign(${campaign.id})"><i class="fas fa-pause"></i> إيقاف مؤقت</a></li>`);
            break;
        case 'paused':
            actions.push(`<li><a class="dropdown-item" href="#" onclick="resumeCampaign(${campaign.id})"><i class="fas fa-play"></i> استئناف</a></li>`);
            break;
    }
    
    if (['draft', 'scheduled', 'paused'].includes(campaign.status)) {
        actions.push(`<li><a class="dropdown-item text-danger" href="#" onclick="deleteCampaign(${campaign.id})"><i class="fas fa-trash"></i> حذف</a></li>`);
    }
    
    actions.push(`<li><a class="dropdown-item" href="#" onclick="duplicateCampaign(${campaign.id})"><i class="fas fa-copy"></i> تكرار</a></li>`);
    
    return actions.join('');
}

// تهيئة نموذج الحملة
function initializeCampaignForm() {
    // تغيير نوع الرسالة
    $('#messageType').on('change', function() {
        const type = $(this).val();
        
        if (type === 'template') {
            $('#templateSection').show();
            $('#mediaSection').hide();
        } else if (['image', 'document'].includes(type)) {
            $('#templateSection').hide();
            $('#mediaSection').show();
        } else {
            $('#templateSection').hide();
            $('#mediaSection').hide();
        }
    });
    
    // تغيير حالة الحملة
    $('#campaignStatus').on('change', function() {
        if ($(this).val() === 'scheduled') {
            $('#scheduleSection').show();
            $('#scheduleDate').prop('required', true);
            $('#scheduleTime').prop('required', true);
        } else {
            $('#scheduleSection').hide();
            $('#scheduleDate').prop('required', false);
            $('#scheduleTime').prop('required', false);
        }
    });
    
    // عداد الأحرف
    $('#messageContent').on('input', function() {
        const count = $(this).val().length;
        $('#characterCount').text(count);
        
        if (count > 1600) {
            $(this).addClass('is-invalid');
        } else {
            $(this).removeClass('is-invalid');
        }
    });
    
    // تحديث عدد المستقبلين
    $('.group-checkbox').on('change', updateRecipientsCount);
    $('#manualRecipients').on('input', debounce(updateRecipientsCount, 300));
    
    // اختيار القالب
    $('#messageTemplate').on('change', function() {
        const templateId = $(this).val();
        if (templateId) {
            loadTemplate(templateId);
        }
    });
    
    // حفظ النموذج
    $('#campaignForm').on('submit', function(e) {
        e.preventDefault();
        saveCampaign();
    });
    
    // الإرسال التجريبي
    $('#testCampaign').on('click', function() {
        $('#testCampaignModal').modal('show');
    });
    
    // إرسال الرسالة التجريبية
    $('#sendTestMessage').on('click', function() {
        sendTestCampaign();
    });
    
    // في حالة التعديل، تحميل بيانات الحملة
    if (currentAction === 'edit' && currentCampaignId) {
        loadCampaignForEdit(currentCampaignId);
    }
}

// تحديث عدد المستقبلين
function updateRecipientsCount() {
    let count = 0;
    
    // عد المجموعات المحددة
    $('.group-checkbox:checked').each(function() {
        const memberCount = parseInt($(this).next('label').find('.badge').text());
        count += memberCount;
    });
    
    // عد الأرقام اليدوية
    const manualText = $('#manualRecipients').val();
    if (manualText.trim()) {
        const lines = manualText.split('\n').filter(line => line.trim().length > 0);
        count += lines.length;
    }
    
    $('#totalRecipients').text(count.toLocaleString());
}

// حفظ الحملة
function saveCampaign() {
    if (!validateCampaignForm()) {
        return;
    }
    
    const formData = new FormData();
    const campaignData = {
        name: $('#campaignName').val(),
        description: $('#campaignDescription').val(),
        message_content: $('#messageContent').val(),
        message_type: $('#messageType').val(),
        template_id: $('#messageTemplate').val() || null,
        priority: $('#campaignPriority').val(),
        status: $('#campaignStatus').val(),
        send_rate: parseInt($('#sendRate').val()),
        delay_between_messages: parseInt($('#delayBetween').val()),
        recipients: collectRecipients()
    };
    
    // تحديد تاريخ الجدولة
    if (campaignData.status === 'scheduled') {
        const date = $('#scheduleDate').val();
        const time = $('#scheduleTime').val();
        campaignData.scheduled_at = date + ' ' + time + ':00';
    }
    
    // إضافة الملف إذا كان موجود
    const mediaFile = $('#mediaFile')[0].files[0];
    if (mediaFile) {
        formData.append('media', mediaFile);
    }
    
    formData.append('data', JSON.stringify(campaignData));
    
    // تحديد الإجراء والـ URL
    const action = currentAction === 'edit' ? 'update' : 'create';
    let url = `api/campaigns.php?action=${action}`;
    if (currentAction === 'edit') {
        url += `&id=${currentCampaignId}`;
    }
    
    showLoading('#campaignForm .form-actions');
    
    $.ajax({
        url: url,
        type: 'POST',
        data: currentAction === 'edit' ? campaignData : formData,
        processData: currentAction === 'edit',
        contentType: currentAction === 'edit' ? 'application/json' : false,
        success: function(response) {
            if (response.success) {
                showAlert('success', response.message);
                setTimeout(() => {
                    window.location.href = 'campaigns.php';
                }, 1500);
            } else {
                showAlert('error', response.message);
            }
        },
        error: function() {
            showAlert('error', 'خطأ في حفظ الحملة');
        },
        complete: function() {
            hideLoading('#campaignForm .form-actions');
        }
    });
}

// التحقق من صحة النموذج
function validateCampaignForm() {
    const form = $('#campaignForm')[0];
    
    if (!form.checkValidity()) {
        form.classList.add('was-validated');
        return false;
    }
    
    // تحقق إضافي للمستقبلين
    const recipients = collectRecipients();
    if (recipients.length === 0) {
        showAlert('warning', 'يرجى تحديد المستقبلين للحملة');
        return false;
    }
    
    return true;
}

// جمع المستقبلين
function collectRecipients() {
    let recipients = [];
    
    // المجموعات المحددة
    $('.group-checkbox:checked').each(function() {
        const groupId = $(this).val();
        // هنا يمكن جلب أعضاء المجموعة من API
        // لكن سنحتاج لتنفيذ هذا لاحقاً
    });
    
    // الأرقام اليدوية
    const manualText = $('#manualRecipients').val();
    if (manualText.trim()) {
        const lines = manualText.split('\n');
        lines.forEach(line => {
            const phone = line.trim();
            if (phone && isValidPhone(phone)) {
                recipients.push({
                    phone: phone,
                    name: ''
                });
            }
        });
    }
    
    return recipients;
}

// التحقق من صحة رقم الهاتف
function isValidPhone(phone) {
    return /^\+?[1-9]\d{1,14}$/.test(phone.replace(/[^0-9+]/g, ''));
}

// دوال مساعدة للألوان والتنسيق
function getStatusColor(status) {
    const colors = {
        'draft': 'secondary',
        'scheduled': 'warning',
        'running': 'success',
        'paused': 'info',
        'completed': 'primary',
        'cancelled': 'danger',
        'failed': 'dark'
    };
    return colors[status] || 'secondary';
}

function getPriorityColor(priority) {
    const colors = {
        'low': 'success',
        'normal': 'primary',
        'high': 'warning',
        'urgent': 'danger'
    };
    return colors[priority] || 'primary';
}

function canEditCampaign(status) {
    return ['draft', 'scheduled', 'paused'].includes(status);
}

function canControlCampaign(status) {
    return !['completed', 'cancelled', 'failed'].includes(status);
}

// دوال إجراءات الحملة
function viewCampaign(id) {
    window.location.href = `campaigns.php?action=view&id=${id}`;
}

function editCampaign(id) {
    window.location.href = `campaigns.php?action=edit&id=${id}`;
}

function sendCampaign(id) {
    showActionModal('إرسال الحملة', 'هل أنت متأكد من إرسال هذه الحملة الآن؟', 'send', id);
}

function pauseCampaign(id) {
    performCampaignAction('pause', id);
}

function resumeCampaign(id) {
    performCampaignAction('resume', id);
}

function deleteCampaign(id) {
    showActionModal('حذف الحملة', 'هل أنت متأكد من حذف هذه الحملة؟ لا يمكن التراجع عن هذا الإجراء.', 'delete', id);
}

// تنفيذ إجراء على الحملة
function performCampaignAction(action, id, data = {}) {
    let url = `api/campaigns.php?action=${action}&id=${id}`;
    let method = 'PUT';
    
    if (action === 'delete') {
        method = 'DELETE';
    } else if (action === 'send') {
        method = 'POST';
    }
    
    $.ajax({
        url: url,
        type: method,
        data: JSON.stringify(data),
        contentType: 'application/json',
        success: function(response) {
            if (response.success) {
                showAlert('success', response.message);
                loadCampaigns(currentPage);
            } else {
                showAlert('error', response.message);
            }
        },
        error: function() {
            showAlert('error', 'خطأ في تنفيذ الإجراء');
        }
    });
}

// عرض نافذة تأكيد الإجراء
function showActionModal(title, message, action, id) {
    $('#actionModalTitle').text(title);
    $('#actionModalBody').html(`<p>${message}</p>`);
    
    $('#confirmAction').off('click').on('click', function() {
        $('#campaignActionsModal').modal('hide');
        performCampaignAction(action, id);
    });
    
    $('#campaignActionsModal').modal('show');
}

// دوال مساعدة عامة
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function showLoading(selector) {
    $(selector).html('<div class="text-center"><i class="fas fa-spinner fa-spin"></i> جاري التحميل...</div>');
}

function hideLoading(selector) {
    // سيتم إخفاء التحميل عند عرض البيانات الجديدة
}

function showAlert(type, message) {
    const alertClass = type === 'error' ? 'danger' : type;
    const alertHtml = `
        <div class="alert alert-${alertClass} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    // إضافة التنبيه في أعلى الصفحة
    $('.main-content').prepend(alertHtml);
    
    // إزالة التنبيه تلقائياً بعد 5 ثوان
    setTimeout(() => {
        $('.alert').fadeOut();
    }, 5000);
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('ar-SA') + ' ' + date.toLocaleTimeString('ar-SA', {hour: '2-digit', minute: '2-digit'});
}
</script>

</body>
</html>