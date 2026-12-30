<?php

// Database connection settings (XAMPP default: user root, empty password)
const DB_HOST = '127.0.0.1';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'rms_mvc';

function db() {
    static $conn = null;
    if ($conn === null) {
        $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if (!$conn) {
            die('Database connection failed: ' . mysqli_connect_error());
        }
        mysqli_set_charset($conn, 'utf8mb4');
    }
    return $conn;
}

// Escape a value before placing it inside a direct SQL statement.
function dbEscape($value) {
    return mysqli_real_escape_string(db(), (string)$value);
}

// Run a direct (unprepared) query with mysqli_query.
function dbQuery($sql) {
    $result = mysqli_query(db(), $sql);
    if ($result === false) {
        error_log('MySQL error: ' . mysqli_error(db()) . ' | SQL: ' . $sql);
    }
    return $result;
}

function dbFetchAll($sql) {
    $result = dbQuery($sql);
    if (!($result instanceof mysqli_result)) {
        return array();
    }
    $rows = array();
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    mysqli_free_result($result);
    return $rows;
}

function dbFetchOne($sql) {
    $result = dbQuery($sql);
    if (!($result instanceof mysqli_result)) {
        return null;
    }
    $row = mysqli_fetch_assoc($result);
    mysqli_free_result($result);
    return $row ? $row : null;
}

function dbExecute($sql) {
    $result = dbQuery($sql);
    return $result === false ? false : mysqli_affected_rows(db());
}

function dbInsert($sql) {
    $result = dbQuery($sql);
    return $result === false ? false : mysqli_insert_id(db());
}

// Build an escaped %LIKE% pattern.
function dbLike($text) {
    $escaped = dbEscape($text);
    $escaped = str_replace(array('%', '_'), array('\\%', '\\_'), $escaped);
    return '%' . $escaped . '%';
}

// Generate the next code such as CUST-104, ORD-504, INV-504, MENU-09, U009.
function dbNextCode($table, $column, $prefix, $startNumber, $padLength = 0) {
    $allowed = array(
        'users' => array('user_code'),
        'customers' => array('customer_code'),
        'foods' => array('food_code'),
        'orders' => array('order_code'),
        'invoices' => array('slip_id')
    );
    if (!isset($allowed[$table]) || !in_array($column, $allowed[$table], true)) {
        return $prefix . $startNumber;
    }

    $prefixSql = dbEscape($prefix);
    $rows = dbFetchAll("SELECT $column AS code FROM $table WHERE $column LIKE '{$prefixSql}%'");
    $max = $startNumber - 1;
    foreach ($rows as $row) {
        $val = (string)$row['code'];
        if (stripos($val, $prefix) === 0) {
            $suffix = substr($val, strlen($prefix));
            if (ctype_digit($suffix)) {
                $num = (int)$suffix;
                if ($num > $max) {
                    $max = $num;
                }
            }
        }
    }
    $next = $max + 1;
    return $padLength > 0 ? $prefix . str_pad((string)$next, $padLength, '0', STR_PAD_LEFT) : $prefix . $next;
}
?>
