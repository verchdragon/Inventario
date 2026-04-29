<?php
// ============================================================
//  core/registrar_log.php
//  Función para registrar movimientos en log_movimientos
// ============================================================
if (!function_exists('registrar_log')) {
    function registrar_log(mysqli $conn, string $usuario, string $accion, int $equipo_id, string $descripcion = ''): void {
        try {
            // Inserta en columna 'descripcion' (no 'detalle')
            $stmt = $conn->prepare("
                INSERT INTO log_movimientos (usuario, accion, equipo_id, descripcion)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->bind_param('ssis', $usuario, $accion, $equipo_id, $descripcion);
            $stmt->execute();
            $stmt->close();
        } catch (Throwable $e) {
            error_log("⚠️ registrar_log() error: " . $e->getMessage());
        }
    }
}