<?php

if (!function_exists('dd')) {
    function dd($value)
    {
        var_dump("<pre>$value</pre>");
        die(1);
    }
}

function checkUserAddress($userID, $addressID)
{
    require "connection.php";

    $sql = "SELECT * FROM user_address WHERE user_id = ? and address_id = ?";
    $query = $conn->prepare($sql);
    $query->bind_param('ii', $userID, $addressID);
    $query->execute();
    $result = $query->get_result();

    if ($result && $result->num_rows > 0) {
        return true;
    } else {
        return false;
    }
}

function clearUserAddressDefaults($userID)
{
    require "connection.php";

    $updateSql = "UPDATE user_address SET is_default = 0 WHERE user_id = ?";
    $updateQuery = $conn->prepare($updateSql);
    $updateQuery->bind_param("i", $userID);
    $updateQuery->execute();

    if ($updateQuery) {
        return true;
    } else {
        return false;
    }
}