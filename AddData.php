<?php
$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'expense_tracker';

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// 1. إدخال المستخدم testuser (إن لم يكن موجودًا)
$insertUser = "
INSERT INTO users (username, password) VALUES
('testuser', '123')
ON DUPLICATE KEY UPDATE username = username;
";

if ($conn->query($insertUser) === TRUE) {
    echo "User 'testuser' inserted or already exists.<br>";
} else {
    echo "Error inserting user: " . $conn->error . "<br>";
}

// 2. الحصول على user_id الخاص بـ testuser
$result = $conn->query("SELECT id FROM users WHERE username = 'testuser'");
if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $user_id = $row['id'];

    // 3. إدخال المصاريف للمستخدم
    $insertExpenses = "
    INSERT INTO expenses (user_id, amount, category, date) VALUES
    ($user_id, 100.00, 'food', '2023-11-01'),
    ($user_id, 50.50, 'transport', '2023-11-02'),
    ($user_id, 200.00, 'entertainment', '2023-11-03');
    ";

    if ($conn->query($insertExpenses) === TRUE) {
        echo "Expenses inserted successfully.<br>";
    } else {
        echo "Error inserting expenses: " . $conn->error . "<br>";
    }
} else {
    echo "User 'testuser' not found.<br>";
}


$conn->close();
