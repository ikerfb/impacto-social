<?php
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$db = getDB();

function getOrCreateAdminLider($db, $userId) {
    $stmt = $db->prepare("SELECT id FROM lideres WHERE usuario_id=?");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if ($row) return $row['id'];
    $stmt = $db->prepare("SELECT nombre, iniciales, color FROM usuarios WHERE id=?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user) return null;
    $db->prepare("INSERT INTO lideres (nombre, iniciales, color, usuario_id) VALUES (?,?,?,?)")
       ->execute([$user['nombre'], $user['iniciales'], $user['color'], $userId]);
    return $db->lastInsertId();
}

// Ensure approval state column exists
try { $db->exec("ALTER TABLE inscripciones ADD COLUMN estado ENUM('Pendiente','Aprobado') NOT NULL DEFAULT 'Aprobado'"); } catch(PDOException $e) {}

switch ($action) {
    case 'list':
        $ods    = $_GET['ods'] ?? '';
        $estado = $_GET['estado'] ?? '';
        $solo_activos = $_GET['solo_activos'] ?? '';
        $sql = "SELECT p.*, o.nombre as ods_nombre, o.color as ods_color, l.nombre as lider_nombre
                FROM proyectos p
                LEFT JOIN ods o ON p.ods_id = o.id
                LEFT JOIN lideres l ON p.lider_id = l.id
                WHERE p.estado != 'Descartado'";
        $params = [];
        if ($ods) { $sql .= " AND p.ods_id = ?"; $params[] = $ods; }
        if ($estado) { $sql .= " AND p.estado = ?"; $params[] = $estado; }
        if ($solo_activos) { $sql .= " AND p.estado = 'Activo'"; }
        $sql .= " ORDER BY p.created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        jsonResponse(['success'=>true,'data'=>$stmt->fetchAll()]);

    case 'get':
        $id = intval($_GET['id'] ?? 0);
        $stmt = $db->prepare("SELECT p.*, o.nombre as ods_nombre, o.color as ods_color, l.nombre as lider_nombre
                              FROM proyectos p
                              LEFT JOIN ods o ON p.ods_id = o.id
                              LEFT JOIN lideres l ON p.lider_id = l.id
                              WHERE p.id = ?");
        $stmt->execute([$id]);
        $project = $stmt->fetch();
        if (!$project) jsonResponse(['success'=>false,'error'=>'Proyecto no encontrado.'],404);
        // Check enrollment if logged in
        $enrolled = false;
        $enrollRole = '';
        if (isLoggedIn()) {
            $s2 = $db->prepare("SELECT rol_proyecto FROM inscripciones WHERE usuario_id = ? AND proyecto_id = ? AND estado = 'Aprobado'");
            $s2->execute([$_SESSION['user_id'], $id]);
            $insc = $s2->fetch();
            if ($insc) { $enrolled = true; $enrollRole = $insc['rol_proyecto']; }
        }
        $project['enrolled'] = $enrolled;
        $project['enroll_role'] = $enrollRole;
        $sm = $db->prepare("SELECT * FROM multimedia WHERE proyecto_id=? ORDER BY created_at DESC");
        $sm->execute([$id]);
        $project['multimedia'] = $sm->fetchAll();
        jsonResponse(['success'=>true,'data'=>$project]);

    case 'my_led_projects':
        if (!isLoggedIn() || !hasRole('admin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $stmt = $db->prepare("SELECT p.*, o.nombre as ods_nombre, o.color as ods_color,
                              l.nombre as lider_nombre, 'Líder' as rol_proyecto
                              FROM proyectos p
                              JOIN lideres l ON p.lider_id=l.id AND l.usuario_id=?
                              LEFT JOIN ods o ON p.ods_id=o.id
                              WHERE p.estado!='Descartado'
                              ORDER BY p.created_at DESC");
        $stmt->execute([$_SESSION['user_id']]);
        jsonResponse(['success'=>true,'data'=>$stmt->fetchAll()]);

    case 'create':
        if (!isLoggedIn() || !hasRole('admin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $nombre      = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $ods_id      = intval($_POST['ods_id'] ?? 0);
        // Admin (not superadmin) always creates in "En revisión" and auto-becomes leader
        if ($_SESSION['user_rol'] === 'admin') {
            $estado   = 'En revisión';
            $lider_id = getOrCreateAdminLider($db, $_SESSION['user_id']);
        } else {
            $estado   = $_POST['estado'] ?? 'Activo';
            $lider_id = intval($_POST['lider_id'] ?? 0) ?: null;
        }
        $temporada   = trim($_POST['temporada'] ?? '');
        $ubicacion   = trim($_POST['ubicacion'] ?? '');
        $usuarios_obj = intval($_POST['usuarios_objetivo'] ?? 0);
        $act_total   = intval($_POST['actividades_total'] ?? 0);
        $horas_meta  = intval($_POST['horas_meta'] ?? 0);
        $mat_meta    = intval($_POST['materiales_meta'] ?? 0);
        $fecha_inicio = $_POST['fecha_inicio'] ?: null;
        $fecha_fin   = $_POST['fecha_fin'] ?: null;
        if (!$nombre) jsonResponse(['success'=>false,'error'=>'El nombre es requerido.'],400);
        // generate codigo
        $stmt = $db->query("SELECT COUNT(*) FROM proyectos");
        $count = $stmt->fetchColumn() + 1;
        $codigo = 'PRJ-' . str_pad($count, 3, '0', STR_PAD_LEFT);
        $stmt = $db->prepare("INSERT INTO proyectos (codigo,nombre,descripcion,ods_id,estado,lider_id,temporada,ubicacion,usuarios_objetivo,actividades_total,horas_meta,materiales_meta,fecha_inicio,fecha_fin) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$codigo,$nombre,$descripcion,$ods_id,$estado,$lider_id,$temporada,$ubicacion,$usuarios_obj,$act_total,$horas_meta,$mat_meta,$fecha_inicio,$fecha_fin]);
        $newId = $db->lastInsertId();
        $db->prepare("INSERT INTO metricas (proyecto_id) VALUES (?)")->execute([$newId]);
        jsonResponse(['success'=>true,'id'=>$newId,'codigo'=>$codigo,'message'=>'Proyecto creado exitosamente.']);

    case 'update':
        if (!isLoggedIn() || !hasRole('admin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $id = intval($_POST['id'] ?? 0);
        $fields = ['nombre','descripcion','temporada','ubicacion','fecha_inicio','fecha_fin'];
        if (hasRole('superadmin')) $fields[] = 'estado';
        $intFields = ['ods_id','lider_id','usuarios_objetivo','actividades_total','horas_meta','materiales_meta','progreso','usuarios_actuales'];
        $set = [];
        $params = [];
        foreach ($fields as $f) {
            if (isset($_POST[$f])) { $set[] = "$f = ?"; $params[] = $_POST[$f]; }
        }
        foreach ($intFields as $f) {
            if (isset($_POST[$f])) { $set[] = "$f = ?"; $params[] = intval($_POST[$f]); }
        }
        if (!$set) jsonResponse(['success'=>false,'error'=>'Nada que actualizar.'],400);
        $params[] = $id;
        $db->prepare("UPDATE proyectos SET ".implode(',',$set)." WHERE id = ?")->execute($params);
        jsonResponse(['success'=>true,'message'=>'Proyecto actualizado.']);

    case 'approve':
        if (!isLoggedIn() || !hasRole('superadmin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $id = intval($_POST['id'] ?? 0);
        $db->prepare("UPDATE proyectos SET estado='Activo' WHERE id=? AND estado='En revisión'")->execute([$id]);
        jsonResponse(['success'=>true,'message'=>'Proyecto aprobado y publicado.']);

    case 'delete':
        if (!isLoggedIn() || !hasRole('superadmin')) jsonResponse(['success'=>false,'error'=>'Solo el Super Admin puede eliminar proyectos.'],403);
        $id = intval($_POST['id'] ?? 0);
        $motivo = trim($_POST['motivo'] ?? 'Eliminado por administrador');
        $db->prepare("UPDATE proyectos SET estado='Descartado', descartado_motivo=?, fecha_descarte=CURDATE() WHERE id=?")->execute([$motivo,$id]);
        jsonResponse(['success'=>true,'message'=>'Proyecto descartado.']);

    case 'restore':
        if (!isLoggedIn() || !hasRole('superadmin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $id = intval($_POST['id'] ?? 0);
        $db->prepare("UPDATE proyectos SET estado='Activo', descartado_motivo=NULL, fecha_descarte=NULL WHERE id=?")->execute([$id]);
        jsonResponse(['success'=>true,'message'=>'Proyecto restaurado.']);

    case 'delete_permanent':
        if (!isLoggedIn() || !hasRole('superadmin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $id = intval($_POST['id'] ?? 0);
        $db->prepare("DELETE FROM proyectos WHERE id=? AND estado='Descartado'")->execute([$id]);
        jsonResponse(['success'=>true,'message'=>'Proyecto eliminado permanentemente.']);

    case 'discarded':
        if (!isLoggedIn() || !hasRole('superadmin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $stmt = $db->prepare("SELECT p.*, o.nombre as ods_nombre, l.nombre as lider_nombre
                              FROM proyectos p
                              LEFT JOIN ods o ON p.ods_id=o.id
                              LEFT JOIN lideres l ON p.lider_id=l.id
                              WHERE p.estado='Descartado' ORDER BY p.fecha_descarte DESC");
        $stmt->execute();
        jsonResponse(['success'=>true,'data'=>$stmt->fetchAll()]);

    case 'enroll':
        if (!isLoggedIn()) jsonResponse(['success'=>false,'error'=>'Debes iniciar sesión para inscribirte.'],401);
        $proyId = intval($_POST['proyecto_id'] ?? 0);
        $check = $db->prepare("SELECT id, estado FROM inscripciones WHERE usuario_id=? AND proyecto_id=?");
        $check->execute([$_SESSION['user_id'],$proyId]);
        $existing = $check->fetch();
        if ($existing) {
            if ($existing['estado'] === 'Pendiente') jsonResponse(['success'=>false,'error'=>'Ya tienes una solicitud pendiente para este proyecto.'],409);
            jsonResponse(['success'=>false,'error'=>'Ya estás inscrito en este proyecto.'],409);
        }
        $db->prepare("INSERT INTO inscripciones (usuario_id,proyecto_id,rol_proyecto,estado) VALUES (?,?,'Participante','Pendiente')")->execute([$_SESSION['user_id'],$proyId]);
        jsonResponse(['success'=>true,'message'=>'Solicitud enviada. El administrador revisará tu solicitud.','pending'=>true]);

    case 'approve_enroll':
        if (!isLoggedIn()||!hasRole('admin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $iid = intval($_POST['inscripcion_id'] ?? 0);
        $ins = $db->prepare("SELECT * FROM inscripciones WHERE id=?");
        $ins->execute([$iid]);
        $insc = $ins->fetch();
        if (!$insc) jsonResponse(['success'=>false,'error'=>'Solicitud no encontrada.'],404);
        if ($_SESSION['user_rol'] === 'admin') {
            $chk = $db->prepare("SELECT l.id FROM lideres l JOIN proyectos p ON p.lider_id=l.id WHERE p.id=? AND l.usuario_id=?");
            $chk->execute([$insc['proyecto_id'],$_SESSION['user_id']]);
            if (!$chk->fetch()) jsonResponse(['success'=>false,'error'=>'Sin permisos sobre este proyecto.'],403);
        }
        $db->prepare("UPDATE inscripciones SET estado='Aprobado' WHERE id=?")->execute([$iid]);
        $db->prepare("UPDATE proyectos SET usuarios_actuales=usuarios_actuales+1 WHERE id=?")->execute([$insc['proyecto_id']]);
        jsonResponse(['success'=>true,'message'=>'Usuario aprobado exitosamente.']);

    case 'reject_enroll':
        if (!isLoggedIn()||!hasRole('admin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $iid = intval($_POST['inscripcion_id'] ?? 0);
        $ins = $db->prepare("SELECT * FROM inscripciones WHERE id=?");
        $ins->execute([$iid]);
        $insc = $ins->fetch();
        if (!$insc) jsonResponse(['success'=>false,'error'=>'Solicitud no encontrada.'],404);
        if ($_SESSION['user_rol'] === 'admin') {
            $chk = $db->prepare("SELECT l.id FROM lideres l JOIN proyectos p ON p.lider_id=l.id WHERE p.id=? AND l.usuario_id=?");
            $chk->execute([$insc['proyecto_id'],$_SESSION['user_id']]);
            if (!$chk->fetch()) jsonResponse(['success'=>false,'error'=>'Sin permisos sobre este proyecto.'],403);
        }
        $db->prepare("DELETE FROM inscripciones WHERE id=?")->execute([$iid]);
        jsonResponse(['success'=>true,'message'=>'Solicitud rechazada.']);

    case 'pending_enrollments':
        if (!isLoggedIn()||!hasRole('admin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $proyId = intval($_GET['proyecto_id'] ?? 0);
        if ($_SESSION['user_rol'] === 'admin') {
            $chk = $db->prepare("SELECT l.id FROM lideres l JOIN proyectos p ON p.lider_id=l.id WHERE p.id=? AND l.usuario_id=?");
            $chk->execute([$proyId,$_SESSION['user_id']]);
            if (!$chk->fetch()) jsonResponse(['success'=>false,'error'=>'Sin permisos sobre este proyecto.'],403);
        }
        $stmt = $db->prepare("SELECT i.id, i.usuario_id, i.fecha_inscripcion, u.nombre, u.email, u.iniciales, u.color, u.foto
                              FROM inscripciones i JOIN usuarios u ON i.usuario_id=u.id
                              WHERE i.proyecto_id=? AND i.estado='Pendiente' ORDER BY i.fecha_inscripcion ASC");
        $stmt->execute([$proyId]);
        jsonResponse(['success'=>true,'data'=>$stmt->fetchAll()]);

    case 'my_projects':
        if (!isLoggedIn()) jsonResponse(['success'=>false,'error'=>'Sin sesión.'],401);
        $stmt = $db->prepare("SELECT p.*, o.nombre as ods_nombre, o.color as ods_color, l.nombre as lider_nombre, i.rol_proyecto
                              FROM inscripciones i
                              JOIN proyectos p ON i.proyecto_id=p.id
                              LEFT JOIN ods o ON p.ods_id=o.id
                              LEFT JOIN lideres l ON p.lider_id=l.id
                              WHERE i.usuario_id=? AND i.estado='Aprobado' ORDER BY i.fecha_inscripcion DESC");
        $stmt->execute([$_SESSION['user_id']]);
        jsonResponse(['success'=>true,'data'=>$stmt->fetchAll()]);

    case 'timeline':
        $id = intval($_GET['id'] ?? 0);
        $stmt = $db->prepare("SELECT * FROM timeline WHERE proyecto_id=? ORDER BY fecha ASC");
        $stmt->execute([$id]);
        jsonResponse(['success'=>true,'data'=>$stmt->fetchAll()]);

    case 'save_colors':
        if (!isLoggedIn() || !hasRole('admin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $id  = intval($_POST['proyecto_id'] ?? 0);
        if (!$id) jsonResponse(['success'=>false,'error'=>'Proyecto no especificado.'],400);
        if ($_SESSION['user_rol'] === 'admin') {
            $chk = $db->prepare("SELECT p.id FROM proyectos p JOIN lideres l ON p.lider_id=l.id WHERE p.id=? AND l.usuario_id=?");
            $chk->execute([$id, $_SESSION['user_id']]);
            if (!$chk->fetch()) jsonResponse(['success'=>false,'error'=>'Sin permisos sobre este proyecto.'],403);
        }
        try { $db->exec("ALTER TABLE proyectos ADD COLUMN color_primario VARCHAR(20) DEFAULT '#2563eb'"); } catch(PDOException $e) {}
        try { $db->exec("ALTER TABLE proyectos ADD COLUMN color_secundario VARCHAR(20) DEFAULT '#14b8a6'"); } catch(PDOException $e) {}
        try { $db->exec("ALTER TABLE proyectos ADD COLUMN banner_mensaje TEXT"); } catch(PDOException $e) {}
        $cp  = trim($_POST['color_primario'] ?? '#2563eb');
        $cs  = trim($_POST['color_secundario'] ?? '#14b8a6');
        $bm  = trim($_POST['banner_mensaje'] ?? '');
        $db->prepare("UPDATE proyectos SET color_primario=?,color_secundario=?,banner_mensaje=? WHERE id=?")->execute([$cp,$cs,$bm,$id]);
        jsonResponse(['success'=>true,'message'=>'Personalización guardada.']);

    case 'upload_media':
        if (!isLoggedIn() || !hasRole('admin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $id = intval($_POST['proyecto_id'] ?? 0);
        if (!$id) jsonResponse(['success'=>false,'error'=>'Proyecto no especificado.'],400);
        if ($_SESSION['user_rol'] === 'admin') {
            $chk = $db->prepare("SELECT p.id FROM proyectos p JOIN lideres l ON p.lider_id=l.id WHERE p.id=? AND l.usuario_id=?");
            $chk->execute([$id, $_SESSION['user_id']]);
            if (!$chk->fetch()) jsonResponse(['success'=>false,'error'=>'Sin permisos sobre este proyecto.'],403);
        }
        if (empty($_FILES['archivo']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK) {
            jsonResponse(['success'=>false,'error'=>'No se recibió ningún archivo válido.'],400);
        }
        $file = $_FILES['archivo'];
        $mime = mime_content_type($file['tmp_name']);
        $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $imgExt = ['jpg','jpeg','png','gif','webp'];
        $vidExt = ['mp4','webm','mov'];
        if (strpos($mime,'image/')===0 && in_array($ext,$imgExt)) {
            $tipo = 'foto'; $subdir = 'fotos';
        } elseif (strpos($mime,'video/')===0 && in_array($ext,$vidExt)) {
            $tipo = 'video'; $subdir = 'videos';
        } else {
            jsonResponse(['success'=>false,'error'=>'Formato de archivo no permitido.'],400);
        }
        $filename = 'proy'.$id.'_'.uniqid().'.'.$ext;
        $destDir  = __DIR__ . '/../uploads/' . $subdir;
        $destPath = $destDir . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            jsonResponse(['success'=>false,'error'=>'No se pudo guardar el archivo.'],500);
        }
        $rel = 'uploads/' . $subdir . '/' . $filename;
        $db->prepare("INSERT INTO multimedia (proyecto_id,tipo,archivo,nombre) VALUES (?,?,?,?)")
           ->execute([$id, $tipo, $rel, trim($file['name'])]);
        jsonResponse(['success'=>true,'message'=>'Archivo subido.','id'=>$db->lastInsertId(),'tipo'=>$tipo,'archivo'=>$rel]);

    case 'delete_media':
        if (!isLoggedIn() || !hasRole('admin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $mid = intval($_POST['id'] ?? 0);
        $stmt = $db->prepare("SELECT m.*, p.lider_id FROM multimedia m JOIN proyectos p ON m.proyecto_id=p.id WHERE m.id=?");
        $stmt->execute([$mid]);
        $media = $stmt->fetch();
        if (!$media) jsonResponse(['success'=>false,'error'=>'No encontrado.'],404);
        if ($_SESSION['user_rol'] === 'admin') {
            $chk = $db->prepare("SELECT id FROM lideres WHERE id=? AND usuario_id=?");
            $chk->execute([$media['lider_id'], $_SESSION['user_id']]);
            if (!$chk->fetch()) jsonResponse(['success'=>false,'error'=>'Sin permisos sobre este archivo.'],403);
        }
        @unlink(__DIR__ . '/../' . $media['archivo']);
        $db->prepare("DELETE FROM multimedia WHERE id=?")->execute([$mid]);
        jsonResponse(['success'=>true,'message'=>'Archivo eliminado.']);

    case 'get_ods':
        $stmt = $db->query("SELECT * FROM ods ORDER BY id");
        jsonResponse(['success'=>true,'data'=>$stmt->fetchAll()]);

    case 'get_leaders':
        $stmt = $db->query("SELECT l.* FROM lideres l LEFT JOIN usuarios u ON l.usuario_id=u.id WHERE l.usuario_id IS NULL OR u.rol='admin' ORDER BY l.nombre");
        jsonResponse(['success'=>true,'data'=>$stmt->fetchAll()]);

    default:
        jsonResponse(['success'=>false,'error'=>'Acción no válida.'],400);
}
