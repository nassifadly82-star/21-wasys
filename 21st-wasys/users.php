<?php
/**
 * =====================================================
 * WaSys - Users Management Interface
 * =====================================================
 * واجهة إدارة المستخدمين - للمديرين فقط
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

$db = new Database();

// معالجة طلبات AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json; charset=utf-8');
    
    validateCSRF();
    
    $action = $_POST['action'] ?? '';
    $response = ['success' => false, 'message' => ''];
    
    switch($action) {
        case 'add_user':
            $response = addUser($_POST);
            break;
        case 'edit_user':
            $response = editUser($_POST);
            break;
        case 'delete_user':
            $response = deleteUser($_POST);
            break;
        case 'toggle_status':
            $response = toggleUserStatus($_POST);
            break;
        case 'reset_password':
            $response = resetUserPassword($_POST);
            break;
        case 'bulk_action':
            $response = handleBulkAction($_POST);
            break;
    }
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

// الحصول على المعاملات
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;
$search = $_GET['search'] ?? '';
$role_filter = $_GET['role'] ?? '';
$status_filter = $_GET['status'] ?? '';
$sort = $_GET['sort'] ?? 'created_at';
$order = $_GET['order'] ?? 'DESC';

// بناء الاستعلام
$where_conditions = ['1=1'];
$params = [];

if ($search) {
    $where_conditions[] = "(username LIKE ? OR email LIKE ? OR full_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($role_filter) {
    $where_conditions[] = "role = ?";
    $params[] = $role_filter;
}

if ($status_filter !== '') {
    $where_conditions[] = "is_active = ?";
    $params[] = $status_filter;
}

$where_clause = implode(' AND ', $where_conditions);

// الحصول على المستخدمين
$users_query = "
    SELECT u.*, 
           COUNT(DISTINCT al.id) as login_count,
           MAX(al.created_at) as last_login
    FROM users u
    LEFT JOIN activity_logs al ON u.id = al.user_id AND al.activity_type = 'login'
    WHERE $where_clause
    GROUP BY u.id
    ORDER BY $sort $order
    LIMIT $limit OFFSET $offset
";

$users = $db->query($users_query, $params);

// الحصول على العدد الإجمالي
$count_query = "SELECT COUNT(*) as total FROM users WHERE $where_clause";
$total_result = $db->query($count_query, $params);
$total_users = $total_result[0]['total'] ?? 0;
$total_pages = ceil($total_users / $limit);

// إحصائيات المستخدمين
$stats = getUsersStats();

/**
 * دوال إدارة المستخدمين
 */
function addUser($data) {
    global $db;
    
    try {
        $username = trim($data['username'] ?? '');
        $email = trim($data['email'] ?? '');
        $full_name = trim($data['full_name'] ?? '');
        $password = $data['password'] ?? '';
        $role = $data['role'] ?? 'user';
        $phone = trim($data['phone'] ?? '');
        
        // التحقق من البيانات
        if (empty($username) || empty($email) || empty($password) || empty($full_name)) {
            return ['success' => false, 'message' => 'جميع الحقول مطلوبة'];
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'البريد الإلكتروني غير صحيح'];
        }
        
        if (strlen($password) < 8) {
            return ['success' => false, 'message' => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل'];
        }
        
        // التحقق من عدم وجود المستخدم
        $existing = $db->query("SELECT id FROM users WHERE username = ? OR email = ?", [$username, $email]);
        if ($existing) {
            return ['success' => false, 'message' => 'اسم المستخدم أو البريد الإلكتروني موجود مسبقاً'];
        }
        
        // تشفير كلمة المرور
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // إدراج المستخدم الجديد
        $user_id = $db->insert("
            INSERT INTO users (username, email, full_name, password, role, phone, is_active, created_at)
            VALUES (?, ?, ?, ?, ?, ?, 1, NOW())
        ", [$username, $email, $full_name, $hashed_password, $role, $phone]);
        
        if ($user_id) {
            logActivity('user_created', ['user_id' => $user_id, 'username' => $username]);
            return ['success' => true, 'message' => 'تم إضافة المستخدم بنجاح'];
        } else {
            return ['success' => false, 'message' => 'فشل في إضافة المستخدم'];
        }
        
    } catch (Exception $e) {
        logError('Add user failed: ' . $e->getMessage());
        return ['success' => false, 'message' => 'حدث خطأ أثناء إضافة المستخدم'];
    }
}

function editUser($data) {
    global $db;
    
    try {
        $user_id = intval($data['user_id'] ?? 0);
        $username = trim($data['username'] ?? '');
        $email = trim($data['email'] ?? '');
        $full_name = trim($data['full_name'] ?? '');
        $role = $data['role'] ?? 'user';
        $phone = trim($data['phone'] ?? '');
        $is_active = isset($data['is_active']) ? 1 : 0;
        
        if (!$user_id || empty($username) || empty($email) || empty($full_name)) {
            return ['success' => false, 'message' => 'البيانات المطلوبة ناقصة'];
        }
        
        // التحقق من عدم تعديل المدير الرئيسي
        if ($user_id == 1 && $_SESSION['user_id'] != 1) {
            return ['success' => false, 'message' => 'لا يمكن تعديل بيانات المدير الرئيسي'];
        }
        
        // التحقق من وجود المستخدم
        $existing = $db->query("SELECT id FROM users WHERE id = ?", [$user_id]);
        if (!$existing) {
            return ['success' => false, 'message' => 'المستخدم غير موجود'];
        }
        
        // التحقق من عدم تكرار اسم المستخدم أو البريد
        $duplicate = $db->query("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?", [$username, $email, $user_id]);
        if ($duplicate) {
            return ['success' => false, 'message' => 'اسم المستخدم أو البريد الإلكتروني موجود مسبقاً'];
        }
        
        // تحديث بيانات المستخدم
        $updated = $db->update("
            UPDATE users 
            SET username = ?, email = ?, full_name = ?, role = ?, phone = ?, is_active = ?, updated_at = NOW()
            WHERE id = ?
        ", [$username, $email, $full_name, $role, $phone, $is_active, $user_id]);
        
        if ($updated) {
            logActivity('user_updated', ['user_id' => $user_id, 'username' => $username]);
            return ['success' => true, 'message' => 'تم تحديث بيانات المستخدم بنجاح'];
        } else {
            return ['success' => false, 'message' => 'لم يتم إجراء أي تغيير'];
        }
        
    } catch (Exception $e) {
        logError('Edit user failed: ' . $e->getMessage());
        return ['success' => false, 'message' => 'حدث خطأ أثناء تحديث بيانات المستخدم'];
    }
}

function deleteUser($data) {
    global $db;
    
    try {
        $user_id = intval($data['user_id'] ?? 0);
        
        if (!$user_id) {
            return ['success' => false, 'message' => 'معرف المستخدم مطلوب'];
        }
        
        // منع حذف المدير الرئيسي
        if ($user_id == 1) {
            return ['success' => false, 'message' => 'لا يمكن حذف المدير الرئيسي'];
        }
        
        // منع حذف النفس
        if ($user_id == $_SESSION['user_id']) {
            return ['success' => false, 'message' => 'لا يمكنك حذف حسابك الخاص'];
        }
        
        // الحصول على بيانات المستخدم
        $user = $db->query("SELECT username FROM users WHERE id = ?", [$user_id]);
        if (!$user) {
            return ['success' => false, 'message' => 'المستخدم غير موجود'];
        }
        
        // حذف المستخدم (soft delete)
        $deleted = $db->update("
            UPDATE users 
            SET is_active = 0, deleted_at = NOW(), updated_at = NOW()
            WHERE id = ?
        ", [$user_id]);
        
        if ($deleted) {
            logActivity('user_deleted', ['user_id' => $user_id, 'username' => $user[0]['username']]);
            return ['success' => true, 'message' => 'تم حذف المستخدم بنجاح'];
        } else {
            return ['success' => false, 'message' => 'فشل في حذف المستخدم'];
        }
        
    } catch (Exception $e) {
        logError('Delete user failed: ' . $e->getMessage());
        return ['success' => false, 'message' => 'حدث خطأ أثناء حذف المستخدم'];
    }
}

function toggleUserStatus($data) {
    global $db;
    
    try {
        $user_id = intval($data['user_id'] ?? 0);
        
        if (!$user_id) {
            return ['success' => false, 'message' => 'معرف المستخدم مطلوب'];
        }
        
        // منع تعطيل المدير الرئيسي
        if ($user_id == 1) {
            return ['success' => false, 'message' => 'لا يمكن تعطيل المدير الرئيسي'];
        }
        
        // الحصول على الحالة الحالية
        $user = $db->query("SELECT is_active, username FROM users WHERE id = ?", [$user_id]);
        if (!$user) {
            return ['success' => false, 'message' => 'المستخدم غير موجود'];
        }
        
        $new_status = $user[0]['is_active'] ? 0 : 1;
        
        // تحديث الحالة
        $updated = $db->update("
            UPDATE users 
            SET is_active = ?, updated_at = NOW()
            WHERE id = ?
        ", [$new_status, $user_id]);
        
        if ($updated) {
            $action = $new_status ? 'user_activated' : 'user_deactivated';
            logActivity($action, ['user_id' => $user_id, 'username' => $user[0]['username']]);
            
            $message = $new_status ? 'تم تفعيل المستخدم بنجاح' : 'تم تعطيل المستخدم بنجاح';
            return ['success' => true, 'message' => $message];
        } else {
            return ['success' => false, 'message' => 'فشل في تغيير حالة المستخدم'];
        }
        
    } catch (Exception $e) {
        logError('Toggle user status failed: ' . $e->getMessage());
        return ['success' => false, 'message' => 'حدث خطأ أثناء تغيير حالة المستخدم'];
    }
}

function resetUserPassword($data) {
    global $db;
    
    try {
        $user_id = intval($data['user_id'] ?? 0);
        $new_password = $data['new_password'] ?? '';
        
        if (!$user_id || empty($new_password)) {
            return ['success' => false, 'message' => 'البيانات المطلوبة ناقصة'];
        }
        
        if (strlen($new_password) < 8) {
            return ['success' => false, 'message' => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل'];
        }
        
        // الحصول على بيانات المستخدم
        $user = $db->query("SELECT username FROM users WHERE id = ?", [$user_id]);
        if (!$user) {
            return ['success' => false, 'message' => 'المستخدم غير موجود'];
        }
        
        // تشفير كلمة المرور الجديدة
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        // تحديث كلمة المرور
        $updated = $db->update("
            UPDATE users 
            SET password = ?, updated_at = NOW()
            WHERE id = ?
        ", [$hashed_password, $user_id]);
        
        if ($updated) {
            logActivity('password_reset', ['user_id' => $user_id, 'username' => $user[0]['username']]);
            return ['success' => true, 'message' => 'تم إعادة تعيين كلمة المرور بنجاح'];
        } else {
            return ['success' => false, 'message' => 'فشل في إعادة تعيين كلمة المرور'];
        }
        
    } catch (Exception $e) {
        logError('Reset password failed: ' . $e->getMessage());
        return ['success' => false, 'message' => 'حدث خطأ أثناء إعادة تعيين كلمة المرور'];
    }
}

function handleBulkAction($data) {
    global $db;
    
    try {
        $action = $data['bulk_action'] ?? '';
        $user_ids = $data['user_ids'] ?? [];
        
        if (empty($action) || empty($user_ids)) {
            return ['success' => false, 'message' => 'البيانات المطلوبة ناقصة'];
        }
        
        // التأكد من أن المعرفات أرقام
        $user_ids = array_map('intval', $user_ids);
        $user_ids = array_filter($user_ids);
        
        if (empty($user_ids)) {
            return ['success' => false, 'message' => 'لم يتم تحديد أي مستخدمين'];
        }
        
        // منع العمليات على المدير الرئيسي
        if (in_array(1, $user_ids)) {
            return ['success' => false, 'message' => 'لا يمكن تنفيذ عمليات جماعية على المدير الرئيسي'];
        }
        
        $placeholders = implode(',', array_fill(0, count($user_ids), '?'));
        $affected = 0;
        
        switch ($action) {
            case 'activate':
                $affected = $db->update("
                    UPDATE users 
                    SET is_active = 1, updated_at = NOW()
                    WHERE id IN ($placeholders)
                ", $user_ids);
                $message = "تم تفعيل $affected مستخدم";
                break;
                
            case 'deactivate':
                $affected = $db->update("
                    UPDATE users 
                    SET is_active = 0, updated_at = NOW()
                    WHERE id IN ($placeholders)
                ", $user_ids);
                $message = "تم تعطيل $affected مستخدم";
                break;
                
            case 'delete':
                $affected = $db->update("
                    UPDATE users 
                    SET is_active = 0, deleted_at = NOW(), updated_at = NOW()
                    WHERE id IN ($placeholders)
                ", $user_ids);
                $message = "تم حذف $affected مستخدم";
                break;
                
            default:
                return ['success' => false, 'message' => 'عملية غير مدعومة'];
        }
        
        if ($affected > 0) {
            logActivity('bulk_user_action', ['action' => $action, 'user_ids' => $user_ids, 'affected' => $affected]);
            return ['success' => true, 'message' => $message];
        } else {
            return ['success' => false, 'message' => 'لم يتم تنفيذ أي تغيير'];
        }
        
    } catch (Exception $e) {
        logError('Bulk action failed: ' . $e->getMessage());
        return ['success' => false, 'message' => 'حدث خطأ أثناء تنفيذ العملية الجماعية'];
    }
}

function getUsersStats() {
    global $db;
    
    $stats = [];
    
    // إجمالي المستخدمين
    $total = $db->query("SELECT COUNT(*) as count FROM users WHERE deleted_at IS NULL");
    $stats['total'] = $total[0]['count'] ?? 0;
    
    // المستخدمين النشطين
    $active = $db->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1 AND deleted_at IS NULL");
    $stats['active'] = $active[0]['count'] ?? 0;
    
    // المستخدمين المعطلين
    $inactive = $db->query("SELECT COUNT(*) as count FROM users WHERE is_active = 0 AND deleted_at IS NULL");
    $stats['inactive'] = $inactive[0]['count'] ?? 0;
    
    // المستخدمين الجدد هذا الشهر
    $new_this_month = $db->query("
        SELECT COUNT(*) as count 
        FROM users 
        WHERE MONTH(created_at) = MONTH(NOW()) 
        AND YEAR(created_at) = YEAR(NOW())
        AND deleted_at IS NULL
    ");
    $stats['new_this_month'] = $new_this_month[0]['count'] ?? 0;
    
    // المديرين
    $admins = $db->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin' AND deleted_at IS NULL");
    $stats['admins'] = $admins[0]['count'] ?? 0;
    
    return $stats;
}

function getRoleLabel($role) {
    $roles = [
        'admin' => 'مدير',
        'manager' => 'مشرف',
        'user' => 'مستخدم',
        'viewer' => 'مشاهد'
    ];
    
    return $roles[$role] ?? 'غير محدد';
}

function formatLastLogin($last_login) {
    if (!$last_login) {
        return '<span class="text-muted">لم يسجل دخول مطلقاً</span>';
    }
    
    $diff = time() - strtotime($last_login);
    
    if ($diff < 3600) {
        $minutes = floor($diff / 60);
        return "<span class='text-success'>منذ $minutes دقيقة</span>";
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return "<span class='text-info'>منذ $hours ساعة</span>";
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return "<span class='text-warning'>منذ $days يوم</span>";
    } else {
        return "<span class='text-muted'>" . date('Y-m-d', strtotime($last_login)) . "</span>";
    }
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المستخدمين - WaSys</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(45deg, #25d366, #128c7e);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 14px;
        }
        
        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-active {
            background: #d1e7dd;
            color: #0f5132;
        }
        
        .status-inactive {
            background: #f8d7da;
            color: #842029;
        }
        
        .role-badge {
            padding: 4px 8px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 500;
        }
        
        .role-admin {
            background: #fff3cd;
            color: #664d03;
        }
        
        .role-manager {
            background: #cff4fc;
            color: #055160;
        }
        
        .role-user {
            background: #e2e3e5;
            color: #383d41;
        }
        
        .user-row:hover {
            background-color: #f8f9fa;
            transition: background-color 0.3s ease;
        }
        
        .bulk-actions {
            background: #f8f9fa;
            padding: 10px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: none;
        }
        
        .bulk-actions.show {
            display: block;
        }
        
        .search-form {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-top: 4px solid #25d366;
        }
        
        .stat-card.inactive {
            border-top-color: #dc3545;
        }
        
        .stat-card.admins {
            border-top-color: #ffc107;
        }
        
        .stat-card.new {
            border-top-color: #17a2b8;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #25d366;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 14px;
        }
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
                        <h2><i class="fas fa-users text-primary"></i> إدارة المستخدمين</h2>
                        <p class="text-muted">إدارة حسابات المستخدمين وصلاحياتهم</p>
                    </div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        <i class="fas fa-plus"></i> إضافة مستخدم جديد
                    </button>
                </div>
                
                <!-- إحصائيات المستخدمين -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo number_format($stats['total']); ?></div>
                        <div class="stat-label">إجمالي المستخدمين</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo number_format($stats['active']); ?></div>
                        <div class="stat-label">المستخدمين النشطين</div>
                    </div>
                    <div class="stat-card inactive">
                        <div class="stat-number" style="color: #dc3545;"><?php echo number_format($stats['inactive']); ?></div>
                        <div class="stat-label">المستخدمين المعطلين</div>
                    </div>
                    <div class="stat-card admins">
                        <div class="stat-number" style="color: #ffc107;"><?php echo number_format($stats['admins']); ?></div>
                        <div class="stat-label">المديرين</div>
                    </div>
                    <div class="stat-card new">
                        <div class="stat-number" style="color: #17a2b8;"><?php echo number_format($stats['new_this_month']); ?></div>
                        <div class="stat-label">جدد هذا الشهر</div>
                    </div>
                </div>
                
                <!-- نموذج البحث والفلترة -->
                <div class="search-form">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">البحث</label>
                            <input type="text" class="form-control" name="search" 
                                   value="<?php echo htmlspecialchars($search); ?>" 
                                   placeholder="اسم المستخدم، البريد الإلكتروني أو الاسم">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">الدور</label>
                            <select class="form-select" name="role">
                                <option value="">جميع الأدوار</option>
                                <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>مدير</option>
                                <option value="manager" <?php echo $role_filter === 'manager' ? 'selected' : ''; ?>>مشرف</option>
                                <option value="user" <?php echo $role_filter === 'user' ? 'selected' : ''; ?>>مستخدم</option>
                                <option value="viewer" <?php echo $role_filter === 'viewer' ? 'selected' : ''; ?>>مشاهد</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">الحالة</label>
                            <select class="form-select" name="status">
                                <option value="">جميع الحالات</option>
                                <option value="1" <?php echo $status_filter === '1' ? 'selected' : ''; ?>>نشط</option>
                                <option value="0" <?php echo $status_filter === '0' ? 'selected' : ''; ?>>معطل</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">ترتيب حسب</label>
                            <select class="form-select" name="sort">
                                <option value="created_at" <?php echo $sort === 'created_at' ? 'selected' : ''; ?>>تاريخ الإنشاء</option>
                                <option value="username" <?php echo $sort === 'username' ? 'selected' : ''; ?>>اسم المستخدم</option>
                                <option value="email" <?php echo $sort === 'email' ? 'selected' : ''; ?>>البريد الإلكتروني</option>
                                <option value="last_login" <?php echo $sort === 'last_login' ? 'selected' : ''; ?>>آخر تسجيل دخول</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-outline-primary">
                                    <i class="fas fa-search"></i> بحث
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- العمليات الجماعية -->
                <div class="bulk-actions" id="bulkActions">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <span class="text-muted">تم تحديد <span id="selectedCount">0</span> مستخدم</span>
                        </div>
                        <div class="col-md-6 text-end">
                            <button class="btn btn-sm btn-success" onclick="bulkAction('activate')">
                                <i class="fas fa-check"></i> تفعيل
                            </button>
                            <button class="btn btn-sm btn-warning" onclick="bulkAction('deactivate')">
                                <i class="fas fa-pause"></i> تعطيل
                            </button>
                            <button class="btn btn-sm btn-danger" onclick="bulkAction('delete')">
                                <i class="fas fa-trash"></i> حذف
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- جدول المستخدمين -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">قائمة المستخدمين</h5>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($users)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                <p class="text-muted">لا توجد بيانات للعرض</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th width="40">
                                                <input type="checkbox" class="form-check-input" id="selectAll">
                                            </th>
                                            <th>المستخدم</th>
                                            <th>البريد الإلكتروني</th>
                                            <th>الدور</th>
                                            <th>الحالة</th>
                                            <th>آخر تسجيل دخول</th>
                                            <th>تاريخ الإنشاء</th>
                                            <th width="120">الإجراءات</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($users as $user): ?>
                                            <tr class="user-row">
                                                <td>
                                                    <input type="checkbox" class="form-check-input user-checkbox" 
                                                           value="<?php echo $user['id']; ?>"
                                                           <?php echo $user['id'] == 1 ? 'disabled' : ''; ?>>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="user-avatar me-3">
                                                            <?php echo strtoupper(substr($user['full_name'], 0, 2)); ?>
                                                        </div>
                                                        <div>
                                                            <div class="fw-bold"><?php echo htmlspecialchars($user['full_name']); ?></div>
                                                            <small class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php echo htmlspecialchars($user['email']); ?>
                                                    <?php if ($user['phone']): ?>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars($user['phone']); ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="role-badge role-<?php echo $user['role']; ?>">
                                                        <?php echo getRoleLabel($user['role']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="status-badge status-<?php echo $user['is_active'] ? 'active' : 'inactive'; ?>">
                                                        <?php echo $user['is_active'] ? 'نشط' : 'معطل'; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php echo formatLastLogin($user['last_login']); ?>
                                                    <?php if ($user['login_count']): ?>
                                                        <br><small class="text-muted"><?php echo number_format($user['login_count']); ?> مرة</small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="text-muted"><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></span>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <button class="btn btn-outline-primary" 
                                                                onclick="editUser(<?php echo $user['id']; ?>)"
                                                                title="تعديل">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <?php if ($user['id'] != 1): ?>
                                                            <button class="btn btn-outline-<?php echo $user['is_active'] ? 'warning' : 'success'; ?>" 
                                                                    onclick="toggleUserStatus(<?php echo $user['id']; ?>)"
                                                                    title="<?php echo $user['is_active'] ? 'تعطيل' : 'تفعيل'; ?>">
                                                                <i class="fas fa-<?php echo $user['is_active'] ? 'pause' : 'play'; ?>"></i>
                                                            </button>
                                                            <button class="btn btn-outline-danger" 
                                                                    onclick="deleteUser(<?php echo $user['id']; ?>)"
                                                                    title="حذف">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- تصفح الصفحات -->
                            <?php if ($total_pages > 1): ?>
                                <div class="card-footer">
                                    <nav aria-label="تصفح الصفحات">
                                        <ul class="pagination justify-content-center mb-0">
                                            <?php if ($page > 1): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo $role_filter; ?>&status=<?php echo $status_filter; ?>">
                                                        <i class="fas fa-chevron-right"></i>
                                                    </a>
                                                </li>
                                            <?php endif; ?>
                                            
                                            <?php
                                            $start = max(1, $page - 2);
                                            $end = min($total_pages, $page + 2);
                                            
                                            for ($i = $start; $i <= $end; $i++):
                                            ?>
                                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo $role_filter; ?>&status=<?php echo $status_filter; ?>">
                                                        <?php echo $i; ?>
                                                    </a>
                                                </li>
                                            <?php endfor; ?>
                                            
                                            <?php if ($page < $total_pages): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo $role_filter; ?>&status=<?php echo $status_filter; ?>">
                                                        <i class="fas fa-chevron-left"></i>
                                                    </a>
                                                </li>
                                            <?php endif; ?>
                                        </ul>
                                    </nav>
                                    
                                    <div class="text-center mt-2">
                                        <small class="text-muted">
                                            عرض <?php echo (($page - 1) * $limit) + 1; ?> إلى <?php echo min($page * $limit, $total_users); ?> 
                                            من إجمالي <?php echo number_format($total_users); ?> مستخدم
                                        </small>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- نافذة إضافة مستخدم -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">إضافة مستخدم جديد</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="addUserForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">اسم المستخدم <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="username" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">البريد الإلكتروني <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" name="email" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">الاسم الكامل <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="full_name" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">رقم الهاتف</label>
                                <input type="tel" class="form-control" name="phone">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">الدور <span class="text-danger">*</span></label>
                                <select class="form-select" name="role" required>
                                    <option value="user">مستخدم</option>
                                    <option value="manager">مشرف</option>
                                    <option value="admin">مدير</option>
                                    <option value="viewer">مشاهد</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">كلمة المرور <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" name="password" required minlength="8">
                            <div class="form-text">يجب أن تكون 8 أحرف على الأقل</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-plus"></i> إضافة المستخدم
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- نافذة تعديل مستخدم -->
    <div class="modal fade" id="editUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">تعديل بيانات المستخدم</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editUserForm">
                    <input type="hidden" name="user_id" id="edit_user_id">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">اسم المستخدم <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="username" id="edit_username" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">البريد الإلكتروني <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" name="email" id="edit_email" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">الاسم الكامل <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="full_name" id="edit_full_name" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">رقم الهاتف</label>
                                <input type="tel" class="form-control" name="phone" id="edit_phone">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">الدور <span class="text-danger">*</span></label>
                                <select class="form-select" name="role" id="edit_role" required>
                                    <option value="user">مستخدم</option>
                                    <option value="manager">مشرف</option>
                                    <option value="admin">مدير</option>
                                    <option value="viewer">مشاهد</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" id="edit_is_active">
                            <label class="form-check-label" for="edit_is_active">
                                الحساب نشط
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> حفظ التعديلات
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- نافذة إعادة تعيين كلمة المرور -->
    <div class="modal fade" id="resetPasswordModal" tabindex="-1">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">إعادة تعيين كلمة المرور</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="resetPasswordForm">
                    <input type="hidden" name="user_id" id="reset_user_id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">كلمة المرور الجديدة <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" name="new_password" required minlength="8">
                            <div class="form-text">يجب أن تكون 8 أحرف على الأقل</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-warning">
                            <i class="fas fa-key"></i> إعادة تعيين
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    
    <!-- قائمة السياق للمستخدمين -->
    <div class="dropdown-menu" id="userContextMenu">
        <a class="dropdown-item" href="#" onclick="editUserFromContext()">
            <i class="fas fa-edit"></i> تعديل
        </a>
        <a class="dropdown-item" href="#" onclick="resetPasswordFromContext()">
            <i class="fas fa-key"></i> إعادة تعيين كلمة المرور
        </a>
        <div class="dropdown-divider"></div>
        <a class="dropdown-item" href="#" onclick="toggleUserStatusFromContext()">
            <i class="fas fa-pause"></i> تغيير الحالة
        </a>
        <a class="dropdown-item text-danger" href="#" onclick="deleteUserFromContext()">
            <i class="fas fa-trash"></i> حذف
        </a>
    </div>
    
    <script>
        let currentUserId = null;
        let selectedUsers = [];
        
        // تهيئة الصفحة
        document.addEventListener('DOMContentLoaded', function() {
            setupEventListeners();
            updateBulkActionsVisibility();
        });
        
        function setupEventListeners() {
            // تحديد/إلغاء تحديد جميع المستخدمين
            document.getElementById('selectAll').addEventListener('change', function() {
                const checkboxes = document.querySelectorAll('.user-checkbox:not(:disabled)');
                checkboxes.forEach(checkbox => {
                    checkbox.checked = this.checked;
                });
                updateSelectedUsers();
            });
            
            // تحديد مستخدم واحد
            document.querySelectorAll('.user-checkbox').forEach(checkbox => {
                checkbox.addEventListener('change', updateSelectedUsers);
            });
            
            // نماذج المستخدمين
            document.getElementById('addUserForm').addEventListener('submit', handleAddUser);
            document.getElementById('editUserForm').addEventListener('submit', handleEditUser);
            document.getElementById('resetPasswordForm').addEventListener('submit', handleResetPassword);
            
            // قائمة السياق
            document.querySelectorAll('.user-row').forEach(row => {
                row.addEventListener('contextmenu', showContextMenu);
            });
        }
        
        function updateSelectedUsers() {
            selectedUsers = Array.from(document.querySelectorAll('.user-checkbox:checked')).map(cb => cb.value);
            document.getElementById('selectedCount').textContent = selectedUsers.length;
            updateBulkActionsVisibility();
            
            // تحديث حالة "تحديد الكل"
            const allCheckboxes = document.querySelectorAll('.user-checkbox:not(:disabled)');
            const checkedCheckboxes = document.querySelectorAll('.user-checkbox:checked');
            const selectAllCheckbox = document.getElementById('selectAll');
            
            if (checkedCheckboxes.length === 0) {
                selectAllCheckbox.indeterminate = false;
                selectAllCheckbox.checked = false;
            } else if (checkedCheckboxes.length === allCheckboxes.length) {
                selectAllCheckbox.indeterminate = false;
                selectAllCheckbox.checked = true;
            } else {
                selectAllCheckbox.indeterminate = true;
            }
        }
        
        function updateBulkActionsVisibility() {
            const bulkActions = document.getElementById('bulkActions');
            if (selectedUsers.length > 0) {
                bulkActions.classList.add('show');
            } else {
                bulkActions.classList.remove('show');
            }
        }
        
        // إضافة مستخدم جديد
        async function handleAddUser(e) {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            formData.append('action', 'add_user');
            formData.append('ajax', '1');
            formData.append('csrf_token', '<?php echo generateCSRFToken(); ?>');
            
            try {
                const response = await fetch('users.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    WaSys.showNotification(result.message, 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    WaSys.showNotification(result.message, 'error');
                }
            } catch (error) {
                WaSys.showNotification('حدث خطأ في الشبكة', 'error');
            }
        }
        
        // قائمة السياق
        function showContextMenu(e) {
            e.preventDefault();
            
            const row = e.currentTarget;
            const userId = row.querySelector('.user-checkbox').value;
            currentUserId = userId;
            
            const contextMenu = document.getElementById('userContextMenu');
            contextMenu.style.display = 'block';
            contextMenu.style.left = e.pageX + 'px';
            contextMenu.style.top = e.pageY + 'px';
            
            // إخفاء القائمة عند النقر في مكان آخر
            document.addEventListener('click', hideContextMenu);
        }
        
        function hideContextMenu() {
            const contextMenu = document.getElementById('userContextMenu');
            contextMenu.style.display = 'none';
            document.removeEventListener('click', hideContextMenu);
        }
        
        function editUserFromContext() {
            hideContextMenu();
            editUser(currentUserId);
        }
        
        function resetPasswordFromContext() {
            hideContextMenu();
            resetUserPassword(currentUserId);
        }
        
        function toggleUserStatusFromContext() {
            hideContextMenu();
            toggleUserStatus(currentUserId);
        }
        
        function deleteUserFromContext() {
            hideContextMenu();
            deleteUser(currentUserId);
        }
        
        // تصدير البيانات
        function exportUsers(format = 'csv') {
            const params = new URLSearchParams(window.location.search);
            params.append('export', format);
            
            window.open(`api/users.php?${params.toString()}`, '_blank');
        }
        
        // طباعة قائمة المستخدمين
        function printUsersList() {
            const printWindow = window.open('', '_blank');
            const table = document.querySelector('.table').cloneNode(true);
            
            // إزالة الأعمدة غير المطلوبة للطباعة
            table.querySelectorAll('th:first-child, td:first-child').forEach(cell => cell.remove());
            table.querySelectorAll('th:last-child, td:last-child').forEach(cell => cell.remove());
            
            printWindow.document.write(`
                <!DOCTYPE html>
                <html dir="rtl">
                <head>
                    <title>قائمة المستخدمين - WaSys</title>
                    <style>
                        body { font-family: Arial, sans-serif; }
                        table { width: 100%; border-collapse: collapse; }
                        th, td { border: 1px solid #ddd; padding: 8px; text-align: right; }
                        th { background-color: #f5f5f5; }
                        .header { text-align: center; margin-bottom: 20px; }
                        .status-badge, .role-badge { padding: 2px 6px; border-radius: 4px; font-size: 10px; }
                        .status-active { background: #d1e7dd; color: #0f5132; }
                        .status-inactive { background: #f8d7da; color: #842029; }
                    </style>
                </head>
                <body>
                    <div class="header">
                        <h2>قائمة المستخدمين - WaSys</h2>
                        <p>تاريخ الطباعة: ${new Date().toLocaleDateString('ar-SA')}</p>
                    </div>
                    ${table.outerHTML}
                </body>
                </html>
            `);
            
            printWindow.document.close();
            printWindow.print();
        }
        
        // البحث المتقدم
        function advancedSearch() {
            const modal = new bootstrap.Modal(document.getElementById('advancedSearchModal'));
            modal.show();
        }
        
        // إحصائيات مفصلة
        function showDetailedStats() {
            fetch('api/users.php?action=detailed_stats')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayDetailedStats(data.stats);
                    }
                })
                .catch(error => {
                    WaSys.showNotification('فشل في تحميل الإحصائيات', 'error');
                });
        }
        
        function displayDetailedStats(stats) {
            const modal = document.createElement('div');
            modal.className = 'modal fade';
            modal.innerHTML = `
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">إحصائيات مفصلة للمستخدمين</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <canvas id="rolesChart" width="200" height="200"></canvas>
                                </div>
                                <div class="col-md-6">
                                    <canvas id="activityChart" width="200" height="200"></canvas>
                                </div>
                            </div>
                            <div class="mt-4">
                                <h6>تفاصيل إضافية:</h6>
                                <table class="table table-sm">
                                    <tr><td>متوسط عدد تسجيلات الدخول</td><td>${stats.avg_logins}</td></tr>
                                    <tr><td>المستخدمون النشطون اليوم</td><td>${stats.active_today}</td></tr>
                                    <tr><td>المستخدمون الجدد هذا الأسبوع</td><td>${stats.new_this_week}</td></tr>
                                    <tr><td>معدل النمو الشهري</td><td>${stats.growth_rate}%</td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
            new bootstrap.Modal(modal).show();
            
            // رسم المخططات (يتطلب Chart.js)
            // drawCharts(stats);
        }
        
        // تحديث الصفحة كل 5 دقائق
        setInterval(() => {
            if (document.visibilityState === 'visible') {
                location.reload();
            }
        }, 5 * 60 * 1000);
        
        // حفظ حالة المرشحات في التخزين المحلي
        function saveFilters() {
            const filters = {
                search: document.querySelector('input[name="search"]').value,
                role: document.querySelector('select[name="role"]').value,
                status: document.querySelector('select[name="status"]').value,
                sort: document.querySelector('select[name="sort"]').value
            };
            
            localStorage.setItem('usersFilters', JSON.stringify(filters));
        }
        
        function loadFilters() {
            const saved = localStorage.getItem('usersFilters');
            if (saved) {
                const filters = JSON.parse(saved);
                document.querySelector('input[name="search"]').value = filters.search || '';
                document.querySelector('select[name="role"]').value = filters.role || '';
                document.querySelector('select[name="status"]').value = filters.status || '';
                document.querySelector('select[name="sort"]').value = filters.sort || 'created_at';
            }
        }
        
        // تحميل المرشحات المحفوظة عند تحميل الصفحة
        document.addEventListener('DOMContentLoaded', loadFilters);
        
        // حفظ المرشحات عند التغيير
        document.querySelectorAll('input[name="search"], select[name="role"], select[name="status"], select[name="sort"]').forEach(element => {
            element.addEventListener('change', saveFilters);
        });
        
        // التحقق من صحة النماذج
        function validateUserForm(form) {
            const username = form.querySelector('input[name="username"]').value.trim();
            const email = form.querySelector('input[name="email"]').value.trim();
            const fullName = form.querySelector('input[name="full_name"]').value.trim();
            
            if (username.length < 3) {
                WaSys.showNotification('اسم المستخدم يجب أن يكون 3 أحرف على الأقل', 'warning');
                return false;
            }
            
            if (!/^[a-zA-Z0-9_]+$/.test(username)) {
                WaSys.showNotification('اسم المستخدم يجب أن يحتوي على أحرف وأرقام فقط', 'warning');
                return false;
            }
            
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                WaSys.showNotification('البريد الإلكتروني غير صحيح', 'warning');
                return false;
            }
            
            if (fullName.length < 2) {
                WaSys.showNotification('الاسم الكامل يجب أن يكون حرفين على الأقل', 'warning');
                return false;
            }
            
            return true;
        }
        
        // إضافة التحقق للنماذج
        document.getElementById('addUserForm').addEventListener('submit', function(e) {
            if (!validateUserForm(this)) {
                e.preventDefault();
            }
        });
        
        document.getElementById('editUserForm').addEventListener('submit', function(e) {
            if (!validateUserForm(this)) {
                e.preventDefault();
            }
        });
        
        // اختصارات لوحة المفاتيح
        document.addEventListener('keydown', function(e) {
            // Ctrl+N لإضافة مستخدم جديد
            if (e.ctrlKey && e.key === 'n') {
                e.preventDefault();
                new bootstrap.Modal(document.getElementById('addUserModal')).show();
            }
            
            // Delete لحذف المستخدمين المحددين
            if (e.key === 'Delete' && selectedUsers.length > 0) {
                bulkAction('delete');
            }
            
            // Escape لإلغاء التحديد
            if (e.key === 'Escape') {
                document.querySelectorAll('.user-checkbox:checked').forEach(cb => cb.checked = false);
                updateSelectedUsers();
            }
        });
        
        // تحسين الأداء - تحميل بطيء للصور
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '50px'
        };
        
        const imageObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    if (img.dataset.src) {
                        img.src = img.dataset.src;
                        img.removeAttribute('data-src');
                        imageObserver.unobserve(img);
                    }
                }
            });
        }, observerOptions);
        
        // مراقبة الصور للتحميل البطيء
        document.querySelectorAll('img[data-src]').forEach(img => {
            imageObserver.observe(img);
        });
        
        // تحديث الوقت الحقيقي
        function updateRelativeTimes() {
            document.querySelectorAll('[data-time]').forEach(element => {
                const timestamp = parseInt(element.dataset.time);
                const now = Date.now();
                const diff = now - timestamp;
                
                element.textContent = formatRelativeTime(diff);
            });
        }
        
        function formatRelativeTime(diff) {
            const seconds = Math.floor(diff / 1000);
            const minutes = Math.floor(seconds / 60);
            const hours = Math.floor(minutes / 60);
            const days = Math.floor(hours / 24);
            
            if (days > 0) return `منذ ${days} يوم`;
            if (hours > 0) return `منذ ${hours} ساعة`;
            if (minutes > 0) return `منذ ${minutes} دقيقة`;
            return 'الآن';
        }
        
        // تحديث الأوقات كل دقيقة
        setInterval(updateRelativeTimes, 60000);
        
        // إضافة تأثيرات بصرية
        function addVisualEffects() {
            // تأثير عند تمرير الماوس على الصفوف
            document.querySelectorAll('.user-row').forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(-2px)';
                    this.style.boxShadow = '0 2px 8px rgba(0,0,0,0.1)';
                    this.style.transition = 'all 0.3s ease';
                });
                
                row.addEventListener('mouseleave', function() {
                    this.style.transform = 'none';
                    this.style.boxShadow = 'none';
                });
            });
            
            // تأثير عند النقر على الأزرار
            document.querySelectorAll('.btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    this.style.transform = 'scale(0.95)';
                    setTimeout(() => {
                        this.style.transform = 'none';
                    }, 100);
                });
            });
        }
        
        // تشغيل التأثيرات البصرية
        addVisualEffects();
        
        // إشعار عند مغادرة الصفحة مع تغييرات غير محفوظة
        let hasUnsavedChanges = false;
        
        document.querySelectorAll('form input, form select, form textarea').forEach(input => {
            input.addEventListener('change', () => {
                hasUnsavedChanges = true;
            });
        });
        
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', () => {
                hasUnsavedChanges = false;
            });
        });
        
        window.addEventListener('beforeunload', function(e) {
            if (hasUnsavedChanges) {
                e.preventDefault();
                e.returnValue = 'لديك تغييرات غير محفوظة. هل تريد المتابعة؟';
                return e.returnValue;
            }
        });
        
        // إضافة دعم لملفات السيرة الذاتية (اختيارية)
        function uploadUserAvatar(userId) {
            const input = document.createElement('input');
            input.type = 'file';
            input.accept = 'image/*';
            
            input.onchange = function(e) {
                const file = e.target.files[0];
                if (file) {
                    const formData = new FormData();
                    formData.append('avatar', file);
                    formData.append('user_id', userId);
                    formData.append('action', 'upload_avatar');
                    formData.append('ajax', '1');
                    formData.append('csrf_token', '<?php echo generateCSRFToken(); ?>');
                    
                    fetch('api/users.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                            WaSys.showNotification('تم رفع الصورة الشخصية بنجاح', 'success');
                            location.reload();
                        } else {
                            WaSys.showNotification(result.message, 'error');
                        }
                    })
                    .catch(error => {
                        WaSys.showNotification('فشل في رفع الصورة', 'error');
                    });
                }
            };
            
            input.click();
        }
        
        console.log('✅ Users management system loaded successfully');
    </script>
</body>
</html>ification(result.message, 'success');
                    bootstrap.Modal.getInstance(document.getElementById('addUserModal')).hide();
                    setTimeout(() => location.reload(), 1000);
                } else {
                    WaSys.showNotification(result.message, 'error');
                }
            } catch (error) {
                WaSys.showNotification('حدث خطأ في الشبكة', 'error');
            }
        }
        
        // تعديل مستخدم
        function editUser(userId) {
            // الحصول على بيانات المستخدم من الجدول
            const row = document.querySelector(`input[value="${userId}"]`).closest('tr');
            const cells = row.querySelectorAll('td');
            
            // استخراج البيانات (يمكن تحسين هذا باستخدام AJAX)
            fetch(`api/users.php?action=get&id=${userId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const user = data.user;
                        document.getElementById('edit_user_id').value = user.id;
                        document.getElementById('edit_username').value = user.username;
                        document.getElementById('edit_email').value = user.email;
                        document.getElementById('edit_full_name').value = user.full_name;
                        document.getElementById('edit_phone').value = user.phone || '';
                        document.getElementById('edit_role').value = user.role;
                        document.getElementById('edit_is_active').checked = user.is_active == 1;
                        
                        new bootstrap.Modal(document.getElementById('editUserModal')).show();
                    }
                })
                .catch(error => {
                    WaSys.showNotification('فشل في تحميل بيانات المستخدم', 'error');
                });
        }
        
        async function handleEditUser(e) {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            formData.append('action', 'edit_user');
            formData.append('ajax', '1');
            formData.append('csrf_token', '<?php echo generateCSRFToken(); ?>');
            
            try {
                const response = await fetch('users.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    WaSys.showNotification(result.message, 'success');
                    bootstrap.Modal.getInstance(document.getElementById('editUserModal')).hide();
                    setTimeout(() => location.reload(), 1000);
                } else {
                    WaSys.showNotification(result.message, 'error');
                }
            } catch (error) {
                WaSys.showNotification('حدث خطأ في الشبكة', 'error');
            }
        }
        
        // حذف مستخدم
        function deleteUser(userId) {
            if (confirm('هل أنت متأكد من حذف هذا المستخدم؟ لا يمكن التراجع عن هذا الإجراء.')) {
                performUserAction('delete_user', { user_id: userId });
            }
        }
        
        // تغيير حالة المستخدم
        function toggleUserStatus(userId) {
            performUserAction('toggle_status', { user_id: userId });
        }
        
        // إعادة تعيين كلمة المرور
        function resetUserPassword(userId) {
            document.getElementById('reset_user_id').value = userId;
            new bootstrap.Modal(document.getElementById('resetPasswordModal')).show();
        }
        
        async function handleResetPassword(e) {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            formData.append('action', 'reset_password');
            formData.append('ajax', '1');
            formData.append('csrf_token', '<?php echo generateCSRFToken(); ?>');
            
            try {
                const response = await fetch('users.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    WaSys.showNotification(result.message, 'success');
                    bootstrap.Modal.getInstance(document.getElementById('resetPasswordModal')).hide();
                } else {
                    WaSys.showNotification(result.message, 'error');
                }
            } catch (error) {
                WaSys.showNotification('حدث خطأ في الشبكة', 'error');
            }
        }
        
        // العمليات الجماعية
        async function bulkAction(action) {
            if (selectedUsers.length === 0) {
                WaSys.showNotification('يرجى تحديد مستخدم واحد على الأقل', 'warning');
                return;
            }
            
            let confirmMessage = '';
            switch (action) {
                case 'activate':
                    confirmMessage = `هل تريد تفعيل ${selectedUsers.length} مستخدم؟`;
                    break;
                case 'deactivate':
                    confirmMessage = `هل تريد تعطيل ${selectedUsers.length} مستخدم؟`;
                    break;
                case 'delete':
                    confirmMessage = `هل تريد حذف ${selectedUsers.length} مستخدم؟ لا يمكن التراجع عن هذا الإجراء.`;
                    break;
            }
            
            if (!confirm(confirmMessage)) return;
            
            const formData = new FormData();
            formData.append('action', 'bulk_action');
            formData.append('bulk_action', action);
            formData.append('ajax', '1');
            formData.append('csrf_token', '<?php echo generateCSRFToken(); ?>');
            
            selectedUsers.forEach(userId => {
                formData.append('user_ids[]', userId);
            });
            
            try {
                const response = await fetch('users.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    WaSys.showNotification(result.message, 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    WaSys.showNotification(result.message, 'error');
                }
            } catch (error) {
                WaSys.showNotification('حدث خطأ في الشبكة', 'error');
            }
        }
        
        // دالة مساعدة لتنفيذ إجراءات المستخدم
        async function performUserAction(action, data) {
            const formData = new FormData();
            formData.append('action', action);
            formData.append('ajax', '1');
            formData.append('csrf_token', '<?php echo generateCSRFToken(); ?>');
            
            Object.keys(data).forEach(key => {
                formData.append(key, data[key]);
            });
            
            try {
                const response = await fetch('users.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    WaSys.showNot}
                }
                