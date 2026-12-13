<?php
require_once __DIR__.'/../config/db.php';
header('Content-Type: application/json');
$action=$_POST['action']??$_GET['action']??'';
$db=getDB();
switch($action){
    case 'my_testimonials':
        if(!isLoggedIn()) jsonResponse(['success'=>false,'error'=>'Debes iniciar sesión.'],401);
        $stmt=$db->prepare("SELECT t.*,p.nombre as proyecto_nombre FROM testimonios t JOIN proyectos p ON t.proyecto_id=p.id WHERE t.usuario_id=? ORDER BY t.created_at DESC");
        $stmt->execute([$_SESSION['user_id']]);
        jsonResponse(['success'=>true,'data'=>$stmt->fetchAll()]);
    case 'list_public':
        $stmt=$db->query("SELECT t.*,u.nombre as usuario_nombre,u.iniciales,u.color,p.nombre as proyecto_nombre FROM testimonios t JOIN usuarios u ON t.usuario_id=u.id JOIN proyectos p ON t.proyecto_id=p.id WHERE t.visibilidad='Visible' ORDER BY t.created_at DESC LIMIT 6");
        jsonResponse(['success'=>true,'data'=>$stmt->fetchAll()]);
    case 'list_admin':
        if(!isLoggedIn()||!hasRole('admin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $sql="SELECT t.*,u.nombre as usuario_nombre,u.iniciales,u.color,p.nombre as proyecto_nombre FROM testimonios t JOIN usuarios u ON t.usuario_id=u.id JOIN proyectos p ON t.proyecto_id=p.id WHERE 1=1";
        $params=[];
        if($_SESSION['user_rol']==='admin'){
            $sql.=" AND p.lider_id IN (SELECT id FROM lideres WHERE usuario_id=?)";
            $params[]=$_SESSION['user_id'];
        }
        $sql.=" ORDER BY t.created_at DESC";
        $stmt=$db->prepare($sql);$stmt->execute($params);
        $data=$stmt->fetchAll();
        $total=count($data);
        $visibles=count(array_filter($data,fn($r)=>$r['visibilidad']==='Visible'));
        $avgRating=$total>0?array_sum(array_column($data,'calificacion'))/$total:0;
        jsonResponse(['success'=>true,'data'=>$data,'stats'=>['total'=>$total,'visibles'=>$visibles,'avg'=>round($avgRating,1)]]);
    case 'create':
        if(!isLoggedIn()) jsonResponse(['success'=>false,'error'=>'Debes iniciar sesión.'],401);
        try { $db->exec("ALTER TABLE testimonios ADD COLUMN persona_nombre VARCHAR(150) NULL"); } catch(PDOException $e){}
        $pid=intval($_POST['proyecto_id']??0);
        $cont=trim($_POST['contenido']??'');
        $cal=intval($_POST['calificacion']??5);
        $vis=$_POST['visibilidad']??'Visible';
        $persona=trim($_POST['persona_nombre']??'');
        if(!$cont) jsonResponse(['success'=>false,'error'=>'El contenido es requerido.'],400);
        $db->prepare("INSERT INTO testimonios (usuario_id,proyecto_id,contenido,calificacion,visibilidad,persona_nombre) VALUES (?,?,?,?,?,?)")->execute([$_SESSION['user_id'],$pid,$cont,$cal,$vis,$persona?:null]);
        jsonResponse(['success'=>true,'message'=>'Testimonio guardado exitosamente.']);
    case 'toggle_visibility':
        if(!isLoggedIn()||!hasRole('admin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $id=intval($_POST['id']??0);
        $stmt=$db->prepare("SELECT visibilidad FROM testimonios WHERE id=?");
        $stmt->execute([$id]);
        $t=$stmt->fetch();
        if(!$t) jsonResponse(['success'=>false,'error'=>'No encontrado.'],404);
        $new=$t['visibilidad']==='Visible'?'Oculto':'Visible';
        $db->prepare("UPDATE testimonios SET visibilidad=? WHERE id=?")->execute([$new,$id]);
        jsonResponse(['success'=>true,'visibilidad'=>$new]);
    case 'delete':
        if(!isLoggedIn()||!hasRole('admin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $id=intval($_POST['id']??0);
        $db->prepare("DELETE FROM testimonios WHERE id=?")->execute([$id]);
        jsonResponse(['success'=>true,'message'=>'Testimonio eliminado.']);
    default:
        jsonResponse(['success'=>false,'error'=>'Acción no válida.'],400);
}
