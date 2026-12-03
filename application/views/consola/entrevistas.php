<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<p class="ayuda">
  Elegí un tema y contale a Faustino lo que sabés, como se lo contarías a alguien que entra a trabajar.
  Cuando termines, Faustino ordena lo que contaste en frases cortas y vos revisás que esté bien.
</p>

<div id="paso-agenda">
  <div class="form-inline" style="margin-bottom: 12px;">
    <label for="ag-industria">Industria</label>
    <select id="ag-industria" class="form-control input-sm"><option value="">Todas</option></select>
  </div>
  <div id="agenda" class="cargando">Buscando temas…</div>
</div>

<div id="paso-charla" style="display:none">
  <h4 id="ch-tema"></h4>
  <div id="chat" class="chat"></div>
  <div style="margin-top: 10px;">
    <textarea id="ch-respuesta" class="form-control" rows="4" placeholder="Escribí tu respuesta…"></textarea>
    <div style="margin-top: 8px;">
      <button id="ch-enviar" class="btn btn-primary">Enviar</button>
      <button id="ch-ordenar" class="btn btn-default">Terminé: ordená lo que conté</button>
      <span id="ch-estado" class="cargando"></span>
    </div>
  </div>
</div>

<div id="paso-revision" style="display:none">
  <h4>¿Entendí bien?</h4>
  <p class="ayuda">Corregí lo que haga falta. «Está bien» lo manda a la validación cruzada y a la curaduría; «No va» lo descarta.</p>
  <div id="hechos"></div>
  <button id="rv-cerrar" class="btn btn-success">Cerrar la entrevista</button>
</div>

<script>
$(function () {
  var C = window.Consola, sesion = null;

  function cargarAgenda() {
    $('#agenda').addClass('cargando').text('Buscando temas…');
    var q = { limite: 30 };
    if ($('#ag-industria').val()) { q.vertical = $('#ag-industria').val(); }
    C.motor('agenda', { query: q }).then(function (r) {
      if (!r.temas.length) { $('#agenda').removeClass('cargando').html('<p class="vacio">No hay temas pendientes.</p>'); return; }
      var h = '<table class="table table-hover"><thead><tr><th>Tema</th><th>De qué se trata</th><th></th></tr></thead><tbody>';
      $.each(r.temas, function (_, t) {
        h += '<tr><td><strong>' + C.esc(t.nombre) + '</strong><div class="por-que">' + C.esc(C.MODULOS[t.modulo] || t.modulo) + '</div></td>'
          + '<td>' + C.esc(t.descripcion || '') + '</td>'
          + '<td><button class="btn btn-sm btn-primary empezar" data-id="' + t.tema_id + '">Empezar</button></td></tr>';
      });
      $('#agenda').removeClass('cargando').html(h + '</tbody></table>');
    }, function (m) { $('#agenda').removeClass('cargando').text(''); C.aviso(m); });
  }

  function msj(rol, texto) {
    $('#chat').append('<div class="msj msj-' + rol + '">' + C.esc(texto) + '</div>');
    $('#chat').scrollTop($('#chat')[0].scrollHeight);
  }

  function ocupado(si, texto) {
    $('#ch-enviar, #ch-ordenar, #ch-respuesta').prop('disabled', si);
    $('#ch-estado').text(si ? (texto || 'Faustino está pensando…') : '');
  }

  $('#agenda').on('click', '.empezar', function () {
    var $b = $(this).prop('disabled', true).text('Abriendo…');
    C.motor('iniciar', { cuerpo: { tema_id: $(this).data('id') } }).then(function (r) {
      sesion = r.sesion_id;
      $('#paso-agenda').hide(); $('#paso-charla').show();
      $('#ch-tema').text('Tema: ' + r.tema);
      msj('agente', r.pregunta);
      $('#ch-respuesta').focus();
    }, function (m) { $b.prop('disabled', false).text('Empezar'); C.aviso(m); });
  });

  $('#ch-enviar').on('click', function () {
    var t = $.trim($('#ch-respuesta').val());
    if (!t) { return; }
    msj('experto', t); $('#ch-respuesta').val(''); ocupado(true);
    C.motor('responder', { cuerpo: { sesion_id: sesion, respuesta: t } }).then(function (r) {
      ocupado(false);
      if (r.cerrar) { msj('sistema', r.mensaje); ordenar(); } else { msj('agente', r.pregunta); }
    }, function (m) { ocupado(false); C.aviso(m); });
  });

  function ordenar() {
    ocupado(true, 'Faustino está ordenando lo que contaste…');
    C.motor('estructurar', { query: { sesion_id: sesion } }).then(function (r) {
      ocupado(false);
      $('#paso-charla').hide(); $('#paso-revision').show();
      if (!r.hechos.length) { $('#hechos').html('<p class="vacio">No encontré nada para guardar en esta charla.</p>'); return; }
      var h = '';
      $.each(r.hechos, function (_, x) {
        h += '<div class="item" data-id="' + x.hecho_id + '"><textarea class="form-control" rows="3">' + C.esc(x.contenido) + '</textarea>'
          + '<div style="margin-top:6px"><button class="btn btn-sm btn-success ok">Está bien</button> '
          + '<button class="btn btn-sm btn-default no">No va</button> <span class="estado"></span></div></div>';
      });
      $('#hechos').html(h);
    }, function (m) { ocupado(false); C.aviso(m); });
  }
  $('#ch-ordenar').on('click', ordenar);

  $('#hechos').on('click', '.ok, .no', function () {
    var $i = $(this).closest('.item'), aprobado = $(this).hasClass('ok');
    var cuerpo = { hecho_id: $i.data('id'), aprobado: aprobado };
    if (aprobado) { cuerpo.contenido = $i.find('textarea').val(); }
    $i.find('button').prop('disabled', true);
    C.motor('validar', { cuerpo: cuerpo }).then(function () {
      $i.find('.estado').text(aprobado ? '✔ Guardado' : '✖ Descartado');
      $i.find('textarea').prop('disabled', true);
    }, function (m) { $i.find('button').prop('disabled', false); C.aviso(m); });
  });

  $('#rv-cerrar').on('click', function () {
    var $b = $(this).prop('disabled', true);
    C.motor('cerrar', { query: { sesion_id: sesion } }).then(function (r) {
      C.aviso('Listo: quedaron ' + r.hechos_validados + ' cosas para la validación cruzada y la curaduría. ¡Gracias!', 'success');
      $('#paso-revision').hide(); $('#hechos').empty(); $b.prop('disabled', false);
      $('#paso-agenda').show(); sesion = null; cargarAgenda();
    }, function (m) { $b.prop('disabled', false); C.aviso(m); });
  });

  C.yo().then(function (y) {
    $('#ag-industria').append(C.opciones(y.industrias, C.INDUSTRIAS));
  });
  $('#ag-industria').on('change', cargarAgenda);
  cargarAgenda();
});
</script>
