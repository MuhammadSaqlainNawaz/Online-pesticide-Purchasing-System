<?php
session_start();
include 'includes/db.php';
$msg = "";
$type = "";

if (isset($_POST['register'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    $check = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email'");
    if (mysqli_num_rows($check) > 0) {
        $msg = "Email already registered!";
        $type = "error";
    } else {
        $sql = "INSERT INTO users (name, email, phone, password) VALUES ('$name', '$email', '$phone', '$password')";
        if (mysqli_query($conn, $sql)) {
            $msg = "Registration successful! You can now login.";
            $type = "success";
        } else {
            $msg = "Error: " . mysqli_error($conn);
            $type = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Register - OPPS</title>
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
      <div class="card-head"><h2>User Registration</h2></div>
      <?php if ($msg != "") echo "<div class='alert alert-$type'>$msg</div>"; ?>
      <form method="POST">
        <div class="form-group">
          <label>Full Name</label>
          <input type="text" name="name" class="input" required>
        </div>
        <div class="form-group">
          <label>Email</label>
          <input type="email" name="email" class="input" required>
        </div>
        <div class="form-group">
          <label>Phone</label>
          <input type="text" name="phone" class="input" required>
        </div>
        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" class="input" required>
        </div>
        <button type="submit" name="register" class="btn btn-green w-100">Register</button>
      </form>
      <p class="text-center mt-3">Already have an account? <a href="user_login.php">Login here</a></p>
    </div>
  </div>
</body>
</html>
