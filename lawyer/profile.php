<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$username = $_SESSION['username'];

// Fetch user full data
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_data = $stmt->fetch();

// Handle Profile Update
$success = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if ($role !== 'admin') {
        $error = "غير مسموح للموظفين أو المحامين بتعديل البيانات الشخصية.";
    } else {
        $full_name = $_POST['full_name'];
        $new_password = $_POST['password'];
        
        try {
            if (!empty($new_password)) {
                $hashed_pass = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE users SET full_name = ?, password = ? WHERE id = ?");
                $stmt->execute([$full_name, $hashed_pass, $user_id]);
            } else {
                $stmt = $db->prepare("UPDATE users SET full_name = ? WHERE id = ?");
                $stmt->execute([$full_name, $user_id]);
            }
            $_SESSION['full_name'] = $full_name;
            $success = "تم تحديث البيانات الشخصية بنجاح.";
            header("Refresh: 2");
        } catch (Exception $e) {
            $error = "حدث خطأ أثناء التحديث.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الملف الشخصي - نظام إدارة المحاماة</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    <div class="sidebar" id="sidebar">
        <div class="sidebar-logo"><i class="fa-solid fa-scale-balanced me-2 text-primary"></i> نظام المحاماة</div>
        <div class="sidebar-nav">
            <?php if ($role === 'lawyer'): ?>
                <div class="nav-item"><a href="index.php" class="nav-link"><i class="fa-solid fa-gauge"></i> رؤية شاملة</a></div>
                <div class="nav-item"><a href="cases.php" class="nav-link"><i class="fa-solid fa-briefcase"></i> القضايا</a></div>
                <div class="nav-item"><a href="hearings.php" class="nav-link"><i class="fa-solid fa-calendar-days"></i> الجلسات</a></div>
                <div class="nav-item"><a href="finances.php" class="nav-link"><i class="fa-solid fa-coins"></i> الأتعاب</a></div>
            <?php else: ?>
                <div class="nav-item"><a href="index.php" class="nav-link"><i class="fa-solid fa-gauge"></i> رؤية شاملة</a></div>
                <div class="nav-item"><a href="clients.php" class="nav-link"><i class="fa-solid fa-users"></i> الموكلين</a></div>
                <div class="nav-item"><a href="lawyers.php" class="nav-link"><i class="fa-solid fa-user-tie"></i> المحامين</a></div>
                <div class="nav-item"><a href="cases.php" class="nav-link"><i class="fa-solid fa-briefcase"></i> القضايا</a></div>
                <div class="nav-item"><a href="hearings.php" class="nav-link"><i class="fa-solid fa-calendar-days"></i> الجلسات</a></div>
                <?php if ($role === 'admin'): ?>
                    <div class="nav-item"><a href="employees.php" class="nav-link"><i class="fa-solid fa-users-gear"></i> الموظفين</a></div>
                    <div class="nav-item"><a href="finances.php" class="nav-link"><i class="fa-solid fa-coins"></i> الشئون المالية</a></div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <div class="sidebar-footer border-top border-secondary pt-3 mt-auto">
            <div class="nav-item"><a href="profile.php" class="nav-link active"><i class="fa-solid fa-user-circle"></i> الملف الشخصي</a></div>
            <div class="nav-item"><a href="logout.php" class="nav-link text-danger"><i class="fa-solid fa-right-from-bracket"></i> تسجيل الخروج</a></div>
        </div>
    </div>

    <div class="main-wrapper">
        <header class="top-header">
            <div class="d-flex align-items-center">
                <button class="sidebar-toggle" id="sidebarToggle"><i class="fa-solid fa-bars"></i></button>
                <h4 class="mb-0 fw-bold ms-2">الملف الشخصي</h4>
            </div>
            <div class="user-profile d-flex align-items-center">
                <div class="text-end me-3 d-none d-sm-block">
                    <div class="fw-bold"><?= $_SESSION['username'] ?></div>
                    <div class="text-xs text-muted"><?= ($role === 'admin') ? 'المدير العام' : (($role === 'lawyer') ? 'محامي' : 'موظف إداري') ?></div>
                </div>
                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center shadow" style="width: 45px; height: 45px;"><i class="fa-solid fa-user"></i></div>
            </div>
        </header>

        <div class="content-body">
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="table-container shadow-sm border-0 p-5">
                        <div class="text-center mb-4">
                            <div class="bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px; font-size: 2.5rem;">
                                <i class="fa-solid fa-user-gear"></i>
                            </div>
                            <h4 class="fw-bold">إعدادات الحساب</h4>
                            <p class="text-muted small">يمكنك تعديل بياناتك الشخصية وكلمة المرور من هنا</p>
                        </div>

                        <?php if($success): ?> <div class="alert alert-success border-0 shadow-sm"><i class="fa-solid fa-check-circle me-2"></i> <?= $success ?></div> <?php endif; ?>
                        <?php if($error): ?> <div class="alert alert-danger border-0 shadow-sm"><i class="fa-solid fa-circle-exclamation me-2"></i> <?= $error ?></div> <?php endif; ?>

                        <form action="profile.php" method="POST">
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">اسم المستخدم (لا يمكن تغييره)</label>
                                    <input type="text" class="form-control bg-light" value="<?= $user_data['username'] ?>" disabled>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">نوع الحساب (الدور)</label>
                                    <input type="text" class="form-control bg-light" value="<?= ($role === 'admin') ? 'مدير النظام' : (($role === 'lawyer') ? 'محامي' : 'موظف إداري') ?>" disabled>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label small fw-bold">الاسم الكامل</label>
                                    <input type="text" name="full_name" class="form-control <?= ($role !== 'admin') ? 'bg-light' : '' ?>" value="<?= $user_data['full_name'] ?>" required <?= ($role !== 'admin') ? 'readonly' : '' ?>>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label small fw-bold"><?= ($role === 'admin') ? 'تغيير كلمة المرور (اتركها فارغة إذا لا تريد التغيير)' : 'كلمة المرور' ?></label>
                                    <input type="password" name="password" class="form-control <?= ($role !== 'admin') ? 'bg-light' : '' ?>" placeholder="<?= ($role === 'admin') ? 'كلمة المرور الجديدة' : '********' ?>" <?= ($role !== 'admin') ? 'readonly' : '' ?>>
                                </div>
                                <?php if($role === 'admin'): ?>
                                <div class="col-12 mt-5">
                                    <button type="submit" name="update_profile" class="btn btn-primary w-100 py-3 fw-bold rounded-pill">
                                        <i class="fa-solid fa-save me-2"></i> حفظ التغييرات
                                    </button>
                                </div>
                                <?php else: ?>
                                <div class="col-12 mt-4 text-center">
                                    <div class="alert alert-light border small text-muted">
                                        <i class="fa-solid fa-lock me-1"></i> لتعديل بياناتك، يرجى مراجعة مدير النظام.
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('active');
        });

        document.getElementById('sidebarOverlay').addEventListener('click', function() {
            document.getElementById('sidebar').classList.remove('open');
            this.classList.remove('active');
        });
    </script>
</body>
</html>
