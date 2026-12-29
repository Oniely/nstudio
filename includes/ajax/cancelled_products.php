<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require "../connection.php";
require "../THE_DASHBOARD.php";

if (isset($_SESSION['id']) && $_SESSION['id'] !== "") {
    $userID = $_SESSION['id'];
} else {
    header('Location: ' . base_path('login.php'));
    exit;
}

echo showCancelledOrders($userID);
