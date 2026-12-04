<?php
require 'db.php';

// Buscamos los últimos 20 datos (del más nuevo al más viejo)
$options = [
    'sort' => ['_id' => -1], 
    'limit' => 20
];
$cursor = $sensorCollection->find([], $options);

// Convertimos a array para que sea más fácil de leer
$data = iterator_to_array($cursor);

// Invertimos el orden para que la gráfica dibuje de izquierda (viejo) a derecha (nuevo)
$data = array_reverse($data);

// Devolvemos el JSON
echo json_encode(array_values($data));
?>