<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<p class="ayuda">
  Lo que ya está aprobado y usan Quirqui y Kuntur. Si algo quedó viejo, <strong>retiralo</strong>; si el dato cambió,
  <strong>reemplazalo</strong> por la versión nueva. No se borra nada: queda guardado quién lo cambió y por qué, y lo podés restaurar.
</p>

<form id="k-buscar" class="k-filtros">
  <input id="k-q" type="search" class="form-control" maxlength="300" placeholder="Buscá con tus palabras. Ej.: cada cuánto se inspecciona el manto" aria-label="Buscar">
  <select id="k-industria" class="form-control" aria-label="Industria"><option value="">Todas las industrias</option></select>
  <select id="k-tipo" class="form-control" aria-label="De dónde salió">
    <option value="">Entrevistas, documentos y clientes</option>
    <option value="entrevistas">Solo entrevistas</option>
    <option value="documentos">Solo documentos</option>
    <option value="clientes">Solo aprendido en los clientes</option>
    <option value="ayudas">Manuales y casos de uso del sistema (solo para mirar)</option>
  </select>
  <select id="k-estado" class="form-control" aria-label="Estado">
    <option value="vigente">En uso</option>
    <option value="retirado">Retirado</option>
    <option value="todos">Todo</option>
  </select>
  <button class="btn btn-primary"><i class="fa fa-search"></i> Buscar</button>
</form>

<div id="k-lista"><div class="cargando">Buscando…</div></div>
<button id="k-mas" type="button" class="btn btn-default" style="display:none">Ver más</button>

<script>
$(function () {
  var C = window.Consola, desde = 0, pedido = 0;
  var ICONOS = { experto: 'fa-comments', operativo: 'fa-industry' };
  var HIZO = { retirado: 'Lo retiró', reemplazado: 'Lo reemplazó', restaurado: 'Lo restauró' };
  $.each(C.INDUSTRIAS, function (k, v) { $('#k-industria').append($('<option>').val(k).text(v)); });

  function historia(x) {
    if (!x.historial.length) { return ''; }
    var h = '<ul class="k-historia">';
    $.each(x.historial, function (_, p) {
      h += '<li>' + C.esc(HIZO[p.accion] || p.accion) + ' ' + C.esc(p.por) + ' · ' + C.fecha(p.fecha)
        + (p.motivo ? ' · «' + C.esc(p.motivo) + '»' : '') + '</li>';
    });
    return h + '</ul>';
  }

  function ficha(x) {
    var doc = x.clase === 'documento';
    var h = '<div class="item k-item' + (x.vigente ? '' : ' k-retirado') + '" data-id="' + x.id + '">'
      + '<div class="meta"><span class="k-estado">' + (x.vigente ? 'En uso' : (x.reemplazado_por ? 'Reemplazado' : 'Retirado')) + '</span> '
      + '<i class="fa ' + (ICONOS[x.tipo] || 'fa-file-text-o') + '"></i> ' + C.esc(x.fuente)
      + ' · ' + C.esc(C.INDUSTRIAS[x.vertical] || x.vertical) + (x.tema ? ' · tema: ' + C.esc(x.tema) : '')
      + (doc ? ' · ' + x.partes + (Number(x.partes) === 1 ? ' parte' : ' partes') : '')
      + (x.aprobo ? ' · aprobó: ' + C.esc(x.aprobo) : '') + ' · ' + C.fecha(x.fec_alta) + '</div>'
      + '<div class="k-texto' + (doc ? ' k-doc' : '') + '">' + C.esc(x.contenido) + '</div>' + historia(x);
    if (!x.editable) { return h + '<p class="por-que">🔒 No se edita acá. Sale de los manuales y casos de uso del sistema, y se actualiza solo cuando cambian.</p></div>'; }
    if (!x.vigente) {
      return h + '<button type="button" class="btn btn-sm btn-default k-restaurar">↩️ Restaurar</button>'
        + (x.reemplazado_por ? ' <span class="por-que">La versión que la reemplazó deja de usarse.</span>' : '') + ' <span class="estado"></span></div>';
    }
    h += '<div class="k-botones"><button type="button" class="btn btn-sm btn-default k-abrir" data-cual="retirar">🗑️ Retirar' + (doc ? ' el documento entero' : '') + '</button> '
      + (doc ? '<span class="por-que">¿Hay versión nueva? Subila en Documentos, aprobala y retirá esta.</span>'
             : '<button type="button" class="btn btn-sm btn-default k-abrir" data-cual="reemplazar">✏️ Reemplazar</button>') + '</div>'
      + '<div class="k-panel" data-panel="retirar" style="display:none"><label>¿Por qué lo retirás?'
      + '<input class="form-control input-sm k-motivo" maxlength="500" placeholder="Ej.: el fabricante cambió la recomendación"></label>'
      + '<button type="button" class="btn btn-sm btn-danger k-hacer" data-accion="retirar">Retirar' + (doc ? ' las ' + x.partes + ' partes' : '') + '</button> '
      + '<button type="button" class="btn btn-sm btn-link k-cancelar">Cancelar</button></div>';
    if (!doc) {
      h += '<div class="k-panel" data-panel="reemplazar" style="display:none"><label>Escribí la versión nueva'
        + '<textarea class="form-control k-nuevo" rows="3" maxlength="4000">' + C.esc(x.contenido) + '</textarea></label>'
        + '<label>¿Qué cambió? (opcional)<input class="form-control input-sm k-motivo" maxlength="500"></label>'
        + '<button type="button" class="btn btn-sm btn-success k-hacer" data-accion="reemplazar">Reemplazar</button> '
        + '<button type="button" class="btn btn-sm btn-link k-cancelar">Cancelar</button></div>';
    }
    return h + '<span class="estado"></span></div>';
  }

  function cargar(mas) {
    var yo = ++pedido, q = { estado: $('#k-estado').val() };
    if (!mas) { desde = 0; $('#k-lista').html('<div class="cargando">Buscando…</div>'); }
    if (desde) { q.desde = desde; }
    if ($.trim($('#k-q').val())) { q.q = $.trim($('#k-q').val()); }
    if ($('#k-industria').val()) { q.vertical = $('#k-industria').val(); }
    if ($('#k-tipo').val()) { q.tipo = $('#k-tipo').val(); }
    $('#k-mas').hide();
    C.motor('conocimiento', { query: q }).then(function (r) {
      if (yo !== pedido) { return; }
      var h = $.map(r.conocimiento, ficha).join('');
      desde += r.conocimiento.length;
      if (mas) { $('#k-lista').append(h); }
      else { $('#k-lista').html(h || '<p class="vacio">' + (q.q ? 'No encontré nada parecido. Probá con otras palabras o mirá en «Todo».' : 'No hay nada acá.') + '</p>'); }
      $('#k-mas').toggle(r.hay_mas);
    }, function (m) { if (yo === pedido) { $('#k-lista .cargando').remove(); C.aviso(m); } });
  }

  function hacer($i, accion, cuerpo) {
    cuerpo.id = $i.data('id');
    $i.find('button').prop('disabled', true);
    $i.find('.estado').text('Guardando…');
    C.motor('saber_' + accion, { cuerpo: cuerpo }).then(function (r) {
      var t = { retirar: 'Listo: los agentes ya no lo usan. Está en «Retirado» por si lo querés restaurar.',
                reemplazar: 'Listo: los agentes usan la versión nueva. La anterior quedó en «Retirado».',
                restaurar: 'Listo: los agentes lo vuelven a usar.' + (r.retirado ? ' La versión que lo había reemplazado salió.' : '') };
      C.aviso(t[accion], 'success');
      cargar(false);
    }, function (m) { $i.find('button').prop('disabled', false); $i.find('.estado').text(''); C.aviso(m); });
  }

  $('#k-buscar').on('submit', function (e) { e.preventDefault(); cargar(false); });
  $('#k-industria, #k-tipo, #k-estado').on('change', function () { cargar(false); });
  $('#k-mas').on('click', function () { cargar(true); });
  $('#k-lista').on('click', '.k-abrir', function () {
    var $i = $(this).closest('.item');
    $i.find('.k-panel').hide().filter('[data-panel="' + $(this).data('cual') + '"]').show().find('input, textarea').first().focus();
  }).on('click', '.k-cancelar', function () {
    $(this).closest('.k-panel').hide();
  }).on('click', '.k-hacer', function () {
    var $i = $(this).closest('.item'), $p = $(this).closest('.k-panel'), accion = $(this).data('accion');
    var motivo = $.trim($p.find('.k-motivo').val());
    if (accion === 'retirar' && motivo.length < 3) {
      $i.find('.estado').text('Contá por qué lo retirás.'); $p.find('.k-motivo').focus(); return;
    }
    hacer($i, accion, accion === 'retirar' ? { motivo: motivo } : { texto: $.trim($p.find('.k-nuevo').val()), motivo: motivo || null });
  }).on('click', '.k-restaurar', function () { hacer($(this).closest('.item'), 'restaurar', {}); });

  cargar(false);
});
</script>
