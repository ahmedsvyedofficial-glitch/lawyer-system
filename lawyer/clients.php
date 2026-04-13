<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$role = $_SESSION['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_client']) && $role !== 'lawyer') {
    $stmt = $db->prepare("INSERT INTO clients (name, phone, email, address) VALUES (?, ?, ?, ?)");
    $stmt->execute([$_POST['name'], $_POST['phone'], $_POST['email'], $_POST['address']]);
    header("Location: clients.php");
    exit();
}

if (isset($_GET['delete']) && $role === 'admin') {
    $stmt = $db->prepare("DELETE FROM clients WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header("Location: clients.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_client']) && ($role === 'admin' || $role === 'employee')) {
    $stmt = $db->prepare("UPDATE clients SET name = ?, phone = ?, email = ?, address = ? WHERE id = ?");
    $stmt->execute([$_POST['name'], $_POST['phone'], $_POST['email'], $_POST['address'], $_POST['client_id']]);
    header("Location: clients.php");
    exit();
}

$clients = $db->query("SELECT * FROM clients ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الموكلين - نظام إدارة المحاماة</title>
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
                <div class="nav-item"><a href="clients.php" class="nav-link active"><i class="fa-solid fa-users"></i> الموكلين</a></div>
                <div class="nav-item"><a href="lawyers.php" class="nav-link"><i class="fa-solid fa-user-tie"></i> المحامين</a></div>
                <div class="nav-item"><a href="cases.php" class="nav-link"><i class="fa-solid fa-briefcase"></i> القضايا</a></div>
                <div class="nav-item"><a href="hearings.php" class="nav-link"><i class="fa-solid fa-calendar-days"></i> الجلسات</a></div>
                <?php if ($role === 'admin' || $role === 'employee'): ?>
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
                <h4 class="mb-0 fw-bold ms-2">إدارة الموكلين</h4>
            </div>
            <div class="d-flex align-items-center">
                <?php if ($role === 'admin' || $role === 'employee'): ?>
                <button class="btn btn-primary btn-sm rounded-pill px-4 me-3" data-bs-toggle="modal" data-bs-target="#addClientModal">
                    <i class="fa-solid fa-plus me-1"></i> إضافة موكل
                </button>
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
                        <thead><tr><th>الاسم</th><th>الهاتف</th><th>العنوان</th><?php if($role === 'admin' || $role === 'employee'): ?><th>الإجراءات</th><?php endif; ?></tr></thead>
                        <tbody>
                            <?php foreach ($clients as $c): ?>
                            <tr>
                                <td class="fw-bold"><?= $c['name'] ?></td>
                                <td><?= $c['phone'] ?></td>
                                <td><small class="text-muted"><?= $c['address'] ?></small></td>
                                <?php if($role === 'admin' || $role === 'employee'): ?>
                                <td>
                                    <button class="btn btn-sm btn-primary mx-1" data-bs-toggle="modal" data-bs-target="#editClientModal<?= $c['id'] ?>"><i class="fa-solid fa-user-pen"></i></button>
                                    <?php if($role === 'admin'): ?>
                                    <a href="clients.php?delete=<?= $c['id'] ?>" class="text-danger mx-1" onclick="return confirm('هل أنت متأكد؟')"><i class="fa-solid fa-trash"></i></a>
                                    <?php endif; ?>
                                </td>
                                <?php endif; ?>
                            </tr>

                            <!-- Edit Client Modal -->
                            <div class="modal fade" id="editClientModal<?= $c['id'] ?>" tabindex="-1">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content border-0 shadow">
                                        <div class="modal-header border-0 pb-0"><h5 class="fw-bold">تعديل بيانات الموكل</h5><button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal"></button></div>
                                        <form action="clients.php" method="POST">
                                            <div class="modal-body p-4">
                                                <input type="hidden" name="client_id" value="<?= $c['id'] ?>">
                                                <label class="small text-muted mb-1">الاسم:</label>
                                                <input type="text" name="name" class="form-control mb-3" value="<?= $c['name'] ?>" required>
                                                <label class="small text-muted mb-1">الهاتف:</label>
                                                <input type="text" name="phone" class="form-control mb-3" value="<?= $c['phone'] ?>">
                                                <label class="small text-muted mb-1">البريد الإلكتروني:</label>
                                                <input type="email" name="email" class="form-control mb-3" value="<?= $c['email'] ?>">
                                                <label class="small text-muted mb-1">العنوان:</label>
                                                <textarea name="address" class="form-control"><?= $c['address'] ?></textarea>
                                            </div>
                                            <div class="modal-footer border-0"><button type="submit" name="update_client" class="btn btn-primary w-100 py-2">حفظ التعديلات</button></div>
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

    <?php if ($role === 'admin' || $role === 'employee'): ?>
    <div class="modal fade" id="addClientModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="fw-bold">إضافة موكل جديد</h5>
                    <button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal"></button>
                </div>
                <form action="clients.php" method="POST">
                    <div class="modal-body p-4">
                        <input type="text" name="name" class="form-control mb-3" placeholder="الاسم" required>
                        <input type="text" name="phone" class="form-control mb-3" placeholder="الهاتف">
                        <textarea name="address" class="form-control" placeholder="العنوان"></textarea>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" name="add_client" class="btn btn-primary w-100 py-2">حفظ بيانات الموكل</button>
                    </div>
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