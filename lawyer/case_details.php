<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];
$case_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// If lawyer, check if they own this case
if ($role === 'lawyer') {
    $stmt = $db->prepare("SELECT id FROM lawyers WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $my_lawyer_id = $stmt->fetchColumn();
    
    $stmt = $db->prepare("SELECT id FROM cases WHERE id = ? AND lawyer_id = ?");
    $stmt->execute([$case_id, $my_lawyer_id]);
    if (!$stmt->fetch()) { die("غير مصرح لك بالدخول لهذه القضية."); }
}

// Fetch Case Details
$stmt = $db->prepare("SELECT cases.*, clients.name as client_name, clients.phone as client_phone, lawyers.name as lawyer_name 
                      FROM cases 
                      LEFT JOIN clients ON cases.client_id = clients.id 
                      LEFT JOIN lawyers ON cases.lawyer_id = lawyers.id 
                      WHERE cases.id = ?");
$stmt->execute([$case_id]);
$case = $stmt->fetch();

if (!$case) { die("القضية غير موجودة."); }

// Fetch Hearings
$stmt = $db->prepare("SELECT * FROM case_hearings WHERE case_id = ? ORDER BY hearing_date DESC");
$stmt->execute([$case_id]);
$hearings = $stmt->fetchAll();

// Check if any hearing is marked as finished
$is_case_finished = false;
foreach($hearings as $h) {
    if ($h['is_finished']) {
        $is_case_finished = true;
        break;
    }
}

// Handle Add Hearing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_hearing'])) {
    if ($role === 'lawyer' && $case['result'] === 'Lost') {
        die("لا يمكن إضافة جلسات لقضية تم تسجيل خسارتها.");
    }
    if ($is_case_finished) {
        die("لا يمكن إضافة جلسات لقضية منتهية.");
    }
    
    $is_finished = isset($_POST['is_finished']) ? 1 : 0;
    $next_date = $is_finished ? null : $_POST['next_hearing_date'];
    
    $stmt = $db->prepare("INSERT INTO case_hearings (case_id, hearing_date, hearing_summary, decision, next_hearing_date, is_finished) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$case_id, $_POST['hearing_date'], $_POST['hearing_summary'], $_POST['decision'], $next_date ?: null, $is_finished]);
    header("Location: case_details.php?id=$case_id");
    exit();
}

// Handle Delete Hearing
if (isset($_GET['delete_hearing']) && ($role === 'admin' || $role === 'employee')) {
    $stmt = $db->prepare("DELETE FROM case_hearings WHERE id = ? AND case_id = ?");
    $stmt->execute([$_GET['delete_hearing'], $case_id]);
    header("Location: case_details.php?id=$case_id");
    exit();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفاصيل القضية - <?= $case['title'] ?></title>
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
                <h4 class="mb-0 fw-bold ms-2">إدارة القضية: <?= $case['title'] ?></h4>
            </div>
            <div class="d-flex align-items-center">
                <a href="cases.php" class="btn btn-outline-secondary btn-sm me-3"><i class="fa-solid fa-arrow-right me-1"></i> عودة للقضايا</a>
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
            <div class="row g-4">
                <!-- Case Info Card -->
                <div class="col-lg-4">
                    <div class="table-container mb-4 shadow-sm border-0">
                        <h5 class="fw-bold mb-3 border-bottom pb-2"><i class="fa-solid fa-circle-info text-primary me-2"></i> بيانات القضية</h5>
                        <p class="mb-2"><strong>الموكل:</strong> <span class="text-primary"><?= $case['client_name'] ?></span></p>
                        <p class="mb-2"><strong>المحامي المسؤول:</strong> <?= $case['lawyer_name'] ?></p>
                        <p class="mb-2"><strong>المحكمة:</strong> <?= $case['court'] ?></p>
                        <p class="mb-2"><strong>الحالة:</strong> <span class="badge bg-primary-subtle text-primary"><?= $case['status'] ?></span></p>
                        <div class="mt-3 p-3 bg-light rounded">
                            <strong>وصف القضية:</strong><br>
                            <small class="text-muted"><?= nl2br($case['description']) ?></small>
                        </div>
                    </div>
                </div>

                <!-- Hearings Section -->
                <div class="col-lg-8">
                    <div class="table-container shadow-sm border-0">
                        <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
                            <h5 class="fw-bold mb-0"><i class="fa-solid fa-calendar-days text-primary me-2"></i> سجل الجلسات والقرارات</h5>
                            <?php if ($role !== 'lawyer' || $case['result'] !== 'Lost'): ?>
                                <?php if (!$is_case_finished): ?>
                                <button class="btn btn-primary btn-sm rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#addHearingModal">
                                    <i class="fa-solid fa-plus me-1"></i> إضافة جلسة
                                </button>
                                <?php else: ?>
                                <span class="badge bg-success-subtle text-success px-3 py-2"><i class="fa-solid fa-check-circle me-1"></i> القضية منتهية بالجلسات</span>
                                <?php endif; ?>
                            <?php else: ?>
                            <span class="badge bg-danger-subtle text-danger px-3 py-2"><i class="fa-solid fa-lock me-1"></i> القضية منتهية (خسارة)</span>
                            <?php endif; ?>
                        </div>

                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr><th>تاريخ الجلسة</th><th>ملخص ما حدث</th><th>القرار</th><th>الجلسة القادمة</th><th>الإجراءات</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($hearings as $h): ?>
                                    <tr>
                                        <td class="fw-bold">
                                            <?= $h['hearing_date'] ?>
                                            <?php if($h['is_finished']): ?>
                                                <br><span class="badge bg-success small" style="font-size: 0.6rem;">منتهية</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><small><?= $h['hearing_summary'] ?></small></td>
                                        <td><span class="badge bg-info-subtle text-info"><?= $h['decision'] ?></span></td>
                                        <td class="text-danger fw-bold"><?= $h['next_hearing_date'] ?: ($h['is_finished'] ? 'قضية منتهية' : 'غير محدد') ?></td>
                                        <td>
                                            <?php if ($role === 'admin' || $role === 'employee'): ?>
                                                <a href="case_details.php?id=<?= $case_id ?>&delete_hearing=<?= $h['id'] ?>" class="text-danger" onclick="return confirm('حذف الجلسة؟')"><i class="fa-solid fa-trash"></i></a>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($hearings)): ?>
                                        <tr><td colspan="5" class="text-center py-5 text-muted">لا يوجد جلسات مسجلة لهذه القضية حالياً</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal -->
    <div class="modal fade" id="addHearingModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="fw-bold">تسجيل وقائع جلسة</h5>
                    <button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal"></button>
                </div>
                <form action="case_details.php?id=<?= $case_id ?>" method="POST">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">تاريخ الجلسة</label>
                            <input type="date" name="hearing_date" class="form-control" required value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">وقائع الجلسة</label>
                            <textarea name="hearing_summary" class="form-control" rows="3" placeholder="أدخل ما دار في الجلسة بالتفصيل..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">قرار المحكمة الصادر</label>
                            <input type="text" name="decision" class="form-control" placeholder="مثلاً: تأجيل لإخطار الخصوم">
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="is_finished" id="is_finished_add" onchange="toggleNextDate(this, 'add')">
                            <label class="form-check-label fw-bold" for="is_finished_add">قضية منتهية (لن تظهر جلسات قادمة)</label>
                        </div>
                        <div id="next_date_container_add" class="mb-0">
                            <label class="form-label small fw-bold text-muted">موعد الجلسة القادمة</label>
                            <input type="date" name="next_hearing_date" id="next_hearing_date_add" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" name="add_hearing" class="btn btn-primary w-100 shadow-sm py-2">حفظ بيانات الجلسة</button>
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