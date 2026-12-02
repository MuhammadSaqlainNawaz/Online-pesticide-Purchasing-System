<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$page = basename($_SERVER['PHP_SELF']);
?>
<!-- Top Navbar -->
<header class="header">
  <a href="admin_dashboard.php" class="logo">OPPS Admin Panel</a>
  <div class="user-info">
    <span>Welcome, <strong><?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></strong></span>
    <a href="admin_logout.php" class="logout-btn">Logout</a>
  </div>
</header>

<div class="dashboard-container">
  <!-- Left Sidebar Navigation -->
  <aside class="sidebar">
    <ul>
      <li class="<?php echo ($page == 'admin_dashboard.php') ? 'active' : ''; ?>">
        <a href="admin_dashboard.php">Dashboard</a>
      </li>
      <li class="<?php echo ($page == 'manage_products.php' && !isset($_GET['add'])) ? 'active' : ''; ?>">
        <a href="manage_products.php">Products</a>
      </li>
      <li class="<?php echo ($page == 'manage_products.php' && isset($_GET['add'])) ? 'active' : ''; ?>">
        <a href="manage_products.php?add=1">Add New Product</a>
      </li>
      <li class="<?php echo ($page == 'view_orders.php') ? 'active' : ''; ?>">
        <a href="view_orders.php">Manage Orders</a>
      </li>
      <li class="<?php echo ($page == 'manage_users.php') ? 'active' : ''; ?>">
        <a href="manage_users.php">Manage Users</a>
      </li>
      <li>
        <a href="admin_dashboard.php#reports">Sales Reports</a>
      </li>

    </ul>
  </aside>
  <main class="main-content">