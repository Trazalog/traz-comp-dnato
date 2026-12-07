<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="container" style="margin-top: 60px; max-width: 640px;">
  <div class="panel panel-warning">
    <div class="panel-heading"><strong><i class="fa fa-lock"></i> Consola de Trazalog</strong></div>
    <div class="panel-body">
      <p><?php echo html_escape($mensaje); ?></p>
      <p><a class="btn btn-default" href="<?php echo base_url() . 'main/logout'; ?>">Salir y volver a entrar</a></p>
    </div>
  </div>
</div>
</body>
</html>
