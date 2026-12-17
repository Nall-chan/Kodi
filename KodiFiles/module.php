<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/KodiClass.php';  // diverse Klassen

/**
 * KodiFiles Klasse für den Namespace Files der KODI-API.
 * Erweitert KodiBase.
 *
 * @project       KodiFiles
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
 * @property array $ItemListFull Alle Properties eines Item
 * @property array $ItemListSmall Kleiner Teil der Properties eines Item
 */
class KodiFiles extends KodiBase
{
    use \KodiBase\TileBrowser;

    /**
     * Endungen der Dateien, welche die Kachel zeigt. Kodi filtert zwar selbst, sucht dann aber zu jeder Datei die Daten in der
     * Datenbank und braucht für große Ordner über 30 Sekunden; ohne diesen Filter antwortet es sofort.
     */
    private const TileExtensions = [
        'video'    => ['3gp', 'asf', 'avi', 'bdmv', 'divx', 'dvr-ms', 'flv', 'ifo', 'iso', 'm2ts', 'm4v', 'mkv', 'mov', 'mp4', 'mpeg', 'mpg', 'mts', 'ogm', 'ogv', 'rm', 'rmvb', 'strm', 'ts', 'vob', 'webm', 'wmv', 'wtv'],
        'music'    => ['aac', 'ac3', 'aif', 'aiff', 'ape', 'dff', 'dsf', 'dts', 'flac', 'm3u', 'm3u8', 'm4a', 'm4b', 'mid', 'mka', 'mod', 'mp2', 'mp3', 'mpc', 'oga', 'ogg', 'opus', 'pls', 'strm', 'tta', 'wav', 'wma', 'wv'],
        'pictures' => ['avif', 'bmp', 'gif', 'heic', 'heif', 'jpeg', 'jpg', 'png', 'tif', 'tiff', 'webp']
    ];

    /** Playlist von Kodi je Medientyp */
    private const TilePlaylists = ['music' => 0, 'video' => 1, 'pictures' => 2];

    protected static $Namespace = 'Files';
    protected static $Properties = [];
    protected static $ItemListFull = [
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
        'director',
        'trailer',
        'tagline',
        'plot',
        'plotoutline',
        'originaltitle',
        'lastplayed',
        'writer',
        'studio',
        'mpaa',
        'cast',
        'country',
        'imdbnumber',
        'premiered',
        'productioncode',
        'runtime',
        'set',
        'showlink',
        'streamdetails',
        'top250',
        'votes',
        'firstaired',
        'season',
        'episode',
        'showtitle',
        'thumbnail',
        'file',
        'resume',
        'artistid',
        'albumid',
        'tvshowid',
        'setid',
        'watchedepisodes',
        'disc',
        'tag',
        'art',
        'genreid',
        'displayartist',
        'albumartistid',
        'description',
        'theme',
        'mood',
        'style',
        'albumlabel',
        'sorttitle',
        'episodeguide',
        'uniqueid',
        'dateadded',
        'size',
        'lastmodified',
        'mimetype'
    ];
    protected static $ItemListSmall = [
        'title',
        'artist',
        'albumartist',
        'genre',
        'year',
        'album',
        'track',
        'duration',
        'plot',
        'runtime',
        'season',
        'episode',
        'showtitle',
        'thumbnail',
        'file',
        'disc',
        'albumlabel',
    ];

    /**
     * Interne Funktion des SDK.
     *
     * @access public
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterTileBrowser();
    }

    /**
     * Interne Funktion des SDK.
     *
     * @access public
     */
    public function ApplyChanges(): void
    {
        $this->RegisterTile();
        parent::ApplyChanges();
    }

    ################## PUBLIC

    /**
     * IPS-Instanz-Funktion 'KODIFILES_GetSources'. Liefert alle bekannten Quellen nach Typ.
     *
     * @access public
     * @param string $Media Der Typ der zu suchenden Quellen.
     *   enum["video"=Video, "music"=Musik, "pictures"=Bilder, "files"=Dateien, "programs"=Programme]
     * @return false|array Array mit den Quellen oder false bei Fehler.
     */
    public function GetSources(string $Media): false|array
    {
        $Media = strtolower($Media);
        if (!in_array($Media, ['video', 'music', 'pictures', 'files', 'programs'])) {
            trigger_error($this->Translate('Media must be "video", "music", "pictures", "files" or "programs".'), E_USER_NOTICE);
            return false;
        }

        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetSources(['media' => $Media]);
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
     * IPS-Instanz-Funktion 'KODIFILES_GetFileDetails'. Liefert alle Details einer Datei.
     *
     * @access public
     * @param string $File Dateipfad und Name der gesuchten Datei.
     * @param string $Media Der Typ der Datei gibt die zu suchenden Eigenschaften an.
     *   enum["video"=Video, "music"=Musik, "pictures"=Bilder, "files"=Dateien, "programs"=Programme]
     * @return false|array Array mit den Quellen oder false bei Fehler.
     */
    public function GetFileDetails(string $File, string $Media): false|array
    {
        $Media = strtolower($Media);
        if (!in_array($Media, ['video', 'music', 'pictures', 'files', 'programs'])) {
            trigger_error($this->Translate('Media must be "video", "music", "pictures", "files" or "programs".'), E_USER_NOTICE);
            return false;
        }

        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetFileDetails(['file' => $File, 'media' => $Media, 'properties' => static::$ItemListFull]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $KodiData->ToArray($ret->filedetails);
    }

    /**
     * IPS-Instanz-Funktion 'KODIFILES_GetDirectory'. Liefert Informationen zu einem Verzeichnis.
     *
     * @access public
     * @param string $Directory Verzeichnis welches durchsucht werden soll.
     * @return false|array Array mit den Quellen oder false bei Fehler.
     */
    public function GetDirectory(string $Directory): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace); // 'GetDirectory', ['directory' => $Directory]);
        $KodiData->GetDirectory(['directory' => $Directory]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }

        if ($ret->limits->total > 0) {
            return $KodiData->ToArray($ret->files);
        }
        return [];
    }

    /**
     * IPS-Instanz-Funktion 'KODIFILES_GetDirectoryDetails'. Liefert alle Details eines Verzeichnisses.
     *
     * @access public
     * @param string $Directory Verzeichnis welches durchsucht werden soll.
     * @param string $Media Der Typ der Datei gibt die zu liefernden Eigenschaften an.
     *   enum["video"=Video, "music"=Musik, "pictures"=Bilder, "files"=Dateien, "programs"=Programme]
     * @return false|array Array mit den Quellen oder false bei Fehler.
     */
    public function GetDirectoryDetails(string $Directory, string $Media): false|array
    {
        $Media = strtolower($Media);
        if (!in_array($Media, ['video', 'music', 'pictures', 'files', 'programs'])) {
            trigger_error($this->Translate('Media must be "video", "music", "pictures", "files" or "programs".'), E_USER_NOTICE);
            return false;
        }

        $KodiData = new Kodi_RPC_Data(self::$Namespace); //, 'GetDirectory', ['directory' => $Directory, 'media' => $Media, 'properties' => static::$ItemListSmall]);
        $KodiData->GetDirectory(['directory' => $Directory, 'media' => $Media, 'properties' => static::$ItemListSmall]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }

        if ($ret->limits->total > 0) {
            return $KodiData->ToArray($ret->files);
        }
        return [];
    }

    ################## ActionHandler
    /**
     * Verarbeitet die Aktionen der Kachel. Interne SDK-Funktion.
     *
     * @access protected
     * @param string $Ident Der Ident der Aktion.
     * @param bool|float|int|string $Value Der angeforderte neue Wert.
     */
    protected function ActionHandler(string $Ident, mixed $Value): void
    {
        if (!$this->ProcessTileAction($Ident, $Value)) {
            parent::ActionHandler($Ident, $Value);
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
        return array_merge(self::$TileBrowserTexts, ['Video', 'Music', 'Pictures', 'Sources']);
    }

    /**
     * Anzahl der Quellen für die kleinste Kachel.
     *
     * @access protected
     * @return null|int Die Anzahl oder null bei Fehler.
     */
    protected function GetTileTotal(): ?int
    {
        $Total = 0;
        foreach (array_keys(self::TilePlaylists) as $Media) {
            $Sources = $this->GetTileList('GetSources', 'sources', ['media' => $Media]);
            if ($Sources === null) {
                return null;
            }
            $Total += count($Sources['items']);
        }
        return $Total;
    }

    /**
     * Liefert eine Seite einer Ansicht der Kachel: die Quellen eines Medientyps oder den Inhalt eines Ordners.
     *
     * @access protected
     * @param string $View Medientyp oder 'folder'.
     * @param string $Id Der geöffnete Ordner: Medientyp und Kennung des Pfads, getrennt durch einen Punkt.
     * @param string $Query Suchtext, leer = alle.
     * @param int $Start Erster Eintrag.
     * @param int $Count Anzahl der Einträge.
     * @return null|array|false Siehe KodiBase\TileBrowser.
     */
    protected function GetTilePage(string $View, string $Id, string $Query, int $Start, int $Count): null|array|false
    {
        if (array_key_exists($View, self::TilePlaylists)) {
            $Media = $View;
            $List = $this->GetTileList('GetSources', 'sources', ['media' => $Media]);
            $Files = array_map(static fn (array $Source): array => $Source + ['filetype' => 'directory', 'source' => true], $List['items'] ?? []);
        } else {
            [$Media, $Path] = $this->GetTileFile($Id);
            if (($View != 'folder') || ($Path === '')) {
                return false;
            }
            if ($this->IsVirtualPath($Path)) {
                // Addons liefern ihre eigene Reihenfolge und keine Dateien mit Endungen
                $List = $this->GetTileList('GetDirectory', 'files', ['directory' => $Path, 'media' => $Media]);
                $Files = $List['items'] ?? [];
            } else {
                $List = $this->GetTileList('GetDirectory', 'files', ['directory' => $Path, 'media' => 'files', 'sort' => ['method' => 'label', 'ignorearticle' => true]]);
                $Files = $this->FilterTileFiles($List['items'] ?? [], $Media);
            }
        }
        if ($List === null) {
            return null;
        }
        $Page = $this->SliceTileItems(array_map(static fn (array $File): array => ['t' => (string) $File['label'], 'file' => $File], $Files), $Query, $Start, $Count);
        $Paths = $this->RegisterTilePaths(array_map(static fn (array $Item): string => $Item['file']['file'], $Page['items']));
        foreach ($Page['items'] as $Index => $Item) {
            $File = $Item['file'];
            $Folder = $File['filetype'] == 'directory';
            $Virtual = $this->IsVirtualPath($File['file']);
            $Entry = [
                'k'     => $Folder ? 'folder' : $Media,
                'id'    => $Media . '.' . $Paths[$Index],
                't'     => $Item['t'],
                'img'   => (!$Folder && !$Virtual && ($Media == 'pictures')) ? 'image://' . rawurlencode($File['file']) . '/' : '',
                // Ganze Quellen und Addons nicht: Kodi liest dafür alle Unterordner ein
                'queue' => !$Folder || (!$Virtual && !isset($File['source']))
            ];
            if ($Folder) {
                $Entry['open'] = 'folder';
            }
            $Page['items'][$Index] = $Entry;
        }
        return $Page;
    }

    /**
     * Eintrag für Player.Open bzw. Playlist.Add. Nur Pfade aus den angezeigten Ansichten sind erlaubt.
     *
     * @access protected
     * @param string $Kind Medientyp einer Datei oder 'folder'.
     * @param string $Id Medientyp und Kennung des Pfads, getrennt durch einen Punkt.
     * @param bool $Queue true zum Anhängen an die Playlist.
     * @return null|array|false Siehe KodiBase\TileBrowser.
     */
    protected function GetTileItem(string $Kind, string $Id, bool $Queue): null|array|false
    {
        [$Media, $Path] = $this->GetTileFile($Id);
        if ($Path === '') {
            return false;
        }
        if ($Kind === $Media) {
            return ['playlist' => self::TilePlaylists[$Media], 'item' => ['file' => $Path]];
        }
        if (($Kind != 'folder') || !$Queue || $this->IsVirtualPath($Path)) {
            return false;
        }
        return ['playlist' => self::TilePlaylists[$Media], 'item' => ['directory' => $Path, 'recursive' => true, 'media' => $Media]];
    }

    ################## PRIVATE

    /**
     * Keine Funktion.
     *
     * @access protected
     * @param string $Method RPC-Funktion ohne Namespace
     * @param object $KodiPayload Der zu dekodierende Datensatz als Objekt.
     */
    protected function Decode(string $Method, mixed $KodiPayload): void
    {
    }

    /**
     * Löst die Kennung eines Ordners oder einer Datei der Kachel auf.
     *
     * @access private
     * @param string $Id Medientyp und Kennung des Pfads, getrennt durch einen Punkt.
     * @return string[] Medientyp und Pfad in Kodi, der Pfad ist leer, wenn die Kennung unbekannt ist.
     */
    private function GetTileFile(string $Id): array
    {
        [$Media, $PathId] = explode('.', $Id, 2) + ['', ''];
        $Path = array_key_exists($Media, self::TilePlaylists) ? $this->GetTilePath($PathId) : '';
        return [$Media, str_starts_with($Path, 'image://') ? '' : $Path];
    }

    /**
     * Prüft, ob ein Pfad zu einem Addon oder einer anderen von Kodi erzeugten Liste gehört.
     *
     * @access private
     * @param string $Path Pfad in Kodi.
     * @return bool true, wenn es kein Ordner eines Laufwerks ist.
     */
    private function IsVirtualPath(string $Path): bool
    {
        return preg_match('~^(addons|plugin|script|upnp|pvr|videodb|musicdb|library|sources|special)://~i', $Path) === 1;
    }

    /**
     * Behält nur Ordner und Dateien des Medientyps, Ordner zuerst. Versteckte Ordner (Punkt am Anfang, z.B. .actors) entfallen.
     *
     * @access private
     * @param array $Files Einträge von Kodi.
     * @param string $Media Medientyp.
     * @return array Die Einträge.
     */
    private function FilterTileFiles(array $Files, string $Media): array
    {
        $Folders = array_filter($Files, static fn (array $File): bool => ($File['filetype'] == 'directory') && !str_starts_with($File['label'], '.'));
        $Files = array_filter($Files, static fn (array $File): bool => ($File['filetype'] != 'directory') &&
            in_array(strtolower(pathinfo($File['file'], PATHINFO_EXTENSION)), self::TileExtensions[$Media], true));
        return array_merge($Folders, $Files);
    }
}
