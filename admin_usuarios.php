<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cambiar_rol'])) {
    $userId = new MongoDB\BSON\ObjectId($_POST['user_id']);
    $nuevoRol = $_POST['nuevo_rol'];

    if ((string)$userId !== $_SESSION['user_id']) {
        $usersCollection->updateOne(
            ['_id' => $userId],
            ['$set' => ['role' => $nuevoRol]]
        );
        $mensaje = 'Rol actualizado correctamente.';
    } else {
        $mensaje = 'No puedes cambiar tu propio rol.';
    }
}

$usuarios = $usersCollection->find([], ['sort' => ['created_at' => -1]]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios - Sistema de Riego</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        body { font-family: 'Segoe UI', system-ui, sans-serif; background: #0f172a; color: #f8fafc; padding: 20px; }
        .card-custom { background: #1e293b; border-radius: 16px; border: 1px solid #334155; color: #f8fafc; padding: 30px; box-shadow: 0 10px 20px rgba(0,0,0,0.2); }
        .table { color: #f8fafc; border-color: #334155; }
        .table-hover tbody tr:hover { color: #f8fafc; background-color: rgba(255, 255, 255, 0.05); }
        .form-select { background: #0f172a; border: 1px solid #334155; color: #f8fafc; }
        .form-select:focus { background: #0f172a; color: #f8fafc; border-color: #3b82f6; box-shadow: 0 0 0 0.25rem rgba(59, 130, 246, 0.25); }
    </style>
</head>
<body>

<div class="container-fluid">
    <!-- NAVBAR -->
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
                    <?php endif; ?>
                    <li class="nav-item ms-lg-3 mt-2 mt-lg-0">
                        <a class="btn btn-outline-danger btn-sm fw-bold" href="logout.php">Cerrar Sesión</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- CONTENIDO -->
    <div class="row justify-content-center">
        <div class="col-12 col-lg-10">
            <div class="card-custom">
                <h2 class="mb-4"><i class="bi bi-people-fill me-2 text-success"></i>Gestión de Usuarios</h2>
                
                <?php if($mensaje): ?>
                    <div class="alert alert-info text-center"><?= $mensaje ?></div>
                <?php endif; ?>

                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Correo Electrónico</th>
                                <th>Rol Actual</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usuarios as $user): ?>
                            <tr>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td>
                                    <?php if(($user['role'] ?? 'user') === 'admin'): ?>
                                        <span class="badge bg-success">Admin</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary">Usuario</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ((string)$user['_id'] !== $_SESSION['user_id']): ?>
                                    <form method="POST" class="d-flex gap-2">
                                        <input type="hidden" name="user_id" value="<?= (string)$user['_id'] ?>">
                                        <select name="nuevo_rol" class="form-select form-select-sm w-auto">
                                            <option value="user" <?= (($user['role'] ?? 'user') === 'user') ? 'selected' : '' ?>>Usuario</option>
                                            <option value="admin" <?= (($user['role'] ?? 'user') === 'admin') ? 'selected' : '' ?>>Admin</option>
                                        </select>
                                        <button type="submit" name="cambiar_rol" class="btn btn-primary btn-sm">Cambiar</button>
                                    </form>
                                    <?php else: ?>
                                        <span class="text-muted small">Tú (Admin)</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>