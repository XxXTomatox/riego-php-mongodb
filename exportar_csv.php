<?php
session_start();
require 'db.php';

// 1. Seguridad: Solo los administradores pueden descargar
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    // Si no es admin, lo mandamos al index (o le mostramos un error)
    header("Location: index.php");
    exit;
}

// 2. Configurar las cabeceras para forzar la descarga del archivo
$nombreArchivo = "historial_riego_" . date('Y-m-d_H-i') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');

// 3. Abrir el flujo de salida (la respuesta HTTP)
$output = fopen('php://output', 'w');

// 4. Añadir BOM para que Excel reconozca los acentos y eñes correctamente
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// 5. Escribir los encabezados de las columnas
fputcsv($output, ['Fecha y Hora', 'Temperatura (°C)', 'Humedad (%)', 'Peso (g)', 'Alerta Térmica', 'Bomba Encendida', 'Alerta Peso']);

// 6. Buscar todos los datos en MongoDB
// (Si tienes muchos datos, podrías limitarlo a los últimos 1000, pero aquí los traemos todos)
$cursor = $sensorCollection->find([], ['sort' => ['created_at' => -1]]);

// 7. Recorrer los datos y escribirlos en el CSV
foreach ($cursor as $doc) {
    // Formatear la fecha para que sea legible
    $fecha = isset($doc['created_at']) ? $doc['created_at']->toDateTime()->format('Y-m-d H:i:s') : 'N/A';
    
    $fila = [
        $fecha,
        $doc['temperatura'] ?? 0,
        $doc['humedad'] ?? 0,
        $doc['peso'] ?? 0,
        ($doc['alerta_termica'] ?? 0) ? 'SÍ' : 'NO',
        ($doc['bomba_encendida'] ?? 0) ? 'SÍ' : 'NO',
        ($doc['alerta_peso'] ?? 0) ? 'SÍ' : 'NO'
    ];
    
    fputcsv($output, $fila);
}

fclose($output);
exit;
?>