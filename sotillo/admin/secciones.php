<?php
$pageTitle = 'Gestión de Secciones';
require_once '../includes/header.php';
verificarRol(['admin']);

$db = getDB();
$mensaje = '';
$tipoMensaje = '';

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    
    if ($accion === 'crear') {
        $nombre = strtoupper(limpiar($_POST['nombre']));
        $descripcion = limpiar($_POST['descripcion']);
        
        try {
            $stmt = $db->prepare("INSERT INTO secciones (nombre, descripcion) VALUES (?, ?)");
            $stmt->execute([$nombre, $descripcion]);
            $mensaje = 'Sección creada exitosamente';
            $tipoMensaje = 'success';
        } catch (PDOException $e) {
            $mensaje = 'Error: La sección ya existe';
            $tipoMensaje = 'danger';
        }
    }
    
    if ($accion === 'editar') {
        $id = intval($_POST['id']);
        $nombre = strtoupper(limpiar($_POST['nombre']));
        $descripcion = limpiar($_POST['descripcion']);
        
        try {
            $stmt = $db->prepare("UPDATE secciones SET nombre = ?, descripcion = ? WHERE id = ?");
            $stmt->execute([$nombre, $descripcion, $id]);
            $mensaje = 'Sección actualizada exitosamente';
            $tipoMensaje = 'success';
        } catch (PDOException $e) {
            $mensaje = 'Error al actualizar la sección';
            $tipoMensaje = 'danger';
        }
    }
    
    if ($accion === 'eliminar') {
        $id = intval($_POST['id']);
        
        try {
            $stmt = $db->prepare("UPDATE secciones SET activo = 0 WHERE id = ?");
            $stmt->execute([$id]);
            $mensaje = 'Sección desactivada exitosamente';
            $tipoMensaje = 'warning';
        } catch (PDOException $e) {
            $mensaje = 'Error al desactivar la sección';
            $tipoMensaje = 'danger';
        }
    }
}

// Obtener todas las secciones
$stmt = $db->query("SELECT * FROM secciones ORDER BY nombre ASC");
$secciones = $stmt->fetchAll();

// Contar alumnos por sección
$stmt = $db->query("
    SELECT s.id, COUNT(a.id) as total_alumnos
    FROM secciones s
    LEFT JOIN alumnos a ON s.id = a.seccion_id AND a.activo = 1
    GROUP BY s.id
");
$alumnosPorSeccion = [];
while ($row = $stmt->fetch()) {
    $alumnosPorSeccion[$row['id']] = $row['total_alumnos'];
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
            <li><a href="secciones.php" class="active"><i class="fas fa-layer-group"></i><span>Secciones</span></a></li>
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
            <h1 class="page-title">Secciones</h1>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCrear">
                <i class="fas fa-plus me-2"></i>Nueva Sección
            </button>
        </div>
        
        <div class="content-area">
            <?php if ($mensaje): ?>
                <div class="alert alert-<?php echo $tipoMensaje; ?> alert-dismissible fade show" role="alert">
                    <?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="row g-4">
                <?php foreach ($secciones as $seccion): ?>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="icon bg-primary bg-opacity-10 text-primary">
                                    <i class="fas fa-layer-group"></i>
                                </div>
                                <div>
                                    <button class="btn btn-sm btn-warning me-1" 
                                            onclick="editarSeccion(<?php echo htmlspecialchars(json_encode($seccion)); ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php if ($seccion['activo']): ?>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('¿Desactivar esta sección?')">
                                            <input type="hidden" name="accion" value="eliminar">
                                            <input type="hidden" name="id" value="<?php echo $seccion['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <h2 class="mb-2">Sección <?php echo $seccion['nombre']; ?></h2>
                            <p class="text-muted mb-2"><?php echo $seccion['descripcion']; ?></p>
                            
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <span class="badge <?php echo $seccion['activo'] ? 'bg-success' : 'bg-secondary'; ?>">
                                    <?php echo $seccion['activo'] ? 'Activa' : 'Inactiva'; ?>
                                </span>
                                <span class="text-muted">
                                    <i class="fas fa-users me-1"></i>
                                    <?php echo $alumnosPorSeccion[$seccion['id']] ?? 0; ?> alumnos
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <?php if (empty($secciones)): ?>
                    <div class="col-12">
                        <div class="text-center py-5">
                            <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                            <h5 class="text-muted">No hay secciones registradas</h5>
                            <p class="text-muted">Crea la primera sección haciendo clic en "Nueva Sección"</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<!-- Modal Crear -->
<div class="modal fade" id="modalCrear" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Nueva Sección</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="accion" value="crear">
                    
                    <div class="mb-3">
                        <label class="form-label">Nombre de la Sección</label>
                        <input type="text" class="form-control" name="nombre" required 
                               placeholder="Ej: A, B, C" maxlength="10" style="text-transform: uppercase;">
                        <small class="text-muted">Se convertirá automáticamente a mayúsculas</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <input type="text" class="form-control" name="descripcion" 
                               placeholder="Ej: Sección A">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Crear Sección</button>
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
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Editar Sección</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="accion" value="editar">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="mb-3">
                        <label class="form-label">Nombre de la Sección</label>
                        <input type="text" class="form-control" name="nombre" id="edit_nombre" required 
                               maxlength="10" style="text-transform: uppercase;">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <input type="text" class="form-control" name="descripcion" id="edit_descripcion">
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
function editarSeccion(seccion) {
    document.getElementById('edit_id').value = seccion.id;
    document.getElementById('edit_nombre').value = seccion.nombre;
    document.getElementById('edit_descripcion').value = seccion.descripcion;
    
    const modal = new bootstrap.Modal(document.getElementById('modalEditar'));
    modal.show();
}
</script>

<?php require_once '../includes/footer.php'; ?>
