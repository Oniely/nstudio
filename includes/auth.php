<?php

if (!function_exists('dd')) {
    function dd($value)
    {
        var_dump("<pre>$value</pre>");
        die(1);
    }
}

function hash_password($passw)
{
    $options = [
        'cost' => 12
    ];
    $hashedPassword = password_hash($passw, PASSWORD_BCRYPT, $options);

    return $hashedPassword;
}

function loginAuth($usernameEmail, $password)
{
    require "connection.php";

    $column = filter_var($usernameEmail, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
    $query = $conn->prepare("SELECT * FROM site_user WHERE $column = ?");
    $query->bind_param('s', $usernameEmail);
    $query->execute();
    $result = $query->get_result();

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();

        if ($row[$column] === $usernameEmail && password_verify($password, $row["password"])) {
            $_SESSION['id'] = $row['id'];
            return true;
        } else {
            unset($_SESSION["id"]);
            return false;
        }
    } else {
        unset($_SESSION["id"]);
        return false;
    }
}

function signUpAuth($fname, $lname, $contact, $username, $email, $password)
{
    require "connection.php";

    $query = $conn->prepare("SELECT * FROM site_user WHERE username = ? OR email = ?");
    $query->bind_param('ss', $username, $email);
    $query->execute();
    $result = $query->get_result();

    if ($result && $result->num_rows > 0) {
        return false;
    }

    $hashedPass = hash_password($password);

    $insertSql = "INSERT INTO site_user (fname, lname, contact_number, username, email, password) VALUES (?, ?, ?, ?, ?, ?)";
    $query = $conn->prepare($insertSql);
    $query->bind_param("ssssss", $fname, $lname, $contact, $username, $email, $hashedPass);
    $query->execute();

    if ($query->affected_rows > 0) {
        return true;
    } else {
        return false;
    }
}

function updateUserStatus($userID, $status)
{
    require "connection.php";

    $status = intval($status);
    $query = $conn->prepare("UPDATE site_user SET status = ?, token = DEFAULT WHERE id = ?");
    $query->bind_param('ii', $status, $userID);

    return $query->execute();
}

function checkEmail($email)
{
    require "connection.php";

    $query = $conn->prepare("SELECT id FROM site_user WHERE email = ?");
    $query->bind_param('s', $email);
    $query->execute();
    $result = $query->get_result();

    if ($result && $result->num_rows > 0) {
        return true;
    } else {
        return false;
    }
}
