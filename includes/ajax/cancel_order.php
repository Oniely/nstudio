<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require "../connection.php";

if (isset($_SESSION['id']) && $_SESSION['id'] !== "") {
    $userID = $_SESSION['id'];
} else {
    header('Location: ' . base_path('login.php'));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    if (isset($_POST['orderID'])) {
        $order_id = (int) $_POST['orderID'];
        $cancel = "CANCELLED";

        // Claim the order first so a double click can't restore stock twice
        $conn->begin_transaction();
        try {
            $claim = $conn->prepare("UPDATE shop_order_tbl SET order_status = ? WHERE id = ? AND user_id = ? AND order_status = 'TO PAY'");
            $claim->bind_param('sii', $cancel, $order_id, $userID);
            $claim->execute();

            if ($claim->affected_rows !== 1) {
                $conn->rollback();
                echo "ERROR";
                exit();
            }

            $restore = $conn->prepare("UPDATE product_item JOIN order_line_tbl ON order_line_tbl.product_item_id = product_item.id SET product_item.quantity = product_item.quantity + order_line_tbl.quantity WHERE order_line_tbl.order_id = ?");
            $restore->bind_param('i', $order_id);
            $restore->execute();

            $conn->commit();
            echo "SUCCESS";
        } catch (mysqli_sql_exception $ex) {
            $conn->rollback();
            error_log('Cancel order failed: ' . $ex->getMessage());
            echo "ERROR";
        }
    } else {
        echo "ERROR";
    }
} else {
    echo "ERROR";
}
