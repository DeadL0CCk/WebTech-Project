<?php
require_once(__DIR__ . '/DB.php');

function getAllUsers() {
    return dbFetchAll("SELECT * FROM users ORDER BY id ASC");
}

function getUserById($id) {
    $id = (int)$id;
    return dbFetchOne("SELECT * FROM users WHERE id = $id");
}

function findUserByLogin($loginId) {
    $needle = dbEscape(strtolower(trim($loginId)));
    return dbFetchOne(
        "SELECT * FROM users WHERE LOWER(username) = '$needle' OR LOWER(user_code) = '$needle' OR LOWER(email) = '$needle' OR LOWER(phone) = '$needle' LIMIT 1"
    );
}

function credentialsMatch($loginId, $password) {
    $user = findUserByLogin($loginId);
    if (!$user || ($user['status'] ?? 'Active') !== 'Active') {
        return null;
    }
    if (password_verify($password, $user['password'])) {
        return $user;
    }
    return null;
}

function searchUsers($query) {
    $q = strtolower(trim($query));
    if ($q === '') {
        return getAllUsers();
    }
    $like = dbLike($q);
    return dbFetchAll(
        "SELECT * FROM users WHERE LOWER(CONCAT_WS(' ', user_code, username, full_name, email, phone, role, status, outlet)) LIKE '$like' ORDER BY id ASC"
    );
}

function saveUser($data) {
    $userCode = trim($data['user_code'] ?? '');
    if ($userCode === '') {
        $userCode = dbNextCode('users', 'user_code', 'U', 1, 3);
    }
    $userCodeSql = dbEscape($userCode);
    $username = dbEscape(trim($data['username'] ?? $userCode));
    $fullName = dbEscape(trim($data['full_name'] ?? ''));
    $email = dbEscape(trim($data['email'] ?? ''));
    $phone = dbEscape(trim($data['phone'] ?? ''));
    $role = dbEscape(trim($data['role'] ?? 'Customer'));
    $outlet = dbEscape(trim($data['outlet'] ?? 'Gulshan'));
    $status = dbEscape(trim($data['status'] ?? 'Active'));
    $customerCode = dbEscape(trim($data['customer_code'] ?? ''));
    $passwordHash = dbEscape(password_hash($data['password'], PASSWORD_DEFAULT));

    $id = dbInsert(
        "INSERT INTO users (user_code, username, full_name, email, phone, role, outlet, status, customer_code, password) VALUES ('$userCodeSql', '$username', '$fullName', '$email', '$phone', '$role', '$outlet', '$status', '$customerCode', '$passwordHash')"
    );
    return $id ? getUserById($id) : null;
}

function updateUser($id, $data) {
    $id = (int)$id;
    $fullName = dbEscape(trim($data['full_name']));
    $email = dbEscape(trim($data['email']));
    $phone = dbEscape(trim($data['phone']));
    $role = dbEscape(trim($data['role']));
    $outlet = dbEscape(trim($data['outlet']));
    $status = dbEscape(trim($data['status']));

    $sql = "UPDATE users SET full_name = '$fullName', email = '$email', phone = '$phone', role = '$role', outlet = '$outlet', status = '$status'";
    if (isset($data['password']) && $data['password'] !== '') {
        $hash = dbEscape(password_hash($data['password'], PASSWORD_DEFAULT));
        $sql .= ", password = '$hash'";
    }
    $sql .= " WHERE id = $id";
    return dbExecute($sql) !== false;
}

function deleteUser($id) {
    $id = (int)$id;
    return dbExecute("DELETE FROM users WHERE id = $id") !== false;
}

function countUsers() {
    $row = dbFetchOne("SELECT COUNT(*) AS total FROM users");
    return $row ? (int)$row['total'] : 0;
}
?>
