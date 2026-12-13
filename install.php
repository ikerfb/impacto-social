<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Instalación — Impacto Social</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:system-ui,sans-serif;background:#f1f5f9;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:2rem}
.card{background:#fff;border-radius:12px;padding:2rem;width:100%;max-width:600px;box-shadow:0 4px 20px rgba(0,0,0,.12)}
h1{font-size:1.4rem;font-weight:800;color:#1e293b;margin-bottom:.35rem}
p{font-size:.88rem;color:#64748b;margin-bottom:1.5rem}
.step{padding:.75rem 1rem;border-radius:8px;margin-bottom:.5rem;font-size:.88rem;display:flex;align-items:center;gap:.6rem}
.step.ok{background:#f0fdf4;color:#166534;border:1px solid #86efac}
.step.err{background:#fef2f2;color:#b91c1c;border:1px solid #fca5a5}
.step.info{background:#eff6ff;color:#1d4ed8;border:1px solid #93c5fd}
.btn{display:inline-block;background:#2563eb;color:#fff;padding:.75rem 1.75rem;border-radius:8px;font-weight:700;text-decoration:none;font-size:.95rem;cursor:pointer;border:none;width:100%;text-align:center;margin-top:1rem}
.btn:hover{background:#1d4ed8}
.config{background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:1rem;margin-bottom:1.5rem;font-size:.85rem}
.config label{display:block;margin-bottom:.35rem;font-weight:600;color:#475569}
.config input{width:100%;border:1px solid #cbd5e1;border-radius:6px;padding:.5rem .75rem;font-size:.88rem;margin-bottom:.75rem}
.config input:focus{outline:none;border-color:#2563eb}
</style>
</head>
<body>
<?php
$step = $_POST['step'] ?? 'config';

if ($step === 'install') {
    $host = trim($_POST['host'] ?? 'localhost');
    $user = trim($_POST['user'] ?? 'root');
    $pass = $_POST['pass'] ?? '';
    $dbname = trim($_POST['dbname'] ?? 'impacto_social');

    echo '<div class="card"><h1>🚀 Instalando Impacto Social...</h1><p>Configurando la base de datos y datos iniciales.</p><div id="steps">';

    // Step 1: Connect
    try {
        $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        echo '<div class="step ok">✓ Conexión a MySQL establecida</div>';
    } catch (PDOException $e) {
        echo '<div class="step err">✕ Error de conexión: ' . htmlspecialchars($e->getMessage()) . '</div>';
        echo '</div><p style="margin-top:1rem"><a href="install.php" class="btn">← Volver e intentar de nuevo</a></p></div></body></html>';
        exit;
    }

    // Step 2: Create DB
    try {
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `$dbname`");
        echo '<div class="step ok">✓ Base de datos "' . htmlspecialchars($dbname) . '" creada/seleccionada</div>';
    } catch (PDOException $e) {
        echo '<div class="step err">✕ Error creando DB: ' . htmlspecialchars($e->getMessage()) . '</div>';
        exit;
    }

    // Step 3: Create tables
    $tables = [
        "CREATE TABLE IF NOT EXISTS `usuarios` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `nombre` VARCHAR(150) NOT NULL,
          `email` VARCHAR(150) NOT NULL UNIQUE,
          `password` VARCHAR(255) NOT NULL,
          `rol` ENUM('usuario','admin','superadmin') DEFAULT 'usuario',
          `iniciales` VARCHAR(5) DEFAULT '',
          `color` VARCHAR(20) DEFAULT '#2563eb',
          `activo` TINYINT(1) DEFAULT 1,
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS `ods` (
          `id` INT PRIMARY KEY,
          `nombre` VARCHAR(150) NOT NULL,
          `color` VARCHAR(20) NOT NULL DEFAULT '#2563eb'
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS `lideres` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `nombre` VARCHAR(150) NOT NULL,
          `especialidad` VARCHAR(150) DEFAULT '',
          `zona` VARCHAR(150) DEFAULT '',
          `desde_fecha` DATE,
          `bio` TEXT,
          `iniciales` VARCHAR(5) DEFAULT '',
          `color` VARCHAR(20) DEFAULT '#2563eb',
          `usuario_id` INT DEFAULT NULL
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS `proyectos` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `codigo` VARCHAR(20) UNIQUE,
          `nombre` VARCHAR(255) NOT NULL,
          `descripcion` TEXT,
          `ods_id` INT DEFAULT NULL,
          `estado` ENUM('Activo','En revisión','Completado','Descartado') DEFAULT 'Activo',
          `lider_id` INT DEFAULT NULL,
          `temporada` VARCHAR(50) DEFAULT '',
          `ubicacion` VARCHAR(200) DEFAULT '',
          `usuarios_objetivo` INT DEFAULT 0,
          `usuarios_actuales` INT DEFAULT 0,
          `actividades_total` INT DEFAULT 0,
          `actividades_completadas` INT DEFAULT 0,
          `horas_capacitacion` INT DEFAULT 0,
          `horas_meta` INT DEFAULT 0,
          `materiales_entregados` INT DEFAULT 0,
          `materiales_meta` INT DEFAULT 0,
          `progreso` INT DEFAULT 0,
          `fecha_inicio` DATE,
          `fecha_fin` DATE,
          `color_primario` VARCHAR(20) DEFAULT '#2563eb',
          `color_secundario` VARCHAR(20) DEFAULT '#14b8a6',
          `banner_mensaje` TEXT,
          `descripcion_extendida` TEXT,
          `descartado_motivo` TEXT,
          `fecha_descarte` DATE,
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS `inscripciones` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `usuario_id` INT NOT NULL,
          `proyecto_id` INT NOT NULL,
          `rol_proyecto` ENUM('Participante','Colaborador','Líder') DEFAULT 'Participante',
          `fecha_inscripcion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          UNIQUE KEY `uk_inscripcion` (`usuario_id`,`proyecto_id`)
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS `actividades` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `proyecto_id` INT NOT NULL,
          `titulo` VARCHAR(255) NOT NULL,
          `descripcion` TEXT,
          `fecha` DATE,
          `mes` VARCHAR(30) DEFAULT '',
          `resultados` TEXT,
          `tipo` ENUM('Hito','Actividad','Reporte') DEFAULT 'Actividad',
          `estado` ENUM('Publicado','Borrador') DEFAULT 'Borrador',
          `evidencia` TINYINT(1) DEFAULT 0,
          `creado_por` INT DEFAULT NULL,
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS `metricas` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `proyecto_id` INT NOT NULL UNIQUE,
          `poblacion_objetivo` INT DEFAULT 0,
          `linea_base` DECIMAL(6,2) DEFAULT 0,
          `alcance_inicial` INT DEFAULT 0,
          `recursos_asignados` VARCHAR(100) DEFAULT '',
          `progreso_general` DECIMAL(5,2) DEFAULT 0,
          `beneficiarios_actuales` INT DEFAULT 0,
          `sesiones_realizadas` INT DEFAULT 0,
          `satisfaccion` DECIMAL(5,2) DEFAULT 0,
          `alcance_total` INT DEFAULT 0,
          `indice_impacto` DECIMAL(5,2) DEFAULT 0,
          `sostenibilidad` DECIMAL(5,2) DEFAULT 0,
          `lecciones_aprendidas` TEXT,
          `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS `horas_servicio` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `usuario_id` INT NOT NULL,
          `proyecto_id` INT NOT NULL,
          `fecha` DATE,
          `horas` INT DEFAULT 0,
          `descripcion` TEXT,
          `estado` ENUM('Pendiente','Aprobado','Rechazado') DEFAULT 'Pendiente',
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS `testimonios` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `usuario_id` INT NOT NULL,
          `proyecto_id` INT NOT NULL,
          `contenido` TEXT NOT NULL,
          `calificacion` INT DEFAULT 5,
          `visibilidad` ENUM('Visible','Oculto') DEFAULT 'Visible',
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS `multimedia` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `proyecto_id` INT NOT NULL,
          `tipo` ENUM('foto','video','documento') DEFAULT 'foto',
          `archivo` VARCHAR(255) DEFAULT '',
          `nombre` VARCHAR(200) DEFAULT '',
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS `timeline` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `proyecto_id` INT NOT NULL,
          `fecha` DATE,
          `tipo` ENUM('Hito','Actividad','Reporte') DEFAULT 'Actividad',
          `titulo` VARCHAR(255) NOT NULL,
          `descripcion` TEXT,
          `evidencia` TINYINT(1) DEFAULT 0,
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS `tendencia_crecimiento` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `periodo` VARCHAR(20) NOT NULL,
          `proyectos` INT DEFAULT 0,
          `beneficiarios` INT DEFAULT 0,
          `impacto_porcentaje` DECIMAL(5,2) DEFAULT 0
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS `historias_impacto` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `mes` VARCHAR(30),
          `anio` INT,
          `tipo` ENUM('Hito','Actividad') DEFAULT 'Actividad',
          `tiene_fotos` TINYINT(1) DEFAULT 0,
          `tiene_video` TINYINT(1) DEFAULT 0,
          `titulo` VARCHAR(255),
          `descripcion` TEXT,
          `cita` TEXT,
          `cita_autor` VARCHAR(100)
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS `metricas_globales_mensuales` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `mes` VARCHAR(20),
          `proyectos` INT DEFAULT 0,
          `beneficiarios` INT DEFAULT 0
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS `distribucion_area` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `area` VARCHAR(50),
          `valor` INT DEFAULT 0,
          `color` VARCHAR(20) DEFAULT '#2563eb'
        ) ENGINE=InnoDB",
    ];

    try {
        foreach ($tables as $sql) $pdo->exec($sql);
        echo '<div class="step ok">✓ Todas las tablas creadas correctamente</div>';
    } catch (PDOException $e) {
        echo '<div class="step err">✕ Error creando tablas: ' . htmlspecialchars($e->getMessage()) . '</div>';
        exit;
    }

    // Step 4: Insert data
    try {
        // Check if already inserted
        $count = $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
        if ($count > 0) {
            echo '<div class="step info">ℹ Datos ya existentes — omitiendo inserción inicial</div>';
        } else {
            // Passwords
            $passUser  = password_hash('user123',  PASSWORD_DEFAULT);
            $passAdmin = password_hash('admin123', PASSWORD_DEFAULT);

            // Users
            $stmt = $pdo->prepare("INSERT INTO usuarios (id,nombre,email,password,rol,iniciales,color) VALUES (?,?,?,?,?,?,?)");
            $stmt->execute([1,'Usuario',       'usuario@impacto.org',    $passUser,  'usuario',    'U','#6d28d9']);
            $stmt->execute([2,'Admin',         'admin@impacto.org',      $passAdmin, 'admin',      'A','#2563eb']);
            $stmt->execute([3,'Superadmin',    'superadmin@impacto.org', $passAdmin, 'superadmin', 'S','#059669']);
            echo '<div class="step ok">✓ 3 usuarios creados con contraseñas correctas</div>';

            // ODS
            $odsData = [
                [1,'Fin de la Pobreza','#e5243b'],[2,'Hambre Cero','#dda63a'],
                [3,'Salud y Bienestar','#4c9f38'],[4,'Educación de Calidad','#c5192d'],
                [5,'Igualdad de Género','#ff3a21'],[6,'Agua Limpia','#26bde2'],
                [7,'Energía Asequible','#fcc30b'],[8,'Trabajo Decente','#a21942'],
                [9,'Industria e Innovación','#fd6925'],[10,'Reducción Desigualdades','#dd1367'],
                [11,'Ciudades Sostenibles','#fd9d24'],[12,'Consumo Responsable','#bf8b2e'],
                [13,'Acción por el Clima','#3f7e44'],[14,'Vida Submarina','#0a97d9'],
                [15,'Vida Terrestre','#56c02b'],[16,'Paz y Justicia','#00689d'],
                [17,'Alianzas','#19486a'],
            ];
            $stmtOds = $pdo->prepare("INSERT INTO ods (id,nombre,color) VALUES (?,?,?)");
            foreach ($odsData as $o) $stmtOds->execute($o);
            echo '<div class="step ok">✓ 17 ODS insertados</div>';

            // Leaders
            $leaders = [
                [1,'Maria González','Educadora Comunitaria','Zona Sur, Ciudad Central','2020-01-01','Educadora con mas de 10 anos de experiencia en programas de alfabetizacion digital y desarrollo comunitario.','MG','#2563eb'],
                [2,'Dr. Carlos Ramirez','Médico Salubrista','Zona Norte','2019-03-01','Médico especialista en salud comunitaria con más de 15 años de trabajo en comunidades rurales.','CR','#059669'],
                [3,'Ana López','Emprendedora Social','Zona Centro','2021-06-01','Emprendedora social con enfoque en microcréditos y capacitación para mujeres.','AL','#7c3aed'],
                [4,'Roberto Méndez','Ambientalista','Zona Sur','2020-09-01','Especialista en reforestación y educación ambiental con participación de escuelas locales.','RM','#f97316'],
                [5,'Lucia Fernandez','Activista Comunitaria','Zona Centro','2022-01-01','Activista comunitaria enfocada en seguridad alimentaria y redes de comedores comunitarios.','LF','#ec4899'],
                [6,'Dr. Patricia Soto','Médica Rural','Zona Guerrero','2023-01-01','Médica rural con enfoque en atención primaria en comunidades de difícil acceso.','PS','#0891b2'],
            ];
            $stmtL = $pdo->prepare("INSERT INTO lideres (id,nombre,especialidad,zona,desde_fecha,bio,iniciales,color) VALUES (?,?,?,?,?,?,?,?)");
            foreach ($leaders as $l) $stmtL->execute($l);
            echo '<div class="step ok">✓ 6 líderes insertados</div>';

            // Projects
            $projects = [
                [1,'PRJ-001','Escuela Comunitaria del Sur','Programa de educación integral para jóvenes de comunidades rurales con enfoque en desarrollo de habilidades digitales.',4,'Activo',1,'Primavera 2025','Oaxaca, México',500,320,12,8,80,80,400,400,65,'2025-01-15',null,'#2563eb','#10b981'],
                [2,'PRJ-002','Salud para Todos','Brigadas médicas itinerantes para comunidades sin acceso a servicios de salud primaria.',3,'Activo',2,'Primavera 2025','Chiapas, México',1500,1200,10,7,60,80,300,400,72,'2025-03-01',null,'#059669','#34d399'],
                [3,'PRJ-003','Mujeres Emprendedoras','Capacitación en negocios y microfinanzas para mujeres cabeza de hogar en zonas urbanas.',5,'En revisión',3,'Primavera 2026','Guadalajara, México',500,450,11,5,50,80,200,400,45,'2026-02-01',null,'#7c3aed','#a855f7'],
                [4,'PRJ-004','Reforestación Comunitaria','Plantación de árboles nativos y educación ambiental con participación de escuelas locales.',13,'Activo',4,'Otoño 2025','Puebla, México',1000,890,10,3,40,80,150,400,30,'2025-04-05',null,'#16a34a','#4ade80'],
                [5,'PRJ-005','Alimentación Digna','Red de comedores comunitarios para familias en situación de vulnerabilidad alimentaria.',1,'Completado',5,'Otoño 2024','CDMX, México',2500,2300,12,12,80,80,400,400,90,'2024-12-01','2025-08-25','#e5243b','#f87171'],
                [6,'PRJ-006','Clínica Móvil Rural','Unidad médica móvil para atención primaria en comunidades de difícil acceso.',3,'Activo',6,'Primavera 2026','Guerrero, México',800,680,8,5,40,80,200,400,62,'2026-01-15','2028-06-30','#0891b2','#22d3ee'],
            ];
            $stmtP = $pdo->prepare("INSERT INTO proyectos (id,codigo,nombre,descripcion,ods_id,estado,lider_id,temporada,ubicacion,usuarios_objetivo,usuarios_actuales,actividades_total,actividades_completadas,horas_capacitacion,horas_meta,materiales_entregados,materiales_meta,progreso,fecha_inicio,fecha_fin,color_primario,color_secundario) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            foreach ($projects as $p) $stmtP->execute($p);

            // Discarded projects
            $pdo->exec("INSERT INTO proyectos (id,codigo,nombre,descripcion,ods_id,estado,temporada,ubicacion,usuarios_actuales,fecha_inicio,fecha_descarte,descartado_motivo) VALUES
              (7,'PRJ-D01','Huertos Urbanos','Proyecto de huertos comunitarios en zonas urbanas.',2,'Descartado','Otoño 2025','CDMX',150,'2026-02-15','2026-02-15','Falta de financiamiento'),
              (8,'PRJ-D02','Talleres de Arte Comunitario','Talleres de arte y cultura para niños en riesgo.',4,'Descartado','Primavera 2025','Monterrey',85,'2026-01-20','2026-01-20','Reorganización de prioridades'),
              (9,'PRJ-D03','Biblioteca Móvil','Servicio de biblioteca itinerante para comunidades rurales.',4,'Descartado','Otoño 2025','Jalisco',200,'2025-12-10','2025-12-10','Duplicado con otro proyecto'),
              (10,'PRJ-D04','Capacitación en Oficios','Cursos de carpintería, electricidad y plomería.',8,'Descartado','Primavera 2025','Veracruz',120,'2025-11-05','2025-11-05','Falta de participantes')");
            echo '<div class="step ok">✓ 6 proyectos activos + 4 descartados insertados</div>';

            // Inscripciones
            $inscs = [[1,1,'Líder'],[1,3,'Colaborador'],[1,4,'Participante'],[2,1,'Líder'],[2,2,'Colaborador'],[2,3,'Colaborador'],[3,1,'Líder'],[3,2,'Líder'],[3,3,'Líder']];
            $stmtI = $pdo->prepare("INSERT IGNORE INTO inscripciones (usuario_id,proyecto_id,rol_proyecto) VALUES (?,?,?)");
            foreach ($inscs as $i) $stmtI->execute($i);
            echo '<div class="step ok">✓ Inscripciones creadas</div>';

            // Activities
            $acts = [
                [1,'Taller de alfabetización digital','Taller de capacitación digital con 45 participantes. Se documentaron testimonios.','2025-01-15','Actividad','Publicado',1],
                [1,'Jornada de vacunación comunitaria','Jornada de salud con brigada médica. Se atendieron 200 personas.','2025-02-22','Actividad','Publicado',1],
                [1,'Feria de emprendimiento femenino','Feria con 30 emprendedoras locales.','2025-03-10','Actividad','Borrador',0],
                [2,'Brigada médica zona norte','Atención a 150 familias.','2025-03-15','Actividad','Publicado',1],
                [3,'Capacitación en emprendimiento','Taller de plan de negocios con 50 mujeres.','2026-02-10','Actividad','Publicado',0],
                [4,'Siembra de árboles','Primera jornada de siembra con 100 voluntarios.','2025-04-10','Actividad','Publicado',1],
                [5,'Apertura del comedor piloto','Inauguración del primer comedor comunitario.','2024-12-15','Hito','Publicado',1],
                [6,'Primera consulta médica móvil','Primer recorrido de la clínica móvil.','2026-01-20','Actividad','Publicado',1],
            ];
            $stmtA = $pdo->prepare("INSERT INTO actividades (proyecto_id,titulo,descripcion,fecha,tipo,estado,evidencia) VALUES (?,?,?,?,?,?,?)");
            foreach ($acts as $a) $stmtA->execute($a);
            echo '<div class="step ok">✓ Actividades insertadas</div>';

            // Timeline
            $tls = [
                [1,'2025-01-15','Hito','Inicio del Proyecto','Reunión de arranque con comunidad y líder del proyecto.',0],
                [1,'2025-02-02','Actividad','Primera Capacitación','Taller de capacitación digital con 45 participantes.',1],
                [1,'2025-02-20','Reporte','Informe de Progreso','Reporte de avance con métricas actualizadas.',1],
                [1,'2025-03-10','Actividad','Segunda Capacitación','Módulo avanzado con 40 participantes.',1],
                [2,'2025-03-01','Hito','Inicio del Proyecto','Reunión de arranque con comunidades objetivo.',0],
                [2,'2025-03-15','Actividad','Brigada Médica #1','150 familias atendidas.',1],
                [3,'2026-02-01','Hito','Inicio del Proyecto','Lanzamiento del programa.',0],
                [4,'2025-04-05','Hito','Inicio del Proyecto','Reunión con escuelas y líderes.',0],
                [4,'2025-04-10','Actividad','Primera Siembra','500 árboles plantados.',1],
                [5,'2024-12-01','Hito','Inicio del Proyecto','Inauguración del programa.',1],
                [5,'2025-08-25','Hito','Cierre del Proyecto','Proyecto completado. 2300 familias beneficiadas.',1],
                [6,'2026-01-15','Hito','Inicio del Proyecto','Puesta en marcha.',0],
                [6,'2026-01-20','Actividad','Primera Consulta Móvil','45 pacientes en 3 comunidades.',1],
            ];
            $stmtTl = $pdo->prepare("INSERT INTO timeline (proyecto_id,fecha,tipo,titulo,descripcion,evidencia) VALUES (?,?,?,?,?,?)");
            foreach ($tls as $t) $stmtTl->execute($t);
            echo '<div class="step ok">✓ Timeline insertado</div>';

            // Metrics
            $metrics = [
                [1,500,15,50,'$50,000 MXN',65,320,8,92,0,0,0,''],
                [2,1500,10,100,'$80,000 MXN',72,1200,7,95,0,0,0,''],
                [3,500,20,80,'$40,000 MXN',45,450,5,88,0,0,0,''],
                [4,1000,5,200,'$30,000 MXN',30,890,3,90,0,0,0,''],
                [5,2500,25,300,'$120,000 MXN',100,2300,12,96,2300,92,88,'Asegurar continuidad del financiamiento desde etapa inicial.'],
                [6,800,12,60,'$95,000 MXN',62,680,5,94,0,0,0,''],
            ];
            $stmtMet = $pdo->prepare("INSERT INTO metricas (proyecto_id,poblacion_objetivo,linea_base,alcance_inicial,recursos_asignados,progreso_general,beneficiarios_actuales,sesiones_realizadas,satisfaccion,alcance_total,indice_impacto,sostenibilidad,lecciones_aprendidas) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
            foreach ($metrics as $m) $stmtMet->execute($m);
            echo '<div class="step ok">✓ Métricas insertadas</div>';

            // Horas
            $horas = [
                [1,1,'2026-04-10',4,'Taller de alfabetización digital con adultos mayores.','Aprobado'],
                [1,1,'2026-04-12',3,'Apoyo en organización de materiales didácticos.','Pendiente'],
                [1,4,'2026-04-05',6,'Jornada de siembra de árboles.','Rechazado'],
                [2,2,'2026-04-08',5,'Capacitación en administración de medicamentos.','Aprobado'],
                [2,3,'2026-04-15',2,'Revisión de planes de negocio.','Pendiente'],
            ];
            $stmtH = $pdo->prepare("INSERT INTO horas_servicio (usuario_id,proyecto_id,fecha,horas,descripcion,estado) VALUES (?,?,?,?,?,?)");
            foreach ($horas as $h) $stmtH->execute($h);
            echo '<div class="step ok">✓ Horas de servicio insertadas</div>';

            // Testimonios
            $tests = [
                [1,1,'Mi experiencia en el programa de alfabetización digital fue increíble. Aprendí a usar la computadora y ahora puedo ayudar a mis hijos con sus tareas.',4,'Visible'],
                [2,3,'El programa de emprendimiento me dio las herramientas que necesitaba para iniciar mi negocio de bordados.',4,'Visible'],
                [1,4,'Participar en las jornadas de siembra me conectó con mi comunidad y con la naturaleza.',3,'Oculto'],
            ];
            $stmtT = $pdo->prepare("INSERT INTO testimonios (usuario_id,proyecto_id,contenido,calificacion,visibilidad) VALUES (?,?,?,?,?)");
            foreach ($tests as $t) $stmtT->execute($t);
            echo '<div class="step ok">✓ Testimonios insertados</div>';

            // Tendencia
            $tend = [
                ['T1 2024',0,10500,85],['T2 2024',0,16000,83],
                ['T3 2024',0,25000,87],['T4 2024',0,31500,85],
                ['T1 2025',105,39800,87],['T2 2025',124,45200,92],
            ];
            $stmtTend = $pdo->prepare("INSERT INTO tendencia_crecimiento (periodo,proyectos,beneficiarios,impacto_porcentaje) VALUES (?,?,?,?)");
            foreach ($tend as $t) $stmtTend->execute($t);

            // Historias
            $pdo->exec("INSERT INTO historias_impacto (mes,anio,tipo,tiene_fotos,tiene_video,titulo,descripcion,cita,cita_autor) VALUES
              ('Junio',2025,'Hito',1,0,'Graduación de la primera generación','45 jóvenes completaron el programa de habilidades digitales. El 89% consiguió empleo en los siguientes 3 meses.','Este programa me cambió la vida. Ahora tengo herramientas para construir mi futuro.','Andrea, 22 años, Oaxaca'),
              ('Mayo',2025,'Actividad',0,1,'Jornada de salud comunitaria','Se atendieron 380 personas en una sola jornada. Se detectaron y canalizaron 28 casos de riesgo.','Nunca había tenido acceso a un médico. Gracias a este programa me detectaron a tiempo.','Carmen, 54 años, Chiapas')");

            // Métricas mensuales
            $pdo->exec("INSERT INTO metricas_globales_mensuales (mes,proyectos,beneficiarios) VALUES ('Ene',10,1200),('Feb',14,1800),('Mar',18,2400),('Abr',22,3200),('May',26,4100),('Jun',28,4800)");

            // Distribución área
            $pdo->exec("INSERT INTO distribucion_area (area,valor,color) VALUES ('Educación',35,'#2563eb'),('Salud',28,'#059669'),('Medio Ambiente',20,'#16a34a'),('Igualdad',17,'#7c3aed')");

            echo '<div class="step ok">✓ Todos los datos de ejemplo insertados</div>';
        }
    } catch (PDOException $e) {
        echo '<div class="step err">✕ Error insertando datos: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }

    // Step 5: Update config
    $configContent = '<?php
define(\'DB_HOST\', \'' . addslashes($host) . '\');
define(\'DB_USER\', \'' . addslashes($user) . '\');
define(\'DB_PASS\', \'' . addslashes($pass) . '\');
define(\'DB_NAME\', \'' . addslashes($dbname) . '\');

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4",
                DB_USER, DB_PASS,
                [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode([\'success\'=>false,\'error\'=>\'Error de conexión: \'.$e->getMessage()]));
        }
    }
    return $pdo;
}
if (session_status() === PHP_SESSION_NONE) session_start();
function isLoggedIn() { return isset($_SESSION[\'user_id\'], $_SESSION[\'user_nombre\'], $_SESSION[\'user_email\'], $_SESSION[\'user_rol\']); }
function getCurrentUser() {
    if (!isLoggedIn()) return null;
    return [\'id\'=>$_SESSION[\'user_id\'],\'nombre\'=>$_SESSION[\'user_nombre\'],\'email\'=>$_SESSION[\'user_email\'],\'rol\'=>$_SESSION[\'user_rol\'],\'initials\'=>$_SESSION[\'user_initials\']??\'\',\'color\'=>$_SESSION[\'user_color\']??\'#2563eb\'];
}
function requireLogin() { if (!isLoggedIn()) { header(\'Location: login.php\'); exit; } }
function hasRole($role) {
    if (!isLoggedIn()) return false;
    $roles = [\'usuario\'=>1,\'admin\'=>2,\'superadmin\'=>3];
    return ($roles[$_SESSION[\'user_rol\']]??0) >= ($roles[$role]??0);
}
function jsonResponse($data, $code=200) { http_response_code($code); header(\'Content-Type: application/json\'); echo json_encode($data); exit; }
';
    file_put_contents(__DIR__ . '/config/db.php', $configContent);
    echo '<div class="step ok">✓ Archivo de configuración actualizado</div>';

    echo '</div>';
    echo '<div class="step ok" style="margin-top:1.25rem;font-size:1rem;font-weight:600">🎉 ¡Instalación completada exitosamente!</div>';
    echo '<div style="background:#f0fdf4;border:1px solid #86efac;border-radius:8px;padding:1rem;margin-top:1rem;font-size:.85rem;color:#166534">
      <strong>Credenciales de acceso:</strong><br><br>
      👤 <strong>Usuario normal:</strong> usuario@impacto.org / user123<br>
      🛡️ <strong>Administrador:</strong> admin@impacto.org / admin123<br>
      ⭐ <strong>Super Admin:</strong> superadmin@impacto.org / admin123
    </div>';
    echo '<a href="index.php" class="btn">Ir al Sitio →</a>';
    echo '</div></body></html>';
    exit;
}
?>
<div class="card">
  <h1>⚙️ Instalador — Impacto Social</h1>
  <p>Configura la conexión a MySQL para instalar la base de datos y los datos de ejemplo.</p>
  <form method="POST">
    <input type="hidden" name="step" value="install">
    <div class="config">
      <label>Host de MySQL</label>
      <input type="text" name="host" value="localhost" placeholder="localhost">
      <label>Usuario MySQL</label>
      <input type="text" name="user" value="root" placeholder="root">
      <label>Contraseña MySQL</label>
      <input type="password" name="pass" value="" placeholder="(vacío si no tiene contraseña)">
      <label>Nombre de la base de datos</label>
      <input type="text" name="dbname" value="impacto_social" placeholder="impacto_social">
    </div>
    <button type="submit" class="btn">🚀 Instalar Ahora</button>
  </form>
  <div style="margin-top:1rem;font-size:.78rem;color:#94a3b8;text-align:center">
    Elimina este archivo (install.php) después de instalar por seguridad.
  </div>
</div>
</body>
</html>
