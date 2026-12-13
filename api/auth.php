<?php
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'login':
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        if (!$email || !$password) {
            jsonResponse(['success'=>false,'error'=>'Correo y contraseña son requeridos.'], 400);
        }
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM usuarios WHERE email = ? AND activo = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password'])) {
            jsonResponse(['success'=>false,'error'=>'Correo electrónico o contraseña incorrectos.'], 401);
        }
        $_SESSION['user_id']       = $user['id'];
        $_SESSION['user_nombre']   = $user['nombre'];
        $_SESSION['user_email']    = $user['email'];
        $_SESSION['user_rol']      = $user['rol'];
        $_SESSION['user_initials'] = $user['iniciales'];
        $_SESSION['user_color']    = $user['color'];
        $_SESSION['user_foto']     = $user['foto'] ?? null;
        jsonResponse(['success'=>true,'user'=>['nombre'=>$user['nombre'],'rol'=>$user['rol']]]);

    case 'register':
        $nombre   = trim($_POST['nombre'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';
        $errors = [];
        if (!$nombre) $errors[] = 'El nombre completo es requerido.';
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Ingresa un correo electrónico válido.';
        if (strlen($password) < 6) $errors[] = 'La contraseña debe tener al menos 6 caracteres.';
        if ($password !== $confirm) $errors[] = 'Las contraseñas no coinciden.';
        if ($errors) jsonResponse(['success'=>false,'error'=>implode(' ',$errors)], 400);
        $db = getDB();
        $stmt = $db->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) jsonResponse(['success'=>false,'error'=>'Este correo ya está registrado. Intenta iniciar sesión.'], 409);
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $words = explode(' ', $nombre);
        $initials = strtoupper(substr($words[0],0,1) . (isset($words[1]) ? substr($words[1],0,1) : ''));
        $colors = ['#2563eb','#7c3aed','#059669','#f97316','#0891b2','#ec4899'];
        $color = $colors[array_rand($colors)];
        $stmt = $db->prepare("INSERT INTO usuarios (nombre,email,password,rol,iniciales,color) VALUES (?,?,?,'usuario',?,?)");
        $stmt->execute([$nombre, $email, $hash, $initials, $color]);
        $userId = $db->lastInsertId();
        $_SESSION['user_id']       = $userId;
        $_SESSION['user_nombre']   = $nombre;
        $_SESSION['user_email']    = $email;
        $_SESSION['user_rol']      = 'usuario';
        $_SESSION['user_initials'] = $initials;
        $_SESSION['user_color']    = $color;
        $_SESSION['user_foto']     = null;
        jsonResponse(['success'=>true]);

    case 'logout':
        session_destroy();
        jsonResponse(['success'=>true]);

    default:
        jsonResponse(['success'=>false,'error'=>'Acción no válida.'], 400);
}
