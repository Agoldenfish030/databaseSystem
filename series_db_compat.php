<?php
// 沿用 load_db.php 建立的連線，不重複連線。
function g3Rows($conn, $sql, $types = '', $args = []) {
    $stmt = $conn->prepare($sql);
    if ($conn instanceof PDO) {
        foreach ($args as $i => $value) {
            $stmt->bindValue($i + 1, $value, $types[$i] === 'i' ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        try {
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } finally {
            $stmt->closeCursor();
        }
    }
    if ($args) $stmt->bind_param($types, ...$args);
    $stmt->execute();
    try {
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        while ($stmt->more_results() && $stmt->next_result()) {
            if ($extra = $stmt->get_result()) $extra->free();
        }
        return $rows;
    } finally {
        $stmt->close();
    }
}
function g3Errno($e) {
    return $e instanceof PDOException ? (int)($e->errorInfo[1] ?? $e->getCode()) : $e->getCode();
}
if ($conn instanceof PDO) $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
