<?php
require_once __DIR__.'/../config/db.php';
header('Content-Type: application/json');
$action=$_POST['action']??$_GET['action']??'';
$db=getDB();
switch($action){
    case 'list':
        if(!isLoggedIn()||!hasRole('superadmin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $stmt=$db->query("SELECT id,nombre,email,rol,iniciales,color,created_at FROM usuarios WHERE activo=1 ORDER BY id");
        jsonResponse(['success'=>true,'data'=>$stmt->fetchAll()]);
    case 'change_role':
        if(!isLoggedIn()||!hasRole('superadmin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $uid=intval($_POST['user_id']??0);
        $rol=$_POST['rol']??'usuario';
        if(!in_array($rol,['usuario','admin','superadmin'])) jsonResponse(['success'=>false,'error'=>'Rol no válido.'],400);
        if($uid===$_SESSION['user_id']) jsonResponse(['success'=>false,'error'=>'No puedes cambiar tu propio rol.'],400);
        $db->prepare("UPDATE usuarios SET rol=? WHERE id=?")->execute([$rol,$uid]);
        jsonResponse(['success'=>true,'message'=>'Rol actualizado exitosamente.']);
    case 'stats':
        if(!isLoggedIn()||!hasRole('superadmin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $total=$db->query("SELECT COUNT(*) FROM usuarios WHERE activo=1")->fetchColumn();
        $admins=$db->query("SELECT COUNT(*) FROM usuarios WHERE rol IN ('admin','superadmin') AND activo=1")->fetchColumn();
        $users=$db->query("SELECT COUNT(*) FROM usuarios WHERE rol='usuario' AND activo=1")->fetchColumn();
        jsonResponse(['success'=>true,'total'=>$total,'admins'=>$admins,'users'=>$users]);
    case 'upload_photo':
        if(!isLoggedIn()) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        try { $db->exec("ALTER TABLE usuarios ADD COLUMN foto VARCHAR(255) DEFAULT NULL"); } catch(PDOException $e) {}
        try { $db->exec("ALTER TABLE lideres ADD COLUMN foto VARCHAR(255) DEFAULT NULL"); } catch(PDOException $e) {}
        if(empty($_FILES['foto'])||$_FILES['foto']['error']!==UPLOAD_ERR_OK) jsonResponse(['success'=>false,'error'=>'No se recibió ningún archivo válido.'],400);
        $file=$_FILES['foto'];
        $mime=mime_content_type($file['tmp_name']);
        $ext=strtolower(pathinfo($file['name'],PATHINFO_EXTENSION));
        if(strpos($mime,'image/')!==0||!in_array($ext,['jpg','jpeg','png','gif','webp'])) jsonResponse(['success'=>false,'error'=>'Solo se permiten imágenes (jpg, png, gif, webp).'],400);
        $uid=$_SESSION['user_id'];
        $filename='user_'.$uid.'_'.uniqid().'.'.$ext;
        $destDir=__DIR__.'/../uploads/fotos';
        if(!is_dir($destDir)) mkdir($destDir,0755,true);
        if(!move_uploaded_file($file['tmp_name'],$destDir.'/'.$filename)) jsonResponse(['success'=>false,'error'=>'No se pudo guardar el archivo.'],500);
        $rel='uploads/fotos/'.$filename;
        $db->prepare("UPDATE usuarios SET foto=? WHERE id=?")->execute([$rel,$uid]);
        if($_SESSION['user_rol']==='admin') $db->prepare("UPDATE lideres SET foto=? WHERE usuario_id=?")->execute([$rel,$uid]);
        $_SESSION['user_foto'] = $rel;
        jsonResponse(['success'=>true,'foto'=>$rel,'message'=>'Foto actualizada.']);
    case 'update_profile':
        if(!isLoggedIn()) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $uid = $_SESSION['user_id'];
        $nombre      = trim($_POST['nombre']??'');
        $iniciales   = strtoupper(trim($_POST['iniciales']??''));
        $color       = trim($_POST['color']??'#2563eb');
        if(!$nombre) jsonResponse(['success'=>false,'error'=>'El nombre es requerido.'],400);
        $db->prepare("UPDATE usuarios SET nombre=?,iniciales=?,color=? WHERE id=?")->execute([$nombre,$iniciales,$color,$uid]);
        $_SESSION['user_nombre']=$nombre; $_SESSION['user_initials']=$iniciales; $_SESSION['user_color']=$color;
        if($_SESSION['user_rol']==='admin'){
            $especialidad= trim($_POST['especialidad']??'');
            $zona        = trim($_POST['zona']??'');
            $desde_fecha = $_POST['desde_fecha']??null;
            $bio         = trim($_POST['bio']??'');
            $check = $db->prepare("SELECT id FROM lideres WHERE usuario_id=?");
            $check->execute([$uid]);
            if($check->fetch()){
                $db->prepare("UPDATE lideres SET nombre=?,especialidad=?,zona=?,desde_fecha=?,bio=?,iniciales=?,color=? WHERE usuario_id=?")
                   ->execute([$nombre,$especialidad,$zona,$desde_fecha?:null,$bio,$iniciales,$color,$uid]);
            } else {
                $db->prepare("INSERT INTO lideres (nombre,especialidad,zona,desde_fecha,bio,iniciales,color,usuario_id) VALUES (?,?,?,?,?,?,?,?)")
                   ->execute([$nombre,$especialidad,$zona,$desde_fecha?:null,$bio,$iniciales,$color,$uid]);
            }
        }
        jsonResponse(['success'=>true,'message'=>'Perfil actualizado exitosamente.']);
    case 'leaders':
        $stmt=$db->query("
            SELECT l.*,
                   (SELECT COUNT(*) FROM proyectos p WHERE p.lider_id=l.id AND p.estado!='Descartado') as num_proyectos
            FROM lideres l
            LEFT JOIN usuarios u ON l.usuario_id = u.id
            WHERE l.usuario_id IS NULL OR u.rol = 'admin'
            ORDER BY l.nombre
        ");
        jsonResponse(['success'=>true,'data'=>$stmt->fetchAll()]);
    case 'leader_profile':
        $lid=intval($_GET['id']??0);
        $stmt=$db->prepare("SELECT * FROM lideres WHERE id=?");
        $stmt->execute([$lid]);
        $l=$stmt->fetch();
        if(!$l) jsonResponse(['success'=>false,'error'=>'Líder no encontrado.'],404);
        // get projects
        $stmt2=$db->prepare("SELECT p.id,p.nombre,p.estado,p.progreso,p.usuarios_actuales FROM proyectos p WHERE p.lider_id=? AND p.estado!='Descartado'");
        $stmt2->execute([$lid]);
        $projects=$stmt2->fetchAll();
        $totalBenef=array_sum(array_column($projects,'usuarios_actuales'));
        $completed=count(array_filter($projects,fn($p)=>$p['estado']==='Completado'));
        jsonResponse(['success'=>true,'data'=>$l,'projects'=>$projects,'stats'=>['proyectos'=>count($projects),'beneficiarios'=>$totalBenef,'completados'=>$completed]]);
    default:
        jsonResponse(['success'=>false,'error'=>'Acción no válida.'],400);
}
