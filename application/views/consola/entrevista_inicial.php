<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<p class="ayuda">
  Son las preguntas que Kuntur le hace al <strong>administrador de cada empresa</strong> la primera vez que entra,
  para arrancar sabiendo cómo trabaja. Valen para <strong>todas las empresas</strong>.
  Un cambio se usa en las entrevistas que empiezan después: las que ya están en curso siguen con las preguntas con que arrancaron.
</p>
<ul class="ayuda">
  <li><strong>Del sistema</strong> (🔒): el sistema las usa para elegir el rubro y las primeras metas. Les podés cambiar el texto, el «para qué sirve» y el orden, pero no las opciones, y no se pueden apagar.</li>
  <li><strong>Las demás</strong>: Kuntur y Quirqui reciben la respuesta y la tienen en cuenta al recomendar y al armar planes.</li>
  <li>Lo que contesten en «¿Hay algo más…?» queda además como algo aprendido de esa empresa.</li>
</ul>

<div class="panel panel-default">
  <div class="panel-heading"><strong id="fp-titulo">Pregunta nueva</strong></div>
  <div class="panel-body">
    <form id="form-pregunta" class="form-horizontal">
      <input type="hidden" id="fp-clave">
      <div class="form-group">
        <label class="col-sm-2 control-label" for="fp-texto">Pregunta</label>
        <div class="col-sm-10"><input id="fp-texto" class="form-control" maxlength="300" required placeholder="Ej.: ¿Trabajan con permisos de trabajo firmados por la operadora?"></div>
      </div>
      <div class="form-group">
        <label class="col-sm-2 control-label" for="fp-para">Para qué sirve</label>
        <div class="col-sm-10"><input id="fp-para" class="form-control" maxlength="400" placeholder="Se le muestra al administrador debajo de la pregunta. Ej.: Con esto, en los planes incluyo pedir el permiso."></div>
      </div>
      <div class="form-group fp-libre">
        <label class="col-sm-2 control-label" for="fp-tipo">Cómo se contesta</label>
        <div class="col-sm-4">
          <select id="fp-tipo" class="form-control">
            <option value="una">Elige una opción</option>
            <option value="varias">Elige varias opciones</option>
            <option value="texto">Escribe un texto</option>
          </select>
        </div>
        <div class="col-sm-6 checkbox"><label><input type="checkbox" id="fp-obligatoria"> Hay que contestarla sí o sí</label></div>
      </div>
      <div class="form-group fp-libre fp-con-opciones">
        <label class="col-sm-2 control-label" for="fp-opciones">Opciones</label>
        <div class="col-sm-10"><textarea id="fp-opciones" class="form-control" rows="4" placeholder="Una por línea (de 2 a 10)"></textarea></div>
      </div>
      <div class="form-group fp-libre">
        <label class="col-sm-2 control-label" for="fp-texto-libre">Campo de texto</label>
        <div class="col-sm-10"><input id="fp-texto-libre" class="form-control" maxlength="80" placeholder="Opcional: lo que dice el campo para escribir. Ej.: ¿Qué día? (opcional)"></div>
      </div>
      <div class="form-group fp-sistema" style="display:none">
        <div class="col-sm-offset-2 col-sm-10 text-muted">🔒 Es del sistema: las opciones y cómo se contesta no se cambian desde acá.</div>
      </div>
      <div class="form-group">
        <div class="col-sm-offset-2 col-sm-10">
          <button type="submit" class="btn btn-primary" id="fp-guardar">Agregar pregunta</button>
          <button type="button" class="btn btn-default" id="fp-cancelar" style="display:none">Cancelar</button>
        </div>
      </div>
    </form>
  </div>
</div>

<div id="preguntas" class="cargando">Buscando…</div>

<script>
$(function () {
  var C = window.Consola, filas = [];
  var TIPOS = { una: 'Elige una', varias: 'Elige varias', texto: 'Escribe un texto' };

  function respuestaDe(p) {
    var h = '<span class="text-muted">' + C.esc(TIPOS[p.tipo] || p.tipo) + (p.obligatoria ? ' · obligatoria' : ' · opcional') + '</span>';
    if ((p.opciones || []).length) {
      h += '<div class="por-que">' + $.map(p.opciones, function (o) { return C.esc(o.etiqueta); }).join(' · ') + '</div>';
    }
    if (p.texto_libre) { h += '<div class="por-que">✎ ' + C.esc(p.texto_libre) + '</div>'; }
    return h;
  }

  function cargar() {
    C.motor('preguntas').then(function (r) {
      filas = r.preguntas;
      var activas = $.grep(filas, function (p) { return p.activa; });
      var h = '<table class="table table-hover"><thead><tr><th>#</th><th>Pregunta</th><th>Cómo se contesta</th><th>Última edición</th><th></th></tr></thead><tbody>';
      $.each(filas, function (i, p) {
        var n = $.inArray(p, activas);
        h += '<tr' + (p.activa ? '' : ' class="text-muted"') + '><td>' + (p.activa ? n + 1 : '—') + '</td>'
          + '<td>' + (p.del_sistema ? '🔒 ' : '') + '<strong>' + C.esc(p.texto) + '</strong>'
          + (p.solo_con_operadora ? ' <span class="label label-default">solo si trabaja para una operadora</span>' : '')
          + (p.activa ? '' : ' <span class="label label-default">apagada</span>')
          + '<div class="por-que">' + C.esc(p.para_que || '') + '</div></td>'
          + '<td>' + respuestaDe(p) + '</td>'
          + '<td class="por-que">' + C.esc(p.editado_por === 'sistema' ? 'Por defecto' : (p.editado_por || '')) + '<br>' + C.esc(p.fec_mod || '') + '</td>'
          + '<td style="white-space:nowrap">';
        if (p.activa) {
          h += '<button class="btn btn-xs btn-default subir" data-i="' + i + '" title="Más arriba"' + (n === 0 ? ' disabled' : '') + '>↑</button> '
            + '<button class="btn btn-xs btn-default bajar" data-i="' + i + '" title="Más abajo"' + (n === activas.length - 1 ? ' disabled' : '') + '>↓</button> ';
        }
        h += '<button class="btn btn-xs btn-default editar" data-i="' + i + '">Editar</button> ';
        if (!p.del_sistema) {
          h += '<button class="btn btn-xs btn-default prender" data-i="' + i + '">' + (p.activa ? 'Apagar' : 'Volver a preguntarla') + '</button>';
        }
        h += '</td></tr>';
      });
      $('#preguntas').removeClass('cargando').html(h + '</tbody></table>');
    }, function (m) { $('#preguntas').removeClass('cargando').text(''); C.aviso(m); });
  }

  /* Subir o bajar: queda entre el vecino y el que sigue (las apagadas no cuentan). */
  function mover(i, dir) {
    var activas = $.grep(filas, function (p) { return p.activa; });
    var n = $.inArray(filas[i], activas), vecino = activas[n + dir], masAlla = activas[n + 2 * dir];
    var orden = masAlla ? (vecino.orden + masAlla.orden) / 2 : vecino.orden + dir * 10;
    C.motor('pregunta_orden', { id: filas[i].clave, cuerpo: { orden: orden } }).then(function () {
      C.aviso('Pregunta movida.', 'success'); cargar();
    }, C.aviso);
  }
  $('#preguntas').on('click', '.subir', function () { mover($(this).data('i'), -1); });
  $('#preguntas').on('click', '.bajar', function () { mover($(this).data('i'), +1); });
  $('#preguntas').on('click', '.prender', function () {
    var p = filas[$(this).data('i')];
    C.motor('pregunta_activa', { id: p.clave, cuerpo: { activa: !p.activa } }).then(function () {
      C.aviso(p.activa ? 'Pregunta apagada: no se hace en las entrevistas que empiecen desde ahora.'
                       : 'La pregunta vuelve a hacerse en las entrevistas nuevas.', 'success');
      cargar(); $('html, body').animate({ scrollTop: 0 }, 200);
    }, C.aviso);
  });

  function formSistema(sistema) {
    $('.fp-libre').toggle(!sistema); $('.fp-sistema').toggle(sistema);
    if (!sistema) { $('.fp-con-opciones').toggle($('#fp-tipo').val() !== 'texto'); }
  }
  $('#fp-tipo').on('change', function () { formSistema(false); });

  $('#preguntas').on('click', '.editar', function () {
    var p = filas[$(this).data('i')];
    $('#fp-clave').val(p.clave); $('#fp-texto').val(p.texto); $('#fp-para').val(p.para_que || '');
    $('#fp-tipo').val(p.tipo); $('#fp-obligatoria').prop('checked', !!p.obligatoria);
    $('#fp-opciones').val($.map(p.opciones || [], function (o) { return o.etiqueta; }).join('\n'));
    $('#fp-texto-libre').val(p.texto_libre || '');
    formSistema(!!p.del_sistema);
    $('#fp-titulo').text('Editar pregunta'); $('#fp-guardar').text('Guardar cambios'); $('#fp-cancelar').show();
    $('html, body').animate({ scrollTop: 0 }, 200);
  });

  function limpiar() {
    $('#form-pregunta')[0].reset(); $('#fp-clave').val(''); formSistema(false);
    $('#fp-titulo').text('Pregunta nueva'); $('#fp-guardar').text('Agregar pregunta'); $('#fp-cancelar').hide();
  }
  $('#fp-cancelar').on('click', limpiar);

  $('#form-pregunta').on('submit', function (e) {
    e.preventDefault();
    var tipo = $('#fp-tipo').val();
    var cuerpo = {
      texto: $.trim($('#fp-texto').val()), para_que: $.trim($('#fp-para').val()), tipo: tipo,
      obligatoria: $('#fp-obligatoria').is(':checked'),
      opciones: tipo === 'texto' ? [] : $.grep($.map($('#fp-opciones').val().split('\n'), $.trim), function (x) { return x !== ''; }),
      texto_libre: $.trim($('#fp-texto-libre').val()) || null
    };
    var clave = $('#fp-clave').val();
    var p = clave ? C.motor('pregunta_editar', { id: clave, cuerpo: cuerpo }) : C.motor('pregunta_alta', { cuerpo: cuerpo });
    p.then(function () {
      C.aviso(clave ? 'Pregunta guardada. Vale para las entrevistas que empiecen desde ahora.'
                    : 'Pregunta agregada al final. Vale para las entrevistas que empiecen desde ahora.', 'success');
      limpiar(); cargar();
    }, C.aviso);
  });

  formSistema(false);
  cargar();
});
</script>
