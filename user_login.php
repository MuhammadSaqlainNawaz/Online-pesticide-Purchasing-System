<?php
session_start();
include 'includes/db.php';
$error = "";

if (isset($_POST['login'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    $res = mysqli_query($conn, "SELECT * FROM users WHERE email = '$email' AND password = '$password'");
    if (mysqli_num_rows($res) == 1) {
        $row = mysqli_fetch_assoc($res);
        $_SESSION['user_logged_in'] = true;
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['user_name'] = $row['name'];
        header("Location: welcome_user.php");
        exit();
    } else {
        $error = "Invalid email or password!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>User Login - OPPS</title>
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <nav class="topbar">
    <a href="index.html" class="brand">OPPS <span>Pesticides</span></a>
    <ul class="nav-links">
      <li><a href="index.html">Home</a></li>
      <li><a href="user_register.php">Register</a></li>
    </ul>
  </nav>

  <div class="container">
    <div class="card auth-box">
      <div class="card-head"><h2>User Login</h2></div>
      <?php if ($error != "") echo "<div class='alert alert-error'>$error</div>"; ?>
      <form method="POST">
        <div class="form-group">
          <label>Email</label>
          <input type="email" name="email" class="input" required>
        </div>
        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" class="input" required>
        </div>
        <button type="submit" name="login" class="btn btn-green w-100">Login</button>
      </form>
      <p class="text-center mt-3">New user? <a href="user_register.php">Create an account</a></p>
    </div>
  </div>
</body>
</html>
