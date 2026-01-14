<div class="auth-container inline-form">
    <div class="auth-form">
        <h2 class="inline-title">Agenda tu cita</h2>

        <?php if (!empty($message)): ?>
            <div class="alert success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="#schedule">
            
            <div class="form-group">
                <i class="fas fa-user"></i>
                <input type="text" name="nombre" id="nombre" placeholder="Nombre completo" required>
            </div>

            <div class="form-group">
                <i class="fas fa-phone"></i>
                <input type="text" name="telefono" id="telefono" placeholder="Teléfono" required>
            </div>
            
            <div class="form-group">
                <i class="fas fa-envelope"></i>
                <input type="email" name="correo" id="correo" placeholder="Correo electrónico" required>
            </div>

            <div class="form-group-date-time">
                <div style="flex: 1;">
                    <label for="fecha">Fecha:</label>
                    <input type="date" name="fecha" id="fecha" required>
                </div>
                <div style="flex: 1;">
                    <label for="hora">Hora:</label>
                    <input type="time" name="hora" id="hora" required>
                </div>
            </div>

            <button type="submit" class="btn-auth">Agendar</button>
        </form>
    </div>
</div>