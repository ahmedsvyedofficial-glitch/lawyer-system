<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) exit('Unauthorized');

$role = $_SESSION['role'];

// Stats
$clients_count = $db->query("SELECT COUNT(*) FROM clients")->fetchColumn();
$cases_count = $db->query("SELECT COUNT(*) FROM cases")->fetchColumn();

$employees_count = 0;
$total_income = 0;
$total_expense = 0;
$chart_data = ['labels' => [], 'income' => [], 'expense' => []];

if ($role === 'admin') {
    $employees_count = $db->query("SELECT COUNT(*) FROM employees")->fetchColumn();
    $total_income = $db->query("SELECT SUM(amount) FROM finances WHERE type='Income'")->fetchColumn() ?: 0;
    $total_expense = $db->query("SELECT SUM(amount) FROM finances WHERE type='Expense'")->fetchColumn() ?: 0;

    $stmt = $db->query("SELECT date, 
                        SUM(CASE WHEN type='Income' THEN amount ELSE 0 END) as inc,
                        SUM(CASE WHEN type='Expense' THEN amount ELSE 0 END) as exp
                        FROM finances 
                        WHERE date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                        GROUP BY date ORDER BY date ASC");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $chart_data['labels'][] = $row['date'];
        $chart_data['income'][] = (float)$row['inc'];
        $chart_data['expense'][] = (float)$row['exp'];
    }
}
?>

<!-- Stats Grid -->
<div class="row g-4 mb-5">
    <div class="col-md-3">
        <div class="stat-card">
            <div>
                <div class="text-muted small fw-bold mb-1">الموكلين</div>
                <h3 class="fw-bold mb-0"><?= $clients_count ?></h3>
            </div>
            <div class="stat-icon bg-primary-subtle text-primary"><i class="fa-solid fa-users"></i></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div>
                <div class="text-muted small fw-bold mb-1">القضايا</div>
                <h3 class="fw-bold mb-0"><?= $cases_count ?></h3>
            </div>
            <div class="stat-icon bg-success-subtle text-success"><i class="fa-solid fa-briefcase"></i></div>
        </div>
    </div>
    <?php if ($role === 'admin'): ?>
    <div class="col-md-3">
        <div class="stat-card">
            <div>
                <div class="text-muted small fw-bold mb-1">الموظفين</div>
                <h3 class="fw-bold mb-0"><?= $employees_count ?></h3>
            </div>
            <div class="stat-icon bg-info-subtle text-info"><i class="fa-solid fa-user-tie"></i></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card border-bottom border-4 border-warning">
            <div>
                <div class="text-muted small fw-bold mb-1">الرصيد</div>
                <h3 class="fw-bold mb-0"><?= number_format($total_income - $total_expense, 0) ?> ج.م</h3>
            </div>
            <div class="stat-icon bg-warning-subtle text-warning"><i class="fa-solid fa-wallet"></i></div>
        </div>
    </div>
    <?php endif; ?>
</div>

<div class="row g-4">
    <div class="col-lg-<?= ($role === 'admin') ? '8' : '12' ?>">
        <div class="table-container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold mb-0">آخر القضايا المضافة</h5>
                <input type="text" class="form-control form-control-sm w-auto table-search" placeholder="بحث سريع...">
            </div>
            <table class="table">
                <thead>
                    <tr><th>القضية</th><th>الموكل</th><th>المحكمة</th><th>الحالة</th></tr>
                </thead>
                <tbody>
                    <?php
                    $recent = $db->query("SELECT cases.*, clients.name as client FROM cases JOIN clients ON cases.client_id = clients.id ORDER BY cases.id DESC LIMIT 5")->fetchAll();
                    foreach ($recent as $r): ?>
                    <tr>
                        <td class="fw-bold"><?= $r['title'] ?></td>
                        <td><?= $r['client'] ?></td>
                        <td><?= $r['court'] ?></td>
                        <td><span class="badge badge-pill bg-primary-subtle text-primary"><?= $r['status'] ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($role === 'admin'): ?>
    <div class="col-lg-4">
        <div class="table-container">
            <h5 class="fw-bold mb-4 text-center">النشاط المالي</h5>
            <div style="height: 250px;">
                <canvas id="financeChart" 
                    data-labels='<?= json_encode($chart_data['labels']) ?>'
                    data-income='<?= json_encode($chart_data['income']) ?>'
                    data-expense='<?= json_encode($chart_data['expense']) ?>'></canvas>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>