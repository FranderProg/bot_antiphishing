<?php
$pageTitle = 'Gestión de Alumnos';
require_once '../includes/header.php';
verificarRol(['admin']);

$db = getDB();
$mensaje = '';
$tipoMensaje = '';

// Obtener años y secciones para filtros y formularios
$años = $db->query("SELECT * FROM años_academicos WHERE activo = 1 ORDER BY numero")->fetchAll();
$secciones = $db->query("SELECT * FROM secciones WHERE activo = 1 ORDER BY nombre")->fetchAll();

// Filtros
$filtroAño = $_GET['año'] ?? '';
$filtroSeccion = $_GET['seccion'] ?? '';

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    
    if ($accion === 'crear') {
        $nombreCompleto = limpiar($_POST['nombre_completo']);
        $cedula = limpiar($_POST['cedula']);
        $cedulaEscolar = limpiar($_POST['cedula_escolar']);
        $añoId = intval($_POST['año_id']);
        $seccionId = intval($_POST['seccion_id']);
        
        try {
            $stmt = $db->prepare("
                INSERT INTO alumnos (nombre_completo, cedula, cedula_escolar, año_id, seccion_id) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$nombreCompleto, $cedula, $cedulaEscolar, $añoId, $seccionId]);
            
            // Crear usuario para el alumno
            $alumnoId = $db->lastInsertId();
            $username = generarUsername($nombreCompleto);
            $password = password_hash('sotillo2024', PASSWORD_DEFAULT);
            
            $stmt = $db->prepare("
                INSERT INTO usuarios (username, password, rol, referencia_id) 
                VALUES (?, ?, 'alumno', ?)
            ");
            $stmt->execute([$username, $password, $alumnoId]);
            
            $mensaje = "Alumno creado exitosamente. Usuario: <strong>$username</strong> / Contraseña: <strong>sotillo2024</strong>";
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
        $cedulaEscolar = limpiar($_POST['cedula_escolar']);
        $añoId = intval($_POST['año_id']);
        $seccionId = intval($_POST['seccion_id']);
        
        try {
            $stmt = $db->prepare("
                UPDATE alumnos 
                SET nombre_completo = ?, cedula = ?, cedula_escolar = ?, año_id = ?, seccion_id = ? 
                WHERE id = ?
            ");
            $stmt->execute([$nombreCompleto, $cedula, $cedulaEscolar, $añoId, $seccionId, $id]);
            $mensaje = 'Alumno actualizado exitosamente';
            $tipoMensaje = 'success';
        } catch (PDOException $e) {
            $mensaje = 'Error al actualizar el alumno';
            $tipoMensaje = 'danger';
        }
    }
    
    if ($accion === 'eliminar') {
        $id = intval($_POST['id']);
        
        try {
            $stmt = $db->prepare("UPDATE alumnos SET activo = 0 WHERE id = ?");
            $stmt->execute([$id]);
            
            // Desactivar usuario también
            $stmt = $db->prepare("UPDATE usuarios SET activo = 0 WHERE rol = 'alumno' AND referencia_id = ?");
            $stmt->execute([$id]);
            
            $mensaje = 'Alumno desactivado exitosamente';
            $tipoMensaje = 'warning';
        } catch (PDOException $e) {
            $mensaje = 'Error al desactivar el alumno';
            $tipoMensaje = 'danger';
        }
    }
}

// Construir query con filtros
$query = "
    SELECT a.*, año.numero as año_numero, año.nombre as año_nombre, s.nombre as seccion_nombre
    FROM alumnos a
    JOIN años_academicos año ON a.año_id = año.id
    JOIN secciones s ON a.seccion_id = s.id
    WHERE a.activo = 1
";

$params = [];
if ($filtroAño) {
    $query .= " AND a.año_id = ?";
    $params[] = $filtroAño;
}
if ($filtroSeccion) {
    $query .= " AND a.seccion_id = ?";
    $params[] = $filtroSeccion;
}

$query .= " ORDER BY año.numero, s.nombre, a.nombre_completo";

$stmt = $db->prepare($query);
$stmt->execute($params);
$alumnos = $stmt->fetchAll();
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
            <li><a href="alumnos.php" class="active"><i class="fas fa-user-graduate"></i><span>Alumnos</span></a></li>
            <li><a href="profesores.php"><i class="fas fa-chalkboard-teacher"></i><span>Profesores</span></a></li>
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
            <h1 class="page-title">Gestión de Alumnos</h1>
            <div>
                <button class="btn btn-success me-2" onclick="exportarExcel()">
                    <i class="fas fa-file-excel me-2"></i>Excel
                </button>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCrear">
                    <i class="fas fa-plus me-2"></i>Nuevo Alumno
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
            
            <!-- Filtros -->
            <div class="filter-section">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label"><i class="fas fa-filter me-2"></i>Filtrar por Año</label>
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
                        <label class="form-label"><i class="fas fa-filter me-2"></i>Filtrar por Sección</label>
                        <select class="form-select" name="seccion" onchange="this.form.submit()">
                            <option value="">Todas las secciones</option>
                            <?php foreach ($secciones as $seccion): ?>
                                <option value="<?php echo $seccion['id']; ?>" <?php echo $filtroSeccion == $seccion['id'] ? 'selected' : ''; ?>>
                                    Sección <?php echo $seccion['nombre']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-4">
                        <?php if ($filtroAño || $filtroSeccion): ?>
                            <a href="alumnos.php" class="btn btn-secondary w-100">
                                <i class="fas fa-times me-2"></i>Limpiar Filtros
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            
            <!-- Tabla de Alumnos -->
            <div class="table-card">
                <div class="table-card-header">
                    <h5><i class="fas fa-users me-2"></i>Lista de Alumnos (<?php echo count($alumnos); ?>)</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover" id="tablaAlumnos">
                        <thead>
                            <tr>
                                <th>Nombre Completo</th>
                                <th>Cédula</th>
                                <th>Cédula Escolar</th>
                                <th>Año</th>
                                <th>Sección</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($alumnos)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                        No hay alumnos registrados
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($alumnos as $alumno): ?>
                                    <tr>
                                        <td>
                                            <i class="fas fa-user-circle text-primary me-2"></i>
                                            <strong><?php echo $alumno['nombre_completo']; ?></strong>
                                        </td>
                                        <td><?php echo $alumno['cedula']; ?></td>
                                        <td><?php echo $alumno['cedula_escolar']; ?></td>
                                        <td>
                                            <span class="badge bg-primary">
                                                <?php echo $alumno['año_numero']; ?>° Año
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary">
                                                Sección <?php echo $alumno['seccion_nombre']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" 
                                                    onclick="verAlumno(<?php echo htmlspecialchars(json_encode($alumno)); ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn btn-sm btn-warning" 
                                                    onclick="editarAlumno(<?php echo htmlspecialchars(json_encode($alumno)); ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('¿Desactivar este alumno?')">
                                                <input type="hidden" name="accion" value="eliminar">
                                                <input type="hidden" name="id" value="<?php echo $alumno['id']; ?>">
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
                <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Nuevo Alumno</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" class="needs-validation" novalidate>
                <div class="modal-body">
                    <input type="hidden" name="accion" value="crear">
                    
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label">Nombre Completo</label>
                            <input type="text" class="form-control" name="nombre_completo" required 
                                   placeholder="Ej: Juan Pérez López">
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Cédula de Identidad</label>
                            <input type="text" class="form-control" name="cedula" required 
                                   placeholder="V-12345678" pattern="[VE]-\d{7,8}">
                            <small class="text-muted">Formato: V-12345678 o E-12345678</small>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Cédula Escolar</label>
                            <input type="text" class="form-control" name="cedula_escolar" 
                                   placeholder="E-1001">
                        </div>
                        
                        <div class="col-md-6">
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
                        
                        <div class="col-md-6">
                            <label class="form-label">Sección</label>
                            <select class="form-select" name="seccion_id" required>
                                <option value="">Seleccione...</option>
                                <?php foreach ($secciones as $seccion): ?>
                                    <option value="<?php echo $seccion['id']; ?>">
                                        Sección <?php echo $seccion['nombre']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="alert alert-info mt-3">
                        <i class="fas fa-info-circle me-2"></i>
                        Se creará automáticamente un usuario para el alumno con contraseña: <strong>sotillo2024</strong>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Crear Alumno</button>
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
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Editar Alumno</h5>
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
                            <label class="form-label">Cédula Escolar</label>
                            <input type="text" class="form-control" name="cedula_escolar" id="edit_cedula_escolar">
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Año Académico</label>
                            <select class="form-select" name="año_id" id="edit_año_id" required>
                                <?php foreach ($años as $año): ?>
                                    <option value="<?php echo $año['id']; ?>">
                                        <?php echo $año['nombre']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Sección</label>
                            <select class="form-select" name="seccion_id" id="edit_seccion_id" required>
                                <?php foreach ($secciones as $seccion): ?>
                                    <option value="<?php echo $seccion['id']; ?>">
                                        Sección <?php echo $seccion['nombre']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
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

<!-- Modal Ver -->
<div class="modal fade" id="modalVer" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user me-2"></i>Información del Alumno</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <table class="table table-borderless">
                    <tr>
                        <th width="40%">Nombre:</th>
                        <td id="ver_nombre"></td>
                    </tr>
                    <tr>
                        <th>Cédula:</th>
                        <td id="ver_cedula"></td>
                    </tr>
                    <tr>
                        <th>Cédula Escolar:</th>
                        <td id="ver_cedula_escolar"></td>
                    </tr>
                    <tr>
                        <th>Año:</th>
                        <td id="ver_año"></td>
                    </tr>
                    <tr>
                        <th>Sección:</th>
                        <td id="ver_seccion"></td>
                    </tr>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script>
function editarAlumno(alumno) {
    document.getElementById('edit_id').value = alumno.id;
    document.getElementById('edit_nombre_completo').value = alumno.nombre_completo;
    document.getElementById('edit_cedula').value = alumno.cedula;
    document.getElementById('edit_cedula_escolar').value = alumno.cedula_escolar;
    document.getElementById('edit_año_id').value = alumno.año_id;
    document.getElementById('edit_seccion_id').value = alumno.seccion_id;
    
    const modal = new bootstrap.Modal(document.getElementById('modalEditar'));
    modal.show();
}

function verAlumno(alumno) {
    document.getElementById('ver_nombre').textContent = alumno.nombre_completo;
    document.getElementById('ver_cedula').textContent = alumno.cedula;
    document.getElementById('ver_cedula_escolar').textContent = alumno.cedula_escolar || 'N/A';
    document.getElementById('ver_año').innerHTML = '<span class="badge bg-primary">' + alumno.año_numero + '° Año</span>';
    document.getElementById('ver_seccion').innerHTML = '<span class="badge bg-secondary">Sección ' + alumno.seccion_nombre + '</span>';
    
    const modal = new bootstrap.Modal(document.getElementById('modalVer'));
    modal.show();
}

function exportarExcel() {
    exportarTablaCSV('tablaAlumnos', 'alumnos.csv');
}
</script>

<?php require_once '../includes/footer.php'; ?>
