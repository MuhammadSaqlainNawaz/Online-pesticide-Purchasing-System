<?php
session_start();
if (!isset($_SESSION['user_logged_in'])) {
    header("Location: user_login.php");
    exit();
}
include 'includes/db.php';

$uid = intval($_SESSION['user_id']);
$uname = mysqli_real_escape_string($conn, $_SESSION['user_name']);
$msg = "";

if (isset($_POST['place_order'])) {
    $cart_res = mysqli_query($conn, "SELECT c.product_id, c.quantity AS cart_qty, p.price, p.quantity AS stock FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = $uid");
    while ($item = mysqli_fetch_assoc($cart_res)) {
        $pid = intval($item['product_id']);
        $qty = min(intval($item['stock']), intval($item['cart_qty']));
        if ($qty > 0) {
            $total = $qty * floatval($item['price']);
            mysqli_query($conn, "INSERT INTO orders (name, product_id, quantity, total_price, status) VALUES ('$uname', $pid, $qty, $total, 'Pending')");
            mysqli_query($conn, "UPDATE products SET quantity = quantity - $qty WHERE id = $pid");
        }
    }
    mysqli_query($conn, "DELETE FROM cart WHERE user_id = $uid");
    header("Location: user_orders.php?placed=1");
    exit();
}

$items = mysqli_query($conn, "SELECT c.quantity AS cart_qty, p.name, p.price FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = $uid");
$total = 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Checkout - OPPS</title>
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <?php include 'includes/user_nav.php'; ?>

  <div class="container mt-3">
    <div class="card" style="max-width:650px; margin:0 auto;">
      <div class="card-head">
        <h2>Confirm &amp; Place Order</h2>
        <a href="cart.php" class="btn btn-light btn-sm">Back to Cart</a>
      </div>

      <table>
        <thead>
          <tr><th>Product</th><th>Qty</th><th>Subtotal</th></tr>
        </thead>
        <tbody>
          <?php while ($row = mysqli_fetch_assoc($items)):
            $sub = $row['price'] * $row['cart_qty'];
            $total += $sub;
          ?>
            <tr>
              <td><?php echo htmlspecialchars($row['name']); ?></td>
              <td><?php echo $row['cart_qty']; ?></td>
              <td>$<?php echo number_format($sub, 2); ?></td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>

      <h3 class="mt-3 mb-3">Total Payable: <span style="color:var(--primary);">$<?php echo number_format($total, 2); ?></span></h3>

      <form method="POST">
        <div class="form-group">
          <label>Delivery Address</label>
          <textarea name="address" class="input" rows="3" placeholder="Enter your farm or home delivery address" required></textarea>
        </div>
        <button type="submit" name="place_order" class="btn btn-green w-100">Place Order Now</button>
      </form>
    </div>
  </div>
</body>
</html>
