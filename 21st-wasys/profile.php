<?php
require_once 'includes/auth.php';
require_once 'includes/Database.php';
require_once 'includes/functions.php';

checkAuth();

$db = new Database();
$user_id = $_SESSION['user_id'];

// معالجة تحديث الملف الشخصي
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $name = sanitize($_POST['name']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['phone']);
        $bio = sanitize($_POST['bio']);
        
        try {
            $stmt = $db->prepare("UPDATE users SET name = ?, email = ?, phone = ?, bio = ? WHERE id = ?");
            $stmt->execute([$name, $email, $phone, $bio, $user_id]);
            
            $success_message = "تم تحديث الملف الشخصي بنجاح";
            $_SESSION['user_name'] = $name; // تحديث اسم المستخدم في الجلسة
        } catch (Exception $e) {
            $error_message = "فشل في تحديث الملف الشخصي";
        }
    } elseif ($action === 'change_password') {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if ($new_password !== $confirm_password) {
            $error_message = "كلمتا المرور الجديدتان غير متطابقتان";
        } else {
            // التحقق من كلمة المرور الحالية
            $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (password_verify($current_password, $user['password'])) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashed_password, $user_id]);
                
                $success_message = "تم تغيير كلمة المرور بنجاح";
            } else {
                $error_message = "كلمة المرور الحالية غير صحيحة";
            }
        }
    } elseif ($action === 'upload_avatar') {
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/avatars/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array(strtolower($file_extension), $allowed_extensions)) {
                $file_name = 'avatar_' . $user_id . '_' . time() . '.' . $file_extension;
                $file_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $file_path)) {
                    // حذف الصورة القديمة إن وجدت
                    $stmt = $db->prepare("SELECT avatar FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $old_avatar = $stmt->fetchColumn();
                    
                    if ($old_avatar && file_exists($old_avatar)) {
                        unlink($old_avatar);
                    }
                    
                    // تحديث قاعدة البيانات
                    $stmt = $db->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                    $stmt->execute([$file_path, $user_id]);
                    
                    $success_message = "تم تحديث الصورة الشخصية بنجاح";
                } else {
                    $error_message = "فشل في رفع الصورة";
                }
            } else {
                $error_message = "نوع الملف غير مدعوم";
            }
        } else {
            $error_message = "لم يتم اختيار ملف أو حدث خطأ في الرفع";
        }
    }
}

// جلب بيانات المستخدم
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// إحصائيات المستخدم
$stats = [];

// عدد الرسائل المرسلة
$stmt = $db->prepare("SELECT COUNT(*) FROM messages WHERE sender_id = ?");
$stmt->execute([$user_id]);
$stats['messages_sent'] = $stmt->fetchColumn();

// عدد جهات الاتصال
$stmt = $db->prepare("SELECT COUNT(*) FROM contacts WHERE user_id = ?");
$stmt->execute([$user_id]);
$stats['total_contacts'] = $stmt->fetchColumn();

// عدد الحملات
$stmt = $db->prepare("SELECT COUNT(*) FROM campaigns WHERE user_id = ?");
$stmt->execute([$user_id]);
$stats['total_campaigns'] = $stmt->fetchColumn();

// آخر نشاط
$stmt = $db->prepare("SELECT created_at FROM messages WHERE sender_id = ? ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$user_id]);
$last_activity = $stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الملف الشخصي - نظام إدارة الواتساب</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include 'includes/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2"><i class="fas fa-user-circle me-2"></i>الملف الشخصي</h1>
                </div>

                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <!-- بطاقة المعلومات الشخصية -->
                    <div class="col-md-4">
                        <div class="card mb-4">
                            <div class="card-body text-center">
                                <div class="mb-3">
                                    <?php if ($user['avatar'] && file_exists($user['avatar'])): ?>
                                        <img src="<?php echo htmlspecialchars($user['avatar']); ?>" 
                                             alt="الصورة الشخصية" 
                                             class="rounded-circle"
                                             style="width: 120px; height: 120px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="rounded-circle bg-primary d-inline-flex align-items-center justify-content-center" 
                                             style="width: 120px; height: 120px;">
                                            <i class="fas fa-user fa-3x text-white"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <h5 class="card-title"><?php echo htmlspecialchars($user['name']); ?></h5>
                                <p class="card-text text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
                                <p class="card-text">
                                    <span class="badge bg-<?php echo $user['role'] === 'admin' ? 'danger' : 'primary'; ?>">
                                        <?php echo $user['role'] === 'admin' ? 'مدير' : 'مستخدم'; ?>
                                    </span>
                                </p>
                                
                                <?php if ($user['bio']): ?>
                                    <p class="card-text"><small class="text-muted"><?php echo htmlspecialchars($user['bio']); ?></small></p>
                                <?php endif; ?>
                                
                                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#avatarModal">
                                    <i class="fas fa-camera me-1"></i>تغيير الصورة
                                </button>
                            </div>
                        </div>

                        <!-- بطاقة الإحصائيات -->
                        <div class="card">
                            <div class="card-header">
                                <h6 class="card-title mb-0"><i class="fas fa-chart-bar me-2"></i>إحصائياتي</h6>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-6 mb-3">
                                        <div class="stat-item">
                                            <h4 class="text-primary"><?php echo number_format($stats['messages_sent']); ?></h4>
                                            <small class="text-muted">رسالة مرسلة</small>
                                        </div>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <div class="stat-item">
                                            <h4 class="text-success"><?php echo number_format($stats['total_contacts']); ?></h4>
                                            <small class="text-muted">جهة اتصال</small>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="stat-item">
                                            <h4 class="text-warning"><?php echo number_format($stats['total_campaigns']); ?></h4>
                                            <small class="text-muted">حملة تسويقية</small>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="stat-item">
                                            <h4 class="text-info"><?php echo $user['created_at'] ? formatDate($user['created_at']) : 'غير محدد'; ?></h4>
                                            <small class="text-muted">تاريخ التسجيل</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <?php if ($last_activity): ?>
                                    <hr>
                                    <p class="mb-0 text-center">
                                        <small class="text-muted">
                                            <i class="fas fa-clock me-1"></i>
                                            آخر نشاط: <?php echo formatDate($last_activity); ?>
                                        </small>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- نماذج التحديث -->
                    <div class="col-md-8">
                        <!-- تحديث المعلومات الشخصية -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="card-title mb-0"><i class="fas fa-edit me-2"></i>تحديث المعلومات الشخصية</h6>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_profile">
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="name" class="form-label">الاسم الكامل</label>
                                            <input type="text" class="form-control" id="name" name="name" 
                                                   value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="email" class="form-label">البريد الإلكتروني</label>
                                            <input type="email" class="form-control" id="email" name="email" 
                                                   value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="phone" class="form-label">رقم الهاتف</label>
                                        <input type="text" class="form-control" id="phone" name="phone" 
                                               value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="bio" class="form-label">نبذة شخصية</label>
                                        <textarea class="form-control" id="bio" name="bio" rows="3"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>حفظ التغييرات
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- تغيير كلمة المرور -->
                        <div class="card">
                            <div class="card-header">
                                <h6 class="card-title mb-0"><i class="fas fa-lock me-2"></i>تغيير كلمة المرور</h6>
                            </div>
                            <div class="card-body">
                                <form method="POST" id="passwordForm">
                                    <input type="hidden" name="action" value="change_password">
                                    
                                    <div class="mb-3">
                                        <label for="current_password" class="form-label">كلمة المرور الحالية</label>
                                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="new_password" class="form-label">كلمة المرور الجديدة</label>
                                        <input type="password" class="form-control" id="new_password" name="new_password" 
                                               minlength="8" required>
                                        <div class="form-text">يجب أن تحتوي على 8 أحرف على الأقل</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="confirm_password" class="form-label">تأكيد كلمة المرور الجديدة</label>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-warning">
                                        <i class="fas fa-key me-2"></i>تغيير كلمة المرور
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- نافذة تغيير الصورة الشخصية -->
    <div class="modal fade" id="avatarModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-camera me-2"></i>تغيير الصورة الشخصية</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="upload_avatar">
                        
                        <div class="mb-3">
                            <label for="avatar" class="form-label">اختر صورة جديدة</label>
                            <input type="file" class="form-control" id="avatar" name="avatar" 
                                   accept="image/jpeg,image/jpg,image/png,image/gif" required>
                            <div class="form-text">الأنواع المدعومة: JPG, PNG, GIF (حد أقصى 2MB)</div>
                        </div>
                        
                        <div id="imagePreview" class="text-center" style="display: none;">
                            <img id="previewImg" src="" alt="معاينة" class="img-thumbnail" style="max-width: 200px;">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-upload me-2"></i>رفع الصورة
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    <script>
        // معاينة الصورة قبل الرفع
        document.getElementById('avatar').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('previewImg').src = e.target.result;
                    document.getElementById('imagePreview').style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        });

        // التحقق من تطابق كلمات المرور
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('كلمتا المرور الجديدتان غير متطابقتان');
            }
        });
    </script>
</body>
</html>