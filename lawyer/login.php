<?php
session_start();
require_once 'db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        if ($user['status'] == 1) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            
            // Redirect based on role
            if ($user['role'] === 'lawyer') {
                header("Location: cases.php");
            } else {
                header("Location: index.php");
            }
            exit();
        } else {
            $error = "هذا الحساب معطل حالياً من قبل الإدارة.";
        }
    } else {
        $error = "اسم المستخدم أو كلمة المرور غير صحيحة.";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - نظام إدارة المحاماة</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-wrapper">

    <div class="auth-card shadow-lg p-5">
        <div class="text-center mb-5">
            <h2 class="fw-bold"><i class="fa-solid fa-scale-balanced text-primary me-2"></i> مكتب المحاماة</h2>
            <p class="text-muted">نظام الإدارة المتكامل للقضايا والعملاء</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2 small mb-4 border-0 shadow-sm"><i class="fa-solid fa-circle-exclamation me-2"></i> <?= $error ?></div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="mb-4">
                <label class="form-label text-muted small fw-bold">اسم المستخدم</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-0"><i class="fa-solid fa-user text-primary"></i></span>
                    <input type="text" name="username" class="form-control bg-light border-0 py-3" placeholder="أدخل اسم المستخدم" required>
                </div>
            </div>
            <div class="mb-5">
                <label class="form-label text-muted small fw-bold">كلمة المرور</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-0"><i class="fa-solid fa-lock text-primary"></i></span>
                    <input type="password" name="password" id="password" class="form-control bg-light border-0 py-3" placeholder="أدخل كلمة المرور" required>
                    <button class="btn btn-light border-0 py-3" type="button" id="togglePassword">
                        <i class="fa-solid fa-eye text-muted"></i>
                    </button>
                </div>
            </div>
            <button type="submit" name="login" class="btn btn-primary w-100 py-3 shadow-lg fw-bold rounded-pill">
                <i class="fa-solid fa-right-to-bracket me-2"></i> دخول للنظام
            </button>
        </form>

        <script>
            const togglePassword = document.querySelector('#togglePassword');
            const password = document.querySelector('#password');

            togglePassword.addEventListener('click', function (e) {
                // toggle the type attribute
                const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                password.setAttribute('type', type);
                // toggle the eye slash icon
                this.querySelector('i').classList.toggle('fa-eye');
                this.querySelector('i').classList.toggle('fa-eye-slash');
            });
        </script>

        <div class="mt-5 text-center pt-4 border-top border-light">
            <p class="text-xs text-muted mb-0">نظام محمي ببيانات الإدارة فقط</p>
            <p class="text-xs text-primary fw-bold mt-1">تواصل مع المدير للحصول على بيانات حسابك</p>
        </div>
    </div>

</body>
</html>