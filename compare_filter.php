<?php
session_start();
if (!isset($_SESSION['user_logged_in'])) {
    header("Location: user_login.php");
    exit();
}
include 'includes/db.php';

$uid = intval($_SESSION['user_id']);
$msg = "";

// Add to Cart directly from Compare or Filter results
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

// Fetch all products for dropdowns
$all_products = mysqli_query($conn, "SELECT id, name, category FROM products ORDER BY name ASC");

$p1_id = isset($_GET['p1']) ? intval($_GET['p1']) : 0;
$p2_id = isset($_GET['p2']) ? intval($_GET['p2']) : 0;

$prod1 = ($p1_id > 0) ? mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM products WHERE id = $p1_id")) : null;
$prod2 = ($p2_id > 0) ? mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM products WHERE id = $p2_id")) : null;

// Filter Query
$where = "WHERE 1=1";
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$cat = isset($_GET['category']) ? trim($_GET['category']) : '';
$max_p = isset($_GET['max_price']) ? trim($_GET['max_price']) : '';

if ($q != '') {
    $sq = mysqli_real_escape_string($conn, $q);
    $where .= " AND (name LIKE '%$sq%' OR description LIKE '%$sq%')";
}
if ($cat != '' && $cat != 'All') {
    $scat = mysqli_real_escape_string($conn, $cat);
    $where .= " AND category = '$scat'";
}
if ($max_p != '' && is_numeric($max_p)) {
    $mp = floatval($max_p);
    $where .= " AND price <= $mp";
}

$filtered_products = mysqli_query($conn, "SELECT * FROM products $where ORDER BY id DESC");
$cat_list = mysqli_query($conn, "SELECT DISTINCT category FROM products ORDER BY category ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Compare &amp; Filter Pesticides - OPPS</title>
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">

</head>
<style>
    img{
        width:217px;
        }
</style>
<body>
  <?php include 'includes/user_nav.php'; ?>

  <div class="container mt-3 mx-auto">
    <?php if ($msg != "") echo "<div class='alert alert-success'>$msg</div>"; ?>

    <div class="section-bar">
      <h2>Compare &amp; Filter Pesticides</h2>
      <a href="welcome_user.php" class="btn btn-success">Back to All Products</a>
    </div>

    <!-- 1. SIDE-BY-SIDE COMPARE SECTION -->
    <div class="card">
      <div class="card-head">
        <h3>Side-by-Side Pesticide Comparison</h3>
        <a href="compare_filter.php" class="btn btn-primary btn-sm">Clear Selection</a>
      </div>

      <form method="GET" action="compare_filter.php">
        <div class="row">
          <div class="col-md-5 form-group">
            <label>Select First Pesticide</label>
            <select name="p1" class="input" required>
              <option value="">-- Choose Product 1 --</option>
              <?php
              mysqli_data_seek($all_products, 0);
              while ($item = mysqli_fetch_assoc($all_products)):
              ?>
                <option value="<?php echo $item['id']; ?>" <?php echo ($p1_id == $item['id']) ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($item['name']) . " (" . htmlspecialchars($item['category']) . ")"; ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>

          <div class="col-md-5 form-group">
            <label>Select Second Pesticide</label>
            <select name="p2" class="input" required>
              <option value="">-- Choose Product 2 --</option>
              <?php
              mysqli_data_seek($all_products, 0);
              while ($item = mysqli_fetch_assoc($all_products)):
              ?>
                <option value="<?php echo $item['id']; ?>" <?php echo ($p2_id == $item['id']) ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($item['name']) . " (" . htmlspecialchars($item['category']) . ")"; ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>

          <div class="col-md-2 form-group">
            <label>&nbsp;</label>
            <button type="submit" class="btn btn-primary w-100">Compare</button>
          </div>
        </div>
      </form>

      <?php if ($prod1 || $prod2): ?>
        <div class="table-wrap mt-3">
          <table class="compare-table">
            <thead>
              <tr>
                <th style="width:20%;">Feature</th>
                <th style="width:40%;"><?php echo $prod1 ? htmlspecialchars($prod1['name']) : 'Select Product 1'; ?></th>
                <th style="width:40%;"><?php echo $prod2 ? htmlspecialchars($prod2['name']) : 'Select Product 2'; ?></th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><strong>Image</strong></td>
                <td><?php if ($prod1): ?><img src="images/<?php echo htmlspecialchars($prod1['image']); ?>" class="compare-img" alt=""><?php else: echo '-'; endif; ?></td>
                <td><?php if ($prod2): ?><img src="images/<?php echo htmlspecialchars($prod2['image']); ?>" class="compare-img" alt=""><?php else: echo '-'; endif; ?></td>
              </tr>
              <tr>
                <td><strong>Category</strong></td>
                <td><?php echo $prod1 ? '<span class="cat-tag">' . htmlspecialchars($prod1['category']) . '</span>' : '-'; ?></td>
                <td><?php echo $prod2 ? '<span class="cat-tag">' . htmlspecialchars($prod2['category']) . '</span>' : '-'; ?></td>
              </tr>
              <tr>
                <td><strong>Price</strong></td>
                <td class="compare-price"><?php echo $prod1 ? '$' . number_format($prod1['price'], 2) : '-'; ?></td>
                <td class="compare-price"><?php echo $prod2 ? '$' . number_format($prod2['price'], 2) : '-'; ?></td>
              </tr>
              <tr>
                <td><strong>Availability</strong></td>
                <td><?php echo $prod1 ? ($prod1['quantity'] > 0 ? $prod1['quantity'] . ' in stock' : 'Out of stock') : '-'; ?></td>
                <td><?php echo $prod2 ? ($prod2['quantity'] > 0 ? $prod2['quantity'] . ' in stock' : 'Out of stock') : '-'; ?></td>
              </tr>
              <tr>
                <td><strong>Description</strong></td>
                <td><?php echo $prod1 ? htmlspecialchars($prod1['description']) : '-'; ?></td>
                <td><?php echo $prod2 ? htmlspecialchars($prod2['description']) : '-'; ?></td>
              </tr>
              <tr>
                <td><strong>Action</strong></td>
                <td>
                  <?php if ($prod1 && $prod1['quantity'] > 0): ?>
                    <form method="POST">
                      <input type="hidden" name="product_id" value="<?php echo $prod1['id']; ?>">
                      <button type="submit" name="add_to_cart" class="btn btn-success btn-sm">Add to Cart</button>
                    </form>
                  <?php else: echo 'Out of Stock'; endif; ?>
                </td>
                <td>
                  <?php if ($prod2 && $prod2['quantity'] > 0): ?>
                    <form method="POST">
                      <input type="hidden" name="product_id" value="<?php echo $prod2['id']; ?>">
                      <button type="submit" name="add_to_cart" class="btn btn-success btn-sm">Add to Cart</button>
                    </form>
                  <?php else: echo '-'; endif; ?>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <!-- 2. SEARCH & FILTER SECTION -->
    <div class="card">
      <div class="card-head">
        <h3>Filter Pesticides</h3>
        <a href="compare_filter.php" class="btn btn-primary btn-sm">Reset Filters</a>
      </div>

      <form method="GET" action="compare_filter.php">
        <div class="row">
          <div class="col-md-4 mb-2">
            <input type="text" name="q" class="input" placeholder="Search by name or description..." value="<?php echo htmlspecialchars($q); ?>">
          </div>
          <div class="col-md-4 mb-2">
            <select name="category" class="input">
              <option value="All">All Categories</option>
              <?php while ($c_row = mysqli_fetch_assoc($cat_list)): ?>
                <option value="<?php echo htmlspecialchars($c_row['category']); ?>" <?php echo ($cat == $c_row['category']) ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($c_row['category']); ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="col-md-4 mb-2 d-flex gap-2">
            <input type="number" step="0.01" name="max_price" class="input" placeholder="Max Price ($)" value="<?php echo htmlspecialchars($max_p); ?>">
            <button type="submit" class="btn btn-primary">Filter</button>
          </div>
        </div>
      </form>
    </div>

    <!-- Filtered Results Grid -->
    <div class="product-grid">
      <?php if (mysqli_num_rows($filtered_products) > 0): ?>
        <?php while ($row = mysqli_fetch_assoc($filtered_products)): ?>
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

              <div class="d-flex gap-2">
                <?php if ($row['quantity'] > 0): ?>
                  <form method="POST" class="flex-grow-1">
                    <input type="hidden" name="product_id" value="<?php echo $row['id']; ?>">
                    <button type="submit" name="add_to_cart" class="btn btn-success w-100">Add to Cart</button>
                  </form>
                <?php endif; ?>
                <a href="compare_filter.php?p1=<?php echo $p1_id > 0 ? $p1_id : $row['id']; ?>&p2=<?php echo $p1_id > 0 ? $row['id'] : ''; ?>" class="btn btn-primary">Compare</a>
              </div>
            </div>
          </div>
        <?php endwhile; ?>
      <?php else: ?>
        <div class="card"><p>No matching pesticides found.</p></div>
      <?php endif; ?>
    </div>
  </div>

  <footer>&copy; 2026 Online Pesticides Purchasing System (OPPS)</footer>
</body>
</html>