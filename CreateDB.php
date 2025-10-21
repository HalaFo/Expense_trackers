<?php 

$host = 'localhost';
$user = 'root';
$password = '';

// الاتصال بالسيرفر بدون تحديد قاعدة بيانات
$conn = new mysqli($host, $user, $password);

// التحقق من الاتصال
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// أمر SQL لإنشاء قاعدة البيانات
$sql = "CREATE DATABASE expense_tracker";

// تنفيذ الأمر
if ($conn->query($sql) === TRUE) {
    echo "Database created successfully";
} else {
    echo "Error creating database: " . $conn->error;
}

// إغلاق الاتصال
$conn->close();
?>