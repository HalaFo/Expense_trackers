<?php
session_start();

// ======== اتصال قاعدة البيانات ========
$conn = mysqli_connect('localhost', 'root', '', 'expense_tracker');
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// ======== الدوال المساعدة ========
function clean_input($data)
{
    global $conn;
    return mysqli_real_escape_string($conn, htmlspecialchars(trim($data)));
}

function is_logged_in()
{
    return isset($_SESSION['user_id']);
}

// ======== معالجة الطلبات ========
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // تسجيل الدخول
    if (isset($_POST['login'])) {
        $username = clean_input($_POST['username']);
        $password = clean_input($_POST['password']);

        $result = mysqli_query($conn, "SELECT * FROM users WHERE username='$username'");
        if (mysqli_num_rows($result) == 1) {
            $user = mysqli_fetch_assoc($result);
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                header("Location: index.php?page=dashboard");
                exit();
            }
        }
        $_SESSION['error'] = "Incorrect username or password";
    }

    // التسجيل
    elseif (isset($_POST['register'])) {
        $username = clean_input($_POST['new_username']);
        $password = password_hash(clean_input($_POST['new_password']), PASSWORD_DEFAULT);

        // التحقق من عدم وجود المستخدم مسبقاً
        $check = mysqli_query($conn, "SELECT id FROM users WHERE username='$username'");
        if (mysqli_num_rows($check) == 0) {
            mysqli_query($conn, "INSERT INTO users (username, password) VALUES ('$username', '$password')");
            $_SESSION['success'] = "Registration successful! You can now login";
            header("Location: index.php?page=login");
            exit();
        } else {
            $_SESSION['error'] = "Username already exists";
        }
    }

    // إضافة مصروف
    elseif (isset($_POST['add_expense']) && is_logged_in()) {
        $amount = clean_input($_POST['amount']);
        $category = clean_input($_POST['category']);
        $date = clean_input($_POST['date']);
        $user_id = $_SESSION['user_id'];

        mysqli_query($conn, "INSERT INTO expenses (user_id, amount, category, date) 
                            VALUES ($user_id, $amount, '$category', '$date')");
        $_SESSION['success'] = "Expense added successfully";
        header("Location: index.php?page=dashboard");
        exit();
    }

    // تعديل مصروف
    elseif (isset($_POST['update_expense']) && is_logged_in()) {
        $expense_id = clean_input($_POST['expense_id']);
        $amount = clean_input($_POST['amount']);
        $category = clean_input($_POST['category']);
        $date = clean_input($_POST['date']);
        $user_id = $_SESSION['user_id'];

        mysqli_query($conn, "UPDATE expenses 
                            SET amount=$amount, category='$category', date='$date' 
                            WHERE id=$expense_id AND user_id=$user_id");
        $_SESSION['success'] = "Expense updated successfully";
        header("Location: index.php?page=dashboard");
        exit();
    }
}

// حذف مصروف
if (isset($_GET['delete']) && is_logged_in()) {
    $expense_id = clean_input($_GET['delete']);
    $user_id = $_SESSION['user_id'];

    mysqli_query($conn, "DELETE FROM expenses WHERE id=$expense_id AND user_id=$user_id");
    $_SESSION['success'] = "Expense deleted successfully";
    header("Location: index.php?page=dashboard");
    exit();
}

// تسجيل الخروج
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php?page=login");
    exit();
}

// ======== تحديد الصفحة المطلوبة ========
$page = isset($_GET['page']) ? $_GET['page'] : (is_logged_in() ? 'dashboard' : 'login');

// ======== جلب البيانات للعرض ========
$expenses = [];
$edit_expense = null;

if (is_logged_in()) {
    $user_id = $_SESSION['user_id'];

    // جلب المصروفات
    $expenses_result = mysqli_query($conn, "SELECT * FROM expenses 
                                          WHERE user_id=$user_id 
                                          ORDER BY date DESC");
    $expenses = mysqli_fetch_all($expenses_result, MYSQLI_ASSOC);

    // جلب المصروف للتعديل
    if (isset($_GET['edit'])) {
        $edit_id = clean_input($_GET['edit']);
        $edit_result = mysqli_query($conn, "SELECT * FROM expenses 
                                          WHERE id=$edit_id AND user_id=$user_id");
        if (mysqli_num_rows($edit_result) == 1) {
            $edit_expense = mysqli_fetch_assoc($edit_result);
        }
    }

    // جلب التقارير الشهرية
    $monthly_report = mysqli_query($conn, "SELECT MONTH(date) as month, 
                                          YEAR(date) as year, 
                                          SUM(amount) as total 
                                          FROM expenses 
                                          WHERE user_id=$user_id 
                                          GROUP BY YEAR(date), MONTH(date) 
                                          ORDER BY year DESC, month DESC");
    $monthly_data = mysqli_fetch_all($monthly_report, MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html dir="ltr" lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expense Tracker System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Tajawal', sans-serif;
            background-color: #f8f9fa;
        }

        .card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        .nav-tabs .nav-link.active {
            font-weight: bold;
            background-color: #f8f9fa;
        }

        .table th {
            background-color: #28a745;
            color: white;
        }

        .chart-container {
            position: relative;
            height: 300px;
            margin-bottom: 20px;
        }
    </style>
</head>

<body>
    <div class="container py-4">
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= $_SESSION['error'];
                unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= $_SESSION['success'];
                unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!is_logged_in() && $page == 'login'): ?>
            <!-- واجهة تسجيل الدخول -->
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-success text-white">
                            <h4 class="mb-0"> Login</h4>
                        </div>
                        <div class="card-body">
                            <form method="post">
                                <div class="mb-3">
                                    <label for="username" class="form-label">Username</label>
                                    <input type="text" class="form-control" id="username" name="username" required>
                                </div>
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password</label>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                </div>
                                <button type="submit" name="login" class="btn btn-success w-100">Login</button>
                            </form>
                            <div class="mt-3 text-center">
                                <p>Don't have an account?<a href="index.php?page=register">Register now</a></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?php elseif (!is_logged_in() && $page == 'register'): ?>
            <!-- واجهة التسجيل -->
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-success text-white">
                            <h4 class="mb-0">Create New Account</h4>
                        </div>
                        <div class="card-body">
                            <form method="post">
                                <div class="mb-3">
                                    <label for="new_username" class="form-label">Username</label>
                                    <input type="text" class="form-control" id="new_username" name="new_username" required>
                                </div>
                                <div class="mb-3">
                                    <label for="new_password" class="form-label">Password</label>
                                    <input type="password" class="form-control" id="new_password" name="new_password" required>
                                </div>
                                <button type="submit" name="register" class="btn btn-success w-100">Register</button>
                            </form>
                            <div class="mt-3 text-center">
                                <p>Already have an account?<a href="index.php?page=login">Login</a></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?php elseif (is_logged_in()): ?>
            <!-- الواجهة الرئيسية للمستخدم المسجل -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Welcome<?= $_SESSION['username']; ?></h2>
                <a href="index.php?logout=1" class="btn btn-outline-danger">Logout</a>
            </div>

            <ul class="nav nav-tabs mb-4">
                <li class="nav-item">
                    <a class="nav-link <?= ($page == 'dashboard') ? 'active' : '' ?>"
                        href="index.php?page=dashboard">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($page == 'reports') ? 'active' : '' ?>"
                        href="index.php?page=reports">Reports</a>
                </li>
            </ul>

            <?php if ($page == 'dashboard'): ?>
                <!-- لوحة التحكم -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0"><?= $edit_expense ? 'Edit Expense' : 'Add New Expense'; ?></h5>
                            </div>
                            <div class="card-body">
                                <form method="post">
                                    <?php if ($edit_expense): ?>
                                        <input type="hidden" name="expense_id" value="<?= $edit_expense['id']; ?>">
                                    <?php endif; ?>
                                    <div class="mb-3">
                                        <label for="amount" class="form-label">Amount (ILS)</label>
                                        <input type="number" step="0.01" class="form-control" id="amount" name="amount"
                                            value="<?= $edit_expense ? $edit_expense['amount'] : ''; ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="category" class="form-label">Category</label>
                                        <select class="form-select" id="category" name="category" required>
                                            <option value="food" <?= ($edit_expense && $edit_expense['category'] == 'food') ? 'selected' : ''; ?>>Food</option>
                                            <option value="transport" <?= ($edit_expense && $edit_expense['category'] == 'transport') ? 'selected' : ''; ?>>Transportation</option>
                                            <option value="entertainment" <?= ($edit_expense && $edit_expense['category'] == 'entertainment') ? 'selected' : ''; ?>>Entertainment</option>
                                            <option value="bills" <?= ($edit_expense && $edit_expense['category'] == 'bills') ? 'selected' : ''; ?>>Bills</option>
                                            <option value="other" <?= ($edit_expense && $edit_expense['category'] == 'other') ? 'selected' : ''; ?>>Other</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="date" class="form-label">Date</label>
                                        <input type="date" class="form-control" id="date" name="date"
                                            value="<?= $edit_expense ? $edit_expense['date'] : date('Y-m-d'); ?>" required>
                                    </div>
                                    <button type="submit" name="<?= $edit_expense ? 'update_expense' : 'add_expense'; ?>"
                                        class="btn btn-success w-100">
                                        <?= $edit_expense ? 'Update' : 'Add'; ?>
                                    </button>
                                    <?php if ($edit_expense): ?>
                                        <a href="index.php?page=dashboard" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
                                    <?php endif; ?>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0">Total Expenses</h5>
                            </div>
                            <div class="card-body">
                                <?php
                                $total_query = mysqli_query($conn, "SELECT SUM(amount) as total 
                                                                  FROM expenses 
                                                                  WHERE user_id=" . $_SESSION['user_id']);
                                $total = mysqli_fetch_assoc($total_query);
                                ?>
                                <h3 class="text-center"><?= number_format($total['total'], 2); ?>ILS</h3>
                            </div>
                        </div>

                        <div class="card mt-4">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0">Statistics by Category</h5>
                            </div>
                            <div class="card-body">
                                <ul class="list-group">
                                    <?php
                                    $categories_query = mysqli_query($conn, "SELECT category, SUM(amount) as total 
                                                                           FROM expenses 
                                                                           WHERE user_id=" . $_SESSION['user_id'] . " 
                                                                           GROUP BY category");
                                    while ($cat = mysqli_fetch_assoc($categories_query)) {
                                        echo '<li class="list-group-item d-flex justify-content-between align-items-center">
                                                ' . $cat['category'] . '
                                                <span class="badge bg-success rounded-pill">' . number_format($cat['total'], 2) . 'ILS</span>
                                              </li>';
                                    }
                                    ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">Expenses Record</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Amount</th>
                                        <th>Category</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($expenses as $expense): ?>
                                        <tr>
                                            <td><?= $expense['date']; ?></td>
                                            <td><?= number_format($expense['amount'], 2); ?>ILS</td>
                                            <td><?= $expense['category']; ?></td>
                                            <td>
                                                <a href="index.php?page=dashboard&edit=<?= $expense['id']; ?>"
                                                    class="btn btn-sm btn-outline-primary">Edit</a>
                                                <a href="index.php?page=dashboard&delete=<?= $expense['id']; ?>"
                                                    class="btn btn-sm btn-outline-danger"
                                                    onclick="return confirm('Are you sure you want to delete this expense?')">Delete</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            <?php elseif ($page == 'reports'): ?>
                <!-- صفحة التقارير -->
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">Monthly Reports</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="monthlyChart"></canvas>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Month</th>
                                        <th>Year</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($monthly_data as $month): ?>
                                        <tr>
                                            <td><?= $month['month']; ?></td>
                                            <td><?= $month['year']; ?></td>
                                            <td><?= number_format($month['total'], 2); ?>ILS</td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        <?php if ($page == 'reports' && !empty($monthly_data)): ?>
            // رسم البيان الشهري
            const ctx = document.getElementById('monthlyChart').getContext('2d');
            const monthlyChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: <?= json_encode(array_map(function ($m) {
                                return $m['month'] . '/' . $m['year'];
                            }, $monthly_data)); ?>,
                    datasets: [{
                        label: 'Monthly Expenses (ILS)',
                        data: <?= json_encode(array_column($monthly_data, 'total')); ?>,
                        backgroundColor: '#28a745',
                        borderColor: '#218838',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        <?php endif; ?>
    </script>
</body>

</html>