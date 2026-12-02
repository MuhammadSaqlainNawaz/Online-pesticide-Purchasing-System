<?php
session_start();

if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    header("Location: index.html");
    exit();
}

require_once 'includes/db.php';

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($product_id <= 0) {
    header("Location: welcome_user.php");
    exit();
}

$has_price = ($conn->query("SHOW COLUMNS FROM products LIKE 'price'")->num_rows > 0);
$has_category = ($conn->query("SHOW COLUMNS FROM products LIKE 'category'")->num_rows > 0);

$stmt = $conn->prepare("SELECT * FROM products WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    $conn->close();
    header("Location: welcome_user.php");
    exit();
}

$display_price = $has_price ? floatval($product['price']) : 25.00;
$display_category = ($has_category && !empty($product['category'])) ? $product['category'] : 'Agricultural Pesticide';
$stock = intval($product['quantity']);

$img_file = !empty($product['image']) ? $product['image'] : '';
$img_src = '';
if ($img_file !== '') {
    if (file_exists($img_file)) {
        $img_src = $img_file;
    } elseif (file_exists('images/' . $img_file)) {
        $img_src = 'images/' . $img_file;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($product['name']); ?> - OPPS</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/bootstrap.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
  <link rel="stylesheet" href="css/user.css">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

  <?php include 'includes/user_nav.php'; ?>

  <main class="page-container mx-auto">
    <div class="mb-3">
      <a href="welcome_user.php#products" class="btn-secondary">
        <i class="fa-solid fa-arrow-left"></i> Back to Products
      </a>
    </div>

    <div class="card-box mx-auto">
      <div class="row align-items-center">
        <div class="col-md-6 mb-3">
          <div class="product-img-wrapper" style="height: 340px; border-radius: 10px; border: 1px solid var(--border-color);">
            <?php if ($img_src !== ''): ?>
              <img src="<?php echo htmlspecialchars($img_src); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
            <?php else: ?>
              <div class="img-placeholder"><i class="fa-solid fa-flask"></i></div>
            <?php endif; ?>
          </div>
        </div>

        <div class="col-md-6">
          <span class="badge-pill badge-processing mb-2"><?php echo htmlspecialchars($display_category); ?></span>
          <h1 style="font-size: 28px; color: var(--dark-bg); margin-bottom: 10px;">
            <?php echo htmlspecialchars($product['name']); ?>
          </h1>

          <div class="d-flex align-items-center gap-3 mb-3">
            <span style="font-size: 26px; font-weight: 700; color: var(--primary);">
              $<?php echo number_format($display_price, 2); ?>
            </span>
            <span class="badge-pill <?php echo ($stock > 0) ? 'badge-delivered' : 'badge-pending'; ?>">
              <?php echo ($stock > 0) ? $stock . ' Units Available' : 'Out of Stock'; ?>
            </span>
          </div>

          <p style="color: var(--text-muted); line-height: 1.7; margin-bottom: 24px;">
            <?php echo nl2br(htmlspecialchars($product['description'])); ?>
          </p>

          <?php if ($stock > 0): ?>
            <form action="add_to_cart.php" method="POST" class="d-flex gap-2 align-items-center">
              <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
              <input type="number" name="quantity" class="qty-box" value="1" min="1" max="<?php echo $stock; ?>" style="width: 80px; padding: 11px;">
              <button type="submit" name="add_to_cart" class="btn-main">
                <i class="fa-solid fa-cart-plus"></i> Add to Shopping Cart
              </button>
            </form>
          <?php else: ?>
            <button type="button" class="btn-main" disabled>Currently Out of Stock</button>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </main>

  <?php include 'includes/user_footer.php'; ?>
</body>
</html>
<?php $conn->close(); ?>
