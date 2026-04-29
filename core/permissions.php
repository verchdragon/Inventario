<?php
// /inventario/core/permissions.php
if (session_status() === PHP_SESSION_NONE) session_start();

/**
 * Mapa de módulos -> campo de BD.
 * Si agregas un módulo nuevo, solo añádelo aquí y crea la columna en usuarios.
 */
const MOD_PERMISSION_MAP = [
  'equipos'       => 'acceso_equipos',
  'celulares'     => 'acceso_celulares',
  'tickets'       => 'acceso_tickets',
  'refacciones'   => 'acceso_refacciones',
  'activos'       => 'acceso_activos',
  'conectividad'  => 'acceso_conectividad',
];

/**
 * Retorna TRUE si el rol es admin/super_admin.
 */
function isAdminLike(?string $rol): bool {
  return in_array($rol, ['admin','super_admin'], true);
}

/**
 * canAccess($module): una sola función para TODO.
 * - Admin/Super_admin: siempre TRUE
 * - Si hay permisos en sesión ($_SESSION['permisos']), usa esos
 * - Si no hay permisos en sesión, intenta leer de $_SESSION['usuario_data'] (opcional)
 * - Si no hay nada, por seguridad FALSE
 */
function canAccess(string $module): bool {
  $rol = $_SESSION['rol'] ?? null;
  if (isAdminLike($rol)) return true;

  $field = MOD_PERMISSION_MAP[$module] ?? null;
  if (!$field) return false; // módulo no mapeado

  // 1) Permisos ya cargados en sesión (recomendado)
  if (!empty($_SESSION['permisos']) && is_array($_SESSION['permisos'])) {
    return !empty($_SESSION['permisos'][$field]);
  }

  // 2) (Opcional) Si guardaste el row completo del usuario en sesión
  if (!empty($_SESSION['usuario_data']) && is_array($_SESSION['usuario_data'])) {
    return !empty($_SESSION['usuario_data'][$field]);
  }

  // 3) Sin información => denegar
  return false;
}

/**
 * Helper para el menú (alias si ya usabas tieneAcceso()).
 * Puedes seguir usando tieneAcceso() sin tocar todas tus vistas.
 */
function tieneAcceso(string $module): bool {
  return canAccess($module);
}

/**
 * Guard reusable para proteger páginas/endpoints.
 * - Si NO puede, responde 403 con página bonita.
 */
function require_access(string $module): void {
  if (!canAccess($module)) {
    http_response_code(403);
    // Muestra tu 403 centralizado:
    include __DIR__ . "/forbidden_403.php";
    exit;
  }
}
function require_admin(): void {
  $rol = $_SESSION['rol'] ?? null;
  if (!in_array($rol, ['admin','super_admin'], true)) {
    http_response_code(403);
    include __DIR__ . "/forbidden_403.php";
    exit;
  }
}
