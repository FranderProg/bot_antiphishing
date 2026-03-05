<?php
$pageTitle = 'Asignación de Materias';
require_once '../includes/header.php';
verificarRol(['admin']);

$db = getDB();
$mensaje = '';
$tipoMensaje = '';

// Obtener datos para los selectores
$profesores = $db->query("SELECT * FROM profesores WHERE activo = 1 ORDER BY nombre_completo")->fetchAll();
$años = $db->query("SELECT * FROM años_academicos WHERE activo = 1 ORDER BY numero")->fetchAll();
$secciones = $db->query("SELECT * FROM secciones WHERE activo = 1 ORDER BY nombre")->fetchAll();
$añoEscolarActual = getAñoEscolarActual();

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    
    if ($accion === 'asignar') {
        $profesorId = intval($_POST['profesor_id']);
        $materiaId = intval($_POST['materia_id']);
        $añoId = intval($_POST['año_id']);
        $seccionId = intval($_POST['seccion_id']);
        
        try {
            $stmt = $db->prepare("
                INSERT INTO asignaciones (profesor_id, materia_id, año_id, seccion_id, año_escolar) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$profesorId, $materiaId, $añoId, $seccionId, $añoEscolarActual]);
            $mensaje = 'Asignación creada exitosamente';
            $tipoMensaje = 'success';
        } catch (PDOException $e) {
            $mensaje = 'Error: Esta asignación ya existe para este año escolar';
            $tipoMensaje = 'danger';
        }
    }
    
    if ($accion === 'eliminar') {
        $id = intval($_POST['id']);
        
        try {
            $stmt = $db->prepare("DELETE FROM asignaciones WHERE id = ?");
            $stmt->execute([$id]);
            $mensaje = 'Asignación eliminada exitosamente';
            $tipoMensaje = 'warning';
        } catch (PDOException $e) {
            $mensaje = 'Error al eliminar la asignación';
            $tipoMensaje = 'danger';
        }
    }
}

// Filtros
$filtroProfesor = $_GET['profesor'] ?? '';
$filtroAño = $_GET['año'] ?? '';

// Construir query
$query = "
    SELECT asig.*, 
           p.nombre_completo as profesor, 
           m.nombre as materia, 
           a.nombre as año_nombre, 
           a.numero as año_numero,
           s.nombre as seccion
    FROM asignaciones asig
    JOIN profesores p ON asig.profesor_id = p.id
    JOIN materias m ON asig.materia_id = m.id
    JOIN años_academicos a ON asig.año_id = a.id
    JOIN secciones s ON asig.seccion_id = s.id
    WHERE asig.año_escolar = ?
";

$params = [$añoEscolarActual];

if ($filtroProfesor) {
    $query .= " AND asig.profesor_id = ?";
    $params[] = $filtroProfesor;
}
if ($filtroAño) {
    $query .= " AND asig.año_id = ?";
    $params[] = $filtroAño;
}

$query .= " ORDER BY a.numero, s.nombre, m.nombre";

$stmt = $db->prepare($query);
$stmt->execute($params);
$asignaciones = $stmt->fetchAll();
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
            <li><a href="asignaciones.php" class="active"><i class="fas fa-tasks"></i><span>Asignaciones</span></a></li>
            <li><a href="notas.php"><i class="fas fa-chart-line"></i><span>Notas</span></a></li>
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
            <h1 class="page-title">Asignación de Materias</h1>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAsignar">
                <i class="fas fa-plus me-2"></i>Nueva Asignación
            </button>
        </div>
        
        <div class="content-area">
            <?php if ($mensaje): ?>
                <div class="alert alert-<?php echo $tipoMensaje; ?> alert-dismissible fade show" role="alert">
                    <?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="alert alert-info mb-4">
                <i class="fas fa-info-circle me-2"></i>
                Mostrando asignaciones para el año escolar actual: <strong><?php echo $añoEscolarActual; ?></strong>
            </div>
            
            <!-- Filtros -->
            <div class="filter-section">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label">Filtrar por Profesor</label>
                        <select class="form-select" name="profesor" onchange="this.form.submit()">
                            <option value="">Todos los profesores</option>
                            <?php foreach ($profesores as $prof): ?>
                                <option value="<?php echo $prof['id']; ?>" <?php echo $filtroProfesor == $prof['id'] ? 'selected' : ''; ?>>
                                    <?php echo $prof['nombre_completo']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label">Filtrar por Año Académico</label>
                        <select class="form-select" name="año" onchange="this.form.submit()">
                            <option value="">Todos los años</option>
                            <?php foreach ($años as $año): ?>
                                <option value="<?php echo $año['id']; ?>" <?php echo $filtroAño == $año['id'] ? 'selected' : ''; ?>>
                                    <?php echo $año['nombre']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-4">
                        <?php if ($filtroProfesor || $filtroAño): ?>
                            <a href="asignaciones.php" class="btn btn-secondary w-100">
                                <i class="fas fa-times me-2"></i>Limpiar Filtros
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            
            <!-- Tabla de Asignaciones -->
            <div class="table-card">
                <div class="table-card-header">
                    <h5><i class="fas fa-list me-2"></i>Asignaciones Registradas (<?php echo count($asignaciones); ?>)</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Profesor</th>
                                <th>Materia</th>
                                <th>Año</th>
                                <th>Sección</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($asignaciones)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                        No hay asignaciones registradas
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($asignaciones as $asig): ?>
                                    <tr>
                                        <td>
                                            <i class="fas fa-user-tie text-success me-2"></i>
                                            <?php echo $asig['profesor']; ?>
                                        </td>
                                        <td><strong><?php echo $asig['materia']; ?></strong></td>
                                        <td>
                                            <span class="badge bg-primary">
                                                <?php echo $asig['año_numero']; ?>° Año
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary">
                                                Sección <?php echo $asig['seccion']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar esta asignación?')">
                                                <input type="hidden" name="accion" value="eliminar">
                                                <input type="hidden" name="id" value="<?php echo $asig['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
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

<!-- Modal Asignar -->
<div class="modal fade" id="modalAsignar" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Nueva Asignación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="formAsignar">
                <div class="modal-body">
                    <input type="hidden" name="accion" value="asignar">
                    
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label">Profesor</label>
                            <select class="form-select" name="profesor_id" required>
                                <option value="">Seleccione un profesor...</option>
                                <?php foreach ($profesores as $prof): ?>
                                    <option value="<?php echo $prof['id']; ?>">
                                        <?php echo $prof['nombre_completo']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Año Académico</label>
                            <select class="form-select" name="año_id" id="select_año" required onchange="cargarMaterias()">
                                <option value="">Seleccione un año...</option>
                                <?php foreach ($años as $año): ?>
                                    <option value="<?php echo $año['id']; ?>">
                                        <?php echo $año['nombre']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Sección</label>
                            <select class="form-select" name="seccion_id" required>
                                <option value="">Seleccione una sección...</option>
                                <?php foreach ($secciones as $seccion): ?>
                                    <option value="<?php echo $seccion['id']; ?>">
                                        Sección <?php echo $seccion['nombre']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-12">
                            <label class="form-label">Materia</label>
                            <select class="form-select" name="materia_id" id="select_materia" required disabled>
                                <option value="">Primero seleccione un año...</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Asignación</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
async function cargarMaterias() {
    const añoId = document.getElementById('select_año').value;
    const materiaSelect = document.getElementById('select_materia');
    
    if (!añoId) {
        materiaSelect.innerHTML = '<option value="">Primero seleccione un año...</option>';
        materiaSelect.disabled = true;
        return;
    }
    
    materiaSelect.disabled = true;
    materiaSelect.innerHTML = '<option value="">Cargando materias...</option>';
    
    try {
        // Usar la API que crearemos a continuación
        const response = await fetch(`../api/materias_api.php?año_id=${añoId}`);
        const data = await response.json();
        
        if (data.success) {
            let options = '<option value="">Seleccione una materia...</option>';
            data.data.forEach(materia => {
                options += `<option value="${materia.id}">${materia.nombre}</option>`;
            });
            materiaSelect.innerHTML = options;
            materiaSelect.disabled = false;
        } else {
            materiaSelect.innerHTML = '<option value="">Error al cargar materias</option>';
        }
    } catch (error) {
        console.error('Error:', error);
        materiaSelect.innerHTML = '<option value="">Error de conexión</option>';
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>
