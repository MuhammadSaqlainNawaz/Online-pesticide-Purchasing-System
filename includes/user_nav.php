<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$uid = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
$cart_total = 0;
if (isset($conn) && $uid > 0) {
    $c_res = mysqli_query($conn, "SELECT SUM(quantity) AS total FROM cart WHERE user_id = $uid");
    if ($c_res) {
        $c_row = mysqli_fetch_assoc($c_res);
        $cart_total = intval($c_row['total']);
    }
}
$page = basename($_SERVER['PHP_SELF']);
?>
<nav class="topbar">
  <a href="welcome_user.php" class="brand">OPPS <span>Pesticides</span></a>
  <ul class="nav-links">
    <li><a href="welcome_user.php" >Products</a></li>
    <li><a href="cart.php" >Cart <?php echo "($cart_total)" ?></span></a></li>
    <li><a href="user_orders.php">My Orders</a></li>
     <li><a href="edit_user_profile.php">Profile(<?php echo htmlspecialchars($_SESSION['user_name']); ?>)</a></li>
   <li><a href="user_logout.php">Logout </a></li>
  </ul>
</nav>
