<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de Control de Riego</title>
    <style>
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.6; }
            100% { opacity: 1; }
        }

        /* Clase para tarjetas en alerta */
        .card-alerta {
            border: 2px solid #ef4444 !important;
            animation: pulse 1.5s infinite;
            background: rgba(239, 68, 68, 0.1) !important;
        }
        body { font-family: 'Segoe UI', system-ui, sans-serif; background: #0f172a; color: #f8fafc; margin: 0; padding: 40px; display: flex; flex-direction: column; align-items: center; }
        .header { width: 100%; max-width: 1000px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .logout { color: #ef4444; text-decoration: none; font-weight: bold; }
        .dashboard { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; width: 100%; max-width: 1000px; }
        .card { background: #1e293b; border-radius: 16px; padding: 25px; text-align: center; border: 1px solid #334155; }
        .card h2 { font-size: 1rem; color: #94a3b8; margin: 0 0 15px 0; text-transform: uppercase; }
        .value { font-size: 2.5rem; font-weight: 700; margin: 10px 0; }
        .status-badge { padding: 6px 16px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; display: inline-block; }
        .status-ok { background: rgba(16, 185, 129, 0.2); color: #10b981; }
        .status-alert { background: rgba(239, 68, 68, 0.2); color: #ef4444; }
        .status-off { background: rgba(148, 163, 184, 0.1); color: #94a3b8; }
        #btn-bomba { background: #3b82f6; color: white; padding: 12px 25px; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; margin-top: 30px; font-size: 1rem; }
    </style>
</head>
<body>

<div id="alerta-global" style="display: none; width: 100%; max-width: 1000px; background: #ef4444; color: white; padding: 15px; border-radius: 8px; text-align: center; font-weight: bold; font-size: 1.2rem; margin-bottom: 20px; animation: pulse 1.5s infinite;">
        ⚠️ ¡PELIGRO! Temperatura Alta
    </div>

        <div class="header">
        <h1>Sistema de Riego</h1>
        <div style="display: flex; align-items: center; gap: 15px;">
            <span style="color: #94a3b8; font-size: 0.9em;">
                👤 <?= htmlspecialchars($_SESSION['user_email'] ?? 'Usuario') ?>
            </span>

            <!-- NUEVO BOTÓN DE PERFIL -->
            <a href="perfil.php" style="color: #3b82f6; text-decoration: none; font-size: 0.9em; font-weight: bold;">Mi Perfil</a>
            
            <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                <a href="admin_usuarios.php" style="color: #10b981; text-decoration: none; font-size: 0.9em; font-weight: bold;">Usuarios</a>
            <?php endif; ?>

            <a href="logout.php" class="logout">Cerrar Sesión</a>
        </div>
    </div>


    <div class="dashboard">
        <div class="card">
            <h2>Temperatura</h2>
            <div class="value" id="temperatura">-- °C</div>
            <div id="temp-status" class="status-badge status-off">Normal</div>
        </div>
        <div class="card">
            <h2>Humedad Tierra</h2>
            <div class="value" id="humedad">-- %</div>
        </div>
        <div class="card">
            <h2>Peso Tanque</h2>
            <div class="value" id="peso">-- g</div>
            <div id="peso-status" class="status-badge status-ok">Suficiente</div>
        </div>
        <div class="card">
            <h2>Bomba</h2>
            <div class="value" id="bomba">--</div>
            <div id="bomba-status" class="status-badge status-off">Apagada</div>
        </div>
    </div>

        <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
        <button id="btn-bomba" onclick="toggleBomba()">Cargando...</button>
    <?php else: ?>
        <p style="color: #94a3b8; margin-top: 30px; font-size: 0.9em;">
            🔒 Solo los administradores pueden controlar la bomba.
        </p>
    <?php endif; ?>

    <script>
    // 1. Función principal para actualizar los datos en tiempo real
    function actualizar() {
        fetch('api_latest.php')
            .then(res => res.json())
            .then(data => {
                if (!data) return;

                // Actualizar los textos de los valores
                document.getElementById('temperatura').textContent = (data.temperatura ? data.temperatura.toFixed(1) : '--') + ' °C';
                document.getElementById('humedad').textContent = (data.humedad ? data.humedad.toFixed(0) : '--') + ' %';
                document.getElementById('peso').textContent = (data.peso ? data.peso.toFixed(1) : '--') + ' g';

                // --- LÓGICA DE LA BOMBA ---
                const estaEncendida = (data.bomba_encendida == 1);
                const bombaVal = document.getElementById('bomba');
                const bombaBadge = document.getElementById('bomba-status');
                if (estaEncendida) {
                    bombaVal.textContent = 'ON'; 
                    bombaVal.style.color = '#10b981';
                    bombaBadge.textContent = 'Encendida'; 
                    bombaBadge.className = 'status-badge status-ok';
                } else {
                    bombaVal.textContent = 'OFF'; 
                    bombaVal.style.color = '#ef4444';
                    bombaBadge.textContent = 'Apagada'; 
                    bombaBadge.className = 'status-badge status-off';
                }

                // --- LÓGICA DE ALERTAS VISUALES ---
                const alertaGlobal = document.getElementById('alerta-global');
                const cardTemperatura = document.getElementById('temperatura').parentElement;
                const cardPeso = document.getElementById('peso').parentElement;
                const badgeTemp = document.getElementById('temp-status'); 
                const badgePeso = document.getElementById('peso-status'); 
                let mensajesAlerta = [];

                // 1. Alerta de Temperatura (Umbral: 45°C)
                if (data.temperatura >= 45.0) {
                    cardTemperatura.classList.add('card-alerta');
                    badgeTemp.textContent = '¡Peligro!';
                    badgeTemp.className = 'status-badge status-alert';
                    mensajesAlerta.push("🌡️ ¡Temperatura ALTA (" + data.temperatura.toFixed(1) + "°C)!");
                } else {
                    cardTemperatura.classList.remove('card-alerta');
                    badgeTemp.textContent = 'Normal';
                    badgeTemp.className = 'status-badge status-ok';
                }

                // 2. Alerta de Peso (Umbral: 25g)
                if (data.peso < 25.0 && data.peso > 0) {
                    cardPeso.classList.add('card-alerta');
                    badgePeso.textContent = '¡Llenar!';
                    badgePeso.className = 'status-badge status-alert';
                    mensajesAlerta.push("💧 ¡Tanque CASI VACÍO (" + data.peso.toFixed(1) + "g)!");
                } else if (data.peso === 0) {
                    cardPeso.classList.add('card-alerta');
                    badgePeso.textContent = '¡Vacío!';
                    badgePeso.className = 'status-badge status-alert';
                    mensajesAlerta.push("💧 ¡TANQUE VACÍO!");
                } else {
                    cardPeso.classList.remove('card-alerta');
                    badgePeso.textContent = 'Suficiente';
                    badgePeso.className = 'status-badge status-ok';
                }

                // 3. Mostrar u ocultar el banner global de alertas
                if (mensajesAlerta.length > 0) {
                    alertaGlobal.textContent = mensajesAlerta.join(" | ");
                    alertaGlobal.style.display = 'block';
                } else {
                    alertaGlobal.style.display = 'none';
                }
                // ---------------------------------
            })
            .catch(error => console.error("Error al actualizar:", error)); 
    }

    // 2. Función para el botón de la bomba
    function toggleBomba() {
        fetch('api_toggle.php', { method: 'POST' })
            .then(res => res.json())
            .then(data => actualizarBoton(data.estado))
            .catch(error => console.error("Error al cambiar bomba:", error));
    }

    // 3. Función para cambiar el color y texto del botón de la bomba
    function actualizarBoton(encendido) {
        const btn = document.getElementById('btn-bomba');
        if (!btn) return; // Si el botón no existe (ej. eres usuario normal), no hace nada

        if (encendido) {
            btn.textContent = 'Apagar Bomba (Manual)';
            btn.style.background = '#ef4444'; // Rojo
        } else {
            btn.textContent = 'Encender Bomba (Manual)';
            btn.style.background = '#3b82f6'; // Azul
        }
    }

    // 4. Inicialización de la página
    actualizar(); // Llamada inicial
    setInterval(actualizar, 3000); // Actualizar cada 3 segundos

    // Pintamos el botón con su estado real al entrar a la página
    fetch('api_status.php')
        .then(res => res.json())
        .then(data => actualizarBoton(data.bomba_manual == 1))
        .catch(err => console.error("Error al cargar estado del botón:", err));
</script>
</body>
</html>