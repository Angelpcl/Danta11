document.addEventListener('DOMContentLoaded', function() {
    let currentDate = new Date();
    
    // Rango de horas y nombres de días
    const startHour = 9;
    const endHour = 19;
    const dayNames = ["Domingo", "Lunes", "Martes", "Miércoles", "Jueves", "Viernes", "Sábado"];
    
    // 💡 DATOS DE EJEMPLO para simular citas ocupadas (Estos datos vendrían de tu base de datos)
    const dummyAppointments = [
        // Azul Cholula: Ortodoncia (Ejemplo)
        { name: "Daniel", proc: "Activar", dayIndex: 1, start: "12:30", end: "13:30", color: "azul" },
        // Amarillo Huejotzingo: Prevención/Limpieza (Ejemplo)
        { name: "Ivan", proc: "Limpieza", dayIndex: 2, start: "13:00", end: "14:00", color: "amarillo" },
        // Verde Ozolco: Endodoncia/Caries (Ejemplo)
        { name: "Syela", proc: "Caries", dayIndex: 5, start: "10:30", end: "11:30", color: "verde" },
        // Naranja Tlaxcala: Cirugía/Extracciones (Ejemplo)
        { name: "Abby", proc: "Extracción", dayIndex: 6, start: "14:00", end: "15:00", color: "naranja" },
    ];
    
    // Función de ayuda para convertir HH:MM a minutos desde medianoche
    const timeToMinutes = (time) => {
        const [hours, minutes] = time.split(':').map(Number);
        return (hours * 60) + minutes;
    };
    
    // Función principal de renderizado
    function renderSchedule() {
        const grid = document.getElementById('schedule-grid');
        const currentDateDisplay = document.getElementById('current-date-display');
        grid.innerHTML = ''; // Limpiar la cuadrícula
        
        // 1. Calcular el inicio de la semana (Domingo)
        let firstDayOfWeek = new Date(currentDate);
        firstDayOfWeek.setDate(currentDate.getDate() - currentDate.getDay());
        
        // 2. Actualizar el título de la semana
        const endDateOfWeek = new Date(firstDayOfWeek);
        endDateOfWeek.setDate(firstDayOfWeek.getDate() + 6);
        currentDateDisplay.textContent = 
            `Semana del ${firstDayOfWeek.getDate()}/${firstDayOfWeek.getMonth() + 1} al ${endDateOfWeek.getDate()}/${endDateOfWeek.getMonth() + 1}`;
        
        // 3. Dibujar Encabezados de Días
        grid.insertAdjacentHTML('beforeend', '<div class="day-header time-label-header">Hora</div>');

        for (let i = 0; i < 7; i++) {
            const day = new Date(firstDayOfWeek);
            day.setDate(firstDayOfWeek.getDate() + i);
            const dayStr = `${dayNames[i].substring(0, 3)} ${day.getDate()}`;
            grid.insertAdjacentHTML('beforeend', `<div class="day-header day-${i}">${dayStr}</div>`);
        }
        
        // 4. Dibujar Filas de Tiempo y Celdas
        const slotUnit = 50; // Altura en píxeles de una celda de 1 hora (de calendar.css)
        
        for (let hour = startHour; hour < endHour; hour++) {
            const timeStr = `${hour % 12 || 12}:00 ${hour < 12 ? 'AM' : 'PM'}`;
            
            // Etiqueta de Hora
            grid.insertAdjacentHTML('beforeend', `<div class="time-label">${timeStr}</div>`);
            
            // Celdas por Día (7 días)
            for (let day = 0; day < 7; day++) {
                // Cada celda de 1 hora (50px de altura)
                grid.insertAdjacentHTML('beforeend', 
                    `<div class="schedule-cell day-${day}" data-day="${day}" data-hour="${hour}"></div>`
                );
            }
        }
        
        // 5. Posicionar Eventos (Citas)
        const totalMinutesPerHour = 60;

        dummyAppointments.forEach(app => {
            
            const startMinutesFromDayStart = timeToMinutes(app.start) - (startHour * 60);
            const durationMinutes = timeToMinutes(app.end) - timeToMinutes(app.start);

            // Cálculo del TOP y HEIGHT basado en el slotUnit (50px por hora)
            const topOffset = (startMinutesFromDayStart / totalMinutesPerHour) * slotUnit;
            const heightOffset = (durationMinutes / totalMinutesPerHour) * slotUnit;

            const eventHTML = `
                <div class="appointment-block color-${app.color}" 
                    style="top: ${topOffset}px; height: ${heightOffset}px;">
                    <div class="appointment-details">${app.name} (${app.proc})</div>
                </div>
            `;
            
            // Buscar la celda del día correcto donde insertar el evento
            // Seleccionamos cualquier celda de ese día para que el evento quede posicionado correctamente
            const targetCell = document.querySelector(`.schedule-cell[data-day="${app.dayIndex}"]`);
            if (targetCell) {
                targetCell.insertAdjacentHTML('beforeend', eventHTML);
            }
        });
    }
    
    // Botones de navegación
    document.getElementById('prev-date').addEventListener('click', function() {
        currentDate.setDate(currentDate.getDate() - 7);
        renderSchedule();
    });
    
    document.getElementById('next-date').addEventListener('click', function() {
        currentDate.setDate(currentDate.getDate() + 7);
        renderSchedule();
    });
    
    // Inicializar el calendario
    renderSchedule();
});