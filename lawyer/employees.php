<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { header("Location: index.php"); exit(); }

$role = $_SESSION['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_employee'])) {
    $db->beginTransaction();
    try {
        $username = $_POST['username'];
        $raw_pass = $_POST['password'];
        $password = password_hash($raw_pass, PASSWORD_DEFAULT);
        $full_name = $_POST['name'];
        
        $stmt = $db->prepare("INSERT INTO users (username, password, raw_password, full_name, role) VALUES (?, ?, ?, ?, 'employee')");
        $stmt->execute([$username, $password, $raw_pass, $full_name]);
        $user_id = $db->lastInsertId();

        $stmt = $db->prepare("INSERT INTO employees (user_id, name, position, phone, salary) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $full_name, $_POST['position'], $_POST['phone'], $_POST['salary']]);
        
        $db->commit();
        header("Location: employees.php");
        exit();
    } catch (Exception $e) {
        $db->rollBack();
        $error = "خطأ: اسم المستخدم قد يكون مسجلاً بالفعل أو حدث خطأ في النظام.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_employee'])) {
    $db->beginTransaction();
    try {
        $emp_id = $_POST['employee_id'];
        $user_id = $_POST['user_id'];
        $name = $_POST['name'];
        $position = $_POST['position'];
        $phone = $_POST['phone'];
        $salary = $_POST['salary'];
        $username = $_POST['username'];
        $password = $_POST['password'];

        // Update Employees table
        $stmt = $db->prepare("UPDATE employees SET name = ?, position = ?, phone = ?, salary = ? WHERE id = ?");
        $stmt->execute([$name, $position, $phone, $salary, $emp_id]);

        // Update Users table name if linked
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
        header("Location: employees.php");
        exit();
    } catch (Exception $e) {
        $db->rollBack();
        $error = "حدث خطأ أثناء تحديث بيانات الموظف.";
    }
}

if (isset($_GET['delete'])) {
    $emp_id = $_GET['delete'];
    $db->beginTransaction();
    try {
        // Get user_id before deleting employee
        $stmt = $db->prepare("SELECT user_id FROM employees WHERE id = ?");
        $stmt->execute([$emp_id]);
        $u_id = $stmt->fetchColumn();

        // Delete from employees
        $stmt = $db->prepare("DELETE FROM employees WHERE id = ?");
        $stmt->execute([$emp_id]);

        // Delete associated user if exists
        if ($u_id) {
            $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$u_id]);
        }

        $db->commit();
        header("Location: employees.php");
        exit();
    } catch (Exception $e) {
        $db->rollBack();
        $error = "حدث خطأ أثناء حذف بيانات الموظف.";
    }
}

$employees = $db->query("SELECT employees.*, users.username, users.raw_password FROM employees LEFT JOIN users ON employees.user_id = users.id ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الموظفين - نظام إدارة المحاماة</title>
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
                    <div class="nav-item"><a href="employees.php" class="nav-link active"><i class="fa-solid fa-users-gear"></i> الموظفين</a></div>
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
                <h4 class="mb-0 fw-bold ms-2">إدارة فريق العمل</h4>
            </div>
            <div class="d-flex align-items-center">
                <button class="btn btn-primary btn-sm rounded-pill px-4 me-3" data-bs-toggle="modal" data-bs-target="#addEmployeeModal">
                    <i class="fa-solid fa-plus me-1"></i> إضافة موظف
                </button>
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
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr><th>الاسم</th><th>اسم المستخدم</th><th>المنصب</th><th>الهاتف</th><th>الراتب</th><th>الإجراءات</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employees as $e): ?>
                            <tr>
                                <td class="fw-bold"><?= $e['name'] ?></td>
                                <td><span class="badge bg-primary"><?= $e['username'] ?? 'بدون حساب' ?></span></td>
                                <td><span class="badge bg-light text-dark"><?= $e['position'] ?></span></td>
                                <td><?= $e['phone'] ?></td>
                                <td class="text-success fw-bold"><?= number_format($e['salary'], 2) ?> ج.م</td>
                                <td>
                                    <button class="btn btn-sm btn-primary mx-1" data-bs-toggle="modal" data-bs-target="#editEmployeeModal<?= $e['id'] ?>"><i class="fa-solid fa-user-pen"></i></button>
                                    <a href="employees.php?delete=<?= $e['id'] ?>" class="text-danger mx-1" onclick="return confirm('متأكد؟ سيتم حذف بيانات الموظف فقط وليس حساب الدخول')"><i class="fa-solid fa-trash"></i></a>
                                </td>
                            </tr>

                            <!-- Edit Employee Modal -->
                            <div class="modal fade" id="editEmployeeModal<?= $e['id'] ?>" tabindex="-1">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content border-0 shadow">
                                        <div class="modal-header border-0">
                                            <h5 class="fw-bold">تعديل بيانات الموظف</h5>
                                            <button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form action="employees.php" method="POST">
                                            <div class="modal-body p-4">
                                                <input type="hidden" name="employee_id" value="<?= $e['id'] ?>">
                                                <input type="hidden" name="user_id" value="<?= $e['user_id'] ?>">
                                                
                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold">الاسم الكامل</label>
                                                    <input type="text" name="name" class="form-control" value="<?= $e['name'] ?>" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold">اسم المستخدم</label>
                                                    <input type="text" name="username" class="form-control" value="<?= $e['username'] ?>" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold">كلمة المرور الحالية</label>
                                                    <input type="text" class="form-control bg-light" value="<?= $e['raw_password'] ?? 'غير متوفرة حالياً' ?>" readonly>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold">كلمة المرور الجديدة (اتركها فارغة إذا لا تريد التغيير)</label>
                                                    <input type="password" name="password" class="form-control" placeholder="********">
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label small fw-bold">المسمى الوظيفي</label>
                                                        <input type="text" name="position" class="form-control" value="<?= $e['position'] ?>">
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label small fw-bold">رقم الهاتف</label>
                                                        <input type="text" name="phone" class="form-control" value="<?= $e['phone'] ?>">
                                                    </div>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold">الراتب الشهري</label>
                                                    <input type="number" step="0.01" name="salary" class="form-control" value="<?= $e['salary'] ?>">
                                                </div>
                                            </div>
                                            <div class="modal-footer border-0">
                                                <button type="submit" name="update_employee" class="btn btn-primary w-100 py-2">حفظ التعديلات</button>
                                            </div>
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

    <div class="modal fade" id="addEmployeeModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0">
                    <h5 class="fw-bold">إضافة موظف جديد وحساب دخول</h5>
                    <button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal"></button>
                </div>
                <form action="employees.php" method="POST">
                    <div class="modal-body p-4">
                        <label class="small text-muted mb-1">بيانات الموظف:</label>
                        <input type="text" name="name" class="form-control mb-3" placeholder="الاسم الكامل" required>
                        <div class="row">
                            <div class="col-md-6"><input type="text" name="position" class="form-control mb-3" placeholder="المسمى الوظيفي"></div>
                            <div class="col-md-6"><input type="text" name="phone" class="form-control mb-3" placeholder="رقم الهاتف"></div>
                        </div>
                        <input type="number" step="0.01" name="salary" class="form-control mb-3" placeholder="الراتب الشهري">
                        
                        <hr>
                        <label class="small text-muted mb-1">بيانات الحساب:</label>
                        <input type="text" name="username" class="form-control mb-3" placeholder="اسم المستخدم" required>
                        <input type="password" name="password" class="form-control mb-3" placeholder="كلمة السر" required>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" name="add_employee" class="btn btn-primary w-100">حفظ الموظف والحساب</button>
                    </div>
                </form>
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