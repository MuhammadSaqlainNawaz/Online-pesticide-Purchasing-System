<?php
session_start();

if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    header("Location: index.html");
    exit();
}

require_once 'includes/db.php';

$user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'User';

// Inspect columns in `products` table safely
$columns = [];
$col_res = $conn->query("SHOW COLUMNS FROM products");
if ($col_res) {
    while ($c = $col_res->fetch_assoc()) {
        $columns[] = $c['Field'];
    }
}

$has_price = in_array('price', $columns);
$has_category = in_array('category', $columns);
$has_description = in_array('description', $columns);
$has_image = in_array('image', $columns);
$has_quantity = in_array('quantity', $columns);

// Fetch distinct categories
$categories = [];
if ($has_category) {
    $cat_res = $conn->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND TRIM(category) != '' ORDER BY category ASC");
    if ($cat_res) {
        while ($cat_row = $cat_res->fetch_assoc()) {
            $categories[] = $cat_row['category'];
        }
    }
}

// Read Search & Filter Inputs
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
$selected_category = isset($_GET['category']) ? trim($_GET['category']) : '';
$stock_filter = isset($_GET['stock']) ? trim($_GET['stock']) : 'all';
$min_price = (isset($_GET['min_price']) && $_GET['min_price'] !== '') ? floatval($_GET['min_price']) : '';
$max_price = (isset($_GET['max_price']) && $_GET['max_price'] !== '') ? floatval($_GET['max_price']) : '';
$sort_by = isset($_GET['sort']) ? trim($_GET['sort']) : 'newest';

// Build Dynamic Query
$where_clauses = ["1=1"];
$bind_types = "";
$bind_params = [];

if ($search_query !== '') {
    $like_term = "%" . $search_query . "%";
    if ($has_description && $has_category) {
        $where_clauses[] = "(name LIKE ? OR description LIKE ? OR category LIKE ?)";
        $bind_types .= "sss";
        $bind_params[] = $like_term;
        $bind_params[] = $like_term;
        $bind_params[] = $like_term;
    } elseif ($has_description) {
        $where_clauses[] = "(name LIKE ? OR description LIKE ?)";
        $bind_types .= "ss";
        $bind_params[] = $like_term;
        $bind_params[] = $like_term;
    } else {
        $where_clauses[] = "name LIKE ?";
        $bind_types .= "s";
        $bind_params[] = $like_term;
    }
}

if ($selected_category !== '' && strtolower($selected_category) !== 'all') {
    if ($has_category) {
        $where_clauses[] = "category = ?";
        $bind_types .= "s";
        $bind_params[] = $selected_category;
    } elseif ($has_description) {
        $cat_like = "%" . $selected_category . "%";
        $where_clauses[] = "(name LIKE ? OR description LIKE ?)";
        $bind_types .= "ss";
        $bind_params[] = $cat_like;
        $bind_params[] = $cat_like;
    }
}

if ($has_quantity) {
    if ($stock_filter === 'in_stock') {
        $where_clauses[] = "quantity > 0";
    } elseif ($stock_filter === 'low_stock') {
        $where_clauses[] = "quantity > 0 AND quantity <= 5";
    } elseif ($stock_filter === 'out_of_stock') {
        $where_clauses[] = "quantity <= 0";
    }
}

if ($has_price) {
    if ($min_price !== '') {
        $where_clauses[] = "price >= ?";
        $bind_types .= "d";
        $bind_params[] = $min_price;
    }
    if ($max_price !== '') {
        $where_clauses[] = "price <= ?";
        $bind_types .= "d";
        $bind_params[] = $max_price;
    }
}

$order_sql = "ORDER BY id DESC";
if ($sort_by === 'price_asc' && $has_price) {
    $order_sql = "ORDER BY price ASC";
} elseif ($sort_by === 'price_desc' && $has_price) {
    $order_sql = "ORDER BY price DESC";
} elseif ($sort_by === 'name_asc') {
    $order_sql = "ORDER BY name ASC";
} elseif ($sort_by === 'name_desc') {
    $order_sql = "ORDER BY name DESC";
}

$sql = "SELECT * FROM products WHERE " . implode(" AND ", $where_clauses) . " " . $order_sql;
$stmt = $conn->prepare($sql);

$products = [];
if ($stmt) {
    if (!empty($bind_params)) {
        $stmt->bind_param($bind_types, ...$bind_params);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $row['display_price'] = $has_price ? floatval($row['price']) : 25.00;
        $row['display_category'] = ($has_category && !empty($row['category'])) ? $row['category'] : 'Agricultural Pesticide';
        $row['display_desc'] = ($has_description && !empty($row['description'])) ? $row['description'] : 'Effective crop protection formula.';
        $row['display_stock'] = $has_quantity ? intval($row['quantity']) : 10;

        $img_file = ($has_image && !empty($row['image'])) ? $row['image'] : '';
        $img_src = '';
        if ($img_file !== '') {
            if (file_exists($img_file)) {
                $img_src = $img_file;
            } elseif (file_exists('images/' . $img_file)) {
                $img_src = 'images/' . $img_file;
            }
        }
        $row['display_image'] = $img_src;
        $products[] = $row;
    }
    $stmt->close();
}

$active_filters = 0;
if ($search_query !== '') { $active_filters++; }
if ($selected_category !== '' && strtolower($selected_category) !== 'all') { $active_filters++; }
if ($stock_filter !== 'all') { $active_filters++; }
if ($min_price !== '') { $active_filters++; }
if ($max_price !== '') { $active_filters++; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Search &amp; Filter Pesticides - OPPS</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/user.css">
</head>
<body>

  <?php include 'includes/user_nav.php'; ?>

  <main class="page-container">
    <!-- Search & Filter Panel -->
    <div class="card-box">
      <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h1 style="font-size: 23px; color: var(--dark-bg);">
          <i class="fa-solid fa-filter" style="color: var(--primary);"></i> Search &amp; Filter Pesticides
        </h1>
        <?php if ($active_filters > 0): ?>
          <span class="badge-pill badge-delivered">
            <?php echo $active_filters; ?> Active Filter<?php echo ($active_filters === 1) ? '' : 's'; ?>
          </span>
        <?php endif; ?>
      </div>

      <form action="search_product.php" method="GET">
        <div class="d-flex gap-2 mb-3 flex-wrap">
          <input type="text" name="q" class="form-input flex-grow-1" placeholder="Search by pesticide name, crop, pest, or description..." value="<?php echo htmlspecialchars($search_query); ?>">
          <button type="submit" class="btn-main">
            <i class="fa-solid fa-sliders"></i> Apply Filters
          </button>
        </div>

        <div class="filters-grid">
          <div class="form-group mb-0">
            <label for="category">Category</label>
            <select name="category" id="category" class="form-input">
              <option value="all">All Categories</option>
              <?php if (!empty($categories)): ?>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo ($selected_category === $cat) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($cat); ?>
                  </option>
                <?php endforeach; ?>
              <?php else: ?>
                <option value="Insecticide" <?php echo ($selected_category === 'Insecticide') ? 'selected' : ''; ?>>Insecticide</option>
                <option value="Herbicide" <?php echo ($selected_category === 'Herbicide') ? 'selected' : ''; ?>>Herbicide</option>
                <option value="Fungicide" <?php echo ($selected_category === 'Fungicide') ? 'selected' : ''; ?>>Fungicide</option>
                <option value="Fertilizer" <?php echo ($selected_category === 'Fertilizer') ? 'selected' : ''; ?>>Fertilizer</option>
              <?php endif; ?>
            </select>
          </div>

          <div class="form-group mb-0">
            <label for="stock">Stock Status</label>
            <select name="stock" id="stock" class="form-input">
              <option value="all" <?php echo ($stock_filter === 'all') ? 'selected' : ''; ?>>All Products</option>
              <option value="in_stock" <?php echo ($stock_filter === 'in_stock') ? 'selected' : ''; ?>>In Stock Only</option>
              <option value="low_stock" <?php echo ($stock_filter === 'low_stock') ? 'selected' : ''; ?>>Low Stock (1-5)</option>
              <option value="out_of_stock" <?php echo ($stock_filter === 'out_of_stock') ? 'selected' : ''; ?>>Out of Stock</option>
            </select>
          </div>

          <div class="form-group mb-0">
            <label for="min_price">Min Price ($)</label>
            <input type="number" step="0.01" min="0" name="min_price" id="min_price" class="form-input" placeholder="0.00" value="<?php echo ($min_price !== '') ? htmlspecialchars((string)$min_price) : ''; ?>">
          </div>

          <div class="form-group mb-0">
            <label for="max_price">Max Price ($)</label>
            <input type="number" step="0.01" min="0" name="max_price" id="max_price" class="form-input" placeholder="500.00" value="<?php echo ($max_price !== '') ? htmlspecialchars((string)$max_price) : ''; ?>">
          </div>

          <div class="form-group mb-0">
            <label for="sort">Sort By</label>
            <select name="sort" id="sort" class="form-input">
              <option value="newest" <?php echo ($sort_by === 'newest') ? 'selected' : ''; ?>>Newest First</option>
              <option value="price_asc" <?php echo ($sort_by === 'price_asc') ? 'selected' : ''; ?>>Price: Low to High</option>
              <option value="price_desc" <?php echo ($sort_by === 'price_desc') ? 'selected' : ''; ?>>Price: High to Low</option>
              <option value="name_asc" <?php echo ($sort_by === 'name_asc') ? 'selected' : ''; ?>>Name: A to Z</option>
              <option value="name_desc" <?php echo ($sort_by === 'name_desc') ? 'selected' : ''; ?>>Name: Z to A</option>
            </select>
          </div>

          <div class="form-group mb-0">
            <a href="search_product.php" class="btn-secondary w-100">
              <i class="fa-solid fa-rotate-left"></i> Reset
            </a>
          </div>
        </div>
      </form>

      <?php if (!empty($categories)): ?>
        <div class="d-flex gap-2 flex-wrap mt-3">
          <a href="search_product.php" class="quick-cat-pill <?php echo ($selected_category === '' || strtolower($selected_category) === 'all') ? 'active' : ''; ?>">All</a>
          <?php foreach ($categories as $cat): ?>
            <a href="search_product.php?category=<?php echo urlencode($cat); ?>" class="quick-cat-pill <?php echo ($selected_category === $cat) ? 'active' : ''; ?>">
              <?php echo htmlspecialchars($cat); ?>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Results Count -->
    <p class="mb-3 text-muted">
      Showing <strong style="color: var(--dark-bg);"><?php echo count($products); ?></strong> product<?php echo (count($products) === 1) ? '' : 's'; ?>
      <?php if ($search_query !== ''): ?>
        for "<strong style="color: var(--dark-bg);"><?php echo htmlspecialchars($search_query); ?></strong>"
      <?php endif; ?>
    </p>

    <!-- Product Results Grid -->
    <?php if (!empty($products)): ?>
      <div class="product-grid">
        <?php foreach ($products as $prod):
          $stock = $prod['display_stock'];
          if ($stock <= 0) {
              $stock_text = "Out of Stock";
              $stock_class = "out-stock";
          } elseif ($stock <= 5) {
              $stock_text = "Low Stock (" . $stock . ")";
              $stock_class = "low-stock";
          } else {
              $stock_text = "In Stock (" . $stock . ")";
              $stock_class = "in-stock";
          }
          $short_desc = (strlen($prod['display_desc']) > 95) ? substr($prod['display_desc'], 0, 92) . '...' : $prod['display_desc'];
        ?>
          <div class="product-card">
            <div class="product-img-wrapper">
              <span class="cat-badge"><?php echo htmlspecialchars($prod['display_category']); ?></span>
              <span class="stock-badge <?php echo $stock_class; ?>"><?php echo $stock_text; ?></span>

              <?php if ($prod['display_image'] !== ''): ?>
                <img src="<?php echo htmlspecialchars($prod['display_image']); ?>" alt="<?php echo htmlspecialchars($prod['name']); ?>">
              <?php else: ?>
                <div class="img-placeholder"><i class="fa-solid fa-flask"></i></div>
              <?php endif; ?>
            </div>

            <div class="product-details">
              <a href="product_details.php?id=<?php echo $prod['id']; ?>" class="product-name">
                <?php echo htmlspecialchars($prod['name']); ?>
              </a>
              <p class="product-desc"><?php echo htmlspecialchars($short_desc); ?></p>

              <div class="product-meta">
                <span class="product-price">$<?php echo number_format($prod['display_price'], 2); ?></span>
              </div>

              <div class="product-actions">
                <?php if ($stock > 0): ?>
                  <form action="add_to_cart.php" method="POST" class="d-flex gap-2 flex-grow-1">
                    <input type="hidden" name="product_id" value="<?php echo $prod['id']; ?>">
                    <input type="number" name="quantity" class="qty-box" value="1" min="1" max="<?php echo $stock; ?>">
                    <button type="submit" name="add_to_cart" class="btn-main flex-grow-1">
                      <i class="fa-solid fa-cart-plus"></i> Add
                    </button>
                  </form>
                <?php else: ?>
                  <button type="button" class="btn-main flex-grow-1" disabled>Out of Stock</button>
                <?php endif; ?>

                <a href="product_details.php?id=<?php echo $prod['id']; ?>" class="btn-secondary" title="View Details">
                  <i class="fa-solid fa-eye"></i>
                </a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="card-box empty-state">
        <i class="fa-solid fa-filter-circle-xmark"></i>
        <h3>No Matching Pesticides Found</h3>
        <p>Try adjusting your search keywords, category, stock status, or price filters.</p>
        <a href="search_product.php" class="btn-main"><i class="fa-solid fa-rotate-left"></i> Reset All Filters</a>
      </div>
    <?php endif; ?>
  </main>

  <?php include 'includes/user_footer.php'; ?>
</body>
</html>
<?php $conn->close(); ?>
