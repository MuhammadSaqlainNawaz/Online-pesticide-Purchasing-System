<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit();
}
include 'includes/db.php';
$msg = "";

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM users WHERE id = $id");
    $msg = "User deleted!";
}

if (isset($_POST['save_user'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    $edit_id = intval($_POST['edit_id']);

    if ($edit_id > 0) {
        mysqli_query($conn, "UPDATE users SET name='$name', email='$email', phone='$phone', password='$password' WHERE id=$edit_id");
        $msg = "User updated successfully!";
    } else {
        mysqli_query($conn, "INSERT INTO users (name, email, phone, password) VALUES ('$name', '$email', '$phone', '$password')");
        $msg = "User added successfully!";
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $eid = intval($_GET['edit']);
    $edit = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id = $eid"));
}

$users = mysqli_query($conn, "SELECT * FROM users ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manage Users - OPPS</title>
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/admin.css">
          <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">

</head>
<body>
  <?php include 'includes/admin_nav.php'; ?>

  <?php if ($msg != "") echo "<div class='alert alert-success'>$msg</div>"; ?>

  <div class="card">
    <div class="card-head">
      <h2><?php echo $edit ? "Edit User" : "Add New User"; ?></h2>
      <?php if ($edit): ?><a href="manage_users.php" class="btn btn-light btn-sm">Cancel Edit</a><?php endif; ?>
    </div>
    <form method="POST">
      <input type="hidden" name="edit_id" value="<?php echo $edit ? $edit['id'] : 0; ?>">
      <div class="row">
        <div class="col-md-6 form-group">
          <label>Full Name</label>
          <input type="text" name="name" class="input" value="<?php echo $edit ? htmlspecialchars($edit['name']) : ''; ?>" required>
        </div>
        <div class="col-md-6 form-group">
          <label>Email</label>
          <input type="email" name="email" class="input" value="<?php echo $edit ? htmlspecialchars($edit['email']) : ''; ?>" required>
        </div>
        <div class="col-md-6 form-group">
          <label>Phone</label>
          <input type="text" name="phone" class="input" value="<?php echo $edit ? htmlspecialchars($edit['phone']) : ''; ?>" required>
        </div>
        <div class="col-md-6 form-group">
          <label>Password</label>
          <input type="text" name="password" class="input" value="<?php echo $edit ? htmlspecialchars($edit['password']) : ''; ?>" required>
        </div>
      </div>
      <button type="submit" name="save_user" class="btn btn-success"><?php echo $edit ? "Update User" : "Add User"; ?></button>
    </form>
  </div>

  <div class="card">
    <div class="card-head"><h2>Registered Users</h2></div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php while ($row = mysqli_fetch_assoc($users)): ?>
            <tr>
              <td>#<?php echo $row['id']; ?></td>
              <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
              <td><?php echo htmlspecialchars($row['email']); ?></td>
              <td><?php echo htmlspecialchars($row['phone']); ?></td>
              <td>
                <a href="manage_users.php?edit=<?php echo $row['id']; ?>" class="btn btn-orange btn-sm">Edit</a>
                <a href="manage_users.php?delete=<?php echo $row['id']; ?>" class="btn btn-red btn-sm" onclick="return confirm('Delete this user?');">Delete</a>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  </main></div>
</body>
</html>
