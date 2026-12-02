<?php
session_start();
if (!isset($_SESSION['user_logged_in'])) {
    header("Location: user_login.php");
    exit();
}
include 'includes/db.php';

$uname = mysqli_real_escape_string($conn, $_SESSION['user_name']);
$msg = "";

if (isset($_GET['placed'])) {
    $msg = "Your order has been placed successfully!";
}

// Delete Order (restores product stock)
if (isset($_GET['delete'])) {
    $oid = intval($_GET['delete']);
    $o_res = mysqli_query($conn, "SELECT product_id, quantity FROM orders WHERE id = $oid AND name = '$uname' AND status = 'Pending'");
    if (mysqli_num_rows($o_res) == 1) {
        $o = mysqli_fetch_assoc($o_res);
        mysqli_query($conn, "UPDATE products SET quantity = quantity + " . intval($o['quantity']) . " WHERE id = " . intval($o['product_id']));
        mysqli_query($conn, "DELETE FROM orders WHERE id = $oid AND name = '$uname'");
    }
}

$orders = mysqli_query($conn, "SELECT o.*, p.name AS product_name, p.image FROM orders o LEFT JOIN products p ON o.product_id = p.id WHERE o.name = '$uname' ORDER BY o.id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>My Orders - OPPS</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/style.css">
   <link rel="stylesheet" href="css/admin.css">
</head>
<body>
  <?php include 'includes/user_nav.php'; ?>

  <div class="container mt-2 mx-auto">
    <div class="card">
      <div class="card-head">
        <h2>My Orders &amp; Status</h2>
        <a href="welcome_user.php" class="btn btn-green btn-sm">Order More</a>
      </div>

      <?php if ($msg != "") echo "<div class='alert alert-success'>$msg</div>"; ?>

      <?php if (mysqli_num_rows($orders) > 0): ?>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Order ID</th>
                <th>Image</th>
                <th>Product</th>
                <th>Quantity</th>
                <th>Total Price</th>
                <th>Status</th>
                <th>Date</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($row = mysqli_fetch_assoc($orders)):
                $st = strtolower($row['status']);
                $cls = ($st == 'delivered') ? 'st-delivered' : (($st == 'cancelled') ? 'st-cancelled' : 'st-pending');
              ?>
                <tr>
                  <td>#<?php echo $row['id']; ?></td>
                  <td><img src="images/<?php echo htmlspecialchars($row['image']); ?>" class="thumb" alt=""></td>
                  <td><strong><?php echo htmlspecialchars($row['product_name']); ?></strong></td>
                  <td><?php echo $row['quantity']; ?></td>
                  <td>$<?php echo number_format($row['total_price'], 2); ?></td>
                  <td><span class="status-pill <?php echo $cls; ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
                  <td><?php echo $row['created_at']; ?></td>
                  <td>
                    <?php if ($row['status'] == 'Pending'): ?>
                      <a href="user_edit_orders.php?id=<?php echo $row['id']; ?>" class="btn btn-orange btn-sm">Edit</a>
                      <a href="user_orders.php?delete=<?php echo $row['id']; ?>" class="btn btn-red btn-sm" onclick="return confirm('Delete this order?');">Delete</a>
                    <?php else: ?>
                      <span>Locked</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p>You have not placed any orders yet.</p>
      <?php endif; ?>
    </div>
  </div>
  <?php include 'includes/user_footer.php'    ?>
</body>
</html>
