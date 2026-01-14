<?php
require_once '../../config/database.php';
require_once '../../config/auth.php';

session_start();
$auth = new Auth();
$auth->checkAdmin(); // Verifica autenticación y rol admin

$db = new Database();
$conn = $db->connect();

$message = '';
$error = '';

// Mapeo de tratamientos y estados
// MODIFICACIÓN 1: Hacemos $key opcional ($key = null)
function getTreatmentName($key = null) {
    $treatments = [
        'brackets' => 'Ortodoncia con Brackets',
        'alineadores' => 'Alineadores Transparentes',
        'limpieza' => 'Limpieza Dental (Profilaxis)',
        'caries' => 'Tratamiento de Caries',
        'rehabilitacion' => 'Rehabilitación Oral',
        'endodoncia' => 'Endodoncia',
        'extracciones' => 'Extracciones Dentales',
        'odontopediatria' => 'Odontopediatría',
        'consulta' => 'Consulta' 
    ];
    
    // MODIFICACIÓN 2: Si no se proporciona la clave, devuelve el array completo
    if ($key === null) {
        return $treatments;
    }
    
    // Lógica original: Si se proporciona una clave, devuelve el valor mapeado
    return $treatments[$key] ?? $key;
}

// MODIFICACIÓN 3: Llamamos a la función sin argumento para obtener el array completo
$treatment_options = array_keys(getTreatmentName()); 
$status_map = ['programada' => 'Programada', 'cancelada' => 'Cancelada', 'completada' => 'Completada'];

// --- Lógica de CANCELACIÓN/COMPLETAR Citas ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && ($_POST['action'] === 'cancel' || $_POST['action'] === 'complete')) {
    $cita_id = filter_var($_POST['cita_id'], FILTER_SANITIZE_NUMBER_INT);
    $new_status = ($_POST['action'] === 'cancel') ? 'cancelada' : 'completada';
    
    try {
        $stmt = $conn->prepare("UPDATE citas SET estado = :status WHERE id = :id");
        $stmt->bindParam(':status', $new_status);
        $stmt->bindParam(':id', $cita_id);
        $stmt->execute();
        $message = "Cita ID {$cita_id} marcada como '{$new_status}' exitosamente.";
    } catch (PDOException $e) {
        $error = "Error al cambiar el estado de la cita: " . $e->getMessage();
    }
}

// --- Lógica de AGENDAR Citas (Admin) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'schedule') {
    $paciente_id = filter_var($_POST['paciente_id'], FILTER_SANITIZE_NUMBER_INT);
    $fecha = filter_var($_POST['fecha'], FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $hora = filter_var($_POST['hora'], FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $tratamiento = filter_var($_POST['tratamiento'], FILTER_SANITIZE_FULL_SPECIAL_CHARS);

    if (empty($paciente_id) || empty($fecha) || empty($hora) || empty($tratamiento)) {
        $error = "Faltan datos obligatorios para agendar la cita.";
    } else {
        try {
            // 1. Obtener datos del paciente
            $stmt_paciente = $conn->prepare("SELECT nombre_completo, telefono, email FROM usuarios WHERE id = :id AND rol_id != 1");
            $stmt_paciente->bindParam(':id', $paciente_id);
            $stmt_paciente->execute();
            $paciente = $stmt_paciente->fetch();

            if ($paciente) {
                $stmt = $conn->prepare("INSERT INTO citas (paciente_id, nombre_paciente, telefono, email, fecha, hora, tratamiento, creado_por_id) 
                                        VALUES (:paciente_id, :nombre_paciente, :telefono, :email, :fecha, :hora, :tratamiento, :creado_por_id)");
                
                $stmt->execute([
                    ':paciente_id' => $paciente_id,
                    ':nombre_paciente' => $paciente['nombre_completo'],
                    ':telefono' => $paciente['telefono'],
                    ':email' => $paciente['email'],
                    ':fecha' => $fecha,
                    ':hora' => $hora,
                    ':tratamiento' => $tratamiento,
                    ':creado_por_id' => $_SESSION['user_id']
                ]);
                $message = "Cita agendada exitosamente para {$paciente['nombre_completo']}.";
            } else {
                $error = "Error: El ID del paciente no es válido.";
            }
        } catch (PDOException $e) {
            $error = "Error al agendar la cita: " . $e->getMessage();
        }
    }
}

// --- Obtener datos para el Admin Dashboard ---

// 1. Lista de todos los pacientes para el formulario de agendar
$stmt_patients = $conn->query("SELECT id, nombre_completo, email FROM usuarios WHERE rol_id != 1 ORDER BY nombre_completo ASC");
$patients = $stmt_patients->fetchAll();

// 2. Lista completa de citas (Historial y Citas Activas)
$query_citas = "
    SELECT 
        c.*, 
        u.nombre_completo AS paciente_nombre, 
        a.username AS admin_nombre
    FROM citas c
    JOIN usuarios u ON c.paciente_id = u.id
    LEFT JOIN usuarios a ON c.creado_por_id = a.id
    ORDER BY c.fecha DESC, c.hora DESC
";
$stmt_citas = $conn->query($query_citas);
$all_citas = $stmt_citas->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Citas - Danta 11 Admin</title>
    <link rel="stylesheet" href="../../css/user.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" href="../../Imagens/logo/logo.png" type="image/x-icon">
</head>

<body>
    <div class="dashboard">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Danta 11</h2>
                <p>Panel de Administración</p>
            </div>
            <nav>
                <ul>
                    <li><a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="#"><i class="fas fa-users"></i> Pacientes</a></li>
                    <li class="active"><a href="#"><i class="fas fa-calendar-alt"></i> Citas</a></li>
                    <li><a href="#"><i class="fas fa-cog"></i> Configuración</a></li>
                    <li><a href="../../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
                </ul>
            </nav>
        </aside>

        <main class="main-content">
            <header>
                <h1>Gestión de Citas</h1>
            </header>

            <?php if ($message): ?>
                <div class="alert-dash alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert-dash alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <section class="content-section">
                <h2>Agendar Nueva Cita</h2>
                <form action="appointments.php" method="POST">
                    <input type="hidden" name="action" value="schedule">
                    <div class="form-group-dash">
                        <label for="paciente_id">Paciente:</label>
                        <select id="paciente_id" name="paciente_id" required>
                            <option value="">Seleccione un paciente</option>
                            <?php foreach ($patients as $patient): ?>
                                <option value="<?php echo $patient['id']; ?>"><?php echo htmlspecialchars($patient['nombre_completo']) . " (" . htmlspecialchars($patient['email']) . ")"; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group-dash" style="display: flex; gap: 20px;">
                        <div style="flex: 1;">
                            <label for="fecha">Fecha:</label>
                            <input type="date" id="fecha" name="fecha" required min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div style="flex: 1;">
                            <label for="hora">Hora:</label>
                            <input type="time" id="hora" name="hora" required>
                        </div>
                    </div>

                    <div class="form-group-dash">
                        <label for="tratamiento">Tratamiento:</label>
                        <select id="tratamiento" name="tratamiento" required>
                            <option value="">Seleccione...</option>
                            <?php foreach ($treatment_options as $key): ?>
                                <option value="<?php echo $key; ?>"><?php echo htmlspecialchars(getTreatmentName($key)); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn-action">Agendar Cita</button>
                </form>
            </section>

            <section class="content-section">
                <h2>Historial y Citas Activas (<?php echo count($all_citas); ?> Total)</h2>
                <?php if (count($all_citas) > 0): ?>
                    <div style="overflow-x: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Paciente</th>
                                    <th>Fecha/Hora</th>
                                    <th>Tratamiento</th>
                                    <th>Estado</th>
                                    <th>Agendado Por</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($all_citas as $cita): ?>
                                <tr>
                                    <td><?php echo $cita['id']; ?></td>
                                    <td><?php echo htmlspecialchars($cita['paciente_nombre'] ?? 'Paciente Eliminado'); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($cita['fecha'])) . " - " . date('H:i A', strtotime($cita['hora'])); ?></td>
                                    <td><?php echo htmlspecialchars(getTreatmentName($cita['tratamiento'])); ?></td>
                                    <td><span class="status-<?php echo $cita['estado']; ?>"><?php echo htmlspecialchars($status_map[$cita['estado']] ?? $cita['estado']); ?></span></td>
                                    <td><?php echo htmlspecialchars($cita['admin_nombre'] ?? 'N/A'); ?></td>
                                    <td>
                                        <?php if ($cita['estado'] === 'programada'): ?>
                                            <form action="appointments.php" method="POST" style="display:inline; margin-right: 5px;">
                                                <input type="hidden" name="action" value="complete">
                                                <input type="hidden" name="cita_id" value="<?php echo $cita['id']; ?>">
                                                <button type="submit" class="btn-action" style="background-color: #2ecc71;" onclick="return confirm('¿Marcar cita ID <?php echo $cita['id']; ?> como completada?');">Completar</button>
                                            </form>
                                            <form action="appointments.php" method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="cancel">
                                                <input type="hidden" name="cita_id" value="<?php echo $cita['id']; ?>">
                                                <button type="submit" class="btn-action btn-cancel" onclick="return confirm('¿Seguro que desea CANCELAR la cita ID <?php echo $cita['id']; ?>?');">Cancelar</button>
                                            </form>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p>No hay citas registradas en el sistema.</p>
                <?php endif; ?>
            </section>
        </main>
    </div>
</body>
</html>