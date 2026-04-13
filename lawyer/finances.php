<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// If lawyer, restrict access to their own fees
$my_lawyer_id = null;
if ($role === 'lawyer') {
    $stmt = $db->prepare("SELECT id FROM lawyers WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $my_lawyer_id = $stmt->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_finance'])) {
    if ($role === 'lawyer') die("غير مسموح للمحامي بإضافة عمليات مالية.");
    $stmt = $db->prepare("INSERT INTO finances (amount, type, description, client_id, case_id, date) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $_POST['amount'], 
        $_POST['type'], 
        $_POST['description'], 
        $_POST['client_id'] ?: null, 
        $_POST['case_id'] ?: null, 
        $_POST['date'] ?: date('Y-m-d')
    ]);
    header("Location: finances.php");
    exit();
}

if (isset($_GET['delete']) && $role === 'admin') {
    $stmt = $db->prepare("DELETE FROM finances WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header("Location: finances.php");
    exit();
}

// Fetch finances based on role
if ($role === 'lawyer') {
    // 1. Get financial transactions related to their cases
    $stmt = $db->prepare("SELECT f.*, c.title as case_title FROM finances f LEFT JOIN cases c ON f.case_id = c.id WHERE f.case_id IN (SELECT id FROM cases WHERE lawyer_id = ?) ORDER BY f.date DESC");
    $stmt->execute([$my_lawyer_id]);
    $finances = $stmt->fetchAll();

    // 2. Get profit share from their cases (30%) ONLY IF result is 'Won'
    $stmt = $db->prepare("SELECT id, title, profit FROM cases WHERE lawyer_id = ? AND profit > 0 AND result = 'Won'");
    $stmt->execute([$my_lawyer_id]);
    $case_profits = $stmt->fetchAll();
    
    $total_profit_share = 0;
    $total_cases_profit = 0;
    foreach($case_profits as $cp) {
        $total_profit_share += ($cp['profit'] * 0.30);
        $total_cases_profit += $cp['profit'];
    }
} else {
    $finances = $db->query("SELECT f.*, c.title as case_title FROM finances f LEFT JOIN cases c ON f.case_id = c.id ORDER BY f.date DESC, f.id DESC")->fetchAll();
}

$clients = $db->query("SELECT id, name FROM clients ORDER BY name ASC")->fetchAll();
$cases = $db->query("SELECT id, title FROM cases ORDER BY title ASC")->fetchAll();

if ($role === 'lawyer') {
    $total_income = $db->query("SELECT SUM(amount) FROM finances WHERE type='Income' AND case_id IN (SELECT id FROM cases WHERE lawyer_id = $my_lawyer_id)")->fetchColumn() ?: 0;
    $total_expense = 0;
} else {
    $total_income = $db->query("SELECT SUM(amount) FROM finances WHERE type='Income'")->fetchColumn() ?: 0;
    $total_expense = $db->query("SELECT SUM(amount) FROM finances WHERE type='Expense'")->fetchColumn() ?: 0;
    
    if ($role === 'admin') {
        // 1. Profit for each case (Won cases only)
        $all_case_profits = $db->query("SELECT c.*, l.name as lawyer_name, u.full_name as manager_name 
                                        FROM cases c 
                                        LEFT JOIN lawyers l ON c.lawyer_id = l.id 
                                        LEFT JOIN users u ON c.manager_id = u.id 
                                        WHERE c.result = 'Won' AND c.profit > 0 
                                        ORDER BY c.id DESC")->fetchAll();

        // 2. Lawyer Dues (30% share)
        $lawyer_dues_list = $db->query("SELECT l.name, SUM(c.profit * 0.30) as total_share 
                                        FROM lawyers l 
                                        JOIN cases c ON l.id = c.lawyer_id 
                                        WHERE c.result = 'Won' 
                                        GROUP BY l.id")->fetchAll();

        // 3. Employee Dues (Salary + 20% share)
        $employee_dues_list = $db->query("SELECT u.full_name as name, e.salary, SUM(IFNULL(c.profit * 0.20, 0)) as total_share 
                                          FROM users u 
                                          JOIN employees e ON u.id = e.user_id 
                                          LEFT JOIN cases c ON u.id = c.manager_id AND c.result = 'Won'
                                          GROUP BY u.id")->fetchAll();

        // Totals
        $total_case_profit = $db->query("SELECT SUM(profit) FROM cases WHERE result = 'Won'")->fetchColumn() ?: 0;
        $admin_case_share = $total_case_profit * 0.50;
        $total_lawyer_shares = $total_case_profit * 0.30;
        $total_employee_shares = $total_case_profit * 0.20;
        $total_salaries = $db->query("SELECT SUM(salary) FROM employees")->fetchColumn() ?: 0;
        $total_dues = $total_lawyer_shares + $total_employee_shares + $total_salaries;
        $net_admin_profit = $admin_case_share - $total_salaries; // Simplifying as per request
    } elseif ($role === 'employee') {
        // Employee share breakdown
        $stmt = $db->prepare("SELECT id, title, profit FROM cases WHERE manager_id = ? AND profit > 0 AND result = 'Won'");
        $stmt->execute([$user_id]);
        $employee_case_profits = $stmt->fetchAll();
        
        $my_total_profit_share = 0;
        foreach($employee_case_profits as $ecp) {
            $my_total_profit_share += ($ecp['profit'] * 0.20);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الأتعاب المالية - نظام إدارة المحاماة</title>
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
                <div class="nav-item"><a href="finances.php" class="nav-link active"><i class="fa-solid fa-coins"></i> الأتعاب</a></div>
            <?php else: ?>
                <div class="nav-item"><a href="index.php" class="nav-link"><i class="fa-solid fa-gauge"></i> رؤية شاملة</a></div>
                <div class="nav-item"><a href="clients.php" class="nav-link"><i class="fa-solid fa-users"></i> الموكلين</a></div>
                <div class="nav-item"><a href="lawyers.php" class="nav-link"><i class="fa-solid fa-user-tie"></i> المحامين</a></div>
                <div class="nav-item"><a href="cases.php" class="nav-link"><i class="fa-solid fa-briefcase"></i> القضايا</a></div>
                <div class="nav-item"><a href="hearings.php" class="nav-link"><i class="fa-solid fa-calendar-days"></i> الجلسات</a></div>
                <?php if ($role === 'admin'): ?>
                    <div class="nav-item"><a href="employees.php" class="nav-link"><i class="fa-solid fa-users-gear"></i> الموظفين</a></div>
                    <div class="nav-item"><a href="finances.php" class="nav-link active"><i class="fa-solid fa-coins"></i> الشئون المالية</a></div>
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
                <h4 class="mb-0 fw-bold ms-2"><?= ($role === 'lawyer') ? 'سجل أتعابي المالية' : 'الشئون المالية للمكتب' ?></h4>
            </div>
            <div class="d-flex align-items-center">
                <?php if ($role === 'employee'): ?>
                <button class="btn btn-primary btn-sm rounded-pill px-4 me-3" data-bs-toggle="modal" data-bs-target="#addFinanceModal"><i class="fa-solid fa-plus me-1"></i> إضافة عملية</button>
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
            <div class="row g-4 mb-4">
                <?php if($role === 'lawyer'): ?>
                <div class="col-md-6">
                    <div class="stat-card border-bottom border-4 border-primary shadow-sm">
                        <div><div class="text-muted small fw-bold mb-1">صافي أرباحي (30%)</div><h3 class="fw-bold mb-0 text-primary"><?= number_format($total_profit_share, 2) ?> ج.م</h3></div>
                        <div class="stat-icon bg-primary-subtle text-primary"><i class="fa-solid fa-coins"></i></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="stat-card border-bottom border-4 border-success shadow-sm">
                        <div><div class="text-muted small fw-bold mb-1">إجمالي الأرباح</div><h3 class="fw-bold mb-0 text-success"><?= number_format($total_cases_profit, 2) ?> ج.م</h3></div>
                        <div class="stat-icon bg-success-subtle text-success"><i class="fa-solid fa-sack-dollar"></i></div>
                    </div>
                </div>
                <?php elseif ($role === 'admin'): ?>
                <!-- Admin Financial Summary -->
                <div class="col-md-4">
                    <div class="stat-card border-bottom border-4 border-warning shadow-sm">
                        <div><div class="text-muted small fw-bold mb-1">إجمالي حصة المكتب (50%)</div><h3 class="fw-bold mb-0 text-warning"><?= number_format($admin_case_share, 2) ?></h3></div>
                        <div class="stat-icon bg-warning-subtle text-warning"><i class="fa-solid fa-vault"></i></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card border-bottom border-4 border-danger shadow-sm">
                        <div><div class="text-muted small fw-bold mb-1">إجمالي المرتبات والمستحقات</div><h3 class="fw-bold mb-0 text-danger"><?= number_format($total_dues, 2) ?></h3></div>
                        <div class="stat-icon bg-danger-subtle text-danger"><i class="fa-solid fa-hand-holding-dollar"></i></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card border-bottom border-4 border-success shadow-sm">
                        <div><div class="text-muted small fw-bold mb-1">صافي ربح المدير</div><h3 class="fw-bold mb-0 text-success"><?= number_format($net_admin_profit, 2) ?></h3></div>
                        <div class="stat-icon bg-success-subtle text-success"><i class="fa-solid fa-scale-balanced"></i></div>
                    </div>
                </div>
                <?php else: ?>
                <!-- Employee Basic View -->
                <div class="col-md-6">
                    <div class="stat-card border-bottom border-4 border-success shadow-sm">
                        <div><div class="text-muted small fw-bold mb-1">إجمالي أرباحي من القضايا (20%)</div><h3 class="fw-bold mb-0 text-success"><?= number_format($my_total_profit_share, 2) ?> ج.م</h3></div>
                        <div class="stat-icon bg-success-subtle text-success"><i class="fa-solid fa-percent"></i></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="stat-card border-bottom border-4 border-primary shadow-sm">
                        <div><div class="text-muted small fw-bold mb-1">إجمالي الإيرادات العامة</div><h3 class="fw-bold mb-0 text-primary"><?= number_format($total_income, 2) ?> ج.م</h3></div>
                        <div class="stat-icon bg-primary-subtle text-primary"><i class="fa-solid fa-scale-balanced"></i></div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <?php if ($role === 'admin'): ?>
            <!-- Admin Detailed Tables -->
            <div class="row g-4">
                <div class="col-12">
                    <div class="table-container shadow-sm border-0 mb-4">
                        <h5 class="fw-bold mb-3 text-warning"><i class="fa-solid fa-scale-balanced me-2"></i> أرباح القضايا</h5>
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead class="table-light"><tr><th>اسم القضية</th><th>المحامي</th><th>الموظف</th><th>الربح الكلي</th><th>حصة المدير(50%)</th><th>حصة المحامي(30%)</th><th>حصة الموظف(20%)</th></tr></thead>
                                <tbody>
                                    <?php foreach ($all_case_profits as $ac): ?>
                                    <tr>
                                        <td class="fw-bold"><?= $ac['title'] ?></td>
                                        <td><?= $ac['lawyer_name'] ?></td>
                                        <td><?= $ac['manager_name'] ?></td>
                                        <td class="fw-bold"><?= number_format($ac['profit'], 2) ?></td>
                                        <td class="text-success fw-bold"><?= number_format($ac['profit'] * 0.50, 2) ?></td>
                                        <td class="text-primary fw-bold"><?= number_format($ac['profit'] * 0.30, 2) ?></td>
                                        <td class="text-info fw-bold"><?= number_format($ac['profit'] * 0.20, 2) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="table-container shadow-sm border-0 mb-4 h-100">
                        <h5 class="fw-bold mb-3 text-primary"><i class="fa-solid fa-user-tie me-2"></i> مستحقات المحامين (30%)</h5>
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead class="table-light"><tr><th>المحامي</th><th>إجمالي المستحقات</th></tr></thead>
                                <tbody>
                                    <?php foreach ($lawyer_dues_list as $ld): ?>
                                    <tr><td class="fw-bold"><?= $ld['name'] ?></td><td class="text-primary fw-bold"><?= number_format($ld['total_share'], 2) ?> ج.م</td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="table-container shadow-sm border-0 mb-4 h-100">
                        <h5 class="fw-bold mb-3 text-secondary"><i class="fa-solid fa-users-gear me-2"></i> مستحقات الموظفين (الراتب + 20%)</h5>
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead class="table-light"><tr><th>الموظف</th><th>الراتب</th><th>الأرباح (20%)</th><th>الإجمالي</th></tr></thead>
                                <tbody>
                                    <?php foreach ($employee_dues_list as $ed): ?>
                                    <tr>
                                        <td class="fw-bold"><?= $ed['name'] ?></td>
                                        <td><?= number_format($ed['salary'], 2) ?></td>
                                        <td><?= number_format($ed['total_share'], 2) ?></td>
                                        <td class="text-info fw-bold"><?= number_format($ed['salary'] + $ed['total_share'], 2) ?> ج.م</td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <?php else: ?>
                <?php if($role === 'lawyer' && !empty($case_profits)): ?>
                <div class="table-container shadow-sm border-0 mb-4">
                    <h5 class="fw-bold mb-3"><i class="fa-solid fa-coins text-warning me-2"></i> تفاصيل أرباحي لكل قضية (30%)</h5>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead class="bg-light"><tr><th>اسم القضية</th><th>إجمالي ربح القضية</th><th>نصيبي المستحق</th></tr></thead>
                            <tbody>
                                <?php foreach ($case_profits as $cp): ?>
                                <tr>
                                    <td class="fw-bold"><?= $cp['title'] ?></td>
                                    <td><?= number_format($cp['profit'], 2) ?> ج.م</td>
                                    <td class="text-primary fw-bold"><?= number_format($cp['profit'] * 0.30, 2) ?> ج.م</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if($role === 'employee' && !empty($employee_case_profits)): ?>
                <div class="table-container shadow-sm border-0 mb-4">
                    <h5 class="fw-bold mb-3 text-info"><i class="fa-solid fa-percent me-2"></i> تفاصيل أرباحي من القضايا (20%)</h5>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead class="bg-light"><tr><th>اسم القضية</th><th>ربح القضية الإجمالي</th><th>نصيبي (20%)</th></tr></thead>
                            <tbody>
                                <?php foreach ($employee_case_profits as $ecp): ?>
                                <tr>
                                    <td class="fw-bold"><?= $ecp['title'] ?></td>
                                    <td><?= number_format($ecp['profit'], 2) ?> ج.م</td>
                                    <td class="text-info fw-bold"><?= number_format($ecp['profit'] * 0.20, 2) ?> ج.م</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

                <?php if($role !== 'lawyer'): ?>
                <div class="table-container shadow-sm border-0">
                    <h5 class="fw-bold mb-3"><i class="fa-solid fa-list-ul text-primary me-2"></i> <?= ($role === 'lawyer') ? 'سجل العمليات المالية على قضاياي' : 'سجل العمليات المالية العامة' ?></h5>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead><tr><th>التاريخ</th><th>البيان / القضية</th><th>النوع</th><th>المبلغ</th></tr></thead>
                            <tbody>
                                <?php foreach ($finances as $f): ?>
                                <tr>
                                    <td><?= $f['date'] ?></td>
                                    <td class="fw-bold"><?= $f['description'] ?> <small class="text-muted d-block"><?= $f['case_title'] ? '('.$f['case_title'].')' : '' ?></small></td>
                                    <td><span class="badge badge-pill bg-<?= $f['type'] == 'Income' ? 'success' : 'danger' ?>-subtle text-<?= $f['type'] == 'Income' ? 'success' : 'danger' ?>"><?= $f['type'] == 'Income' ? 'إيراد' : 'مصروف' ?></span></td>
                                    <td class="fw-bold text-<?= $f['type'] == 'Income' ? 'success' : 'danger' ?>"><?= ($f['type'] == 'Income' ? '+' : '-') . number_format($f['amount'], 2) ?> ج.م</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($role !== 'lawyer'): ?>
    <!-- Modal -->
    <div class="modal fade" id="addFinanceModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0 pb-0"><h5 class="fw-bold">تسجيل عملية مالية</h5><button type="button" class="btn-close ms-0 me-auto" data-bs-dismiss="modal"></button></div>
                <form action="finances.php" method="POST">
                    <div class="modal-body p-4">
                        <input type="number" step="0.01" name="amount" class="form-control mb-3" placeholder="المبلغ" required>
                        <select name="type" class="form-select mb-3" required><option value="Income">إيراد (أتعاب)</option><option value="Expense">مصروف (مكتب)</option></select>
                        <input type="text" name="description" class="form-control mb-3" placeholder="البيان" required>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <select name="client_id" class="form-select">
                                    <option value="">-- الموكل --</option>
                                    <?php foreach ($clients as $cl): ?><option value="<?= $cl['id'] ?>"><?= $cl['name'] ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6">
                                <select name="case_id" class="form-select">
                                    <option value="">-- القضية --</option>
                                    <?php foreach ($cases as $ca): ?><option value="<?= $ca['id'] ?>"><?= $ca['title'] ?></option><?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <input type="date" name="date" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="modal-footer border-0"><button type="submit" name="add_finance" class="btn btn-primary w-100 py-2 shadow">تسجيل العملية</button></div>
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