<?php
require_once __DIR__.'/../config/db.php';
header('Content-Type: application/json');
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$db = getDB();
switch($action){
    case 'list':
        $pid = intval($_GET['proyecto_id'] ?? 0);
        $stmt = $db->prepare("SELECT * FROM actividades WHERE proyecto_id=? ORDER BY fecha DESC,created_at DESC");
        $stmt->execute([$pid]);
        jsonResponse(['success'=>true,'data'=>$stmt->fetchAll()]);
    case 'create':
        if(!isLoggedIn()||!hasRole('admin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $pid   = intval($_POST['proyecto_id'] ?? 0);
        $titulo= trim($_POST['titulo']??'');
        $desc  = trim($_POST['descripcion']??'');
        $fecha = $_POST['fecha']??null;
        $mes   = trim($_POST['mes']??'');
        $resul = trim($_POST['resultados']??'');
        $tipo  = $_POST['tipo']??'Actividad';
        $estado= $_POST['estado']??'Borrador';
        if(!$titulo) jsonResponse(['success'=>false,'error'=>'El título es requerido.'],400);
        try { $db->exec("ALTER TABLE timeline ADD COLUMN actividad_id INT DEFAULT NULL"); } catch(PDOException $e) {}
        $stmt = $db->prepare("INSERT INTO actividades (proyecto_id,titulo,descripcion,fecha,mes,resultados,tipo,estado,creado_por) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$pid,$titulo,$desc,$fecha,$mes,$resul,$tipo,$estado,$_SESSION['user_id']]);
        $actId = $db->lastInsertId();
        $db->prepare("INSERT INTO timeline (proyecto_id,fecha,tipo,titulo,descripcion,actividad_id) VALUES (?,?,?,?,?,?)")->execute([$pid,$fecha,$tipo,$titulo,$desc,$actId]);
        jsonResponse(['success'=>true,'id'=>$actId,'message'=>'Actividad publicada exitosamente.']);
    case 'update':
        if(!isLoggedIn()||!hasRole('admin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $id    = intval($_POST['id']??0);
        $titulo= trim($_POST['titulo']??'');
        $desc  = trim($_POST['descripcion']??'');
        $fecha = $_POST['fecha']??null;
        $estado= $_POST['estado']??'Borrador';
        $db->prepare("UPDATE actividades SET titulo=?,descripcion=?,fecha=?,estado=? WHERE id=?")->execute([$titulo,$desc,$fecha,$estado,$id]);
        jsonResponse(['success'=>true,'message'=>'Actividad actualizada.']);
    case 'delete':
        if(!isLoggedIn()||!hasRole('admin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $id = intval($_POST['id']??0);
        // Delete linked timeline entry first (by actividad_id if available, else by title match)
        try {
            $db->prepare("DELETE FROM timeline WHERE actividad_id=?")->execute([$id]);
        } catch(PDOException $e) {}
        // Fallback for old entries created before actividad_id column existed
        $act = $db->prepare("SELECT proyecto_id, titulo, descripcion FROM actividades WHERE id=?");
        $act->execute([$id]);
        $actData = $act->fetch();
        $db->prepare("DELETE FROM actividades WHERE id=?")->execute([$id]);
        if($actData){
            $db->prepare("DELETE FROM timeline WHERE proyecto_id=? AND titulo=? AND (descripcion=? OR (descripcion IS NULL AND ''=?))")->execute([$actData['proyecto_id'],$actData['titulo'],$actData['descripcion'],$actData['descripcion']]);
        }
        jsonResponse(['success'=>true,'message'=>'Actividad eliminada.']);
    case 'list_project_acts':
        $pid = intval($_GET['proyecto_id']??0);
        $stmt= $db->prepare("SELECT * FROM actividades WHERE proyecto_id=? AND estado='Publicado' ORDER BY fecha ASC");
        $stmt->execute([$pid]);
        jsonResponse(['success'=>true,'data'=>$stmt->fetchAll()]);
    case 'upcoming':
        if(!isLoggedIn()) jsonResponse(['success'=>false,'error'=>'Sin sesión.'],401);
        $today = date('Y-m-d');
        if($_SESSION['user_rol']==='usuario'){
            $stmt=$db->prepare("SELECT a.*,p.nombre as proyecto_nombre FROM actividades a JOIN proyectos p ON a.proyecto_id=p.id JOIN inscripciones i ON i.proyecto_id=a.proyecto_id WHERE i.usuario_id=? AND i.estado='Aprobado' AND a.fecha>=? AND a.estado='Publicado' ORDER BY a.fecha ASC LIMIT 10");
            $stmt->execute([$_SESSION['user_id'],$today]);
        } elseif($_SESSION['user_rol']==='admin'){
            $stmt=$db->prepare("SELECT a.*,p.nombre as proyecto_nombre FROM actividades a JOIN proyectos p ON a.proyecto_id=p.id JOIN lideres l ON p.lider_id=l.id WHERE l.usuario_id=? AND a.fecha>=? AND a.estado='Publicado' ORDER BY a.fecha ASC LIMIT 10");
            $stmt->execute([$_SESSION['user_id'],$today]);
        } else {
            $stmt=$db->prepare("SELECT a.*,p.nombre as proyecto_nombre FROM actividades a JOIN proyectos p ON a.proyecto_id=p.id WHERE a.fecha>=? AND a.estado='Publicado' ORDER BY a.fecha ASC LIMIT 10");
            $stmt->execute([$today]);
        }
        jsonResponse(['success'=>true,'data'=>$stmt->fetchAll()]);
    default:
        jsonResponse(['success'=>false,'error'=>'Acción no válida.'],400);
}
