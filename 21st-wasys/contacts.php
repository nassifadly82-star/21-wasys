<?php
/**
 * WaSys Contacts Management Page
 * 
 * صفحة إدارة جهات الاتصال مع الاستيراد والتصدير
 * تدعم البحث والفلترة والتجميع والتحرير المتقدم
 * 
 * @package WaSys
 * @author WaSys Team
 * @version 1.0
 */

define('WASYS_SECURE', true);

// تحميل الملفات المطلوبة
require_once 'config/config.php';
require_once 'includes/Database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// التحقق من تسجيل الدخول
requireLogin();

// التحقق من الصلاحيات
if (!checkPermission('view_contacts', false)) {
    header('HTTP/1.0 403 Forbidden');
    include 'errors/403.php';
    exit;
}

$db = Database::getInstance();
$currentUser = getCurrentUser();

// معالجة الإجراءات
$action = $_GET['action'] ?? 'list';
$contactId = $_GET['id'] ?? null;

// جلب الإحصائيات
$stats = getContactsStats();

// جلب المجموعات
$groups = getContactGroups();

// معاملات البحث والفلترة
$filters = [
    'search' => $_GET['search'] ?? '',
    'group' => $_GET['group'] ?? '',
    'status' => $_GET['status'] ?? '',
    'source' => $_GET['source'] ?? '',
    'country' => $_GET['country'] ?? '',
    'sort' => $_GET['sort'] ?? 'name',
    'order' => $_GET['order'] ?? 'asc',
    'page' => max(1, (int)($_GET['page'] ?? 1)),
    'limit' => min(100, max(10, (int)($_GET['limit'] ?? 25)))
];

// جلب جهات الاتصال مع الفلاتر
$contactsResult = getFilteredContacts($filters);
$contacts = $contactsResult['contacts'];
$totalContacts = $contactsResult['total'];
$totalPages = ceil($totalContacts / $filters['limit']);

// معالجة إجراءات POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handleContactActions();
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة جهات الاتصال - WaSys</title>
    
    <!-- CSS Files -->
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/fontawesome.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="assets/css/contacts.css" rel="stylesheet">
    
    <style>
        .contacts-header {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: transform 0.2s;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
        }
        
        .stat-card.total { border-top: 4px solid #007bff; }
        .stat-card.active { border-top: 4px solid #28a745; }
        .stat-card.inactive { border-top: 4px solid #dc3545; }
        .stat-card.groups { border-top: 4px solid #ffc107; }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 8px;
        }
        
        .stat-card.total .stat-number { color: #007bff; }
        .stat-card.active .stat-number { color: #28a745; }
        .stat-card.inactive .stat-number { color: #dc3545; }
        .stat-card.groups .stat-number { color: #ffc107; }
        
        .stat-label {
            color: #6c757d;
            font-size: 14px;
            margin: 0;
        }
        
        .filters-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .filters-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        
        .filter-group label {
            font-weight: 600;
            margin-bottom: 5px;
            color: #495057;
        }
        
        .actions-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .bulk-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .bulk-actions.hidden {
            display: none;
        }
        
        .contacts-table-container {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .contacts-table {
            width: 100%;
            margin: 0;
        }
        
        .contacts-table th {
            background: #f8f9fa;
            font-weight: 600;
            border-bottom: 2px solid #dee2e6;
            padding: 15px 10px;
            text-align: center;
        }
        
        .contacts-table td {
            padding: 12px 10px;
            vertical-align: middle;
            border-bottom: 1px solid #dee2e6;
        }
        
        .contacts-table tr:hover {
            background: #f8f9fa;
        }
        
        .contact-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #6c757d;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin: 0 auto;
        }
        
        .contact-info {
            text-align: right;
        }
        
        .contact-name {
            font-weight: 600;
            color: #495057;
            margin-bottom: 4px;
        }
        
        .contact-phone {
            color: #6c757d;
            font-size: 14px;
            direction: ltr;
            text-align: right;
        }
        
        .contact-email {
            color: #007bff;
            font-size: 13px;
        }
        
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-badge.active {
            background: #d4edda;
            color: #155724;
        }
        
        .status-badge.inactive {
            background: #f8d7da;
            color: #721c24;
        }
        
        .status-badge.blocked {
            background: #f1f3f4;
            color: #5f6368;
        }
        
        .group-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
            justify-content: center;
        }
        
        .group-tag {
            background: #e9ecef;
            color: #495057;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 11px;
        }
        
        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 5px;
        }
        
        .action-btn {
            width: 30px;
            height: 30px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
        }
        
        .action-btn.edit {
            background: #007bff;
            color: #fff;
        }
        
        .action-btn.message {
            background: #28a745;
            color: #fff;
        }
        
        .action-btn.delete {
            background: #dc3545;
            color: #fff;
        }
        
        .action-btn:hover {
            opacity: 0.8;
        }
        
        .pagination-container {
            display: flex;
            justify-content: between;
            align-items: center;
            padding: 20px;
            background: #fff;
        }
        
        .pagination-info {
            color: #6c757d;
            font-size: 14px;
        }
        
        .import-export-section {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .import-export-buttons {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .dropzone {
            border: 2px dashed #ccc;
            border-radius: 8px;
            padding: 40px;
            text-align: center;
            margin-top: 15px;
            transition: all 0.3s;
        }
        
        .dropzone.dragover {
            border-color: #007bff;
            background: #f8f9ff;
        }
        
        .selected-count {
            background: #007bff;
            color: #fff;
            padding: 8px 12px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }
        
        @media (max-width: 768px) {
            .filters-row {
                grid-template-columns: 1fr;
            }
            
            .actions-bar {
                flex-direction: column;
                align-items: stretch;
            }
            
            .contacts-table-container {
                overflow-x: auto;
            }
            
            .contacts-table {
                min-width: 800px;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 p-0">
                <?php include 'includes/sidebar.php'; ?>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10">
                <!-- رأس الصفحة -->
                <div class="contacts-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-1">إدارة جهات الاتصال</h4>
                            <p class="text-muted mb-0">إدارة وتنظيم قاعدة بيانات جهات الاتصال</p>
                        </div>
                        <div class="d-flex gap-2">
                            <button class="btn btn-success" id="addContactBtn">
                                <i class="fas fa-plus"></i> إضافة جهة اتصال
                            </button>
                            <button class="btn btn-primary" id="importContactsBtn">
                                <i class="fas fa-upload"></i> استيراد
                            </button>
                            <button class="btn btn-outline-primary" id="exportContactsBtn">
                                <i class="fas fa-download"></i> تصدير
                            </button>
                        </div>
                    </div>
                </div>

                <!-- الإحصائيات -->
                <div class="stats-row">
                    <div class="stat-card total">
                        <div class="stat-number"><?php echo formatNumber($stats['total']); ?></div>
                        <p class="stat-label">إجمالي جهات الاتصال</p>
                    </div>
                    <div class="stat-card active">
                        <div class="stat-number"><?php echo formatNumber($stats['active']); ?></div>
                        <p class="stat-label">نشط</p>
                    </div>
                    <div class="stat-card inactive">
                        <div class="stat-number"><?php echo formatNumber($stats['inactive']); ?></div>
                        <p class="stat-label">غير نشط</p>
                    </div>
                    <div class="stat-card groups">
                        <div class="stat-number"><?php echo formatNumber($stats['groups']); ?></div>
                        <p class="stat-label">المجموعات</p>
                    </div>
                </div>

                <!-- الاستيراد والتصدير -->
                <div class="import-export-section">
                    <h5 class="mb-3">
                        <i class="fas fa-exchange-alt"></i> استيراد وتصدير جهات الاتصال
                    </h5>
                    <div class="import-export-buttons">
                        <button class="btn btn-success" onclick="showImportModal()">
                            <i class="fas fa-file-excel"></i> استيراد من Excel
                        </button>
                        <button class="btn btn-info" onclick="showImportModal('csv')">
                            <i class="fas fa-file-csv"></i> استيراد من CSV
                        </button>
                        <button class="btn btn-warning" onclick="exportContacts('excel')">
                            <i class="fas fa-file-excel"></i> تصدير إلى Excel
                        </button>
                        <button class="btn btn-secondary" onclick="exportContacts('csv')">
                            <i class="fas fa-file-csv"></i> تصدير إلى CSV
                        </button>
                        <button class="btn btn-danger" onclick="exportContacts('pdf')">
                            <i class="fas fa-file-pdf"></i> تصدير إلى PDF
                        </button>
                    </div>
                </div>

                <!-- الفلاتر -->
                <div class="filters-section">
                    <form method="GET" id="filtersForm">
                        <div class="filters-row">
                            <div class="filter-group">
                                <label>البحث</label>
                                <input type="text" class="form-control" name="search" 
                                       value="<?php echo htmlspecialchars($filters['search']); ?>"
                                       placeholder="البحث في الاسم، الهاتف، البريد...">
                            </div>
                            
                            <div class="filter-group">
                                <label>المجموعة</label>
                                <select class="form-control" name="group">
                                    <option value="">جميع المجموعات</option>
                                    <?php foreach ($groups as $group): ?>
                                    <option value="<?php echo $group['id']; ?>" 
                                            <?php echo $filters['group'] == $group['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($group['name']); ?>
                                        (<?php echo $group['contact_count']; ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="filter-group">
                                <label>الحالة</label>
                                <select class="form-control" name="status">
                                    <option value="">جميع الحالات</option>
                                    <option value="active" <?php echo $filters['status'] === 'active' ? 'selected' : ''; ?>>نشط</option>
                                    <option value="inactive" <?php echo $filters['status'] === 'inactive' ? 'selected' : ''; ?>>غير نشط</option>
                                    <option value="blocked" <?php echo $filters['status'] === 'blocked' ? 'selected' : ''; ?>>محظور</option>
                                </select>
                            </div>
                            
                            <div class="filter-group">
                                <label>المصدر</label>
                                <select class="form-control" name="source">
                                    <option value="">جميع المصادر</option>
                                    <option value="manual" <?php echo $filters['source'] === 'manual' ? 'selected' : ''; ?>>إدخال يدوي</option>
                                    <option value="import" <?php echo $filters['source'] === 'import' ? 'selected' : ''; ?>>استيراد</option>
                                    <option value="whatsapp" <?php echo $filters['source'] === 'whatsapp' ? 'selected' : ''; ?>>WhatsApp</option>
                                    <option value="api" <?php echo $filters['source'] === 'api' ? 'selected' : ''; ?>>API</option>
                                </select>
                            </div>
                            
                            <div class="filter-group">
                                <label>الدولة</label>
                                <select class="form-control" name="country">
                                    <option value="">جميع الدول</option>
                                    <option value="EG" <?php echo $filters['country'] === 'EG' ? 'selected' : ''; ?>>مصر</option>
                                    <option value="SA" <?php echo $filters['country'] === 'SA' ? 'selected' : ''; ?>>السعودية</option>
                                    <option value="AE" <?php echo $filters['country'] === 'AE' ? 'selected' : ''; ?>>الإمارات</option>
                                    <option value="KW" <?php echo $filters['country'] === 'KW' ? 'selected' : ''; ?>>الكويت</option>
                                </select>
                            </div>
                            
                            <div class="filter-group">
                                <label>&nbsp;</label>
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i> بحث
                                    </button>
                                    <button type="button" class="btn btn-secondary" onclick="clearFilters()">
                                        <i class="fas fa-times"></i> مسح
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- شريط الإجراءات -->
                <div class="actions-bar">
                    <div class="d-flex align-items-center gap-3">
                        <div class="bulk-actions hidden" id="bulkActions">
                            <span class="selected-count" id="selectedCount">0 محدد</span>
                            <button class="btn btn-sm btn-success" onclick="bulkMessage()">
                                <i class="fas fa-comment"></i> إرسال رسالة
                            </button>
                            <button class="btn btn-sm btn-warning" onclick="bulkGroup()">
                                <i class="fas fa-layer-group"></i> إضافة لمجموعة
                            </button>
                            <button class="btn btn-sm btn-danger" onclick="bulkDelete()">
                                <i class="fas fa-trash"></i> حذف
                            </button>
                        </div>
                    </div>
                    
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted">عرض:</span>
                        <select class="form-control form-control-sm" style="width: auto;" onchange="changeLimit(this.value)">
                            <option value="25" <?php echo $filters['limit'] == 25 ? 'selected' : ''; ?>>25</option>
                            <option value="50" <?php echo $filters['limit'] == 50 ? 'selected' : ''; ?>>50</option>
                            <option value="100" <?php echo $filters['limit'] == 100 ? 'selected' : ''; ?>>100</option>
                        </select>
                        <span class="text-muted">جهة اتصال</span>
                    </div>
                </div>

                <!-- جدول جهات الاتصال -->
                <div class="contacts-table-container">
                    <table class="contacts-table table table-hover mb-0">
                        <thead>
                            <tr>
                                <th width="50">
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" id="selectAll">
                                    </div>
                                </th>
                                <th width="60">الصورة</th>
                                <th>
                                    <a href="<?php echo buildSortUrl('name', $filters); ?>" class="text-decoration-none text-dark">
                                        معلومات الاتصال
                                        <?php echo getSortIcon('name', $filters); ?>
                                    </a>
                                </th>
                                <th>
                                    <a href="<?php echo buildSortUrl('country', $filters); ?>" class="text-decoration-none text-dark">
                                        الدولة
                                        <?php echo getSortIcon('country', $filters); ?>
                                    </a>
                                </th>
                                <th>الحالة</th>
                                <th>المجموعات</th>
                                <th>
                                    <a href="<?php echo buildSortUrl('created_at', $filters); ?>" class="text-decoration-none text-dark">
                                        تاريخ الإضافة
                                        <?php echo getSortIcon('created_at', $filters); ?>
                                    </a>
                                </th>
                                <th width="120">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($contacts)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <i class="fas fa-address-book fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">لا توجد جهات اتصال</h5>
                                    <p class="text-muted">ابدأ بإضافة جهات اتصال جديدة أو استيراد قائمة موجودة</p>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($contacts as $contact): ?>
                            <tr>
                                <td>
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input contact-checkbox" 
                                               value="<?php echo $contact['id']; ?>">
                                    </div>
                                </td>
                                <td>
                                    <div class="contact-avatar">
                                        <?php if (!empty($contact['avatar'])): ?>
                                            <img src="<?php echo $contact['avatar']; ?>" alt="Avatar" 
                                                 style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                                        <?php else: ?>
                                            <?php echo strtoupper(substr($contact['name'], 0, 1)); ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="contact-info">
                                        <div class="contact-name"><?php echo htmlspecialchars($contact['name']); ?></div>
                                        <div class="contact-phone"><?php echo htmlspecialchars($contact['phone']); ?></div>
                                        <?php if (!empty($contact['email'])): ?>
                                        <div class="contact-email"><?php echo htmlspecialchars($contact['email']); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if (!empty($contact['country'])): ?>
                                        <span class="badge badge-secondary">
                                            <?php echo getCountryName($contact['country']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $contact['status']; ?>">
                                        <?php echo getStatusText($contact['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="group-tags">
                                        <?php if (!empty($contact['groups'])): ?>
                                            <?php foreach (explode(',', $contact['groups']) as $group): ?>
                                                <span class="group-tag"><?php echo htmlspecialchars(trim($group)); ?></span>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?php echo date('Y-m-d', strtotime($contact['created_at'])); ?>
                                    </small>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="action-btn edit" onclick="editContact(<?php echo $contact['id']; ?>)" title="تحرير">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="action-btn message" onclick="sendMessage(<?php echo $contact['id']; ?>)" title="إرسال رسالة">
                                            <i class="fas fa-comment"></i>
                                        </button>
                                        <button class="action-btn delete" onclick="deleteContact(<?php echo $contact['id']; ?>)" title="حذف">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    
                    <!-- الترقيم -->
                    <?php if ($totalPages > 1): ?>
                    <div class="pagination-container">
                        <div class="pagination-info">
                            عرض <?php echo (($filters['page'] - 1) * $filters['limit']) + 1; ?> - 
                            <?php echo min($filters['page'] * $filters['limit'], $totalContacts); ?> 
                            من إجمالي <?php echo formatNumber($totalContacts); ?> جهة اتصال
                        </div>
                        
                        <nav>
                            <ul class="pagination mb-0">
                                <?php if ($filters['page'] > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="<?php echo buildPageUrl($filters['page'] - 1, $filters); ?>">السابق</a>
                                </li>
                                <?php endif; ?>
                                
                                <?php
                                $startPage = max(1, $filters['page'] - 2);
                                $endPage = min($totalPages, $filters['page'] + 2);
                                
                                for ($i = $startPage; $i <= $endPage; $i++):
                                ?>
                                <li class="page-item <?php echo $i == $filters['page'] ? 'active' : ''; ?>">
                                    <a class="page-link" href="<?php echo buildPageUrl($i, $filters); ?>"><?php echo $i; ?></a>
                                </li>
                                <?php endfor; ?>
                                
                                <?php if ($filters['page'] < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="<?php echo buildPageUrl($filters['page'] + 1, $filters); ?>">التالي</a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: إضافة/تحرير جهة اتصال -->
    <div class="modal fade" id="contactModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="contactModalTitle">إضافة جهة اتصال جديدة</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="contactForm">
                    <div class="modal-body">
                        <input type="hidden" id="contactId" name="contact_id">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>الاسم *</label>
                                    <input type="text" class="form-control" id="contactName" name="name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>رقم الهاتف *</label>
                                    <input type="tel" class="form-control" id="contactPhone" name="phone" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>البريد الإلكتروني</label>
                                    <input type="email" class="form-control" id="contactEmail" name="email">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>الدولة</label>
                                    <select class="form-control" id="contactCountry" name="country">
                                        <option value="">اختر الدولة</option>
                                        <option value="EG">مصر</option>
                                        <option value="SA">السعودية</option>
                                        <option value="AE">الإمارات</option>
                                        <option value="KW">الكويت</option>
                                        <option value="QA">قطر</option>
                                        <option value="BH">البحرين</option>
                                        <option value="OM">عمان</option>
                                        <option value="JO">الأردن</option>
                                        <option value="LB">لبنان</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>الحالة</label>
                                    <select class="form-control" id="contactStatus" name="status">
                                        <option value="active">نشط</option>
                                        <option value="inactive">غير نشط</option>
                                        <option value="blocked">محظور</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>المجموعات</label>
                                    <select class="form-control" id="contactGroups" name="groups[]" multiple>
                                        <?php foreach ($groups as $group): ?>
                                        <option value="<?php echo $group['id']; ?>">
                                            <?php echo htmlspecialchars($group['name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="form-text text-muted">يمكن اختيار أكثر من مجموعة</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>ملاحظات</label>
                            <textarea class="form-control" id="contactNotes" name="notes" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary">حفظ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal: استيراد جهات الاتصال -->
    <div class="modal fade" id="importModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">استيراد جهات الاتصال</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="import-steps">
                        <div class="step active" id="step1">
                            <h6>الخطوة 1: اختيار الملف</h6>
                            <div class="dropzone" id="importDropzone">
                                <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                                <p>اسحب وأفلت الملف هنا أو انقر للاختيار</p>
                                <p class="text-muted">يدعم ملفات Excel (.xlsx) و CSV (.csv)</p>
                                <input type="file" id="importFile" accept=".xlsx,.xls,.csv" style="display: none;">
                            </div>
                        </div>
                        
                        <div class="step" id="step2" style="display: none;">
                            <h6>الخطوة 2: مطابقة الأعمدة</h6>
                            <div id="columnMapping"></div>
                        </div>
                        
                        <div class="step" id="step3" style="display: none;">
                            <h6>الخطوة 3: معاينة البيانات</h6>
                            <div id="dataPreview"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">إلغاء</button>
                    <button type="button" class="btn btn-primary" id="importBtn" style="display: none;">استيراد</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Input file مخفي -->
    <input type="file" id="hiddenFileInput" style="display: none;" accept=".xlsx,.xls,.csv">

    <!-- JavaScript Files -->
    <script src="assets/js/jquery.min.js"></script>
    <script src="assets/js/bootstrap.min.js"></script>
    <script src="assets/js/main.js"></script>
    
    <script>
    $(document).ready(function() {
        // تفعيل الوظائف
        initializeContactsPage();
    });

    function initializeContactsPage() {
        // تحديد الكل
        $('#selectAll').change(function() {
            $('.contact-checkbox').prop('checked', this.checked);
            updateBulkActions();
        });
        
        // تحديد فردي
        $('.contact-checkbox').change(function() {
            updateBulkActions();
        });
        
        // إضافة جهة اتصال
        $('#addContactBtn').click(function() {
            showContactModal();
        });
        
        // حفظ جهة الاتصال
        $('#contactForm').submit(function(e) {
            e.preventDefault();
            saveContact();
        });
        
        // استيراد
        $('#importContactsBtn').click(function() {
            showImportModal();
        });
        
        // ملف الاستيراد
        $('#importFile, #hiddenFileInput').change(function() {
            if (this.files.length > 0) {
                processImportFile(this.files[0]);
            }
        });
        
        // Dropzone
        setupDropzone();
        
        // البحث السريع
        let searchTimeout;
        $('input[name="search"]').on('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                $('#filtersForm').submit();
            }, 500);
        });
    }

    function updateBulkActions() {
        const selectedCount = $('.contact-checkbox:checked').length;
        const bulkActions = $('#bulkActions');
        const selectedCountEl = $('#selectedCount');
        
        if (selectedCount > 0) {
            bulkActions.removeClass('hidden');
            selectedCountEl.text(selectedCount + ' محدد');
        } else {
            bulkActions.addClass('hidden');
        }
        
        // تحديث تحديد الكل
        const totalCheckboxes = $('.contact-checkbox').length;
        $('#selectAll').prop('indeterminate', selectedCount > 0 && selectedCount < totalCheckboxes);
        $('#selectAll').prop('checked', selectedCount === totalCheckboxes);
    }

    function showContactModal(contactId = null) {
        const modal = $('#contactModal');
        const title = $('#contactModalTitle');
        const form = $('#contactForm')[0];
        
        // إعادة تعيين النموذج
        form.reset();
        $('#contactId').val('');
        
        if (contactId) {
            title.text('تحرير جهة الاتصال');
            // جلب بيانات جهة الاتصال
            loadContactData(contactId);
        } else {
            title.text('إضافة جهة اتصال جديدة');
        }
        
        modal.modal('show');
    }

    function loadContactData(contactId) {
        $.get('/api/contacts.php', {
            action: 'get',
            id: contactId
        }, function(response) {
            if (response.success) {
                const contact = response.data;
                $('#contactId').val(contact.id);
                $('#contactName').val(contact.name);
                $('#contactPhone').val(contact.phone);
                $('#contactEmail').val(contact.email);
                $('#contactCountry').val(contact.country);
                $('#contactStatus').val(contact.status);
                $('#contactNotes').val(contact.notes);
                
                // تحديد المجموعات
                if (contact.groups) {
                    $('#contactGroups').val(contact.groups.split(','));
                }
            }
        });
    }

    function saveContact() {
        const formData = new FormData($('#contactForm')[0]);
        const contactId = $('#contactId').val();
        const isEdit = contactId !== '';
        
        const url = '/api/contacts.php';
        formData.append('action', isEdit ? 'update' : 'add');
        
        $.ajax({
            url: url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    $('#contactModal').modal('hide');
                    showToast('تم ' + (isEdit ? 'تحديث' : 'إضافة') + ' جهة الاتصال بنجاح', 'success');
                    location.reload();
                } else {
                    showToast('خطأ: ' + response.message, 'error');
                }
            },
            error: function() {
                showToast('حدث خطأ في الشبكة', 'error');
            }
        });
    }

    function editContact(contactId) {
        showContactModal(contactId);
    }

    function deleteContact(contactId) {
        if (confirm('هل أنت متأكد من حذف جهة الاتصال هذه؟')) {
            $.post('/api/contacts.php', {
                action: 'delete',
                id: contactId
            }, function(response) {
                if (response.success) {
                    showToast('تم حذف جهة الاتصال بنجاح', 'success');
                    location.reload();
                } else {
                    showToast('خطأ: ' + response.message, 'error');
                }
            });
        }
    }

    function sendMessage(contactId) {
        window.location.href = '/messages.php?contact=' + contactId;
    }

    function bulkMessage() {
        const selectedIds = getSelectedIds();
        if (selectedIds.length === 0) return;
        
        window.location.href = '/campaigns.php?action=new&contacts=' + selectedIds.join(',');
    }

    function bulkGroup() {
        const selectedIds = getSelectedIds();
        if (selectedIds.length === 0) return;
        
        // نافذة لاختيار المجموعة
        const groupId = prompt('معرف المجموعة:');
        if (groupId) {
            $.post('/api/contacts.php', {
                action: 'bulk_group',
                contacts: selectedIds,
                group_id: groupId
            }, function(response) {
                if (response.success) {
                    showToast('تم إضافة جهات الاتصال للمجموعة', 'success');
                    location.reload();
                }
            });
        }
    }

    function bulkDelete() {
        const selectedIds = getSelectedIds();
        if (selectedIds.length === 0) return;
        
        if (confirm(`هل أنت متأكد من حذف ${selectedIds.length} جهة اتصال؟`)) {
            $.post('/api/contacts.php', {
                action: 'bulk_delete',
                contacts: selectedIds
            }, function(response) {
                if (response.success) {
                    showToast('تم حذف جهات الاتصال المحددة', 'success');
                    location.reload();
                } else {
                    showToast('خطأ: ' + response.message, 'error');
                }
            });
        }
    }

    function getSelectedIds() {
        return $('.contact-checkbox:checked').map(function() {
            return this.value;
        }).get();
    }

    function showImportModal(type = 'excel') {
        $('#importModal').modal('show');
    }

    function setupDropzone() {
        const dropzone = $('#importDropzone');
        
        dropzone.on('click', function() {
            $('#importFile').click();
        });
        
        dropzone.on('dragover', function(e) {
            e.preventDefault();
            $(this).addClass('dragover');
        });
        
        dropzone.on('dragleave', function(e) {
            e.preventDefault();
            $(this).removeClass('dragover');
        });
        
        dropzone.on('drop', function(e) {
            e.preventDefault();
            $(this).removeClass('dragover');
            
            const files = e.originalEvent.dataTransfer.files;
            if (files.length > 0) {
                processImportFile(files[0]);
            }
        });
    }

    function processImportFile(file) {
        showToast('جاري معالجة الملف...', 'info');
        
        const formData = new FormData();
        formData.append('file', file);
        formData.append('action', 'process_import');
        
        $.ajax({
            url: '/api/contacts.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    showColumnMapping(response.data);
                } else {
                    showToast('خطأ في معالجة الملف: ' + response.message, 'error');
                }
            },
            error: function() {
                showToast('خطأ في رفع الملف', 'error');
            }
        });
    }

    function showColumnMapping(data) {
        // عرض خطوة مطابقة الأعمدة
        $('#step1').hide();
        $('#step2').show();
        $('#importBtn').show();
        
        // إنشاء واجهة مطابقة الأعمدة
        const mapping = $('#columnMapping');
        mapping.html('<p>مطابقة أعمدة الملف مع حقول النظام:</p>');
        
        // هنا يمكن إضافة المزيد من المنطق
    }

    function exportContacts(format) {
        const selectedIds = getSelectedIds();
        let url = `/api/contacts.php?action=export&format=${format}`;
        
        if (selectedIds.length > 0) {
            url += '&contacts=' + selectedIds.join(',');
        }
        
        window.open(url, '_blank');
    }

    function clearFilters() {
        window.location.href = 'contacts.php';
    }

    function changeLimit(limit) {
        const url = new URL(window.location);
        url.searchParams.set('limit', limit);
        url.searchParams.delete('page');
        window.location.href = url.toString();
    }

    function showToast(message, type = 'info') {
        // عرض رسالة toast
        console.log(`${type}: ${message}`);
        // يمكن استبدالها بمكتبة toast
    }
    </script>
</body>
</html>

<?php
/**
 * جلب إحصائيات جهات الاتصال
 */
function getContactsStats() {
    try {
        $db = Database::getInstance();
        
        $total = $db->selectOne("SELECT COUNT(*) as count FROM contacts WHERE deleted_at IS NULL")['count'] ?? 0;
        $active = $db->selectOne("SELECT COUNT(*) as count FROM contacts WHERE status = 'active' AND deleted_at IS NULL")['count'] ?? 0;
        $inactive = $db->selectOne("SELECT COUNT(*) as count FROM contacts WHERE status = 'inactive' AND deleted_at IS NULL")['count'] ?? 0;
        $groups = $db->selectOne("SELECT COUNT(*) as count FROM contact_groups WHERE deleted_at IS NULL")['count'] ?? 0;
        
        return [
            'total' => $total,
            'active' => $active,
            'inactive' => $inactive,
            'groups' => $groups
        ];
        
    } catch (Exception $e) {
        logError('Contacts stats error: ' . $e->getMessage());
        return ['total' => 0, 'active' => 0, 'inactive' => 0, 'groups' => 0];
    }
}

/**
 * جلب مجموعات جهات الاتصال
 */
function getContactGroups() {
    try {
        $db = Database::getInstance();
        
        return $db->select(
            "SELECT g.*, COUNT(cg.contact_id) as contact_count
             FROM contact_groups g
             LEFT JOIN contact_group_members cg ON g.id = cg.group_id
             WHERE g.deleted_at IS NULL
             GROUP BY g.id
             ORDER BY g.name ASC"
        ) ?: [];
        
    } catch (Exception $e) {
        logError('Get contact groups error: ' . $e->getMessage());
        return [];
    }
}

/**
 * جلب جهات الاتصال مع الفلاتر
 */
function getFilteredContacts($filters) {
    try {
        $db = Database::getInstance();
        
        $whereConditions = ['c.deleted_at IS NULL'];
        $params = [];
        
        // البحث
        if (!empty($filters['search'])) {
            $searchTerm = '%' . $filters['search'] . '%';
            $whereConditions[] = "(c.name LIKE ? OR c.phone LIKE ? OR c.email LIKE ?)";
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
        }
        
        // المجموعة
        if (!empty($filters['group'])) {
            $whereConditions[] = "EXISTS (SELECT 1 FROM contact_group_members cgm WHERE cgm.contact_id = c.id AND cgm.group_id = ?)";
            $params[] = $filters['group'];
        }
        
        // الحالة
        if (!empty($filters['status'])) {
            $whereConditions[] = "c.status = ?";
            $params[] = $filters['status'];
        }
        
        // المصدر
        if (!empty($filters['source'])) {
            $whereConditions[] = "c.source = ?";
            $params[] = $filters['source'];
        }
        
        // الدولة
        if (!empty($filters['country'])) {
            $whereConditions[] = "c.country = ?";
            $params[] = $filters['country'];
        }
        
        $whereClause = implode(' AND ', $whereConditions);
        
        // الترتيب
        $allowedSorts = ['name', 'phone', 'email', 'country', 'status', 'created_at'];
        $sort = in_array($filters['sort'], $allowedSorts) ? $filters['sort'] : 'name';
        $order = strtoupper($filters['order']) === 'DESC' ? 'DESC' : 'ASC';
        
        // العدد الإجمالي
        $countQuery = "SELECT COUNT(*) as total FROM contacts c WHERE $whereClause";
        $totalResult = $db->selectOne($countQuery, $params);
        $total = $totalResult['total'] ?? 0;
        
        // البيانات
        $offset = ($filters['page'] - 1) * $filters['limit'];
        
        $query = "
            SELECT c.*,
                   GROUP_CONCAT(DISTINCT cg.name SEPARATOR ', ') as groups
            FROM contacts c
            LEFT JOIN contact_group_members cgm ON c.id = cgm.contact_id
            LEFT JOIN contact_groups cg ON cgm.group_id = cg.id AND cg.deleted_at IS NULL
            WHERE $whereClause
            GROUP BY c.id
            ORDER BY c.$sort $order
            LIMIT {$filters['limit']} OFFSET $offset
        ";
        
        $contacts = $db->select($query, $params) ?: [];
        
        return [
            'contacts' => $contacts,
            'total' => $total
        ];
        
    } catch (Exception $e) {
        logError('Get filtered contacts error: ' . $e->getMessage());
        return ['contacts' => [], 'total' => 0];
    }
}

/**
 * معالجة إجراءات جهات الاتصال
 */
function handleContactActions() {
    // سيتم تنفيذ منطق معالجة الإجراءات هنا
    // مثل الإضافة، التحديث، الحذف، إلخ
}

/**
 * دوال مساعدة
 */
function getCountryName($code) {
    $countries = [
        'EG' => 'مصر',
        'SA' => 'السعودية', 
        'AE' => 'الإمارات',
        'KW' => 'الكويت',
        'QA' => 'قطر',
        'BH' => 'البحرين',
        'OM' => 'عمان',
        'JO' => 'الأردن',
        'LB' => 'لبنان'
    ];
    
    return $countries[$code] ?? $code;
}

function getStatusText($status) {
    $statuses = [
        'active' => 'نشط',
        'inactive' => 'غير نشط',
        'blocked' => 'محظور'
    ];
    
    return $statuses[$status] ?? $status;
}

function buildSortUrl($column, $filters) {
    $currentSort = $filters['sort'];
    $currentOrder = $filters['order'];
    
    $newOrder = ($currentSort === $column && $currentOrder === 'asc') ? 'desc' : 'asc';
    
    $params = array_merge($filters, [
        'sort' => $column,
        'order' => $newOrder,
        'page' => 1
    ]);
    
    return 'contacts.php?' . http_build_query(array_filter($params));
}

function getSortIcon($column, $filters) {
    if ($filters['sort'] !== $column) {
        return '<i class="fas fa-sort text-muted"></i>';
    }
    
    return $filters['order'] === 'asc' 
        ? '<i class="fas fa-sort-up text-primary"></i>'
        : '<i class="fas fa-sort-down text-primary"></i>';
}

function buildPageUrl($page, $filters) {
    $params = array_merge($filters, ['page' => $page]);
    return 'contacts.php?' . http_build_query(array_filter($params));
}
?>