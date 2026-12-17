<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/KodiClass.php';  // diverse Klassen

/**
 * KodiVideoLibrary Klasse für den Namespace VideoLibrary der KODI-API.
 * Erweitert KodiBase.
 *
 * @project       KodiVideoLibrary
 * @file          module.php
 * @package       Kodi
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       3.50
 * @example <b>Ohne</b>
 *
 * @todo Suche über WF einbauen. String und Int-Var für Text suche in Titel/Genre etc... Ergebnis als HTML-Tabelle.
 *
 * @property string $Namespace RPC-Namespace
 * @property array $Properties Alle Properties des RPC-Namespace
 * @property array $EpisodeItemList Alle Properties von Episoden
 * @property array $EpisodeItemListSmall Ein Teil der Properties von Episoden
 * @property array $MovieItemList Alle Properties von Filmen
 * @property array $SetItemList Alle Properties von Filmsets
 * @property array $SeasonItemList Alle Properties von Seasons
 * @property array $MusicVideoItemList Alle Properties von Musikvideos
 * @property array $TvShowItemList Alle Properties von TV-Serien
 * @property array $GenreItemList Alle Properties von Genres
 *
 */
class KodiVideoLibrary extends KodiBase
{
    use \KodiBase\TileBrowser;

    /** Felder, die Listen-Abfragen nicht anfordern (zu groß, z.B. alle Darsteller). Die Get*Details-Funktionen liefern sie weiterhin. */
    public const ListExcludedFields = ['cast', 'streamdetails', 'art'];

    protected static $Namespace = 'VideoLibrary';
    protected static $Properties = [];
    protected static $EpisodeItemList = [
        'title',
        'plot',
        'votes',
        'rating',
        'writer',
        'firstaired',
        'playcount',
        'runtime',
        'director',
        'productioncode',
        'season',
        'episode',
        'originaltitle',
        'showtitle',
        'cast',
        'streamdetails',
        'lastplayed',
        'fanart',
        'thumbnail',
        'file',
        'resume',
        'tvshowid',
        'dateadded',
        'uniqueid',
        'art'
    ];
    protected static $EpisodeItemListSmall = [
        'title',
        'playcount',
        'season',
        'episode',
        'originaltitle',
        'showtitle',
        'fanart',
        'thumbnail',
        'file',
        'tvshowid'
    ];
    protected static $MovieItemList = [
        'title',
        'genre',
        'year',
        'rating',
        'director',
        'trailer',
        'tagline',
        'plot',
        'plotoutline',
        'originaltitle',
        'lastplayed',
        'playcount',
        'writer',
        'studio',
        'mpaa',
        'cast',
        'country',
        'imdbnumber',
        'runtime',
        'set',
        'showlink',
        'streamdetails',
        'top250',
        'votes',
        'fanart',
        'thumbnail',
        'file',
        'sorttitle',
        'resume',
        'setid',
        'dateadded',
        'tag',
        'art'
    ];
    protected static $SetItemList = [
        'title',
        'playcount',
        'fanart',
        'thumbnail',
        'art'
    ];
    protected static $SeasonItemList = [
        'season',
        'showtitle',
        'playcount',
        'episode',
        'fanart',
        'thumbnail',
        'tvshowid',
        'watchedepisodes',
        'art',
        'userrating',
        'title'
    ];
    protected static $MusicVideoItemList = [
        'title',
        'playcount',
        'runtime',
        'director',
        'studio',
        'year',
        'plot',
        'album',
        'artist',
        'genre',
        'track',
        'streamdetails',
        'lastplayed',
        'fanart',
        'thumbnail',
        'file',
        'resume',
        'dateadded',
        'tag',
        'art'
    ];
    protected static $TvShowItemList = [
        'title',
        'genre',
        'year',
        'rating',
        'plot',
        'studio',
        'mpaa',
        'cast',
        'playcount',
        'episode',
        'imdbnumber',
        'premiered',
        'votes',
        'lastplayed',
        'fanart',
        'thumbnail',
        'file',
        'originaltitle',
        'sorttitle',
        'episodeguide',
        'season',
        'watchedepisodes',
        'dateadded',
        'tag',
        'art'
    ];
    protected static $GenreItemList = [
        'thumbnail',
        'title'
    ];

    /**
     * Interne Funktion des SDK.
     *
     * @access public
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyBoolean(KodiProperties::ShowDoScan, true);
        $this->RegisterPropertyBoolean(KodiProperties::ShowDoClean, true);
        $this->RegisterPropertyBoolean(KodiProperties::ShowScan, true);
        $this->RegisterPropertyBoolean(KodiProperties::ShowClean, true);
        $this->RegisterTileBrowser();
    }

    /**
     * Interne Funktion des SDK.
     *
     * @access public
     */
    public function ApplyChanges(): void
    {
        $Button = KodiPresentations::Button($this->Translate('Execute'));
        if ($this->ReadPropertyBoolean(KodiProperties::ShowDoScan)) {
            $this->RegisterVariableInteger(KodiVariables::DoScan, $this->Translate('Search for new / changed content'), $Button, 1);
            $this->EnableAction(KodiVariables::DoScan);
        } else {
            $this->UnregisterVariable(KodiVariables::DoScan);
        }

        if ($this->ReadPropertyBoolean(KodiProperties::ShowScan)) {
            $this->RegisterVariableBoolean(KodiVariables::Scan, $this->Translate('Database search in progress'), KodiPresentations::State($this->Translate('Off'), $this->Translate('On'), 'magnifying-glass'), 2);
        } else {
            $this->UnregisterVariable(KodiVariables::Scan);
        }

        if ($this->ReadPropertyBoolean(KodiProperties::ShowDoClean)) {
            $this->RegisterVariableInteger(KodiVariables::DoClean, $this->Translate('Clean up the database'), $Button, 3);
            $this->EnableAction(KodiVariables::DoClean);
        } else {
            $this->UnregisterVariable(KodiVariables::DoClean);
        }

        if ($this->ReadPropertyBoolean(KodiProperties::ShowClean)) {
            $this->RegisterVariableBoolean(KodiVariables::Clean, $this->Translate('Database cleanup in progress'), KodiPresentations::State($this->Translate('Off'), $this->Translate('On'), 'broom'), 4);
        } else {
            $this->UnregisterVariable(KodiVariables::Clean);
        }

        $this->UnregisterLegacyProfile(KodiProfiles::Action); // bis Version 3.12 genutzt
        $this->RegisterTile();
        parent::ApplyChanges();
    }

    ################## PUBLIC
    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_Clean'. Startet das bereinigen der Datenbank
     *
     * @access public
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function Clean(): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->Clean();
        $ret = $this->Send($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret === 'OK') {
            return true;
        }
        trigger_error($this->Translate('Error start cleaning'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_Export'. Exportiert die Video Datenbank.
     *
     * @access public
     * @param  string $Path Ziel-Verzeichnis für den Export in eine Datei. Leer = Export in einzelne Dateien bei den Medien.
     * @param bool $Overwrite Vorhandene Dateien überschreiben (nur bei leerem $Path).
     * @param bool $includeImages Bilder mit exportieren (nur bei leerem $Path).
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function Export(string $Path, bool $Overwrite, bool $includeImages): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        // Kodi kennt nur zwei Varianten: Export in eine Datei unter $Path oder in einzelne Dateien bei den Medien (overwrite/images).
        if ($Path != '') {
            $KodiData->Export(['options' => ['path' => $Path]]);
        } else {
            $KodiData->Export(['options' => ['overwrite' => $Overwrite, 'images' => $includeImages]]);
        }
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $ret === 'OK';
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_GetEpisodeDetails'. Liest die Eigenschaften eines Künstlers aus.
     *
     * @access public
     * @param  int $EpisodeId EpisodenID der zu lesenden Episode.
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetEpisodeDetails(int $EpisodeId): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetEpisodeDetails(['episodeid' => $EpisodeId, 'properties' => static::$EpisodeItemList]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $KodiData->ToArray($ret->episodedetails);
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_GetEpisodes'. Liest die Eigenschaften aller Songs aus.
     *
     * @access public
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetEpisodes(): false|array
    {
        return $this->GetFullList('GetEpisodes', static::$EpisodeItemListSmall, 'episodes', 'KODIVIDEOLIB_GetEpisodesEx');
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_GetEpisodesEx'. Liest eine Seite der Episoden (für große Bibliotheken).
     *
     * @access public
     * @param int $Start Index des ersten gelieferten Eintrags (beginnend bei 0).
     * @param int $Count Maximale Anzahl der gelieferten Einträge.
     * @return false|array Array mit 'total' (Gesamtzahl) und 'items' (Einträge) oder false bei Fehler.
     */
    public function GetEpisodesEx(int $Start, int $Count): false|array
    {
        return $this->GetListPage('GetEpisodes', static::$EpisodeItemListSmall, 'episodes', $Start, $Count);
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_GetGenres'. Liest die Eigenschaften aller Genres aus.
     *
     * @access public
     * @param string $Type Der Typ der zu suchenden Genres.
     *   enum["movie"=Filme, "tvshow"=Serien, "musicvideo"=Musikvideos]
     *    * @return array | bool Array mit den Daten oder false bei Fehlern.
     * @return false|array Die Daten als Array, im Fehlerfall false.
     */
    public function GetGenres(string $Type): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetGenres(['properties' => static::$GenreItemList, 'type' => $Type]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret->limits->total > 0) {
            return $KodiData->ToArray($ret->genres);
        }
        return [];
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_GetInProgressTVShows'. Liest die Eigenschaften aller angefangenen TV-Serien aus.
     *
     * @access public
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetInProgressTVShows(): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetInProgressTVShows(['properties' => $this->ListFields(static::$TvShowItemList)]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret->limits->total > 0) {
            return $KodiData->ToArray($ret->tvshows);
        }
        return [];
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_GetMovieDetails'. Liest die Eigenschaften eines Films aus.
     *
     * @access public
     * @param  int $MovieId MovieID des zu lesenden Films.
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetMovieDetails(int $MovieId): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetMovieDetails(['movieid' => $MovieId, 'properties' => static::$MovieItemList]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $KodiData->ToArray($ret->moviedetails);
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_GetMovies'. Liest die Eigenschaften aller Filme aus.
     *
     * @access public
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetMovies(): false|array
    {
        return $this->GetFullList('GetMovies', $this->ListFields(static::$MovieItemList), 'movies', 'KODIVIDEOLIB_GetMoviesEx');
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_GetMoviesEx'. Liest eine Seite der Filme (für große Bibliotheken).
     *
     * @access public
     * @param int $Start Index des ersten gelieferten Eintrags (beginnend bei 0).
     * @param int $Count Maximale Anzahl der gelieferten Einträge.
     * @return false|array Array mit 'total' (Gesamtzahl) und 'items' (Einträge) oder false bei Fehler.
     */
    public function GetMoviesEx(int $Start, int $Count): false|array
    {
        return $this->GetListPage('GetMovies', $this->ListFields(static::$MovieItemList), 'movies', $Start, $Count);
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_GetMovieSetDetails'. Liest die Eigenschaften eines Film-Sets aus.
     *
     * @access public
     * @param  int $SetId SetId des zu lesenden Film-Sets.
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetMovieSetDetails(int $SetId): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetMovieSetDetails(['setid' => $SetId, 'properties' => static::$SetItemList]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $KodiData->ToArray($ret->setdetails);
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_GetMovieSets'. Liest die Eigenschaften aller Film-Sets.
     *
     * @access public
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetMovieSets(): false|array
    {
        return $this->GetFullList('GetMovieSets', static::$SetItemList, 'sets', 'KODIVIDEOLIB_GetMovieSetsEx');
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_GetMovieSetsEx'. Liest eine Seite der Film-Sets (für große Bibliotheken).
     *
     * @access public
     * @param int $Start Index des ersten gelieferten Eintrags (beginnend bei 0).
     * @param int $Count Maximale Anzahl der gelieferten Einträge.
     * @return false|array Array mit 'total' (Gesamtzahl) und 'items' (Einträge) oder false bei Fehler.
     */
    public function GetMovieSetsEx(int $Start, int $Count): false|array
    {
        return $this->GetListPage('GetMovieSets', static::$SetItemList, 'sets', $Start, $Count);
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_GetMusicVideoDetails'. Liest die Eigenschaften eines Musikvideos aus.
     *
     * @access public
     * @param  int $MusicVideoId MusicVideoId des zu lesenden Musikvideos.
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetMusicVideoDetails(int $MusicVideoId): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetMusicVideoDetails(['musicvideoid' => $MusicVideoId, 'properties' => static::$MusicVideoItemList]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $KodiData->ToArray($ret->musicvideodetails);
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_GetMusicVideos'. Liest die Eigenschaften aller Musikvideos.
     *
     * @access public
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetMusicVideos(): false|array
    {
        return $this->GetFullList('GetMusicVideos', $this->ListFields(static::$MusicVideoItemList), 'musicvideos', 'KODIVIDEOLIB_GetMusicVideosEx');
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_GetMusicVideosEx'. Liest eine Seite der Musikvideos (für große Bibliotheken).
     *
     * @access public
     * @param int $Start Index des ersten gelieferten Eintrags (beginnend bei 0).
     * @param int $Count Maximale Anzahl der gelieferten Einträge.
     * @return false|array Array mit 'total' (Gesamtzahl) und 'items' (Einträge) oder false bei Fehler.
     */
    public function GetMusicVideosEx(int $Start, int $Count): false|array
    {
        return $this->GetListPage('GetMusicVideos', $this->ListFields(static::$MusicVideoItemList), 'musicvideos', $Start, $Count);
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_GetRecentlyAddedEpisodes'. Liest die Eigenschaften der zuletzt hinzugefügten Episoden aus.
     *
     * @access public
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetRecentlyAddedEpisodes(): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetRecentlyAddedEpisodes(['properties' => $this->ListFields(static::$EpisodeItemList)]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret->limits->total > 0) {
            return $KodiData->ToArray($ret->episodes);
        }
        return [];
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_GetRecentlyAddedMovies'. Liest die Eigenschaften der zuletzt hinzugefügten Filme aus.
     *
     * @access public
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetRecentlyAddedMovies(): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetRecentlyAddedMovies(['properties' => $this->ListFields(static::$MovieItemList)]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret->limits->total > 0) {
            return $KodiData->ToArray($ret->movies);
        }
        return [];
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_GetRecentlyAddedMusicVideos'. Liest die Eigenschaften der zuletzt hinzugefügten Filme aus.
     *
     * @access public
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetRecentlyAddedMusicVideos(): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetRecentlyAddedMusicVideos(['properties' => $this->ListFields(static::$MusicVideoItemList)]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret->limits->total > 0) {
            return $KodiData->ToArray($ret->musicvideos);
        }
        return [];
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_GetSeasonDetails'. Liest die Eigenschaften einer Staffel aus.
     *
     * @access public
     * @param  int $SeasonId SeasonId der zu lesenden Staffel (aus GetSeasons, nicht die Staffelnummer).
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetSeasonDetails(int $SeasonId): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetSeasonDetails(['seasonid' => $SeasonId, 'properties' => static::$SeasonItemList]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $KodiData->ToArray($ret->seasondetails);
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_GetSeasons'. Liest die Eigenschaften aller Staffeln einer TV-Serie aus.
     *
     * @access public
     * @param  int $TvShowId TvShowId der zu lesenden Serie.
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetSeasons(int $TvShowId): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetSeasons(['tvshowid' => $TvShowId, 'properties' => static::$SeasonItemList]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $KodiData->ToArray($ret->seasons);
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_GetTags'. Liest alle Tags eines Medientyps aus.
     *
     * @access public
     * @param string $Type Der Typ der Medien.
     *   enum["movie"=Filme, "tvshow"=Serien, "musicvideo"=Musikvideos]
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetTags(string $Type): false|array
    {
        if (!in_array($Type, ['movie', 'tvshow', 'musicvideo'], true)) {
            trigger_error(sprintf($this->Translate('Invalid type: %s'), $Type), E_USER_NOTICE);
            return false;
        }
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetTags(['type' => $Type, 'properties' => ['title']]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret->limits->total > 0) {
            return $KodiData->ToArray($ret->tags);
        }
        return [];
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_GetTVShowDetails'. Liest die Eigenschaften eines TV-Serie aus.
     *
     * @access public
     * @param  int $TvShowId TvShowId der zu lesenden TV-Serie.
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetTVShowDetails(int $TvShowId): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetTVShowDetails(['tvshowid' => $TvShowId, 'properties' => static::$TvShowItemList]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $KodiData->ToArray($ret->tvshowdetails);
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_GetTVShows'. Liest die Eigenschaften aller TV-Serien.
     *
     * @access public
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetTVShows(): false|array
    {
        return $this->GetFullList('GetTVShows', $this->ListFields(static::$TvShowItemList), 'tvshows', 'KODIVIDEOLIB_GetTVShowsEx');
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_GetTVShowsEx'. Liest eine Seite der TV-Serien (für große Bibliotheken).
     *
     * @access public
     * @param int $Start Index des ersten gelieferten Eintrags (beginnend bei 0).
     * @param int $Count Maximale Anzahl der gelieferten Einträge.
     * @return false|array Array mit 'total' (Gesamtzahl) und 'items' (Einträge) oder false bei Fehler.
     */
    public function GetTVShowsEx(int $Start, int $Count): false|array
    {
        return $this->GetListPage('GetTVShows', $this->ListFields(static::$TvShowItemList), 'tvshows', $Start, $Count);
    }

    /**
     * IPS-Instanz-Funktion 'KODIVIDEOLIB_Scan'. Startet das Scannen der Quellen für neue Einträge in der Datenbank.
     *
     * @access public
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function Scan(): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->Scan();
        $ret = $this->Send($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret === 'OK') {
            return true;
        }
        trigger_error($this->Translate('Error start scanning'), E_USER_NOTICE);
        return false;
    }

    ################## ActionHandler
    /**
     * Actionhandler der Statusvariablen. Interne SDK-Funktion.
     *
     * @access protected
     * @param string $Ident Der Ident der Statusvariable.
     * @param bool|float|int|string $Value Der angeforderte neue Wert.
     */
    protected function ActionHandler(string $Ident, mixed $Value): void
    {
        if ($this->ProcessTileAction($Ident, $Value)) {
            return;
        }
        switch ($Ident) {
            case 'doclean':
                $this->Clean();
                return;
            case 'doscan':
                $this->Scan();
                return;
            default:
                trigger_error($this->Translate('Invalid Ident.'), E_USER_NOTICE);
        }
    }

    /**
     * Dekodiert Events und Antworten von Kodi und setzt die Statusvariablen.
     *
     * @access protected
     * @param string $Method RPC-Funktion ohne Namespace.
     * @param mixed $KodiPayload Der zu dekodierende Datensatz als Objekt.
     */
    protected function Decode(string $Method, mixed $KodiPayload): void
    {
        $this->ProcessTileLibraryEvent($Method);
        switch ($Method) {
            case 'OnScanStarted':
                $this->SetValueBoolean(KodiVariables::Scan, true);
                break;
            case 'OnScanFinished':
                $this->SetValueBoolean(KodiVariables::Scan, false);
                break;
            case 'OnCleanStarted':
                $this->SetValueBoolean(KodiVariables::Clean, true);
                break;
            case 'OnUpdate':
            case 'OnExport':
            case 'OnRefresh':
                // Die Kachel wertet die Änderungen gesammelt aus (ProcessTileLibraryEvent)
                $this->SendDebug($Method, $KodiPayload, 0);
                break;
            case 'OnCleanFinished':
                $this->SetValueBoolean(KodiVariables::Clean, false);
                break;
        }
    }

    ################## TILE
    /**
     * Englische Texte der Kachel.
     *
     * @access protected
     * @return string[]
     */
    protected function GetTileTextKeys(): array
    {
        return array_merge(self::$TileBrowserTexts, ['Movies', 'TV shows', 'Music videos', 'Recently added']);
    }

    /**
     * Anzahl der Filme für die kleinste Kachel.
     *
     * @access protected
     * @return null|int Die Anzahl oder null bei Fehler.
     */
    protected function GetTileTotal(): ?int
    {
        return $this->GetTileList('GetMovies', 'movies', ['limits' => ['start' => 0, 'end' => 1]])['total'] ?? null;
    }

    /**
     * Liefert eine Seite einer Ansicht der Kachel: Filme, Serien, Musikvideos, zuletzt Hinzugefügtes, Staffeln und Episoden.
     *
     * @access protected
     * @param string $View Die Ansicht.
     * @param string $Id Die geöffnete Serie (ID) bzw. Staffel (ID der Serie und Nummer der Staffel, getrennt durch einen Punkt).
     * @param string $Query Suchtext, leer = alle.
     * @param int $Start Erster Eintrag.
     * @param int $Count Anzahl der Einträge.
     * @return null|array|false Siehe KodiBase\TileBrowser.
     */
    protected function GetTilePage(string $View, string $Id, string $Query, int $Start, int $Count): null|array|false
    {
        $Params = ['limits' => ['start' => $Start, 'end' => $Start + $Count], 'sort' => ['method' => 'sorttitle', 'ignorearticle' => true]];
        if ($Query !== '') {
            $Params['filter'] = ['field' => 'title', 'operator' => 'contains', 'value' => $Query];
        }
        switch ($View) {
            case 'movies':
                $Page = $this->GetTileList('GetMovies', 'movies', $Params + ['properties' => ['year', 'runtime', 'thumbnail', 'art']]);
                if ($Page !== null) {
                    $Page['items'] = array_map([$this, 'GetTileVideo'], $Page['items']);
                }
                return $Page;
            case 'tvshows':
                $Page = $this->GetTileList('GetTVShows', 'tvshows', $Params + ['properties' => ['year', 'episode', 'thumbnail', 'art']]);
                if ($Page !== null) {
                    $Page['items'] = array_map(static fn (array $Show): array => [
                        'k'     => 'tvshow',
                        'id'    => (string) $Show['tvshowid'],
                        't'     => (string) $Show['label'],
                        's'     => ($Show['year'] ?? 0) > 0 ? (string) $Show['year'] : '',
                        'n'     => (int) ($Show['episode'] ?? 0),
                        'img'   => self::GetTilePicture($Show),
                        'open'  => 'tvshow',
                        'queue' => true
                    ], $Page['items']);
                }
                return $Page;
            case 'musicvideos':
                $Page = $this->GetTileList('GetMusicVideos', 'musicvideos', $Params + ['properties' => ['artist', 'year', 'runtime', 'thumbnail', 'art']]);
                if ($Page !== null) {
                    $Page['items'] = array_map([$this, 'GetTileVideo'], $Page['items']);
                }
                return $Page;
            case 'recent':
                $Movies = $this->GetTileList('GetRecentlyAddedMovies', 'movies', ['properties' => ['year', 'runtime', 'thumbnail', 'art']]);
                $Episodes = $Movies === null ? null : $this->GetTileList('GetRecentlyAddedEpisodes', 'episodes', ['properties' => ['title', 'showtitle', 'season', 'episode', 'runtime', 'thumbnail', 'art']]);
                if ($Episodes === null) {
                    return null;
                }
                return $this->SliceTileItems(array_merge(
                    array_map(fn (array $Movie): array => $this->GetTileVideo($Movie) + ['h' => 'Movies'], $Movies['items']),
                    array_map(fn (array $Episode): array => $this->GetTileVideo($Episode) + ['h' => 'Episodes'], $Episodes['items'])
                ), $Query, $Start, $Count);
            case 'tvshow':
                $List = $this->GetTileList('GetSeasons', 'seasons', ['tvshowid' => (int) $Id, 'properties' => ['season', 'episode', 'thumbnail', 'art'], 'sort' => ['method' => 'season']]);
                if ($List === null) {
                    return null;
                }
                return $this->SliceTileItems(array_map(static fn (array $Season): array => [
                    'k'     => 'season',
                    'id'    => (int) $Id . '.' . $Season['season'],
                    't'     => (string) $Season['label'],
                    'n'     => (int) ($Season['episode'] ?? 0),
                    'img'   => self::GetTilePicture($Season),
                    'open'  => 'season',
                    'queue' => true
                ], $List['items']), $Query, $Start, $Count);
            case 'season':
                $Parts = explode('.', $Id);
                if (count($Parts) != 2) {
                    return false;
                }
                $List = $this->GetTileList('GetEpisodes', 'episodes', [
                    'tvshowid'   => (int) $Parts[0],
                    'season'     => (int) $Parts[1],
                    'properties' => ['title', 'episode', 'runtime', 'thumbnail', 'art'],
                    'sort'       => ['method' => 'episode']
                ]);
                return $List === null ? null : $this->SliceTileItems(array_map([$this, 'GetTileVideo'], $List['items']), $Query, $Start, $Count);
        }
        return false;
    }

    /**
     * Eintrag für Player.Open bzw. Playlist.Add. Serien und Staffeln kennt die Playlist von Kodi nicht, angehängt werden ihre Episoden.
     *
     * @access protected
     * @param string $Kind Art des Eintrags.
     * @param string $Id ID in der Datenbank, bei Staffeln siehe GetTilePage.
     * @param bool $Queue true zum Anhängen an die Playlist.
     * @return null|array|false Siehe KodiBase\TileBrowser.
     */
    protected function GetTileItem(string $Kind, string $Id, bool $Queue): null|array|false
    {
        if (ctype_digit($Id) && in_array($Kind, ['movie', 'episode', 'musicvideo'], true)) {
            return ['playlist' => 1, 'item' => [$Kind . 'id' => (int) $Id]];
        }
        $Pattern = ['tvshow' => '/^(\d+)$/', 'season' => '/^(\d+)\.(\d+)$/'][$Kind] ?? null;
        if (!$Queue || ($Pattern === null) || (preg_match($Pattern, $Id, $Match) !== 1)) {
            return false;
        }
        $Params = ['tvshowid' => (int) $Match[1], 'sort' => ['method' => 'episode']];
        if ($Kind == 'season') {
            $Params['season'] = (int) $Match[2];
        }
        $List = $this->GetTileList('GetEpisodes', 'episodes', $Params);
        if ($List === null) {
            return null;
        }
        if (count($List['items']) == 0) {
            return false;
        }
        return ['playlist' => 1, 'item' => array_map(static fn (array $Episode): array => ['episodeid' => $Episode['episodeid']], $List['items'])];
    }

    ################## PRIVATE
    /**
     * Liefert die Felder für Listen-Abfragen ohne die sehr großen Felder.
     * Hintergrund: Instanz-Funktionen dürfen höchstens 1 MB zurückgeben, cast allein macht über die Hälfte aus.
     *
     * @access private
     * @param array $Fields Alle Felder.
     * @return array Felder ohne ListExcludedFields.
     */
    private function ListFields(array $Fields): array
    {
        return array_values(array_diff($Fields, self::ListExcludedFields));
    }

    /**
     * Film, Episode oder Musikvideo als Eintrag für die Kachel.
     *
     * @access private
     * @param array $Video Eintrag von Kodi. Episoden tragen den Serientitel nur in der Ansicht „Zuletzt hinzugefügt“.
     * @return array Eintrag, siehe KodiBase\TileBrowser::GetTilePage.
     */
    private function GetTileVideo(array $Video): array
    {
        $Kind = isset($Video['movieid']) ? 'movie' : (isset($Video['episodeid']) ? 'episode' : 'musicvideo');
        $Info = ($Video['year'] ?? 0) > 0 ? [(string) $Video['year']] : [];
        if (isset($Video['showtitle'])) {
            $Info = [$Video['showtitle'], sprintf('S%02dE%02d', $Video['season'], $Video['episode'])];
        } elseif (isset($Video['artist'])) {
            array_unshift($Info, implode(', ', (array) $Video['artist']));
        }
        return [
            'k'     => $Kind,
            'id'    => (string) $Video[$Kind . 'id'],
            't'     => (string) (($Video['title'] ?? '') === '' ? $Video['label'] : $Video['title']),
            's'     => implode(' · ', array_filter($Info, 'strlen')),
            'no'    => isset($Video['showtitle']) ? 0 : (int) ($Video['episode'] ?? 0),
            'd'     => (int) ($Video['runtime'] ?? 0),
            'img'   => self::GetTilePicture($Video),
            'queue' => true
        ];
    }

    /**
     * Bild eines Eintrags. Serien und Staffeln haben in Kodi nur ein Poster, Episoden nur ein Vorschaubild.
     *
     * @access private
     * @param array $Video Eintrag von Kodi mit 'art' und 'thumbnail'.
     * @return string Pfad des Bildes, leer wenn es keines gibt.
     */
    private static function GetTilePicture(array $Video): string
    {
        return (string) (($Video['art']['poster'] ?? '') ?: ($Video['thumbnail'] ?? ''));
    }
}
