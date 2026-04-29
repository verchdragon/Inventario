<?php
// ============================================================
//  core/_header.php
//  Cabecera HTML, navbar y menú lateral (AdminLTE 3 + Bootstrap 4.6)
//  Incluido al inicio de cada página del sistema.
// ============================================================
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . "/permissions.php";

$base_url = "/inventario/";
$rol = $_SESSION['rol'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Inventario de Sistemas</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />

  <!-- Bootstrap 4.6 (requerido por AdminLTE 3) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
  <!-- AdminLTE 3 -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

  <!-- Scripts AQUÍ en el HEAD para que AdminLTE inicialice el treeview correctamente -->
  <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.4/dist/jquery.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>

  <style>
    /* Sidebar azul corporativo */
    .main-sidebar { background: linear-gradient(145deg, #1e3c72, #2a5298); }
    .brand-link    { background-color: #0d47a1; color: #fff; }
    .nav-sidebar .nav-link.active { background-color: #1565c0; color: white; }
    .nav-sidebar .nav-link:hover  { background-color: #1e88e5; color: white; }
    .nav-sidebar .nav-icon        { color: #bbdefb; }

    /* Contenido principal */
    .content-wrapper { background-color: #f3faff; border-radius: 8px; padding: 20px; }

    /* Navbar superior */
    .navbar-white { background-color: #2196f3 !important; color: white; }
    .navbar-white .nav-link,
    .navbar-white .nav-link:hover { color: white !important; }

    /* Submenú desplegable visible sobre fondo oscuro */
    .nav-sidebar .nav-treeview { background-color: rgba(0,0,0,0.15); }
    .nav-sidebar .nav-treeview .nav-link { color: #cfe8ff !important; padding-left: 2.5rem; }
    .nav-sidebar .nav-treeview .nav-link:hover { background-color: #1e88e5; color: white !important; }

    /* Modales correctamente apilados */
    .modal-backdrop { z-index: 1040 !important; }
    .modal          { z-index: 1050 !important; }
    .modal .form-group        { margin-bottom: 1.2rem; }
    .modal input.form-control { width: 100%; }
    .modal-body   { padding: 1.5rem; }
    .modal-footer { padding: 1rem 1.5rem; }
    .modal-header { padding: 1rem 1.5rem; }
  </style>
</head>

<!-- AdminLTE requiere estas clases en body -->
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- ===== Navbar superior ===== -->
  <nav class="main-header navbar navbar-expand navbar-white">
    <ul class="navbar-nav">
      <li class="nav-item">
        <a class="nav-link" data-widget="pushmenu" href="#" role="button">
          <i class="fas fa-bars"></i>
        </a>
      </li>
      <li class="nav-item d-none d-sm-inline-block">
        <a href="<?= $base_url ?>index.php" class="nav-link">Inicio</a>
      </li>
    </ul>
  </nav>

  <!-- ===== Sidebar izquierdo ===== -->
  <aside class="main-sidebar sidebar-dark-primary elevation-4">

    <!-- Logo -->
    <a href="<?= $base_url ?>index.php" class="brand-link">
      <img src="<?= $base_url ?>images/logo.png" alt="Logo"
           class="brand-image img-circle elevation-3">
      <span class="brand-text font-weight-light">Inventario</span>
    </a>

    <div class="sidebar">

      <!-- Usuario en sesión -->
      <div class="user-panel mt-3 pb-3 mb-3 d-flex">
        <div class="info">
          <?php if (!empty($_SESSION['nombre']) && !empty($_SESSION['rol'])): ?>
            <span style="color:#00bfff; font-weight:bold;">
              Hola, <?= htmlspecialchars($_SESSION['nombre']) ?>
              (<?= htmlspecialchars($_SESSION['rol']) ?>)
            </span>
          <?php else: ?>
            <span style="color:#ffc107; font-weight:bold;">Sesión no iniciada</span>
          <?php endif; ?>
        </div>
      </div>

      <!-- ===== Menú lateral ===== -->
      <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column"
            data-widget="treeview"
            data-accordion="false"
            role="menu">

          <!-- Dashboard -->
          <li class="nav-item">
            <a href="<?= $base_url ?>index.php" class="nav-link">
              <i class="nav-icon fas fa-list"></i><p>Dashboard</p>
            </a>
          </li>

          <!-- Equipos -->
          <?php if ($rol === 'admin' || $rol === 'super_admin' || tieneAcceso("equipos")): ?>
            <li class="nav-item"><a href="<?= $base_url ?>mod_equipos/equipos.php" class="nav-link"><i class="nav-icon fas fa-desktop"></i><p>Equipos</p></a></li>
            <li class="nav-item"><a href="<?= $base_url ?>mod_equipos/equipos_stock.php" class="nav-link"><i class="nav-icon fas fa-desktop"></i><p>Stock Equipos</p></a></li>
            <li class="nav-item"><a href="<?= $base_url ?>mod_equipos/registro.php" class="nav-link"><i class="nav-icon fas fa-plus"></i><p>Registrar</p></a></li>
            <li class="nav-item"><a href="<?= $base_url ?>mod_equipos/bajas.php" class="nav-link"><i class="nav-icon fas fa-times-circle"></i><p>Bajas</p></a></li>
            <li class="nav-item"><a href="<?= $base_url ?>mod_equipos/historial_ciclos.php" class="nav-link"><i class="nav-icon fas fa-history"></i><p>Historial</p></a></li>
            <li class="nav-item"><a href="<?= $base_url ?>mod_auditoria/log_movimientos.php" class="nav-link"><i class="nav-icon fas fa-history"></i><p>Historial de Movimientos</p></a></li>
          <?php endif; ?>

          <!-- Celulares -->
          <?php if ($rol === 'admin' || $rol === 'super_admin' || tieneAcceso("celulares")): ?>
            <li class="nav-item"><a href="<?= $base_url ?>mod_celulares/celulares.php" class="nav-link"><i class="nav-icon fas fa-mobile-alt"></i><p>Celulares</p></a></li>
          <?php endif; ?>

          <!-- Refacciones -->
          <?php if ($rol === 'admin' || $rol === 'super_admin' || tieneAcceso("refacciones")): ?>
            <li class="nav-item"><a href="<?= $base_url ?>mod_refacciones/solicitud_refaccion.php" class="nav-link"><i class="nav-icon fas fa-tools"></i><p>Solicitar Refacción</p></a></li>
            <li class="nav-item"><a href="<?= $base_url ?>mod_refacciones/registrar_entrega.php" class="nav-link"><i class="nav-icon fas fa-truck-loading"></i><p>Registrar Entrega</p></a></li>
            <li class="nav-item"><a href="<?= $base_url ?>mod_refacciones/registrar_instalacion.php" class="nav-link"><i class="nav-icon fas fa-cogs"></i><p>Registrar Instalación</p></a></li>
            <li class="nav-item"><a href="<?= $base_url ?>mod_refacciones/listar_solicitudes.php" class="nav-link"><i class="nav-icon fas fa-list"></i><p>Listar Solicitudes</p></a></li>
            <li class="nav-item"><a href="<?= $base_url ?>mod_refacciones/historial_refacciones.php" class="nav-link"><i class="nav-icon fas fa-history"></i><p>Historial Refacciones</p></a></li>
          <?php endif; ?>

          <!-- Tickets -->
          <?php if ($rol === 'admin' || $rol === 'super_admin' || tieneAcceso("tickets")): ?>
            <li class="nav-item"><a href="<?= $base_url ?>mod_tickets/registrar_ticket.php" class="nav-link"><i class="nav-icon fas fa-ticket-alt"></i><p>Registrar Ticket</p></a></li>
            <li class="nav-item"><a href="<?= $base_url ?>mod_tickets/historial_tickets.php" class="nav-link"><i class="nav-icon fas fa-history"></i><p>Historial Tickets</p></a></li>
          <?php endif; ?>

          <!-- Conectividad -->
          <?php if ($rol === 'admin' || $rol === 'super_admin' || tieneAcceso("conectividad")): ?>
            <li class="nav-item"><a href="<?= $base_url ?>mod_conectividad/conectividad.php" class="nav-link"><i class="nav-icon fas fa-network-wired"></i><p>Conectividad</p></a></li>
          <?php endif; ?>

          <!-- Activo Fijo -->
          <?php if ($rol === 'admin' || $rol === 'super_admin' || tieneAcceso("activos")): ?>
            <li class="nav-item"><a href="<?= $base_url ?>mod_activos/activo_fijo.php" class="nav-link"><i class="nav-icon fas fa-archive"></i><p>Activo Fijo</p></a></li>
          <?php endif; ?>

          <!-- Mantenimiento -->
          <?php if ($rol === 'admin' || $rol === 'super_admin'): ?>
            <li class="nav-item has-treeview">
              <a href="javascript:void(0)" class="nav-link">
                <i class="nav-icon fas fa-wrench"></i>
                <p>Mantenimiento <i class="right fas fa-angle-left"></i></p>
              </a>
              <ul class="nav nav-treeview">
                <li class="nav-item">
                  <a href="<?= $base_url ?>mod_mantenimiento/visitas.php" class="nav-link">
                    <i class="nav-icon fas fa-calendar-check"></i><p>Visitas</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="<?= $base_url ?>mod_mantenimiento/agendar.php" class="nav-link">
                    <i class="nav-icon fas fa-calendar-plus"></i><p>Agendar Visita</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="<?= $base_url ?>mod_mantenimiento/tareas_catalogo.php" class="nav-link">
                    <i class="nav-icon fas fa-tasks"></i><p>Catálogo de Tareas</p>
                  </a>
                </li>
              </ul>
            </li>
          <?php endif; ?>

          <!-- Administración -->
          <?php if ($rol === 'admin' || $rol === 'super_admin'): ?>
            <li class="nav-item"><a href="<?= $base_url ?>mod_admin/credenciales.php" class="nav-link"><i class="nav-icon fas fa-key"></i><p>Credenciales</p></a></li>
            <li class="nav-item"><a href="<?= $base_url ?>listar_cartas.php" class="nav-link"><i class="nav-icon fas fa-users"></i><p>Listar Usuarios</p></a></li>
            <li class="nav-item"><a href="<?= $base_url ?>mod_admin/cargar_empleados.php" class="nav-link"><i class="nav-icon fas fa-users"></i><p>Importar Empleados</p></a></li>
            <li class="nav-item"><a href="<?= $base_url ?>mod_admin/solicitudes.php" class="nav-link"><i class="nav-icon fas fa-user-lock"></i><p>Solicitudes de Contraseña</p></a></li>
            <li class="nav-item"><a href="<?= $base_url ?>core/usuarios.php" class="nav-link"><i class="nav-icon fas fa-user-cog"></i><p>Gestión de Usuarios</p></a></li>
          <?php endif; ?>

          <!-- Cerrar sesión -->
          <li class="nav-item mt-3">
            <a class="nav-link text-danger font-weight-bold" href="<?= $base_url ?>logout.php">
              <i class="fas fa-sign-out-alt"></i> Cerrar sesión
            </a>
          </li>

        </ul>
      </nav>
    </div>
  </aside>

  <!-- Contenido principal: cada página abre su <section class="content"> -->
  <div class="content-wrapper">