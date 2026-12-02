<?php
session_start();
if (!isset($_SESSION['user_logged_in'])) {
    header("Location: user_login.php");
    exit();
}
include 'includes/db.php';

$uid = intval($_SESSION['user_id']);
$msg = "";

// Add 1 unit to Cart directly from product card
if (isset($_POST['add_to_cart'])) {
    $pid = intval($_POST['product_id']);
    $qty = 1;

    $p_res = mysqli_query($conn, "SELECT quantity FROM products WHERE id = $pid");
    $p_row = mysqli_fetch_assoc($p_res);
    $stock = intval($p_row['quantity']);

    if ($stock > 0) {
        $check = mysqli_query($conn, "SELECT id, quantity FROM cart WHERE user_id = $uid AND product_id = $pid");
        if (mysqli_num_rows($check) > 0) {
            $c = mysqli_fetch_assoc($check);
            $new_qty = min($stock, intval($c['quantity']) + $qty);
            mysqli_query($conn, "UPDATE cart SET quantity = $new_qty WHERE id = " . $c['id']);
        } else {
            mysqli_query($conn, "INSERT INTO cart (user_id, product_id, quantity) VALUES ($uid, $pid, $qty)");
        }
        $msg = "Product added to cart!";
    }
}

// Search & Category Filter inputs
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$cat = isset($_GET['category']) ? trim($_GET['category']) : '';

// Dropdown categories list
$cat_dropdown = mysqli_query($conn, "SELECT DISTINCT category FROM products ORDER BY category ASC");

// Categories to display as H1 sections
$cat_sql = "SELECT DISTINCT category FROM products WHERE 1=1";
if ($cat != '' && $cat != 'All') {
    $scat = mysqli_real_escape_string($conn, $cat);
    $cat_sql .= " AND category = '$scat'";
}
$cat_sql .= " ORDER BY category ASC";
$categories_res = mysqli_query($conn, $cat_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Available Pesticides - OPPS</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/style.css">
</head>
<style>
        .browse-subtitle {
  font-size: 14px;
  color: var(--muted);
  font-weight: 600;
}
</style>
<body>
  <?php include 'includes/user_nav.php'; ?>

  <div class="container mt-3">
    <?php if ($msg != "") echo "<div class='alert alert-success'>$msg</div>"; ?>

   

    <div class="section-bar">
      <p class="browse-subtitle">Browse certified crop protection products organized by category</p>
      <a href="compare_filter.php" class="btn btn-outline-blue btn-sm">Compare and filter Products</a>
    </div>

    <!-- Products Grouped by Category with H1 Headings -->
    <?php
    $found_any = false;
    while ($cat_item = mysqli_fetch_assoc($categories_res)):
        $current_cat = $cat_item['category'];
        $safe_cat = mysqli_real_escape_string($conn, $current_cat);

        $prod_sql = "SELECT * FROM products WHERE category = '$safe_cat'";
        if ($q != '') {
            $sq = mysqli_real_escape_string($conn, $q);
            $prod_sql .= " AND (name LIKE '%$sq%' OR description LIKE '%$sq%')";
        }
        $prod_sql .= " ORDER BY id DESC";
        $products = mysqli_query($conn, $prod_sql);

        if (mysqli_num_rows($products) > 0):
            $found_any = true;
            $heading_title = $current_cat;
            if (substr($heading_title, -1) != 's') {
                $heading_title .= 's';
            }
    ?>
      <section class="category-section">
        <div class="category-header">
          <h1 class="category-h1"><?php echo htmlspecialchars($heading_title); ?></h1>
          <span class="category-count"><?php echo mysqli_num_rows($products); ?> Products</span>
        </div>

        <div class="product-grid">
          <?php while ($row = mysqli_fetch_assoc($products)): ?>
            <div class="product-card">
              <img src="images/<?php echo htmlspecialchars($row['image']); ?>" class="product-img" alt="<?php echo htmlspecialchars($row['name']); ?>">
              <div class="product-body">
                <span class="cat-tag"><?php echo htmlspecialchars($row['category']); ?></span>
                <div class="product-title"><?php echo htmlspecialchars($row['name']); ?></div>
                <p class="product-desc"><?php echo htmlspecialchars($row['description']); ?></p>
                <div class="price-row">
                  <span class="price">$<?php echo number_format($row['price'], 2); ?></span>
                  <span class="stock"><?php echo ($row['quantity'] > 0) ? $row['quantity'] . ' in stock' : 'Out of stock'; ?></span>
                </div>

                <?php if ($row['quantity'] > 0): ?>
                  <form method="POST" class="mb-2">
                    <input type="hidden" name="product_id" value="<?php echo $row['id']; ?>">
                    <button type="submit" name="add_to_cart" class="btn btn-green w-100">Add to Cart</button>
                  </form>
                <?php else: ?>
                  <button class="btn btn-light w-100 mb-2" disabled>Out of Stock</button>
                <?php endif; ?>

                <div class="d-flex gap-2">
                  <a href="product_details.php?id=<?php echo $row['id']; ?>" class="btn btn-dark flex-grow-1">Details</a>
                  <a href="compare_filter.php?add_compare=<?php echo $row['id']; ?>" class="btn btn-blue flex-grow-1">Compare</a>
                </div>
              </div>
            </div>
          <?php endwhile; ?>
        </div>
      </section>
    <?php
        endif;
    endwhile;

    if (!$found_any):
    ?>
      <div class="card text-center">
        <p>No matching pesticides found. <a href="welcome_user.php">Show all products</a>.</p>
      </div>
    <?php endif; ?>
  </div>

  <footer>&copy; 2026 Online Pesticides Purchasing System (OPPS)</footer>
</body>
</html>