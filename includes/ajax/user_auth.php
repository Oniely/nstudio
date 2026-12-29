<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require '../redirect.php';
require '../connection.php';

if (isset($_GET['username']) && $_GET['username'] != "") {
    $username = $_GET['username'];
    $query = $conn->prepare("SELECT id FROM site_user WHERE username = ?");
    $query->bind_param('s', $username);
    $query->execute();
    $result = $query->get_result();

    if ($result && $result->num_rows > 0) {
        echo "true";
    } else {
        echo "false";
    }
}

if (isset($_GET['email']) && $_GET['email'] != "") {
    $email = $_GET['email'];
    $query = $conn->prepare("SELECT id FROM site_user WHERE email = ?");
    $query->bind_param('s', $email);
    $query->execute();
    $result = $query->get_result();

    if ($result && $result->num_rows > 0) {
        echo "true";
    } else {
        echo "false";
    }
}
