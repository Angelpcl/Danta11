<?php 
// 1. CONEXIÓN A LA BASE DE DATOS
require_once 'config/database.php'; 

// 2. DECLARACIÓN E INICIALIZACIÓN DE VARIABLES
$page_title = 'Inicio | Danta 11';
$message = $error = ''; 
$pdo = null;

// 3. INICIAR LA CONEXIÓN a la BD
try {
    $db = new Database(); 
    $pdo = $db->connect(); 
} catch (Exception $e) {
    // Captura el error de conexión si ocurre
    $error = "Error de sistema: No se pudo conectar a la base de datos. Por favor, intente más tarde.";
    $pdo = null;
}

// 4. LÓGICA DEL FORMULARIO (Procesa el POST para el diagnóstico público)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre_completo = trim($_POST['nombre'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $fecha = trim($_POST['fecha'] ?? '');
    $hora = trim($_POST['hora'] ?? '');

    $paciente_id = null;

    if ($nombre_completo && $telefono && $correo && $fecha && $hora) {
        if ($pdo) { 
            try {
                // PASO A: Buscar o Auto-registrar usuario
                $stmt_check = $pdo->prepare("SELECT id FROM usuarios WHERE email = ? AND rol_id != 1");
                $stmt_check->execute([$correo]);
                $existing_user = $stmt_check->fetch();

                if ($existing_user) {
                    $paciente_id = $existing_user['id'];
                } else {
                    // Auto-registro (rol_id = 2)
                    $base_username = strtolower(explode('@', $correo)[0]);
                    $username = substr(str_replace(['.', '_', '-'], '', $base_username), 0, 8) . '_' . rand(100, 999);
                    $dummy_password = password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT); 

                    $stmt_register = $pdo->prepare("
                        INSERT INTO usuarios (username, password, email, telefono, nombre_completo, rol_id)
                        VALUES (?, ?, ?, ?, ?, 2)
                    ");
                    
                    if ($stmt_register->execute([$username, $dummy_password, $correo, $telefono, $nombre_completo])) {
                        $paciente_id = $pdo->lastInsertId();
                    } else {
                        throw new Exception("Error al crear el nuevo usuario.");
                    }
                }

                // PASO C: Insertar la cita
                if ($paciente_id) {
                    $stmt_cita = $pdo->prepare("
                        INSERT INTO citas (paciente_id, nombre_paciente, telefono, email, fecha, hora) 
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $stmt_cita->execute([$paciente_id, $nombre_completo, $telefono, $correo, $fecha, $hora]);
                    $message = "✅ Tu cita ha sido agendada correctamente. Si eres nuevo, revisa tu email para tu nombre de usuario.";
                }

            } catch (Exception $e) {
                $error = "⚠️ Error al guardar la cita: " . $e->getMessage();
            }
        } else {
             $error = "No se pudo procesar la cita. Error de conexión a la base de datos.";
        }
    } else {
        $error = "Por favor, completa todos los campos.";
    }
}

// 5. INCLUIR HEADER (Incluye la estructura HTML, CSS principal y Font Awesome)
include 'includes/header.php'; 
?>

<section class="container__cover animated-section" style="animation: slideIn 0.8s forwards; animation-delay: 0.2s;">
    <div class="cover">
        <div class="text__cover">
            <h1>Tu Mejor Sonrisa Comienza Aquí</h1>
            <p>Bienvenido a nuestra clínica dental Danta 11. Nos dedicamos a la ortodoncia de alta calidad, ofreciendo tratamientos modernos y un trato humano excepcional. Agenda tu cita y transforma tu salud oral.</p>
            <a href="auth/login.php" class="btn__text">Empieza Hoy</a>
        </div>
        <div class="image__cover">
            <img src="Imagens/portada/Portada-Danta-FB-removebg-preview.png" alt="Niña sonriendo con alineador">
        </div>
    </div>
</section>

<section class="carousel-section animated-section" style="animation: slideIn 0.8s forwards; animation-delay: 0.3s;">
    <div class="carousel-container">
        <div class="carousel-track-container">
            <ul class="carousel-track">
                
                <li class="carousel-slide current-slide">
                    <img src="Imagens/portada/Portada-Danta-FB-removebg-preview.png" alt="Ortodoncia Infantil">
                    <div class="slide-caption">Resultados de Ortodoncia (Caso clínico 1)</div>
                </li>

                <li class="carousel-slide">
                    <img src="Imagens/tratamientos/b93d28ad0cb9d4e715a2fb96481e0538.jpg" alt="Implantes Dentales">
                    <div class="slide-caption">Implantes Dentales y Rehabilitación Oral</div>
                </li>
                
                <li class="carousel-slide">
                    <img src="Imagens/about/Foto de perfil Danta.jpg" alt="La Doctora en Clínica">
                    <div class="slide-caption">Nuestra Especialista en Clínica</div>
                </li>
                
            </ul>
        </div>
        
        <button class="carousel-button prev" aria-label="Anterior">
            <i class="fas fa-chevron-left"></i>
        </button>
        <button class="carousel-button next" aria-label="Siguiente">
            <i class="fas fa-chevron-right"></i>
        </button>

        <div class="carousel-nav">
            <button class="carousel-indicator current-slide" data-slide-index="0"></button>
            <button class="carousel-indicator" data-slide-index="1"></button>
            <button class="carousel-indicator" data-slide-index="2"></button>
        </div>

    </div>
</section>

<section class="container__card-primary animated-section" style="animation: slideIn 0.8s forwards; animation-delay: 0.4s;" id="services">
    <div class="card__primary">
        <div class="text__card-primary">
            <p>TECNOLOGÍA Y CUIDADO</p>
            <h1>Nuestros Tratamientos Destacados</h1>
        </div>

        <div class="container__box-cardPrimary">
            <div class="box__card-primary">
                <a href="tratamientos/brackets.php">
                    <img src="Imagens/tratamientos/brackets (1).png" alt="Icono de Ortodoncia">
                    <h2>Ortodoncia Completa</h2>
                    <p>Alineación dental y corrección de mordida con aparatología fija o alineadores transparentes.</p>
                </a>
            </div>

            <div class="box__card-primary">
                <a href="tratamientos/rehabilitacion.php">
                    <img src="Imagens/tratamientos/b93d28ad0cb9d4e715a2fb96481e0538.jpg" alt="Icono de Implantes Dentales">
                    <h2>Rehabilitación Oral</h2>
                    <p>Recuperación funcional y estética con prótesis fijas, removibles e implantes dentales.</p>
                </a>
            </div>

            <div class="box__card-primary">
                <a href="tratamientos/odontopediatria.php">
                    <img src="Imagens/about/subportada2-removebg-preview.png" alt="Icono de Odontopediatría" style="width: 70px;">
                    <h2>Odontopediatría</h2>
                    <p>Atención dental especializada, cálida y profesional para niñas y niños.</p>
                </a>
            </div>
        </div>

        <div class="text__card-primary" style="margin-top: 60px;">
            <p>MÁS OPCIONES DE CUIDADO</p>
            <h1>Todos Nuestros Servicios</h1>
        </div>

        <div class="container__box-cardPrimary" style="gap: 15px;">
            <div class="box__card-primary" style="width: 200px; padding: 20px;">
                <a href="tratamientos/limpieza.php">
                    <h2>Limpieza Dental</h2>
                    <p>Eliminación de sarro y placa (Profilaxis).</p>
                </a>
            </div>
            <div class="box__card-primary" style="width: 200px; padding: 20px;">
                <a href="tratamientos/caries.php">
                    <h2>Tratamiento de Caries</h2>
                    <p>Restauraciones estéticas y funcionales.</p>
                </a>
            </div>
            <div class="box__card-primary" style="width: 200px; padding: 20px;">
                <a href="tratamientos/endodoncia.php">
                    <h2>Endodoncia</h2>
                    <p>Preservación dental (Tratamiento de Conductos).</p>
                </a>
            </div>
            <div class="box__card-primary" style="width: 200px; padding: 20px;">
                <a href="tratamientos/extracciones.php">
                    <h2>Extracciones</h2>
                    <p>Retiro seguro de piezas dentales (incluye muelas del juicio).</p>
                </a>
            </div>
            <div class="box__card-primary" style="width: 200px; padding: 20px;">
                <a href="tratamientos/alineadores.php">
                    <h2>Alineadores Invisibles</h2>
                    <p>Ortodoncia discreta y cómoda.</p>
                </a>
            </div>
        </div>
    </div>
</section>

<section class="container__calendar-display animated-section" style="animation: slideIn 0.8s forwards; animation-delay: 0.5s;">
    <div class="calendar-container">
        <h1>Disponibilidad de la Semana</h1>
        <p style="text-align: center; color: var(--color-dark); margin-bottom: 2rem;">
            Los colores indican el tipo de servicio, el resto de las celdas están disponibles.
        </p>

        <div class="calendar-section">
            <div class="calendar-header">
                <button id="prev-date"><i class="fas fa-arrow-left"></i> Semana Anterior</button>
                <h2 id="current-date-display">Semana Actual</h2>
                <button id="next-date">Semana Siguiente <i class="fas fa-arrow-right"></i></button>
            </div>

            <div class="schedule-grid" id="schedule-grid">
                </div>
        </div>
        
        <div class="color-legend">
            <div class="legend-item"><div class="legend-box color-azul"></div>Azul Cholula: Ortodoncia (Activar)</div>
            <div class="legend-item"><div class="legend-box color-amarillo"></div>Amarillo Huejotzingo: Prevención (Limpieza)</div>
            <div class="legend-item"><div class="legend-box color-verde"></div>Verde Ozolco: Endodoncia / Caries (Restauración)</div>
            <div class="legend-item"><div class="legend-box color-naranja"></div>Naranja Tlaxcala: Cirugía (Extracciones)</div>
            <div class="legend-item"><div class="legend-box" style="background: #ffffff; border: 1px solid #ccc;"></div>Slot Disponible</div>
        </div>
        
        <div style="text-align: center; margin-top: 3rem;">
            <p style="font-weight: 600;">¿Estás listo para agendar?</p>
            <a href="#schedule" class="btn-action" style="background-color: var(--color-secondary); color: white; padding: 10px 20px; border-radius: 8px; font-weight: bold; margin-top: 15px; display: inline-block;">
                Ir al Formulario de Cita (Abajo)
            </a>
        </div>
    </div>
</section>


<section class="container__about animated-section" style="animation: slideIn 0.8s forwards; animation-delay: 0.6s;">
    <div class="about">
        <div class="text__about">
            <h1>Conoce a tu Especialista</h1>
            <p>La Dra. Isa es una cirujana dentista con especialidad en ortodoncia. Su práctica se basa en la excelencia clínica, la actualización constante y un trato humano, enfocada en casos complejos como maloclusiones y malformaciones craneofaciales.</p>
            <a href="info.php" class="btn__text">Saber Más de la Dra.</a>
        </div>
        <div class="image__about">
            <img src="Imagens/about/Foto de perfil Danta.jpg" alt="Foto de la Dra. Isa">
        </div>
    </div>
</section>

<section class="container__schedule-cta animated-section" style="animation: slideIn 0.8s forwards; animation-delay: 0.7s; background: #f8f8f8; padding: 60px 0;" id="schedule">
    <div class="card__primary" style="max-width: 900px; padding: 0; margin: auto;">
        <?php include 'includes/cita_publica_form.php'; ?>
    </div>
</section>

<section class="container__location animated-section" style="animation: slideIn 0.8s forwards; animation-delay: 0.8s;" id="ubicacion">
    <div class="location">
        <h1>Visítanos</h1>
        <p>Encuéntranos fácilmente en nuestra clínica. ¡Te esperamos!</p>
        <div class="map__container" style="width: 100%; max-width: 800px; margin: auto;">
            <iframe
                src="https://www.google.com/maps/embed?pb=!4v1754581095873!6m8!1m7!1sq5W8h3e_R8Ajn2hqJbiBUA!2m2!1d19.063730161857915!2d-98.3131819829297!3f19.5101!4f0!5f0.7820865974627469"
                width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"
                referrerpolicy="no-referrer-when-downgrade">
            </iframe>
        </div>
    </div>
</section>

<script src="js/carousel.js"></script>
<script src="js/calendar.js"></script>

<?php include 'includes/footer.php'; ?>