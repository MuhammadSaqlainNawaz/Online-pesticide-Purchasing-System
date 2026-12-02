<?php
session_start();
if (!isset($_SESSION['user_logged_in'])) {
    header("Location: user_login.php");
    exit();
}
include 'includes/db.php';

$uid = intval($_SESSION['user_id']);
$msg = "";

if (isset($_POST['update_qty'])) {
    $cid = intval($_POST['cart_id']);
    $qty = max(1, intval($_POST['quantity']));
    mysqli_query($conn, "UPDATE cart SET quantity = $qty WHERE id = $cid AND user_id = $uid");
    $msg = "Cart updated.";
}

if (isset($_GET['remove'])) {
    $cid = intval($_GET['remove']);
    mysqli_query($conn, "DELETE FROM cart WHERE id = $cid AND user_id = $uid");
    $msg = "Item removed from cart.";
}

$items = mysqli_query($conn, "SELECT c.id AS cart_id, c.quantity AS cart_qty, p.* FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = $uid");
$grand_total = 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Shopping Cart - OPPS</title>
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/style.css">
      <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">

</head>
<body>
  <?php include 'includes/user_nav.php'; ?>

  <div class="container mt-3">
    <div class="card">
      <div class="card-head">
        <h2>My Shopping Cart</h2>
        <a href="welcome_user.php" class="btn btn-success btn-sm">Continue Shopping</a>
      </div>

      <?php if ($msg != "") echo "<div class='alert alert-success'>$msg</div>"; ?>

      <?php if (mysqli_num_rows($items) > 0): ?>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Image</th>
                <th>Product</th>
                <th>Category</th>
                <th>Price</th>
                <th>Quantity</th>
                <th>Subtotal</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($row = mysqli_fetch_assoc($items)):
                $sub = $row['price'] * $row['cart_qty'];
                $grand_total += $sub;
              ?>
                <tr>
                  <td><img src="images/<?php echo htmlspecialchars($row['image']); ?>" class="thumb" alt=""></td>
                  <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                  <td><?php echo htmlspecialchars($row['category']); ?></td>
                  <td>$<?php echo number_format($row['price'], 2); ?></td>
                  <td>
                    <form method="POST" class="d-flex gap-2">
                      <input type="hidden" name="cart_id" value="<?php echo $row['cart_id']; ?>">
                      <input type="number" name="quantity" class="input" value="<?php echo $row['cart_qty']; ?>" min="1" max="<?php echo $row['quantity']; ?>" style="width:75px; padding:6px;">
                      <button type="submit" name="update_qty" class="btn btn-primary btn-sm">Update</button>
                    </form>
                  </td>
                  <td><strong>$<?php echo number_format($sub, 2); ?></strong></td>
                  <td>
                    <a href="cart.php?remove=<?php echo $row['cart_id']; ?>" class="btn btn-red btn-sm" onclick="return confirm('Remove this item?');">Remove</a>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
          <h3>Grand Total: <span style="color:var(--primary);">$<?php echo number_format($grand_total, 2); ?></span></h3>
          <a href="checkout.php" class="btn btn-success">Proceed to Checkout</a>
        </div>
      <?php else: ?>
        <p>Your cart is empty. <a href="welcome_user.php">Browse pesticides</a>.</p>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
