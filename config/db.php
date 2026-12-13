<?php
// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'impacto_social');

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['success' => false, 'error' => 'Error de conexión a la base de datos: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    // Exige la sesión completa que crea api/auth.php, para no confundirse con la
    // sesión de otra app que comparta la cookie en el mismo localhost.
    return isset($_SESSION['user_id'], $_SESSION['user_nombre'], $_SESSION['user_email'], $_SESSION['user_rol']);
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    return [
        'id'      => $_SESSION['user_id'],
        'nombre'  => $_SESSION['user_nombre'],
        'email'   => $_SESSION['user_email'],
        'rol'     => $_SESSION['user_rol'],
        'initials'=> $_SESSION['user_initials'] ?? '',
        'color'   => $_SESSION['user_color'] ?? '#2563eb',
        'foto'    => $_SESSION['user_foto'] ?? null,
    ];
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function hasRole($role) {
    if (!isLoggedIn()) return false;
    $roles = ['usuario' => 1, 'admin' => 2, 'superadmin' => 3];
    $userRole = $_SESSION['user_rol'] ?? 'usuario';
    return ($roles[$userRole] ?? 0) >= ($roles[$role] ?? 0);
}

function jsonResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
