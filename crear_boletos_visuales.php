<?php
echo "<h1>Creando Boletos Visuales...</h1>";

/*
 * CONFIGURACIÓN
 */
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'annabellica';

// CAMBIO 1: Actualizamos el nombre a .png
$ruta_plantilla = 'plantilla.png'; 
$fuente_path = 'arial.ttf';
$carpeta_qrcodes = 'qrcodes/';
$carpeta_salida = 'boletos/';

/*
 * AJUSTA LAS COORDENADAS Y ESTILOS
 */
$posicion_x = 240.468;
$posicion_y = 571.113;
$qr_size = 598;

// Conexión a la base de datos
$conexion = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

if (!is_dir($carpeta_salida)) {
    mkdir($carpeta_salida, 0777, true);
}

// Verificar existencia
if (!file_exists($ruta_plantilla)) {
    die("Error: No se encontró el archivo de plantilla en '{$ruta_plantilla}'. Asegúrate de que el nombre sea exacto.");
}

// CAMBIO 2: Usamos imagecreatefrompng en lugar de imagecreatefromjpeg
$plantilla_original = imagecreatefrompng($ruta_plantilla);

$fuente = realpath($fuente_path);
if (!$fuente) {
    echo "Advertencia: No se encontró el archivo de fuente '{$fuente_path}'.<br>";
}

// 1. Obtener todos los códigos QR de la base de datos
$resultado = $conexion->query("SELECT id, codigo_qr FROM boletos");

if ($resultado->num_rows > 0) {
    while ($boleto = $resultado->fetch_assoc()) {
        $id_unico = $boleto['codigo_qr'];
        $boleto_num = $boleto['id'];
        
        $ruta_salida = $carpeta_salida . $boleto_num . '.jpg';
        $ruta_qr = $carpeta_qrcodes . $boleto_num . '.png';

        if (file_exists($ruta_salida)) {
            echo "El boleto visual #{$boleto_num} ya existe. Saltando...<br>";
            continue;
        }

        if (file_exists($ruta_qr)) {
            $plantilla_copia = imagecreatetruecolor(imagesx($plantilla_original), imagesy($plantilla_original));
            
            // Si tu PNG tiene transparencias, estas líneas ayudan a mantener la calidad
            imagealphablending($plantilla_copia, true);
            imagesavealpha($plantilla_copia, true);

            imagecopy($plantilla_copia, $plantilla_original, 0, 0, 0, 0, imagesx($plantilla_original), imagesy($plantilla_original));
            
            $qr = imagecreatefrompng($ruta_qr);
            list($ancho_original_qr, $alto_original_qr) = getimagesize($ruta_qr);

            imagecopyresampled($plantilla_copia, $qr, $posicion_x, $posicion_y, 0, 0, $qr_size, $qr_size, $ancho_original_qr, $alto_original_qr);

            // Guardamos como .jpg para que pesen menos, o puedes cambiarlo a imagepng si prefieres
            imagejpeg($plantilla_copia, $ruta_salida, 90); 
            
            imagedestroy($plantilla_copia);
            imagedestroy($qr);

            echo "Boleto visual para el código {$id_unico} creado con éxito.<br>";
        } else {
            echo "Error: No se encontró la imagen QR para el boleto #{$boleto_num}.<br>";
        }
    }
} else {
    echo "No se encontraron boletos en la base de datos.";
}

imagedestroy($plantilla_original);
$conexion->close();
echo "<h2>¡Proceso de creación de boletos visuales completado!</h2>";
?>