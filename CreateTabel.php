<?php
$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'expense_tracker';

// 1. الاتصال بالسيرفر (بدون قاعدة بيانات)
$conn = new mysqli($host, $user, $password);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// 3. الاتصال بقاعدة البيانات الجديدة
$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed to DB: " . $conn->connect_error);
}

// 4. إنشاء جدول users
$createUsersTable = "
CREATE TABLE IF NOT EXISTS users (
  id INT(11) NOT NULL AUTO_INCREMENT,
  username VARCHAR(50) NOT NULL,
  password VARCHAR(255) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";
if ($conn->query($createUsersTable) === TRUE) {
    echo "Table 'users' created successfully.<br>";
} else {
    echo "Error creating table 'users': " . $conn->error;
}

// 5. إنشاء جدول expenses
$createExpensesTable = "
CREATE TABLE IF NOT EXISTS expenses (
  id INT(11) NOT NULL AUTO_INCREMENT,
  user_id INT(11) NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  category VARCHAR(50) NOT NULL,
  date DATE NOT NULL,
  PRIMARY KEY (id),
  KEY user_id (user_id),
  CONSTRAINT expenses_ibfk_1 FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";
if ($conn->query($createExpensesTable) === TRUE) {
    echo "Table 'expenses' created successfully.";
} else {
    echo "Error creating table 'expenses': " . $conn->error;
}

$conn->close();
?>
