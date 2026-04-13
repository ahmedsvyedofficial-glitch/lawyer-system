<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// If lawyer, get their lawyer_id
$my_lawyer_id = null;
if ($role === 'lawyer') {
    $stmt = $db->prepare("SELECT id FROM lawyers WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $my_lawyer_id = $stmt->fetchColumn();
}

// Handling Add Case
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_case'])) {
    if ($role === 'lawyer') die("غير مسموح للمحامي بإضافة قضايا.");
    try {
        $client_id = !empty($_POST['client_id']) ? $_POST['client_id'] : null;
        $lawyer_id = !empty($_POST['lawyer_id']) ? $_POST['lawyer_id'] : null;
        $manager_id = !empty($_POST['manager_id']) ? $_POST['manager_id'] : null;
        
        // Only Admin can set initial profit and result
        $profit = ($role === 'admin' && !empty($_POST['profit'])) ? $_POST['profit'] : 0;
        $result = ($role === 'admin' && !empty($_POST['result'])) ? $_POST['result'] : 'Pending';
        
        $stmt = $db->prepare("INSERT INTO cases (title, description, client_id, lawyer_id, manager_id, profit, status, result, court) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$_POST['title'], $_POST['description'], $client_id, $lawyer_id, $manager_id, $profit, $_POST['status'], $result, $_POST['court']]);
        header("Location: cases.php");
        exit();
    } catch (PDOException $e) {
        $error = "حدث خطأ أثناء حفظ القضية: " . $e->getMessage();
    }
}

// Handling Full Update Case (Admin and Employee)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_case'])) {
    if ($role === 'lawyer') die("غير مسموح للمحامي بتعديل بيانات القضايا.");
    
    if ($role === 'admin') {
        $stmt = $db->prepare("UPDATE cases SET title = ?, description = ?, client_id = ?, lawyer_id = ?, manager_id = ?, profit = ?, status = ?, result = ?, court = ? WHERE id = ?");
        $stmt->execute([
            $_POST['title'], 
            $_POST['description'], 
            $_POST['client_id'] ?: null, 
            $_POST['lawyer_id'] ?: null, 
            $_POST['manager_id'] ?: null, 
            $_POST['profit'] ?: 0, 
            $_POST['status'], 
            $_POST['result'], 
            $_POST['court'],
            $_POST['case_id']
        ]);
    } else {
        // Employee can update everything except profit and result
        $stmt = $db->prepare("UPDATE cases SET title = ?, description = ?, client_id = ?, lawyer_id = ?, manager_id = ?, status = ?, court = ? WHERE id = ?");
        $stmt->execute([
            $_POST['title'], 
            $_POST['description'], 
            $_POST['client_id'] ?: null, 
            $_POST['lawyer_id'] ?: null, 
            $_POST['manager_id'] ?: null, 
            $_POST['status'], 
            $_POST['court'],
            $_POST['case_id']
        ]);
    }
    header("Location: cases.php");
    exit();
}

// Deletion (Admin and Employee)
if (isset($_GET['delete']) && ($role === 'admin' || $role === 'employee')) {
    $stmt = $db->prepare("DELETE FROM cases WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header("Location: cases.php");
    exit();
}

// Fetch cases based on role
$query = "SELECT cases.*, clients.name as client_name, lawyers.name as lawyer_name FROM cases 
          LEFT JOIN clients ON cases.client_id = clients.id 
          LEFT JOIN lawyers ON cases.lawyer_id = lawyers.id";

if ($role === 'lawyer') {
    $query .= " WHERE cases.lawyer_id = " . (int)$my_lawyer_id;
}
$query .= " ORDER BY cases.id DESC";
$cases = $db->query($query)->fetchAll();

$clients = $db->query("SELECT id, name FROM clients ORDER BY name ASC")->fetchAll();
$lawyers = $db->query("SELECT id, name FROM lawyers ORDER BY name ASC")->fetchAll();
$employees_list = $db->query("SELECT id, full_name FROM users WHERE role='employee' ORDER BY full_name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>القضايا - نظام إدارة المحاماة</title>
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
                <div class="nav-item"><a href="cases.php" class="nav-link active"><i class="fa-solid fa-briefcase"></i> القضايا</a></div>
                <div class="nav-item"><a href="hearings.php" class="nav-link"><i class="fa-solid fa-calendar-days"></i> الجلسات</a></div>
                <div class="nav-item"><a href="finances.php" class="nav-link"><i class="fa-solid fa-coins"></i> الأتعاب</a></div>
            <?php else: ?>
                <div class="nav-item"><a href="index.php" class="nav-link"><i class="fa-solid fa-gauge"></i> رؤية شاملة</a></div>
                <div class="nav-item"><a href="clients.php" class="nav-link"><i class="fa-solid fa-users"></i> الموكلين</a></div>
                <div class="nav-item"><a href="lawyers.php" class="nav-link"><i class="fa-solid fa-user-tie"></i> المحامين</a></div>
                <div class="nav-item"><a href="cases.php" class="nav-link active"><i class="fa-solid fa-briefcase"></i> القضايا</a></div>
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
                <h4 class="mb-0 fw-bold ms-2"><?= ($role === 'lawyer') ? 'قضاياي المكلف بها' : 'إدارة وتوزيع القضايا' ?></h4>
            </div>
            <div class="d-flex align-items-center">
                <?php if ($role !== 'lawyer'): ?>
                <button class="btn btn-primary btn-sm rounded-pill px-4 me-3" data-bs-toggle="modal" data-bs-target="#addCaseModal">
                    <i class="fa-solid fa-plus me-1"></i> تسجيل قضية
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
                        <thead><tr><th>القضية</th><th>الموكل</th><th>المحامي</th><th>النتيجة</th><th>الإجراءات</th></tr></thead>
                        <tbody>
                            <?php foreach ($cases as $c): ?>
                            <tr>
                                <td class="fw-bold"><?= $c['title'] ?></td>
                                <td><?= $c['client_name'] ?></td>
                                <td><span class="badge bg-light text-dark fw-bold"><?= $c['lawyer_name'] ?? 'بانتظار التعيين' ?></span></td>
                                <td><span class="badge bg-<?= ($c['result']=='Won')?'success':(($c['result']=='Lost')?'danger':'secondary') ?>-subtle text-<?= ($c['result']=='Won')?'success':(($c['result']=='Lost')?'danger':'secondary') ?>"><?= ($c['result']=='Won')?'فوز':(($c['result']=='Lost')?'خسارة':'قيد النظر') ?></span></td>
                                <td>
                                    <a href="case_details.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-light mx-1" title="عرض التفاصيل"><i class="fa-solid fa-eye"></i></a>
                                    <?php if ($role !== 'lawyer'): ?>
                                        <button class="btn btn-sm btn-primary mx-1" data-bs-toggle="modal" data-bs-target="#editCaseModal<?= $c['id'] ?>" title="تعديل بيانات القضية"><i class="fa-solid fa-user-pen"></i></button>
                                        <a href="cases.php?delete=<?= $c['id'] ?>" class="btn btn-sm btn-danger mx-1" onclick="return confirm('هل أنت متأكد من حذف هذه القضية نهائياً؟')"><i class="fa-solid fa-trash"></i></a>
                                    <?php endif; ?>
                                </td>
                            </tr>

                            <!-- Edit Case Modal -->
                            <div class="modal fade" id="editCaseModal<?= $c['id'] ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg modal-dialog-centered">
                                    <div class="modal-content border-0 shadow">
                                        <div class="modal-header border-0 pb-0">
                                            <h5 class="fw-bold">تعديل بيانات القضية</h5>
                                            <button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form action="cases.php" method="POST">
                                            <div class="modal-body p-4">
                                                <input type="hidden" name="case_id" value="<?= $c['id'] ?>">
                                                <div class="row g-3">
                                                    <div class="col-md-12">
                                                        <label class="form-label small fw-bold">عنوان القضية</label>
                                                        <input type="text" name="title" class="form-control" value="<?= $c['title'] ?>" required>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label small fw-bold">الموكل</label>
                                                        <select name="client_id" class="form-select" required>
                                                            <?php foreach ($clients as $cl): ?>
                                                                <option value="<?= $cl['id'] ?>" <?= ($cl['id'] == $c['client_id']) ? 'selected' : '' ?>><?= $cl['name'] ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label small fw-bold">المحامي المسؤول</label>
                                                        <select name="lawyer_id" class="form-select">
                                                            <option value="">-- غير محدد --</option>
                                                            <?php foreach ($lawyers as $law): ?>
                                                                <option value="<?= $law['id'] ?>" <?= ($law['id'] == $c['lawyer_id']) ? 'selected' : '' ?>><?= $law['name'] ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label small fw-bold">الموظف المسؤول</label>
                                                        <select name="manager_id" class="form-select">
                                                            <option value="">-- غير محدد --</option>
                                                            <?php foreach ($employees_list as $emp): ?>
                                                                <option value="<?= $emp['id'] ?>" <?= ($emp['id'] == $c['manager_id']) ? 'selected' : '' ?>><?= $emp['full_name'] ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <?php if($role === 'admin'): ?>
                                                    <div class="col-md-6">
                                                        <label class="form-label small fw-bold">ربح القضية</label>
                                                        <input type="number" step="0.01" name="profit" class="form-control" value="<?= $c['profit'] ?>">
                                                    </div>
                                                    <?php endif; ?>
                                                    <div class="col-md-6">
                                                        <label class="form-label small fw-bold">المحكمة</label>
                                                        <input type="text" name="court" class="form-control" value="<?= $c['court'] ?>">
                                                    </div>
                                                    <div class="col-md-3">
                                                        <label class="form-label small fw-bold">الحالة</label>
                                                        <select name="status" class="form-select">
                                                            <option value="Open" <?= ($c['status'] == 'Open') ? 'selected' : '' ?>>مفتوحة</option>
                                                            <option value="In Progress" <?= ($c['status'] == 'In Progress') ? 'selected' : '' ?>>جارية</option>
                                                            <option value="Closed" <?= ($c['status'] == 'Closed') ? 'selected' : '' ?>>مغلقة</option>
                                                        </select>
                                                    </div>
                                                    <?php if($role === 'admin'): ?>
                                                    <div class="col-md-3">
                                                        <label class="form-label small fw-bold">النتيجة</label>
                                                        <select name="result" class="form-select">
                                                            <option value="Pending" <?= ($c['result'] == 'Pending') ? 'selected' : '' ?>>قيد النظر</option>
                                                            <option value="Won" <?= ($c['result'] == 'Won') ? 'selected' : '' ?>>فوز</option>
                                                            <option value="Lost" <?= ($c['result'] == 'Lost') ? 'selected' : '' ?>>خسارة</option>
                                                        </select>
                                                    </div>
                                                    <?php endif; ?>
                                                    <div class="col-md-12">
                                                        <label class="form-label small fw-bold">تفاصيل إضافية</label>
                                                        <textarea name="description" class="form-control" rows="3"><?= $c['description'] ?></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="modal-footer border-0">
                                                <button type="submit" name="update_case" class="btn btn-primary w-100 py-2">حفظ التعديلات</button>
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

    <!-- Add Case Modal -->
    <div class="modal fade" id="addCaseModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="fw-bold">تسجيل قضية جديدة</h5>
                    <button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal"></button>
                </div>
                <form action="cases.php" method="POST">
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-12"><input type="text" name="title" class="form-control" placeholder="عنوان القضية" required></div>
                            <div class="col-md-6">
                                <select name="client_id" class="form-select" required>
                                    <option value="">اختر الموكل...</option>
                                    <?php foreach ($clients as $cl): ?><option value="<?= $cl['id'] ?>"><?= $cl['name'] ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <select name="lawyer_id" class="form-select">
                                    <option value="">تعيين محامي (اختياري)...</option>
                                    <?php foreach ($lawyers as $law): ?><option value="<?= $law['id'] ?>"><?= $law['name'] ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <select name="manager_id" class="form-select">
                                    <option value="">تعيين موظف لإدارة القضية (اختياري)...</option>
                                    <?php foreach ($employees_list as $emp): ?><option value="<?= $emp['id'] ?>"><?= $emp['full_name'] ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <?php if($role === 'admin'): ?>
                            <div class="col-md-6"><input type="number" step="0.01" name="profit" class="form-control" placeholder="ربح القضية"></div>
                            <?php endif; ?>
                            <div class="col-md-6"><input type="text" name="court" class="form-control" placeholder="المحكمة المختصة"></div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">الحالة</label>
                                <select name="status" class="form-select">
                                    <option value="Open">مفتوحة</option>
                                    <option value="In Progress">جارية</option>
                                    <option value="Closed">مغلقة</option>
                                </select>
                            </div>
                            <?php if($role === 'admin'): ?>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">النتيجة</label>
                                <select name="result" class="form-select">
                                    <option value="Pending">قيد النظر</option>
                                    <option value="Won">فوز</option>
                                    <option value="Lost">خسارة</option>
                                </select>
                            </div>
                            <?php endif; ?>
                            <div class="col-md-12"><textarea name="description" class="form-control" rows="3" placeholder="ملخص موضوع القضية..."></textarea></div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" name="add_case" class="btn btn-primary w-100 py-2">حفظ القضية</button>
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