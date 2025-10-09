<?php
echo "<h1>Creando Boletos Visuales...</h1>";

/*
 * -----------------------------------------------------------------
 * CONFIGURACIÓN
 * -----------------------------------------------------------------
 */
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'annabellica';

// Rutas de los archivos e imágenes
$ruta_plantilla = 'plantilla.jpeg'; // Asegúrate de que este archivo exista
$fuente_path = 'arial.ttf'; // Necesitas un archivo de fuente .ttf en la misma carpeta
$carpeta_qrcodes = 'qrcodes/';
$carpeta_salida = 'boletos/';

/*
 * -----------------------------------------------------------------
 * AJUSTA LAS COORDENADAS Y ESTILOS
 * -----------------------------------------------------------------
 */
// Coordenadas para el código QR
$posicion_x = 214; // Píxeles desde la izquierda
$posicion_y = 718; // Píxeles desde arriba

// Tamaño deseado para la imagen del QR
$qr_size = 476; // 210x210 píxeles

// Conexión a la base de datos
$conexion = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

// --- MEJORA: Crear el directorio de salida si no existe ---
if (!is_dir($carpeta_salida)) {
    mkdir($carpeta_salida, 0777, true);
}

// --- MEJORA DE RENDIMIENTO: Cargar la plantilla y la fuente UNA SOLA VEZ ---
if (!file_exists($ruta_plantilla)) {
    die("Error: No se encontró el archivo de plantilla en '{$ruta_plantilla}'.");
}
$plantilla_original = imagecreatefromjpeg($ruta_plantilla);
$fuente = realpath($fuente_path);
if (!$fuente) {
    echo "Advertencia: No se encontró el archivo de fuente '{$fuente_path}'. Se usará una fuente genérica.<br>";
}

// 1. Obtener todos los códigos QR de la base de datos
$resultado = $conexion->query("SELECT id, codigo_qr FROM boletos");

if ($resultado->num_rows > 0) {
    // 2. Recorrer cada boleto para procesarlo
    while ($boleto = $resultado->fetch_assoc()) {
        $id_unico = $boleto['codigo_qr'];
        $boleto_num = $boleto['id'];
        
        $ruta_salida = $carpeta_salida . $boleto_num . '.jpg';
        $ruta_qr = $carpeta_qrcodes . $boleto_num . '.png';

        // --- MEJORA: Verificar si el boleto visual ya existe antes de procesar ---
        if (file_exists($ruta_salida)) {
            echo "El boleto visual #{$boleto_num} ya existe. Saltando...<br>";
            continue; // Pasa al siguiente boleto del bucle
        }

        // Verificar que la imagen del QR exista antes de continuar
        if (file_exists($ruta_qr)) {
            // 3. Crear una copia de la plantilla para este boleto
            $plantilla_copia = imagecreatetruecolor(imagesx($plantilla_original), imagesy($plantilla_original));
            imagecopy($plantilla_copia, $plantilla_original, 0, 0, 0, 0, imagesx($plantilla_original), imagesy($plantilla_original));
            
            $qr = imagecreatefrompng($ruta_qr);
            list($ancho_original_qr, $alto_original_qr) = getimagesize($ruta_qr);

            // 4. Unir el QR sobre la copia de la plantilla, redimensionándolo al tamaño deseado
            imagecopyresampled($plantilla_copia, $qr, $posicion_x, $posicion_y, 0, 0, $qr_size, $qr_size, $ancho_original_qr, $alto_original_qr);

            // 6. Guardar la imagen del boleto final
            imagejpeg($plantilla_copia, $ruta_salida);
            
            // 7. Liberar memoria de las imágenes de esta iteración
            imagedestroy($plantilla_copia);
            imagedestroy($qr);

            echo "Boleto visual para el código {$id_unico} creado con éxito.<br>";
        } else {
            echo "Error: No se encontró la imagen QR para el boleto #{$boleto_num} en '{$ruta_qr}'.<br>";
        }
    }
} else {
    echo "No se encontraron boletos en la base de datos.";
}

// --- MEJORA: Liberar la memoria de la plantilla original al final ---
imagedestroy($plantilla_original);
$conexion->close();
echo "<h2>¡Proceso de creación de boletos visuales completado!</h2>";
?>