<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<p class="ayuda">
  Son los temas que Faustino les pregunta a los expertos, <strong>del primero al último</strong>.
  El sistema propone el orden: sube un tema cuando los agentes no supieron responder preguntas sobre eso
  (se recalcula una vez por día). Si movés un tema con las flechas,
  queda fijo ahí hasta que toques «Liberar».
</p>

<div class="panel panel-default">
  <div class="panel-heading"><strong id="ft-titulo">Tema nuevo</strong></div>
  <div class="panel-body">
    <form id="form-tema" class="form-horizontal">
      <input type="hidden" id="ft-id">
      <div class="form-group">
        <label class="col-sm-2 control-label" for="ft-nombre">Nombre</label>
        <div class="col-sm-10"><input id="ft-nombre" class="form-control" maxlength="200" required placeholder="Ej.: Cambio de liners en molinos SAG"></div>
      </div>
      <div class="form-group">
        <label class="col-sm-2 control-label" for="ft-desc">De qué se trata</label>
        <div class="col-sm-10"><textarea id="ft-desc" class="form-control" rows="2" maxlength="2000"></textarea></div>
      </div>
      <div class="form-group">
        <label class="col-sm-2 control-label" for="ft-industria">Industria</label>
        <div class="col-sm-4"><select id="ft-industria" class="form-control"></select></div>
        <label class="col-sm-2 control-label" for="ft-modulo">Módulo</label>
        <div class="col-sm-4"><select id="ft-modulo" class="form-control"></select></div>
      </div>
      <div class="form-group">
        <label class="col-sm-2 control-label" for="ft-equipo">Tipo de equipo</label>
        <div class="col-sm-4"><input id="ft-equipo" class="form-control" maxlength="100" placeholder="Ej.: chancadora"></div>
        <label class="col-sm-2 control-label" for="ft-situacion">Situación</label>
        <div class="col-sm-4"><input id="ft-situacion" class="form-control" maxlength="100" placeholder="Ej.: falla, preventivo"></div>
      </div>
      <div class="form-group">
        <div class="col-sm-offset-2 col-sm-10">
          <button type="submit" class="btn btn-primary" id="ft-guardar">Agregar tema</button>
          <button type="button" class="btn btn-default" id="ft-cancelar" style="display:none">Cancelar</button>
        </div>
      </div>
    </form>
  </div>
</div>

<div class="form-inline" style="margin-bottom: 10px;">
  <label for="f-industria">Industria</label>
  <select id="f-industria" class="form-control input-sm"><option value="">Todas</option></select>
  <label style="margin-left: 16px;"><input type="checkbox" id="f-archivados"> Ver también los archivados</label>
</div>
<div id="temas" class="cargando">Buscando…</div>

<script>
$(function () {
  var C = window.Consola, filas = [];
  var ESTADOS = { pendiente: 'En la agenda', en_curso: 'En una entrevista', cubierto: 'Ya conversado', descartado: 'Archivado' };

  function cargar() {
    var q = {};
    if ($('#f-industria').val()) { q.vertical = $('#f-industria').val(); }
    if ($('#f-archivados').is(':checked')) { q.incluir_archivados = 'true'; }
    C.motor('temas', { query: q }).then(function (r) {
      filas = r.temas;
      if (!filas.length) { $('#temas').removeClass('cargando').html('<p class="vacio">No hay temas.</p>'); return; }
      var h = '<table class="table table-hover"><thead><tr><th>#</th><th>Tema</th><th>Industria · módulo</th><th>Por qué está acá</th><th>Estado</th><th></th></tr></thead><tbody>';
      $.each(filas, function (i, t) {
        var archivado = t.estado === 'descartado';
        h += '<tr' + (archivado ? ' class="text-muted"' : '') + '><td>' + (i + 1) + '</td>'
          + '<td><strong>' + C.esc(t.nombre) + '</strong><div class="por-que">' + C.esc(t.descripcion || '') + '</div></td>'
          + '<td>' + C.esc(C.INDUSTRIAS[t.vertical] || t.vertical) + ' · ' + C.esc(C.MODULOS[t.modulo] || t.modulo) + '</td>'
          + '<td class="por-que">' + C.esc(t.por_que) + '</td>'
          + '<td>' + C.esc(ESTADOS[t.estado] || t.estado) + '</td><td style="white-space:nowrap">';
        if (!archivado) {
          h += '<button class="btn btn-xs btn-default primero" data-i="' + i + '" title="Pasarlo al primer lugar"' + (i === 0 ? ' disabled' : '') + '>⤒</button> ';
          h += '<button class="btn btn-xs btn-default subir" data-i="' + i + '" title="Más arriba"' + (i === 0 ? ' disabled' : '') + '>↑</button> '
            + '<button class="btn btn-xs btn-default bajar" data-i="' + i + '" title="Más abajo"' + (i === filas.length - 1 ? ' disabled' : '') + '>↓</button> ';
          if (t.prioridad_manual !== null) { h += '<button class="btn btn-xs btn-default liberar" data-i="' + i + '" title="Vuelve al orden que propone el sistema">Liberar</button> '; }
          h += '<button class="btn btn-xs btn-default editar" data-i="' + i + '">Editar</button> '
            + '<button class="btn btn-xs btn-default archivar" data-i="' + i + '">Archivar</button>';
        } else {
          h += '<button class="btn btn-xs btn-default reactivar" data-i="' + i + '">Volver a la agenda</button>';
        }
        h += '</td></tr>';
      });
      $('#temas').removeClass('cargando').html(h + '</tbody></table>');
    }, function (m) { $('#temas').removeClass('cargando').text(''); C.aviso(m); });
  }

  function redondo(x) { return Math.max(0, Math.min(9999, Math.round(x * 100) / 100)); }

  /* Nuevo orden para dejar el tema i justo arriba (dir -1) o abajo (dir +1) del vecino. */
  function nuevoOrden(i, dir) {
    var vecino = filas[i + dir], masAlla = filas[i + 2 * dir];
    var v = vecino.orden, x;
    if (masAlla && masAlla.estado !== 'descartado') { x = (v + masAlla.orden) / 2; } else { x = v - dir; }
    x = redondo(x);
    if (x === v) { x = redondo(v - dir * 0.01); }
    return x;
  }

  /* Cada acción dice lo que hizo: si no, quedaba a la vista el aviso anterior
     («Tema agregado a la agenda.») después de mover o liberar (prueba en navegador 2026-12-04, F52). */
  function fijar(i, valor, texto) {
    var nombre = filas[i].nombre;
    C.motor('tema_orden', { id: filas[i].tema_id, cuerpo: { prioridad_manual: valor } }).then(function () {
      C.aviso('«' + nombre + '»: ' + texto, 'success'); cargar();
      /* ⤒ y Liberar lo mueven lejos: se sube para que se vea el aviso (y, con ⤒, el tema). */
      if (valor === null || i > 0 && valor > filas[0].orden) { $('html, body').animate({ scrollTop: 0 }, 200); }
    }, C.aviso);
  }

  /* ⤒: un punto por encima del primero de la lista (prueba en navegador 2026-12-03:
     subir un tema nuevo del puesto 25 al 1 eran 24 clics). */
  $('#temas').on('click', '.primero', function () { fijar($(this).data('i'), redondo(filas[0].orden + 1), 'lo pasaste al primer lugar y queda fijo ahí.'); });
  $('#temas').on('click', '.subir', function () { var i = $(this).data('i'); fijar(i, nuevoOrden(i, -1), 'subió un lugar y queda fijo ahí.'); });
  $('#temas').on('click', '.bajar', function () { var i = $(this).data('i'); fijar(i, nuevoOrden(i, +1), 'bajó un lugar y queda fijo ahí.'); });
  $('#temas').on('click', '.liberar', function () { fijar($(this).data('i'), null, 'vuelve al lugar que propone el sistema.'); });
  $('#temas').on('click', '.archivar, .reactivar', function () {
    var t = filas[$(this).data('i')], archivar = $(this).hasClass('archivar');
    C.motor('tema_archivar', { id: t.tema_id, cuerpo: { archivar: archivar } }).then(function () {
      C.aviso('«' + t.nombre + '»: ' + (archivar ? 'archivado. Faustino ya no lo pregunta.' : 'volvió a la agenda.'), 'success'); cargar();
      $('html, body').animate({ scrollTop: 0 }, 200);
    }, C.aviso);
  });
  $('#temas').on('click', '.editar', function () {
    var t = filas[$(this).data('i')];
    $('#ft-id').val(t.tema_id); $('#ft-nombre').val(t.nombre); $('#ft-desc').val(t.descripcion || '');
    $('#ft-industria').val(t.vertical); $('#ft-modulo').val(t.modulo);
    $('#ft-equipo').val(t.tipo_equipo || ''); $('#ft-situacion').val(t.situacion || '');
    $('#ft-titulo').text('Editar tema'); $('#ft-guardar').text('Guardar cambios'); $('#ft-cancelar').show();
    $('html, body').animate({ scrollTop: 0 }, 200);
  });

  function limpiar() {
    $('#form-tema')[0].reset(); $('#ft-id').val('');
    $('#ft-titulo').text('Tema nuevo'); $('#ft-guardar').text('Agregar tema'); $('#ft-cancelar').hide();
  }
  $('#ft-cancelar').on('click', limpiar);

  $('#form-tema').on('submit', function (e) {
    e.preventDefault();
    var cuerpo = {
      nombre: $.trim($('#ft-nombre').val()), descripcion: $.trim($('#ft-desc').val()) || null,
      vertical: $('#ft-industria').val(), modulo: $('#ft-modulo').val(),
      tipo_equipo: $.trim($('#ft-equipo').val()) || null, situacion: $.trim($('#ft-situacion').val()) || null
    };
    var id = $('#ft-id').val();
    var p = id ? C.motor('tema_editar', { id: id, cuerpo: cuerpo }) : C.motor('tema_alta', { cuerpo: cuerpo });
    p.then(function () { C.aviso(id ? 'Tema guardado.' : 'Tema agregado a la agenda.', 'success'); limpiar(); cargar(); }, C.aviso);
  });

  C.yo().then(function (y) {
    $('#ft-industria').html(C.opciones(y.industrias, C.INDUSTRIAS, 'mineria'));
    $('#ft-modulo').html(C.opciones(y.modulos, C.MODULOS, 'man'));
    $('#f-industria').append(C.opciones(y.industrias, C.INDUSTRIAS));
  }, C.aviso);
  $('#f-industria, #f-archivados').on('change', cargar);
  cargar();
});
</script>
