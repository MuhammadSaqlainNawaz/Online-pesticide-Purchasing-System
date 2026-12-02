<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit();
}
include 'includes/db.php';

// 1. Summary Metrics
$users_res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users");
$total_users = mysqli_fetch_assoc($users_res)['total'];

$rev_res = mysqli_query($conn, "SELECT SUM(total_price) AS revenue FROM orders WHERE status != 'Cancelled'");
$rev_row = mysqli_fetch_assoc($rev_res);
$total_revenue = $rev_row['revenue'] ? floatval($rev_row['revenue']) : 0;

$prod_res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM products");
$total_products = mysqli_fetch_assoc($prod_res)['total'];

$pend_res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders WHERE status = 'Pending'");
$pending_orders = mysqli_fetch_assoc($pend_res)['total'];


$low_threshold = 10;
$low_count_res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM products WHERE quantity <= $low_threshold");
$low_stock_count = mysqli_fetch_assoc($low_count_res)['total'];

// 2. Low Stock Products List
$low_stock_list = mysqli_query($conn, "SELECT id, name, category, price, quantity FROM products WHERE quantity <= $low_threshold ORDER BY quantity ASC");

// 3. Period Filter for Sales Report (Weekly / Monthly / Yearly)
$period = isset($_GET['period']) ? $_GET['period'] : 'monthly';
if ($period == 'weekly') {
    $date_cond = "WHERE o.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    $period_label = "Last 7 Days (Weekly)";
} elseif ($period == 'yearly') {
    $date_cond = "WHERE o.created_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
    $period_label = "Last 12 Months (Yearly)";
} else {
    $period = 'monthly';
    $date_cond = "WHERE o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
    $period_label = "Last 30 Days (Monthly)";
}

$recent_orders = mysqli_query($conn, "SELECT o.id, o.name AS customer_name, o.quantity, o.total_price, o.status, o.created_at, p.name AS product_name 
                                      FROM orders o 
                                      LEFT JOIN products p ON o.product_id = p.id 
                                      $date_cond 
                                      ORDER BY o.id DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard - OPPS</title>
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/admin.css">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">

  
</head>
<body>
   <?php include 'includes/admin_nav.php'; ?>
    <main class="main-content">
      <div class="welcome-banner">
        <h1>Online Pesticides Purchasing System — Overview</h1>
        <p>Monitor inventory levels, customer orders, and pesticide sales performance.</p>
      </div>
            <div class="stats-grid">
        <div class="stat-card card-users">
          <div class="stat-info">
            <p>Total Users</p>
            <h3><?php echo $total_users; ?></h3>
          </div>
          <div class="stat-badge">USR</div>
        </div>

        <div class="stat-card card-revenue">
          <div class="stat-info">
            <p>Total Revenue</p>
            <h3>$<?php echo number_format($total_revenue, 2); ?></h3>
          </div>
          <div class="stat-badge">REV</div>
        </div>

        <div class="stat-card card-products">
          <div class="stat-info">
            <p>Total Products</p>
            <h3><?php echo $total_products; ?></h3>
          </div>
          <div class="stat-badge">PRD</div>
        </div>

        <div class="stat-card card-pending">
          <div class="stat-info">
            <p>Pending Orders</p>
            <h3><?php echo $pending_orders; ?></h3>
          </div>
          <div class="stat-badge">ORD</div>
        </div>

        <div class="stat-card card-lowstock">
          <div class="stat-info">
            <p>Low Stock Items</p>
            <h3><?php echo $low_stock_count; ?></h3>
          </div>
          <div class="stat-badge">LOW</div>
        </div>
      </div>

  
      <div class="card warning-panel">
        <div class="card-header">
          <h2>Low Stock Warning (10 or Fewer Units Remaining)</h2>
          <a href="manage_products.php" class="action-link-btn">Manage All Products</a>
        </div>

        <?php if (mysqli_num_rows($low_stock_list) > 0): ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Pesticide Name</th>
                  <th>Category</th>
                  <th>Unit Price</th>
                  <th>Remaining Stock</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($item = mysqli_fetch_assoc($low_stock_list)): ?>
                  <tr>
                    <td>#<?php echo $item['id']; ?></td>
                    <td><strong><?php echo htmlspecialchars($item['name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($item['category']); ?></td>
                    <td>$<?php echo number_format($item['price'], 2); ?></td>
                    <td><strong><?php echo $item['quantity']; ?></strong> units</td>
                    <td>
                      <?php if ($item['quantity'] == 0): ?>
                        <span class="badge-pill badge-danger">Out of Stock</span>
                      <?php else: ?>
                        <span class="badge-pill badge-warning">Low Stock</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <a href="manage_products.php?edit=<?php echo $item['id']; ?>" class="restock-btn">Restock</a>
                    </td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="healthy-stock-msg">All pesticides are well-stocked (above 10 units).</div>
        <?php endif; ?>
      </div>
      <div class="card" id="reports">
        <div class="card-header">
          <h2>Orders Summary — <?php echo $period_label; ?></h2>
          <div class="report-tabs">
            <a href="admin_dashboard.php?period=weekly" class="tab-btn <?php echo ($period == 'weekly') ? 'active' : ''; ?>">Weekly</a>
            <a href="admin_dashboard.php?period=monthly" class="tab-btn <?php echo ($period == 'monthly') ? 'active' : ''; ?>">Monthly</a>
            <a href="admin_dashboard.php?period=yearly" class="tab-btn <?php echo ($period == 'yearly') ? 'active' : ''; ?>">Yearly</a>
          </div>
        </div>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Product</th>
                <th>Qty</th>
                <th>Total Price</th>
                <th>Status</th>
                <th>Order Date</th>
              </tr>
            </thead>
            <tbody>
              <?php if (mysqli_num_rows($recent_orders) > 0): ?>
                <?php while ($ord = mysqli_fetch_assoc($recent_orders)): ?>
                  <tr>
                    <td>#<?php echo $ord['id']; ?></td>
                    <td><?php echo htmlspecialchars($ord['customer_name']); ?></td>
                    <td><?php echo htmlspecialchars($ord['product_name']); ?></td>
                    <td><?php echo $ord['quantity']; ?></td>
                    <td><strong>$<?php echo number_format($ord['total_price'], 2); ?></strong></td>
                    <td>
                      <?php
                        $st = $ord['status'];
                        $cls = ($st == 'Delivered') ? 'badge-success' : (($st == 'Cancelled') ? 'badge-danger' : 'badge-warning');
                      ?>
                      <span class="badge-pill <?php echo $cls; ?>"><?php echo htmlspecialchars($st); ?></span>
                    </td>
                    <td><?php echo date('M d, Y', strtotime($ord['created_at'])); ?></td>
                  </tr>
                <?php endwhile; ?>
              <?php else: ?>
                <tr>
                  <td colspan="7">No orders recorded for this period.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </main>
  </div>

</body>
</html>