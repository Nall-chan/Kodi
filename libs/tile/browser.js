/* Kodi – Kachel zum Durchsuchen (Audio-Datenbank, Video-Datenbank, Dateien). Das Skript des Moduls ruft
   KODI.browser({count, tabs, icons}) auf: count() = Text zur Anzahl, tabs() = [[Ansicht, Text], …], icons = Symbol je Art.
   Daten der Instanz: online, count (Anzahl für die kleinste Kachel), rev (ändert sich, wenn die Ansicht neu zu lesen ist).
   Jede Ebene ist ein Eintrag in stack. Die Kachel fordert Seiten an (TileBrowse) und übernimmt nur Antworten (page), die zu
   ihrer offenen Anfrage passen: Nachrichten der Instanz erhalten alle geöffneten Kacheln.
   Die Visu lädt die Kachel beim Maximieren und beim Zurück neu. Pfad, Suche und Scrollposition stehen deshalb in
   sessionStorage (je Instanz) und werden beim Laden wiederhergestellt; der Reiter bleibt dauerhaft in localStorage. */
(function () {
  'use strict';
  const KODI = window.KODI;
  if (!KODI) return;
  const T = KODI.T, esc = KODI.esc;
  // Seite, größte Anfrage beim Neulesen, Abstand zum Listenende für die nächste Seite (Kodi braucht bei großen Datenbanken
  // mehrere Sekunden je Seite), Pause vor der Suche, Wartezeit auf eine Antwort
  const PAGE = 50, MAX = 500, AHEAD = 1500, TYPING = 700, TIMEOUT = 30000, FLASH = 700;
  let mod = null, stack = [], rev = null, drawn = null, typing = 0;
  const tabKey = () => 'kodi.' + KODI.cfg.instance + '.browse.tab';
  const stateKey = () => 'kodi.' + KODI.cfg.instance + '.browse.state';
  const frame = () => stack[stack.length - 1];
  // want/restore: Anzahl der Einträge und Scrollposition, die nach dem Neuladen der Kachel wiederherzustellen sind
  const open = (v, id, title) => ({ v: v, id: id, title: title, q: '', rows: [], total: 0, scroll: 0, stale: true, pending: null, error: false, reload: 0, want: 0, restore: null });
  let saving = 0;
  function save() {
    clearTimeout(saving);
    saving = 0;
    try {
      sessionStorage.setItem(stateKey(), JSON.stringify(stack.map(x => ({
        v: x.v, id: x.id, title: x.title, q: x.q, scroll: Math.round(x.restore !== null ? x.restore : x.scroll), n: Math.max(x.rows.length, x.want)
      }))));
    } catch (e) { /* ohne Speicher */ }
  }
  // Gemerkten Pfad lesen; passt er nicht zu den Reitern des Moduls, gilt er nicht
  function load(tabs) {
    try {
      const list = JSON.parse(sessionStorage.getItem(stateKey()) || 'null');
      if (!Array.isArray(list) || list.length === 0 || !tabs.includes(list[0].v) || list[0].id !== '') return null;
      if (!list.every(x => x && [x.v, x.id, x.title, x.q].every(s => typeof s === 'string'))) return null;
      return list.map(x => Object.assign(open(x.v, x.id, x.title), { q: x.q, want: Math.min(MAX, Number(x.n) || 0), restore: Number(x.scroll) || 0 }));
    } catch (e) {
      return null;
    }
  }

  KODI.browser = options => {
    mod = options;
    let tab = '';
    try { tab = localStorage.getItem(tabKey()) || ''; } catch (e) { /* ohne Speicher */ }
    const tabs = mod.tabs().map(t => t[0]);
    stack = load(tabs) || [open(tabs.includes(tab) ? tab : tabs[0], '', '')];
  };

  function drop(f) {
    if (f.pending) clearTimeout(f.pending.timer);
    f.pending = null;
  }
  function request(f, s, n) {
    const p = f.pending = { s: s, n: n, q: f.q };
    p.timer = setTimeout(() => {
      if (f.pending !== p) return;
      f.pending = null;
      f.stale = false;
      f.error = true;
      KODI.draw();
    }, TIMEOUT);
    KODI.act('TileBrowse', JSON.stringify({ v: f.v, id: f.id, q: f.q, s: s, n: n }));
  }
  // Fehlt der offenen Ebene etwas, anfordern
  function sync() {
    const f = frame();
    if (!KODI.data.online || KODI.size === 'mini' || f.pending) return false;
    if (f.stale) {
      request(f, 0, Math.min(MAX, Math.max(PAGE, f.rows.length, f.want)));
      return true;
    }
    const list = document.querySelector('.list');
    if (!f.error && f.rows.length < f.total && list && list.scrollHeight - list.scrollTop - list.clientHeight < AHEAD) {
      request(f, f.rows.length, PAGE);
      return true;
    }
    return false;
  }

  KODI.onMessage = msg => {
    if (msg.type !== 'page') return false;
    const f = stack.find(x => x.pending && x.v === msg.v && x.id === msg.id && x.pending.q === msg.q && x.pending.s === msg.s && x.pending.n === msg.n);
    if (!f) return false;
    drop(f);
    f.stale = false;
    f.error = msg.error === true;
    if (msg.gone) {
      // Das Modul kennt den Ordner nicht mehr: zurück zur obersten Ebene
      stack = [stack[0]];
      if (f === stack[0]) f.error = true; else stack[0].stale = true;
    } else if (!f.error) {
      f.rows = msg.s === 0 ? msg.items : f.rows.concat(msg.items);
      f.total = msg.items.length === 0 ? f.rows.length : msg.total;
      f.want = 0;
    }
    save();
    return f === frame() || msg.gone === true;
  };

  KODI.handlers.tab = el => {
    if (stack.length === 1 && frame().v === el.dataset.v) return;
    stack.forEach(drop);
    stack = [open(el.dataset.v, '', '')];
    try { localStorage.setItem(tabKey(), el.dataset.v); } catch (e) { /* ohne Speicher */ }
    save();
    KODI.draw();
  };
  KODI.handlers.open = el => {
    const item = frame().rows[Number(el.dataset.i)];
    if (!item) return;
    stack.push(open(item.open, item.id, item.t));
    save();
    KODI.draw();
  };
  // Abspielen ersetzt die Playlist in Kodi, deshalb vorher fragen
  KODI.handlers.play = (el, e, run) => {
    const item = frame().rows[Number(el.dataset.i)];
    if (!item) return;
    const queue = el.parentNode.querySelector('[data-act="TileQueue"]'), value = JSON.parse(el.dataset.value);
    const choices = [[T('Play'), 'primary', run]];
    if (queue) choices.unshift([T('Append'), '', () => KODI.act('TileQueue', value)]);
    KODI.ask(item.t, choices);
  };
  KODI.handlers.back = () => {
    if (stack.length < 2) return;
    drop(stack.pop());
    save();
    KODI.draw();
  };
  // Klick auf einen Teil des Pfads
  KODI.handlers.level = el => {
    const depth = Number(el.dataset.i) + 1;
    if (!(depth >= 1 && depth < stack.length)) return;
    stack.splice(depth).forEach(drop);
    save();
    KODI.draw();
  };
  KODI.handlers.reload = () => {
    const f = frame();
    drop(f);
    f.stale = true;
    f.error = false;
    // Das Symbol leuchtet mindestens kurz auf, auch wenn die Antwort sofort kommt
    f.reload = Date.now() + FLASH;
    setTimeout(KODI.draw, FLASH + 20);
    KODI.draw();
  };
  const app = document.getElementById('app');
  app.addEventListener('input', e => {
    if (!e.target.closest('[data-search="browse"]')) return;
    const f = frame(), q = e.target.value;
    clearTimeout(typing);
    typing = setTimeout(() => {
      if (f !== frame() || f.q === q.trim()) return;
      drop(f);
      Object.assign(f, { q: q.trim(), rows: [], total: 0, scroll: 0, stale: true, error: false, want: 0, restore: null });
      save();
      KODI.draw();
    }, TYPING);
  });
  // scroll steigt nicht auf, daher in der Capture-Phase
  app.addEventListener('scroll', e => {
    if (!e.target.classList || !e.target.classList.contains('list') || !stack.length) return;
    const f = frame();
    f.scroll = e.target.scrollTop;
    // Solange die gemerkte Position noch aussteht, zählt die der leeren Liste nicht
    if (f.restore === null && !saving) saving = setTimeout(save, 300);
    sync();
  }, true);

  function row(d, item, i) {
    const info = [item.s || '', item.n > 0 ? item.n + ' ' + T(item.n === 1 ? 'Episode' : 'Episodes') : ''].filter(s => s !== '').join(' · ');
    const value = KODI.val(JSON.stringify([item.k, item.id]));
    const off = d.online ? '' : ' disabled';
    return '<div class="row item"><button class="open" ' + (item.open ? 'data-on="open" data-i="' + i + '"' : 'data-on="play" data-act="TileStart" data-i="' + i + '" data-value="' + value + '"') + off + '>' +
      (item.no > 0 ? '<span class="num">' + item.no + '</span>' : '') + KODI.cover(item.img, mod.icons[item.k]) +
      '<span class="main"><span class="l1">' + esc(item.t) + '</span>' + (info ? '<span class="l2">' + esc(info) + '</span>' : '') + '</span>' +
      (item.d > 0 ? '<span class="side">' + KODI.time(item.d) + '</span>' : item.open ? '<span class="side">' + KODI.icon('chevron-right') + '</span>' : '') + '</button>' +
      (item.queue ? '<button class="tool" data-act="TileQueue" data-value="' + value + '" title="' + esc(T('Add to playlist')) + '"' + off + '>' + KODI.icon('plus') + '</button>' : '') + '</div>';
  }
  function list(d, f) {
    let head = '';
    const rows = f.rows.map((item, i) => {
      const h = item.h && item.h !== head ? '<div class="ghead">' + esc(T(item.h)) + '</div>' : '';
      head = item.h || head;
      return h + row(d, item, i);
    }).join('');
    const loading = d.online && (f.stale || f.pending) && (f.rows.length === 0 || (f.pending && f.pending.s > 0));
    const text = f.error ? T('Could not be loaded') : loading ? T('Loading …') : f.rows.length > 0 || !d.online ? '' : f.q ? T('No matches') : T('No entries');
    return '<div class="list' + (d.online ? '' : ' offline') + '">' + rows + (text ? '<div class="empty">' + esc(text) + '</div>' : '') + '</div>';
  }

  // Pfad: Ansicht › geöffnete Ebenen, alle bis auf die letzte lassen sich anklicken
  function path() {
    const view = mod.tabs().find(t => t[0] === stack[0].v), last = stack.length - 1;
    return '<span class="crumb">' + stack.map((x, i) => {
      const title = esc(i === 0 ? view[1] : x.title);
      return i === last ? '<span class="here" title="' + title + '">' + title + '</span>' : '<button data-on="level" data-i="' + i + '" title="' + title + '">' + title + '</button><span class="sep">›</span>';
    }).join('') + '</span>';
  }

  KODI.render = (d, size) => {
    const offline = d.online ? '' : '<span class="badge error">' + esc(T('Kodi unreachable')) + '</span>';
    if (size === 'mini') {
      return '<div class="kpi"><div class="big">' + (typeof d.count === 'number' ? d.count : '–') + '</div><div class="sub">' + esc(d.online ? mod.count() : T('Kodi unreachable')) + '</div></div>';
    }
    if (d.rev !== rev) {
      rev = d.rev;
      stack.forEach(x => {
        drop(x);
        x.stale = true;
        x.error = false;
      });
    }
    const f = frame(), wide = size !== 'compact';
    if (!wide && f.q !== '') {
      // Ohne sichtbares Suchfeld wäre die Suche weder erkennbar noch zu löschen
      drop(f);
      Object.assign(f, { q: '', rows: [], total: 0, stale: true, want: 0, restore: null });
    }
    if (drawn !== f) KODI.setSearch('browse', f.q);
    const left = stack.length > 1
      ? '<button class="tool" data-on="back" title="' + esc(T('Back')) + '">' + KODI.icon('arrow-left') + '</button>' + path()
      : '<div class="seg">' + mod.tabs().map(t => '<button data-on="tab" data-v="' + t[0] + '"' + (t[0] === f.v ? ' class="on"' : '') + '>' + esc(t[1]) + '</button>').join('') + '</div>';
    const busy = Date.now() < f.reload || (f.reload > 0 && (f.stale || f.pending !== null));
    if (!busy) f.reload = 0;
    const right = !wide ? '' : KODI.search('browse') + '<button class="tool' + (busy ? ' busy' : '') + '" data-on="reload"' + (d.online ? '' : ' disabled') + ' title="' + esc(T('Reload')) + '">' + KODI.icon('arrows-rotate') + '</button>';
    return '<div class="ghead browse">' + left + right + '</div>' + (wide ? '' : offline) + list(d, f) +
      (wide ? '<div class="meta"><span>' + (f.total > 0 ? f.total + ' ' + esc(T(f.total === 1 ? 'Entry' : 'Entries')) : '&nbsp;') + '</span>' + offline + '</div>' : '');
  };

  KODI.afterRender = () => {
    if (KODI.size === 'mini') return;
    const f = frame(), el = app.querySelector('.list');
    if (drawn !== f && el) el.scrollTop = f.scroll;
    drawn = f;
    // Gemerkte Position erst setzen, wenn die Einträge da sind
    if (f.restore !== null && el && !f.stale && !f.pending) {
      el.scrollTop = f.restore;
      f.scroll = el.scrollTop;
      f.restore = null;
    }
    const empty = f.rows.length > 0 && !f.stale;
    // Beim Nachladen einer Seite erscheint der Hinweis am Listenende
    if (sync() && empty && el && !el.querySelector('.empty')) el.insertAdjacentHTML('beforeend', '<div class="empty">' + esc(T('Loading …')) + '</div>');
  };
})();
