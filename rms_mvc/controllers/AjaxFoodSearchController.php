<?php
require_once(__DIR__ . '/helpers.php');
require_once(__DIR__ . '/../models/Food.php');
requireAjaxRole('Customer');

$query = trim($_GET['q'] ?? '');
$foods = searchFoods($query, true);

$list = array();
foreach ($foods as $f) {
    $list[] = array(
        'food_code' => $f['food_code'],
        'name' => $f['name'],
        'category' => $f['category'],
        'price' => (float)$f['price'],
        'availability' => $f['availability']
    );
}

jsonResponse(array(
    'ok' => true,
    'query' => $query,
    'count' => count($list),
    'foods' => $list
));
?>
