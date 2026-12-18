<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<p class="ayuda">
  <strong>Es opcional</strong>: una segunda opinión ayuda al curador, pero no hace falta para aprobar.
  Esto lo contaron <strong>otros</strong> expertos en sus entrevistas. Decí si coincide con lo que vos sabés.
  Si depende de algo (el equipo, la altura, el clima…), elegí «Depende» y contá de qué.
  Lo tuyo no aparece acá: nadie opina sobre lo propio.
</p>
<div id="lista" class="cargando">Buscando…</div>

<script>
$(function () {
  var C = window.Consola;
  var OPCIONES = [['coincide', 'Coincido', 'btn-success'], ['matiza', 'Depende', 'btn-warning'],
                  ['discrepa', 'No coincido', 'btn-danger'], ['no_opina', 'No sé de esto', 'btn-default']];

  function cargar() {
    C.motor('validacion').then(function (r) {
      if (!r.hechos.length) { $('#lista').removeClass('cargando').html('<p class="vacio">No hay nada de otros expertos esperando tu opinión. Si sos el único experto, esta pantalla no te hace falta.</p>'); return; }
      var h = '';
      $.each(r.hechos, function (_, x) {
        h += '<div class="item" data-id="' + x.hecho_id + '"><div class="meta">Contó ' + C.esc(x.autor)
          + (x.tema ? ' · tema: ' + C.esc(x.tema) : '') + (x.tipo_equipo ? ' · ' + C.esc(x.tipo_equipo) : '') + '</div>'
          + '<p>' + C.esc(x.contenido) + '</p>'
          + '<textarea class="form-control comentario" rows="2" maxlength="2000" placeholder="Comentario (opcional; si elegís «Depende» o «No coincido», contá por qué)"></textarea>'
          + '<div style="margin-top:6px">';
        $.each(OPCIONES, function (_, o) {
          h += '<button class="btn btn-sm ' + o[2] + ' opinar" data-v="' + o[0] + '">' + o[1] + '</button> ';
        });
        h += '<span class="estado"></span></div></div>';
      });
      $('#lista').removeClass('cargando').html(h);
    }, function (m) { $('#lista').removeClass('cargando').text(''); C.aviso(m); });
  }

  $('#lista').on('click', '.opinar', function () {
    var $i = $(this).closest('.item');
    var cuerpo = { hecho_id: $i.data('id'), veredicto: $(this).data('v'), comentario: $.trim($i.find('.comentario').val()) || null };
    $i.find('button').prop('disabled', true);
    C.motor('opinar', { cuerpo: cuerpo }).then(function () {
      $i.find('.estado').text('✔ Gracias');
      /* Al opinar sobre la última, el mismo cartel que al entrar sin nada (prueba en navegador 2026-12-04, F29). */
      $i.fadeOut(1200, function () {
        $i.remove();
        if (!$('#lista .item').length) { $('#lista').html('<p class="vacio">No hay nada de otros expertos esperando tu opinión. Si sos el único experto, esta pantalla no te hace falta.</p>'); }
      });
    }, function (m) { $i.find('button').prop('disabled', false); C.aviso(m); });
  });

  cargar();
});
</script>
