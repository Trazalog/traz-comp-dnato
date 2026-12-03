<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<p class="ayuda">
  Subí manuales, procedimientos o planillas: <strong>PDF, Word (.docx) o Excel (.xlsx)</strong>, hasta 10 MB.
  El documento queda esperando a que un curador lo apruebe; recién ahí lo usan los agentes.
  Los formatos viejos (.doc, .xls) hay que guardarlos antes como .docx o .xlsx.
</p>

<div class="panel panel-default">
  <div class="panel-body">
    <form id="form-doc" class="form-horizontal">
      <div class="form-group">
        <label class="col-sm-2 control-label" for="doc-archivo">Archivo</label>
        <div class="col-sm-10"><input type="file" id="doc-archivo" accept=".pdf,.docx,.xlsx,.md,.txt" required></div>
      </div>
      <div class="form-group">
        <label class="col-sm-2 control-label" for="doc-industria">Industria</label>
        <div class="col-sm-4"><select id="doc-industria" class="form-control"></select></div>
        <label class="col-sm-2 control-label" for="doc-modulo">Módulo</label>
        <div class="col-sm-4"><select id="doc-modulo" class="form-control"></select></div>
      </div>
      <div class="form-group">
        <label class="col-sm-2 control-label" for="doc-tema">Tema</label>
        <div class="col-sm-10"><select id="doc-tema" class="form-control"><option value="">(ninguno en particular)</option></select></div>
      </div>
      <div class="form-group">
        <div class="col-sm-offset-2 col-sm-10">
          <button type="submit" id="doc-subir" class="btn btn-primary"><i class="fa fa-upload"></i> Subir</button>
          <span id="doc-estado" class="cargando"></span>
        </div>
      </div>
    </form>
  </div>
</div>

<h4>Documentos subidos</h4>
<div id="docs" class="cargando">Buscando…</div>

<script>
$(function () {
  var C = window.Consola;
  var ESTADOS = { pendiente: 'Espera al curador', aprobado: 'Aprobado', descartado: 'Descartado' };

  function cargar() {
    C.motor('documentos').then(function (r) {
      if (!r.documentos.length) { $('#docs').removeClass('cargando').html('<p class="vacio">Todavía no se subió ningún documento.</p>'); return; }
      var h = '<table class="table table-striped"><thead><tr><th>Documento</th><th>Industria</th><th>Módulo</th><th>Tema</th><th>Partes</th><th>Subió</th><th>Estado</th></tr></thead><tbody>';
      $.each(r.documentos, function (_, d) {
        h += '<tr><td>' + C.esc(d.nombre) + '<div class="por-que">' + C.fecha(d.fec_alta) + '</div></td>'
          + '<td>' + C.esc(C.INDUSTRIAS[d.vertical] || d.vertical) + '</td><td>' + C.esc(C.MODULOS[d.modulo] || d.modulo) + '</td>'
          + '<td>' + C.esc(d.tema || '') + '</td><td>' + C.esc(d.piezas) + '</td><td>' + C.esc(d.subido_por) + '</td>'
          + '<td>' + C.esc(ESTADOS[d.estado] || d.estado)
          + (d.curador ? '<div class="por-que">por ' + C.esc(d.curador) + (d.comentario ? ': ' + C.esc(d.comentario) : '') + '</div>' : '')
          + '</td></tr>';
      });
      $('#docs').removeClass('cargando').html(h + '</tbody></table>');
    }, function (m) { $('#docs').removeClass('cargando').text(''); C.aviso(m); });
  }

  C.yo().then(function (y) {
    $('#doc-industria').html(C.opciones(y.industrias, C.INDUSTRIAS, 'mineria')); llenarTemas();
    $('#doc-modulo').html(C.opciones(y.modulos, C.MODULOS, 'general'));
  }, C.aviso);
  /* Solo los temas de la industria elegida y los generales (prueba en navegador
     2026-12-03: con Minería aparecían los de petróleo y electricidad).
     Ojo: nada de comentarios con doble barra acá, porque Dnato junta la página
     en una sola línea y anularían el resto del código. */
  var temas = [];
  function llenarTemas() {
    var ind = $('#doc-industria').val(), $t = $('#doc-tema');
    $t.find('option:not(:first)').remove();
    $.each(temas, function (_, t) {
      if (t.vertical === ind || t.vertical === 'general') { $t.append($('<option>').val(t.tema_id).text(t.nombre)); }
    });
  }
  C.motor('temas').then(function (r) { temas = r.temas; llenarTemas(); });
  $('#doc-industria').on('change', llenarTemas);

  $('#form-doc').on('submit', function (e) {
    e.preventDefault();
    var f = $('#doc-archivo')[0].files[0];
    if (!f) { return; }
    if (f.size > 10 * 1024 * 1024) { C.aviso('El archivo pasa los 10 MB.'); return; }
    $('#doc-subir').prop('disabled', true); $('#doc-estado').text('Subiendo…');
    var lector = new FileReader();
    lector.onload = function () {
      var b64 = String(lector.result).split(',')[1] || '';
      var cuerpo = { nombre: f.name, contenido_base64: b64, vertical: $('#doc-industria').val(), modulo: $('#doc-modulo').val() };
      if ($('#doc-tema').val()) { cuerpo.tema_id = parseInt($('#doc-tema').val(), 10); }
      C.motor('documento_subir', { cuerpo: cuerpo }).then(function (r) {
        $('#doc-subir').prop('disabled', false); $('#doc-estado').text('');
        C.aviso('Subido: «' + r.nombre + '», en ' + r.piezas + (r.piezas === 1 ? ' parte' : ' partes') + '. Queda esperando al curador.', 'success');
        $('#form-doc')[0].reset(); cargar();
      }, function (m) { $('#doc-subir').prop('disabled', false); $('#doc-estado').text(''); C.aviso(m); });
    };
    lector.onerror = function () { $('#doc-subir').prop('disabled', false); $('#doc-estado').text(''); C.aviso('No se pudo leer el archivo.'); };
    lector.readAsDataURL(f);
  });

  cargar();
});
</script>
