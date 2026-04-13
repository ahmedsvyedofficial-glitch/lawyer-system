<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];

// Common Stats Initialization
$clients_count = 0; $cases_count = 0; $total_income = 0; $total_expense = 0; $win_rate = 0; $loss_rate = 0; $trust_level = 'N/A'; $trust_color = 'secondary'; $my_share = 0;

if ($role === 'lawyer') {
    // 1. Get Lawyer ID
    $stmt = $db->prepare("SELECT id FROM lawyers WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $my_lawyer_id = $stmt->fetchColumn();

    // 2. Lawyer Stats
    $cases_count = $db->query("SELECT COUNT(*) FROM cases WHERE lawyer_id = " . (int)$my_lawyer_id)->fetchColumn();
    $won_count = $db->query("SELECT COUNT(*) FROM cases WHERE lawyer_id = " . (int)$my_lawyer_id . " AND result = 'Won'")->fetchColumn();
    $lost_count = $db->query("SELECT COUNT(*) FROM cases WHERE lawyer_id = " . (int)$my_lawyer_id . " AND result = 'Lost'")->fetchColumn();
    
    // Profit Share: 30% of total profit from their cases ONLY IF result is 'Won'
    $case_profits_list = $db->query("SELECT title, profit FROM cases WHERE lawyer_id = " . (int)$my_lawyer_id . " AND result = 'Won' AND profit > 0")->fetchAll();
    $my_share = 0;
    foreach($case_profits_list as $cp) { $my_share += ($cp['profit'] * 0.30); }
    
    // Win Rate
    $finished_cases = $won_count + $lost_count;
    $win_rate = $finished_cases > 0 ? round(($won_count / $finished_cases) * 100, 1) : 0;

} elseif ($role === 'employee') {
    // 1. Employee Stats: 20% of profit from managed cases ONLY IF result is 'Won'
    $stmt = $db->prepare("SELECT salary FROM employees WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $my_salary = $stmt->fetchColumn() ?: 0;

    $case_profits_list = $db->query("SELECT title, profit FROM cases WHERE manager_id = " . (int)$user_id . " AND result = 'Won' AND profit > 0")->fetchAll();
    $my_share_profit = 0;
    foreach($case_profits_list as $cp) { $my_share_profit += ($cp['profit'] * 0.20); }
    
    $my_total_income = $my_salary + $my_share_profit;
    
    $won_count = $db->query("SELECT COUNT(*) FROM cases WHERE manager_id = " . (int)$user_id . " AND result = 'Won'")->fetchColumn();
    $lost_count = $db->query("SELECT COUNT(*) FROM cases WHERE manager_id = " . (int)$user_id . " AND result = 'Lost'")->fetchColumn();
    $cases_count = $db->query("SELECT COUNT(*) FROM cases WHERE manager_id = " . (int)$user_id)->fetchColumn();

} else {
    // Admin Full Stats: 50% of total case profit ONLY IF result is 'Won'
    $total_case_profit = $db->query("SELECT SUM(profit) FROM cases WHERE result = 'Won'")->fetchColumn() ?: 0;
    $admin_share = $total_case_profit * 0.50;
    
    // Dues to others
    $lawyer_payouts = $db->query("SELECT SUM(profit * 0.30) FROM cases WHERE result = 'Won'")->fetchColumn() ?: 0;
    $employee_payouts = $db->query("SELECT SUM(profit * 0.20) FROM cases WHERE result = 'Won'")->fetchColumn() ?: 0;
    $salaries = $db->query("SELECT SUM(salary) FROM employees")->fetchColumn() ?: 0;
    $total_dues = $lawyer_payouts + $employee_payouts + $salaries;

    $cases_count = $db->query("SELECT COUNT(*) FROM cases")->fetchColumn();
    $won_count = $db->query("SELECT COUNT(*) FROM cases WHERE result = 'Won'")->fetchColumn();
    $lost_count = $db->query("SELECT COUNT(*) FROM cases WHERE result = 'Lost'")->fetchColumn();
    $win_rate = $cases_count > 0 ? round(($won_count / $cases_count) * 100, 1) : 0;
    
    $clients_count = $db->query("SELECT COUNT(*) FROM clients")->fetchColumn();
    $total_income = $db->query("SELECT SUM(amount) FROM finances WHERE type='Income'")->fetchColumn() ?: 0;

    // Recent data for admin
    $recent_clients = $db->query("SELECT * FROM clients ORDER BY id DESC LIMIT 5")->fetchAll();
    $recent_lawyers = $db->query("SELECT * FROM lawyers ORDER BY id DESC LIMIT 5")->fetchAll();
    $recent_employees = $db->query("SELECT * FROM employees ORDER BY id DESC LIMIT 5")->fetchAll();
}

// Chart Data (Admin Only)
$chart_data = ['labels' => [], 'income' => [], 'expense' => []];
if ($role === 'admin') {
    $stmt = $db->query("SELECT date, SUM(CASE WHEN type='Income' THEN amount ELSE 0 END) as inc, SUM(CASE WHEN type='Expense' THEN amount ELSE 0 END) as exp FROM finances WHERE date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY date ORDER BY date ASC");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $chart_data['labels'][] = $row['date'];
        $chart_data['income'][] = (float)$row['inc'];
        $chart_data['expense'][] = (float)$row['exp'];
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>رؤية شاملة - نظام إدارة المحاماة</title>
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
                <div class="nav-item"><a href="index.php" class="nav-link active"><i class="fa-solid fa-gauge"></i> رؤية شاملة</a></div>
                <div class="nav-item"><a href="cases.php" class="nav-link"><i class="fa-solid fa-briefcase"></i> القضايا</a></div>
                <div class="nav-item"><a href="hearings.php" class="nav-link"><i class="fa-solid fa-calendar-days"></i> الجلسات</a></div>
                <div class="nav-item"><a href="finances.php" class="nav-link"><i class="fa-solid fa-coins"></i> الأتعاب</a></div>
            <?php else: ?>
                <div class="nav-item"><a href="index.php" class="nav-link active"><i class="fa-solid fa-gauge"></i> رؤية شاملة</a></div>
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
            <div class="nav-item"><a href="profile.php" class="nav-link"><i class="fa-solid fa-user-circle"></i> الملف الشخصي</a></div>
            <div class="nav-item"><a href="logout.php" class="nav-link text-danger"><i class="fa-solid fa-right-from-bracket"></i> تسجيل الخروج</a></div>
        </div>
    </div>

    <div class="main-wrapper">
        <header class="top-header">
            <div class="d-flex align-items-center">
                <button class="sidebar-toggle" id="sidebarToggle"><i class="fa-solid fa-bars"></i></button>
                <h4 class="mb-0 fw-bold ms-2">مرحباً، <?= $_SESSION['full_name'] ?></h4>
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
            <!-- Stats Row -->
            <div class="row g-4 mb-4">
                <?php if($role === 'lawyer'): ?>
                    <div class="col-md-2" style="width: 20%;"><div class="stat-card shadow-sm border-0 border-start border-4 border-primary"><div><div class="text-muted small fw-bold">أرباحي (30%)</div><h3 class="fw-bold mb-0 text-xs"><?= number_format($my_share, 0) ?></h3></div><div class="stat-icon bg-primary-subtle text-primary"><i class="fa-solid fa-sack-dollar"></i></div></div></div>
                    <div class="col-md-2" style="width: 20%;"><div class="stat-card shadow-sm border-0 border-start border-4 border-info"><div><div class="text-muted small fw-bold">إجمالي القضايا</div><h3 class="fw-bold mb-0 text-xs"><?= $cases_count ?></h3></div><div class="stat-icon bg-info-subtle text-info"><i class="fa-solid fa-briefcase"></i></div></div></div>
                    <div class="col-md-2" style="width: 20%;"><div class="stat-card shadow-sm border-0 border-start border-4 border-success"><div><div class="text-muted small fw-bold">قضايا فائزة</div><h3 class="fw-bold mb-0 text-xs"><?= $won_count ?></h3></div><div class="stat-icon bg-success-subtle text-success"><i class="fa-solid fa-trophy"></i></div></div></div>
                    <div class="col-md-2" style="width: 20%;"><div class="stat-card shadow-sm border-0 border-start border-4 border-danger"><div><div class="text-muted small fw-bold">قضايا خاسرة</div><h3 class="fw-bold mb-0 text-xs"><?= $lost_count ?></h3></div><div class="stat-icon bg-danger-subtle text-danger"><i class="fa-solid fa-handshake-slash"></i></div></div></div>
                    <div class="col-md-2" style="width: 20%;"><div class="stat-card shadow-sm border-0 border-start border-4 border-warning"><div><div class="text-muted small fw-bold">نسبة النجاح</div><h3 class="fw-bold mb-0 text-xs"><?= $win_rate ?>%</h3></div><div class="stat-icon bg-warning-subtle text-warning"><i class="fa-solid fa-chart-line"></i></div></div></div>
                <?php elseif($role === 'employee'): ?>
                    <div class="col-md-2" style="width: 20%;"><div class="stat-card shadow-sm border-0 border-start border-4 border-primary"><div><div class="text-muted small fw-bold">إجمالي مستحقاتي</div><h3 class="fw-bold mb-0 text-xs"><?= number_format($my_total_income, 0) ?></h3></div><div class="stat-icon bg-primary-subtle text-primary"><i class="fa-solid fa-coins"></i></div></div></div>
                    <div class="col-md-2" style="width: 20%;"><div class="stat-card shadow-sm border-0 border-start border-4 border-dark"><div><div class="text-muted small fw-bold">راتبي الأساسي</div><h3 class="fw-bold mb-0 text-xs"><?= number_format($my_salary, 0) ?></h3></div><div class="stat-icon bg-dark-subtle text-dark"><i class="fa-solid fa-wallet"></i></div></div></div>
                    <div class="col-md-2" style="width: 20%;"><div class="stat-card shadow-sm border-0 border-start border-4 border-success"><div><div class="text-muted small fw-bold">أرباحي (20%)</div><h3 class="fw-bold mb-0 text-xs"><?= number_format($my_share_profit, 0) ?></h3></div><div class="stat-icon bg-success-subtle text-success"><i class="fa-solid fa-percent"></i></div></div></div>
                    <div class="col-md-2" style="width: 20%;"><div class="stat-card shadow-sm border-0 border-start border-4 border-info"><div><div class="text-muted small fw-bold">فوز</div><h3 class="fw-bold mb-0 text-xs"><?= $won_count ?></h3></div><div class="stat-icon bg-info-subtle text-info"><i class="fa-solid fa-file-circle-check"></i></div></div></div>
                    <div class="col-md-2" style="width: 20%;"><div class="stat-card shadow-sm border-0 border-start border-4 border-danger"><div><div class="text-muted small fw-bold">خسارة</div><h3 class="fw-bold mb-0 text-xs"><?= $lost_count ?></h3></div><div class="stat-icon bg-danger-subtle text-danger"><i class="fa-solid fa-file-circle-xmark"></i></div></div></div>
                <?php else: ?>
                    <div class="col-md-3">
                        <div class="stat-card border-start border-4 border-warning shadow-sm">
                            <div><div class="text-muted small fw-bold">أرباح المكتب (50%)</div><h3 class="fw-bold mb-0 text-warning"><?= number_format($admin_share, 0) ?> ج.م</h3></div>
                            <div class="stat-icon bg-warning-subtle text-warning"><i class="fa-solid fa-vault"></i></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card border-start border-4 border-danger shadow-sm">
                            <div><div class="text-muted small fw-bold">المستحقات للغير</div><h3 class="fw-bold mb-0 text-danger"><?= number_format($total_dues, 0) ?> ج.م</h3></div>
                            <div class="stat-icon bg-danger-subtle text-danger"><i class="fa-solid fa-money-bill-transfer"></i></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card border-start border-4 border-success shadow-sm">
                            <div><div class="text-muted small fw-bold">إجمالي القضايا</div><h3 class="fw-bold mb-0 text-success"><?= $cases_count ?></h3></div>
                            <div class="stat-icon bg-success-subtle text-success"><i class="fa-solid fa-briefcase"></i></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card border-start border-4 border-info shadow-sm">
                            <div><div class="text-muted small fw-bold">نسبة النجاح</div><h3 class="fw-bold mb-0 text-info"><?= $win_rate ?>%</h3></div>
                            <div class="stat-icon bg-info-subtle text-info"><i class="fa-solid fa-chart-line"></i></div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="stat-card border-start border-4 border-success bg-success-subtle border-opacity-25 shadow-sm">
                            <div><div class="text-muted small fw-bold">القضايا الفائزة</div><h4 class="fw-bold mb-0 text-success"><?= $won_count ?></h4></div>
                            <div class="stat-icon bg-white text-success shadow-sm"><i class="fa-solid fa-check-double"></i></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card border-start border-4 border-danger bg-danger-subtle border-opacity-25 shadow-sm">
                            <div><div class="text-muted small fw-bold">القضايا الخاسرة</div><h4 class="fw-bold mb-0 text-danger"><?= $lost_count ?></h4></div>
                            <div class="stat-icon bg-white text-danger shadow-sm"><i class="fa-solid fa-xmark"></i></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card border-start border-4 border-primary bg-primary-subtle border-opacity-25 shadow-sm">
                            <div><div class="text-muted small fw-bold">إجمالي الموكلين</div><h4 class="fw-bold mb-0 text-primary"><?= $clients_count ?></h4></div>
                            <div class="stat-icon bg-white text-primary shadow-sm"><i class="fa-solid fa-users"></i></div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recent Data -->
            <div class="row g-4">
                <?php if ($role !== 'admin' && !empty($case_profits_list)): ?>
                <div class="col-lg-12">
                    <div class="table-container shadow-sm border-0 mb-4">
                        <h5 class="fw-bold mb-3"><i class="fa-solid fa-coins text-warning me-2"></i> أرباحي التفصيلية لكل قضية</h5>
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead class="bg-light"><tr><th>اسم القضية</th><th>ربح القضية الإجمالي</th><th>نصيبي المستحق</th></tr></thead>
                                <tbody>
                                    <?php foreach ($case_profits_list as $cp): ?>
                                    <tr>
                                        <td class="fw-bold"><?= $cp['title'] ?></td>
                                        <td><?= number_format($cp['profit'], 2) ?> ج.م</td>
                                        <td class="text-success fw-bold"><?= number_format($cp['profit'] * ($role === 'lawyer' ? 0.30 : 0.20), 2) ?> ج.م</td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="col-lg-12">
                    <div class="table-container shadow-sm border-0">
                        <h5 class="fw-bold mb-4"><i class="fa-solid fa-briefcase text-primary me-2"></i> القضايا</h5>
                        <div class="table-responsive">
                            <table class="table">
                                <thead><tr><th>القضية</th><th>الموكل</th><th>المحامي</th><th>النتيجة</th><th>الإجراءات</th></tr></thead>
                                <tbody>
                                    <?php
                                    $recent_query = "SELECT cases.*, clients.name as client, lawyers.name as lawyer FROM cases LEFT JOIN clients ON cases.client_id = clients.id LEFT JOIN lawyers ON cases.lawyer_id = lawyers.id";
                                    if ($role === 'lawyer') $recent_query .= " WHERE cases.lawyer_id = " . (int)$my_lawyer_id;
                                    $recent_query .= " ORDER BY cases.id DESC LIMIT 5";
                                    foreach ($db->query($recent_query)->fetchAll() as $r): ?>
                                    <tr>
                                        <td class="fw-bold"><?= $r['title'] ?></td>
                                        <td><?= $r['client'] ?></td>
                                        <td><span class="badge bg-light text-dark"><?= $r['lawyer'] ?? 'لم يحدد' ?></span></td>
                                        <td><span class="badge bg-<?= ($r['result']=='Won')?'success':(($r['result']=='Lost')?'danger':'secondary') ?>-subtle text-<?= ($r['result']=='Won')?'success':(($r['result']=='Lost')?'danger':'secondary') ?>"><?= ($r['result']=='Won')?'فوز':(($r['result']=='Lost')?'خسارة':'قيد النظر') ?></span></td>
                                        <td><a href="case_details.php?id=<?= $r['id'] ?>" class="btn btn-light btn-sm"><i class="fa-solid fa-eye"></i></a></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <?php if ($role === 'admin'): ?>
                <div class="col-lg-6">
                    <div class="table-container shadow-sm border-0 h-100">
                        <h5 class="fw-bold mb-4 text-success"><i class="fa-solid fa-users me-2"></i> الموكلين</h5>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm">
                                <thead class="table-light"><tr><th>الاسم</th><th>الهاتف</th></tr></thead>
                                <tbody>
                                    <?php foreach ($recent_clients as $rc): ?>
                                    <tr><td class="fw-bold"><?= $rc['name'] ?></td><td><?= $rc['phone'] ?></td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="table-container shadow-sm border-0 h-100">
                        <h5 class="fw-bold mb-4 text-info"><i class="fa-solid fa-user-tie me-2"></i> المحامين</h5>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm">
                                <thead class="table-light"><tr><th>الاسم</th><th>التخصص</th></tr></thead>
                                <tbody>
                                    <?php foreach ($recent_lawyers as $rl): ?>
                                    <tr><td class="fw-bold"><?= $rl['name'] ?></td><td><?= $rl['specialization'] ?></td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-lg-12">
                    <div class="table-container shadow-sm border-0">
                        <h5 class="fw-bold mb-4 text-secondary"><i class="fa-solid fa-users-gear me-2"></i> الموظفين</h5>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm">
                                <thead class="table-light"><tr><th>الاسم</th><th>المسمى الوظيفي</th><th>الراتب</th></tr></thead>
                                <tbody>
                                    <?php foreach ($recent_employees as $re): ?>
                                    <tr><td class="fw-bold"><?= $re['name'] ?></td><td><?= $re['position'] ?></td><td class="text-success fw-bold"><?= number_format($re['salary'], 0) ?> ج.م</td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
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