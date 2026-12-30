<?php
require_once(__DIR__ . '/DB.php');

function getAllFoods() {
    return dbFetchAll("SELECT * FROM foods ORDER BY id ASC");
}

function getAvailableFoods() {
    return dbFetchAll("SELECT * FROM foods WHERE availability = 'Available' ORDER BY id ASC");
}

function getFoodById($id) {
    $id = (int)$id;
    return dbFetchOne("SELECT * FROM foods WHERE id = $id");
}

function getFoodByCodeOrName($key) {
    $needle = dbEscape(trim($key));
    return dbFetchOne("SELECT * FROM foods WHERE LOWER(food_code) = LOWER('$needle') OR LOWER(name) = LOWER('$needle') LIMIT 1");
}

function searchFoods($query, $onlyAvailable = false) {
    $q = strtolower(trim($query));
    $sql = "SELECT * FROM foods WHERE 1 = 1";
    if ($onlyAvailable) {
        $sql .= " AND availability = 'Available'";
    }
    if ($q !== '') {
        $like = dbLike($q);
        $sql .= " AND LOWER(CONCAT_WS(' ', food_code, name, category, price, availability)) LIKE '$like'";
    }
    $sql .= " ORDER BY id ASC";
    return dbFetchAll($sql);
}

function saveFood($data) {
    $code = trim($data['food_code'] ?? '');
    if ($code === '') {
        $code = dbNextCode('foods', 'food_code', 'MENU-', 1, 2);
    }
    $codeSql = dbEscape($code);
    $name = dbEscape(trim($data['name']));
    $category = dbEscape(trim($data['category']));
    $price = number_format(round((float)$data['price'], 2), 2, '.', '');
    $availability = dbEscape(trim($data['availability'] ?? 'Available'));

    $id = dbInsert(
        "INSERT INTO foods (food_code, name, category, price, availability) VALUES ('$codeSql', '$name', '$category', $price, '$availability')"
    );
    return $id ? getFoodById($id) : null;
}

function updateFood($id, $data) {
    $id = (int)$id;
    $name = dbEscape(trim($data['name']));
    $category = dbEscape(trim($data['category']));
    $price = number_format(round((float)$data['price'], 2), 2, '.', '');
    $availability = dbEscape(trim($data['availability']));
    $sql = "UPDATE foods SET name = '$name', category = '$category', price = $price, availability = '$availability' WHERE id = $id";
    return dbExecute($sql) !== false;
}

function deleteFood($id) {
    $id = (int)$id;
    return dbExecute("DELETE FROM foods WHERE id = $id") !== false;
}

function countFoods() {
    $row = dbFetchOne("SELECT COUNT(*) AS total FROM foods");
    return $row ? (int)$row['total'] : 0;
}
?>
