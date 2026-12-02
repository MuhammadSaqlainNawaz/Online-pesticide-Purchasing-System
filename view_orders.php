<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit();
}
include 'includes/db.php';
$msg = "";

if (isset($_POST['update_status'])) {
    $oid = intval($_POST['order_id']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    mysqli_query($conn, "UPDATE orders SET status = '$status' WHERE id = $oid");
    $msg = "Order #$oid status updated to $status!";
}

$orders = mysqli_query($conn, "SELECT o.*, p.name AS product_name FROM orders o LEFT JOIN products p ON o.product_id = p.id ORDER BY o.id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Customer Orders - OPPS</title>
<link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/admin.css">
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">

</head>
<body>
  <?php include 'includes/admin_nav.php'; ?>

  <?php if ($msg != "") echo "<div class='alert alert-success'>$msg</div>"; ?>

  <div class="card">
    <div class="card-head"><h2>All Customer Orders</h2></div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Order ID</th><th>Customer</th><th>Product</th><th>Qty</th><th>Total</th><th>Status</th><th>Update Status</th></tr>
        </thead>
        <tbody>
          <?php while ($row = mysqli_fetch_assoc($orders)): ?>
            <tr>
              <td>#<?php echo $row['id']; ?></td>
              <td><?php echo htmlspecialchars($row['name']); ?></td>
              <td><?php echo htmlspecialchars($row['product_name']); ?></td>
              <td><?php echo $row['quantity']; ?></td>
              <td>$<?php echo number_format($row['total_price'], 2); ?></td>
              <td><strong><?php echo htmlspecialchars($row['status']); ?></strong></td>
              <td>
                <form method="POST" class="d-flex gap-2">
                  <input type="hidden" name="order_id" value="<?php echo $row['id']; ?>">
                  <select name="status" class="input" style="padding:5px; width:130px;">
                    <option value="Pending" <?php echo ($row['status']=='Pending')?'selected':''; ?>>Pending</option>
                    <option value="Shipped" <?php echo ($row['status']=='Shipped')?'selected':''; ?>>Shipped</option>
                    <option value="Delivered" <?php echo ($row['status']=='Delivered')?'selected':''; ?>>Delivered</option>
                    <option value="Cancelled" <?php echo ($row['status']=='Cancelled')?'selected':''; ?>>Cancelled</option>
                  </select>
                  <button type="submit" name="update_status" class="btn btn-success btn-sm">Save</button>
                </form>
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
