<?php
$pageTitle = 'Gestión de Materias';
require_once '../includes/header.php';
verificarRol(['admin']);

$db = getDB();
$mensaje = '';
$tipoMensaje = '';

// Obtener años para el formulario
$años = $db->query("SELECT * FROM años_academicos WHERE activo = 1 ORDER BY numero")->fetchAll();

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    
    if ($accion === 'crear') {
        $nombre = limpiar($_POST['nombre']);
        $añoId = intval($_POST['año_id']);
        $descripcion = limpiar($_POST['descripcion']);
        
        try {
            $stmt = $db->prepare("INSERT INTO materias (nombre, año_id, descripcion) VALUES (?, ?, ?)");
            $stmt->execute([$nombre, $añoId, $descripcion]);
            $mensaje = 'Materia creada exitosamente';
            $tipoMensaje = 'success';
        } catch (PDOException $e) {
            $mensaje = 'Error: La materia ya existe para este año';
            $tipoMensaje = 'danger';
        }
    }
    
    if ($accion === 'editar') {
        $id = intval($_POST['id']);
        $nombre = limpiar($_POST['nombre']);
        $añoId = intval($_POST['año_id']);
        $descripcion = limpiar($_POST['descripcion']);
        
        try {
            $stmt = $db->prepare("UPDATE materias SET nombre = ?, año_id = ?, descripcion = ? WHERE id = ?");
            $stmt->execute([$nombre, $añoId, $descripcion, $id]);
            $mensaje = 'Materia actualizada exitosamente';
            $tipoMensaje = 'success';
        } catch (PDOException $e) {
            $mensaje = 'Error al actualizar la materia';
            $tipoMensaje = 'danger';
        }
    }
    
    if ($accion === 'eliminar') {
        $id = intval($_POST['id']);
        
        try {
            $stmt = $db->prepare("UPDATE materias SET activo = 0 WHERE id = ?");
            $stmt->execute([$id]);
            $mensaje = 'Materia desactivada exitosamente';
            $tipoMensaje = 'warning';
        } catch (PDOException $e) {
            $mensaje = 'Error al desactivar la materia';
            $tipoMensaje = 'danger';
        }
    }
}

// Filtro por año
$filtroAño = $_GET['año'] ?? '';

// Construir query
$query = "
    SELECT m.*, a.nombre as año_nombre, a.numero as año_numero, a.turno
    FROM materias m
    JOIN años_academicos a ON m.año_id = a.id
    WHERE m.activo = 1
";

$params = [];
if ($filtroAño) {
    $query .= " AND m.año_id = ?";
    $params[] = $filtroAño;
}

$query .= " ORDER BY a.numero, m.nombre";

$stmt = $db->prepare($query);
$stmt->execute($params);
$materias = $stmt->fetchAll();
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
            <li><a href="materias.php" class="active"><i class="fas fa-book"></i><span>Materias</span></a></li>
            <li><a href="años.php"><i class="fas fa-calendar-alt"></i><span>Años Académicos</span></a></li>
            <li><a href="secciones.php"><i class="fas fa-layer-group"></i><span>Secciones</span></a></li>
            <li><a href="asignaciones.php"><i class="fas fa-tasks"></i><span>Asignaciones</span></a></li>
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
            <h1 class="page-title">Gestión de Materias</h1>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCrear">
                <i class="fas fa-plus me-2"></i>Nueva Materia
            </button>
        </div>
        
        <div class="content-area">
            <?php if ($mensaje): ?>
                <div class="alert alert-<?php echo $tipoMensaje; ?> alert-dismissible fade show" role="alert">
                    <?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Filtros -->
            <div class="filter-section">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-6">
                        <label class="form-label"><i class="fas fa-filter me-2"></i>Filtrar por Año</label>
                        <select class="form-select" name="año" onchange="this.form.submit()">
                            <option value="">Todas las materias</option>
                            <?php foreach ($años as $año): ?>
                                <option value="<?php echo $año['id']; ?>" <?php echo $filtroAño == $año['id'] ? 'selected' : ''; ?>>
                                    <?php echo $año['nombre']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <?php if ($filtroAño): ?>
                            <a href="materias.php" class="btn btn-secondary">
                                <i class="fas fa-times me-2"></i>Limpiar Filtro
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            
            <!-- Tabla de Materias -->
            <div class="table-card">
                <div class="table-card-header">
                    <h5><i class="fas fa-book me-2"></i>Lista de Materias (<?php echo count($materias); ?>)</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Año Académico</th>
                                <th>Turno</th>
                                <th>Descripción</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($materias)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                        No hay materias registradas
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($materias as $materia): ?>
                                    <tr>
                                        <td><strong><?php echo $materia['nombre']; ?></strong></td>
                                        <td>
                                            <span class="badge bg-primary">
                                                <?php echo $materia['año_nombre']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $materia['turno'] === 'mañana' ? 'bg-info' : 'bg-warning'; ?>">
                                                <?php echo ucfirst($materia['turno']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $materia['descripcion'] ?: '-'; ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-warning" 
                                                    onclick="editarMateria(<?php echo htmlspecialchars(json_encode($materia)); ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('¿Desactivar esta materia?')">
                                                <input type="hidden" name="accion" value="eliminar">
                                                <input type="hidden" name="id" value="<?php echo $materia['id']; ?>">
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

<!-- Modal Crear -->
<div class="modal fade" id="modalCrear" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Nueva Materia</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="accion" value="crear">
                    
                    <div class="mb-3">
                        <label class="form-label">Nombre de la Materia</label>
                        <input type="text" class="form-control" name="nombre" required 
                               placeholder="Ej: Matemática">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Año Académico</label>
                        <select class="form-select" name="año_id" required>
                            <option value="">Seleccione...</option>
                            <?php foreach ($años as $año): ?>
                                <option value="<?php echo $año['id']; ?>">
                                    <?php echo $año['nombre']; ?> (<?php echo ucfirst($año['turno']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <textarea class="form-control" name="descripcion" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Crear Materia</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Editar -->
<div class="modal fade" id="modalEditar" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Editar Materia</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="accion" value="editar">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="mb-3">
                        <label class="form-label">Nombre de la Materia</label>
                        <input type="text" class="form-control" name="nombre" id="edit_nombre" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Año Académico</label>
                        <select class="form-select" name="año_id" id="edit_año_id" required>
                            <?php foreach ($años as $año): ?>
                                <option value="<?php echo $año['id']; ?>">
                                    <?php echo $año['nombre']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <textarea class="form-control" name="descripcion" id="edit_descripcion" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning">Actualizar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editarMateria(materia) {
    document.getElementById('edit_id').value = materia.id;
    document.getElementById('edit_nombre').value = materia.nombre;
    document.getElementById('edit_año_id').value = materia.año_id;
    document.getElementById('edit_descripcion').value = materia.descripcion;
    
    const modal = new bootstrap.Modal(document.getElementById('modalEditar'));
    modal.show();
}
</script>

<?php require_once '../includes/footer.php'; ?>
