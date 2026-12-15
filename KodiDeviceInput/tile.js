/* Kachel der Fernbedienung. Kurzer Druck sendet die Taste einmal, Pfeile und Lautstärke wiederholen beim Halten.
   Daten: online, pvr (Programm +/−), power (Instanz zum Einschalten ausgewählt),
   input (null oder {title, type, value}: Kodi erwartet eine Eingabe)
   Größen: mini Steuerkreuz mit Zurück und Home; compact zusätzlich Lautstärke und Menüs daneben; tall alles untereinander */
(function () {
  'use strict';
  const KODI = window.KODI;
  if (!KODI) return;
  const T = KODI.T, esc = KODI.esc;
  // Unter 450 px bliebe neben den Tastenreihen zu wenig Platz für das Steuerkreuz
  KODI.stage = (w, h) => (w < 250 || h < 160) ? 'mini' : h >= 450 ? 'tall' : 'compact';

  const key = (d, name, icon, title, options) => {
    const o = options || {};
    return '<button class="key' + (o.cls ? ' ' + o.cls : '') + '" data-on="key" data-key="' + name + '"' + (o.repeat ? ' data-repeat' : '') +
      (d.online ? '' : ' disabled') + ' title="' + esc(title) + '">' + (icon ? KODI.icon(icon) : '') + (o.text ? '<span>' + esc(o.text) + '</span>' : '') + '</button>';
  };
  const HOLD = { repeat: true };
  const home = d => key(d, 'home', 'house', T('Home'), { cls: 'plain' });
  const cross = (d, withHome) => '<div class="pad"><div class="cross">' +
    '<i></i>' + key(d, 'up', 'chevron-up', T('Up'), HOLD) + '<i></i>' +
    key(d, 'left', 'chevron-left', T('Left'), HOLD) + key(d, 'select', '', T('OK'), { cls: 'ok', text: T('OK') }) + key(d, 'right', 'chevron-right', T('Right'), HOLD) +
    key(d, 'back', 'arrow-left', T('Back'), { cls: 'plain' }) + key(d, 'down', 'chevron-down', T('Down'), HOLD) + (withHome ? home(d) : '<i></i>') +
    '</div></div>';
  const menus = d => key(d, 'contextmenu', 'bars', T('Context menu')) + key(d, 'info', 'circle-info', T('Info')) + key(d, 'osd', 'sliders', T('Playback menu'));
  const louder = d => key(d, 'volumeup', 'volume-high', T('Louder'), HOLD);
  const quieter = d => key(d, 'volumedown', 'volume-low', T('Quieter'), HOLD);
  // Läuft Kodi, öffnet die Taste sein Ausschaltmenü, sonst schaltet die ausgewählte Instanz ein
  const power = d => d.online || !d.power ? key(d, 'power', 'power-off', T('Shutdown menu'), { cls: 'power' })
    : '<button class="key power" data-act="TilePower" data-value="true" title="' + esc(T('Switch on')) + '">' + KODI.icon('power-off') + '</button>';
  const offline = d => d.online ? '' : '<span class="badge error">' + esc(T('Kodi unreachable')) + '</span>';

  // Texteingabe, nur solange Kodi eine Eingabe erwartet. Der Entwurf bleibt beim Neuzeichnen erhalten.
  let draft = null, typing = false, asked = '';
  const NUMERIC = ['number', 'numericpassword', 'seconds'];
  const text = d => {
    if (!d.input || !d.online) {
      draft = null;
      typing = false;
      asked = '';
      return '';
    }
    const now = JSON.stringify(d.input);
    if (now !== asked) {
      asked = now;
      draft = d.input.value || '';
    }
    const secret = d.input.type === 'password' || d.input.type === 'numericpassword';
    return '<div class="textrow"><input data-draft type="' + (secret ? 'password' : 'text') + '" autocomplete="off"' +
      (NUMERIC.includes(d.input.type) ? ' inputmode="numeric"' : '') + ' placeholder="' + esc(d.input.title || T('Enter text')) + '" title="' + esc(d.input.title || T('Enter text')) +
      '" value="' + esc(draft) + '"><button class="tool primary" data-on="text">' + esc(T('Send')) + '</button></div>';
  };

  KODI.render = (d, size) => {
    if (size === 'mini') {
      return '<div class="remote">' + cross(d, true) + '</div>';
    }
    if (size === 'compact') {
      return '<div class="remote">' + offline(d) + text(d) + '<div class="flanks"><div class="flank">' + louder(d) + quieter(d) + '</div>' + cross(d, true) +
        '<div class="flank">' + menus(d) + '</div></div></div>';
    }
    return '<div class="remote tall">' + offline(d) +
      '<div class="keys">' + power(d) + key(d, 'home', 'house', T('Home')) + menus(d) + '</div>' + text(d) + cross(d, false) +
      '<div class="keys">' + quieter(d) + key(d, 'mute', 'volume-xmark', T('Mute')) + louder(d) +
        (d.pvr ? key(d, 'channeldown', '', T('Previous channel'), { text: 'P−', repeat: true }) + key(d, 'channelup', '', T('Next channel'), { text: 'P+', repeat: true }) : '') + '</div>' +
      '<div class="keys">' + key(d, 'skipprevious', 'backward-step', T('Previous title')) + key(d, 'stepback', 'backward', T('Step back')) +
        key(d, 'playpause', 'play-pause', T('Play/Pause')) + key(d, 'stop', 'stop', T('Stop')) +
        key(d, 'stepforward', 'forward', T('Step forward')) + key(d, 'skipnext', 'forward-step', T('Next title')) + '</div>' +
      '<div class="keys quick">' + key(d, 'movies', 'film', T('Movies'), { text: T('Movies') }) + key(d, 'tvshows', 'tv', T('TV shows'), { text: T('TV shows') }) +
        key(d, 'music', 'music', T('Music'), { text: T('Music') }) + key(d, 'favorites', 'star', T('Favorites'), { text: T('Favorites') }) + '</div></div>';
  };
  KODI.afterRender = app => {
    const field = app.querySelector('[data-draft]');
    if (field && typing) {
      field.focus();
      field.setSelectionRange(field.value.length, field.value.length);
    }
  };

  // Die Instanz bestätigt jede Taste. Wiederholt wird erst nach der Bestätigung, sonst liefe Kodi nach dem Loslassen weiter.
  const ANSWER = 1000, DELAY = 400, INTERVAL = 120;
  let sent = 0, timer = 0, held = false;
  const busy = () => sent !== 0 && Date.now() - sent < ANSWER;
  const send = name => {
    sent = Date.now();
    KODI.act('TileKey', name);
  };
  KODI.onMessage = msg => {
    if (msg.type === 'key') sent = 0;
    return false;
  };
  const release = () => {
    clearTimeout(timer);
    timer = 0;
  };
  const app = document.getElementById('app');
  app.addEventListener('pointerdown', e => {
    release();
    held = false;
    const el = e.target.closest('[data-repeat]');
    if (!el || el.disabled || e.button !== 0) return;
    const name = el.dataset.key;
    const tick = () => {
      held = true;
      if (!KODI.data.online) return;
      if (!busy()) send(name);
      timer = setTimeout(tick, INTERVAL);
    };
    timer = setTimeout(tick, DELAY);
  });
  ['pointerup', 'pointercancel', 'blur'].forEach(name => window.addEventListener(name, release));
  document.addEventListener('visibilitychange', release);
  app.addEventListener('pointerout', e => {
    if (e.target.closest('[data-repeat]') && !(e.relatedTarget && e.relatedTarget.closest && e.relatedTarget.closest('[data-repeat]') === e.target.closest('[data-repeat]'))) release();
  });
  // Langer Druck auf dem Handy: kein Kontextmenü des Browsers
  app.addEventListener('contextmenu', e => {
    if (e.target.closest('.key')) e.preventDefault();
  });
  KODI.handlers.key = (el, e) => {
    if (held) {
      held = false;
      return;
    }
    send(el.dataset.key);
    // Nach einem Mausklick gehört die Eingabetaste wieder OK und nicht der angeklickten Schaltfläche
    if (e.detail > 0) el.blur();
  };

  // Tastatur am PC, nur wenn die Kachel alles zeigt (maximiert oder hoch) und den Fokus hat
  const KEYS = { ArrowUp: 'up', ArrowDown: 'down', ArrowLeft: 'left', ArrowRight: 'right', Enter: 'select', Escape: 'back' };
  document.addEventListener('keydown', e => {
    const name = KEYS[e.key], focus = document.activeElement;
    if (!name || KODI.size !== 'tall' || !KODI.data.online || e.ctrlKey || e.altKey || e.metaKey || e.shiftKey) return;
    if (app.querySelector('.dialog') || (focus && focus.matches('input, select'))) return;
    if (e.key === 'Enter' && focus && focus.matches('button')) return;
    e.preventDefault();
    if (e.repeat && (busy() || !e.key.startsWith('Arrow'))) return;
    send(name);
  });

  app.addEventListener('focusin', e => { if (e.target.matches('[data-draft]')) typing = true; });
  app.addEventListener('input', e => { if (e.target.matches('[data-draft]')) draft = e.target.value; });
  KODI.handlers.text = () => {
    const field = app.querySelector('[data-draft]');
    if (!field) return;
    typing = false;
    KODI.act('TileText', field.value);
  };
  app.addEventListener('keydown', e => {
    if (e.key === 'Enter' && e.target.matches('[data-draft]')) KODI.handlers.text();
  });
})();
