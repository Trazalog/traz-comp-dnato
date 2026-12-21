<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
</div>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
<script>
  window.CONSOLA = {
    base: <?php echo json_encode(base_url() . 'consola/motor/'); ?>,
    csrf: <?php echo json_encode($csrf); ?>,
    rol: <?php echo json_encode($rol); ?>
  };
</script>
<script src="<?php echo base_url() . 'public/js/consola.js?v=' . @filemtime(FCPATH . 'public/js/consola.js'); ?>"></script>
<?php if (isset($script_pantalla)) { echo $script_pantalla; } ?>
</body>
</html>
