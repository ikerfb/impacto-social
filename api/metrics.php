<?php
require_once __DIR__.'/../config/db.php';
header('Content-Type: application/json');
$action=$_POST['action']??$_GET['action']??'';
$db=getDB();
switch($action){
    case 'get':
        $pid=intval($_GET['proyecto_id']??0);
        $stmt=$db->prepare("SELECT * FROM metricas WHERE proyecto_id=?");
        $stmt->execute([$pid]);
        $m=$stmt->fetch();
        if(!$m){
            $db->prepare("INSERT INTO metricas (proyecto_id) VALUES (?)")->execute([$pid]);
            $stmt=$db->prepare("SELECT * FROM metricas WHERE proyecto_id=?");
            $stmt->execute([$pid]);
            $m=$stmt->fetch();
        }
        jsonResponse(['success'=>true,'data'=>$m]);
    case 'save':
        if(!isLoggedIn()||!hasRole('admin')) jsonResponse(['success'=>false,'error'=>'Sin permisos.'],403);
        $pid=intval($_POST['proyecto_id']??0);
        $fields=['poblacion_objetivo','linea_base','alcance_inicial','recursos_asignados','progreso_general','beneficiarios_actuales','sesiones_realizadas','satisfaccion','alcance_total','indice_impacto','sostenibilidad','lecciones_aprendidas'];
        $set=[];$params=[];
        foreach($fields as $f){if(isset($_POST[$f])){$set[]="$f=?";$params[]=$_POST[$f];}}
        if(!$set) jsonResponse(['success'=>false,'error'=>'Sin datos.'],400);
        $check=$db->prepare("SELECT id FROM metricas WHERE proyecto_id=?");
        $check->execute([$pid]);
        if($check->fetch()){
            $params[]=$pid;
            $db->prepare("UPDATE metricas SET ".implode(',',$set)." WHERE proyecto_id=?")->execute($params);
        } else {
            $params[]=$pid;
            $db->prepare("INSERT INTO metricas (".implode(',',array_map(fn($f)=>explode('=',$f)[0],$set)).",proyecto_id) VALUES (".implode(',',array_fill(0,count($set),'?')).",?)")->execute($params);
        }
        // update progreso in proyectos if progreso_general sent
        if(isset($_POST['progreso_general'])){
            $nuevoProgreso = intval($_POST['progreso_general']);
            $db->prepare("UPDATE proyectos SET progreso=?,usuarios_actuales=? WHERE id=?")->execute([
                $nuevoProgreso,
                intval($_POST['beneficiarios_actuales']??0),
                $pid
            ]);
            // Registrar el cambio para la gráfica de evolución del proyecto
            try { $db->exec("CREATE TABLE IF NOT EXISTS progreso_historial (id INT AUTO_INCREMENT PRIMARY KEY, proyecto_id INT NOT NULL, progreso INT DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB"); } catch(PDOException $e) {}
            $last = $db->prepare("SELECT progreso FROM progreso_historial WHERE proyecto_id=? ORDER BY id DESC LIMIT 1");
            $last->execute([$pid]);
            $lastVal = $last->fetchColumn();
            if ($lastVal === false || intval($lastVal) !== $nuevoProgreso) {
                $db->prepare("INSERT INTO progreso_historial (proyecto_id,progreso) VALUES (?,?)")->execute([$pid,$nuevoProgreso]);
            }
        }
        jsonResponse(['success'=>true,'message'=>'Métricas guardadas exitosamente.']);
    case 'global':
        $mesesEs = [1=>'Ene',2=>'Feb',3=>'Mar',4=>'Abr',5=>'May',6=>'Jun',7=>'Jul',8=>'Ago',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Dic'];
        // Proyectos creados por mes y beneficiarios acumulados (datos reales de la tabla proyectos)
        $rows = $db->query("
            SELECT DATE_FORMAT(created_at,'%Y-%m') as ym, MONTH(created_at) as mnum, YEAR(created_at) as ynum,
                   COUNT(*) as proyectos, SUM(usuarios_actuales) as beneficiarios
            FROM proyectos
            WHERE estado IN ('Activo','Completado')
            GROUP BY ym, mnum, ynum
            ORDER BY ym ASC
        ")->fetchAll();
        $acumBenef = 0;
        $monthly = [];
        foreach ($rows as $r) {
            $acumBenef += intval($r['beneficiarios']);
            $monthly[] = [
                'mes' => ($mesesEs[intval($r['mnum'])] ?? $r['mnum']).' '.substr($r['ynum'],2),
                'proyectos' => intval($r['proyectos']),
                'beneficiarios' => $acumBenef,
            ];
        }
        // Distribución real por área (ODS) según los proyectos existentes
        $areas = $db->query("
            SELECT o.nombre as area, COUNT(p.id) as valor, o.color as color
            FROM ods o
            JOIN proyectos p ON p.ods_id = o.id AND p.estado IN ('Activo','Completado')
            GROUP BY o.id
            ORDER BY valor DESC
        ")->fetchAll();
        jsonResponse(['success'=>true,'monthly'=>$monthly,'areas'=>$areas]);
    case 'results':
        $total_proyectos = intval($db->query("SELECT COUNT(*) FROM proyectos WHERE estado IN ('Activo','Completado')")->fetchColumn());
        $total_beneficiarios = intval($db->query("SELECT SUM(usuarios_actuales) FROM proyectos WHERE estado IN ('Activo','Completado')")->fetchColumn());
        $proyectos_completados = intval($db->query("SELECT COUNT(*) FROM proyectos WHERE estado='Completado'")->fetchColumn());
        $satisfaccion_avg = $db->query("SELECT AVG(satisfaccion) FROM metricas WHERE satisfaccion > 0")->fetchColumn();
        $impacto_global = $db->query("SELECT AVG(progreso_general) FROM metricas WHERE progreso_general > 0")->fetchColumn();

        // Tendencia de crecimiento real: acumulado de proyectos/beneficiarios por trimestre de creación
        $tendRows = $db->query("
            SELECT YEAR(created_at) as anio, QUARTER(created_at) as trimestre,
                   COUNT(*) as proyectos, SUM(usuarios_actuales) as beneficiarios, AVG(progreso) as avance
            FROM proyectos
            WHERE estado IN ('Activo','Completado')
            GROUP BY anio, trimestre
            ORDER BY anio ASC, trimestre ASC
        ")->fetchAll();
        $accProy = 0; $accBenef = 0;
        $tendencia = [];
        foreach ($tendRows as $t) {
            $accProy  += intval($t['proyectos']);
            $accBenef += intval($t['beneficiarios']);
            $tendencia[] = [
                'periodo' => 'T'.intval($t['trimestre']).' '.intval($t['anio']),
                'proyectos' => $accProy,
                'beneficiarios' => $accBenef,
                'impacto_porcentaje' => round(floatval($t['avance'])),
            ];
        }

        // Historias de impacto: testimonios reales con la calificación máxima (5 estrellas), igual que en Inicio
        $historias = $db->query("
            SELECT t.*, u.nombre as usuario_nombre, u.iniciales, u.color, p.nombre as proyecto_nombre
            FROM testimonios t
            JOIN usuarios u ON t.usuario_id = u.id
            JOIN proyectos p ON t.proyecto_id = p.id
            WHERE t.calificacion = 5 AND t.visibilidad = 'Visible'
            ORDER BY t.created_at DESC
            LIMIT 6
        ")->fetchAll();

        // Índice por Área ODS: avance promedio real de los proyectos agrupados por área
        $radarRows = $db->query("
            SELECT o.nombre as area, AVG(p.progreso) as avance
            FROM ods o
            JOIN proyectos p ON p.ods_id = o.id AND p.estado IN ('Activo','Completado')
            GROUP BY o.id
            ORDER BY avance DESC
            LIMIT 6
        ")->fetchAll();

        // Beneficiarios acumulados por área: top 3 áreas con más beneficiarios, serie mensual acumulada
        $mesesCorto = [1=>'Ene',2=>'Feb',3=>'Mar',4=>'Abr',5=>'May',6=>'Jun',7=>'Jul',8=>'Ago',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Dic'];
        $topAreas = $db->query("
            SELECT o.id, o.nombre as area, o.color as color, SUM(p.usuarios_actuales) as total
            FROM ods o
            JOIN proyectos p ON p.ods_id = o.id AND p.estado IN ('Activo','Completado')
            GROUP BY o.id
            ORDER BY total DESC
            LIMIT 3
        ")->fetchAll();
        $mesesPresentes = $db->query("
            SELECT DISTINCT DATE_FORMAT(created_at,'%Y-%m') as ym, MONTH(created_at) as mnum, YEAR(created_at) as ynum
            FROM proyectos WHERE estado IN ('Activo','Completado') ORDER BY ym ASC
        ")->fetchAll();
        $areaBenefLabels = array_map(fn($m) => ($mesesCorto[intval($m['mnum'])] ?? $m['mnum']).' '.substr($m['ynum'],2), $mesesPresentes);
        $areaBenefSeries = [];
        foreach ($topAreas as $area) {
            $st = $db->prepare("SELECT DATE_FORMAT(created_at,'%Y-%m') as ym, SUM(usuarios_actuales) as benef FROM proyectos WHERE ods_id=? AND estado IN ('Activo','Completado') GROUP BY ym");
            $st->execute([$area['id']]);
            $byYm = [];
            foreach ($st->fetchAll() as $r) $byYm[$r['ym']] = intval($r['benef']);
            $cum = 0; $serie = [];
            foreach ($mesesPresentes as $m) {
                $cum += $byYm[$m['ym']] ?? 0;
                $serie[] = $cum;
            }
            $areaBenefSeries[] = ['label'=>$area['area'], 'color'=>$area['color'], 'data'=>$serie];
        }

        jsonResponse([
            'success'=>true,
            'kpis'=>[
                'impacto_global'        => round(floatval($impacto_global)),
                'total_beneficiarios'   => $total_beneficiarios,
                'proyectos_completados' => $proyectos_completados,
                'total_proyectos'       => $total_proyectos,
                'satisfaccion'          => round(floatval($satisfaccion_avg)),
            ],
            'tendencia'  => $tendencia,
            'historias'  => $historias,
            'radar'      => [
                'labels' => array_map(fn($r)=>$r['area'], $radarRows),
                'data'   => array_map(fn($r)=>round(floatval($r['avance'])), $radarRows),
            ],
            'area_benef' => [
                'labels' => $areaBenefLabels,
                'series' => $areaBenefSeries,
            ],
        ]);
    case 'demographics':
        // No se recolectan datos de género/edad/escolaridad; se construyen desgloses reales
        // a partir de roles de usuarios, participación en proyectos y estado de los proyectos.
        $rolesUsuarios   = $db->query("SELECT rol, COUNT(*) as total FROM usuarios GROUP BY rol")->fetchAll();
        $rolesProyecto   = $db->query("SELECT rol_proyecto, COUNT(*) as total FROM inscripciones GROUP BY rol_proyecto")->fetchAll();
        $estadosProyecto = $db->query("SELECT estado, COUNT(*) as total FROM proyectos WHERE estado IN ('Activo','Completado') GROUP BY estado")->fetchAll();
        jsonResponse(['success'=>true,'roles_usuarios'=>$rolesUsuarios,'roles_proyecto'=>$rolesProyecto,'estados_proyecto'=>$estadosProyecto]);
    case 'by_project':
        $stmt=$db->query("SELECT p.nombre, p.usuarios_actuales, p.progreso, m.satisfaccion FROM proyectos p LEFT JOIN metricas m ON p.id=m.proyecto_id WHERE p.estado IN ('Activo','Completado') ORDER BY p.usuarios_actuales DESC LIMIT 6");
        jsonResponse(['success'=>true,'data'=>$stmt->fetchAll()]);
    default:
        jsonResponse(['success'=>false,'error'=>'Acción no válida.'],400);
}
