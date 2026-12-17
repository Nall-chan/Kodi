/* Kachel der Audio-Datenbank: Künstler → Alben → Titel (gemeinsames Skript: libs/tile/browser.js) */
(function () {
  'use strict';
  const KODI = window.KODI;
  if (!KODI) return;
  const T = KODI.T;
  KODI.browser({
    count: () => T('Albums'),
    tabs: () => [['artists', T('Artists')], ['albums', T('Albums')], ['recent', T('Recently added')]],
    icons: { artist: 'microphone', album: 'compact-disc', song: 'music' }
  });
})();
