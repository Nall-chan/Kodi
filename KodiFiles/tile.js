/* Kachel der Dateien: Quelle → Ordner → Datei (gemeinsames Skript: libs/tile/browser.js) */
(function () {
  'use strict';
  const KODI = window.KODI;
  if (!KODI) return;
  const T = KODI.T;
  KODI.browser({
    count: () => T('Sources'),
    tabs: () => [['video', T('Video')], ['music', T('Music')], ['pictures', T('Pictures')]],
    icons: { folder: 'folder', video: 'film', music: 'music', pictures: 'image' }
  });
})();
