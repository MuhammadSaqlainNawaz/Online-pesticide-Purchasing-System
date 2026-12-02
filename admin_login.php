<?php
session_start();
include 'includes/db.php';
$error = "";

if (isset($_POST['login'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    $res = mysqli_query($conn, "SELECT * FROM admin_login WHERE name = '$name' AND password = '$password'");
    if (mysqli_num_rows($res) == 1) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_name'] = $name;
        header("Location: admin_dashboard.php");
        exit();
    } else {
        $error = "Invalid admin username or password!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Login - OPPS</title>
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <nav class="topbar">
    <a href="index.html" class="brand">OPPS <span>Pesticides</span></a>
    <ul class="nav-links">
      <li><a href="index.html">Home</a></li>
      <li><a href="user_login.php">User Login</a></li>
    </ul>
  </nav>

  <div class="container">
    <div class="card auth-box">
      <div class="card-head"><h2>Admin Login</h2></div>
      <?php if ($error != "") echo "<div class='alert alert-error'>$error</div>"; ?>
      <form method="POST">
        <div class="form-group">
          <label>Admin Username</label>
          <input type="text" name="name" class="input" placeholder="admin" required>
        </div>
        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" class="input" placeholder="admin123" required>
        </div>
        <button type="submit" name="login" class="btn btn-orange w-100">Login as Admin</button>
      </form>
    </div>
  </div>
</body>
</html>
