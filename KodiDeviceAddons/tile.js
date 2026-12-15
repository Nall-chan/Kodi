/* Kachel der Addons: Liste der startbaren Addons mit Schalter (aktiv/inaktiv) und Schaltfläche zum Ausführen.
   Daten: online, items [{id, name, info: Version und Kurzbeschreibung, enabled, img: Kennung des Bildes}] */
(function () {
  'use strict';
  const KODI = window.KODI;
  if (!KODI) return;
  const T = KODI.T, esc = KODI.esc;

  const row = (d, item, size) => '<div class="row" data-group="' + (item.enabled ? 'on' : 'off') + '" data-text="' + esc((item.name + ' ' + item.info).toLowerCase()) + '">' +
    KODI.cover(item.img, 'puzzle-piece') +
    '<span class="main"><span class="l1">' + esc(item.name) + '</span>' + (item.info ? '<span class="l2">' + esc(item.info) + '</span>' : '') + '</span>' +
    '<button class="tool" data-act="TileStart" data-value="' + KODI.val(item.id) + '" title="' + esc(T('Execute')) + '"' + (d.online && item.enabled ? '' : ' disabled') + '>' +
    (size === 'compact' ? KODI.icon('play') : esc(T('Execute'))) + '</button>' +
    '<button class="toggle' + (item.enabled ? ' on' : '') + '" role="switch" aria-checked="' + item.enabled + '" aria-label="' + esc(T('Active')) + '" data-act="TileEnable" data-value="' +
    KODI.val(JSON.stringify([item.id, !item.enabled])) + '"' + (d.online ? '' : ' disabled') + '></button></div>';
  const list = (d, size) => '<div class="list' + (d.online ? '' : ' offline') + '" data-list="addons">' + (d.items.length === 0
    ? '<div class="empty">' + esc(T('No addons')) + '</div>'
    : d.items.map(item => row(d, item, size)).join('') + '<div class="empty" data-none hidden>' + esc(T('No matches')) + '</div>') + '</div>';
  const offline = d => d.online ? '' : '<span class="badge error">' + esc(T('Kodi unreachable')) + '</span>';
  const reload = d => '<button class="tool" data-act="TileRefresh"' + (d.online ? '' : ' disabled') + ' title="' + esc(T('Reload addons')) + '">' + KODI.icon('arrows-rotate') + '</button>';

  KODI.render = (d, size) => {
    d.items = d.items || [];
    const active = d.items.filter(item => item.enabled).length;
    if (size === 'mini') {
      return '<div class="kpi"><div class="big">' + active + '<small> / ' + d.items.length + '</small></div><div class="sub">' + esc(d.online ? T('Addons') : T('Kodi unreachable')) + '</div></div>';
    }
    if (size === 'compact') {
      return offline(d) + list(d, size);
    }
    return '<div class="ghead">' + KODI.chips('addons', [['', T('All')], ['on', T('Active')], ['off', T('Inactive')]]) + KODI.search('addons') + reload(d) + '</div>' + list(d, size) +
      '<div class="meta"><span>' + active + ' / ' + d.items.length + ' ' + esc(T('Active')) + '</span>' + offline(d) + '</div>';
  };
})();
