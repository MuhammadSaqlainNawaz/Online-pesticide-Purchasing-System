<?php
session_start();

if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    header("Location: index.html");
    exit();
}

require_once 'includes/db.php';

$user_id = intval($_SESSION['user_id']);
$old_name = $_SESSION['user_name'];
$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($name) || empty($email)) {
        $message = "Name and Email fields are required.";
        $message_type = "error";
    } else {
        $email_check = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $email_check->bind_param("si", $email, $user_id);
        $email_check->execute();

        if ($email_check->get_result()->num_rows > 0) {
            $message = "This email is already registered to another account.";
            $message_type = "error";
        } else {
            if (!empty($new_password)) {
                if ($new_password !== $confirm_password) {
                    $message = "New passwords do not match.";
                    $message_type = "error";
                } elseif (strlen($new_password) < 6) {
                    $message = "New password must be at least 6 characters long.";
                    $message_type = "error";
                } else {
                    $hashed_pwd = password_hash($new_password, PASSWORD_BCRYPT);
                    $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, phone = ?, password = ? WHERE id = ?");
                    $stmt->bind_param("ssssi", $name, $email, $phone, $hashed_pwd, $user_id);

                    if ($stmt->execute()) {
                        if ($old_name !== $name) {
                            $ord_upd = $conn->prepare("UPDATE orders SET name = ? WHERE name = ?");
                            $ord_upd->bind_param("ss", $name, $old_name);
                            $ord_upd->execute();
                            $ord_upd->close();
                        }
                        $message = "Profile and password updated successfully!";
                        $message_type = "success";
                        $_SESSION['user_name'] = $name;
                        $_SESSION['user_email'] = $email;
                    } else {
                        $message = "Failed to update profile.";
                        $message_type = "error";
                    }
                    $stmt->close();
                }
            } else {
                $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?");
                $stmt->bind_param("sssi", $name, $email, $phone, $user_id);

                if ($stmt->execute()) {
                    if ($old_name !== $name) {
                        $ord_upd = $conn->prepare("UPDATE orders SET name = ? WHERE name = ?");
                        $ord_upd->bind_param("ss", $name, $old_name);
                        $ord_upd->execute();
                        $ord_upd->close();
                    }
                    $message = "Profile updated successfully!";
                    $message_type = "success";
                    $_SESSION['user_name'] = $name;
                    $_SESSION['user_email'] = $email;
                } else {
                    $message = "Failed to update profile.";
                    $message_type = "error";
                }
                $stmt->close();
            }
        }
        $email_check->close();
    }
}

$user_stmt = $conn->prepare("SELECT name, email, phone, created_at FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$current_user = $user_stmt->get_result()->fetch_assoc();
$user_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Profile - OPPS</title>
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/user.css">
  <link rel="stylesheet" href="css/style.css">
</head>
<style>
 body{
 background-color:white;
}

@media (min-width: 768px) {
    .col-md-8 {
        flex: 0 0 66.666667%;
        max-width: 100%;
    }
    }
    h1{
      margin:13px;
    }
</style>
<body>

   <?php include 'includes/user_nav.php'; ?>

      <div class="col-md-8" style="margin:auto;width:1000px;">
        <div>
          <div class="card-title-bar">
            <h1>Edit your Profile</h1>
          </div>

          <?php if (!empty($message)): ?>
            <div class="alert-box alert-<?php echo $message_type; ?>">
              <span>
                <i class="fa-solid fa-<?php echo ($message_type === 'success') ? 'circle-check' : 'circle-exclamation'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
              </span>
            </div>
          <?php endif; ?>

          <form action="edit_user_profile.php" method="POST">
            <div class="form-group">
              <label for="name">Full Name *</label>
              <input type="text" id="name" name="name" class="form-input" required value="<?php echo htmlspecialchars($current_user['name']); ?>">
            </div>

            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label for="email">Email Address *</label>
                  <input type="email" id="email" name="email" class="form-input" required value="<?php echo htmlspecialchars($current_user['email']); ?>">
                </div>
              </div>

              <div class="col-md-6">
                <div class="form-group">
                  <label for="phone">Phone Number</label>
                  <input type="text" id="phone" name="phone" class="form-input" value="<?php echo htmlspecialchars($current_user['phone'] ?? ''); ?>" placeholder="+1 234 567 890">
                </div>
              </div>
            </div>

            <p class="fw-bold mt-2 mb-3 pt-3" style="border-top: 1px dashed var(--border-color); font-size: 14px;">
              <i class="fa-solid fa-lock"></i> Change Password <span class="text-muted" style="font-weight: 400;">(Leave blank to keep current password)</span>
            </p>

            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label for="new_password">New Password</label>
                  <input type="password" id="new_password" name="new_password" class="form-input" placeholder="••••••••">
                </div>
              </div>

              <div class="col-md-6">
                <div class="form-group">
                  <label for="confirm_password">Confirm New Password</label>
                  <input type="password" id="confirm_password" name="confirm_password" class="form-input" placeholder="••••••••">
                </div>
              </div>
            </div>

            <button type="submit" class="btn-main">
              <i class="fa-solid fa-floppy-disk"></i> Save Changes
            </button>
          </form>
        </div>
      </div>
    </div>
  </main>

  <?php include 'includes/user_footer.php'; ?>
</body>
</html>
<?php $conn->close(); ?>
