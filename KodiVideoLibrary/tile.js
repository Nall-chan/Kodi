/* Kachel der Video-Datenbank: Filme, Musikvideos und Serie → Staffel → Episode (gemeinsames Skript: libs/tile/browser.js) */
(function () {
  'use strict';
  const KODI = window.KODI;
  if (!KODI) return;
  const T = KODI.T;
  KODI.browser({
    count: () => T('Movies'),
    tabs: () => [['movies', T('Movies')], ['tvshows', T('TV shows')], ['musicvideos', T('Music videos')], ['recent', T('Recently added')]],
    icons: { movie: 'film', tvshow: 'tv', season: 'tv', episode: 'film', musicvideo: 'music' }
  });
})();
