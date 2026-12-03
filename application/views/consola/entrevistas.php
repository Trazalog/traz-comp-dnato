<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<p class="ayuda">
  Elegí un tema y contale a Faustino lo que sabés, como se lo contarías a alguien que entra a trabajar.
  Cuando termines, Faustino ordena lo que contaste en frases cortas y vos revisás que esté bien.
</p>

<div id="paso-agenda">
  <div id="abiertas-caja" style="display:none; margin-bottom: 18px;">
    <h4>Entrevistas sin terminar</h4>
    <p class="ayuda">Las que dejaste por la mitad. «Retomar» te lleva al punto donde quedaste.</p>
    <div id="abiertas"></div>
  </div>
  <h4>Temas para contar</h4>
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
    <textarea id="ch-respuesta" class="form-control" rows="4" placeholder="Escribí tu respuesta… (Ctrl + Enter para enviar)"></textarea>
    <div style="margin-top: 8px;">
      <button id="ch-enviar" class="btn btn-primary">Enviar</button>
      <button id="ch-ordenar" class="btn btn-default">Terminé: ordená lo que conté</button>
      <button id="ch-despues" class="btn btn-link">Seguir más tarde</button>
      <span id="ch-estado" class="cargando"></span>
    </div>
  </div>
</div>

<div id="paso-revision" style="display:none">
  <h4>¿Entendí bien?</h4>
  <p class="ayuda">Corregí lo que haga falta. «Está bien» lo manda a la validación cruzada y a la curaduría; «No va» lo descarta.</p>
  <div id="hechos"></div>
  <button id="rv-cerrar" class="btn btn-success">Cerrar la entrevista</button>
  <button id="rv-despues" class="btn btn-link">Seguir más tarde</button>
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

  var ETAPA = {
    charla: 'Charla por la mitad',
    ordenar: 'Falta ordenar lo que contaste',
    revision: 'Falta revisar lo que entendió Faustino'
  };

  function cargarAbiertas() {
    C.motor('abiertas').then(function (r) {
      if (!r.entrevistas.length) { $('#abiertas-caja').hide(); $('#abiertas').empty(); return; }
      var h = '<table class="table table-hover"><thead><tr><th>Tema</th><th>Empezada</th><th>Respuestas</th><th>Dónde quedó</th><th></th></tr></thead><tbody>';
      $.each(r.entrevistas, function (_, e) {
        h += '<tr><td><strong>' + C.esc(e.tema || 'Sin tema') + '</strong></td>'
          + '<td>' + C.fecha(e.fec_inicio) + '</td>'
          + '<td>' + C.esc(String(e.respuestas)) + '</td>'
          + '<td>' + C.esc(ETAPA[e.etapa] || e.etapa)
          + (e.etapa === 'revision' && e.por_revisar ? ' (' + C.esc(String(e.por_revisar)) + ' sin revisar)' : '') + '</td>'
          + '<td><button class="btn btn-sm btn-primary retomar" data-sesion="' + C.esc(e.sesion_id) + '">Retomar</button></td></tr>';
      });
      $('#abiertas').html(h + '</tbody></table>');
      $('#abiertas-caja').show();
    }, function (m) { C.aviso(m); });
  }

  function volverALaAgenda() {
    $('#paso-charla, #paso-revision').hide();
    $('#chat, #hechos').empty();
    sesion = null;
    $('#paso-agenda').show();
    cargarAbiertas(); cargarAgenda();
  }

  function mostrarHechos(hechos) {
    if (!hechos.length) { $('#hechos').html('<p class="vacio">No encontré nada para guardar en esta charla.</p>'); return; }
    var h = '';
    $.each(hechos, function (_, x) {
      var pendiente = !x.estado_validacion || x.estado_validacion === 'borrador';
      var listo = x.estado_validacion === 'rechazado' ? '✖ Descartado' : '✔ Guardado';
      h += '<div class="item" data-id="' + x.hecho_id + '"><textarea class="form-control" rows="3"' + (pendiente ? '' : ' disabled') + '>' + C.esc(x.contenido) + '</textarea>'
        + '<div style="margin-top:6px">'
        + (pendiente ? '<button class="btn btn-sm btn-success ok">Está bien</button> <button class="btn btn-sm btn-default no">No va</button> ' : '')
        + '<span class="estado">' + (pendiente ? '' : listo) + '</span></div></div>';
    });
    $('#hechos').html(h);
  }

  $('#abiertas').on('click', '.retomar', function () {
    var $b = $(this).prop('disabled', true).text('Abriendo…');
    C.motor('retomar', { query: { sesion_id: $(this).data('sesion') } }).then(function (r) {
      sesion = r.sesion_id;
      $('#paso-agenda').hide();
      $('#chat').empty();
      $('#ch-tema').text('Tema: ' + (r.tema || 'Sin tema'));
      $.each(r.charla, function (_, m) { msj(m.rol, m.texto); });
      if (r.etapa === 'revision') {
        $('#paso-revision').show(); window.scrollTo(0, 0);
        mostrarHechos(r.hechos);
      } else {
        $('#paso-charla').show(); window.scrollTo(0, 0);
        if (r.etapa === 'ordenar') { ordenar(); } else { $('#ch-respuesta').focus(); }
      }
    }, function (m) { $b.prop('disabled', false).text('Retomar'); C.aviso(m); });
  });

  $('#ch-despues, #rv-despues').on('click', function () {
    C.aviso('Quedó guardada: la encontrás en «Entrevistas sin terminar».', 'success');
    volverALaAgenda();
  });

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
      $('#paso-agenda').hide(); $('#paso-charla').show(); window.scrollTo(0, 0);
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

  /* Ctrl + Enter envía, como en la pantalla vieja de Tools (prueba en navegador 2026-12-03). */
  $('#ch-respuesta').on('keydown', function (e) {
    if (e.key === 'Enter' && (e.ctrlKey || e.metaKey) && !$('#ch-enviar').prop('disabled')) { e.preventDefault(); $('#ch-enviar').click(); }
  });

  function ordenar() {
    ocupado(true, 'Faustino está ordenando lo que contaste…');
    C.motor('estructurar', { query: { sesion_id: sesion } }).then(function (r) {
      ocupado(false);
      $('#paso-charla').hide(); $('#paso-revision').show(); window.scrollTo(0, 0);
      mostrarHechos(r.hechos);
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
      $b.prop('disabled', false);
      volverALaAgenda();
    }, function (m) { $b.prop('disabled', false); C.aviso(m); });
  });

  C.yo().then(function (y) {
    $('#ag-industria').append(C.opciones(y.industrias, C.INDUSTRIAS));
  });
  $('#ag-industria').on('change', cargarAgenda);
  cargarAbiertas();
  cargarAgenda();
});
</script>
