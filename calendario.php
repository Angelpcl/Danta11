<?php 

$page_title = 'Disponibilidad de Citas | Danta 11';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="css/Style.css"> 
    <link rel="stylesheet" href="css/calendar.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" href="Imagens/logo/logo.png" type="image/x-icon">
</head>

<body>
    
    <div style="background: var(--color-secondary); padding: 10px; text-align: center;">
        <a href="index.php" style="color: white; text-decoration: none;">← Volver al inicio</a>
    </div>

    <main class="calendar-container">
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
            <p style="font-weight: 600;">Para solicitar una cita, por favor:</p>
            <a href="info.php" class="btn-action" style="background-color: var(--color-secondary); color: white; padding: 10px 20px; border-radius: 8px; font-weight: bold; margin-top: 15px; display: inline-block;">
                Agenda tu Diagnóstico (Acción Principal)
            </a>
        </div>

    </main>

    <script src="js/calendar.js"></script>
</body>

</html>