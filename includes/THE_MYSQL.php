<?php

require_once 'THE_CONNECTION.php';

class Mysql extends Database
{

    public function getConnection()
    {
        return $this->connectDB();
    }

    public function select($query, $params = [])
    {
        try {
            $stmt = $this->getConnection()->prepare($query);
            $stmt->execute($params);
            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($result)) {
                return null;
            }

            return $result;
        } catch (PDOException $e) {
            error_log('Query failed: ' . $e->getMessage());
            return null;
        }
    }

    const ALLOWED_COLUMNS = [
        'site_user' => ['id', 'username', 'email'],
        'cart_tbl' => ['user_id', 'product_item_id'],
        'product_tbl' => ['product_id', 'product_category', 'keywords'],
        'product_item' => ['id', 'product_id'],
    ];
    // One in-stock item per product colour, so product grids show each colour once.
    const FIRST_ITEM_PER_COLOUR = "SELECT MIN(id) FROM product_item WHERE quantity > 0 GROUP BY product_id, colour_id";
    const ALLOWED_OPERATORS = ['=', '<>', '<', '>', '<=', '>=', 'LIKE'];

    private function whereClause($tableName, $rowName, $operator)
    {
        $operator = strtoupper(trim($operator));
        if (!in_array($rowName, self::ALLOWED_COLUMNS[$tableName] ?? [], true) || !in_array($operator, self::ALLOWED_OPERATORS, true)) {
            throw new InvalidArgumentException("Query on {$tableName}.{$rowName} is not allowed.");
        }
        return "SELECT * FROM `{$tableName}` WHERE `{$rowName}` {$operator} :value";
    }

    public function selectWhere($tableName, $rowName, $operator, $value, $valueType)
    {
        $sqlQuery = $this->whereClause($tableName, $rowName, $operator);

        $stmt = $this->getConnection()->prepare($sqlQuery);

        if ($valueType == 'int') {
            $stmt->bindValue(':value', $value, PDO::PARAM_INT);
        } elseif ($valueType == 'string' || $valueType == "str") {
            $stmt->bindValue(':value', $value, PDO::PARAM_STR);
        }

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function insert($query, $params = [])
    {
        $stmt = $this->getConnection()->prepare($query);
        return $stmt->execute($params);
    }

    public function update($query, $params = [])
    {
        // the same function as insert
        return $this->insert($query, $params);
    }

    public function delete($query, $params = [])
    {
        // the same function as insert
        return $this->insert($query, $params);
    }

    public function countRows($query, $params = [])
    {
        $stmt = $this->getConnection()->prepare($query);
        $stmt->execute($params);
        $rowCount = $stmt->rowCount();
        return $rowCount;
    }

    public function countRowsWhere($tableName, $rowName, $operator, $value, $valueType)
    {
        $sqlQuery = $this->whereClause($tableName, $rowName, $operator);

        $stmt = $this->getConnection()->prepare($sqlQuery);

        if ($valueType == 'int') {
            $stmt->bindValue(':value', $value, PDO::PARAM_INT);
        } elseif ($valueType == 'string' || $valueType == "str") {
            $stmt->bindValue(':value', $value, PDO::PARAM_STR);
        }

        $stmt->execute();
        $rowCount = $stmt->rowCount();
        return $rowCount > 0 ? $rowCount : "";
    }

    public function getCategoryProducts($category, $newOnly = false, $limit = 20)
    {
        $initialQuery =
            "SELECT
                product_tbl.*,
                product_item.*
            FROM
                product_tbl
            JOIN 
                product_item ON product_tbl.product_id = product_item.product_id
            WHERE
                product_tbl.product_category = ?";

        if ($newOnly == true) {
            $initialQuery .= " AND product_tbl.product_new = 1 ";
        }

        $byQuery = " AND product_item.id IN (" . self::FIRST_ITEM_PER_COLOUR . ") ORDER BY RAND() LIMIT " . (int) $limit;
        $sqlQuery = $initialQuery .= $byQuery;

        return $this->select($sqlQuery, [$category]);
    }

    public function getColorButtons($product_id)
    {

        $sqlQuery =
            "SELECT DISTINCT 
                product_item.product_id, 
                product_item.colour_id, 
                colour.colour_value, 
                colour.hex_code 
            FROM colour 
            JOIN product_item 
            WHERE colour.id = product_item.colour_id 
            AND product_item.product_id = ?";

        return $this->select($sqlQuery, [$product_id]);
    }

    public function getSearchProducts($keyword, $type_id = null)
    {

        $key = "%$keyword%";
        $category = $keyword;

        $initialQuery =
            "SELECT
                product_tbl.*,
                product_item.*
            FROM
                product_tbl
            JOIN
                product_item ON product_tbl.product_id = product_item.product_id
            ";

        if ($type_id == null || $type_id < 1) {
            $initialQuery .= " WHERE product_tbl.keywords LIKE ? ";
        } else {
            $initialQuery .= " WHERE product_tbl.product_type_id = ? AND product_tbl.product_category = ? ";
        }

        $byQuery = " AND product_item.id IN (" . self::FIRST_ITEM_PER_COLOUR . ") ORDER BY RAND()";
        $sqlQuery = $initialQuery .= $byQuery;

        if ($type_id == null || $type_id < 1) {
            return $this->select($sqlQuery, [$key]);
        } else {
            return $this->select($sqlQuery, [$type_id, $category]);
        }
    }

    public function getShowCaseProducts()
    {
        $sqlQuery =
            "SELECT *
            FROM product_item
            WHERE id IN (SELECT MIN(id) FROM product_item WHERE quantity > 0 GROUP BY product_id)
            ORDER BY RAND() LIMIT 4";

        return $this->select($sqlQuery);
    }

    public function countCategoryRows($category, $newOnly = false)
    {
        $initialQuery =
            "SELECT
                product_tbl.*,
                product_item.*
            FROM
                product_tbl
            JOIN 
                product_item ON product_tbl.product_id = product_item.product_id
            WHERE
                product_tbl.product_category = ?";

        if ($newOnly == true) {
            $initialQuery .= " AND product_tbl.product_new = 1 ";
        }
        $byQuery = " AND product_item.id IN (" . self::FIRST_ITEM_PER_COLOUR . ")";
        $sqlQuery = $initialQuery .= $byQuery;

        $stmt = $this->getConnection()->prepare($sqlQuery);
        $stmt->execute([$category]);

        $rowCount = $stmt->rowCount();
        return $rowCount;
    }

    public function getCategoryCount($category)
    {
        $sqlQuery =
            "SELECT DISTINCT
                product_type.*,
                product_tbl.product_category category
            FROM
                product_type
            JOIN 
                product_tbl ON product_tbl.product_category = ?
            AND 
                product_tbl.product_type_id = product_type.id";

        return $this->countRows($sqlQuery, [$category]);
    }

    public function getCategoryLinks($category)
    {
        $sqlQuery =
            "SELECT DISTINCT
                product_type.*,
                product_tbl.product_category category
            FROM
                product_type
            JOIN 
                product_tbl ON product_tbl.product_category = ?
            JOIN 
                product_item ON product_tbl.product_id = product_item.product_id
            AND 
                product_tbl.product_type_id = product_type.id";

        return $this->select($sqlQuery, [$category]);
    }

    public function getCartProducts($userID)
    {
        $sqlQuery =
            "SELECT cart_tbl.user_id, cart_tbl.product_item_id, cart_tbl.quantity cart_quantity, product_item.*, product_tbl.product_price price, colour.colour_value, size.size_value, product_tbl.product_name
            FROM cart_tbl
            JOIN product_item
            JOIN product_tbl ON product_item.product_id = product_tbl.product_id
            JOIN colour ON product_item.colour_id = colour.id
            JOIN size ON product_item.size_id = size.id
            WHERE cart_tbl.product_item_id = product_item.id
            AND cart_tbl.user_id = ?";

        return $this->select($sqlQuery, [$userID]);
    }

    public function getProduct($product_id, $colour_id)
    {
        $sqlQuery =
            "SELECT
                product_tbl.*,
                product_item.*
            FROM
                product_item
            JOIN 
                product_tbl ON product_item.product_id = product_tbl.product_id
            JOIN 
                size ON product_item.size_id = size.id
            JOIN 
                colour ON product_item.colour_id = colour.id
            WHERE
                product_item.product_id = ?
            AND 
                product_item.colour_id = ?";

        return $this->select($sqlQuery, [$product_id, $colour_id]);
    }

    public function getProductAvailableColor($product_id)
    {
        $sqlQuery =
            "SELECT DISTINCT
                product_item.product_id,
                product_item.colour_id,
                colour.colour_value,
                colour.hex_code
            FROM
                colour
            JOIN 
                product_item
            WHERE
                colour.id = product_item.colour_id
            AND 
                product_item.quantity > 0
            AND    
                product_item.product_id = ?";

        return $this->select($sqlQuery, [$product_id]);
    }

    public function getAllSizes()
    {
        $sqlQuery = "SELECT * FROM size";
        return $this->select($sqlQuery);
    }

    public function getProductAvailableSize($product_id, $colour_id)
    {
        $sqlQuery =
            "SELECT DISTINCT
            size.*,
            product_item.product_id
          FROM
            size
            JOIN product_item
          WHERE
            size.id = product_item.size_id
            AND product_item.quantity > 0
            AND product_item.product_id = ?
            AND product_item.colour_id = ?";

        return $this->select($sqlQuery, [$product_id, $colour_id]);
    }

    public function getProductItemQuantity($product_item_id)
    {
        $sqlQuery =  "SELECT quantity FROM product_item WHERE id = ?";
        $result = $this->select($sqlQuery, [$product_item_id]);

        if ($result[0] == null || $result[0]['quantity'] == 0) {
            return 0;
        }

        return $result[0]['quantity'];
    }

    public function getCheckoutProducts($userID)
    {
        $sqlQuery =
            "SELECT
                cart_tbl.user_id,
                cart_tbl.product_item_id,
                cart_tbl.quantity cart_quantity,
                product_item.*,
                product_tbl.product_price price,
                colour.colour_value,
                size.size_value,
                product_tbl.product_name
            FROM
                cart_tbl
            JOIN 
                product_item
            JOIN 
                product_tbl ON product_item.product_id = product_tbl.product_id
            JOIN 
                colour ON product_item.colour_id = colour.id
            JOIN 
                size ON product_item.size_id = size.id
            WHERE
                cart_tbl.product_item_id = product_item.id
            AND 
                cart_tbl.user_id = ?";

        return $this->select($sqlQuery, [$userID]);
    }

    public function getBuyNowProduct($product_id, $colour_id, $size_id)
    {
        $sql = "SELECT
        product_item.*,
        product_item.id product_item_id,
        colour.id colour_id,
        colour.colour_value,
        size.size_value,
        product_tbl.product_id,
        product_tbl.product_name,
        product_tbl.product_price price
        FROM
        product_item
        INNER JOIN product_tbl ON product_item.product_id = product_tbl.product_id
        INNER JOIN colour ON product_item.colour_id = colour.id
        INNER JOIN size ON product_item.size_id = size.id
        WHERE
        product_item.product_id = ?
        AND product_item.colour_id = ?
        AND product_item.size_id = ?";

        return $this->select($sql, [$product_id, $colour_id, $size_id]);
    }

    public function checkDefaultAddress($userID)
    {
        $sql = "SELECT * FROM user_address WHERE user_id = ? AND is_default = 1";
        $result = $this->select($sql, [$userID]);

        if ($result) {
            $row = $result[0];
            return $row['address_id'];
        } else {
            return false;
        }
    }
}
