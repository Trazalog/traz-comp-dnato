<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<link rel="stylesheet" href="<?php echo base_url() . 'public/css/consola.css?v=' . @filemtime(FCPATH . 'public/css/consola.css'); ?>">
<nav class="navbar navbar-inverse consola-barra">
  <div class="container">
    <div class="navbar-header">
      <button type="button" class="navbar-toggle collapsed" data-toggle="collapse" data-target="#consola-menu" aria-expanded="false">
        <span class="sr-only">Menú</span><span class="icon-bar"></span><span class="icon-bar"></span><span class="icon-bar"></span>
      </button>
      <a class="navbar-brand" href="<?php echo base_url() . 'consola'; ?>"><i class="fa fa-graduation-cap"></i> Consola de Trazalog</a>
    </div>
    <div class="collapse navbar-collapse" id="consola-menu">
      <ul class="nav navbar-nav">
        <?php foreach ($menu as $pantalla => $texto) { ?>
          <li class="<?php echo $actual === $pantalla ? 'active' : ''; ?>">
            <a href="<?php echo base_url() . 'consola/' . $pantalla; ?>"><?php echo html_escape($texto); ?></a>
          </li>
        <?php } ?>
      </ul>
      <ul class="nav navbar-nav navbar-right">
        <li><a href="#" class="consola-letra" data-paso="-1" title="Letra más chica">A−</a></li>
        <li><a href="#" class="consola-letra" data-paso="1" title="Letra más grande">A+</a></li>
        <li><a><i class="fa fa-user"></i> <?php echo html_escape($nombre); ?>
          · <?php echo $rol === 'curador' ? 'Curador Trazalog' : 'Experto Trazalog'; ?></a></li>
        <li><a href="<?php echo base_url() . 'main/logout'; ?>">Salir</a></li>
      </ul>
    </div>
  </div>
</nav>
<div class="container consola">
  <h2 class="consola-titulo"><?php echo html_escape($titulo); ?></h2>
  <div id="consola-aviso" class="alert" style="display:none" role="alert"></div>
