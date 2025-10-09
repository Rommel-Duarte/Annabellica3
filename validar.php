<?php

// --- CONFIGURACIÓN DEL SORTEO "BOLETO DORADO" ---

/**
 * ¡Ajusta estos valores!
 *
 * PROBABILIDAD: Define la suerte. Un valor de 200 significa 1 probabilidad entre 200 de ganar.
 * Un número más bajo aumenta la probabilidad de un ganador temprano.
 */
define('PROBABILIDAD', 200);

/**
 * UMBRAL_DE_SEGURIDAD: El número de escaneo que garantiza un ganador si nadie ha ganado por suerte antes.
 * Debe ser un número que ESTÉS SEGURO que se alcanzará. Si vendiste 300 boletos, 150 es un buen número.
 */
define('UMBRAL_DE_SEGURIDAD', 150);


// --- Nombres de archivos de estado ---
$file_config = 'sorteo_config.json';
$file_scanned = 'escananeados.txt';


// --- INICIO DE LA LÓGICA ---

header('Content-Type: text/html; charset=utf-8');

// 1. Obtener el ID del boleto desde la URL
$ticket_id = isset($_GET['id']) ? htmlspecialchars($_GET['id']) : null;

if (!$ticket_id) {
    // Termina la ejecución si no hay ID
    http_response_code(400); // Bad Request
    echo "<h1>Error</h1><p>No se proporcionó un ID de boleto.</p>";
    exit();
}

// 2. Validación Anti-Fraude: Revisar si el boleto ya fue escaneado
$scanned_tickets = file_exists($file_scanned) ? file($file_scanned, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
if (in_array($ticket_id, $scanned_tickets)) {
    http_response_code(409); // Conflict
    echo "<h1>Boleto ya registrado</h1><p>Este boleto fue escaneado previamente. No se puede volver a usar.</p>";
    exit();
}

// 3. Leer la configuración actual del sorteo
$config = json_decode(file_get_contents($file_config), true);

// 4. Lógica Principal del Sorteo
if ($config['ganador_reclamado']) {
    // Si ya hay un ganador, solo da la bienvenida y registra el boleto
    file_put_contents($file_scanned, $ticket_id . PHP_EOL, FILE_APPEND);
    echo "<h1>¡Bienvenido!</h1><p>El premio ya fue entregado. ¡Disfruta la fiesta!</p>";

} else {
    // Si todavía no hay ganador, empieza la emoción...

    // Incrementa el contador de escaneos válidos
    $config['contador_actual']++;
    $current_scan_number = $config['contador_actual'];

    $is_winner = false;

    // --- Comprobar si es el ganador ---

    // Fase 1: ¿Gana por llegar al umbral de seguridad?
    if ($current_scan_number >= UMBRAL_DE_SEGURIDAD) {
        $is_winner = true;
        // Mensaje para el log o debug: echo "Ganador por umbral de seguridad.";
    }
    // Fase 2: Si no ganó por umbral, ¿gana por suerte?
    else {
        if (rand(1, PROBABILIDAD) == 1) {
            $is_winner = true;
            // Mensaje para el log o debug: echo "Ganador por suerte.";
        }
    }

    // --- Reaccionar si es el ganador o no ---

    if ($is_winner) {
        // ¡ES EL GANADOR!
        $config['ganador_reclamado'] = true;

        echo "<h1>¡FELICIDADES, ERES EL GANADOR DEL BOLETO DORADO!</h1>";
        echo "<h2>Boleto #{$ticket_id}</h2>";

        // --- Animación de Confeti ---
        echo <<<HTML
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.2/dist/confetti.browser.min.js"></script>
<script>
    // Duración de 1 minuto
    var duration = 60 * 1000;
    var animationEnd = Date.now() + duration;
    var defaults = { startVelocity: 30, spread: 360, ticks: 60, zIndex: 0 };

    function randomInRange(min, max) {
        return Math.random() * (max - min) + min;
    }

    var interval = setInterval(function() {
        var timeLeft = animationEnd - Date.now();

        if (timeLeft <= 0) {
            return clearInterval(interval);
        }

        var particleCount = 50 * (timeLeft / duration);
        
        // Lanza confeti desde dos puntos en la parte superior para el efecto lluvia
        confetti(Object.assign({}, defaults, { particleCount, origin: { x: randomInRange(0.1, 0.3), y: Math.random() - 0.2 } }));
        confetti(Object.assign({}, defaults, { particleCount, origin: { x: randomInRange(0.7, 0.9), y: Math.random() - 0.2 } }));
    }, 250);
</script>
HTML;

    } else {
        // No es el ganador, un asistente más.
        echo "<h1>¡Bienvenido!</h1><p>Boleto #{$ticket_id} registrado.</p>";
        echo "<p><small>Eres el visitante número {$current_scan_number}</small></p>";
    }

    // Guarda el estado actualizado del sorteo y registra el boleto
    file_put_contents($file_config, json_encode($config));
    file_put_contents($file_scanned, $ticket_id . PHP_EOL, FILE_APPEND);
}

exit();

?>