<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require '../connection.php';

if (isset($_GET["keywords"])) {
    $keywords = $_GET["keywords"];

    $sql = 
        "SELECT DISTINCT
            product_tbl.keywords
        FROM
            product_tbl
        JOIN
            product_item ON product_tbl.product_id = product_item.product_id WHERE keywords LIKE CONCAT('%', ?, '%')";
    $query = $conn->prepare($sql);
    $query->bind_param('s', $keywords);
    $query->execute();
    $result = $query->get_result();

    $suggestions = [];

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            if (stripos($row['keywords'], ',') !== false) {
                $keywordsArr = explode(",", $row['keywords']);
                $pattern = "/\b" . preg_quote($keywords, '/') . "\w*/i";

                foreach ($keywordsArr as $keyword) {
                    if (preg_match($pattern, $keyword)) {
                        $suggestions[] = trim($keyword);
                    }
                }
            } else {
                $suggestions[] = $row['keywords'];
            }
        }
    }
    header('Content-Type: application/json');
    echo json_encode(array_values(array_unique($suggestions)));
}
