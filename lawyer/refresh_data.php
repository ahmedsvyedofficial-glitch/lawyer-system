<?php
require_once 'db.php';

echo "Cleaning up existing data...\n";

try {
    // Disable foreign key checks to truncate/delete easily
    $db->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    $db->exec("TRUNCATE TABLE case_hearings");
    $db->exec("TRUNCATE TABLE finances");
    $db->exec("TRUNCATE TABLE cases");
    $db->exec("TRUNCATE TABLE employees");
    $db->exec("TRUNCATE TABLE lawyers");
    $db->exec("TRUNCATE TABLE clients");
    
    // Delete all users except admin
    $db->exec("DELETE FROM users WHERE role != 'admin'");
    
    $db->exec("SET FOREIGN_KEY_CHECKS = 1");
    echo "Database cleared successfully.\n";
} catch (Exception $e) {
    echo "Error cleaning database: " . $e->getMessage() . "\n";
    exit(1);
}

echo "Generating fresh dummy data...\n";

$arabic_first_names = ['أحمد', 'محمد', 'علي', 'محمود', 'مصطفى', 'ياسين', 'عمر', 'إبراهيم', 'زيد', 'ليلى', 'نورا', 'سارة', 'مريم', 'هند', 'خالد', 'فهد', 'سعود', 'يوسف'];
$arabic_last_names = ['العربي', 'المصري', 'الفاسي', 'المنصوري', 'الحداد', 'النجار', 'سالم', 'عبيد', 'شاهين', 'زيدان', 'القحطاني', 'العتيبي', 'الشمري'];

function getRandomName($first, $last) {
    return $first[array_rand($first)] . ' ' . $last[array_rand($last)];
}

// 1. Generate 10 Clients
$client_ids = [];
for ($i = 1; $i <= 10; $i++) {
    $name = getRandomName($arabic_first_names, $arabic_last_names);
    $phone = '010' . rand(10000000, 99999999);
    $email = "client$i@lawfirm.com";
    $address = "شارع " . rand(1, 100) . "، الحي " . rand(1, 5);
    
    $stmt = $db->prepare("INSERT INTO clients (name, phone, email, address) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $phone, $email, $address]);
    $client_ids[] = $db->lastInsertId();
}
echo "10 Clients created.\n";

// 2. Generate 10 Lawyers
$lawyer_ids = [];
for ($i = 1; $i <= 10; $i++) {
    $username = "lawyer" . rand(100, 999);
    $password = "lawyer123";
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $full_name = getRandomName($arabic_first_names, $arabic_last_names);
    
    $stmt = $db->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, 'lawyer')");
    $stmt->execute([$username, $hashed_password, $full_name]);
    $user_id = $db->lastInsertId();
    
    $spec = ['جنائي', 'مدني', 'أسرة', 'تجاري', 'عمالي', 'إداري'][rand(0, 5)];
    $phone = '011' . rand(10000000, 99999999);
    $license = "L-" . rand(10000, 99999);
    
    $stmt = $db->prepare("INSERT INTO lawyers (user_id, name, specialization, phone, license_number) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $full_name, $spec, $phone, $license]);
    $lawyer_ids[] = $db->lastInsertId();
    echo "Lawyer: $username | Pass: $password\n";
}

// 3. Generate 10 Employees
$employee_user_ids = [];
for ($i = 1; $i <= 10; $i++) {
    $username = "emp" . rand(100, 999);
    $password = "emp123";
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $full_name = getRandomName($arabic_first_names, $arabic_last_names);
    
    $stmt = $db->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, 'employee')");
    $stmt->execute([$username, $hashed_password, $full_name]);
    $user_id = $db->lastInsertId();
    $employee_user_ids[] = $user_id;
    
    $pos = ['سكرتير', 'مساعد إداري', 'محاسب', 'منسق قضايا', 'مدير مكتب'][rand(0, 4)];
    $phone = '012' . rand(10000000, 99999999);
    $salary = rand(4000, 12000);
    
    $stmt = $db->prepare("INSERT INTO employees (user_id, name, position, phone, salary) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $full_name, $pos, $phone, $salary]);
    echo "Employee: $username | Pass: $password\n";
}

// 4. Generate 10 Cases
$case_ids = [];
$case_types = ['تعويض أضرار', 'فسخ عقد إيجار', 'قتل خطأ', 'شيك بدون رصيد', 'نفقة زوجية', 'فصل تعسفي', 'تزوير أوراق'];
for ($i = 1; $i <= 10; $i++) {
    $title = $case_types[array_rand($case_types)] . " - ملف " . rand(100, 999);
    $desc = "موضوع الدعوى يتعلق بـ " . $title . " والمستندات المرفقة توضح كافة التفاصيل القانونية.";
    $client_id = $client_ids[array_rand($client_ids)];
    $lawyer_id = $lawyer_ids[array_rand($lawyer_ids)];
    $manager_id = $employee_user_ids[array_rand($employee_user_ids)];
    $profit = rand(10000, 100000);
    $status = ['Open', 'In Progress', 'Closed'][rand(0, 2)];
    $result = 'Pending';
    if ($status == 'Closed') {
        $result = ['Won', 'Lost'][rand(0, 1)];
    }
    $court = "محكمة " . ['الاستئناف بالدقي', 'النقض بالقاهرة', 'شمال الجيزة', 'حلوان لشئون الأسرة'][rand(0, 3)];
    
    $stmt = $db->prepare("INSERT INTO cases (title, description, client_id, lawyer_id, manager_id, profit, status, result, court) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$title, $desc, $client_id, $lawyer_id, $manager_id, $profit, $status, $result, $court]);
    $case_ids[] = $db->lastInsertId();
}
echo "10 Cases created.\n";

// 5. Generate 10 Hearings
foreach ($case_ids as $case_id) {
    $date = date('Y-m-d', strtotime('+' . rand(1, 45) . ' days'));
    $summary = "تم فتح باب المرافعة وتقديم تقرير الخبير المنتدب في الدعوى.";
    $decision = "حجز الدعوى للحكم في جلسة قادمة.";
    $next_date = date('Y-m-d', strtotime($date . ' +' . rand(20, 60) . ' days'));
    
    $stmt = $db->prepare("INSERT INTO case_hearings (case_id, hearing_date, hearing_summary, decision, next_hearing_date) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$case_id, $date, $summary, $decision, $next_date]);
}
echo "10 Hearings created.\n";

echo "Done. All data refreshed successfully.\n";
