<?php
$pageTitle = 'Gestión de Profesores';
require_once '../includes/header.php';
verificarRol(['admin']);

$db = getDB();
$mensaje = '';
$tipoMensaje = '';

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    
    if ($accion === 'crear') {
        $nombreCompleto = limpiar($_POST['nombre_completo']);
        $cedula = limpiar($_POST['cedula']);
        $telefono = limpiar($_POST['telefono']);
        $email = limpiar($_POST['email']);
        
        try {
            $stmt = $db->prepare("
                INSERT INTO profesores (nombre_completo, cedula, telefono, email) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$nombreCompleto, $cedula, $telefono, $email]);
            
            // Crear usuario para el profesor
            $profesorId = $db->lastInsertId();
            $username = generarUsername($nombreCompleto);
            $password = password_hash('sotillo2024', PASSWORD_DEFAULT);
            
            $stmt = $db->prepare("
                INSERT INTO usuarios (username, password, rol, referencia_id) 
                VALUES (?, ?, 'profesor', ?)
            ");
            $stmt->execute([$username, $password, $profesorId]);
            
            $mensaje = "Profesor creado exitosamente. Usuario: <strong>$username</strong> / Contraseña: <strong>sotillo2024</strong>";
            $tipoMensaje = 'success';
        } catch (PDOException $e) {
            $mensaje = 'Error: La cédula ya está registrada';
            $tipoMensaje = 'danger';
        }
    }
    
    if ($accion === 'editar') {
        $id = intval($_POST['id']);
        $nombreCompleto = limpiar($_POST['nombre_completo']);
        $cedula = limpiar($_POST['cedula']);
        $telefono = limpiar($_POST['telefono']);
        $email = limpiar($_POST['email']);
        
        try {
            $stmt = $db->prepare("
                UPDATE profesores 
                SET nombre_completo = ?, cedula = ?, telefono = ?, email = ? 
                WHERE id = ?
            ");
            $stmt->execute([$nombreCompleto, $cedula, $telefono, $email, $id]);
            $mensaje = 'Profesor actualizado exitosamente';
            $tipoMensaje = 'success';
        } catch (PDOException $e) {
            $mensaje = 'Error al actualizar el profesor';
            $tipoMensaje = 'danger';
        }
    }
    
    if ($accion === 'eliminar') {
        $id = intval($_POST['id']);
        
        try {
            $stmt = $db->prepare("UPDATE profesores SET activo = 0 WHERE id = ?");
            $stmt->execute([$id]);
            
            // Desactivar usuario también
            $stmt = $db->prepare("UPDATE usuarios SET activo = 0 WHERE rol = 'profesor' AND referencia_id = ?");
            $stmt->execute([$id]);
            
            $mensaje = 'Profesor desactivado exitosamente';
            $tipoMensaje = 'warning';
        } catch (PDOException $e) {
            $mensaje = 'Error al desactivar el profesor';
            $tipoMensaje = 'danger';
        }
    }
}

// Obtener profesores activos
$stmt = $db->query("SELECT * FROM profesores WHERE activo = 1 ORDER BY nombre_completo");
$profesores = $stmt->fetchAll();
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
            <li><a href="profesores.php" class="active"><i class="fas fa-chalkboard-teacher"></i><span>Profesores</span></a></li>
            <li><a href="materias.php"><i class="fas fa-book"></i><span>Materias</span></a></li>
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
            <h1 class="page-title">Gestión de Profesores</h1>
            <div>
                <button class="btn btn-success me-2" onclick="exportarExcel()">
                    <i class="fas fa-file-excel me-2"></i>Excel
                </button>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCrear">
                    <i class="fas fa-plus me-2"></i>Nuevo Profesor
                </button>
            </div>
        </div>
        
        <div class="content-area">
            <?php if ($mensaje): ?>
                <div class="alert alert-<?php echo $tipoMensaje; ?> alert-dismissible fade show" role="alert">
                    <?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Tabla de Profesores -->
            <div class="table-card">
                <div class="table-card-header">
                    <h5><i class="fas fa-chalkboard-teacher me-2"></i>Lista de Profesores (<?php echo count($profesores); ?>)</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover" id="tablaProfesores">
                        <thead>
                            <tr>
                                <th>Nombre Completo</th>
                                <th>Cédula</th>
                                <th>Teléfono</th>
                                <th>Email</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($profesores)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                        No hay profesores registrados
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($profesores as $profesor): ?>
                                    <tr>
                                        <td>
                                            <i class="fas fa-user-tie text-success me-2"></i>
                                            <strong><?php echo $profesor['nombre_completo']; ?></strong>
                                        </td>
                                        <td><?php echo $profesor['cedula']; ?></td>
                                        <td><?php echo $profesor['telefono'] ?: 'N/A'; ?></td>
                                        <td><?php echo $profesor['email'] ?: 'N/A'; ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-warning" 
                                                    onclick="editarProfesor(<?php echo htmlspecialchars(json_encode($profesor)); ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('¿Desactivar este profesor?')">
                                                <input type="hidden" name="accion" value="eliminar">
                                                <input type="hidden" name="id" value="<?php echo $profesor['id']; ?>">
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
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Nuevo Profesor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" class="needs-validation" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="accion" value="crear">
                    
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label">Nombre Completo</label>
                            <input type="text" class="form-control" name="nombre_completo" required 
                                   placeholder="Ej: María González">
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Cédula de Identidad</label>
                            <input type="text" class="form-control" name="cedula" required 
                                   placeholder="V-12345678" pattern="[VE]-\d{7,8}">
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Teléfono</label>
                            <input type="text" class="form-control" name="telefono" 
                                   placeholder="0414-1234567">
                        </div>
                        
                        <div class="col-md-12">
                            <label class="form-label">Correo Electrónico</label>
                            <input type="email" class="form-control" name="email" 
                                   placeholder="ejemplo@sotillo.edu.ve">
                        </div>
                    </div>
                    
                    <div class="alert alert-info mt-3">
                        <i class="fas fa-info-circle me-2"></i>
                        Se creará automáticamente un usuario para el profesor con contraseña: <strong>sotillo2024</strong>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Crear Profesor</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Editar -->
<div class="modal fade" id="modalEditar" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Editar Profesor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="accion" value="editar">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label">Nombre Completo</label>
                            <input type="text" class="form-control" name="nombre_completo" id="edit_nombre_completo" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Cédula de Identidad</label>
                            <input type="text" class="form-control" name="cedula" id="edit_cedula" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Teléfono</label>
                            <input type="text" class="form-control" name="telefono" id="edit_telefono">
                        </div>
                        
                        <div class="col-md-12">
                            <label class="form-label">Correo Electrónico</label>
                            <input type="email" class="form-control" name="email" id="edit_email">
                        </div>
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
function editarProfesor(profesor) {
    document.getElementById('edit_id').value = profesor.id;
    document.getElementById('edit_nombre_completo').value = profesor.nombre_completo;
    document.getElementById('edit_cedula').value = profesor.cedula;
    document.getElementById('edit_telefono').value = profesor.telefono;
    document.getElementById('edit_email').value = profesor.email;
    
    const modal = new bootstrap.Modal(document.getElementById('modalEditar'));
    modal.show();
}

function exportarExcel() {
    exportarTablaCSV('tablaProfesores', 'profesores.csv');
}
</script>

<?php require_once '../includes/footer.php'; ?>
