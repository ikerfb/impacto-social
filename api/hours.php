<?php
require_once __DIR__.'/../config/db.php';
header('Content-Type: application/json');
$action=$_POST['action']??$_GET['action']??'';
$db=getDB();
switch($action){
    case 'my_hours':
        if(!isLoggedIn()) jsonResponse(['success'=>false,'error'=>'Debes iniciar sesión.'],401);
        $stmt=$db->prepare("SELECT h.*,p.nombre as proyecto_nombre FROM horas_servicio h JOIN proyectos p ON h.proyecto_id=p.id WHERE h.usuario_id=? ORDER BY h.fecha DESC");
        $stmt->execute([$_SESSION['user_id']]);
        $data=$stmt->fetchAll();
        $total=array_sum(array_column($data,'horas'));
        $pendientes=count(array_filter($data,fn($r)=>$r['estado']==='Pendiente'));
        $aprobadas=array_sum(array_column(array_filter($data,fn($r)=>$r['estado']==='Aprobado'),'horas'));
        jsonResponse(['success'=>true,'data'=>$data,'stats'=>['total_horas'=>$total,'pendientes'=>$pendientes,'aprobadas'=>$aprobadas]]);
    case 'list':
        if(!isLoggedIn()||!hasRole('admin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $search=trim($_GET['search']??'');
        $estado=$_GET['estado']??'';
        $sql="SELECT h.*,u.nombre as usuario_nombre,p.nombre as proyecto_nombre FROM horas_servicio h JOIN usuarios u ON h.usuario_id=u.id JOIN proyectos p ON h.proyecto_id=p.id WHERE 1=1";
        $params=[];
        if($_SESSION['user_rol']==='admin'){
            $sql.=" AND p.lider_id IN (SELECT id FROM lideres WHERE usuario_id=?)";
            $params[]=$_SESSION['user_id'];
        }
        if($search){$sql.=" AND (u.nombre LIKE ? OR p.nombre LIKE ?)";$params[]="%$search%";$params[]="%$search%";}
        if($estado){$sql.=" AND h.estado=?";$params[]=$estado;}
        $sql.=" ORDER BY h.fecha DESC";
        $stmt=$db->prepare($sql);$stmt->execute($params);
        $data=$stmt->fetchAll();
        $total=array_sum(array_column($data,'horas'));
        $pendientes=count(array_filter($data,fn($r)=>$r['estado']==='Pendiente'));
        $aprobadas=array_sum(array_column(array_filter($data,fn($r)=>$r['estado']==='Aprobado'),'horas'));
        jsonResponse(['success'=>true,'data'=>$data,'stats'=>['total_horas'=>$total,'pendientes'=>$pendientes,'aprobadas'=>$aprobadas]]);
    case 'register':
        if(!isLoggedIn()) jsonResponse(['success'=>false,'error'=>'Debes iniciar sesión.'],401);
        $pid=intval($_POST['proyecto_id']??0);
        $fecha=$_POST['fecha']??null;
        $horas=intval($_POST['horas']??0);
        $desc=trim($_POST['descripcion']??'');
        if(!$pid||!$fecha||!$horas) jsonResponse(['success'=>false,'error'=>'Todos los campos son requeridos.'],400);
        if($horas<1||$horas>24) jsonResponse(['success'=>false,'error'=>'Las horas deben ser entre 1 y 24.'],400);
        $db->prepare("INSERT INTO horas_servicio (usuario_id,proyecto_id,fecha,horas,descripcion) VALUES (?,?,?,?,?)")->execute([$_SESSION['user_id'],$pid,$fecha,$horas,$desc]);
        jsonResponse(['success'=>true,'message'=>'Horas registradas. Pendiente de aprobación.']);
    case 'update_status':
        if(!isLoggedIn()||!hasRole('superadmin')) jsonResponse(['success'=>false,'error'=>'Solo el Super Admin puede aprobar horas.'],403);
        $id=intval($_POST['id']??0);
        $estado=$_POST['estado']??'Pendiente';
        if(!in_array($estado,['Aprobado','Rechazado','Pendiente'])) jsonResponse(['success'=>false,'error'=>'Estado no válido.'],400);
        $db->prepare("UPDATE horas_servicio SET estado=? WHERE id=?")->execute([$estado,$id]);
        jsonResponse(['success'=>true,'message'=>'Estado actualizado.']);
    case 'delete':
        if(!isLoggedIn()||!hasRole('admin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $id=intval($_POST['id']??0);
        $db->prepare("DELETE FROM horas_servicio WHERE id=?")->execute([$id]);
        jsonResponse(['success'=>true,'message'=>'Registro eliminado.']);
    default:
        jsonResponse(['success'=>false,'error'=>'Acción no válida.'],400);
}
