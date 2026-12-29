<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require "../includes/connection.php";
require "../includes/THE_FUNCTIONS.php";

if (isset($_SESSION["id"]) && $_SESSION["id"] !== "") {
    $userID = $_SESSION["id"];
} else {
    header('Location: ' . base_path('login.php'));
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["pay"])) {
    // GET DATA FROM FORM
    $fname = $_POST['fname'];
    $lname = $_POST['lname'];
    $email = $_POST['email'];
    $street_name = $_POST['street_name'];
    $pcode = $_POST['pcode'];
    $city = $_POST['city'];
    $province = $_POST['province'];
    $country = $_POST['country'];
    $contact_number = $_POST['contact_number'];
    // GET PAYMENT METHOD
    $payment_method = $_POST['payment_method'] ?? '';
    if (!in_array($payment_method, ['CASH ON DELIVERY', 'GCASH', 'CREDIT CARD'], true)) {
        $payment_method = 'CASH ON DELIVERY';
    }

    // CHECK IF ADDRESS ALREADY EXISTS
    $sql = "SELECT * FROM address_tbl
            WHERE fname = ?
            AND lname = ?
            AND email = ?
            AND street_name LIKE CONCAT('%', ?, '%')
            AND postal_code = ?
            AND city = ?
            AND province = ?
            AND country = ?
            AND contact_number = ?";

    $query = $conn->prepare($sql);
    $query->bind_param("sssssssss", $fname, $lname, $email, $street_name, $pcode, $city, $province, $country, $contact_number);
    $query->execute();

    $result = $query->get_result();
    $row = $result->fetch_assoc();

    // IF RESULT IS NULL (non existent), INSERT NEW ADDRESS TO ADDRESS TBL
    if ($result && $result->num_rows < 1) {
        $sql = "INSERT INTO address_tbl (fname, lname, email, street_name, postal_code, city, province, country, contact_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $query = $conn->prepare($sql);
        $query->bind_param("sssssssss", $fname, $lname, $email, $street_name, $pcode, $city, $province, $country, $contact_number);
        $query->execute();

        $addressID = $conn->insert_id;
    } else {
        // IF ADDRESS EXISTS JUST GET THAT ADDRESS ID
        $addressID = $row['id'];
    }

    // IF SAVE ADDRESS IS CHECKED, SET AS DEFAULT AND LINK IT TO THE USER
    if (isset($_POST['save'])) {
        if ($query->affected_rows == 1) {
            if (clearUserAddressDefaults($userID)) {
                if (checkUserAddress($userID, $addressID)) {
                    $userAddSql = "UPDATE user_address SET is_default = 1 WHERE user_id = ? AND address_id = ?";
                    $userAddQuery = $conn->prepare($userAddSql);
                    $userAddQuery->bind_param("ii", $userID, $addressID);
                    $userAddQuery->execute();
                } else {
                    $userAddSql = "INSERT INTO user_address (user_id, address_id, is_default) VALUES (?, ?, 1)";
                    $userAddQuery = $conn->prepare($userAddSql);
                    $userAddQuery->bind_param("ii", $userID, $addressID);
                    $userAddQuery->execute();
                }
            } else {
                echo "<script>alert('Failed to save address.')</script>";
            }
        }
    }

    // Assign variables
    $to_pay = "TO PAY";
    $total = $_SESSION['total'] ?? 0;
    $ordered_products = $_SESSION["product_items"] ?? [];
    if (empty($ordered_products)) {
        header('Location: ' . base_path('views/cart.php'));
        exit();
    }
    // Just Checking if quantity is greater is valid
    foreach ($ordered_products as $id => $product) {
        if (!$product['quantity'] > 0) {
            echo "<script>alert('Quantity is invalid must be 1 or more.')</script>";
            header('Location: ' . base_path('views/cart.php'));
            exit();
        }
    }

    // Order, order lines, stock and cart change together or not at all
    $outOfStock = false;
    $conn->begin_transaction();
    try {
        $shopQuery = $conn->prepare("INSERT INTO shop_order_tbl (user_id, payment_method, address_id, order_total, order_status) VALUES (?, ?, ?, ?, ?)");
        $shopQuery->bind_param("isids", $userID, $payment_method, $addressID, $total, $to_pay);
        $shopQuery->execute();
        $orderID = $conn->insert_id;

        $orderQuery = $conn->prepare("INSERT INTO order_line_tbl (product_item_id, order_id, quantity, price) VALUES (?, ?, ?, ?)");
        $stockQuery = $conn->prepare("UPDATE product_item SET quantity = quantity - ? WHERE id = ? AND quantity >= ?");
        foreach ($ordered_products as $id => $product) {
            $qty = (int) $product['quantity'];
            $stockQuery->bind_param("iii", $qty, $id, $qty);
            $stockQuery->execute();
            if ($stockQuery->affected_rows !== 1) {
                $outOfStock = true;
                break;
            }
            $orderQuery->bind_param("iiid", $id, $orderID, $qty, $product['price']);
            $orderQuery->execute();
        }

        if ($outOfStock) {
            $conn->rollback();
        } else {
            if (empty($_SESSION['BUYNOW'])) {
                $deleteCartQuery = $conn->prepare("DELETE FROM cart_tbl WHERE user_id = ?");
                $deleteCartQuery->bind_param("i", $userID);
                $deleteCartQuery->execute();
            }
            $conn->commit();
        }
    } catch (mysqli_sql_exception $ex) {
        $conn->rollback();
        error_log('Checkout failed: ' . $ex->getMessage());
        echo "<script>alert('Something went wrong placing your order. Please try again.'); location.href = " . json_encode(base_path('views/cart.php')) . ";</script>";
        exit();
    }

    if ($outOfStock) {
        echo "<script>alert('Sorry, one of the items in your order just went out of stock. Please review your cart.'); location.href = " . json_encode(base_path('views/cart.php')) . ";</script>";
        exit();
    }

    unset($_SESSION["BUYNOW"], $_SESSION["product_items"]);
    header('Location: ' . base_path('views/dashboard/purchases.php'));
    exit();
} else {
    header('Location: ' . base_path('views/cart.php'));
    exit();
}
