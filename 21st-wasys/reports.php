<?php
/**
 * =====================================================
 * WaSys - Reports & Analytics Interface
 * =====================================================
 * واجهة التقارير والإحصائيات المتقدمة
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
require_once 'includes/ReportGenerator.php';

// التحقق من تسجيل الدخول
requireLogin();

// إعداد قاعدة البيانات
$db = new Database();
$user = getCurrentUser();
$current_page = 'reports';

// معالجة المتغيرات
$type = $_GET['type'] ?? 'overview';
$period = $_GET['period'] ?? '30';
$format = $_GET['format'] ?? 'web';
$dateFrom = $_GET['date_from'] ?? date('Y-m-d', strtotime("-$period days"));
$dateTo = $_GET['date_to'] ?? date('Y-m-d');

// تحديد العنوان حسب نوع التقرير
$pageTitle = 'التقارير والإحصائيات';
$reportTypes = [
    'overview' => 'نظرة عامة',
    'messages' => 'تقرير الرسائل',
    'campaigns' => 'تقرير الحملات',
    'contacts' => 'تقرير جهات الاتصال',
    'performance' => 'تحليل الأداء',
    'financial' => 'التقرير المالي'
];

if (isset($reportTypes[$type])) {
    $pageTitle = $reportTypes[$type];
}

// إنشاء مولد التقارير
$reportGenerator = new ReportGenerator($db);

// جلب الإحصائيات السريعة
$quickStats = $db->fetch("
    SELECT 
        (SELECT COUNT(*) FROM messages WHERE user_id = :user_id AND created_at >= :date_from) as total_messages,
        (SELECT COUNT(*) FROM campaigns WHERE user_id = :user_id AND created_at >= :date_from) as total_campaigns,
        (SELECT COUNT(*) FROM contacts WHERE user_id = :user_id) as total_contacts,
        (SELECT COUNT(*) FROM messages WHERE user_id = :user_id AND created_at >= :date_from AND status = 'delivered') as delivered_messages,
        (SELECT COUNT(*) FROM messages WHERE user_id = :user_id AND created_at >= :date_from AND status = 'read') as read_messages,
        (SELECT COUNT(*) FROM campaigns WHERE user_id = :user_id AND status = 'completed') as completed_campaigns
", [
    'user_id' => $user['id'],
    'date_from' => $dateFrom
]);

// حساب المعدلات
$deliveryRate = $quickStats['total_messages'] > 0 ? 
    round(($quickStats['delivered_messages'] / $quickStats['total_messages']) * 100, 2) : 0;
$readRate = $quickStats['total_messages'] > 0 ? 
    round(($quickStats['read_messages'] / $quickStats['total_messages']) * 100, 2) : 0;
$campaignSuccessRate = $quickStats['total_campaigns'] > 0 ? 
    round(($quickStats['completed_campaigns'] / $quickStats['total_campaigns']) * 100, 2) : 0;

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
    <link href="assets/css/reports.css" rel="stylesheet">
    <link href="assets/css/charts.css" rel="stylesheet">
    
    <!-- Print Styles -->
    <link href="assets/css/print.css" rel="stylesheet" media="print">
</head>
<body class="reports-page">

<?php include 'includes/header.php'; ?>

<div class="main-wrapper">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="content-area">
        <div class="container-fluid">
            
            <!-- Page Header -->
            <div class="page-header no-print">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="page-title">
                            <i class="fas fa-chart-bar"></i>
                            <?= $pageTitle ?>
                        </h1>
                        <p class="page-subtitle">تحليل شامل لأداء نظام الواتساب</p>
                    </div>
                    <div class="col-md-4 text-end">
                        <div class="header-actions">
                            <button class="btn btn-outline-primary" onclick="exportReport('pdf')">
                                <i class="fas fa-file-pdf"></i> تصدير PDF
                            </button>
                            <button class="btn btn-outline-success" onclick="exportReport('excel')">
                                <i class="fas fa-file-excel"></i> تصدير Excel
                            </button>
                            <button class="btn btn-outline-info" onclick="window.print()">
                                <i class="fas fa-print"></i> طباعة
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Report Type Tabs -->
            <div class="report-tabs no-print">
                <ul class="nav nav-tabs" role="tablist">
                    <?php foreach ($reportTypes as $key => $label): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $type === $key ? 'active' : '' ?>" 
                           href="reports.php?type=<?= $key ?>&period=<?= $period ?>">
                            <?= $label ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Filters Section -->
            <div class="filters-section no-print">
                <div class="row">
                    <div class="col-md-6">
                        <div class="period-selector">
                            <label class="form-label">الفترة الزمنية:</label>
                            <div class="btn-group period-buttons" role="group">
                                <button type="button" class="btn btn-outline-primary <?= $period === '7' ? 'active' : '' ?>" 
                                        onclick="changePeriod('7')">آخر 7 أيام</button>
                                <button type="button" class="btn btn-outline-primary <?= $period === '30' ? 'active' : '' ?>" 
                                        onclick="changePeriod('30')">آخر 30 يوم</button>
                                <button type="button" class="btn btn-outline-primary <?= $period === '90' ? 'active' : '' ?>" 
                                        onclick="changePeriod('90')">آخر 3 أشهر</button>
                                <button type="button" class="btn btn-outline-primary <?= $period === '365' ? 'active' : '' ?>" 
                                        onclick="changePeriod('365')">آخر سنة</button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="custom-date-range">
                            <label class="form-label">نطاق مخصص:</label>
                            <div class="input-group">
                                <input type="date" id="customDateFrom" class="form-control" value="<?= $dateFrom ?>">
                                <span class="input-group-text">إلى</span>
                                <input type="date" id="customDateTo" class="form-control" value="<?= $dateTo ?>">
                                <button class="btn btn-primary" onclick="applyCustomDate()">تطبيق</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Stats Cards -->
            <div class="row stats-overview">
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card bg-primary">
                        <div class="stat-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?= number_format($quickStats['total_messages']) ?></h3>
                            <p>إجمالي الرسائل</p>
                            <small class="change-indicator">
                                <i class="fas fa-arrow-up"></i> آخر <?= $period ?> يوم
                            </small>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card bg-success">
                        <div class="stat-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?= $deliveryRate ?>%</h3>
                            <p>معدل التسليم</p>
                            <small class="change-indicator">
                                <?= $quickStats['delivered_messages'] ?> من <?= $quickStats['total_messages'] ?>
                            </small>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card bg-info">
                        <div class="stat-icon">
                            <i class="fas fa-eye"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?= $readRate ?>%</h3>
                            <p>معدل القراءة</p>
                            <small class="change-indicator">
                                <?= $quickStats['read_messages'] ?> من <?= $quickStats['total_messages'] ?>
                            </small>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card bg-warning">
                        <div class="stat-icon">
                            <i class="fas fa-bullhorn"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?= $campaignSuccessRate ?>%</h3>
                            <p>نجاح الحملات</p>
                            <small class="change-indicator">
                                <?= $quickStats['completed_campaigns'] ?> من <?= $quickStats['total_campaigns'] ?>
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Report Content -->
            <div class="report-content">
                
                <?php if ($type === 'overview'): ?>
                <!-- Overview Report -->
                <div class="overview-report">
                    
                    <!-- Performance Charts -->
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="chart-card">
                                <div class="chart-header">
                                    <h4>أداء الرسائل خلال الفترة</h4>
                                    <div class="chart-controls">
                                        <select id="chartPeriod" class="form-select form-select-sm">
                                            <option value="daily">يومي</option>
                                            <option value="weekly">أسبوعي</option>
                                            <option value="monthly">شهري</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="chart-body">
                                    <canvas id="messagesPerformanceChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="chart-card">
                                <div class="chart-header">
                                    <h4>توزيع حالات الرسائل</h4>
                                </div>
                                <div class="chart-body">
                                    <canvas id="messageStatusChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Activity Timeline -->
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="chart-card">
                                <div class="chart-header">
                                    <h4>أوقات النشاط</h4>
                                </div>
                                <div class="chart-body">
                                    <canvas id="activityHoursChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="chart-card">
                                <div class="chart-header">
                                    <h4>أيام النشاط</h4>
                                </div>
                                <div class="chart-body">
                                    <canvas id="activityDaysChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Top Statistics -->
                    <div class="row">
                        <div class="col-lg-4">
                            <div class="stats-card">
                                <h5>أكثر جهات الاتصال تفاعلاً</h5>
                                <div id="topContactsList" class="stats-list">
                                    <!-- سيتم ملؤها بـ JavaScript -->
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="stats-card">
                                <h5>أفضل الحملات أداءً</h5>
                                <div id="topCampaignsList" class="stats-list">
                                    <!-- سيتم ملؤها بـ JavaScript -->
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="stats-card">
                                <h5>إحصائيات أخرى</h5>
                                <div id="otherStatsList" class="stats-list">
                                    <!-- سيتم ملؤها بـ JavaScript -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php elseif ($type === 'messages'): ?>
                <!-- Messages Report -->
                <div class="messages-report">
                    
                    <!-- Messages Summary -->
                    <div class="report-summary">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="summary-item">
                                    <h4 id="totalMessagesCount">-</h4>
                                    <p>إجمالي الرسائل</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="summary-item">
                                    <h4 id="sentMessagesCount">-</h4>
                                    <p>رسائل مرسلة</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="summary-item">
                                    <h4 id="receivedMessagesCount">-</h4>
                                    <p>رسائل مستقبلة</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="summary-item">
                                    <h4 id="avgMessageLength">-</h4>
                                    <p>متوسط طول الرسالة</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Messages Charts -->
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="chart-card">
                                <h4>اتجاه الرسائل</h4>
                                <canvas id="messagesTrendChart"></canvas>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="chart-card">
                                <h4>نوع الرسائل</h4>
                                <canvas id="messageTypesChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Messages Table -->
                    <div class="data-table">
                        <h4>تفاصيل الرسائل</h4>
                        <div class="table-responsive">
                            <table id="messagesReportTable" class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>التاريخ</th>
                                        <th>المرسل/المستقبل</th>
                                        <th>النوع</th>
                                        <th>الحالة</th>
                                        <th>المحتوى</th>
                                        <th>الوقت</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- سيتم ملؤها بـ JavaScript -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <?php elseif ($type === 'campaigns'): ?>
                <!-- Campaigns Report -->
                <div class="campaigns-report">
                    
                    <!-- Campaigns Summary -->
                    <div class="report-summary">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="summary-item">
                                    <h4 id="totalCampaignsCount">-</h4>
                                    <p>إجمالي الحملات</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="summary-item">
                                    <h4 id="activeCampaignsCount">-</h4>
                                    <p>حملات نشطة</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="summary-item">
                                    <h4 id="avgCampaignSuccess">-</h4>
                                    <p>متوسط نجاح الحملات</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Campaigns Performance -->
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="chart-card">
                                <h4>أداء الحملات</h4>
                                <canvas id="campaignsPerformanceChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Campaigns Table -->
                    <div class="data-table">
                        <h4>تفاصيل الحملات</h4>
                        <div class="table-responsive">
                            <table id="campaignsReportTable" class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>اسم الحملة</th>
                                        <th>تاريخ الإنشاء</th>
                                        <th>الحالة</th>
                                        <th>المستقبلين</th>
                                        <th>المرسل</th>
                                        <th>معدل النجاح</th>
                                        <th>التكلفة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- سيتم ملؤها بـ JavaScript -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <?php elseif ($type === 'contacts'): ?>
                <!-- Contacts Report -->
                <div class="contacts-report">
                    
                    <!-- Contacts Summary -->
                    <div class="report-summary">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="summary-item">
                                    <h4 id="totalContactsCount">-</h4>
                                    <p>إجمالي جهات الاتصال</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="summary-item">
                                    <h4 id="activeContactsCount">-</h4>
                                    <p>جهات اتصال نشطة</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="summary-item">
                                    <h4 id="newContactsCount">-</h4>
                                    <p>جهات اتصال جديدة</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="summary-item">
                                    <h4 id="groupsCount">-</h4>
                                    <p>المجموعات</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Contacts Growth -->
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="chart-card">
                                <h4>نمو جهات الاتصال</h4>
                                <canvas id="contactsGrowthChart"></canvas>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="chart-card">
                                <h4>توزيع المجموعات</h4>
                                <canvas id="contactGroupsChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <?php elseif ($type === 'performance'): ?>
                <!-- Performance Analysis -->
                <div class="performance-report">
                    
                    <!-- KPI Cards -->
                    <div class="kpi-section">
                        <div class="row">
                            <div class="col-lg-2 col-md-4">
                                <div class="kpi-card">
                                    <div class="kpi-value" id="kpiDeliveryRate">-</div>
                                    <div class="kpi-label">معدل التسليم</div>
                                    <div class="kpi-change" id="kpiDeliveryChange">-</div>
                                </div>
                            </div>
                            <div class="col-lg-2 col-md-4">
                                <div class="kpi-card">
                                    <div class="kpi-value" id="kpiReadRate">-</div>
                                    <div class="kpi-label">معدل القراءة</div>
                                    <div class="kpi-change" id="kpiReadChange">-</div>
                                </div>
                            </div>
                            <div class="col-lg-2 col-md-4">
                                <div class="kpi-card">
                                    <div class="kpi-value" id="kpiResponseRate">-</div>
                                    <div class="kpi-label">معدل الاستجابة</div>
                                    <div class="kpi-change" id="kpiResponseChange">-</div>
                                </div>
                            </div>
                            <div class="col-lg-2 col-md-4">
                                <div class="kpi-card">
                                    <div class="kpi-value" id="kpiEngagementRate">-</div>
                                    <div class="kpi-label">معدل التفاعل</div>
                                    <div class="kpi-change" id="kpiEngagementChange">-</div>
                                </div>
                            </div>
                            <div class="col-lg-2 col-md-4">
                                <div class="kpi-card">
                                    <div class="kpi-value" id="kpiConversionRate">-</div>
                                    <div class="kpi-label">معدل التحويل</div>
                                    <div class="kpi-change" id="kpiConversionChange">-</div>
                                </div>
                            </div>
                            <div class="col-lg-2 col-md-4">
                                <div class="kpi-card">
                                    <div class="kpi-value" id="kpiROI">-</div>
                                    <div class="kpi-label">عائد الاستثمار</div>
                                    <div class="kpi-change" id="kpiROIChange">-</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Performance Trends -->
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="chart-card">
                                <h4>اتجاهات الأداء</h4>
                                <canvas id="performanceTrendsChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Performance Comparison -->
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="chart-card">
                                <h4>مقارنة الفترات</h4>
                                <canvas id="periodComparisonChart"></canvas>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="chart-card">
                                <h4>تحليل الجودة</h4>
                                <canvas id="qualityAnalysisChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <?php elseif ($type === 'financial'): ?>
                <!-- Financial Report -->
                <div class="financial-report">
                    
                    <!-- Financial Summary -->
                    <div class="financial-summary">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="financial-card">
                                    <h4 id="totalRevenue">-</h4>
                                    <p>إجمالي الإيرادات</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="financial-card">
                                    <h4 id="totalCosts">-</h4>
                                    <p>إجمالي التكاليف</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="financial-card">
                                    <h4 id="netProfit">-</h4>
                                    <p>صافي الربح</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="financial-card">
                                    <h4 id="profitMargin">-</h4>
                                    <p>هامش الربح</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Financial Charts -->
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="chart-card">
                                <h4>التدفق النقدي</h4>
                                <canvas id="cashFlowChart"></canvas>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="chart-card">
                                <h4>توزيع التكاليف</h4>
                                <canvas id="costDistributionChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Loading Modal -->
<div class="modal fade" id="loadingModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-body text-center">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">جاري التحميل...</span>
                </div>
                <p class="mt-2">جاري إنشاء التقرير...</p>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript Files -->
<script src="assets/js/jquery.min.js"></script>
<script src="assets/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/chart.js"></script>
<script src="assets/js/main.js"></script>

<!-- Reports JavaScript -->
<script>
// متغيرات عامة
let currentReportType = '<?= $type ?>';
let currentPeriod = '<?= $period ?>';
let currentDateFrom = '<?= $dateFrom ?>';
let currentDateTo = '<?= $dateTo ?>';
let charts = {};

// تشغيل الصفحة
$(document).ready(function() {
    initializeReports();
    loadReportData();
});

// تهيئة التقارير
function initializeReports() {
    // تهيئة الرسوم البيانية حسب نوع التقرير
    switch(currentReportType) {
        case 'overview':
            initializeOverviewCharts();
            break;
        case 'messages':
            initializeMessagesCharts();
            break;
        case 'campaigns':
            initializeCampaignsCharts();
            break;
        case 'contacts':
            initializeContactsCharts();
            break;
        case 'performance':
            initializePerformanceCharts();
            break;
        case 'financial':
            initializeFinancialCharts();
            break;
    }
    
    // تهيئة الأحداث
    initializeEvents();
}

// تهيئة الأحداث
function initializeEvents() {
    // تغيير نوع المخطط
    $('#chartPeriod').on('change', function() {
        loadReportData();
    });
    
    // أزرار الفترات السريعة
    $('.period-buttons .btn').on('click', function() {
        const period = $(this).text();
        changePeriod(period);
    });
}

// تغيير الفترة
function changePeriod(period) {
    currentPeriod = period;
    const url = `reports.php?type=${currentReportType}&period=${period}`;
    window.location.href = url;
}

// تطبيق التاريخ المخصص
function applyCustomDate() {
    const dateFrom = $('#customDateFrom').val();
    const dateTo = $('#customDateTo').val();
    
    if (!dateFrom || !dateTo) {
        showAlert('warning', 'يرجى تحديد تاريخ البداية والنهاية');
        return;
    }
    
    if (dateFrom > dateTo) {
        showAlert('warning', 'تاريخ البداية لا يمكن أن يكون بعد تاريخ النهاية');
        return;
    }
    
    currentDateFrom = dateFrom;
    currentDateTo = dateTo;
    
    const url = `reports.php?type=${currentReportType}&date_from=${dateFrom}&date_to=${dateTo}`;
    window.location.href = url;
}

// تحميل بيانات التقرير
function loadReportData() {
    showLoading();
    
    const params = {
        action: 'generate',
        type: currentReportType,
        date_from: currentDateFrom,
        date_to: currentDateTo,
        format: 'json'
    };
    
    $.get('api/reports.php', params)
    .done(function(response) {
        if (response.success) {
            populateReportData(response.data);
        } else {
            showAlert('error', 'خطأ في تحميل التقرير: ' + response.message);
        }
    })
    .fail(function() {
        showAlert('error', 'خطأ في الاتصال بالخادم');
    })
    .always(function() {
        hideLoading();
    });
}

// ملء بيانات التقرير
function populateReportData(data) {
    switch(currentReportType) {
        case 'overview':
            populateOverviewData(data);
            break;
        case 'messages':
            populateMessagesData(data);
            break;
        case 'campaigns':
            populateCampaignsData(data);
            break;
        case 'contacts':
            populateContactsData(data);
            break;
        case 'performance':
            populatePerformanceData(data);
            break;
        case 'financial':
            populateFinancialData(data);
            break;
    }
}

// تهيئة مخططات النظرة العامة
function initializeOverviewCharts() {
    // مخطط أداء الرسائل
    const ctx1 = document.getElementById('messagesPerformanceChart');
    if (ctx1) {
        charts.messagesPerformance = new Chart(ctx1, {
            type: 'line',
            data: {
                labels: [],
                datasets: [{
                    label: 'رسائل مرسلة',
                    data: [],
                    borderColor: '#007bff',
                    backgroundColor: 'rgba(0, 123, 255, 0.1)',
                    tension: 0.4
                }, {
                    label: 'رسائل مستلمة',
                    data: [],
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }
    
    // مخطط حالات الرسائل
    const ctx2 = document.getElementById('messageStatusChart');
    if (ctx2) {
        charts.messageStatus = new Chart(ctx2, {
            type: 'doughnut',
            data: {
                labels: ['مُسلمة', 'مقروءة', 'فاشلة', 'معلقة'],
                datasets: [{
                    data: [],
                    backgroundColor: [
                        '#28a745',
                        '#007bff', 
                        '#dc3545',
                        '#ffc107'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }
    
    // مخطط أوقات النشاط
    const ctx3 = document.getElementById('activityHoursChart');
    if (ctx3) {
        charts.activityHours = new Chart(ctx3, {
            type: 'bar',
            data: {
                labels: Array.from({length: 24}, (_, i) => i + ':00'),
                datasets: [{
                    label: 'عدد الرسائل',
                    data: [],
                    backgroundColor: 'rgba(0, 123, 255, 0.8)'
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }
    
    // مخطط أيام النشاط
    const ctx4 = document.getElementById('activityDaysChart');
    if (ctx4) {
        charts.activityDays = new Chart(ctx4, {
            type: 'bar',
            data: {
                labels: ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'],
                datasets: [{
                    label: 'عدد الرسائل',
                    data: [],
                    backgroundColor: 'rgba(40, 167, 69, 0.8)'
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }
}

// ملء بيانات النظرة العامة
function populateOverviewData(data) {
    // تحديث المخططات
    if (charts.messagesPerformance && data.messages_trend) {
        charts.messagesPerformance.data.labels = data.messages_trend.labels;
        charts.messagesPerformance.data.datasets[0].data = data.messages_trend.sent;
        charts.messagesPerformance.data.datasets[1].data = data.messages_trend.received;
        charts.messagesPerformance.update();
    }
    
    if (charts.messageStatus && data.message_status) {
        charts.messageStatus.data.datasets[0].data = data.message_status.data;
        charts.messageStatus.update();
    }
    
    if (charts.activityHours && data.activity_hours) {
        charts.activityHours.data.datasets[0].data = data.activity_hours;
        charts.activityHours.update();
    }
    
    if (charts.activityDays && data.activity_days) {
        charts.activityDays.data.datasets[0].data = data.activity_days;
        charts.activityDays.update();
    }
    
    // تحديث القوائم
    if (data.top_contacts) {
        updateTopContactsList(data.top_contacts);
    }
    
    if (data.top_campaigns) {
        updateTopCampaignsList(data.top_campaigns);
    }
}

// تحديث قائمة أكثر جهات الاتصال تفاعلاً
function updateTopContactsList(contacts) {
    const container = $('#topContactsList');
    container.empty();
    
    contacts.forEach((contact, index) => {
        const item = `
            <div class="stats-item">
                <div class="stats-rank">${index + 1}</div>
                <div class="stats-info">
                    <div class="stats-name">${escapeHtml(contact.name || contact.phone)}</div>
                    <div class="stats-value">${contact.message_count} رسالة</div>
                </div>
            </div>
        `;
        container.append(item);
    });
}

// تحديث قائمة أفضل الحملات
function updateTopCampaignsList(campaigns) {
    const container = $('#topCampaignsList');
    container.empty();
    
    campaigns.forEach((campaign, index) => {
        const successRate = campaign.total_recipients > 0 ? 
            Math.round((campaign.delivered_count / campaign.total_recipients) * 100) : 0;
        
        const item = `
            <div class="stats-item">
                <div class="stats-rank">${index + 1}</div>
                <div class="stats-info">
                    <div class="stats-name">${escapeHtml(campaign.name)}</div>
                    <div class="stats-value">${successRate}% نجاح</div>
                </div>
            </div>
        `;
        container.append(item);
    });
}

// تصدير التقرير
function exportReport(format) {
    showLoading();
    
    const params = {
        action: 'export',
        type: currentReportType,
        format: format,
        date_from: currentDateFrom,
        date_to: currentDateTo
    };
    
    const url = 'api/reports.php?' + $.param(params);
    
    // فتح رابط التحميل في نافذة جديدة
    const link = document.createElement('a');
    link.href = url;
    link.download = `report_${currentReportType}_${currentDateFrom}_${currentDateTo}.${format}`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    hideLoading();
}

// دوال المساعدة
function showLoading() {
    $('#loadingModal').modal('show');
}

function hideLoading() {
    $('#loadingModal').modal('hide');
}

function showAlert(type, message) {
    const alertClass = type === 'error' ? 'danger' : type;
    const alertHtml = `
        <div class="alert alert-${alertClass} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    $('.content-area').prepend(alertHtml);
    
    setTimeout(() => {
        $('.alert').fadeOut();
    }, 5000);
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// تهيئة باقي أنواع المخططات (ستتم إضافتها لاحقاً)
function initializeMessagesCharts() {
    // مخططات تقرير الرسائل
}

function initializeCampaignsCharts() {
    // مخططات تقرير الحملات
}

function initializeContactsCharts() {
    // مخططات تقرير جهات الاتصال
}

function initializePerformanceCharts() {
    // مخططات تحليل الأداء
}

function initializeFinancialCharts() {
    // مخططات التقرير المالي
}

// دوال ملء البيانات الأخرى
function populateMessagesData(data) {
    // ملء بيانات تقرير الرسائل
}

function populateCampaignsData(data) {
    // ملء بيانات تقرير الحملات
}

function populateContactsData(data) {
    // ملء بيانات تقرير جهات الاتصال
}

function populatePerformanceData(data) {
    // ملء بيانات تحليل الأداء
}

function populateFinancialData(data) {
    // ملء بيانات التقرير المالي
}
</script>

</body>
</html>