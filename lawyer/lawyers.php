<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$role = $_SESSION['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_lawyer']) && $role === 'admin') {
    $db->beginTransaction();
    try {
        $username = $_POST['username'];
        $raw_pass = $_POST['password'];
        $password = password_hash($raw_pass, PASSWORD_DEFAULT);
        $full_name = $_POST['name'];
        
        $stmt = $db->prepare("INSERT INTO users (username, password, raw_password, full_name, role) VALUES (?, ?, ?, ?, 'lawyer')");
        $stmt->execute([$username, $password, $raw_pass, $full_name]);
        $user_id = $db->lastInsertId();

        $stmt = $db->prepare("INSERT INTO lawyers (user_id, name, specialization, phone, license_number) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $full_name, $_POST['specialization'], $_POST['phone'], $_POST['license_number']]);
        
        $db->commit();
        header("Location: lawyers.php");
        exit();
    } catch (Exception $e) {
        $db->rollBack();
        $error = "خطأ: اسم المستخدم قد يكون مسجلاً بالفعل أو حدث خطأ في النظام.";
    }
}

if (isset($_GET['delete']) && $role === 'admin') {
    $lawyer_id = $_GET['delete'];
    $db->beginTransaction();
    try {
        // Get user_id before deleting lawyer
        $stmt = $db->prepare("SELECT user_id FROM lawyers WHERE id = ?");
        $stmt->execute([$lawyer_id]);
        $u_id = $stmt->fetchColumn();

        // Delete from lawyers
        $stmt = $db->prepare("DELETE FROM lawyers WHERE id = ?");
        $stmt->execute([$lawyer_id]);

        // Delete associated user if exists
        if ($u_id) {
            $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$u_id]);
        }

        $db->commit();
        header("Location: lawyers.php");
        exit();
    } catch (Exception $e) {
        $db->rollBack();
        $error = "حدث خطأ أثناء حذف بيانات المحامي.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_lawyer']) && $role === 'admin') {
    $db->beginTransaction();
    try {
        $lawyer_id = $_POST['lawyer_id'];
        $user_id = $_POST['user_id'];
        $name = $_POST['name'];
        $spec = $_POST['specialization'];
        $phone = $_POST['phone'];
        $license = $_POST['license_number'];
        $username = $_POST['username'];
        $password = $_POST['password'];

        $stmt = $db->prepare("UPDATE lawyers SET name = ?, specialization = ?, phone = ?, license_number = ? WHERE id = ?");
        $stmt->execute([$name, $spec, $phone, $license, $lawyer_id]);

        if ($user_id) {
            if (!empty($password)) {
                $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE users SET full_name = ?, username = ?, password = ?, raw_password = ? WHERE id = ?");
                $stmt->execute([$name, $username, $hashed_pass, $password, $user_id]);
            } else {
                $stmt = $db->prepare("UPDATE users SET full_name = ?, username = ? WHERE id = ?");
                $stmt->execute([$name, $username, $user_id]);
            }
        }
        $db->commit();
        header("Location: lawyers.php");
        exit();
    } catch (Exception $e) {
        $db->rollBack();
        $error = "حدث خطأ أثناء تحديث بيانات المحامي.";
    }
}

$lawyers = $db->query("SELECT lawyers.*, users.username, users.raw_password FROM lawyers LEFT JOIN users ON lawyers.user_id = users.id ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المحامين - نظام إدارة المحاماة</title>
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
                <div class="nav-item"><a href="lawyers.php" class="nav-link active"><i class="fa-solid fa-user-tie"></i> المحامين</a></div>
                <div class="nav-item"><a href="cases.php" class="nav-link"><i class="fa-solid fa-briefcase"></i> القضايا</a></div>
                <div class="nav-item"><a href="hearings.php" class="nav-link"><i class="fa-solid fa-calendar-days"></i> الجلسات</a></div>
                <?php if ($role === 'admin'): ?>
                    <div class="nav-item"><a href="employees.php" class="nav-link"><i class="fa-solid fa-users-gear"></i> الموظفين</a></div>
                    <div class="nav-item"><a href="finances.php" class="nav-link"><i class="fa-solid fa-coins"></i> الشئون المالية</a></div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <div class="sidebar-footer border-top border-secondary pt-3 mt-auto">
            <div class="nav-item"><a href="profile.php" class="nav-link"><i class="fa-solid fa-user-circle"></i> الملف الشخصي</a></div>
            <div class="nav-item"><a href="logout.php" class="nav-link text-danger"><i class="fa-solid fa-right-from-bracket"></i> تسجيل الخروج</a></div>
        </div>
    </div>

    <div class="main-wrapper">
        <header class="top-header">
            <div class="d-flex align-items-center">
                <button class="sidebar-toggle" id="sidebarToggle"><i class="fa-solid fa-bars"></i></button>
                <h4 class="mb-0 fw-bold ms-2">فريق المحامين</h4>
            </div>
            <div class="d-flex align-items-center">
                <?php if ($role === 'admin'): ?>
                <button class="btn btn-primary btn-sm rounded-pill px-4 me-3" data-bs-toggle="modal" data-bs-target="#addLawyerModal"><i class="fa-solid fa-plus me-1"></i> إضافة محامي جديد</button>
                <?php endif; ?>
                <div class="user-profile d-flex align-items-center border-start ps-3">
                    <div class="text-end me-3 d-none d-sm-block">
                        <div class="fw-bold"><?= $_SESSION['username'] ?></div>
                        <div class="text-xs text-muted"><?= ($role === 'admin') ? 'المدير العام' : (($role === 'lawyer') ? 'محامي' : 'موظف إداري') ?></div>
                    </div>
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center shadow" style="width: 45px; height: 45px;"><i class="fa-solid fa-user"></i></div>
                </div>
            </div>
        </header>

        <div class="content-body">
            <div class="table-container shadow-sm border-0">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead><tr><th>الاسم</th><th>التخصص</th><th>إجمالي القضايا</th><th>فوز</th><th>خسارة</th><th>نسبة الفوز</th><?php if($role === 'admin'): ?><th>الإجراءات</th><?php endif; ?></tr></thead>
                        <tbody>
                            <?php foreach ($lawyers as $l): 
                                $total_cases = $db->query("SELECT COUNT(*) FROM cases WHERE lawyer_id = ".$l['id'])->fetchColumn();
                                $won_count = $db->query("SELECT COUNT(*) FROM cases WHERE lawyer_id = ".$l['id']." AND result = 'Won'")->fetchColumn();
                                $lost_count = $db->query("SELECT COUNT(*) FROM cases WHERE lawyer_id = ".$l['id']." AND result = 'Lost'")->fetchColumn();
                                $finished = $db->query("SELECT COUNT(*) FROM cases WHERE lawyer_id = ".$l['id']." AND result != 'Pending'")->fetchColumn();
                                $win_rate = $finished > 0 ? round(($won_count / $finished) * 100) : 0;
                            ?>
                            <tr>
                                <td class="fw-bold"><?= $l['name'] ?></td>
                                <td><span class="badge bg-primary-subtle text-primary"><?= $l['specialization'] ?></span></td>
                                <td class="text-center fw-bold"><?= $total_cases ?></td>
                                <td class="text-center"><span class="badge bg-success"><?= $won_count ?></span></td>
                                <td class="text-center"><span class="badge bg-danger"><?= $lost_count ?></span></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 8px; min-width: 60px;">
                                            <div class="progress-bar bg-success" style="width: <?= $win_rate ?>%"></div>
                                        </div>
                                        <small class="fw-bold"><?= $win_rate ?>%</small>
                                    </div>
                                </td>
                                <?php if($role === 'admin'): ?>
                                <td>
                                    <button class="btn btn-sm btn-primary mx-1" data-bs-toggle="modal" data-bs-target="#editLawyerModal<?= $l['id'] ?>"><i class="fa-solid fa-user-pen"></i></button>
                                    <a href="lawyers.php?delete=<?= $l['id'] ?>" class="text-danger mx-1" onclick="return confirm('متأكد؟')"><i class="fa-solid fa-trash"></i></a>
                                </td>
                                <?php endif; ?>
                            </tr>

                            <!-- Edit Lawyer Modal -->
                            <div class="modal fade" id="editLawyerModal<?= $l['id'] ?>" tabindex="-1">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content border-0 shadow">
                                        <div class="modal-header border-0 pb-0"><h5 class="fw-bold">تعديل بيانات المحامي</h5><button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal"></button></div>
                                        <form action="lawyers.php" method="POST">
                                            <div class="modal-body p-4">
                                                <input type="hidden" name="lawyer_id" value="<?= $l['id'] ?>">
                                                <input type="hidden" name="user_id" value="<?= $l['user_id'] ?>">
                                                
                                                <label class="small text-muted mb-1">الاسم الكامل:</label>
                                                <input type="text" name="name" class="form-control mb-3" value="<?= $l['name'] ?>" required>
                                                
                                                <div class="row">
                                                    <div class="col-6">
                                                        <label class="small text-muted mb-1">التخصص:</label>
                                                        <input type="text" name="specialization" class="form-control mb-3" value="<?= $l['specialization'] ?>">
                                                    </div>
                                                    <div class="col-6">
                                                        <label class="small text-muted mb-1">رقم الهاتف:</label>
                                                        <input type="text" name="phone" class="form-control mb-3" value="<?= $l['phone'] ?>">
                                                    </div>
                                                </div>
                                                
                                                <label class="small text-muted mb-1">رقم القيد:</label>
                                                <input type="text" name="license_number" class="form-control mb-3" value="<?= $l['license_number'] ?>">
                                                
                                                <hr>
                                                <label class="small text-muted mb-1">اسم المستخدم:</label>
                                                <input type="text" name="username" class="form-control mb-3" value="<?= $l['username'] ?>" required>
                                                
                                                <label class="small text-muted mb-1">كلمة المرور الحالية:</label>
                                                <input type="text" class="form-control mb-3 bg-light" value="<?= $l['raw_password'] ?? 'غير متوفرة حالياً' ?>" readonly>

                                                <label class="small text-muted mb-1">كلمة المرور الجديدة (اتركها فارغة إذا لا تريد التغيير):</label>
                                                <input type="password" name="password" class="form-control mb-3" placeholder="********">
                                            </div>
                                            <div class="modal-footer border-0"><button type="submit" name="update_lawyer" class="btn btn-primary w-100 py-2">حفظ التعديلات</button></div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Admin Only Modal -->
    <?php if($role === 'admin'): ?>
    <div class="modal fade" id="addLawyerModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0 pb-0"><h5 class="fw-bold">إضافة محامي جديد</h5><button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal"></button></div>
                <form action="lawyers.php" method="POST">
                    <div class="modal-body p-4">
                        <input type="text" name="name" class="form-control mb-3" placeholder="الاسم الكامل" required>
                        <input type="text" name="specialization" class="form-control mb-3" placeholder="التخصص (مثلاً: جنائي)">
                        <input type="text" name="phone" class="form-control mb-3" placeholder="رقم الهاتف">
                        <input type="text" name="license_number" class="form-control mb-3" placeholder="رقم القيد">
                        <hr><label class="small text-muted mb-2">بيانات حساب الدخول:</label>
                        <input type="text" name="username" class="form-control mb-3" placeholder="اسم المستخدم" required>
                        <input type="password" name="password" class="form-control mb-3" placeholder="كلمة السر" required>
                    </div>
                    <div class="modal-footer border-0"><button type="submit" name="add_lawyer" class="btn btn-primary w-100 py-2">حفظ وإنشاء الحساب</button></div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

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