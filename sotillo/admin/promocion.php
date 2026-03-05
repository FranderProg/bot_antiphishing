<?php
$pageTitle = 'Promoción de Alumnos';
require_once '../includes/header.php';
verificarRol(['admin']);

$db = getDB();
$añoEscolarActual = getAñoEscolarActual();
$mensaje = '';
$tipoMensaje = '';

// Procesar promoción
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['promover'])) {
    $alumnoId = intval($_POST['alumno_id']);
    $añoActualId = intval($_POST['año_actual_id']);
    
    // Buscar el siguiente año
    $stmt = $db->prepare("SELECT * FROM años_academicos WHERE numero = (SELECT numero + 1 FROM años_academicos WHERE id = ?) AND activo = 1");
    $stmt->execute([$añoActualId]);
    $siguienteAño = $stmt->fetch();
    
    if ($siguienteAño) {
        try {
            // Actualizar año del alumno
            $stmt = $db->prepare("UPDATE alumnos SET año_id = ? WHERE id = ?");
            $stmt->execute([$siguienteAño['id'], $alumnoId]);
            $mensaje = 'Alumno promovido exitosamente al ' . $siguienteAño['nombre'];
            $tipoMensaje = 'success';
        } catch (PDOException $e) {
            $mensaje = 'Error al promover al alumno';
            $tipoMensaje = 'danger';
        }
    } else {
        // Si es 6to año, se gradúa (podríamos poner año_id = null o un estado 'graduado')
        $mensaje = 'El alumno ya está en el último año (Graduado)';
        $tipoMensaje = 'info';
    }
}

// Filtros
$filtroAño = $_GET['año'] ?? '';
$filtroSeccion = $_GET['seccion'] ?? '';

// Obtener años y secciones
$años = $db->query("SELECT * FROM años_academicos WHERE activo = 1 ORDER BY numero")->fetchAll();
$secciones = $db->query("SELECT * FROM secciones WHERE activo = 1 ORDER BY nombre")->fetchAll();

// Obtener alumnos candidatos a promoción (solo si hay filtros)
$alumnos = [];
if ($filtroAño && $filtroSeccion) {
    // Esta consulta es compleja: verifica que el alumno tenga notas aprobatorias en todas sus materias
    // Simplificación: Obtenemos alumnos y luego verificamos sus promedios en PHP
    $stmt = $db->prepare("
        SELECT a.*, año.numero as año_numero, año.nombre as año_nombre
        FROM alumnos a
        JOIN años_academicos año ON a.año_id = año.id
        WHERE a.año_id = ? AND a.seccion_id = ? AND a.activo = 1
    ");
    $stmt->execute([$filtroAño, $filtroSeccion]);
    $listaAlumnos = $stmt->fetchAll();
    
    foreach ($listaAlumnos as $alumno) {
        // Obtener materias del año del alumno
        $stmt = $db->prepare("SELECT id FROM materias WHERE año_id = ? AND activo = 1");
        $stmt->execute([$alumno['año_id']]);
        $materias = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $materiasAprobadas = 0;
        $totalMaterias = count($materias);
        $promedioGeneral = 0;
        
        if ($totalMaterias > 0) {
            foreach ($materias as $materiaId) {
                // Verificar notas de los 3 lapsos
                $stmt = $db->prepare("
                    SELECT nota FROM notas 
                    WHERE alumno_id = ? AND materia_id = ? AND año_escolar = ?
                ");
                $stmt->execute([$alumno['id'], $materiaId, $añoEscolarActual]);
                $notas = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                // Criterio: Debe tener 3 notas y todas >= 10
                if (count($notas) == 3 && min($notas) >= 10) {
                    $materiasAprobadas++;
                    $promedioGeneral += array_sum($notas) / 3;
                }
            }
            $promedioGeneral = $promedioGeneral / $totalMaterias;
        }
        
        $alumno['materias_aprobadas'] = $materiasAprobadas;
        $alumno['total_materias'] = $totalMaterias;
        $alumno['promedio_general'] = $promedioGeneral;
        $alumno['puede_promover'] = ($totalMaterias > 0 && $materiasAprobadas == $totalMaterias);
        
        $alumnos[] = $alumno;
    }
}
?>

<div class="dashboard-wrapper">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <h4><i class="fas fa-graduation-cap me-2"></i>SotilloNotas</h4>
            <p>Panel de Administración</p>
        </div>
        
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="fas fa-home"></i><span>Dashboard</span></a></li>
            <li><a href="alumnos.php"><i class="fas fa-user-graduate"></i><span>Alumnos</span></a></li>
            <li><a href="profesores.php"><i class="fas fa-chalkboard-teacher"></i><span>Profesores</span></a></li>
            <li><a href="materias.php"><i class="fas fa-book"></i><span>Materias</span></a></li>
            <li><a href="años.php"><i class="fas fa-calendar-alt"></i><span>Años Académicos</span></a></li>
            <li><a href="secciones.php"><i class="fas fa-layer-group"></i><span>Secciones</span></a></li>
            <li><a href="asignaciones.php"><i class="fas fa-tasks"></i><span>Asignaciones</span></a></li>
            <li><a href="notas.php"><i class="fas fa-chart-line"></i><span>Notas</span></a></li>
            <li><a href="promocion.php" class="active"><i class="fas fa-level-up-alt"></i><span>Promoción</span></a></li>
        </ul>
        
        <div class="sidebar-footer">
            <div class="user-info">
                <div class="user-avatar"><i class="fas fa-user-shield"></i></div>
                <div class="user-details">
                    <h6><?php echo $usuario['nombre']; ?></h6>
                    <p>Administrador</p>
                </div>
            </div>
            <a href="../logout.php" class="btn btn-danger btn-sm w-100">
                <i class="fas fa-sign-out-alt me-2"></i>Cerrar Sesión
            </a>
        </div>
    </aside>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="top-navbar">
            <h1 class="page-title">Promoción de Alumnos</h1>
            <span class="badge bg-primary fs-6">Año Escolar <?php echo $añoEscolarActual; ?></span>
        </div>
        
        <div class="content-area">
            <?php if ($mensaje): ?>
                <div class="alert alert-<?php echo $tipoMensaje; ?> alert-dismissible fade show" role="alert">
                    <?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Importante:</strong> La promoción de alumnos es irreversible. Asegúrese de que todas las notas estén cargadas correctamente antes de proceder.
                Para aprobar, el alumno debe tener notas en los 3 lapsos y un mínimo de 10 puntos en cada lapso por materia.
            </div>
            
            <!-- Filtros -->
            <div class="filter-section">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label">Año Académico Actual</label>
                        <select class="form-select" name="año" onchange="this.form.submit()" required>
                            <option value="">Seleccione...</option>
                            <?php foreach ($años as $año): ?>
                                <option value="<?php echo $año['id']; ?>" <?php echo $filtroAño == $año['id'] ? 'selected' : ''; ?>>
                                    <?php echo $año['nombre']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-5">
                        <label class="form-label">Sección</label>
                        <select class="form-select" name="seccion" onchange="this.form.submit()" required>
                            <option value="">Seleccione...</option>
                            <?php foreach ($secciones as $seccion): ?>
                                <option value="<?php echo $seccion['id']; ?>" <?php echo $filtroSeccion == $seccion['id'] ? 'selected' : ''; ?>>
                                    Sección <?php echo $seccion['nombre']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>
            
            <!-- Tabla de Candidatos -->
            <div class="table-card">
                <div class="table-card-header">
                    <h5><i class="fas fa-user-graduate me-2"></i>Estado Académico</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Alumno</th>
                                <th>Cédula</th>
                                <th>Materias Aprobadas</th>
                                <th>Promedio General</th>
                                <th>Estado</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($alumnos)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-5">
                                        <?php if (!$filtroAño || !$filtroSeccion): ?>
                                            <i class="fas fa-filter fa-3x mb-3 d-block"></i>
                                            <h5>Seleccione Año y Sección</h5>
                                        <?php else: ?>
                                            <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                            <h5>No se encontraron alumnos</h5>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($alumnos as $alumno): ?>
                                    <tr>
                                        <td><strong><?php echo $alumno['nombre_completo']; ?></strong></td>
                                        <td><?php echo $alumno['cedula']; ?></td>
                                        <td>
                                            <?php echo $alumno['materias_aprobadas']; ?> / <?php echo $alumno['total_materias']; ?>
                                        </td>
                                        <td>
                                            <span class="fw-bold"><?php echo number_format($alumno['promedio_general'], 2); ?></span>
                                        </td>
                                        <td>
                                            <?php if ($alumno['puede_promover']): ?>
                                                <span class="badge bg-success">Aprobado</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Reprobado / Pendiente</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($alumno['puede_promover']): ?>
                                                <form method="POST" onsubmit="return confirm('¿Está seguro de promover a este alumno al siguiente año?')">
                                                    <input type="hidden" name="promover" value="1">
                                                    <input type="hidden" name="alumno_id" value="<?php echo $alumno['id']; ?>">
                                                    <input type="hidden" name="año_actual_id" value="<?php echo $alumno['año_id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-success">
                                                        <i class="fas fa-level-up-alt me-1"></i>Promover
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-secondary" disabled>
                                                    <i class="fas fa-lock"></i>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>

<?php require_once '../includes/footer.php'; ?>
