<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// If lawyer, get their lawyer_id to filter hearings
$my_lawyer_id = null;
if ($role === 'lawyer') {
    $stmt = $db->prepare("SELECT id FROM lawyers WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $my_lawyer_id = $stmt->fetchColumn();
}

// Handle Delete Hearing
if (isset($_GET['delete']) && ($role === 'admin' || $role === 'employee')) {
    $stmt = $db->prepare("DELETE FROM case_hearings WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header("Location: hearings.php");
    exit();
}

// Handle Update Hearing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_hearing'])) {
    if ($role === 'lawyer') die("غير مسموح للمحامي بتعديل الجلسات.");
    $is_finished = isset($_POST['is_finished']) ? 1 : 0;
    $next_date = $is_finished ? null : $_POST['next_hearing_date'];
    
    $stmt = $db->prepare("UPDATE case_hearings SET hearing_date = ?, decision = ?, hearing_summary = ?, next_hearing_date = ?, is_finished = ? WHERE id = ?");
    $stmt->execute([
        $_POST['hearing_date'],
        $_POST['decision'],
        $_POST['hearing_summary'],
        $next_date,
        $is_finished,
        $_POST['hearing_id']
    ]);
    header("Location: hearings.php");
    exit();
}

// Fetch hearings
if ($role === 'lawyer') {
    $stmt = $db->prepare("SELECT h.*, c.title as case_title FROM case_hearings h 
                          JOIN cases c ON h.case_id = c.id 
                          WHERE c.lawyer_id = ? 
                          ORDER BY h.hearing_date DESC");
    $stmt->execute([$my_lawyer_id]);
} else {
    $stmt = $db->prepare("SELECT h.*, c.title as case_title FROM case_hearings h 
                          JOIN cases c ON h.case_id = c.id 
                          ORDER BY h.hearing_date DESC");
    $stmt->execute();
}
$hearings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الجلسات - نظام إدارة المحاماة</title>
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
                <div class="nav-item"><a href="hearings.php" class="nav-link active"><i class="fa-solid fa-calendar-days"></i> الجلسات</a></div>
                <div class="nav-item"><a href="finances.php" class="nav-link"><i class="fa-solid fa-coins"></i> الأتعاب</a></div>
            <?php else: ?>
                <div class="nav-item"><a href="index.php" class="nav-link"><i class="fa-solid fa-gauge"></i> رؤية شاملة</a></div>
                <div class="nav-item"><a href="clients.php" class="nav-link"><i class="fa-solid fa-users"></i> الموكلين</a></div>
                <div class="nav-item"><a href="lawyers.php" class="nav-link"><i class="fa-solid fa-user-tie"></i> المحامين</a></div>
                <div class="nav-item"><a href="cases.php" class="nav-link"><i class="fa-solid fa-briefcase"></i> القضايا</a></div>
                <div class="nav-item"><a href="hearings.php" class="nav-link active"><i class="fa-solid fa-calendar-days"></i> الجلسات</a></div>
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
                <h4 class="mb-0 fw-bold ms-2">سجل الجلسات</h4>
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
            <div class="table-container shadow-sm border-0">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>تاريخ الجلسة</th>
                                <th>القضية</th>
                                <th>القرار / الإجراء</th>
                                <th>الجلسة القادمة</th>
                                <th>الحالة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($hearings as $h): ?>
                            <tr>
                                <td class="fw-bold text-primary"><?= $h['hearing_date'] ?></td>
                                <td><?= $h['case_title'] ?></td>
                                <td><span class="badge bg-info-subtle text-info"><?= $h['decision'] ?: 'بانتظار القرار' ?></span></td>
                                <td class="text-danger fw-bold"><?= $h['next_hearing_date'] ?: ($h['is_finished'] ? 'قضية منتهية' : 'غير محدد') ?></td>
                                <td>
                                    <?php if ($h['is_finished']): ?>
                                        <span class="badge bg-success">منتهية</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">جارية</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <a href="case_details.php?id=<?= $h['case_id'] ?>" class="btn btn-sm btn-light" title="عرض القضية"><i class="fa-solid fa-eye"></i></a>
                                        <?php if ($role === 'admin' || $role === 'employee'): ?>
                                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editHearingModal<?= $h['id'] ?>" title="تعديل"><i class="fa-solid fa-pen"></i></button>
                                            <a href="hearings.php?delete=<?= $h['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('هل أنت متأكد من حذف هذه الجلسة؟')" title="حذف"><i class="fa-solid fa-trash"></i></a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>

                            <?php if ($role === 'admin' || $role === 'employee'): ?>
                            <!-- Edit Hearing Modal -->
                            <div class="modal fade" id="editHearingModal<?= $h['id'] ?>" tabindex="-1">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content border-0 shadow">
                                        <div class="modal-header border-0 pb-0">
                                            <h5 class="fw-bold">تعديل الجلسة</h5>
                                            <button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form action="hearings.php" method="POST">
                                            <div class="modal-body p-4">
                                                <input type="hidden" name="hearing_id" value="<?= $h['id'] ?>">
                                                
                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold">تاريخ الجلسة</label>
                                                    <input type="date" name="hearing_date" class="form-control" value="<?= $h['hearing_date'] ?>" required>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold">القرار / الإجراء</label>
                                                    <input type="text" name="decision" class="form-control" value="<?= $h['decision'] ?>" required>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold">ملخص الجلسة</label>
                                                    <textarea name="hearing_summary" class="form-control" rows="3"><?= $h['hearing_summary'] ?></textarea>
                                                </div>

                                                <div class="form-check form-switch mb-3">
                                                    <input class="form-check-input" type="checkbox" name="is_finished" id="is_finished_edit<?= $h['id'] ?>" <?= $h['is_finished'] ? 'checked' : '' ?> onchange="toggleNextDate(this, 'edit<?= $h['id'] ?>')">
                                                    <label class="form-check-label fw-bold" for="is_finished_edit<?= $h['id'] ?>">قضية منتهية (لن تظهر جلسات قادمة)</label>
                                                </div>

                                                <div id="next_date_container_edit<?= $h['id'] ?>" style="<?= $h['is_finished'] ? 'display: none;' : '' ?>">
                                                    <label class="form-label small fw-bold text-danger">تاريخ الجلسة المؤجلة</label>
                                                    <input type="date" name="next_hearing_date" id="next_hearing_date_edit<?= $h['id'] ?>" class="form-control" value="<?= $h['next_hearing_date'] ?>">
                                                </div>
                                            </div>
                                            <div class="modal-footer border-0">
                                                <button type="submit" name="update_hearing" class="btn btn-primary w-100 py-2 shadow">حفظ التغييرات</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                            <?php endforeach; ?>
                            <?php if (empty($hearings)): ?>
                                <tr><td colspan="6" class="text-center py-5 text-muted">لا توجد جلسات مسجلة حالياً.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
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

        function toggleNextDate(checkbox, suffix) {
            const container = document.getElementById('next_date_container_' + suffix);
            const input = document.getElementById('next_hearing_date_' + suffix);
            if (checkbox.checked) {
                container.style.display = 'none';
                if (input) input.value = '';
            } else {
                container.style.display = 'block';
            }
        }
    </script>
</body>
</html>
