<?php
$pageTitle = 'Visualización de Notas';
require_once '../includes/header.php';
verificarRol(['admin']);

$db = getDB();
$añoEscolarActual = getAñoEscolarActual();

// Filtros
$filtroAño = $_GET['año'] ?? '';
$filtroSeccion = $_GET['seccion'] ?? '';
$filtroMateria = $_GET['materia'] ?? '';
$filtroLapso = $_GET['lapso'] ?? 1;

// Obtener datos para filtros
$años = $db->query("SELECT * FROM años_academicos WHERE activo = 1 ORDER BY numero")->fetchAll();
$secciones = $db->query("SELECT * FROM secciones WHERE activo = 1 ORDER BY nombre")->fetchAll();

// Obtener materias según año seleccionado
$materias = [];
if ($filtroAño) {
    $stmt = $db->prepare("SELECT * FROM materias WHERE año_id = ? AND activo = 1 ORDER BY nombre");
    $stmt->execute([$filtroAño]);
    $materias = $stmt->fetchAll();
}

// Construir query de notas
$query = "
    SELECT 
        a.id as alumno_id,
        a.nombre_completo as alumno,
        a.cedula,
        m.nombre as materia,
        n.nota,
        n.observaciones,
        p.nombre_completo as profesor
    FROM alumnos a
    JOIN materias m ON m.año_id = a.año_id
    LEFT JOIN notas n ON n.alumno_id = a.id 
        AND n.materia_id = m.id 
        AND n.lapso_id = ? 
        AND n.año_escolar = ?
    LEFT JOIN profesores p ON n.profesor_id = p.id
    WHERE a.activo = 1
";

$params = [$filtroLapso, $añoEscolarActual];

if ($filtroAño) {
    $query .= " AND a.año_id = ?";
    $params[] = $filtroAño;
}
if ($filtroSeccion) {
    $query .= " AND a.seccion_id = ?";
    $params[] = $filtroSeccion;
}
if ($filtroMateria) {
    $query .= " AND m.id = ?";
    $params[] = $filtroMateria;
}

$query .= " ORDER BY a.nombre_completo, m.nombre";

// Solo ejecutar si hay filtros seleccionados para evitar cargar demasiados datos
$notas = [];
if ($filtroAño && $filtroSeccion) {
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $notas = $stmt->fetchAll();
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
            <li><a href="notas.php" class="active"><i class="fas fa-chart-line"></i><span>Notas</span></a></li>
            <li><a href="promocion.php"><i class="fas fa-level-up-alt"></i><span>Promoción</span></a></li>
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
            <h1 class="page-title">Visualización de Notas</h1>
            <button class="btn btn-success" onclick="exportarExcel()" <?php echo empty($notas) ? 'disabled' : ''; ?>>
                <i class="fas fa-file-excel me-2"></i>Exportar
            </button>
        </div>
        
        <div class="content-area">
            <!-- Filtros -->
            <div class="filter-section">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">Año Académico</label>
                        <select class="form-select" name="año" onchange="this.form.submit()" required>
                            <option value="">Seleccione...</option>
                            <?php foreach ($años as $año): ?>
                                <option value="<?php echo $año['id']; ?>" <?php echo $filtroAño == $año['id'] ? 'selected' : ''; ?>>
                                    <?php echo $año['nombre']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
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
                    
                    <div class="col-md-3">
                        <label class="form-label">Lapso</label>
                        <select class="form-select" name="lapso" onchange="this.form.submit()">
                            <option value="1" <?php echo $filtroLapso == 1 ? 'selected' : ''; ?>>1er Lapso</option>
                            <option value="2" <?php echo $filtroLapso == 2 ? 'selected' : ''; ?>>2do Lapso</option>
                            <option value="3" <?php echo $filtroLapso == 3 ? 'selected' : ''; ?>>3er Lapso</option>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label">Materia (Opcional)</label>
                        <select class="form-select" name="materia" onchange="this.form.submit()" <?php echo empty($materias) ? 'disabled' : ''; ?>>
                            <option value="">Todas las materias</option>
                            <?php foreach ($materias as $mat): ?>
                                <option value="<?php echo $mat['id']; ?>" <?php echo $filtroMateria == $mat['id'] ? 'selected' : ''; ?>>
                                    <?php echo $mat['nombre']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>
            
            <!-- Tabla de Notas -->
            <div class="table-card">
                <div class="table-card-header">
                    <h5><i class="fas fa-list-ol me-2"></i>Registro de Notas</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover" id="tablaNotas">
                        <thead>
                            <tr>
                                <th>Alumno</th>
                                <th>Cédula</th>
                                <th>Materia</th>
                                <th>Nota</th>
                                <th>Estado</th>
                                <th>Profesor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($notas)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-5">
                                        <?php if (!$filtroAño || !$filtroSeccion): ?>
                                            <i class="fas fa-filter fa-3x mb-3 d-block"></i>
                                            <h5>Seleccione Año y Sección</h5>
                                            <p>Para visualizar las notas debe aplicar los filtros básicos.</p>
                                        <?php else: ?>
                                            <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                            <h5>No se encontraron registros</h5>
                                            <p>No hay alumnos o notas registradas con estos criterios.</p>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($notas as $nota): ?>
                                    <tr>
                                        <td><strong><?php echo $nota['alumno']; ?></strong></td>
                                        <td><?php echo $nota['cedula']; ?></td>
                                        <td><?php echo $nota['materia']; ?></td>
                                        <td>
                                            <?php if ($nota['nota'] !== null): ?>
                                                <span class="fw-bold"><?php echo number_format($nota['nota'], 2); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($nota['nota'] !== null): ?>
                                                <span class="badge <?php echo getNotaBadgeClass($nota['nota']); ?>">
                                                    <?php echo getNotaEstado($nota['nota']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Sin Nota</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php echo $nota['profesor'] ?: '<span class="text-muted">N/A</span>'; ?>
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

<script>
function exportarExcel() {
    exportarTablaCSV('tablaNotas', 'notas_lapso_<?php echo $filtroLapso; ?>.csv');
}
</script>

<?php require_once '../includes/footer.php'; ?>
