<?php

declare(strict_types=1);

/**
 * Definiert eine KodiRPCException.
 *
 * @project       KodiRPCClass
 * @file          KodiRPCClass.php
 * @package       Kodi
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       3.12
 * @example <b>Ohne</b>
 */
class KodiRPCException extends Exception
{
    /**
     * Erzeugt die Ausnahme für Fehler der Kodi-RPC-Schnittstelle.
     *
     * @access public
     * @param mixed $message Die Fehlermeldung.
     * @param mixed $code Der Fehlercode.
     * @param Exception|null $previous Die vorherige Ausnahme.
     */
    public function __construct($message, $code, ?Exception $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}

/**
 * Enthält einen Kodi-RPC Datensatz.
 *
 * @project       KodiRPCClass
 * @file          KodiRPCClass.php
 * @package       Kodi
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       3.12
 * @example <b>Ohne</b>
 *
 * @method null ExecuteAddon(array $Params)
 * @method null GetAddons(array $Params) Liest die Eigenschaften aller Addons aus.
 * @method array GetAddonDetails(array $Params)
 * @method null SetAddonEnabled(array $Params)
 *
 * @method null SetVolume(array $Params) (int "volume" Neue Lautstärke) Setzen der Lautstärke.
 * @method null SetMute(array $Params) (bool "mute" Neuer Wert der Stummschaltung) Setzen der Stummschaltung.
 * @method null Quit Beendet Kodi.
 *
 * @method null Clean Startet das bereinigen der Datenbank.
 * @method null Export(array $Params) ("options" (string "path" Ziel-Verzeichnis für den Export) (bool "overwrite" Vorhandene Daten überschreiben.) (bool "images" Bilder mit exportieren.)) Exportiert die Audio Datenbank.
 * @method null GetAlbumDetails(array $Params) (string "albumid" AlbumID) (array "properties" Zu lesende Album-Eigenschaften) Liest die Eigenschaften eines Album aus.
 * @method null GetAlbums(array $Params) Liest einen Teil der Eigenschaften aller Alben aus.
 * @method null GetArtistDetails(array $Params) (string "artistid" ArtistID) (array "properties" Zu lesende Künstler-Eigenschaften) Liest die Eigenschaften eines Künstler aus.
 * @method null GetArtists(array $Params) Liest einen Teil der Eigenschaften aller Künstler aus.
 * @method null GetGenres(array $Params) Liest einen Teil der Eigenschaften aller Genres aus.
 * @method null GetRecentlyAddedAlbums(array $Params) Liest die Eigenschaften der zuletzt hinzugefügten Alben aus.
 * @method null GetRecentlyAddedSongs(array $Params) Liest die Eigenschaften der zuletzt hinzugefügten Songs aus.
 * @method null GetRecentlyPlayedAlbums(array $Params) Liest die Eigenschaften der zuletzt abgespielten Alben aus.
 * @method null GetRecentlyPlayedSongs(array $Params) Liest die Eigenschaften der zuletzt abgespielten Songs aus.
 * @method null GetSongDetails(array $Params) (string "songid" SongID) (array "properties" Zu lesende Song-Eigenschaften) Liest die Eigenschaften eines Songs aus.
 * @method null GetSongs(array $Params) Liest die Eigenschaften aller Songs aus.
 * @method null Scan() Startet das Scannen von PVR-Kanälen oder von Quellen für neue Einträge in der Datenbank.
 * @method null GetFavourites(array $Params) Liest die Eigenschaften aller Favoriten aus.
 * @method null GetSources(array $Params) (string "media"  enum["video", "music", "pictures", "files", "programs"]) Liest die Quellen.
 * @method null GetFileDetails(array $Params) (string "file" Dateiname) (string "media"  enum["video", "music", "pictures", "files", "programs"]) (array "properties" Zu lesende Eigenschaften)) Liest die Quellen.
 * @method null GetDirectory(array $Params) (string "directory" Verzeichnis welches gelesen werden soll.)) Liest ein Verzeichnis aus.
 * @method null SetFullscreen(array $Params) (bool "fullscreen")
 * @method null ShowNotification($Data) ???
 * @method null ActivateWindow(array $Params) (int "window" ID des Fensters)) Aktiviert ein Fenster.
 * @method null Up Tastendruck hoch.
 * @method null Down Tastendruck runter.
 * @method null Left Tastendruck links.
 * @method null Right Tastendruck right.
 * @method null Back Tastendruck zurück.
 * @method null ContextMenu Tastendruck Context-Menü.
 * @method null Home Tastendruck Home.
 * @method null Info Tastendruck Info.
 * @method null Select Tastendruck Select.
 * @method null ShowOSD OSD Anzeigen.
 * @method null ShowCodec Codec-Info anzeigen.
 * @method null ExecuteAction(array $Params) (string "action" Die auszuführende Aktion)) Sendet eine Aktion.
 * @method null SendText(array $Params) (string "text" Zu sender String) (bool "done" True zum beenden der Eingabe)) Sendet einen Eingabetext.
 *
 * @method null Record(array $Params) (bool "record" Starten/Stoppen) (string "channel" Kanal für die Aufnahme) Startet/Beendet eine laufende Aufnahme.
 *
 * @method null GetBroadcasts(array $Params)
 * @method null GetBroadcastDetails(array $Params)
 * @method null GetChannels(array $Params)
 * @method null GetChannelDetails(array $Params)
 * @method null GetChannelGroups(array $Params)
 * @method null GetChannelGroupDetails(array $Params)
 * @method null GetRecordings(array $Params)
 * @method null GetRecordingDetails(array $Params)
 * @method null GetTimers(array $Params)
 * @method null GetTimerDetails(array $Params)
 *
 * @method null GetActivePlayers
 * @method null GetItem(array $Params) (string "playerid" PlayerID) (array "properties" Zu lesende Eigenschaften) Liest die Eigenschaften eines Players aus.
 * @method null GetPlayers
 * @method null GetProperties(array $Params) (string "playerid" PlayerID) (array "properties" Zu lesende Eigenschaften) Liest die Eigenschaften eines Players aus.
 * @method null GoTo(array $Params)
 * @method null Move
 * @method null Open(array $Params)
 * @method null PlayPause(array $Params)
 * @method null Rotate
 * @method null Seek(array $Params)
 * @method null SetAudioStream(array $Params)
 * @method null SetPartymode(array $Params)
 * @method null SetRepeat(array $Params)
 * @method null SetShuffle(array $Params)
 * @method null SetSpeed(array $Params)
 * @method null SetSubtitle(array $Params)
 * @method null Stop(array $Params)
 * @method null Zoom
 *
 * @method null Add(array $Params)
 * @method null Clear(array $Params)
 * @method null GetItems
 * @method null GetPlaylists
 * @method null Insert
 * @method null Remove
 * @method null Swap
 *
 * @method null Shutdown Führt einen Shutdown auf Betriebssystemebene aus.
 * @method null Hibernate Führt einen Hibernate auf Betriebssystemebene aus.
 * @method null Suspend Führt einen Suspend auf Betriebssystemebene aus.
 * @method null Reboot Führt einen Reboot auf Betriebssystemebene aus.
 * @method null EjectOpticalDrive Öffnet das Optische Laufwerk.
 * @method null GetEpisodeDetails(array $Params) (string "episodeid" EpisodeID) (array "properties" Zu lesende Episoden-Eigenschaften) Liest die Eigenschaften eine Episode aus.
 * @method null GetEpisodes(array $Params) Liest die Eigenschaften aller Episoden aus.
 * @method null GetRecentlyAddedEpisodes(array $Params) Liest die Eigenschaften der zuletzt hinzugefügten Episoden aus.
 * @method null GetMovieDetails(array $Params) (string "movieid" MovieID) (array "properties" Zu lesende Films-Eigenschaften) Liest die Eigenschaften eines Film aus.
 * @method null GetMovies(array $Params) Liest die Eigenschaften aller Filme aus.
 * @method null GetRecentlyAddedMovies(array $Params) Liest die Eigenschaften der zuletzt hinzugefügten Filme aus.
 * @method null GetMovieSetDetails(array $Params) (string "setid" SetID) (array "properties" Zu lesende Movie-Set-Eigenschaften) Liest die Eigenschaften eines Movie-Set aus.
 * @method null GetMovieSets(array $Params)  Liest die Eigenschaften alle Movie-Sets aus.
 * @method null GetMusicVideoDetails(array $Params) (string "musicvideoid" MusicVideoID) (array "properties" Zu lesende Musikvideo-Eigenschaften) Liest die Eigenschaften eines Musikvideos aus.
 * @method null GetRecentlyAddedMusicVideos(array $Params) Liest die Eigenschaften der zuletzt hinzugefügten Musikvideos aus.
 * @method null GetSeasons(array $Params) (string "tvshowid" TVShowID) (array "properties" Zu lesende Season Eigenschaften) Liest die Eigenschaften einer Season aus.
 * @method null GetTVShowDetails(array $Params) (string "tvshowid" TVShowID) (array "properties" Zu lesende TV-Serien Eigenschaften) Liest die Eigenschaften einer TV-Serie.
 * @method null GetTVShows(array $Params) Liest die Eigenschaften alle TV-Serien.
 */
class Kodi_RPC_Data extends stdClass
{
    public static $MethodTyp = 0;
    public static $EventTyp = 1;
    public static $ResultTyp = 2;

    /**
     * Typ der Daten
     * @access private
     * @var int [Kodi_RPC_Data::EventTyp, Kodi_RPC_Data::ParamTyp, Kodi_RPC_Data::ResultTyp]
     */
    private ?int $Typ;

    /**
     * RPC-Namespace
     * @access private
     * @var string
     */
    private ?string $Namespace;

    /**
     * Name der Methode
     * @access private
     * @var string
     */
    private ?string $Method;

    /**
     * Enthält Fehlermeldungen der Methode
     * @access private
     * @var object
     */
    private mixed $Error;

    /**
     * Parameter der Methode
     * @access private
     * @var object
     */
    private mixed $Params;

    /**
     * Antwort der Methode
     * @access private
     * @var object
     */
    private mixed $Result;

    /**
     * Id des RPC-Objektes
     * @access private
     * @var int
     */
    private ?int $Id;

    /**
     * Erstellt ein Kodi_RPC_Data Objekt.
     *
     * @access public
     * @param ?string $Namespace [optional] Der RPC Namespace
     * @param ?string $Method [optional] RPC-Methode
     * @param array|object|null $Params [optional] Parameter der Methode
     * @param ?int $Id [optional] Id des RPC-Objektes
     * @return Kodi_RPC_Data
     */
    public function __construct(?string $Namespace = null, ?string $Method = null, array|object|null $Params = null, ?int $Id = null)
    {
        $this->Typ = null;
        $this->Namespace = null;
        $this->Method = null;
        $this->Error = null;
        $this->Params = null;
        $this->Result = null;
        $this->Id = null;

        if (!is_null($Namespace)) {
            $this->Namespace = $Namespace;
        }
        if (is_null($Method)) {
            $this->Typ = self::$ResultTyp;
        } else {
            $this->Method = $Method;
            $this->Typ = self::$MethodTyp;
        }
        if (is_array($Params)) {
            $this->Params = (object) $Params;
        }
        if (is_object($Params)) {
            $this->Params = (object) $Params;
        }
        if (is_null($Id)) {
            $this->Id = (int) round(explode(' ', microtime())[0] * 10000);
        } else {
            if ($Id > 0) {
                $this->Id = $Id;
            } else {
                $this->Typ = self::$EventTyp;
            }
        }
    }

    /**
     *
     * @access public
     * @param string $name PropertyName
     * @return mixed Value of Name
     */
    public function __get(string $name): mixed
    {
        return $this->{$name};
    }

    /**
     * Führt eine RPC-Methode aus.
     *
     * @access public
     * @param string $name Auszuführende RPC-Methode
     * @param object|array $arguments Parameter der RPC-Methode.
     */
    public function __call(string $name, array $arguments): void
    {
        $this->Method = $name;
        $this->Typ = self::$MethodTyp;
        if (count($arguments) == 0) {
            $this->Params = new stdClass();
        } else {
            if (is_array($arguments[0])) {
                $this->Params = (object) $arguments[0];
            }
            if (is_object($arguments[0])) {
                $this->Params = $arguments[0];
            }
        }
        $this->Id = (int) round(explode(' ', microtime())[0] * 10000);
    }

    /**
     * GetCalledMethod
     *
     * @access public
     * @return string|null
     */
    public function GetCalledMethod(): ?string
    {
        if (!is_null($this->Namespace)) {
            return $this->Namespace . '.' . $this->Method;
        } else {
            return $this->Method;
        }
    }

    /**
     * Gibt die RPC Antwort auf eine Anfrage zurück
     *
     * @access public
     * @return array|object|mixed|KodiRPCException Enthält die Antwort des RPC-Server. Im Fehlerfall wird ein Objekt vom Typ KodiRPCException zurückgegeben.
     */
    public function GetResult(): mixed
    {
        if (!is_null($this->Error)) {
            return $this->GetErrorObject();
        }
        if (!is_null($this->Result)) {
            return $this->Result;
        }
        return [];
    }

    /**
     * Gibt die Daten eines RPC-Event zurück.
     *
     * @access public
     * @return object|mixed  Enthält die Daten eines RPC-Event des RPC-Server.
     */
    public function GetEvent(): mixed
    {
        if (property_exists($this->Params, 'data')) {
            return $this->Params->data;
        } else {
            return null;
        }
    }

    /**
     * Schreibt die Daten aus $Data in das Kodi_RPC_Data-Objekt.
     *
     * @access public
     * @param object $Data Muss ein Objekt sein, welche vom Kodi-Splitter erzeugt wurde.
     */
    public function CreateFromGenericObject(object $Data): void
    {
        if (property_exists($Data, 'Error')) {
            $this->Error = $Data->Error;
        }
        if (property_exists($Data, 'Result')) {
            $this->Result = $Data->Result;
        }
        if (property_exists($Data, 'Namespace')) {
            $this->Namespace = $Data->Namespace;
        }
        if (property_exists($Data, 'Method')) {
            $this->Method = $Data->Method;
            $this->Typ = self::$MethodTyp;
        } else {
            $this->Typ = self::$ResultTyp;
        }
        if (property_exists($Data, 'Params')) {
            $this->Params = $Data->Params;
        }

        if (property_exists($Data, 'Id')) {
            $this->Id = $Data->Id;
        } else {
            $this->Typ = self::$EventTyp;
            $this->Id = null; // Events haben keine Id
        }

        if (property_exists($Data, 'Typ')) {
            $this->Typ = $Data->Typ;
        }
    }

    /**
     * Erzeugt einen, mit der GUID versehenen, JSON-kodierten String.
     *
     * @access public
     * @param string $GUID Die Interface-GUID welche mit in den JSON-String integriert werden soll.
     * @return string JSON-kodierter String für IPS-Dateninterface.
     */
    public function ToJSONString(string $GUID): string
    {
        $SendData = new stdClass();
        $SendData->DataID = $GUID;
        if (!is_null($this->Id)) {
            $SendData->Id = $this->Id;
        }
        if (!is_null($this->Namespace)) {
            $SendData->Namespace = $this->Namespace;
        }
        if (!is_null($this->Method)) {
            $SendData->Method = $this->Method;
        }
        if (!is_null($this->Params)) {
            $SendData->Params = $this->Params;
        }
        if (!is_null($this->Error)) {
            $SendData->Error = $this->Error;
        }
        if (!is_null($this->Result)) {
            $SendData->Result = $this->Result;
        }
        if (!is_null($this->Typ)) {
            $SendData->Typ = $this->Typ;
        }
        return json_encode($SendData, JSON_PRESERVE_ZERO_FRACTION);
    }

    /**
     * Schreibt die Daten aus $Data in das Kodi_RPC_Data-Objekt.
     *
     * @access public
     * @param string $Data Ein JSON-kodierter RPC-String vom RPC-Server.
     * @return bool true bei Erfolg, sonst false.
     */
    public function CreateFromJSONString(string $Data): bool
    {
        $Json = json_decode($Data);
        if (is_null($Json)) {
            return false;
        }
        if (property_exists($Json, 'error')) {
            $this->Error = $Json->error;
        }
        if (property_exists($Json, 'method')) {
            $part = explode('.', $Json->method);
            $this->Namespace = array_shift($part);
            $this->Method = implode('.', $part);
        }
        if (property_exists($Json, 'params')) {
            $this->Params = $Json->params;
        }
        if (property_exists($Json, 'result')) {
            $this->Result = $Json->result;
            $this->Typ = self::$ResultTyp;
        }
        if (property_exists($Json, 'id')) {
            $this->Id = $Json->id;
        } else {
            $this->Id = null;
            $this->Typ = self::$EventTyp;
        }
        return true;
    }

    /**
     * Erzeugt einen, mit der GUID versehenen, JSON-kodierten String zum versand an den RPC-Server.
     *
     * @access public
     * @param string $GUID Die Interface-GUID welche mit in den JSON-String integriert werden soll.
     * @return string JSON-kodierter String für IPS-Dateninterface.
     */
    public function ToRPCJSONString(string $GUID): string
    {
        $RPC = new stdClass();
        $RPC->jsonrpc = '2.0';
        $RPC->method = $this->Namespace . '.' . $this->Method;
        if (!is_null($this->Params)) {
            $RPC->params = $this->Params;
        }
        $RPC->id = $this->Id;
        $SendData = new stdClass();
        $SendData->DataID = $GUID;
        $SendData->Buffer = bin2hex(json_encode($RPC, JSON_PRESERVE_ZERO_FRACTION));
        return json_encode($SendData);
    }

    /**
     * Erzeugt einen, JSON-kodierten String zum versand an den RPC-Server.
     *
     * @access public
     * @return string JSON-kodierter String.
     */
    public function ToRawRPCJSONString(): string
    {
        $RPC = new stdClass();
        $RPC->jsonrpc = '2.0';
        if (!is_null($this->Namespace)) {
            $RPC->method = $this->Namespace . '.' . $this->Method;
        } else {
            $RPC->method = $this->Method;
        }
        if (!is_null($this->Params)) {
            $RPC->params = $this->Params;
        }
        $RPC->id = $this->Id;
        return json_encode($RPC, JSON_PRESERVE_ZERO_FRACTION);
    }

    /**
     * Erzeugt aus dem $Item ein Array.
     *
     * @access public
     * @param object $Item Das Objekt welches zu einem Array konvertiert wird.
     * @return array Das konvertierte Objekt als Array.
     */
    public function ToArray(mixed $Item): array
    {
        return json_decode(json_encode($Item), true);
    }

    /**
     * Gibt ein Objekt KodiRPCException mit den enthaltenen Fehlermeldung des RPC-Servers zurück.
     *
     * @access private
     * @return KodiRPCException  Enthält die Daten der Fehlermeldung des RPC-Server.
     */
    private function GetErrorObject(): KodiRPCException
    {
        if (property_exists($this->Error, 'data')) {
            if (property_exists($this->Error->data, 'stack')) {
                if (property_exists($this->Error->data->stack, 'message')) {
                    return new KodiRPCException((string) $this->Error->data->stack->message, (int) $this->Error->code);
                } else {
                    return new KodiRPCException((string) $this->Error->data->message . ':' . (string) $this->Error->data->stack->name, (int) $this->Error->code);
                }
            } else {
                return new KodiRPCException($this->Error->data->message, (int) $this->Error->code);
            }
        } else {
            return new KodiRPCException((string) $this->Error->message, (int) $this->Error->code);
        }
    }
}

/**
 * Zerlegt den TCP-Datenstrom von Kodi in einzelne JSON-Objekte.
 *
 * Kodi sendet JSON-Objekte ohne Trennzeichen direkt hintereinander. Die Klasse zählt die Klammern
 * der obersten Ebene und beachtet dabei Strings und Escape-Zeichen. Klammern (auch die Folge `}{`)
 * innerhalb eines Strings trennen daher keine Nachricht.
 * Bytes zwischen den Objekten, die nicht zu einem Objekt gehören, werden verworfen.
 *
 * @package       Kodi
 * @author        Michael Tröger <micha@nall-chan.net>
 * @copyright     2026 Michael Tröger
 * @license       https://creativecommons.org/licenses/by-nc-sa/4.0/ CC BY-NC-SA 4.0
 * @version       3.12
 */
class Kodi_JSON_StreamSplitter
{
    /**
     * Schneidet vollständige JSON-Objekte aus dem Stream.
     *
     * @access public
     * @param string $Stream Der Stream (Rest der letzten Verarbeitung plus neue Daten).
     * @return array{0: string[], 1: string, 2: int} Vollständige Objekte, unvollständiger Rest (beginnt mit `{`), Anzahl verworfener Bytes.
     */
    public static function Split(string $Stream): array
    {
        $Objects = [];
        $Skipped = 0;
        $Length = strlen($Stream);
        $Pos = 0;
        while ($Pos < $Length) {
            $Start = strpos($Stream, '{', $Pos);
            if ($Start === false) {
                $Skipped += $Length - $Pos;
                return [$Objects, '', $Skipped];
            }
            $Skipped += $Start - $Pos;
            $End = self::FindObjectEnd($Stream, $Start, $Length);
            if ($End === false) {
                return [$Objects, substr($Stream, $Start), $Skipped];
            }
            $Objects[] = substr($Stream, $Start, $End - $Start + 1);
            $Pos = $End + 1;
        }
        return [$Objects, '', $Skipped];
    }

    /**
     * Sucht die schließende Klammer des Objekts, das an $Start beginnt.
     *
     * @access private
     * @param string $Stream Der Stream.
     * @param int $Start Position der öffnenden Klammer.
     * @param int $Length Länge des Streams.
     * @return int|false Position der schließenden Klammer oder false, wenn das Objekt unvollständig ist.
     */
    private static function FindObjectEnd(string $Stream, int $Start, int $Length): int|false
    {
        $Depth = 0;
        $InString = false;
        $Pos = $Start;
        while ($Pos < $Length) {
            if ($InString) {
                // Bis zum nächsten Anführungszeichen oder Escape-Zeichen springen
                $Pos += strcspn($Stream, '"\\', $Pos);
                if ($Pos >= $Length) {
                    return false;
                }
                if ($Stream[$Pos] === '\\') {
                    $Pos += 2; // Das maskierte Zeichen überspringen
                    continue;
                }
                $InString = false;
                $Pos++;
                continue;
            }
            $Pos += strcspn($Stream, '"{}', $Pos);
            if ($Pos >= $Length) {
                return false;
            }
            switch ($Stream[$Pos]) {
                case '"':
                    $InString = true;
                    break;
                case '{':
                    $Depth++;
                    break;
                case '}':
                    $Depth--;
                    if ($Depth === 0) {
                        return $Pos;
                    }
                    break;
            }
            $Pos++;
        }
        return false;
    }
}
