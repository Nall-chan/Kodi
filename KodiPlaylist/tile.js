/* Kachel der Playlist: Titelliste, ein Klick auf einen Eintrag startet ihn, × entfernt ihn.
   Cover und Bedienung zeigt der Player (Mediaplayer-Kachel), hier deshalb nicht noch einmal. Wie dort erscheint die
   Titelliste erst mit genug Platz (maximiert oder große Kachel), sonst nur der laufende Titel mit seiner Position.
   Daten: online, kind (0 Audio, 1 Video, 2 Bilder), position (ab 1, 0 = keiner), action (bedienbar),
   items [{t: Titel, s: Nebenzeile, d: Dauer in Sekunden}] */
(function () {
  'use strict';
  const KODI = window.KODI;
  if (!KODI) return;
  const T = KODI.T, esc = KODI.esc;
  // Die Liste hängt nur an der Höhe, damit sie maximiert auch auf dem Handy erscheint (300 px: im Raster ab 3 Zeilen).
  // narrow: nur die Liste, weil Auswahl, Suche und Neuladen nicht mehr nebeneinander passen
  KODI.stage = (w, h) => (w < 250 || h < 160) ? 'mini' : h >= 300 ? (w < 330 ? 'narrow' : 'full') : 'compact';

  const row = (d, item, i) => {
    const now = i + 1 === d.position;
    const off = d.online && d.action ? '' : ' disabled';
    return '<div class="row item' + (now ? ' now' : '') + '" data-text="' + esc((item.t + ' ' + item.s).toLowerCase()) + '">' +
      '<button class="open" data-act="TileGoTo" data-value="' + i + '"' + off + '>' +
      '<span class="main"><span class="l1">' + esc(item.t) + '</span>' + (item.s ? '<span class="l2">' + esc(item.s) + '</span>' : '') + '</span>' +
      (item.d > 0 ? '<span class="side">' + KODI.time(item.d) + '</span>' : '') + '</button>' +
      // Den laufenden Titel entfernt Kodi nicht. Der Titel geht mit, falls die Kachel eine ältere Liste zeigt
      (d.action ? '<button class="tool" data-act="TileRemove" data-value="' + KODI.val(JSON.stringify([i, item.t])) + '"' + off + (now ? ' style="visibility:hidden"' : '') +
        ' title="' + esc(T('Remove from playlist')) + '">' + KODI.icon('xmark') + '</button>' : '') + '</div>';
  };
  const list = d => '<div class="list plain' + (d.online ? '' : ' offline') + '" data-list="playlist">' + (d.items.length === 0
    ? '<div class="empty">' + esc(T('Playlist is empty')) + '</div>'
    : d.items.map((item, i) => row(d, item, i)).join('') + '<div class="empty" data-none hidden>' + esc(T('No matches')) + '</div>') + '</div>';
  const reload = d => '<button class="tool" data-act="TileRefresh"' + (d.online ? '' : ' disabled') + ' title="' + esc(T('Reload playlist')) + '">' + KODI.icon('arrows-rotate') + '</button>';
  const clear = d => d.action && d.items.length > 0 ? '<button class="tool" data-act="TileClear" data-confirm="' + esc(T('Clear playlist') + '?') + '"' + (d.online ? '' : ' disabled') + '>' + esc(T('Clear')) + '</button>' : '';
  const offline = d => d.online ? '' : '<span class="badge error">' + esc(T('Kodi unreachable')) + '</span>';
  // Position des laufenden Titels; ohne laufenden Titel nur die Anzahl
  const count = d => d.position > 0 ? d.position + ' / ' + d.items.length : String(d.items.length);

  KODI.render = (d, size) => {
    d.items = d.items || [];
    const cur = d.items[d.position - 1];
    if (size === 'mini') {
      return '<div class="kpi"><div class="big">' + (d.position > 0 ? d.position + '<small> / ' + d.items.length + '</small>' : d.items.length) + '</div>' +
        '<div class="sub">' + esc(d.online ? (cur ? cur.t : T('Titles')) : T('Kodi unreachable')) + '</div></div>';
    }
    if (size === 'compact') {
      return '<div class="kpi"><div class="info">' + (cur && cur.s ? '<div class="l2">' + esc(cur.s) + '</div>' : '') +
        '<div class="l1">' + esc(cur ? cur.t : T('Nothing is playing')) + '</div></div>' +
        '<div class="sub">' + count(d) + ' ' + esc(T('Titles')) + '</div>' + offline(d) + '</div>';
    }
    const total = d.items.reduce((sum, item) => sum + item.d, 0);
    return (size === 'narrow' ? '' : '<div class="ghead">' + KODI.limitSelect('playlist', d.items.length) + KODI.search('playlist') + clear(d) + reload(d) + '</div>') + list(d) +
      '<div class="meta"><span>' + count(d) + ' ' + esc(T('Titles')) + '</span>' + offline(d) + '<span>' + (total > 0 ? KODI.time(total) : '') + '</span></div>';
  };

  // Nur die Position hat sich geändert: ohne erneutes Senden der ganzen Liste
  KODI.onMessage = msg => {
    if (msg.type === 'position') KODI.data.position = msg.position;
  };

  // Beim Titelwechsel zum laufenden Titel scrollen, sonst die Scrollposition des Nutzers behalten
  let shown = null;
  KODI.afterRender = app => {
    const key = KODI.size + '|' + KODI.data.position;
    if (key === shown) return;
    shown = key;
    const el = app.querySelector('.list'), now = app.querySelector('.row.now');
    if (el && now) el.scrollTop = Math.max(0, now.offsetTop - el.offsetTop - (el.clientHeight - now.offsetHeight) / 2);
  };
})();
