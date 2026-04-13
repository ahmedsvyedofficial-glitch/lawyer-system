<?php
$host = 'localhost';
$dbname = 'law_firm_db';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
    
    $db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Users
    $db->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(100),
        role ENUM('admin', 'employee', 'lawyer') DEFAULT 'employee',
        status TINYINT DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");

    // 2. Clients
    $db->exec("CREATE TABLE IF NOT EXISTS clients (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        phone VARCHAR(20),
        email VARCHAR(100),
        address TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");

    // 3. Lawyers
    $db->exec("CREATE TABLE IF NOT EXISTS lawyers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        name VARCHAR(255) NOT NULL,
        specialization VARCHAR(100),
        phone VARCHAR(20),
        license_number VARCHAR(50),
        status TINYINT DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB;");

    // Fix schema if user_id is missing in lawyers
    try { $db->exec("ALTER TABLE lawyers ADD COLUMN user_id INT NULL, ADD FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;"); } catch (Exception $e) {}

    // 4. Employees
    $db->exec("CREATE TABLE IF NOT EXISTS employees (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        name VARCHAR(255) NOT NULL,
        position VARCHAR(100),
        phone VARCHAR(20),
        salary DECIMAL(10,2),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB;");

    // Fix schema if user_id is missing in employees
    try { $db->exec("ALTER TABLE employees ADD COLUMN user_id INT NULL, ADD FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;"); } catch (Exception $e) {}

    // 5. Cases
    $db->exec("CREATE TABLE IF NOT EXISTS cases (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        client_id INT,
        lawyer_id INT,
        manager_id INT NULL,
        profit DECIMAL(10,2) DEFAULT 0.00,
        status VARCHAR(50) DEFAULT 'Open',
        result ENUM('Pending', 'Won', 'Lost') DEFAULT 'Pending',
        court VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL,
        FOREIGN KEY (lawyer_id) REFERENCES lawyers(id) ON DELETE SET NULL,
        FOREIGN KEY (manager_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB;");

    // Ensure result column exists if table was created before
    try { $db->exec("ALTER TABLE cases ADD COLUMN result ENUM('Pending', 'Won', 'Lost') DEFAULT 'Pending';"); } catch (Exception $e) {}
    try { $db->exec("ALTER TABLE cases ADD COLUMN manager_id INT NULL, ADD FOREIGN KEY (manager_id) REFERENCES users(id) ON DELETE SET NULL;"); } catch (Exception $e) {}
    try { $db->exec("ALTER TABLE cases ADD COLUMN profit DECIMAL(10,2) DEFAULT 0.00;"); } catch (Exception $e) {}

    // 6. Finances
    $db->exec("CREATE TABLE IF NOT EXISTS finances (
        id INT AUTO_INCREMENT PRIMARY KEY,
        case_id INT NULL,
        client_id INT NULL,
        amount DECIMAL(10,2) NOT NULL,
        type ENUM('Income', 'Expense'),
        description TEXT,
        date DATE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (case_id) REFERENCES cases(id) ON DELETE SET NULL,
        FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL
    ) ENGINE=InnoDB;");

    // 7. Case Hearings
    $db->exec("CREATE TABLE IF NOT EXISTS case_hearings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        case_id INT NOT NULL,
        hearing_date DATE NOT NULL,
        hearing_summary TEXT,
        decision TEXT,
        next_hearing_date DATE,
        is_finished TINYINT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (case_id) REFERENCES cases(id) ON DELETE CASCADE
    ) ENGINE=InnoDB;");

    // Fix schema for case_hearings
    try { $db->exec("ALTER TABLE case_hearings ADD COLUMN is_finished TINYINT DEFAULT 0;"); } catch (Exception $e) {}

    // Seed default admin
    $count = $db->query("SELECT count(*) FROM users WHERE role='admin'")->fetchColumn();
    if ($count == 0) {
        $stmt = $db->prepare("INSERT INTO users (username, password, full_name, role, status) VALUES (?, ?, ?, 'admin', 1)");
        $stmt->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT), 'المدير العام']);
    }

} catch (PDOException $e) {
    header('HTTP/1.1 500 Internal Server Error');
    die("Database Error: " . $e->getMessage());
}
?>