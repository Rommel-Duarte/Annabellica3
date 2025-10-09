<?php

// --- CONFIGURACIÓN DEL SORTEO "BOLETO DORADO" ---
define('PROBABILIDAD', 200);
define('UMBRAL_DE_SEGURIDAD', 150);

// --- Nombres de archivos de estado ---
$file_config = 'sorteo_config.json';
$file_scanned = 'escananeados.txt';

// --- INICIO DE LA LÓGICA ---
header('Content-Type: text/html; charset=utf-8');

// --- Variables para la vista con valores por defecto ---
$color_fondo = 'red';
$mensaje_principal = 'BOLETO INVÁLIDO';
$mensaje_secundario = 'El código del boleto no fue proporcionado.';
$numero_boleto = 'N/A';
$hora_escaneo = '';
$confetti_script = ''; // No hay confeti por defecto

// 1. Obtener el ID del boleto desde la URL
$ticket_id = isset($_GET['id']) ? htmlspecialchars($_GET['id']) : null;

if (!$ticket_id) {
    // Termina la ejecución si no hay ID, usando los valores por defecto
} else {
    $numero_boleto = $ticket_id;
    date_default_timezone_set('America/Mexico_City');
    $hora_actual_display = date("d/m/Y h:i:s A");
    $hora_escaneo = 'Escaneado: ' . $hora_actual_display;

    // 2. Validación Anti-Fraude: Revisar si el boleto ya fue escaneado
    $scanned_tickets = file_exists($file_scanned) ? file($file_scanned, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
    if (in_array($ticket_id, $scanned_tickets)) {
        $color_fondo = 'red';
        $mensaje_principal = 'ACCESO DENEGADO';
        $mensaje_secundario = 'Este boleto ya fue utilizado.';
        // Podríamos intentar leer la fecha de modificación del archivo para dar una hora aproximada
        // pero sería complejo. Lo dejamos así por simplicidad.
        $hora_escaneo = 'Escaneado previamente.';

    } else {
        // 3. Leer la configuración actual del sorteo
        $config = json_decode(file_get_contents($file_config), true);

        // 4. Lógica Principal del Sorteo
        if ($config['ganador_reclamado']) {
            // Si ya hay un ganador, solo da la bienvenida
            $color_fondo = 'green';
            $mensaje_principal = 'ACCESO VÁLIDO';
            $mensaje_secundario = '¡Que disfrutes el evento! (El premio ya fue reclamado)';
            file_put_contents($file_scanned, $ticket_id . PHP_EOL, FILE_APPEND);

        } else {
            // Si todavía no hay ganador...
            $config['contador_actual']++;
            $current_scan_number = $config['contador_actual'];
            $is_winner = false;

            if ($current_scan_number >= UMBRAL_DE_SEGURIDAD || rand(1, PROBABILIDAD) == 1) {
                $is_winner = true;
            }

            if ($is_winner) {
                // ¡ES EL GANADOR!
                $config['ganador_reclamado'] = true;
                $color_fondo = 'gold'; // Un color especial para el ganador
                $mensaje_principal = '¡FELICIDADES!';
                $mensaje_secundario = '¡Eres el ganador del Boleto Dorado!';

                $confetti_script = <<<HTML
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.2/dist/confetti.browser.min.js"></script>
<script>
    document.body.style.backgroundColor = '#ffd700'; // Fondo dorado
    var duration = 60 * 1000;
    var animationEnd = Date.now() + duration;
    var defaults = { startVelocity: 30, spread: 360, ticks: 60, zIndex: 0 };

    function randomInRange(min, max) {
        return Math.random() * (max - min) + min;
    }

    var interval = setInterval(function() {
        var timeLeft = animationEnd - Date.now();
        if (timeLeft <= 0) return clearInterval(interval);
        var particleCount = 50 * (timeLeft / duration);
        confetti(Object.assign({}, defaults, { particleCount, origin: { x: randomInRange(0.1, 0.3), y: Math.random() - 0.2 } }));
        confetti(Object.assign({}, defaults, { particleCount, origin: { x: randomInRange(0.7, 0.9), y: Math.random() - 0.2 } }));
    }, 250);
</script>
HTML;
            } else {
                // No es el ganador
                $color_fondo = 'green';
                $mensaje_principal = 'ACCESO VÁLIDO';
                $mensaje_secundario = '¡Que disfrutes el evento!';
            }

            // Guarda el estado y registra el boleto
            file_put_contents($file_config, json_encode($config));
            file_put_contents($file_scanned, $ticket_id . PHP_EOL, FILE_APPEND);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validador de Boletos</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            color: white;
            text-align: center;
            transition: background-color 0.5s ease;
        }
        .container {
            padding: 40px;
            border-radius: 20px;
            background-color: rgba(0, 0, 0, 0.25);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            max-width: 90%;
        }
        h1 {
            font-size: calc(2rem + 3vw);
            margin: 0;
            font-weight: bold;
            text-transform: uppercase;
        }
        p {
            font-size: calc(1rem + 1vw);
        }
        .info {
            font-size: calc(0.8rem + 0.8vw);
            margin-top: 30px;
            font-weight: lighter;
        }
        .info strong {
            font-weight: bold;
        }
        /* Colores de fondo dinámicos */
        .green { background-color: #27ae60; }
        .red { background-color: #c0392b; }
        .gold { background-color: #ffd700; color: #333; } /* Estilo para el ganador */
    </style>
</head>
<body class="<?php echo htmlspecialchars($color_fondo); ?>">
    <div class="container">
        <h1><?php echo htmlspecialchars($mensaje_principal); ?></h1>
        <p><?php echo htmlspecialchars($mensaje_secundario); ?></p>
        <div class="info">
            <strong>Número de Boleto:</strong> <?php echo htmlspecialchars($numero_boleto); ?><br>
            <em><?php echo htmlspecialchars($hora_escaneo); ?></em>
        </div>
    </div>
    <?php echo $confetti_script; // Imprime el script de confeti si es el ganador ?>
</body>
</html>
