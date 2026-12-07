<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<p class="ayuda">
  Las respuestas de los agentes que a los usuarios de los clientes <strong>no les sirvieron</strong> (pulgar abajo),
  de todas las empresas. Sirve para ver qué conocimiento falta o qué hay que corregir. Acá solo se mira: no se cambia nada.
</p>
<div id="fb" class="cargando">Buscando…</div>

<script>
$(function () {
  var C = window.Consola;
  var MOTIVOS = { respuesta_incorrecta: 'Estaba mal', incompleta: 'Incompleta', no_entendio: 'No entendió la pregunta',
                  datos_desactualizados: 'Datos viejos', lenta: 'Tardó mucho', sin_motivo: 'Sin motivo', otro: 'Otro' };

  C.motor('feedback', { query: { limite: 100 } }).then(function (r) {
    if (!r.detalle.length) { $('#fb').removeClass('cargando').html('<p class="vacio">No hay respuestas marcadas como inútiles.</p>'); return; }
    var h = '<div class="row"><div class="col-sm-6"><h4>Por motivo</h4><table class="table table-condensed">';
    $.each(r.resumen, function (_, x) { h += '<tr><td>' + C.esc(MOTIVOS[x.motivo] || x.motivo) + '</td><td class="text-right">' + C.esc(x.cantidad) + '</td></tr>'; });
    h += '</table></div><div class="col-sm-6"><h4>Por empresa</h4><table class="table table-condensed">';
    $.each(r.por_empresa, function (_, x) { h += '<tr><td>Empresa ' + C.esc(x.empr_id) + '</td><td class="text-right">' + C.esc(x.cantidad) + '</td></tr>'; });
    h += '</table></div></div><h4>Las últimas</h4>';
    $.each(r.detalle, function (_, x) {
      h += '<div class="item"><div class="meta">' + C.fecha(x.fec_alta) + ' · empresa ' + C.esc(x.empr_id) + ' · '
        + C.esc(MOTIVOS[x.motivo] || x.motivo || 'Sin motivo') + (x.error ? ' · <span class="text-danger">con error</span>' : '') + '</div>'
        + '<p><strong>Preguntó:</strong> ' + C.esc(x.pregunta) + '</p>'
        + '<p><strong>El agente respondió:</strong> ' + C.esc(String(x.respuesta || '').replace(/\*\*/g, '')) + '</p>'
        + (x.comentario ? '<p><strong>Comentario del usuario:</strong> ' + C.esc(x.comentario) + '</p>' : '')
        + '</div>';
    });
    $('#fb').removeClass('cargando').html(h);
  }, function (m) { $('#fb').removeClass('cargando').text(''); C.aviso(m); });
});
</script>
