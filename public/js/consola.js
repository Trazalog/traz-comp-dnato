/*
 * Consola de Trazalog: ayudas comunes de las pantallas.
 * Todo pedido va a consola/motor/<acción> de este mismo Dnato, que controla
 * el rol y le pasa el pedido al motor de los agentes desde el servidor.
 */
(function (window, $) {
  'use strict';

  function esc(t) {
    return String(t === null || t === undefined ? '' : t)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  /* motor('temas', {query: {...}, cuerpo: {...}, id: 3}) → promesa */
  function motor(accion, op) {
    op = op || {};
    var url = window.CONSOLA.base + accion + (op.id !== undefined && op.id !== null ? '/' + op.id : '');
    if (op.query) { url += '?' + $.param(op.query); }
    return $.ajax({
      url: url,
      method: 'POST',
      headers: { 'X-Consola-Csrf': window.CONSOLA.csrf },
      contentType: 'application/json',
      data: op.cuerpo ? JSON.stringify(op.cuerpo) : '',
      dataType: 'json',
      timeout: 140000
    }).then(null, function (xhr) {
      var msj = 'No se pudo completar. Probá de nuevo.';
      if (xhr.responseJSON && xhr.responseJSON.detail) {
        msj = typeof xhr.responseJSON.detail === 'string'
          ? xhr.responseJSON.detail
          : 'Hay datos que faltan o no son válidos.';
      } else if (xhr.statusText === 'timeout') {
        msj = 'El motor tardó demasiado en responder. Probá de nuevo.';
      }
      return $.Deferred().reject(msj).promise();
    });
  }

  function aviso(texto, tipo) {
    var $a = $('#consola-aviso');
    if (!texto) { $a.hide(); return; }
    $a.attr('class', 'alert alert-' + (tipo || 'danger')).text(texto).show();
    if (tipo === 'success') { setTimeout(function () { $a.fadeOut(); }, 4000); }
  }

  function fecha(iso) {
    if (!iso) { return ''; }
    var d = new Date(iso);
    return isNaN(d) ? esc(iso) : d.toLocaleString('es-AR', { dateStyle: 'short', timeStyle: 'short' });
  }

  var INDUSTRIAS = { mineria: 'Minería', oil_gas: 'Petróleo y gas', electricidad: 'Electricidad', general: 'General (todas)' };
  var MODULOS = { man: 'Mantenimiento', alm: 'Almacenes', general: 'General' };

  function opciones(lista, nombres, elegido) {
    return $.map(lista, function (v) {
      return '<option value="' + esc(v) + '"' + (v === elegido ? ' selected' : '') + '>' + esc(nombres[v] || v) + '</option>';
    }).join('');
  }

  /* Trae industrias y módulos válidos del motor (recurso yo). */
  var _yo = null;
  function yo() {
    if (!_yo) { _yo = motor('yo'); }
    return _yo;
  }

  /* Tamaño de letra de toda la consola (pedido del PM 2026-12-14): A− y A+ en la
     barra de arriba. Se recuerda en este navegador. */
  var LETRA = 'consola-letra', escala = 1;
  try { escala = parseFloat(window.localStorage.getItem(LETRA)) || 1; } catch (e) { escala = 1; }
  function aplicarLetra() {
    escala = Math.min(1.8, Math.max(0.8, Math.round(escala * 10) / 10));
    document.documentElement.style.setProperty('--consola-escala', escala);
    try { window.localStorage.setItem(LETRA, escala); } catch (e) { /* sin almacenamiento: vale para esta vez */ }
  }
  aplicarLetra();
  $(document).on('click', '.consola-letra', function (e) {
    e.preventDefault();
    escala += 0.1 * Number($(this).data('paso'));
    aplicarLetra();
  });

  window.Consola = {
    esc: esc, motor: motor, aviso: aviso, fecha: fecha, yo: yo, opciones: opciones,
    INDUSTRIAS: INDUSTRIAS, MODULOS: MODULOS
  };
})(window, jQuery);
