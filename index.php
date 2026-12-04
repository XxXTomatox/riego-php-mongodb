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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Control de Riego</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        body { 
            font-family: 'Segoe UI', system-ui, sans-serif; 
            background: #0f172a; 
            color: #f8fafc; 
            padding: 20px;
        }
        
        .card-custom { 
            background: #1e293b; 
            border-radius: 16px; 
            border: 1px solid #334155; 
            color: #f8fafc;
            text-align: center;
            padding: 20px;
            height: 100%;
            transition: transform 0.2s;
        }
        .card-custom:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.3);
        }
        
        .card-title-custom { font-size: 1rem; color: #94a3b8; text-transform: uppercase; margin-bottom: 15px; }
        .value { font-size: 2.5rem; font-weight: 700; margin: 10px 0; }
        
        .badge-custom { padding: 6px 16px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; display: inline-block; }
        .badge-ok { background: rgba(16, 185, 129, 0.2); color: #10b981; }
        .badge-alert { background: rgba(239, 68, 68, 0.2); color: #ef4444; animation: pulse 1.5s infinite; }
        .badge-off { background: rgba(148, 163, 184, 0.1); color: #94a3b8; }

        @keyframes pulse { 0% { opacity: 1; } 50% { opacity: 0.6; } 100% { opacity: 1; } }
        .card-alerta { border: 2px solid #ef4444 !important; background: rgba(239, 68, 68, 0.1) !important; }
    </style>
</head>
<body>

    <div class="container-fluid">
        <div id="alerta-global" class="alert alert-danger text-center fw-bold d-none mb-4" style="animation: pulse 1.5s infinite;" role="alert">
            ⚠️ ¡PELIGRO! Temperatura Alta
        </div>

        <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4 rounded-3 shadow-sm border border-secondary">
            <div class="container-fluid">
                <a class="navbar-brand fw-bold" href="index.php">
                    <i class="bi bi-flower1 text-success me-2"></i>Sistema de Riego
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav ms-auto align-items-center">
                        <li class="nav-item me-3">
                            <span class="nav-link text-secondary">
                                <i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($_SESSION['user_email'] ?? 'Usuario') ?>
                            </span>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-primary fw-bold" href="perfil.php">Mi Perfil</a>
                        </li>
                        <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link text-success fw-bold" href="admin_usuarios.php">Usuarios</a>
                        </li>
                        <li class="nav-item ms-lg-3 mt-2 mt-lg-0">
                            <a class="btn btn-outline-info btn-sm fw-bold" href="exportar_csv.php">
                                <i class="bi bi-file-earmark-spreadsheet me-1"></i>Exportar CSV
                            </a>
                        </li>
                        <?php endif; ?>
                        <li class="nav-item ms-lg-3 mt-2 mt-lg-0">
                            <a class="btn btn-outline-danger btn-sm fw-bold" href="logout.php">Cerrar Sesión</a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>

        <div class="row g-4">
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card-custom" id="card-temp">
                    <div class="card-title-custom">Temperatura</div>
                    <div class="value" id="temperatura">-- °C</div>
                    <div id="temp-status" class="badge-custom badge-off">Normal</div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card-custom">
                    <div class="card-title-custom">Humedad Tierra</div>
                    <div class="value" id="humedad">-- %</div>
                </div>
            </div>

            <!-- Tarjeta de Estado del Agua (Solo contador) -->
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card-custom" id="card-agua">
                    <div class="card-title-custom">Estado del Agua</div>
                    <div class="value" id="agua" style="font-size: 1.8rem; margin-top: 15px;">--</div>
                    <div id="agua-status" class="badge-custom badge-ok mb-2">Suficiente</div>
                    
                    <div class="mt-2 text-secondary small">
                        Activaciones: <span id="contador-bomba" class="fw-bold text-white">0</span>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card-custom">
                    <div class="card-title-custom">Bomba</div>
                    <div class="value" id="bomba">--</div>
                    <div id="bomba-status" class="badge-custom badge-off">Apagada</div>
                </div>
            </div>
        </div>

        <div class="alert alert-success text-center mt-5 fw-bold" role="alert">
            🤖 Sistema en Modo Automático (Controlado por Sensores)
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function actualizar() {
            fetch('api_latest.php')
                .then(res => res.json())
                .then(data => {
                    if (!data) return;

                    document.getElementById('temperatura').textContent = (data.temperatura ? data.temperatura.toFixed(1) : '--') + ' °C';
                    document.getElementById('humedad').textContent = (data.humedad ? data.humedad.toFixed(0) : '--') + ' %';
                    
                    // Mostrar contador de activaciones
                    document.getElementById('contador-bomba').textContent = data.contador_encendidos || 0;

                    const estaEncendida = (data.bomba_encendida == 1);
                    const bombaVal = document.getElementById('bomba');
                    const bombaBadge = document.getElementById('bomba-status');
                    if (estaEncendida) {
                        bombaVal.textContent = 'ON'; bombaVal.style.color = '#10b981';
                        bombaBadge.textContent = 'Encendida'; bombaBadge.className = 'badge-custom badge-ok';
                    } else {
                        bombaVal.textContent = 'OFF'; bombaVal.style.color = '#ef4444';
                        bombaBadge.textContent = 'Apagada'; bombaBadge.className = 'badge-custom badge-off';
                    }

                    const alertaGlobal = document.getElementById('alerta-global');
                    const cardTemp = document.getElementById('card-temp');
                    const cardAgua = document.getElementById('card-agua');
                    const badgeTemp = document.getElementById('temp-status'); 
                    const badgeAgua = document.getElementById('agua-status');
                    const aguaVal = document.getElementById('agua');
                    let mensajesAlerta = [];

                    if (data.temperatura >= 45.0) {
                        cardTemp.classList.add('card-alerta');
                        badgeTemp.textContent = '¡Peligro!'; badgeTemp.className = 'badge-custom badge-alert';
                        mensajesAlerta.push("🌡️ ¡Temperatura ALTA (" + data.temperatura.toFixed(1) + "°C)!");
                    } else {
                        cardTemp.classList.remove('card-alerta');
                        badgeTemp.textContent = 'Normal'; badgeTemp.className = 'badge-custom badge-ok';
                    }

                    if (data.alerta_agua_baja == 1) {
                        aguaVal.textContent = '¡RELLENAR!'; aguaVal.style.color = '#ef4444';
                        badgeAgua.textContent = 'Agua Baja'; badgeAgua.className = 'badge-custom badge-alert';
                        cardAgua.classList.add('card-alerta');
                        mensajesAlerta.push("💧 ¡ATENCIÓN! La bomba se ha activado 4 veces. ¡El agua se está acabando!");
                    } else {
                        aguaVal.textContent = 'OK'; aguaVal.style.color = '#10b981';
                        badgeAgua.textContent = 'Suficiente'; badgeAgua.className = 'badge-custom badge-ok';
                        cardAgua.classList.remove('card-alerta');
                    }

                    if (mensajesAlerta.length > 0) {
                        alertaGlobal.textContent = mensajesAlerta.join(" | ");
                        alertaGlobal.classList.remove('d-none');
                    } else {
                        alertaGlobal.classList.add('d-none');
                    }
                })
                .catch(error => console.error("Error al actualizar:", error)); 
        }

        actualizar(); 
        setInterval(actualizar, 1000); 
    </script>
</body>
</html>