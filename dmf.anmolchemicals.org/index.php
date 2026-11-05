<?php

require_once __DIR__ . '/config.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $stmt = db()->prepare("SELECT * FROM admins WHERE username = ? LIMIT 1");
    $stmt->execute([$username]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin) {
        $error = "Username not found.";
    } else {

        if (
            password_verify($password, $admin['password_hash']) ||
            $password === $admin['password_hash']
        ) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];

            header('Location: dashboard.php');
            exit;
        } else {
            $error = "Password is incorrect.";
        }
    }
}

$page_title = 'Admin Login';
include 'header.php';

?>

<div class="card login-card">

    <h2>Admin Login</h2>

    <?php if (!empty($error)) { ?>
        <div class="alert alert-error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php } ?>

    <form method="post">

        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" required autocomplete="username">
        </div>

        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required autocomplete="current-password">
        </div>

        <button type="submit" class="btn">Login</button>

    </form>

    <p class="note">Secure management portal for DMF documents</p>

</div>

<?php include 'footer.php'; ?>