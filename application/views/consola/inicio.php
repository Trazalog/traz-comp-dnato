<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<p class="ayuda">
  Acá se arma el conocimiento que Trazalog les vende a sus clientes. Lo que cargues
  <strong>no llega a ningún cliente hasta que un curador lo aprueba</strong>.
</p>
<?php
$explica = array(
  'entrevistas' => array('fa-comments', 'Faustino te hace preguntas sobre un tema y ordena lo que contás. Después revisás lo que entendió.'),
  'documentos'  => array('fa-file-text-o', 'Subí manuales, procedimientos o planillas (PDF, Word o Excel). Quedan esperando al curador.'),
  'temas'       => array('fa-list-ol', 'Los temas que Faustino pregunta y en qué orden. Podés sumar, cambiar, archivar o mover temas.'),
  'validacion'  => array('fa-users', 'Opcional, si hay más de un experto. Opiná sobre lo que contaron otros: si coincide, si no, o si depende.'),
  'curaduria'   => array('fa-check-square-o', 'Todo lo que espera aprobación: entrevistas, documentos y lo que aprendieron Quirqui y Kuntur en los clientes.'),
  'conocimiento' => array('fa-book', 'Lo que ya saben los agentes. Buscá una frase o un documento para retirar lo viejo o cambiarlo por la versión nueva.'),
  'feedback'    => array('fa-thumbs-o-down', 'Las respuestas de los agentes que a los usuarios de los clientes no les sirvieron.'),
  'entrevista_inicial' => array('fa-question-circle', 'Las preguntas que Kuntur le hace al administrador de cada empresa la primera vez. Vale para todas las empresas.'),
);
?>
<div class="row">
  <?php foreach ($menu as $nombre => $texto) { ?>
    <div class="col-sm-6 col-md-4">
      <a class="tarjeta" href="<?php echo base_url() . 'consola/' . $nombre; ?>">
        <h4><i class="fa <?php echo $explica[$nombre][0]; ?>"></i> <?php echo html_escape($texto); ?></h4>
        <p><?php echo html_escape($explica[$nombre][1]); ?></p>
      </a>
    </div>
  <?php } ?>
</div>
