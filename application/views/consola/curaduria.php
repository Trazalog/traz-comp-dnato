<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<p class="ayuda">
  Todo lo que espera tu aprobación. Lo que apruebes pasa al conocimiento de esa industria y lo empiezan a usar
  Quirqui y Kuntur en <strong>todos los clientes de esa industria</strong>. Podés corregir el texto antes de aprobar.
  Queda registrado quién lo propuso y quién lo aprobó.
</p>

<ul class="nav nav-tabs" role="tablist">
  <li class="active"><a href="#t-hechos" data-toggle="tab">Entrevistas <span class="badge" id="n-hechos"></span></a></li>
  <li><a href="#t-documentos" data-toggle="tab">Documentos <span class="badge" id="n-documentos"></span></a></li>
  <li><a href="#t-candidatos" data-toggle="tab">Aprendido en los clientes <span class="badge" id="n-candidatos"></span></a></li>
</ul>
<div class="tab-content" style="padding-top: 14px;">
  <div class="tab-pane active" id="t-hechos"><div class="cargando">Buscando…</div></div>
  <div class="tab-pane" id="t-documentos"><div class="cargando">Buscando…</div></div>
  <div class="tab-pane" id="t-candidatos">
    <p class="ayuda">Lo que Quirqui y Kuntur aprendieron en los clientes: prácticas que vieron funcionar y cosas que los usuarios les contaron de cómo trabaja su empresa. Si lo aprobás, pasa a valer para <strong>todos los clientes de esa industria</strong>; si lo descartás, sigue valiendo solo para la empresa que lo contó. Revisá que no quede ningún dato de un cliente antes de aprobar.</p>
    <div id="l-candidatos"><div class="cargando">Buscando…</div></div>
  </div>
</div>

<script>
$(function () {
  var C = window.Consola;
  var ESTADOS = { validado_experto: 'Revisado por el experto', en_validacion_cruzada: 'Con opiniones de otros expertos', zona_gris: 'Los expertos no coinciden' };

  /* Lo que contó un usuario de un cliente llega como «quirqui:usuario» (ADR-017):
     se muestra quién lo anotó, sin el usuario del cliente (prueba en navegador 2026-12-07, H-69). */
  var AGENTES = { quirqui: 'Quirqui', kuntur: 'Kuntur' };
  function quien(x) {
    var m = /^(quirqui|kuntur):/.exec(String(x.propuesto_por || ''));
    if (x.origen === 'aprendizaje' || m) {
      var ev = x.evidencia || {};
      return ' · lo contó un usuario de un cliente' + (m ? ' a ' + AGENTES[m[1]] : '')
        + (ev.sobre ? ' (sobre: ' + C.esc(ev.sobre) + ')' : '');
    }
    return x.propuesto_por ? ' · propuso: ' + C.esc(x.propuesto_por) : '';
  }
  function meta(x, extra) {
    return '<div class="meta">' + C.esc(C.INDUSTRIAS[x.vertical] || x.vertical) + ' · ' + C.esc(C.MODULOS[x.modulo] || x.modulo)
      + (x.tema ? ' · tema: ' + C.esc(x.tema) : '') + quien(x)
      + ' · ' + C.fecha(x.fec_alta) + (extra ? ' · ' + extra : '') + '</div>';
  }

  /* Lo que opinaron otros expertos en la validación cruzada (prueba en navegador
     2026-12-03: la curadora no lo veía y lo necesita para decidir). */
  var VEREDICTOS = { coincide: ['Coincide', 'ok'], matiza: ['Depende', 'depende'], discrepa: ['No coincide', 'no'], no_opina: ['No sabe de esto', 'nose'] };
  function opiniones(lista) {
    if (!lista || !lista.length) { return '<div class="opiniones vacio">Sin segunda opinión (es opcional: podés aprobar igual).</div>'; }
    var h = '<ul class="opiniones">';
    $.each(lista, function (_, o) {
      var v = VEREDICTOS[o.veredicto] || [o.veredicto, ''];
      h += '<li><span class="veredicto ' + v[1] + '">' + C.esc(v[0]) + '</span> ' + C.esc(o.experto)
        + (o.comentario ? ': «' + C.esc(o.comentario) + '»' : '') + '</li>';
    });
    return h + '</ul>';
  }

  function acciones(editable) {
    return '<div style="margin-top:6px"><button class="btn btn-sm btn-success aprobar">Aprobar' + (editable ? ' (con el texto de arriba)' : '') + '</button> '
      + '<button class="btn btn-sm btn-default descartar">Descartar</button> '
      + '<input class="form-control input-sm motivo" style="display:inline-block; width: 280px" maxlength="500" placeholder="Por qué se descarta (opcional)"> '
      + '<span class="estado"></span></div>';
  }

  function vacio(t) { return '<p class="vacio">' + t + '</p>'; }

  function cargar() {
    C.motor('curaduria').then(function (r) {
      $('#n-hechos').text(r.hechos.length || ''); $('#n-documentos').text(r.documentos.length || ''); $('#n-candidatos').text(r.candidatos.length || '');

      var h = '';
      $.each(r.hechos, function (_, x) {
        /* «Depende» no cambia el estado en el motor: sin esto decía «Revisado por el experto»
           aunque otro hubiera opinado, y no avisaba que conviene revisarla (prueba en navegador 2026-12-04, F30). */
        var ops = x.opiniones || [], dudas = $.grep(ops, function (o) { return o.veredicto === 'matiza' || o.veredicto === 'discrepa'; });
        var est = (x.estado === 'validado_experto' && ops.length) ? 'en_validacion_cruzada' : x.estado;
        h += '<div class="item" data-tipo="hecho" data-id="' + x.id + '">' + meta(x, C.esc(ESTADOS[est] || est))
          + (x.revisar ? '<div class="alert alert-warning revisar">⚠️ Faustino lo marcó para revisar: ' + C.esc(x.revisar) + '</div>' : '')
          + (dudas.length ? '<div class="alert alert-warning revisar">⚠️ Otro experto dijo «Depende» o «No coincido»: conviene revisarla antes de aprobar. Podés ajustar el texto.</div>' : '')
          + '<textarea class="form-control texto" rows="3">' + C.esc(x.contenido) + '</textarea>' + opiniones(x.opiniones) + acciones(true) + '</div>';
      });
      $('#t-hechos').html(h || vacio('No hay entrevistas esperando.'));

      h = '';
      $.each(r.documentos, function (_, x) {
        h += '<div class="item" data-tipo="documento" data-id="' + x.id + '">' + meta(x, C.esc(x.piezas) + (x.piezas === 1 ? ' parte' : ' partes'))
          + '<p><strong><i class="fa fa-file-o"></i> ' + C.esc(x.nombre) + '</strong></p>'
          + '<pre style="white-space: pre-wrap; max-height: 200px; overflow-y: auto;">' + C.esc(x.vista_previa || '') + '…</pre>'
          + '<p class="por-que">Se aprueba o se descarta el documento entero.</p>' + acciones(false) + '</div>';
      });
      $('#t-documentos').html(h || vacio('No hay documentos esperando.'));

      h = '';
      $.each(r.candidatos, function (_, x) {
        var veces = Number(x.veces_observado), emp = Number(x.empresas_vistas);
        var visto = veces ? (veces === 1 ? 'visto una vez' : 'visto ' + veces + ' veces') : '';
        if (emp) { visto += (visto ? ', ' : '') + (emp === 1 ? 'en una empresa' : 'en ' + emp + ' empresas'); }
        h += '<div class="item" data-tipo="candidato" data-id="' + x.id + '">' + meta(x, visto)
          + '<textarea class="form-control texto" rows="3">' + C.esc(x.contenido) + '</textarea>' + acciones(true) + '</div>';
      });
      $('#l-candidatos').html(h || vacio('No hay nada aprendido en los clientes esperando.'));
    }, function (m) { $('.tab-pane .cargando').text(''); C.aviso(m); });
  }

  $('.tab-content').on('click', '.aprobar, .descartar', function () {
    var $i = $(this).closest('.item'), aprobar = $(this).hasClass('aprobar');
    var cuerpo = { tipo: $i.data('tipo'), id: $i.data('id') };
    if (aprobar && $i.find('.texto').length) { cuerpo.texto = $i.find('.texto').val(); }
    if (!aprobar) { cuerpo.texto = $.trim($i.find('.motivo').val()) || null; }
    $i.find('button').prop('disabled', true);
    $i.find('.estado').text(aprobar ? 'Aprobando… (puede tardar un poco)' : 'Descartando…');
    C.motor(aprobar ? 'aprobar' : 'descartar', { cuerpo: cuerpo }).then(function () {
      $i.find('.estado').text(aprobar ? '✔ Aprobado: ya lo usan los agentes' : '✖ Descartado');
      $i.fadeOut(1500, cargar);
    }, function (m) { $i.find('button').prop('disabled', false); $i.find('.estado').text(''); C.aviso(m); });
  });

  cargar();
});
</script>
