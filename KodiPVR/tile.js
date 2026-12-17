/* Kachel für TV und Radio: Senderliste mit laufender und folgender Sendung, ein Klick schaltet um; dazu die Aufnahmen.
   Daten: online (PVR bereit), state (offline|waiting|failed|none|ready), channel (ID des laufenden Senders, 0 = keiner),
   record/scan (Aufnahme bzw. Sendersuche bedienbar), scanning,
   channels [{id, type: tv|radio, no: Nummer, name, img: Kennung des Logos, rec: wird aufgenommen, now, next}],
   recordings [{id, name, channel, start, length: Dauer in Sekunden, img}]
   now/next: {t: Titel, s: Beginn, e: Ende} oder null, Zeiten als Unix-Zeitstempel */
(function () {
  'use strict';
  const KODI = window.KODI;
  if (!KODI) return;
  const T = KODI.T, esc = KODI.esc;
  const STATES = { offline: 'Kodi unreachable', waiting: 'TV and radio are starting', failed: 'PVR not ready', none: 'No active PVR addon' };

  const clock = ts => new Date(ts * 1000).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  const day = ts => new Date(ts * 1000).toLocaleDateString([], { day: '2-digit', month: '2-digit', year: 'numeric' });
  // Laufende und folgende Sendung zum jetzigen Zeitpunkt. Das Modul liest das Programm nur alle 15 Minuten,
  // den Wechsel zur nächsten Sendung zeigt die Kachel selbst.
  const program = c => {
    const t = Date.now() / 1000, list = [c.now, c.next].filter(p => p && p.e > t);
    return list.length > 0 && list[0].s > t ? { now: null, next: list[0] } : { now: list[0] || null, next: list[1] || null };
  };
  const progress = p => Math.max(0, Math.min(100, (Date.now() / 1000 - p.s) / (p.e - p.s) * 100)).toFixed(1);

  const row = (d, kind, id, group, text, now, inner) => '<button class="row' + (now ? ' now' : '') + '" data-act="TileStart" data-value="' +
    KODI.val(JSON.stringify([kind, id])) + '" data-group="' + group + '" data-text="' + esc(text.toLowerCase()) + '"' + (d.online ? '' : ' disabled') + '>' + inner + '</button>';
  const channel = (d, c, wide) => {
    const p = program(c);
    return row(d, 'channel', c.id, c.type, [c.no, c.name, p.now ? p.now.t : '', wide && p.next ? p.next.t : ''].join(' '), c.id === d.channel,
      (c.no > 0 ? '<span class="num">' + c.no + '</span>' : '') + KODI.cover(c.img, c.type === 'radio' ? 'radio' : 'tv') +
      '<span class="main"><span class="l1">' + esc(c.name) + (c.rec ? ' <span class="rec" title="' + esc(T('Recording is in progress')) + '">' + KODI.icon('circle-dot') + '</span>' : '') + '</span>' +
      (p.now ? '<span class="l2">' + esc(p.now.t) + '</span><span class="bar"><i style="width:' + progress(p.now) + '%"></i></span>' : '') + '</span>' +
      (wide && d.epg ? '<span class="main next">' + (p.next ? '<span class="l2">' + esc(T('Up next')) + ' · ' + clock(p.next.s) + '</span><span class="l2">' + esc(p.next.t) + '</span>' : '') + '</span>' : ''));
  };
  const recording = (d, r) => {
    const info = [r.channel, r.start > 0 ? day(r.start) + ' ' + clock(r.start) : ''].filter(s => s !== '').join(' · ');
    return row(d, 'recording', r.id, 'recording', r.name + ' ' + info, false, KODI.cover(r.img, 'film') +
      '<span class="main"><span class="l1">' + esc(r.name) + '</span>' + (info ? '<span class="l2">' + esc(info) + '</span>' : '') + '</span>' +
      (r.length > 0 ? '<span class="side">' + KODI.time(r.length) + '</span>' : ''));
  };
  // Arten, die es in Kodi gibt: [Gruppe, Überschrift, HTML der Einträge]
  const kinds = (d, wide) => [
    ['tv', T('TV'), d.channels.filter(c => c.type === 'tv').map(c => channel(d, c, wide))],
    ['radio', T('Radio'), d.channels.filter(c => c.type === 'radio').map(c => channel(d, c, wide))],
    ['recording', T('Recordings'), d.recordings.map(r => recording(d, r))]
  ].filter(k => k[2].length > 0);
  // Ohne Auswahl (kleine Kachel) trennen Überschriften die Arten
  const list = (d, all, heads) => '<div class="list' + (d.online ? '' : ' offline') + '" data-list="pvr">' + (all.length === 0
    ? '<div class="empty">' + esc(T('No channels')) + '</div>'
    : all.map(k => (heads && all.length > 1 ? '<div class="ghead">' + esc(k[1]) + '</div>' : '') + k[2].join('')).join('') +
      '<div class="empty" data-none hidden>' + esc(T('No matches')) + '</div>') + '</div>';

  const badge = d => (STATES[d.state] ? '<span class="badge' + (d.state === 'waiting' ? '' : ' error') + '">' + esc(T(STATES[d.state])) + '</span>' : '') +
    (d.online && d.scanning ? '<span class="badge">' + esc(T('Channel search active')) + '</span>' : '');
  const tool = (d, act, icon, text, more) => '<button class="tool" data-act="' + act + '" title="' + esc(text) + '"' + (more || '') + (d.online ? '' : ' disabled') + '>' + KODI.icon(icon) + '</button>';
  const scan = d => d.scan && !d.scanning ? tool(d, 'TileScan', 'satellite-dish', T('Start channel search'), ' data-confirm="' + esc(T('Start channel search')) + '?"') : '';
  // Aufnahme des laufenden Senders
  const record = (d, cur) => !d.record || !cur ? '' : '<button class="tool" data-act="TileRecord" data-value="' + !cur.rec + '"' + (d.online ? '' : ' disabled') + '>' +
    '<span class="rec">' + KODI.icon(cur.rec ? 'circle-stop' : 'circle-dot') + '</span> ' + esc(T(cur.rec ? 'Stop recording' : 'Record')) + '</button>';

  KODI.render = (d, size) => {
    d.channels = d.channels || [];
    d.recordings = d.recordings || [];
    d.epg = d.channels.some(c => c.now || c.next);
    const cur = d.channels.find(c => c.id === d.channel);
    if (size === 'mini') {
      const now = cur ? program(cur).now : null;
      return '<div class="kpi"><div class="big">' + (cur && cur.no > 0 ? cur.no : d.channels.length) + '</div><div class="sub">' +
        esc(STATES[d.state] ? T(STATES[d.state]) : cur ? (now ? cur.name + ': ' + now.t : cur.name) : T('Channels')) + '</div></div>';
    }
    if (size === 'compact') {
      return badge(d) + list(d, kinds(d, false), true);
    }
    const all = kinds(d, true);
    return '<div class="ghead">' + (all.length > 1 ? KODI.chips('pvr', all.map(k => [k[0], k[1]])) : '') + KODI.search('pvr') + scan(d) +
      // Auch nach vergeblichem Warten auf TV/Radio bedienbar
      tool({ online: d.online || d.state === 'failed' }, 'TileRefresh', 'arrows-rotate', T('Reload channels')) + '</div>' + list(d, all, false) +
      '<div class="meta"><span>' + (cur ? esc(T('Now playing')) + ': ' + esc(cur.name) : d.channels.length + ' ' + esc(T('Channels'))) + '</span>' + badge(d) + record(d, cur) + '</div>';
  };

  // Nur der laufende Sender hat sich geändert: ohne erneutes Senden der ganzen Liste
  KODI.onMessage = msg => {
    if (msg.type !== 'channel' || KODI.data.channel === msg.id) return false;
    KODI.data.channel = msg.id;
  };

  // Beim Umschalten zum laufenden Sender scrollen, sonst die Scrollposition des Nutzers behalten
  let shown = null;
  KODI.afterRender = app => {
    const key = KODI.size + '|' + KODI.data.channel;
    if (key === shown) return;
    const el = app.querySelector('.list'), now = app.querySelector('.row.now:not([hidden])');
    if (!el) return;
    shown = key;
    if (now) el.scrollTop = Math.max(0, now.offsetTop - el.offsetTop - (el.clientHeight - now.offsetHeight) / 2);
  };

  // Balken und laufende Sendung nachführen
  setInterval(() => { if (KODI.data.epg) KODI.draw(); }, 30000);
})();
