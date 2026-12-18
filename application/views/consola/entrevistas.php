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
  <!-- Pedido del PM 2026-12-14: Faustino protagonista, de a una pregunta, con avance
       visible y Anterior / Siguiente para corregir lo ya contestado. -->
  <div class="fau-escena">
    <div class="fau-lado">
      <div class="fau-marco"><img id="fau-av" class="fau-av" alt="Faustino" data-estado="saludo"
           src="<?php echo base_url() . 'public/img/agentes/faustino/saludo.webp'; ?>"></div>
      <div class="fau-nombre">Faustino</div>
      <div class="fau-rol">Entrevistador de Trazalog</div>
      <div id="fau-animo" class="fau-animo" aria-live="polite"></div>
      <button type="button" id="fau-sonido-btn" class="fau-sonido" title="Prender o apagar los sonidos">🔊</button>
    </div>

    <div class="fau-cuerpo">
      <div class="fau-cabeza">
        <span class="fau-tema" id="ch-tema"></span>
        <div class="fau-avance" title="Lo ideal son unas 6 respuestas, pero cortás cuando quieras">
          <span id="ch-avance-txt"></span>
          <div class="fau-barra"><i id="ch-avance"></i></div>
        </div>
      </div>

      <div class="fau-pasos" id="ch-pasos" role="navigation" aria-label="Preguntas"></div>

      <div class="fau-globo">
        <div class="fau-globo-de">Faustino pregunta <span id="ch-paso"></span></div>
        <div id="ch-pregunta" class="fau-pregunta"></div>
        <div id="ch-pensando" class="fau-puntos" style="display:none">Pensando la próxima pregunta <i></i><i></i><i></i></div>
      </div>

      <div class="fau-respuesta">
        <div id="ch-editando" class="fau-editando" style="display:none">
          ✏️ Ya contestaste esta. Si la cambiás, se guarda al pasar de pregunta; lo que contaste después queda igual.
        </div>
        <textarea id="ch-respuesta" rows="4" placeholder="Contalo como se lo contarías a alguien que entra a trabajar…"></textarea>
        <div class="fau-acciones">
          <button id="ch-anterior" class="fau-btn fau-btn-suave" title="Pregunta anterior">◀</button>
          <button id="ch-siguiente" class="fau-btn fau-btn-suave" title="Pregunta siguiente">▶</button>
          <span id="ch-estado" class="fau-estado"></span>
          <span class="fau-atajo">Ctrl + Enter</span>
          <button id="ch-guardar" class="fau-btn fau-btn-principal" style="display:none">Guardar cambio</button>
          <button id="ch-enviar" class="fau-btn fau-btn-principal">Responder ➤</button>
        </div>
      </div>

      <div class="fau-pie">
        <button id="ch-ordenar" class="fau-btn fau-btn-borde">✔ Terminé: ordená lo que conté</button>
        <button id="ch-despues" class="fau-btn fau-btn-link">Seguir más tarde</button>
        <details class="fau-toda">
          <summary>Ver toda la charla</summary>
          <div id="chat" class="chat"></div>
        </details>
      </div>
    </div>
  </div>
</div>

<div id="paso-revision" style="display:none">
  <h4>¿Entendí bien?</h4>
  <?php if ($rol === 'curador') { ?>
  <p class="ayuda">Leé cada frase y corregí lo que haga falta. Al terminar, <strong>Cerrar y aprobar</strong> las deja listas
    para los agentes: no hace falta que pases por Curaduría. «No va» descarta la frase.</p>
  <?php } else { ?>
  <p class="ayuda">Corregí lo que haga falta. «Está bien» lo manda a la curaduría, para aprobarlo; «No va» lo descarta.</p>
  <?php } ?>
  <div id="hechos"></div>
  <?php if ($rol === 'curador') { ?>
  <button id="rv-aprobar" class="btn btn-success">✔ Cerrar y aprobar</button>
  <button id="rv-cerrar" class="btn btn-default" title="Quedan esperando en Curaduría">Cerrar y aprobar después</button>
  <?php } else { ?>
  <button id="rv-cerrar" class="btn btn-success">Cerrar la entrevista</button>
  <?php } ?>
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
    sesion = null; turnos = []; pos = 0;
    $('#paso-agenda').show();
    cargarAbiertas(); cargarAgenda();
  }

  /* --- Faustino a la vista: estado de ánimo y sonidos (pedido del PM 2026-12-14) --- */
  var IMG = <?php echo json_encode(base_url() . 'public/img/agentes/faustino/'); ?>;
  var ANIMO = {
    saludo: '¡Hola! Contame con tus palabras.',
    escuchando: '',
    pensando: 'Pensando la próxima pregunta…',
    hablando: '',
    despedida: '¡Gracias por contarme!',
    alerta: 'Algo no salió bien.'
  };
  var hablandoHasta = null;
  function animo(e) {
    clearTimeout(hablandoHasta);
    $('#fau-av').attr({ 'data-estado': e, src: IMG + e + '.webp' });
    if (ANIMO[e]) { $('#fau-animo').text(ANIMO[e]); }
    if (e === 'hablando') { hablandoHasta = setTimeout(function () { animo('escuchando'); }, 2500); }
  }
  var SONIDOS = 'consola-faustino-sonidos', sonidoSi = true, audio = null;
  try { sonidoSi = window.localStorage.getItem(SONIDOS) !== 'no'; } catch (e) { /* por defecto, con sonido */ }
  function tono(notas) {
    if (!sonidoSi) { return; }
    try {
      audio = audio || new (window.AudioContext || window.webkitAudioContext)();
      notas.forEach(function (n) {
        var o = audio.createOscillator(), g = audio.createGain(), t = audio.currentTime + n[1];
        o.frequency.value = n[0]; o.type = 'sine';
        g.gain.setValueAtTime(n[3] || 0.08, t); g.gain.exponentialRampToValueAtTime(0.0001, t + n[2]);
        o.connect(g); g.connect(audio.destination); o.start(t); o.stop(t + n[2]);
      });
    } catch (e) { /* sin sonido */ }
  }
  var SONIDO = {
    pregunta: function () { tono([[523, 0, .14], [659, .12, .14], [784, .24, .22]]); },
    pensar: function () { tono([[392, 0, .08, .03]]); },
    gracias: function () { tono([[784, 0, .14], [659, .12, .14], [523, .24, .25]]); }
  };
  function pintarSonido() {
    $('#fau-sonido-btn').text(sonidoSi ? '🔊' : '🔇').attr('aria-pressed', sonidoSi ? 'true' : 'false')
      .attr('title', sonidoSi ? 'Apagar los sonidos' : 'Prender los sonidos');
  }
  pintarSonido();
  $('#fau-sonido-btn').on('click', function () {
    sonidoSi = !sonidoSi; pintarSonido();
    try { window.localStorage.setItem(SONIDOS, sonidoSi ? 'si' : 'no'); } catch (e) { /* vale para esta vez */ }
    if (sonidoSi) { SONIDO.pregunta(); }
  });
  /* Lo que dice Faustino después de cada respuesta, para que no sea un formulario. */
  var GRACIAS = ['¡Buenísimo! Eso no está en ningún manual.', 'Anotado 📝', 'Me sirve mucho, sigamos.',
                 'Clarísimo.', 'Eso es oro para los que recién empiezan.', 'Perfecto, voy entendiendo.'];

  /* --- de a una pregunta, con Anterior y Siguiente --- */
  /* turnos: [{pregunta, respuesta}]; el último puede no tener respuesta todavía. */
  var turnos = [], pos = 0;
  function armarTurnos(charla) {
    turnos = [];
    $.each(charla, function (_, m) {
      if (m.rol === 'agente') { turnos.push({ pregunta: m.texto, respuesta: null }); }
      else if (m.rol === 'experto' && turnos.length) { turnos[turnos.length - 1].respuesta = m.texto; }
    });
    pos = Math.max(0, turnos.length - 1);
  }
  function pendiente() { return turnos.length && turnos[turnos.length - 1].respuesta === null; }
  var SUGERIDAS = 6;
  function pintarAvance() {
    var hechas = 0, h = '';
    $.each(turnos, function (i, t) {
      if (t.respuesta !== null) { hechas++; }
      h += '<button type="button" class="fau-paso' + (i === pos ? ' actual' : '') + (t.respuesta !== null ? ' hecha' : '')
        + '" data-i="' + i + '" title="Pregunta ' + (i + 1) + '">' + (i + 1) + '</button>';
    });
    $('#ch-pasos').html(h);
    $('#ch-avance').css('width', Math.min(100, Math.round(100 * hechas / SUGERIDAS)) + '%');
    $('#ch-avance-txt').text(hechas >= SUGERIDAS ? '¡Ya tenemos lo importante! Seguí si querés'
      : hechas + ' de unas ' + SUGERIDAS + ' respuestas');
  }
  $('#ch-pasos').on('click', '.fau-paso', function () {
    var i = Number($(this).data('i'));
    if (i !== pos && !$('#ch-respuesta').prop('disabled')) { ir(i); }
  });
  function mostrarTurno() {
    var t = turnos[pos] || { pregunta: '', respuesta: null }, ya = t.respuesta !== null;
    $('#ch-pregunta').text(t.pregunta);
    $('#ch-paso').text(pos + 1);
    pintarAvance();
    $('#ch-respuesta').val(ya ? t.respuesta : (t.borrador || ''));
    $('#ch-editando').toggle(ya);
    $('#ch-enviar').toggle(!ya);
    $('#ch-guardar').toggle(ya);
    $('#ch-anterior').prop('disabled', pos === 0);
    $('#ch-siguiente').prop('disabled', pos >= turnos.length - 1);
    $('#ch-respuesta').focus();
  }
  function cambiada() {
    var t = turnos[pos];
    return t && t.respuesta !== null && $.trim($('#ch-respuesta').val()) !== t.respuesta;
  }
  function guardarCambio() {
    var t = turnos[pos], texto = $.trim($('#ch-respuesta').val());
    if (!texto) { return $.Deferred().reject('La respuesta no puede quedar vacía.').promise(); }
    ocupado(true, 'Guardando…');
    return C.motor('corregir', { cuerpo: { sesion_id: sesion, numero: pos + 1, respuesta: texto } }).then(function () {
      ocupado(false);
      t.respuesta = texto;
      repintarCharla();
      C.aviso('Cambio guardado.', 'success');
    }, function (m) { ocupado(false); animo('alerta'); return $.Deferred().reject(m).promise(); });
  }
  function ir(nuevo) {
    var t = turnos[pos];
    if (t && t.respuesta === null) { t.borrador = $('#ch-respuesta').val(); }
    var seguir = function () { pos = nuevo; mostrarTurno(); };
    if (cambiada()) { guardarCambio().then(seguir, function (m) { C.aviso(m); }); } else { seguir(); }
  }
  $('#ch-anterior').on('click', function () { if (pos > 0) { ir(pos - 1); } });
  $('#ch-siguiente').on('click', function () { if (pos < turnos.length - 1) { ir(pos + 1); } });
  $('#ch-guardar').on('click', function () { guardarCambio().then(null, function (m) { C.aviso(m); }); });
  $('#ch-respuesta').on('input', function () {
    if ($('#fau-av').attr('data-estado') !== 'pensando') { animo('escuchando'); }
  });

  function repintarCharla() {
    $('#chat').empty();
    $.each(turnos, function (_, t) {
      msj('agente', t.pregunta);
      if (t.respuesta !== null) { msj('experto', t.respuesta); }
    });
  }
  function nuevaPregunta(texto) {
    turnos.push({ pregunta: texto, respuesta: null });
    pos = turnos.length - 1;
    repintarCharla(); mostrarTurno();
    animo('hablando'); SONIDO.pregunta();
  }

  function mostrarHechos(hechos) {
    if (!hechos.length) { $('#hechos').html('<p class="vacio">No encontré nada para guardar en esta charla.</p>'); return; }
    var h = '';
    $.each(hechos, function (_, x) {
      var pendiente = !x.estado_validacion || x.estado_validacion === 'borrador';
      var listo = x.estado_validacion === 'rechazado' ? '✖ Descartado' : '✔ Guardado';
      /* Faustino avisa, la persona decide (pedido del PM 2026-12-16). */
      var ojo = x.revisar ? 'Faustino te pide mirarla bien: ' + x.revisar
        : (x.situacion === 'seguridad' ? 'Es un tema de seguridad: fijate que esté completa.' : '');
      h += '<div class="item' + (pendiente ? ' por-revisar' : '') + '" data-id="' + x.hecho_id + '">'
        + (ojo ? '<div class="alert alert-warning revisar">⚠️ ' + C.esc(ojo) + '</div>' : '')
        + '<textarea class="form-control" rows="3"' + (pendiente ? '' : ' disabled') + '>' + C.esc(x.contenido) + '</textarea>'
        + '<div style="margin-top:6px">'
        + (pendiente ? '<button class="btn btn-sm btn-success ok">' + (ojo ? 'Está bien igual' : 'Está bien') + '</button> <button class="btn btn-sm btn-default no">No va</button> ' : '')
        + '<span class="estado">' + (pendiente ? '' : listo) + '</span></div></div>';
    });
    $('#hechos').html(h);
  }

  $('#abiertas').on('click', '.retomar', function () {
    var $b = $(this).prop('disabled', true).text('Abriendo…');
    C.motor('retomar', { query: { sesion_id: $(this).data('sesion') } }).then(function (r) {
      sesion = r.sesion_id;
      $('#paso-agenda').hide();
      $('#ch-tema').text(r.tema || 'Sin tema');
      SUGERIDAS = r.sugeridos || SUGERIDAS;
      armarTurnos(r.charla); repintarCharla();
      if (r.etapa === 'revision') {
        $('#paso-revision').show(); window.scrollTo(0, 0);
        mostrarHechos(r.hechos);
      } else {
        $('#paso-charla').show(); window.scrollTo(0, 0);
        mostrarTurno(); animo('saludo');
        if (r.etapa === 'ordenar') { ordenar(); }
      }
    }, function (m) { $b.prop('disabled', false).text('Retomar'); C.aviso(m); });
  });

  $('#ch-despues, #rv-despues').on('click', function () {
    C.aviso('Quedó guardada: la encontrás en «Entrevistas sin terminar».', 'success');
    volverALaAgenda();
  });

  function msj(rol, texto) {
    $('#chat').append('<div class="msj msj-' + rol + '">' + C.esc(texto) + '</div>');
  }

  var latido = null;
  function ocupado(si, texto) {
    $('#ch-enviar, #ch-guardar, #ch-ordenar, #ch-respuesta, #ch-anterior, #ch-siguiente').prop('disabled', si);
    $('#ch-estado').text(si ? (texto || '') : '');
    clearInterval(latido);
    $('#ch-pensando').toggle(!!si && !texto);
    $('#fau-av').closest('.fau-escena').toggleClass('ocupado', !!si);
    if (si) { animo('pensando'); SONIDO.pensar(); latido = setInterval(SONIDO.pensar, 3000); }
    else if (turnos.length) { $('#ch-anterior').prop('disabled', pos === 0); $('#ch-siguiente').prop('disabled', pos >= turnos.length - 1); }
  }

  $('#agenda').on('click', '.empezar', function () {
    var $b = $(this).prop('disabled', true).text('Abriendo…');
    C.motor('iniciar', { cuerpo: { tema_id: $(this).data('id') } }).then(function (r) {
      sesion = r.sesion_id;
      $('#paso-agenda').hide(); $('#paso-charla').show(); window.scrollTo(0, 0);
      $('#ch-tema').text(r.tema);
      SUGERIDAS = r.sugeridos || SUGERIDAS;
      turnos = []; animo('saludo');
      nuevaPregunta(r.pregunta);
      setTimeout(function () { if ($('#fau-av').attr('data-estado') === 'escuchando') { $('#fau-animo').text(ANIMO.saludo); } }, 2600);
    }, function (m) { $b.prop('disabled', false).text('Empezar'); C.aviso(m); });
  });

  $('#ch-enviar').on('click', function () {
    var t = $.trim($('#ch-respuesta').val());
    if (!t || !pendiente()) { return; }
    var turno = turnos[turnos.length - 1];
    ocupado(true);
    C.motor('responder', { cuerpo: { sesion_id: sesion, respuesta: t } }).then(function (r) {
      ocupado(false);
      turno.respuesta = t; turno.borrador = '';
      if (r.cerrar) { repintarCharla(); msj('sistema', r.mensaje); animo('despedida'); SONIDO.gracias(); ordenar(); }
      else {
        nuevaPregunta(r.pregunta);
        $('#fau-animo').text(GRACIAS[Math.floor(Math.random() * GRACIAS.length)]);
      }
    }, function (m) { ocupado(false); animo('alerta'); C.aviso(m); });
  });

  /* Ctrl + Enter envía (o guarda el cambio), como en la pantalla vieja de Tools. */
  $('#ch-respuesta').on('keydown', function (e) {
    if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
      e.preventDefault();
      if ($('#ch-enviar').is(':visible') && !$('#ch-enviar').prop('disabled')) { $('#ch-enviar').click(); }
      else if ($('#ch-guardar').is(':visible') && !$('#ch-guardar').prop('disabled')) { $('#ch-guardar').click(); }
    }
  });

  function ordenar() {
    var seguir = function () {
    ocupado(true, 'Faustino está ordenando lo que contaste…');
    C.motor('estructurar', { query: { sesion_id: sesion } }).then(function (r) {
      ocupado(false); animo('despedida');
      $('#paso-charla').hide(); $('#paso-revision').show(); window.scrollTo(0, 0);
      mostrarHechos(r.hechos);
    }, function (m) { ocupado(false); animo('alerta'); C.aviso(m); });
    };
    /* Si estaba corrigiendo una respuesta y no la guardó, primero se guarda. */
    if (cambiada()) { guardarCambio().then(seguir, function (m) { C.aviso(m); }); } else { seguir(); }
  }
  $('#ch-ordenar').on('click', ordenar);

  $('#hechos').on('click', '.ok, .no', function () {
    var $i = $(this).closest('.item'), aprobado = $(this).hasClass('ok');
    var cuerpo = { hecho_id: $i.data('id'), aprobado: aprobado };
    if (aprobado) { cuerpo.contenido = $i.find('textarea').val(); }
    $i.find('button').prop('disabled', true);
    C.motor('validar', { cuerpo: cuerpo }).then(function () {
      $i.find('.estado').text(aprobado ? '✔ Guardado' : '✖ Descartado');
      $i.removeClass('por-revisar').find('textarea').prop('disabled', true);
    }, function (m) { $i.find('button').prop('disabled', false); C.aviso(m); });
  });

  /* Cerrar con frases sin revisar las perdía: no llegaban ni a Curaduría. */
  function faltaRevisar() {
    var $f = $('#hechos .por-revisar'), n = $f.length;
    if (!n) { return false; }
    C.aviso(n === 1 ? 'Te queda 1 frase sin revisar: tocá «Está bien» o «No va».' : 'Te quedan ' + n + ' frases sin revisar: tocá «Está bien» o «No va» en cada una.');
    $f.find('.estado').text('← Falta que la revises');
    $f[0].scrollIntoView({ block: 'center' });
    return true;
  }

  $('#rv-aprobar').on('click', function () {
    if (faltaRevisar()) { return; }
    var $bs = $('#rv-aprobar, #rv-cerrar, #rv-despues').prop('disabled', true);
    $('#rv-aprobar').text('Aprobando…');
    C.motor('cerrar_aprobar', { query: { sesion_id: sesion } }).then(function (r) {
      C.aviso(!r.aprobados ? 'Entrevista cerrada. No quedó ninguna frase para usar.'
        : (r.aprobados === 1 ? 'Listo: 1 frase aprobada.' : 'Listo: ' + r.aprobados + ' frases aprobadas.') + ' Los agentes ya las usan. ¡Gracias!', 'success');
      volverALaAgenda();
    }, function (m) { C.aviso(m); }).always(function () {
      $bs.prop('disabled', false); $('#rv-aprobar').text('✔ Cerrar y aprobar');
    });
  });

  $('#rv-cerrar').on('click', function () {
    if (faltaRevisar()) { return; }
    var $b = $(this).prop('disabled', true);
    C.motor('cerrar', { query: { sesion_id: sesion } }).then(function (r) {
      C.aviso('Listo: quedaron ' + r.hechos_validados + ' cosas esperando la aprobación del curador. ¡Gracias!', 'success');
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
