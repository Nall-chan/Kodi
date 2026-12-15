/* Kachel der Favoriten: Raster mit Bild und Name, ein Klick startet den Favoriten in Kodi.
   Daten: online, items [{id, name, type: media|window|script, img: Kennung des Bildes}] */
(function () {
  'use strict';
  const KODI = window.KODI;
  if (!KODI) return;
  const T = KODI.T, esc = KODI.esc;
  const ICONS = { media: 'play', window: 'window-maximize', script: 'puzzle-piece' };

  const card = (d, item) => '<button class="card" data-act="TileStart" data-value="' + KODI.val(item.id) + '" data-group="' + esc(item.type) + '" data-text="' +
    esc(item.name.toLowerCase()) + '" title="' + esc(item.name) + '"' + (d.online ? '' : ' disabled') + '>' + KODI.cover(item.img, ICONS[item.type]) +
    '<span class="l1">' + esc(item.name) + '</span></button>';
  const grid = d => '<div class="grid' + (d.online ? '' : ' offline') + '" data-list="favorites">' + (d.items.length === 0
    ? '<div class="empty">' + esc(T('No favorites')) + '</div>'
    : d.items.map(item => card(d, item)).join('') + '<div class="empty" data-none hidden>' + esc(T('No matches')) + '</div>') + '</div>';
  const offline = d => d.online ? '' : '<span class="badge error">' + esc(T('Kodi unreachable')) + '</span>';
  const reload = d => '<button class="tool" data-act="TileRefresh"' + (d.online ? '' : ' disabled') + ' title="' + esc(T('Reload favorites')) + '">' + KODI.icon('arrows-rotate') + '</button>';

  KODI.render = (d, size) => {
    d.items = d.items || [];
    if (size === 'mini') {
      return '<div class="kpi"><div class="big">' + d.items.length + '</div><div class="sub">' + esc(d.online ? T('Favorites') : T('Kodi unreachable')) + '</div></div>';
    }
    if (size === 'compact') {
      return offline(d) + grid(d);
    }
    // Chips nur für Arten, die es auch gibt
    const types = [['media', T('Media')], ['window', T('Windows')], ['script', T('Scripts')]].filter(t => d.items.some(item => item.type === t[0]));
    return '<div class="ghead">' + (types.length > 1 ? KODI.chips('favorites', [['', T('All')]].concat(types)) : '') + KODI.search('favorites') +
      reload(d) + '</div>' + offline(d) + grid(d);
  };
})();
