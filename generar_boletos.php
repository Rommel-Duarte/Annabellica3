<?php
// Incluir el autoload de Composer para poder usar las librerías
require 'vendor/autoload.php';

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
// La clase Encoding ya no es necesaria para UTF-8 en la v5, es el valor por defecto.
use Endroid\QrCode\ErrorCorrectionLevel;

/*
 * -----------------------------------------------------------------
 * CONFIGURACIÓN DE LA BASE DE DATOS
 * -----------------------------------------------------------------
 */
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'annabellica'; // Ajustado al nombre de tu proyecto, cámbialo si es necesario.

// Conexión a la base de datos
$conexion = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

echo "<h1>Generador de Boletos QR</h1>";

// --- MEJORA: Crear el directorio para los QR si no existe ---
$qrCodePath = 'qrcodes/';
if (!is_dir($qrCodePath)) {
    mkdir($qrCodePath, 0777, true);
    echo "Directorio '{$qrCodePath}' creado.<br><hr>";
}

/*
 * -----------------------------------------------------------------
 * GENERACIÓN DE BOLETOS
 * -----------------------------------------------------------------
 */
$cantidad_boletos = 300; // Cambia este valor según la cantidad de boletos que quieras generar

// --- MEJORA: Usar una única sentencia preparada fuera del bucle ---
$stmt = $conexion->prepare("INSERT INTO boletos (codigo_qr, escaneado) VALUES (?, FALSE)");
if ($stmt === false) {
    die("Error al preparar la consulta: " . $conexion->error);
}

// --- MEJORA: Instanciar el PngWriter una sola vez fuera del bucle ---
$writer = new PngWriter();

for ($i = 0; $i < $cantidad_boletos; $i++) {
    // 1. Generar un ID único
    $id_unico = uniqid() . bin2hex(random_bytes(6));
    
    // 2. Construir la URL
    $url = "http://localhost/annabellica/validar.php?id=" . $id_unico;

    // 3. Vincular el parámetro y ejecutar la consulta
    $stmt->bind_param("s", $id_unico);

    if ($stmt->execute()) {
        $boleto_id = $stmt->insert_id;
        echo "Boleto #{$boleto_id} registrado en la base de datos con el código: {$id_unico}<br>";

        // 5. --- CORRECCIÓN: Generar el código QR usando el constructor de la clase ---
        // La forma correcta es instanciar la clase con 'new' y pasar los parámetros.
        $qrCode = new QrCode($url,
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 300,
            margin: 10);

        // Se usa el "escritor" para convertir el QR en una imagen PNG
        $resultado = $writer->write($qrCode);

        // 6. Guardar la imagen QR
        $ruta_qr = $qrCodePath . $boleto_id . '.png';
        $resultado->saveToFile($ruta_qr);
        
        echo "Código QR guardado en: {$ruta_qr}<br><hr>";

    } else {
        echo "Error al registrar el boleto en la base de datos: " . $stmt->error . "<br><hr>";
    }
}

$stmt->close();
$conexion->close();
echo "<h2>¡Proceso completado!</h2>";
?>