<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit();
}
include 'includes/db.php';
$msg = "";

// Delete Product
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM products WHERE id = $id");
    $msg = "Product deleted!";
}

// Add or Update Product
if (isset($_POST['save_product'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $price = floatval($_POST['price']);
    $quantity = intval($_POST['quantity']);
    $edit_id = intval($_POST['edit_id']);

    $image_name = "";
    if (!empty($_FILES['image']['name'])) {
        $image_name = time() . "_" . basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], "images/" . $image_name);
    }

    if ($edit_id > 0) {
        if ($image_name != "") {
            mysqli_query($conn, "UPDATE products SET name='$name', category='$category', description='$description', price=$price, quantity=$quantity, image='$image_name' WHERE id=$edit_id");
        } else {
            mysqli_query($conn, "UPDATE products SET name='$name', category='$category', description='$description', price=$price, quantity=$quantity WHERE id=$edit_id");
        }
        $msg = "Product updated successfully!";
    } else {
        mysqli_query($conn, "INSERT INTO products (name, category, description, image, price, quantity) VALUES ('$name', '$category', '$description', '$image_name', $price, $quantity)");
        $msg = "Product added successfully!";
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $eid = intval($_GET['edit']);
    $edit = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM products WHERE id = $eid"));
}

$products = mysqli_query($conn, "SELECT * FROM products ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manage Products - OPPS</title>
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/admin.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">

</head>
<body>
  <?php include 'includes/admin_nav.php'; ?>

  <?php if ($msg != "") echo "<div class='alert alert-success'>$msg</div>"; ?>

  <div class="card">
    <div class="card-head">
      <h2><?php echo $edit ? "Edit Product" : "Add New Product"; ?></h2>
      <?php if ($edit): ?><a href="manage_products.php" class="btn btn-light btn-sm">Cancel Edit</a><?php endif; ?>
    </div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="edit_id" value="<?php echo $edit ? $edit['id'] : 0; ?>">
      <div class="row">
        <div class="col-md-6 form-group">
          <label>Product Name</label>
          <input type="text" name="name" class="input" value="<?php echo $edit ? htmlspecialchars($edit['name']) : ''; ?>" required>
        </div>
        <div class="col-md-6 form-group">
          <label>Category</label>
          <select name="category" class="input" required>
            <option value="Herbicide" <?php echo ($edit && $edit['category']=='Herbicide')?'selected':''; ?>>Herbicide</option>
            <option value="Insecticide" <?php echo ($edit && $edit['category']=='Insecticide')?'selected':''; ?>>Insecticide</option>
            <option value="Fungicide" <?php echo ($edit && $edit['category']=='Fungicide')?'selected':''; ?>>Fungicide</option>
            <option value="Fertilizer" <?php echo ($edit && $edit['category']=='Fertilizer')?'selected':''; ?>>Fertilizer</option>
          </select>
        </div>
        <div class="col-md-4 form-group">
          <label>Price ($)</label>
          <input type="number" step="0.01" name="price" class="input" value="<?php echo $edit ? $edit['price'] : ''; ?>" required>
        </div>
        <div class="col-md-4 form-group">
          <label>Stock Quantity</label>
          <input type="number" name="quantity" class="input" value="<?php echo $edit ? $edit['quantity'] : ''; ?>" required>
        </div>
        <div class="col-md-4 form-group">
          <label>Product Image</label>
          <input type="file" name="image" class="input" accept="image/*" <?php echo $edit ? '' : 'required'; ?>>
        </div>
      </div>
      <div class="form-group">
        <label>Description</label>
        <textarea name="description" class="input" rows="2" required><?php echo $edit ? htmlspecialchars($edit['description']) : ''; ?></textarea>
      </div>
      <button type="submit" name="save_product" class="btn btn-success"><?php echo $edit ? "Update Product" : "Add Product"; ?></button>
    </form>
  </div>

  <div class="card">
    <div class="card-head"><h2>Available Products</h2></div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>ID</th><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php while ($row = mysqli_fetch_assoc($products)): ?>
            <tr>
              <td>#<?php echo $row['id']; ?></td>
              <td><img src="images/<?php echo htmlspecialchars($row['image']); ?>" class="thumb" alt=""></td>
              <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
              <td><?php echo htmlspecialchars($row['category']); ?></td>
              <td>$<?php echo number_format($row['price'], 2); ?></td>
              <td><?php echo $row['quantity']; ?></td>
              <td>
                <a href="manage_products.php?edit=<?php echo $row['id']; ?>" class="btn btn-orange btn-sm">Edit</a>
                <a href="manage_products.php?delete=<?php echo $row['id']; ?>" class="btn btn-red btn-sm" onclick="return confirm('Delete this product?');">Delete</a>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  </main></div>
</body>
</html>
