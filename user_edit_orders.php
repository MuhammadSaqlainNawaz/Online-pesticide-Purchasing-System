<?php
session_start();
if (!isset($_SESSION['user_logged_in'])) {
    header("Location: user_login.php");
    exit();
}
include 'includes/db.php';

$uname = mysqli_real_escape_string($conn, $_SESSION['user_name']);
$oid = isset($_GET['id']) ? intval($_GET['id']) : 0;
$msg = "";

$res = mysqli_query($conn, "SELECT o.*, p.name AS product_name, p.price, p.quantity AS stock FROM orders o JOIN products p ON o.product_id = p.id WHERE o.id = $oid AND o.name = '$uname'");
if (mysqli_num_rows($res) == 0) {
    header("Location: user_orders.php");
    exit();
}
$order = mysqli_fetch_assoc($res);
$max_allowed = intval($order['stock']) + intval($order['quantity']);

if (isset($_POST['update_order']) && $order['status'] == 'Pending') {
    $new_qty = max(1, min($max_allowed, intval($_POST['quantity'])));
    $diff = $new_qty - intval($order['quantity']);
    $new_total = $new_qty * floatval($order['price']);

    mysqli_query($conn, "UPDATE orders SET quantity = $new_qty, total_price = $new_total WHERE id = $oid AND name = '$uname'");
    mysqli_query($conn, "UPDATE products SET quantity = quantity - $diff WHERE id = " . intval($order['product_id']));
    header("Location: user_orders.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Order - OPPS</title>
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <?php include 'includes/user_nav.php'; ?>

  <div class="container mt-3">
    <div class="card" style="max-width:500px; margin:0 auto;">
      <div class="card-head">
        <h2>Edit Order #<?php echo $order['id']; ?></h2>
        <a href="user_orders.php" class="btn btn-light btn-sm">Back</a>
      </div>

      <p class="mb-2"><strong>Product:</strong> <?php echo htmlspecialchars($order['product_name']); ?></p>
      <p class="mb-3"><strong>Unit Price:</strong> $<?php echo number_format($order['price'], 2); ?></p>

      <form method="POST">
        <div class="form-group">
          <label>Quantity (Max available: <?php echo $max_allowed; ?>)</label>
          <input type="number" name="quantity" class="input" value="<?php echo $order['quantity']; ?>" min="1" max="<?php echo $max_allowed; ?>" required>
        </div>
        <button type="submit" name="update_order" class="btn btn-green w-100">Save Order Changes</button>
      </form>
    </div>
  </div>
</body>
</html>
