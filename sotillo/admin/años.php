<?php
$pageTitle = 'Gestión de Años Académicos';
require_once '../includes/header.php';
verificarRol(['admin']);

$db = getDB();
$mensaje = '';
$tipoMensaje = '';

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    
    if ($accion === 'crear') {
        $numero = intval($_POST['numero']);
        $nombre = limpiar($_POST['nombre']);
        $turno = limpiar($_POST['turno']);
        
        try {
            $stmt = $db->prepare("INSERT INTO años_academicos (numero, nombre, turno) VALUES (?, ?, ?)");
            $stmt->execute([$numero, $nombre, $turno]);
            $mensaje = 'Año académico creado exitosamente';
            $tipoMensaje = 'success';
        } catch (PDOException $e) {
            $mensaje = 'Error: El año ya existe';
            $tipoMensaje = 'danger';
        }
    }
    
    if ($accion === 'editar') {
        $id = intval($_POST['id']);
        $numero = intval($_POST['numero']);
        $nombre = limpiar($_POST['nombre']);
        $turno = limpiar($_POST['turno']);
        
        try {
            $stmt = $db->prepare("UPDATE años_academicos SET numero = ?, nombre = ?, turno = ? WHERE id = ?");
            $stmt->execute([$numero, $nombre, $turno, $id]);
            $mensaje = 'Año académico actualizado exitosamente';
            $tipoMensaje = 'success';
        } catch (PDOException $e) {
            $mensaje = 'Error al actualizar el año académico';
            $tipoMensaje = 'danger';
        }
    }
    
    if ($accion === 'eliminar') {
        $id = intval($_POST['id']);
        
        try {
            $stmt = $db->prepare("UPDATE años_academicos SET activo = 0 WHERE id = ?");
            $stmt->execute([$id]);
            $mensaje = 'Año académico desactivado exitosamente';
            $tipoMensaje = 'warning';
        } catch (PDOException $e) {
            $mensaje = 'Error al desactivar el año académico';
            $tipoMensaje = 'danger';
        }
    }
}

// Obtener todos los años
$stmt = $db->query("SELECT * FROM años_academicos ORDER BY numero ASC");
$años = $stmt->fetchAll();
?>

<div class="dashboard-wrapper">
    <!-- Sidebar (igual que dashboard) -->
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
            <li><a href="años.php" class="active"><i class="fas fa-calendar-alt"></i><span>Años Académicos</span></a></li>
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
            <h1 class="page-title">Años Académicos</h1>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCrear">
                <i class="fas fa-plus me-2"></i>Nuevo Año
            </button>
        </div>
        
        <div class="content-area">
            <?php if ($mensaje): ?>
                <div class="alert alert-<?php echo $tipoMensaje; ?> alert-dismissible fade show" role="alert">
                    <?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="table-card">
                <div class="table-card-header">
                    <h5><i class="fas fa-calendar-alt me-2"></i>Lista de Años Académicos</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Número</th>
                                <th>Nombre</th>
                                <th>Turno</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($años as $año): ?>
                                <tr>
                                    <td><strong><?php echo $año['numero']; ?>°</strong></td>
                                    <td><?php echo $año['nombre']; ?></td>
                                    <td>
                                        <span class="badge <?php echo $año['turno'] === 'mañana' ? 'bg-info' : 'bg-warning'; ?>">
                                            <i class="fas fa-<?php echo $año['turno'] === 'mañana' ? 'sun' : 'moon'; ?> me-1"></i>
                                            <?php echo ucfirst($año['turno']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($año['activo']): ?>
                                            <span class="badge bg-success">Activo</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactivo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-warning" onclick="editarAño(<?php echo htmlspecialchars(json_encode($año)); ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if ($año['activo']): ?>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('¿Desactivar este año?')">
                                                <input type="hidden" name="accion" value="eliminar">
                                                <input type="hidden" name="id" value="<?php echo $año['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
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
                <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Nuevo Año Académico</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="accion" value="crear">
                    
                    <div class="mb-3">
                        <label class="form-label">Número del Año</label>
                        <select class="form-select" name="numero" required>
                            <option value="">Seleccione...</option>
                            <option value="1">1° Año</option>
                            <option value="2">2° Año</option>
                            <option value="3">3° Año</option>
                            <option value="4">4° Año</option>
                            <option value="5">5° Año</option>
                            <option value="6">6° Año</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Nombre</label>
                        <input type="text" class="form-control" name="nombre" required 
                               placeholder="Ej: Primer Año">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Turno</label>
                        <select class="form-select" name="turno" required>
                            <option value="">Seleccione...</option>
                            <option value="mañana">Mañana</option>
                            <option value="tarde">Tarde</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Crear Año</button>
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
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Editar Año Académico</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="accion" value="editar">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="mb-3">
                        <label class="form-label">Número del Año</label>
                        <select class="form-select" name="numero" id="edit_numero" required>
                            <option value="1">1° Año</option>
                            <option value="2">2° Año</option>
                            <option value="3">3° Año</option>
                            <option value="4">4° Año</option>
                            <option value="5">5° Año</option>
                            <option value="6">6° Año</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Nombre</label>
                        <input type="text" class="form-control" name="nombre" id="edit_nombre" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Turno</label>
                        <select class="form-select" name="turno" id="edit_turno" required>
                            <option value="mañana">Mañana</option>
                            <option value="tarde">Tarde</option>
                        </select>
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
function editarAño(año) {
    document.getElementById('edit_id').value = año.id;
    document.getElementById('edit_numero').value = año.numero;
    document.getElementById('edit_nombre').value = año.nombre;
    document.getElementById('edit_turno').value = año.turno;
    
    const modal = new bootstrap.Modal(document.getElementById('modalEditar'));
    modal.show();
}
</script>

<?php require_once '../includes/footer.php'; ?>
