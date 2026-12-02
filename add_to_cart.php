<?php
session_start();

if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    header("Location: index.html");
    exit();
}

require_once 'includes/db.php';

$user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
if ($user_id <= 0 && isset($_SESSION['user_name'])) {
    $u_stmt = $conn->prepare("SELECT id FROM users WHERE name = ? LIMIT 1");
    if ($u_stmt) {
        $u_stmt->bind_param("s", $_SESSION['user_name']);
        $u_stmt->execute();
        $u_row = $u_stmt->get_result()->fetch_assoc();
        if ($u_row) {
            $user_id = intval($u_row['id']);
            $_SESSION['user_id'] = $user_id;
        }
        $u_stmt->close();
    }
}

$product_id = 0;
if (isset($_POST['product_id'])) {
    $product_id = intval($_POST['product_id']);
} elseif (isset($_GET['product_id'])) {
    $product_id = intval($_GET['product_id']);
} elseif (isset($_GET['id'])) {
    $product_id = intval($_GET['id']);
}

$qty = isset($_POST['quantity']) ? max(1, intval($_POST['quantity'])) : 1;

if ($user_id > 0 && $product_id > 0) {
    $prod_stmt = $conn->prepare("SELECT id, quantity FROM products WHERE id = ? LIMIT 1");
    $prod_stmt->bind_param("i", $product_id);
    $prod_stmt->execute();
    $product = $prod_stmt->get_result()->fetch_assoc();
    $prod_stmt->close();

    if ($product && intval($product['quantity']) > 0) {
        $available_stock = intval($product['quantity']);

        $check_stmt = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ? LIMIT 1");
        $check_stmt->bind_param("ii", $user_id, $product_id);
        $check_stmt->execute();
        $existing = $check_stmt->get_result()->fetch_assoc();
        $check_stmt->close();

        if ($existing) {
            $new_qty = min($available_stock, intval($existing['quantity']) + $qty);
            $upd_stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
            $upd_stmt->bind_param("ii", $new_qty, $existing['id']);
            $upd_stmt->execute();
            $upd_stmt->close();
        } else {
            $insert_qty = min($available_stock, $qty);
            $ins_stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
            $ins_stmt->bind_param("iii", $user_id, $product_id, $insert_qty);
            $ins_stmt->execute();
            $ins_stmt->close();
        }

        $conn->close();
        header("Location: cart.php?msg=added");
        exit();
    } else {
        $conn->close();
        header("Location: cart.php?msg=out_of_stock");
        exit();
    }
}

$conn->close();
header("Location: welcome_user.php");
exit();
?>
