<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/KodiClass.php';  // diverse Klassen

/**
 * KodiAudioLibrary Klasse für den Namespace AudioLibrary der KODI-API.
 * Erweitert KodiBase.
 *
 * @project       KodiAudioLibrary
 * @file          module.php
 * @package       Kodi
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       3.50
 * @example <b>Ohne</b>
 *
 * @property string $Namespace RPC-Namespace
 * @property array $Properties Alle Properties des RPC-Namespace
 * @property array $AlbumItemList Alle Eigenschaften von Alben
 * @property array $AlbumItemListSmall  Ein Teil der Eigenschaften der Alben
 * @property array $ArtistItemList Alle Eigenschaften von Künstlern
 * @property array $GenreItemList  Alle Eigenschaften von Genres
 * @property array $SongItemList  Alle Eigenschaften von Songs
 */
class KodiAudioLibrary extends KodiBase
{
    use \KodiBase\TileBrowser;

    /** Eigenschaften von AudioLibrary.GetProperties (Kodi 21). */
    public const LibraryProperties = [
        'missingartistid',
        'librarylastupdated',
        'librarylastcleaned',
        'artistlinksupdated',
        'songslastadded',
        'albumslastadded',
        'artistslastadded',
        'genreslastadded',
        'songsmodified',
        'albumsmodified',
        'artistsmodified'
    ];

    protected static $Namespace = 'AudioLibrary';
    protected static $Properties = [];
    protected static $AlbumItemList = [
        'theme',
        'description',
        'type',
        'style',
        'playcount',
        'albumlabel',
        'mood',
        'displayartist',
        'artist',
        'musicbrainzalbumartistid',
        'year',
        'rating',
        'artistid',
        'title',
        'musicbrainzalbumid',
        'genre',
        'fanart',
        'thumbnail'
    ];
    protected static $AlbumItemListSmall = [
        'playcount',
        'albumlabel',
        'displayartist',
        'year',
        'rating',
        'title',
        'fanart',
        'thumbnail'
    ];
    protected static $ArtistItemList = [
        'born',
        'formed',
        'died',
        'style',
        'yearsactive',
        'mood',
        'musicbrainzartistid',
        'disbanded',
        'description',
        'instrument',
        'genre',
        'fanart',
        'thumbnail'
    ];
    protected static $GenreItemList = [
        'thumbnail',
        'title'
    ];
    protected static $SongItemList = [
        'title',
        'artist',
        'albumartist',
        'genre',
        'year',
        'rating',
        'album',
        'track',
        'duration',
        'comment',
        'lyrics',
        'musicbrainztrackid',
        'musicbrainzartistid',
        'musicbrainzalbumid',
        'musicbrainzalbumartistid',
        'playcount',
        'fanart',
        'thumbnail',
        'file',
        'albumid',
        'lastplayed',
        'disc',
        'genreid',
        'artistid',
        'displayartist',
        'albumartistid'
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
     * IPS-Instanz-Funktion 'KODIAUDIOLIB_Clean'. Startet das bereinigen der Datenbank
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
     * IPS-Instanz-Funktion 'KODIAUDIOLIB_Export'. Exportiert die Audio Datenbank.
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
     * IPS-Instanz-Funktion 'KODIAUDIOLIB_GetAlbumDetails'. Liest die Eigenschaften eines Album aus.
     *
     * @access public
     * @param  int $AlbumID AlbumID des zu lesenden Alben.
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetAlbumDetails(int $AlbumID): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetAlbumDetails(['albumid' => $AlbumID, 'properties' => static::$AlbumItemList]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $KodiData->ToArray($ret->albumdetails);
    }

    /**
     * IPS-Instanz-Funktion 'KODIAUDIOLIB_GetAlbums'. Liest die Eigenschaften aller Alben aus.
     *
     * @access public
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetAlbums(): false|array
    {
        return $this->GetFullList('GetAlbums', static::$AlbumItemListSmall, 'albums', 'KODIAUDIOLIB_GetAlbumsEx');
    }

    /**
     * IPS-Instanz-Funktion 'KODIAUDIOLIB_GetAlbumsEx'. Liest eine Seite der Alben (für große Bibliotheken).
     *
     * @access public
     * @param int $Start Index des ersten gelieferten Eintrags (beginnend bei 0).
     * @param int $Count Maximale Anzahl der gelieferten Einträge.
     * @return false|array Array mit 'total' (Gesamtzahl) und 'items' (Einträge) oder false bei Fehler.
     */
    public function GetAlbumsEx(int $Start, int $Count): false|array
    {
        return $this->GetListPage('GetAlbums', static::$AlbumItemListSmall, 'albums', $Start, $Count);
    }

    /**
     * IPS-Instanz-Funktion 'KODIAUDIOLIB_GetArtistDetails'. Liest die Eigenschaften eines Künstlers aus.
     *
     * @access public
     * @param  int $ArtistID ArtistID des zu lesenden Künstlers.
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetArtistDetails(int $ArtistID): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetArtistDetails(['artistid' => $ArtistID, 'properties' => static::$ArtistItemList]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $KodiData->ToArray($ret->artistdetails);
    }

    /**
     * IPS-Instanz-Funktion 'KODIAUDIOLIB_GetArtists'. Liest die Eigenschaften aller Künstler aus.
     *
     * @access public
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetArtists(): false|array
    {
        return $this->GetFullList('GetArtists', static::$ArtistItemList, 'artists', 'KODIAUDIOLIB_GetArtistsEx');
    }

    /**
     * IPS-Instanz-Funktion 'KODIAUDIOLIB_GetArtistsEx'. Liest eine Seite der Interpreten (für große Bibliotheken).
     *
     * @access public
     * @param int $Start Index des ersten gelieferten Eintrags (beginnend bei 0).
     * @param int $Count Maximale Anzahl der gelieferten Einträge.
     * @return false|array Array mit 'total' (Gesamtzahl) und 'items' (Einträge) oder false bei Fehler.
     */
    public function GetArtistsEx(int $Start, int $Count): false|array
    {
        return $this->GetListPage('GetArtists', static::$ArtistItemList, 'artists', $Start, $Count);
    }

    /**
     * IPS-Instanz-Funktion 'KODIAUDIOLIB_GetGenres'. Liest die Eigenschaften aller Genres aus.
     *
     * @access public
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetGenres(): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetGenres(['properties' => static::$GenreItemList]);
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
     * IPS-Instanz-Funktion 'KODIAUDIOLIB_GetLibraryProperties'. Liest den Zustand der Musikdatenbank aus (letzte Aktualisierung, letzte Bereinigung, zuletzt hinzugefügt usw.).
     *
     * @access public
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetLibraryProperties(): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetProperties(['properties' => self::LibraryProperties]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $KodiData->ToArray($ret);
    }

    /**
     * IPS-Instanz-Funktion 'KODIAUDIOLIB_GetRoles'. Liest alle Rollen von Mitwirkenden aus (z.B. Komponist, Dirigent).
     *
     * @access public
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetRoles(): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetRoles(['properties' => ['title']]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret->limits->total > 0) {
            return $KodiData->ToArray($ret->roles);
        }
        return [];
    }

    /**
     * IPS-Instanz-Funktion 'KODIAUDIOLIB_GetSources'. Liest alle Musikquellen aus.
     *
     * @access public
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetSources(): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetSources(['properties' => ['file', 'paths']]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret->limits->total > 0) {
            return $KodiData->ToArray($ret->sources);
        }
        return [];
    }

    /**
     * IPS-Instanz-Funktion 'KODIAUDIOLIB_GetRecentlyAddedAlbums'. Liest die Eigenschaften der zuletzt hinzugefügten Alben aus.
     *
     * @access public
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetRecentlyAddedAlbums(): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetRecentlyAddedAlbums(['properties' => static::$AlbumItemList]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret->limits->total > 0) {
            return $KodiData->ToArray($ret->albums);
        }
        return [];
    }

    /**
     * IPS-Instanz-Funktion 'KODIAUDIOLIB_GetRecentlyAddedSongs'. Liest die Eigenschaften der zuletzt hinzugefügten Songs aus.
     *
     * @access public
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetRecentlyAddedSongs(): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetRecentlyAddedSongs(['properties' => static::$SongItemList]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret->limits->total > 0) {
            return $KodiData->ToArray($ret->songs);
        }
        return [];
    }

    /**
     * IPS-Instanz-Funktion 'KODIAUDIOLIB_GetRecentlyPlayedAlbums'. Liest die Eigenschaften der zuletzt abgespielten Alben aus.
     *
     * @access public
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetRecentlyPlayedAlbums(): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetRecentlyPlayedAlbums(['properties' => static::$AlbumItemList]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret->limits->total > 0) {
            return $KodiData->ToArray($ret->albums);
        }
        return [];
    }

    /**
     * IPS-Instanz-Funktion 'KODIAUDIOLIB_GetRecentlyPlayedSongs'. Liest die Eigenschaften der zuletzt abgespielten Songs aus.
     *
     * @access public
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetRecentlyPlayedSongs(): false|array
    {
        return $this->GetFullList('GetRecentlyPlayedSongs', static::$SongItemList, 'songs', 'KODIAUDIOLIB_GetRecentlyPlayedSongsEx');
    }

    /**
     * IPS-Instanz-Funktion 'KODIAUDIOLIB_GetRecentlyPlayedSongsEx'. Liest eine Seite der zuletzt gespielten Lieder (für große Bibliotheken).
     *
     * @access public
     * @param int $Start Index des ersten gelieferten Eintrags (beginnend bei 0).
     * @param int $Count Maximale Anzahl der gelieferten Einträge.
     * @return false|array Array mit 'total' (Gesamtzahl) und 'items' (Einträge) oder false bei Fehler.
     */
    public function GetRecentlyPlayedSongsEx(int $Start, int $Count): false|array
    {
        return $this->GetListPage('GetRecentlyPlayedSongs', static::$SongItemList, 'songs', $Start, $Count);
    }

    /**
     * IPS-Instanz-Funktion 'KODIAUDIOLIB_GetSongDetails'. Liest die Eigenschaften eines Künstlers aus.
     *
     * @access public
     * @param  int $SongID SongID des zu lesenden Songs.
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetSongDetails(int $SongID): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetSongDetails(['songid' => $SongID, 'properties' => static::$SongItemList]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $KodiData->ToArray($ret->songdetails);
    }

    /**
     * IPS-Instanz-Funktion 'KODIAUDIOLIB_GetSongs'. Liest die Eigenschaften aller Songs aus.
     *
     * @access public
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetSongs(): false|array
    {
        return $this->GetFullList('GetSongs', static::$SongItemList, 'songs', 'KODIAUDIOLIB_GetSongsEx');
    }

    /**
     * IPS-Instanz-Funktion 'KODIAUDIOLIB_GetSongsEx'. Liest eine Seite der Lieder (für große Bibliotheken).
     *
     * @access public
     * @param int $Start Index des ersten gelieferten Eintrags (beginnend bei 0).
     * @param int $Count Maximale Anzahl der gelieferten Einträge.
     * @return false|array Array mit 'total' (Gesamtzahl) und 'items' (Einträge) oder false bei Fehler.
     */
    public function GetSongsEx(int $Start, int $Count): false|array
    {
        return $this->GetListPage('GetSongs', static::$SongItemList, 'songs', $Start, $Count);
    }

    /**
     * IPS-Instanz-Funktion 'KODIAUDIOLIB_Scan'. Startet das Scannen der Quellen für neue Einträge in der Datenbank.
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

    ################## TILE
    /**
     * Englische Texte der Kachel.
     *
     * @access protected
     * @return string[]
     */
    protected function GetTileTextKeys(): array
    {
        return array_merge(self::$TileBrowserTexts, ['Artists', 'Albums', 'Recently added']);
    }

    /**
     * Anzahl der Alben für die kleinste Kachel.
     *
     * @access protected
     * @return null|int Die Anzahl oder null bei Fehler.
     */
    protected function GetTileTotal(): ?int
    {
        return $this->GetTileList('GetAlbums', 'albums', ['limits' => ['start' => 0, 'end' => 1]])['total'] ?? null;
    }

    /**
     * Liefert eine Seite einer Ansicht der Kachel: Künstler, Alben, zuletzt hinzugefügte Alben, Alben eines Künstlers und Titel eines Albums.
     *
     * @access protected
     * @param string $View Die Ansicht.
     * @param string $Id Der geöffnete Künstler bzw. das geöffnete Album.
     * @param string $Query Suchtext, leer = alle.
     * @param int $Start Erster Eintrag.
     * @param int $Count Anzahl der Einträge.
     * @return null|array|false Siehe KodiBase\TileBrowser.
     */
    protected function GetTilePage(string $View, string $Id, string $Query, int $Start, int $Count): null|array|false
    {
        $Limits = ['start' => $Start, 'end' => $Start + $Count];
        switch ($View) {
            case 'artists':
                $Params = ['albumartistsonly' => true, 'properties' => ['thumbnail'], 'limits' => $Limits, 'sort' => ['method' => 'artist', 'ignorearticle' => true]];
                if ($Query !== '') {
                    $Params['filter'] = ['field' => 'artist', 'operator' => 'contains', 'value' => $Query];
                }
                $Page = $this->GetTileList('GetArtists', 'artists', $Params);
                if ($Page !== null) {
                    $Page['items'] = array_map(static fn (array $Artist): array => [
                        'k'     => 'artist',
                        'id'    => (string) $Artist['artistid'],
                        't'     => (string) $Artist['label'],
                        'img'   => (string) ($Artist['thumbnail'] ?? ''),
                        'open'  => 'artist',
                        'queue' => true
                    ], $Page['items']);
                }
                return $Page;
            case 'albums':
                $Params = ['properties' => ['displayartist', 'year', 'thumbnail'], 'limits' => $Limits, 'sort' => ['method' => 'album', 'ignorearticle' => true]];
                if ($Query !== '') {
                    $Params['filter'] = ['or' => [
                        ['field' => 'album', 'operator' => 'contains', 'value' => $Query],
                        ['field' => 'albumartist', 'operator' => 'contains', 'value' => $Query]
                    ]];
                }
                $Page = $this->GetTileList('GetAlbums', 'albums', $Params);
                if ($Page !== null) {
                    $Page['items'] = $this->GetTileAlbums($Page['items'], true);
                }
                return $Page;
            case 'recent':
                $List = $this->GetTileList('GetRecentlyAddedAlbums', 'albums', ['properties' => ['displayartist', 'year', 'thumbnail']]);
                return $List === null ? null : $this->SliceTileItems($this->GetTileAlbums($List['items'], true), $Query, $Start, $Count);
            case 'artist':
                $List = $this->GetTileList('GetAlbums', 'albums', [
                    'filter'     => ['artistid' => (int) $Id],
                    'properties' => ['displayartist', 'year', 'thumbnail'],
                    'sort'       => ['method' => 'year']
                ]);
                return $List === null ? null : $this->SliceTileItems($this->GetTileAlbums($List['items'], false), $Query, $Start, $Count);
            case 'album':
                $List = $this->GetTileList('GetSongs', 'songs', [
                    'filter'     => ['albumid' => (int) $Id],
                    'properties' => ['track', 'duration', 'displayartist', 'thumbnail'],
                    'sort'       => ['method' => 'track']
                ]);
                if ($List === null) {
                    return null;
                }
                return $this->SliceTileItems(array_map(static fn (array $Song): array => [
                    'k'     => 'song',
                    'id'    => (string) $Song['songid'],
                    't'     => (string) $Song['label'],
                    's'     => (string) ($Song['displayartist'] ?? ''),
                    'no'    => (int) ($Song['track'] ?? 0),
                    'd'     => (int) ($Song['duration'] ?? 0),
                    'img'   => (string) ($Song['thumbnail'] ?? ''),
                    'queue' => true
                ], $List['items']), $Query, $Start, $Count);
        }
        return false;
    }

    /**
     * Eintrag für Player.Open bzw. Playlist.Add. Künstler und Alben lassen sich nur anhängen, ein Klick öffnet sie.
     *
     * @access protected
     * @param string $Kind Art des Eintrags.
     * @param string $Id ID in der Datenbank.
     * @param bool $Queue true zum Anhängen an die Playlist.
     * @return null|array|false Siehe KodiBase\TileBrowser.
     */
    protected function GetTileItem(string $Kind, string $Id, bool $Queue): null|array|false
    {
        if (!ctype_digit($Id) || !in_array($Kind, $Queue ? ['artist', 'album', 'song'] : ['song'], true)) {
            return false;
        }
        return ['playlist' => 0, 'item' => [$Kind . 'id' => (int) $Id]];
    }

    ################## PRIVATE
    /**
     * Dekodiert die empfangenen Events.
     *
     * @access protected
     * @param string $Method RPC-Funktion ohne Namespace
     * @param object $KodiPayload Der zu dekodierende Datensatz als Objekt.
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
            case 'OnCleanFinished':
                $this->SetValueBoolean(KodiVariables::Clean, false);
                break;
            case 'OnUpdate':
            case 'OnExport':
                // Die Kachel wertet die Änderungen gesammelt aus (ProcessTileLibraryEvent)
                $this->SendDebug($Method, $KodiPayload, 0);
                break;
        }
    }

    /**
     * Alben als Einträge für die Kachel.
     *
     * @access private
     * @param array $Albums Alben von Kodi.
     * @param bool $ShowArtist Künstler in der Nebenzeile anzeigen.
     * @return array Einträge, siehe KodiBase\TileBrowser::GetTilePage.
     */
    private function GetTileAlbums(array $Albums, bool $ShowArtist): array
    {
        return array_map(static fn (array $Album): array => [
            'k'     => 'album',
            'id'    => (string) $Album['albumid'],
            't'     => (string) $Album['label'],
            's'     => implode(' · ', array_filter([$ShowArtist ? (string) ($Album['displayartist'] ?? '') : '', ($Album['year'] ?? 0) > 0 ? (string) $Album['year'] : ''], 'strlen')),
            'img'   => (string) ($Album['thumbnail'] ?? ''),
            'open'  => 'album',
            'queue' => true
        ], $Albums);
    }
}
