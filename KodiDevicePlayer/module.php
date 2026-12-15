<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/KodiClass.php';  // diverse Klassen

/**
 * KodiDevicePlayer Klasse für den Namespace Player der KODI-API.
 * Erweitert KodiBase.
 *
 * @project       KodiDevicePlayer
 * @file          module.php
 * @package       Kodi
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       3.12
 * @example <b>Ohne</b>
 *
 * @property bool $isActive
 * @property int $PlayerId
 *
 *
 * @property string $Namespace RPC-Namespace
 * @property array $Properties Alle Properties des RPC-Namespace
 * @property array $PartialProperties Ein Teil der Properties des RPC-Namespace für Statusmeldungen
 * @property array $ItemList Alle Properties eines Item
 * @property array $ItemListSmall Kleiner Teil der Properties eines Item
 * @property array $Playertype Key ist der Medientyp, Value die PlayerID
 */
class KodiDevicePlayer extends KodiBase
{
    /** Medientypen von LoadEx => [Feld im Item von Player.Open, Wert ist eine ID, Zusatzfelder]. */
    public const LoadTypes = [
        'Album'              => ['albumid', true, []],
        'Artist'             => ['artistid', true, []],
        'Genre'              => ['genreid', true, []],
        'Song'               => ['songid', true, []],
        'Movie'              => ['movieid', true, []],
        'Episode'            => ['episodeid', true, []],
        'Musicvideo'         => ['musicvideoid', true, []],
        'Channel'            => ['channelid', true, []],
        'Recording'          => ['recordingid', true, []],
        'File'               => ['file', false, []],
        'Directory'          => ['directory', false, []],
        'DirectoryRecursive' => ['directory', false, ['recursive' => true]],
        'Playlist'           => ['playlistid', true, []]
    ];

    /** Bildformate von Player.SetViewMode / Player.GetViewMode (Kodi 21), Index = Wert der Statusvariable. */
    public const ViewModes = [
        'normal',
        'zoom',
        'stretch4x3',
        'widezoom',
        'stretch16x9',
        'original',
        'stretch16x9nonlin',
        'zoom120width',
        'zoom110width'
    ];
    public const GUIDApplication = '{3AF936C4-9B31-48EC-84D8-A30F0BEF104C}';
    public const GUIDPlaylist = '{7D73D0FF-0CC7-43D0-A196-0D6143E52756}';

    /**
     * Links für die Mediaplayer-Kachel.
     * Key ist der Ident des Links, Value die Quelle (Modul-GUID) und der Ident der Zielvariable.
     */
    public const TileLinks = [
        'LinkVolume'   => ['Module' => self::GUIDApplication, 'Ident' => 'volume', 'Position' => 4],
        'LinkMute'     => ['Module' => self::GUIDApplication, 'Ident' => 'mute', 'Position' => 5],
        'LinkPlaylist' => ['Module' => self::GUIDPlaylist, 'Ident' => 'CurrentPlaylist', 'Position' => 28]
    ];
    /**
     * PlayerID für Audio
     *
     * @access private
     * @static int
     * @value 0
     */
    public const Audio = 0;

    /**
     * PlayerID für Video
     *
     * @access private
     * @static int
     * @value 1
     */
    public const Video = 1;

    /**
     * PlayerID für Bilder
     *
     * @access private
     * @static int
     * @value 2
     */
    public const Picture = 2;

    /**
     * Idents früherer Versionen, für die es eine kompatible aktuelle Variable gibt.
     * Key ist der alte Ident, Value der neue Ident und der Variablentyp.
     */
    private const LegacyVariablesRename = [
        'totaltime'  => ['Ident' => 'duration', 'Type' => VARIABLETYPE_STRING],
        'shuffeld'   => ['Ident' => 'shuffled', 'Type' => VARIABLETYPE_BOOLEAN],
        '_speed'     => ['Ident' => 'speed', 'Type' => VARIABLETYPE_INTEGER],
        'audioindex' => ['Ident' => 'audiostream', 'Type' => VARIABLETYPE_INTEGER]
    ];

    /**
     * Idents früherer Versionen ohne aktuelle Entsprechung.
     */
    private const LegacyVariablesObsolete = [
        'type',
        'isactive',
        '_isactive',
        'audiocodec',
        'audiolanguage',
        'audiobitrate',
        'audiochannels',
        'audiostreams',
        'subtitles',
        'subtitleenabled'
    ];

    protected static $Namespace = 'Player';
    protected static $Properties = [
        'type',
        'partymode',
        'speed',
        'time',
        'percentage',
        'cachepercentage',
        'totaltime',
        'playlistid',
        'position',
        'repeat',
        'shuffled',
        'canseek',
        'canchangespeed',
        'canmove',
        'canzoom',
        'canrotate',
        'canshuffle',
        'canrepeat',
        'currentaudiostream',
        'audiostreams',
        'subtitleenabled',
        'currentsubtitle',
        'subtitles',
        'live',
        'currentvideostream',
        'videostreams'
    ];
    protected static $PartialProperties = [
        'type',
        'partymode',
        'speed',
        'time',
        'percentage',
        'repeat',
        'shuffled',
        'currentaudiostream',
        'subtitleenabled',
        'currentsubtitle',
        'currentvideostream'
    ];
    protected static $ItemList = [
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
        'channel',
        'channeltype',
        'hidden',
        'locked',
        'channelnumber',
        'starttime',
        'endtime'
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
    protected static $Playertype = [
        'unknown'   => -1,
        'song'      => 0,
        'audio'     => 0,
        'radio'     => 0,
        'video'     => 1,
        'episode'   => 1,
        'movie'     => 1,
        'tv'        => 1,
        'picture'   => 2,
        'pictures'  => 2
    ];

    /**
     * Interne Funktion des SDK.
     *
     * @access public
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyInteger(KodiProperties::PlayerID, static::Audio);
        $this->PlayerId = static::Audio;
        $this->RegisterPropertyInteger(KodiProperties::CoverSize, 300);
        $this->RegisterPropertyString(KodiProperties::CoverTyp, 'thumb');
        $this->RegisterPropertyBoolean(KodiProperties::ShowVideoStream, true);
        $this->RegisterPropertyBoolean(KodiProperties::ShowAudioDelay, true);
        $this->RegisterPropertyBoolean(KodiProperties::ShowViewMode, true);
        $this->RegisterPropertyBoolean(KodiProperties::ShowTempo, true);
        $this->RegisterTimer(KodiTimers::PlayerStatus, 0, 'KODIPLAYER_RequestState($_IPS[\'TARGET\'],"PARTIAL");');
        $this->isActive = false;
    }

    /**
     * Interne Funktion des SDK.
     *
     * @access public
     */
    public function Destroy(): void
    {
        if (IPS_GetKernelRunlevel() != KR_READY) {
            parent::Destroy();
            return;
        }
        if (!IPS_InstanceExists($this->InstanceID)) {
            $CoverID = @IPS_GetObjectIDByIdent('CoverIMG', $this->InstanceID);
            if ($CoverID > 0) {
                @IPS_DeleteMedia($CoverID, true);
            }
            //Profile löschen
            $this->UnregisterProfile(KodiProfiles::AudioStream($this->InstanceID));
            $this->UnregisterProfile(KodiProfiles::Subtitels($this->InstanceID));
            $this->UnregisterProfile(KodiProfiles::Speed($this->InstanceID));
            $this->UnregisterProfile($this->GetVideoStreamProfile());
        }
        parent::Destroy();
    }

    /**
     * Interne Funktion des SDK.
     * Wird beim Start von Symcon und nach einem Modul-Update ausgeführt.
     * Migriert Statusvariablen alter Versionen. Bestehende Instanzen erhalten die mit 3.10 neuen
     * Statusvariablen (Videospur, Audio-Verzögerung, Bildformat, Tempo) nicht ungefragt, die Eigenschaften
     * werden für sie auf false gesetzt. Neue Instanzen (ohne Migrate) legen sie an.
     *
     * @access public
     * @param string $JSONData Die Konfiguration der Instanz als JSON-String.
     * @return string Die übernommene Konfiguration als JSON-String.
     */
    public function Migrate(string $JSONData): string
    {
        if (IPS_GetKernelRunlevel() == KR_READY) {
            $this->MigrateLegacyVariables();
        }
        $Data = json_decode($JSONData);
        if (property_exists($Data->configuration, KodiProperties::ShowVideoStream)) {
            return '';
        }
        $Data->configuration->{KodiProperties::ShowVideoStream} = false;
        $Data->configuration->{KodiProperties::ShowAudioDelay} = false;
        $Data->configuration->{KodiProperties::ShowViewMode} = false;
        $Data->configuration->{KodiProperties::ShowTempo} = false;
        return json_encode($Data);
    }

    /**
     * Interne Funktion des SDK.
     *
     * @access public
     */
    public function ApplyChanges(): void
    {
        $this->PlayerId = $this->ReadPropertyInteger(KodiProperties::PlayerID);
        $this->UnregisterProfile(KodiProfiles::Repeat);
        $this->UnregisterProfile(KodiProfiles::Status);

        $this->RegisterProfileInteger(KodiProfiles::Intensity, 'Intensity', '', ' %', 0, 100, 1);

        switch ($this->PlayerId) {
            case self::Audio:
                $this->UnregisterVariable(KodiVariables::ShowTitle);
                $this->UnregisterVariable(KodiVariables::Season);
                $this->UnregisterVariable(KodiVariables::Episode);
                $this->UnregisterVariable(KodiVariables::Plot);
                $this->UnregisterVariable(KodiVariables::AudioStream);
                $this->UnregisterVariable(KodiVariables::Subtitle);
                $this->UnregisterProfile(KodiProfiles::AudioStream($this->InstanceID));
                $this->UnregisterProfile(KodiProfiles::Subtitels($this->InstanceID));
                $this->UnregisterVideoVariables();

                $this->RegisterProfileIntegerEx(KodiProfiles::Speed($this->InstanceID), 'Intensity', '', '', [
                    [-32, '32 <<', '', -1],
                    [-16, '16 <<', '', -1],
                    [-8, '8 <<', '', -1],
                    [-4, '4 <<', '', -1],
                    [-2, '2 <<', '', -1],
                    [-1, '1 <<', '', -1],
                    [0, 'Pause', '', 0x0000FF],
                    [1, 'Play', '', 0x00FF00],
                    [2, '2 >>', '', -1],
                    [4, '4 >>', '', -1],
                    [8, '8 >>', '', -1],
                    [16, '16 >>', '', -1],
                    [32, '32 >>', '', -1]
                ]);

                $this->RegisterVariableString(KodiVariables::Album, $this->Translate('Album'), '', 15);
                $this->RegisterVariableInteger(KodiVariables::Track, $this->Translate('Track'), '', 16);
                $this->RegisterVariableInteger(KodiVariables::Disc, $this->Translate('Disc'), '', 17);
                $this->RegisterVariableString(KodiVariables::Artist, $this->Translate('Artist'), '~Artist', 20);
                $this->RegisterVariableString(KodiVariables::Lyrics, $this->Translate('Lyrics'), '', 30);
                $this->RegisterVariableBoolean(KodiVariables::PartyMode, $this->Translate('Partymode'), '~Switch', 13);
                $this->EnableAction(KodiVariables::PartyMode);
                $this->RegisterVariableInteger(KodiVariables::Repeat, $this->Translate('Repeat'), '~Repeat', 11);
                $this->EnableAction(KodiVariables::Repeat);
                $this->RegisterVariableInteger(KodiVariables::Year, $this->Translate('Year'), '', 19);
                $this->RegisterVariableString(KodiVariables::Genre, $this->Translate('Genre'), '', 21);
                $this->RegisterVariableString(KodiVariables::Duration, $this->Translate('Duration'), '', 24);
                $this->RegisterVariableString(KodiVariables::Time, $this->Translate('Runtime'), '', 25);
                break;
            case self::Video:
                $this->UnregisterVariable(KodiVariables::Album);
                $this->UnregisterVariable(KodiVariables::Track);
                $this->UnregisterVariable(KodiVariables::Disc);
                $this->UnregisterVariable(KodiVariables::Artist);
                $this->UnregisterVariable(KodiVariables::Lyrics);

                $this->RegisterProfileIntegerEx(KodiProfiles::AudioStream($this->InstanceID), '', '', '', [
                    [0, '1', '', -1]
                ]);
                $this->RegisterProfileIntegerEx(KodiProfiles::Speed($this->InstanceID), 'Intensity', '', '', [
                    [-32, '32 <<', '', -1],
                    [-16, '16 <<', '', -1],
                    [-8, '8 <<', '', -1],
                    [-4, '4 <<', '', -1],
                    [-2, '2 <<', '', -1],
                    [-1, '1 <<', '', -1],
                    [0, 'Pause', '', 0x0000FF],
                    [1, 'Play', '', 0x00FF00],
                    [2, '2 >>', '', -1],
                    [4, '4 >>', '', -1],
                    [8, '8 >>', '', -1],
                    [16, '16 >>', '', -1],
                    [32, '32 >>', '', -1]
                ]);

                $this->RegisterVariableString(KodiVariables::ShowTitle, $this->Translate('Series'), '', 13);
                $this->RegisterVariableString(KodiVariables::Channel, $this->Translate('Channel'), '', 13);
                $this->RegisterVariableInteger(KodiVariables::Season, $this->Translate('Season'), '', 15);
                $this->RegisterVariableInteger(KodiVariables::Episode, $this->Translate('Episode'), '', 16);

                $this->RegisterVariableString(KodiVariables::Plot, $this->Translate('Plot'), '~TextBox', 19);
                $this->RegisterVariableInteger(KodiVariables::AudioStream, $this->Translate('Audiostream'), KodiProfiles::AudioStream($this->InstanceID), 30);

                $this->RegisterProfileIntegerEx(KodiProfiles::Subtitels($this->InstanceID), '', '', '', [
                    [-1, $this->Translate('Off'), '', -1],
                    [0, 'Extern', '', -1]
                ]);
                $this->RegisterVariableInteger(KodiVariables::Subtitle, $this->Translate('Active subtitle'), KodiProfiles::Subtitels($this->InstanceID), 41);
                $this->RegisterVideoVariables();
                $this->RegisterVariableBoolean(KodiVariables::PartyMode, $this->Translate('Partymode'), '~Switch', 13);
                $this->EnableAction(KodiVariables::PartyMode);
                $this->RegisterVariableInteger(KodiVariables::Repeat, $this->Translate('Repeat'), '~Repeat', 11);
                $this->EnableAction(KodiVariables::Repeat);
                $this->RegisterVariableInteger(KodiVariables::Year, $this->Translate('Year'), '', 19);
                $this->RegisterVariableString(KodiVariables::Genre, $this->Translate('Genre'), '', 21);
                $this->RegisterVariableString(KodiVariables::Duration, $this->Translate('Duration'), '', 24);
                $this->RegisterVariableString(KodiVariables::Time, $this->Translate('Runtime'), '', 25);
                break;

            case self::Picture:

                $this->UnregisterVariable(KodiVariables::ShowTitle);
                $this->UnregisterVariable(KodiVariables::Season);
                $this->UnregisterVariable(KodiVariables::Episode);
                $this->UnregisterVariable(KodiVariables::Plot);
                $this->UnregisterVariable(KodiVariables::AudioStream);
                $this->UnregisterVariable(KodiVariables::Subtitle);
                $this->UnregisterProfile(KodiProfiles::AudioStream($this->InstanceID));
                $this->UnregisterProfile(KodiProfiles::Subtitels($this->InstanceID));

                $this->UnregisterVariable(KodiVariables::Album);
                $this->UnregisterVariable(KodiVariables::Track);
                $this->UnregisterVariable(KodiVariables::Disc);
                $this->UnregisterVariable(KodiVariables::Artist);
                $this->UnregisterVariable(KodiVariables::Lyrics);

                $this->UnregisterVariable(KodiVariables::PartyMode);
                $this->UnregisterVariable(KodiVariables::Repeat);
                $this->UnregisterVariable(KodiVariables::Year);
                $this->UnregisterVariable(KodiVariables::Genre);
                $this->UnregisterVariable(KodiVariables::Duration);
                $this->UnregisterVariable(KodiVariables::Time);
                $this->UnregisterVideoVariables();
                $this->UnregisterVariable(KodiVariables::Tempo);

                $this->RegisterProfileIntegerEx(KodiProfiles::Speed($this->InstanceID), 'Intensity', '', '', [
                    [-1, $this->Translate('Back'), '', -1],
                    [0, 'Pause', '', 0x0000FF],
                    [1, $this->Translate('Forward'), '', 0x00FF00],
                ]);

                break;
        }
        $this->RegisterVariableBoolean(KodiVariables::Shuffled, $this->Translate('Shuffle'), '~Shuffle', 12);
        $this->EnableAction(KodiVariables::Shuffled);

        $this->RegisterVariableString(KodiVariables::Label, $this->Translate('Title'), '~Song', 14);
        $this->RegisterVariableInteger(KodiVariables::Status, $this->Translate('Status'), '~PlaybackPreviousNext', 3);
        $this->EnableAction(KodiVariables::Status);
        $this->RegisterVariableInteger(KodiVariables::Speed, $this->Translate('Speed'), KodiProfiles::Speed($this->InstanceID), 10);
        $this->RegisterVariableFloat(KodiVariables::Percentage, $this->Translate('Position'), '~Progress', 26);
        $this->EnableAction(KodiVariables::Percentage);

        if (($this->PlayerId != self::Picture) && $this->ReadPropertyBoolean(KodiProperties::ShowTempo)) {
            // Kodi bietet die Tempi 0,8 bis 1,5 an (Einstellung im Player-Menü)
            $this->RegisterProfileFloat(KodiProfiles::Tempo, 'Speedo', '', ' x', 0.8, 1.5, 0.1, 1);
            $this->RegisterVariableFloat(KodiVariables::Tempo, $this->Translate('Tempo'), KodiProfiles::Tempo, 34);
            $this->EnableAction(KodiVariables::Tempo);
        } else {
            $this->UnregisterVariable(KodiVariables::Tempo);
        }

        $this->SetCover('');

        parent::ApplyChanges();

        // Vor KR_READY gibt es keinen aktiven Parent; KernelReady führt ApplyChanges später erneut vollständig aus
        if (IPS_GetKernelRunlevel() != KR_READY) {
            return;
        }

        $this->getActivePlayer();

        if ($this->isActive) {
            $this->GetItemInternal();
        }
        $this->ReloadForm(); // Force refresh TestCenter
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_GetItem'.
     * Holt die Daten des aktuellen wiedergegebenen Items, und gibt Diese als Array zurück.
     *
     * @access public
     * @return false|array Das Array mit den Eigenschaften des Item, im Fehlerfall false
     */
    public function GetItem(): false|array
    {
        if (!$this->isActive) {
            trigger_error($this->Translate('Player not active'), E_USER_NOTICE);
            return false;
        }
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetItem(['playerid' => $this->PlayerId, 'properties' => self::$ItemList]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret) || !isset($ret->item)) {
            return false;
        }
        return $KodiData->ToArray($ret->item);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_SetSubtitle'.
     * Deaktiviert oder aktiviert einen Untertitel
     *
     * @access public
     * @param int $Value Index des zu aktivierenden Untertitels, -1 für keinen.
     * @return bool true bei erfolgreicher Ausführung und dekodierung, sonst false.
     */
    public function SetSubtitle(int $Value): bool
    {
        if (!$this->isActive) {
            trigger_error($this->Translate('Player not active'), E_USER_NOTICE);
            return false;
        }
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        if ($Value == -1) {
            $KodiData->SetSubtitle(['playerid' => $this->PlayerId, 'subtitle' => 'off']);
        } else {
            $KodiData->SetSubtitle(['playerid' => $this->PlayerId, 'subtitle' => $Value, 'enable' => true]);
        }
        $ret = $this->Send($KodiData);
        if ($ret === 'OK') {
            $this->SetValueInteger(KodiVariables::Subtitle, $Value);
            return true;
        }
        trigger_error($this->Translate('Error on set subtitle.'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_SetAudioStream'.
     * Aktiviert einen bestimmten Audiostream.
     *
     * @access public
     * @param int $Value Index des zu aktivierenden Audiostream.
     * @return bool true bei erfolgreicher Ausführung und dekodierung, sonst false.
     */
    public function SetAudioStream(int $Value): bool
    {
        if (!$this->isActive) {
            trigger_error($this->Translate('Player not active'), E_USER_NOTICE);
            return false;
        }

        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->SetAudioStream(['playerid' => $this->PlayerId, 'stream' => $Value]);
        $ret = $this->Send($KodiData);
        if ($ret === 'OK') {
            return true;
        }
        trigger_error($this->Translate('Error on set audiostream.'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_SetVideoStream'.
     * Wechselt die Videospur (nur bei Medien mit mehreren Videospuren).
     *
     * @access public
     * @param int $Value Index der Videospur (Variable „Videospur“ bzw. KODIPLAYER_GetItem).
     * @return bool True bei Erfolg, sonst false.
     */
    public function SetVideoStream(int $Value): bool
    {
        if (!$this->CheckVideoPlayer()) {
            return false;
        }
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->SetVideoStream(['playerid' => $this->PlayerId, 'stream' => $Value]);
        $ret = $this->Send($KodiData);
        if ($ret === 'OK') {
            $this->SetValueInteger(KodiVariables::VideoStream, $Value);
            return true;
        }
        trigger_error($this->Translate('Error on set videostream.'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_AddSubtitle'.
     * Lädt eine zusätzliche Untertiteldatei zur aktuellen Wiedergabe.
     *
     * @access public
     * @param string $Subtitle Lokaler Pfad (aus Sicht von Kodi) oder URL der Untertiteldatei.
     * @return bool True bei Erfolg, sonst false.
     */
    public function AddSubtitle(string $Subtitle): bool
    {
        if (!$this->CheckVideoPlayer()) {
            return false;
        }
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->AddSubtitle(['playerid' => $this->PlayerId, 'subtitle' => $Subtitle]);
        $ret = $this->Send($KodiData);
        if ($ret === 'OK') {
            return true;
        }
        trigger_error($this->Translate('Error on add subtitle.'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_SetAudioDelay'.
     * Setzt die Verzögerung des Tons zum Bild.
     *
     * @access public
     * @param float $Value Verzögerung in Sekunden, Vielfache von 0,025. Standardbereich von Kodi -10 bis 10.
     * @return bool True bei Erfolg, sonst false.
     */
    public function SetAudioDelay(float $Value): bool
    {
        if (!$this->CheckVideoPlayer()) {
            return false;
        }
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->SetAudioDelay(['playerid' => $this->PlayerId, 'offset' => round($Value / 0.025) * 0.025]);
        $ret = $this->Send($KodiData);
        if (is_object($ret) && property_exists($ret, 'offset')) {
            $this->SetValueFloat(KodiVariables::AudioDelay, (float) $ret->offset);
            return true;
        }
        trigger_error($this->Translate('Error on set audio delay.'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_GetAudioDelay'.
     * Liest die aktuelle Verzögerung des Tons zum Bild.
     *
     * @access public
     * @return false|float Verzögerung in Sekunden oder false bei Fehler.
     */
    public function GetAudioDelay(): false|float
    {
        if (!$this->CheckVideoPlayer()) {
            return false;
        }
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetAudioDelay();
        $ret = $this->SendDirect($KodiData);
        if (is_object($ret) && property_exists($ret, 'offset')) {
            $this->SetValueFloat(KodiVariables::AudioDelay, (float) $ret->offset);
            return (float) $ret->offset;
        }
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_SetViewMode'.
     * Setzt das Bildformat der Videowiedergabe.
     *
     * @access public
     * @param string $Value Bildformat: normal, zoom, stretch4x3, widezoom, stretch16x9, original, stretch16x9nonlin, zoom120width oder zoom110width.
     * @return bool True bei Erfolg, sonst false.
     */
    public function SetViewMode(string $Value): bool
    {
        $Index = array_search($Value, self::ViewModes, true);
        if ($Index === false) {
            trigger_error(sprintf($this->Translate('Unknown view mode. Valid values: %s'), implode(', ', self::ViewModes)), E_USER_NOTICE);
            return false;
        }
        if (!$this->CheckVideoPlayer()) {
            return false;
        }
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->SetViewMode(['viewmode' => $Value]);
        $ret = $this->Send($KodiData);
        if ($ret === 'OK') {
            $this->SetValueInteger(KodiVariables::ViewMode, $Index);
            return true;
        }
        trigger_error($this->Translate('Error on set view mode.'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_GetViewMode'.
     * Liest das Bildformat und die Bildeinstellungen der Videowiedergabe.
     *
     * @access public
     * @return array|false Array mit viewmode, zoom, pixelratio, verticalshift und nonlinearstretch oder false bei Fehler.
     */
    public function GetViewMode(): false|array
    {
        if (!$this->CheckVideoPlayer()) {
            return false;
        }
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetViewMode();
        $ret = $this->SendDirect($KodiData);
        if (!is_object($ret) || !property_exists($ret, 'viewmode')) {
            return false;
        }
        $Index = array_search($ret->viewmode, self::ViewModes, true);
        if ($Index !== false) {
            $this->SetValueInteger(KodiVariables::ViewMode, $Index);
        }
        return $KodiData->ToArray($ret);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_SetTempo'.
     * Setzt das Wiedergabetempo mit Tonhöhenkorrektur.
     *
     * @access public
     * @param float $Value Tempo, z.B. 1.0 für normal. Kodi bietet 0.8 bis 1.5 an.
     * @return bool True bei Erfolg, sonst false.
     */
    public function SetTempo(float $Value): bool
    {
        if (!$this->isActive) {
            trigger_error($this->Translate('Player not active'), E_USER_NOTICE);
            return false;
        }
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->SetTempo(['playerid' => $this->PlayerId, 'tempo' => $Value]);
        $ret = $this->Send($KodiData);
        if (is_object($ret) && property_exists($ret, 'tempo')) {
            // Kodi meldet das tatsächlich gesetzte Tempo zurück, abfragen lässt es sich nicht.
            $this->SetValueFloat(KodiVariables::Tempo, (float) $ret->tempo);
            return true;
        }
        trigger_error($this->Translate('Error on set tempo.'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_Play'.
     * Starte die Wiedergabe des aktuelle pausierten Items.
     *
     * @access public
     * @return bool True bei Erfolg, sonst false.
     */
    public function Play(): bool
    {
        if (!$this->isActive) {
            if (!$this->LoadPlaylist()) {
                trigger_error($this->Translate('Error on send play.'), E_USER_NOTICE);
                return false;
            }
            return true;
        }

        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->PlayPause(['playerid' => $this->PlayerId, 'play' => true]);
        $ret = $this->Send($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret->speed === 1) {
            $this->SetValueInteger(KodiVariables::Status, 2);
            return true;
        }
        trigger_error($this->Translate('Error on send play.'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_Pause'.
     * Pausiert die Wiedergabe des aktuellen Items.
     *
     * @access public
     * @return bool True bei Erfolg, sonst false.
     */
    public function Pause(): bool
    {
        if (!$this->isActive) {
            trigger_error($this->Translate('Player not active'), E_USER_NOTICE);
            return false;
        }
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->PlayPause(['playerid' => $this->PlayerId, 'play' => false]);
        $ret = $this->Send($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret->speed === 0) {
            $this->SetValueInteger(KodiVariables::Status, 3);
            return true;
        }
        trigger_error($this->Translate('Error on send pause.'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_Stop'.
     * Stoppt die Wiedergabe des aktuellen Items.
     *
     * @access public
     * @return bool True bei Erfolg, sonst false.
     */
    public function Stop(): bool
    {
        if (!$this->isActive) {
            trigger_error($this->Translate('Player not active'), E_USER_NOTICE);
            return false;
        }
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->Stop(['playerid' => $this->PlayerId]);
        $ret = $this->Send($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret === 'OK') {
            $this->SetValueInteger(KodiVariables::Status, 1);
            return true;
        }
        trigger_error($this->Translate('Error on send stop.'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_GoToNext'.
     * Springt zum nächsten Item in der Wiedergabeliste.
     *
     * @access public
     * @return bool True bei Erfolg, sonst false.
     */
    public function GoToNext(): bool
    {
        return $this->GoToValue('next');
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_GoToPrevious'.
     * Springt zum vorherigen Item in der Wiedergabeliste.
     *
     * @access public
     * @return bool True bei Erfolg, sonst false.
     */
    public function GoToPrevious(): bool
    {
        return $this->GoToValue('previous');
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_GoToTrack'.
     * Springt auf ein bestimmtes Item in der Wiedergabeliste.
     *
     * @access public
     * @param int $Value Nummer des Titels in der Wiedergabeliste (1 = erster Eintrag).
     * @return bool True bei Erfolg, sonst false.
     */
    public function GoToTrack(int $Value): bool
    {
        if ($Value < 1) {
            trigger_error($this->Translate('Track number must be 1 or higher.'), E_USER_NOTICE);
            return false;
        }
        // Player.GoTo zählt ab 0
        return $this->GoToValue($Value - 1);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_SetShuffle'.
     * Setzt den Zufallsmodus.
     *
     * @access public
     * @param bool $Value True für Zufallswiedergabe aktiv, false für desaktiv.
     * @return bool True bei Erfolg, sonst false.
     */
    public function SetShuffle(bool $Value): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->SetShuffle(['playerid' => $this->PlayerId, 'shuffle' => $Value]);
        $ret = $this->Send($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret === 'OK') {
            $this->SetValueBoolean(KodiVariables::Shuffled, $Value);
            return true;
        }
        trigger_error($this->Translate('Error on set shuffle.'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_SetRepeat'.
     * Setzten den Wiederholungsmodus.
     *
     * @access public
     * @param int $Value Modus der Wiederholung.
     *   enum[0=aus, 1=Titel, 2=Alle]
     * @return bool True bei Erfolg, sonst false.
     */
    public function SetRepeat(int $Value): bool
    {
        if (($Value < 0) || ($Value > 2)) {
            trigger_error(sprintf($this->Translate('%s must be between %d and %d.'), 'Value', 0, 2), E_USER_NOTICE);
            return false;
        }

        $repeat = ['off', 'one', 'all'];
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->SetRepeat(['playerid' => $this->PlayerId, 'repeat' => $repeat[$Value]]);
        $ret = $this->Send($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret === 'OK') {
            if ($Value == 1) {
                $Value = 2;
            } elseif ($Value == 2) {
                $Value = 1;
            }
            $this->SetValueInteger(KodiVariables::Repeat, $Value);
            return true;
        }
        trigger_error($this->Translate('Error on set repeat.'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_Zoom'.
     * Setzt die Zoomstufe des aktuellen Bildes (nur Bilder-Player).
     *
     * @access public
     * @param int $Level Zoomstufe 1 (kein Zoom) bis 10.
     * @return bool True bei Erfolg, sonst false.
     */
    public function Zoom(int $Level): bool
    {
        if (($Level < 1) || ($Level > 10)) {
            trigger_error(sprintf($this->Translate('%s must be between %d and %d.'), 'Level', 1, 10), E_USER_NOTICE);
            return false;
        }
        return $this->SendPictureCommand('Zoom', ['zoom' => $Level]);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_ZoomIn'.
     * Vergrößert das aktuelle Bild um eine Stufe (nur Bilder-Player).
     *
     * @access public
     * @return bool True bei Erfolg, sonst false.
     */
    public function ZoomIn(): bool
    {
        return $this->SendPictureCommand('Zoom', ['zoom' => 'in']);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_ZoomOut'.
     * Verkleinert das aktuelle Bild um eine Stufe (nur Bilder-Player).
     *
     * @access public
     * @return bool True bei Erfolg, sonst false.
     */
    public function ZoomOut(): bool
    {
        return $this->SendPictureCommand('Zoom', ['zoom' => 'out']);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_Rotate'.
     * Dreht das aktuelle Bild um 90 Grad (nur Bilder-Player).
     *
     * @access public
     * @param bool $Clockwise True im Uhrzeigersinn, false gegen den Uhrzeigersinn.
     * @return bool True bei Erfolg, sonst false.
     */
    public function Rotate(bool $Clockwise): bool
    {
        return $this->SendPictureCommand('Rotate', ['value' => $Clockwise ? 'clockwise' : 'counterclockwise']);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_Move'.
     * Verschiebt den sichtbaren Ausschnitt des gezoomten Bildes (nur Bilder-Player).
     *
     * @access public
     * @param string $Direction Richtung: 'left', 'right', 'up' oder 'down'.
     * @return bool True bei Erfolg, sonst false.
     */
    public function Move(string $Direction): bool
    {
        $Direction = strtolower($Direction);
        if (!in_array($Direction, ['left', 'right', 'up', 'down'], true)) {
            trigger_error(sprintf($this->Translate('Invalid direction: %s'), $Direction), E_USER_NOTICE);
            return false;
        }
        return $this->SendPictureCommand('Move', ['direction' => $Direction]);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_SetPartymode'.
     * Setzt den Partymodus.
     *
     * @access public
     * @param bool $Value True für Partymodus aktiv, false für desaktiv.
     * @return bool True bei Erfolg, sonst false.
     */
    public function SetPartymode(bool $Value): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->SetPartymode(['playerid' => $this->PlayerId, 'partymode' => $Value]);
        $ret = $this->Send($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret === 'OK') {
            $this->SetValueBoolean(KodiVariables::PartyMode, $Value);
            return true;
        }
        trigger_error($this->Translate('Error on set partymode.'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_SetSpeed'.
     * Setzten die Abspielgeschwindigkeit.
     *
     * @access public
     * @param int $Value Geschwindigkeit.
     *   enum[-32, -16, -8, -4, -2, 0, 1, 2, 4, 8, 16, 32]
     * @return bool True bei Erfolg, sonst false.
     */
    public function SetSpeed(int $Value): bool
    {
        if ($Value == 1) {
            return $this->Play();
        }

        if ($Value == 0) {
            return $this->Pause();
        }

        if (!$this->isActive) {
            trigger_error($this->Translate('Player not active'), E_USER_NOTICE);
            return false;
        }

        if (!in_array($Value, [-32, -16, -8, -4, -2, -1, 0, 1, 2, 4, 8, 16, 32])) {
            trigger_error($this->Translate('Invalid Value for speed.'), E_USER_NOTICE);
            return false;
        }
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->SetSpeed(['playerid' => $this->PlayerId, 'speed' => $Value]);
        $ret = $this->Send($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ((int) $ret->speed == $Value) {
            $this->SetValueInteger(KodiVariables::Speed, $Value);
            return true;
        }
        trigger_error($this->Translate('Error on set speed.'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_SetPosition'.
     * Springt auf eine absolute Position innerhalb einer Wiedergabe.
     *
     * @access public
     * @param int $Value Position in Prozent
     * @return bool True bei Erfolg, sonst false.
     */
    public function SetPosition(int $Value): bool
    {
        if (($Value < 0) || ($Value > 100)) {
            trigger_error(sprintf($this->Translate('%s must be between %d and %d.'), 'Value', 0, 100), E_USER_NOTICE);
            return false;
        }

        if (!$this->isActive) {
            trigger_error($this->Translate('Player not active'), E_USER_NOTICE);
            return false;
        }

        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->Seek(['playerid' => $this->PlayerId, 'value' => ['percentage' => $Value]]);
        $ret = $this->Send($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if (($this->PlayerId == self::Audio) || (round($ret->percentage) == $Value)) {
            $this->SetValueFloat(KodiVariables::Percentage, $Value);
            return true;
        }
        trigger_error($this->Translate('Error on set Position.'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_GetPlayers'.
     * Liefert alle Player von Kodi (intern, extern, UPnP-Renderer).
     *
     * @access public
     * @param string $Media Filter: 'all', 'video' oder 'audio'.
     * @return false|array Array mit den Playern (name, type, playsvideo, playsaudio) oder false bei Fehler.
     */
    public function GetPlayers(string $Media): false|array
    {
        if (!in_array($Media, ['all', 'video', 'audio'], true)) {
            trigger_error(sprintf($this->Translate('Invalid type: %s'), $Media), E_USER_NOTICE);
            return false;
        }
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetPlayers(['media' => $Media]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $KodiData->ToArray($ret);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_LoadAlbum'.
     * Lädt ein Album und startet die Wiedergabe.
     *
     * @access public
     * @param int $AlbumId Die Id des Albums (`albumid`) aus `KODIAUDIOLIB_GetAlbums`.
     * @return bool TRUE bei erfolgreicher Ausführung, sonst FALSE.
     */
    public function LoadAlbum(int $AlbumId): bool
    {
        return $this->Load('albumid', $AlbumId);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_LoadArtist'.
     * Lädt alle Item eines Artist und startet die Wiedergabe.
     *
     * @access public
     * @param int $ArtistId Die Id des Künstlers (`artistid`) aus `KODIAUDIOLIB_GetArtists`.
     * @return bool TRUE bei erfolgreicher Ausführung, sonst FALSE.
     */
    public function LoadArtist(int $ArtistId): bool
    {
        return $this->Load('artistid', $ArtistId);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_LoadChannel'.
     * Lädt einen PVR-Kanal und startet die Wiedergabe.
     *
     * @access public
     * @param int $ChannelId Die Id des Kanals (`channelid`) aus `KODIPVR_GetChannels`.
     * @return bool TRUE bei erfolgreicher Ausführung, sonst FALSE.
     */
    public function LoadChannel(int $ChannelId): bool
    {
        return $this->Load('channelid', $ChannelId);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_LoadDirectory'.
     * Lädt alle Item eines Verzeichnisses und startet die Wiedergabe.
     *
     * @access public
     * @param string $Directory Pfad des Verzeichnisses aus Sicht von Kodi, z.B. aus `KODIFILES_GetSources`.
     * @return bool TRUE bei erfolgreicher Ausführung, sonst FALSE.
     */
    public function LoadDirectory(string $Directory): bool
    {
        return $this->Load('directory', $Directory);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_LoadDirectoryRecursive'.
     * Lädt alle Item eines Verzeichnisses, sowie dessen Unterverzeichnisse, und startet die Wiedergabe.
     *
     * @access public
     * @param string $Directory Pfad des Verzeichnisses aus Sicht von Kodi, z.B. aus `KODIFILES_GetSources`.
     * @return bool TRUE bei erfolgreicher Ausführung, sonst FALSE.
     */
    public function LoadDirectoryRecursive(string $Directory): bool
    {
        return $this->Load('directory', $Directory, ['recursive' => true]);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_LoadEpisode'.
     * Lädt eine Episode und startet die Wiedergabe.
     *
     * @access public
     * @param int $EpisodeId Die Id der Episode (`episodeid`) aus `KODIVIDEOLIB_GetEpisodes`.
     * @return bool TRUE bei erfolgreicher Ausführung, sonst FALSE.
     */
    public function LoadEpisode(int $EpisodeId): bool
    {
        return $this->Load('episodeid', $EpisodeId);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_LoadFile'.
     * Lädt eine Datei und startet die Wiedergabe.
     *
     * @access public
     * @param string $File Pfad der Datei aus Sicht von Kodi, z.B. aus `KODIFILES_GetDirectory`.
     * @return bool TRUE bei erfolgreicher Ausführung, sonst FALSE.
     */ public function LoadFile(string $File): bool
    {
        return $this->Load('file', $File);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_LoadGenre'.
     * Lädt eine komplettes Genre und startet die Wiedergabe.
     *
     * @access public
     * @param int $GenreId Die Id des Genres (`genreid`) aus `KODIAUDIOLIB_GetGenres` bzw. `KODIVIDEOLIB_GetGenres`.
     * @return bool TRUE bei erfolgreicher Ausführung, sonst FALSE.
     */
    public function LoadGenre(int $GenreId): bool
    {
        return $this->Load('genreid', $GenreId);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_LoadMovie'.
     * Lädt ein Film und startet die Wiedergabe.
     *
     * @access public
     * @param int $MovieId Die Id des Films (`movieid`) aus `KODIVIDEOLIB_GetMovies`.
     * @return bool TRUE bei erfolgreicher Ausführung, sonst FALSE.
     */
    public function LoadMovie(int $MovieId): bool
    {
        return $this->Load('movieid', $MovieId);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_LoadMusicvideo'.
     * Lädt ein Musikvideo und startet die Wiedergabe.
     *
     * @access public
     * @param int $MusicvideoId Die Id des Musikvideos (`musicvideoid`) aus `KODIVIDEOLIB_GetMusicVideos`.
     * @return bool TRUE bei erfolgreicher Ausführung, sonst FALSE.
     */
    public function LoadMusicvideo(int $MusicvideoId): bool
    {
        return $this->Load('musicvideoid', $MusicvideoId);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_LoadPlaylist'.
     * Lädt die Playlist und startet die Wiedergabe.
     *
     * @access public
     * @return bool TRUE bei erfolgreicher Ausführung, sonst FALSE.
     */
    public function LoadPlaylist(): bool
    {
        return $this->Load('playlistid', $this->PlayerId);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_LoadRecording'.
     * Lädt eine Aufzeichnung und startet die Wiedergabe.
     *
     * @access public
     * @param int $RecordingId Die Id der Aufnahme (`recordingid`) aus `KODIPVR_GetRecordings`.
     * @return bool TRUE bei erfolgreicher Ausführung, sonst FALSE.
     */
    public function LoadRecording(int $RecordingId): bool
    {
        return $this->Load('recordingid', $RecordingId);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_LoadSong'.
     * Lädt ein Songs und startet die Wiedergabe.
     *
     * @access public
     * @param int $SongId Die Id des Songs (`songid`) aus `KODIAUDIOLIB_GetSongs`.
     * @return bool TRUE bei erfolgreicher Ausführung, sonst FALSE.
     */
    public function LoadSong(int $SongId): bool
    {
        return $this->Load('songid', $SongId);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPLAYER_LoadEx'.
     * Lädt ein Medium mit Optionen für Zufall, Wiederholung und Fortsetzen und startet die Wiedergabe.
     *
     * @access public
     * @param string $Type Medientyp: Album, Artist, Genre, Song, Movie, Episode, Musicvideo, Channel, Recording, File, Directory, DirectoryRecursive oder Playlist.
     * @param string $Value ID aus der Kodi-Datenbank oder Pfad. Bei Playlist die Startposition ab 1 (leer = Anfang).
     * @param int $Shuffle Zufallswiedergabe: -1 = unverändert, 0 = aus, 1 = an.
     * @param int $Repeat Wiederholung: -1 = unverändert, 0 = aus, 1 = Titel, 2 = Alle (wie SetRepeat).
     * @param bool $Resume True, um ab dem gespeicherten Fortsetzungspunkt zu starten.
     * @return bool TRUE bei erfolgreicher Ausführung, sonst FALSE.
     */
    public function LoadEx(string $Type, string $Value, int $Shuffle, int $Repeat, bool $Resume): bool
    {
        if (!array_key_exists($Type, self::LoadTypes)) {
            trigger_error(sprintf($this->Translate('Invalid media type: %s'), $Type), E_USER_NOTICE);
            return false;
        }
        if (($Shuffle < -1) || ($Shuffle > 1)) {
            trigger_error(sprintf($this->Translate('%s must be between %d and %d.'), 'Shuffle', -1, 1), E_USER_NOTICE);
            return false;
        }
        if (($Repeat < -1) || ($Repeat > 2)) {
            trigger_error(sprintf($this->Translate('%s must be between %d and %d.'), 'Repeat', -1, 2), E_USER_NOTICE);
            return false;
        }
        [$Field, $IsId, $Ext] = self::LoadTypes[$Type];
        $Value = trim($Value);
        if ($Type == 'Playlist') {
            $ItemValue = $this->PlayerId;
            if ($Value !== '') {
                if (!ctype_digit($Value) || ((int) $Value < 1)) {
                    trigger_error($this->Translate('Track number must be 1 or higher.'), E_USER_NOTICE);
                    return false;
                }
                $Ext['position'] = (int) $Value - 1;
            }
        } elseif ($IsId) {
            if (!ctype_digit($Value)) {
                trigger_error($this->Translate('Value must be a numeric ID.'), E_USER_NOTICE);
                return false;
            }
            $ItemValue = (int) $Value;
        } else {
            if ($Value === '') {
                trigger_error($this->Translate('Path must not be empty.'), E_USER_NOTICE);
                return false;
            }
            $ItemValue = $Value;
        }
        $Options = ['resume' => $Resume];
        if ($Shuffle != -1) {
            $Options['shuffled'] = ($Shuffle == 1);
        }
        if ($Repeat != -1) {
            $Options['repeat'] = ['off', 'one', 'all'][$Repeat];
        }
        return $this->Load($Field, $ItemValue, $Ext, $Options);
    }

    /**
     * Legt unterhalb der Instanz Links auf Lautstärke und Stummschaltung der Application-Instanz
     * sowie auf die Playlist der passenden Playlist-Instanz an, damit die Mediaplayer-Kachel alle Elemente zeigt.
     * Gesucht wird nur bei Instanzen am selben Splitter. Bestehende Links erhalten das aktuelle Ziel.
     * Wird über eine Schaltfläche im Konfigurationsformular aufgerufen (`echo KODIPLAYER_CreateTileLinks($id);`).
     *
     * @access public
     * @return string|false Meldung für den Nutzer, false bei einem Fehler.
     */
    public function CreateTileLinks(): string|false
    {
        $SplitterId = IPS_GetInstance($this->InstanceID)['ConnectionID'];
        if ($SplitterId == 0) {
            echo $this->Translate('Instance has no parent.') . PHP_EOL;
            return false;
        }
        $Missing = [];
        foreach (self::TileLinks as $LinkIdent => $Link) {
            $TargetId = $this->FindTileLinkTarget($SplitterId, $Link['Module'], $Link['Ident']);
            if ($TargetId === false) {
                $Missing[] = $LinkIdent;
                continue;
            }
            $LinkId = @$this->GetIDForIdent($LinkIdent);
            if ($LinkId === false) {
                $LinkId = IPS_CreateLink();
                IPS_SetParent($LinkId, $this->InstanceID);
                IPS_SetIdent($LinkId, $LinkIdent);
                IPS_SetName($LinkId, IPS_GetName($TargetId));
                IPS_SetPosition($LinkId, $Link['Position']);
            }
            IPS_SetLinkTargetID($LinkId, $TargetId);
            $this->SendDebug('TileLink', $LinkIdent . ' => ' . $TargetId, 0);
        }
        if (count($Missing) > 0) {
            echo $this->Translate('Source variables not found. Create the Kodi Application and the matching Kodi Playlist instance first.') . PHP_EOL;
            return false;
        }
        return $this->Translate('Links created.');
    }

    /**
     * Löscht die mit CreateTileLinks angelegten Links.
     * Wird über eine Schaltfläche im Konfigurationsformular aufgerufen (`echo KODIPLAYER_RemoveTileLinks($id);`).
     *
     * @access public
     * @return string Meldung für den Nutzer.
     */
    public function RemoveTileLinks(): string
    {
        foreach (array_keys(self::TileLinks) as $LinkIdent) {
            $LinkId = @$this->GetIDForIdent($LinkIdent);
            if (($LinkId !== false) && IPS_LinkExists($LinkId)) {
                IPS_DeleteLink($LinkId);
            }
        }
        return $this->Translate('Links removed.');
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
        switch ($Ident) {
            case KodiActions::GetItem:
                $this->GetItemInternal();
                return;
            case 'Status':
                switch ((int) $Value) {
                    case 0: //Prev
                        $this->GoToPrevious();
                        return;
                    case 1: //Stop
                        $this->Stop();
                        return;
                    case 2: //Play
                        $this->Play();
                        return;
                    case 3: //Pause
                        $this->Pause();
                        return;
                    case 4: //Next
                        $this->GoToNext();
                        return;
                }
                trigger_error($this->Translate('Invalid Value.'), E_USER_NOTICE);
                return;
            case 'shuffled':
                $this->SetShuffle((bool) $Value);
                return;
            case 'repeat':
                if ((int) $Value == 1) {
                    $Value = 2;
                } elseif ((int) $Value == 2) {
                    $Value = 1;
                }
                $this->SetRepeat((int) $Value);
                return;
            case 'speed':
                $this->SetSpeed((int) $Value);
                return;
            case 'partymode':
                $this->SetPartymode((bool) $Value);
                return;
            case 'percentage':
                $this->SetPosition((int) $Value);
                return;
            case 'subtitle':
                $this->SetSubtitle((int) $Value);
                return;
            case 'audiostream':
                $this->SetAudioStream((int) $Value);
                return;
            case 'videostream':
                $this->SetVideoStream((int) $Value);
                return;
            case 'audiodelay':
                $this->SetAudioDelay((float) $Value);
                return;
            case 'viewmode':
                if (!isset(self::ViewModes[(int) $Value])) {
                    trigger_error($this->Translate('Invalid Value.'), E_USER_NOTICE);
                    return;
                }
                $this->SetViewMode(self::ViewModes[(int) $Value]);
                return;
            case 'tempo':
                $this->SetTempo((float) $Value);
                return;
            default:
                trigger_error($this->Translate('Invalid Ident.'), E_USER_NOTICE);
                return;
        }
    }

    /**
     * Wird ausgeführt wenn sich der Status vom Parent ändert.
     *
     * @access protected
     * @param int $State Der neue Status der Parent-Instanz.
     */
    protected function IOChangeState(int $State): void
    {
        parent::IOChangeState($State);
        if ($State == IS_ACTIVE) {
            $this->isActive = true;
            $this->RunDelayed(KodiTimers::RequestStateAll, 0, 'KODIPLAYER_RequestState(' . $this->InstanceID . ',"ALL");');
            $this->RunDelayed(KodiTimers::GetItem, 0, 'IPS_RequestAction(' . $this->InstanceID . ',"' . KodiActions::GetItem . '",0);');
        } else {
            $this->isActive = false;
            $this->SetTimerInterval(KodiTimers::PlayerStatus, 0);
            $this->SetValueInteger(KodiVariables::Status, 1);
            $this->SetValueString(KodiVariables::Duration, '');
            $this->SetValueString(KodiVariables::Time, '');
            $this->SetValueFloat(KodiVariables::Percentage, 0);
            $this->SetValueInteger(KodiVariables::Speed, 0);
        }
    }

    /**
     * Werte der Eigenschaften anfragen.
     *
     * @access protected
     * @param array $Params Enthält den Index "properties", in welchen alle anzufragenden Eigenschaften als Array enthalten sind.
     * @return bool true bei erfolgreicher Ausführung und dekodierung, sonst false.
     */
    protected function RequestProperties(array $Params): bool
    {
        $Param = array_merge($Params, ['playerid' => $this->PlayerId]);
        if (!$this->isActive) {
            return false;
        }
        $KodiData = new Kodi_RPC_Data(static::$Namespace);
        $KodiData->GetProperties($Param);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            $KodiPayload = new stdClass();
            $KodiPayload->player = new stdClass();
            $KodiPayload->player->playerid = $this->PlayerId;
            $this->Decode('OnStop', $KodiPayload);
            return false;
        }
        $this->Decode('GetProperties', $ret);
        if (in_array('videostreams', $Params['properties'])) {
            $this->RequestVideoSettings();
        }
        return true;
    }

    /**
     * Dekodiert die empfangenen Daten und führt die Statusvariablen nach.
     *
     * @access protected
     * @param string $Method RPC-Funktion ohne Namespace
     * @param object $KodiPayload Der zu dekodierende Datensatz als Objekt.
     */
    protected function Decode(string $Method, mixed $KodiPayload): void
    {
        if ($KodiPayload == null) {
            $this->SendDebug('NULL : ' . $Method, $KodiPayload, 0);
            return;
        }
        if (property_exists($KodiPayload, 'player')) {
            if ($KodiPayload->player->playerid != $this->PlayerId) {
                return;
            }
        } else {
            if (property_exists($KodiPayload, 'type')) {
                if (self::$Playertype[(string) $KodiPayload->type] != $this->PlayerId) {
                    return;
                }
            } else {
                if (property_exists($KodiPayload, 'item')) {
                    if (property_exists($KodiPayload->item, 'channeltype')) {
                        if (self::$Playertype[(string) $KodiPayload->item->channeltype] != $this->PlayerId) {
                            return;
                        }
                    } else {
                        if (self::$Playertype[(string) $KodiPayload->item->type] != $this->PlayerId) {
                            return;
                        }
                    }
                }
            }
        }
        $this->SendDebug($Method, $KodiPayload, 0);

        if (($Method == 'OnPropertyChanged') && property_exists($KodiPayload, 'property')) {
            // Die geänderten Properties stehen im Unterobjekt 'property'
            $KodiPayload = $KodiPayload->property;
        }

        switch ($Method) {
            case 'GetProperties':
            case 'OnPropertyChanged':
                foreach ($KodiPayload as $param => $value) {
                    switch ($param) {
                        case 'subtitles':
                            if ($this->PlayerId != self::Video) {
                                break;
                            }
                            $this->CreateSubtitleProfil($value);
                            if (count($value) == 0) {
                                $this->DisableAction(KodiVariables::Subtitle);
                            } else {
                                $this->EnableAction(KodiVariables::Subtitle);
                            }
                            break;
                        case 'subtitleenabled':
                            if ($this->PlayerId != self::Video) {
                                break;
                            }
                            if ($value === false) {
                                $this->SetValueInteger(KodiVariables::Subtitle, -1);
                            }
                            break;
                            // Object
                        case 'currentsubtitle':
                            if ($this->PlayerId != self::Video) {
                                break;
                            }
                            if (is_object($value)) {
                                if (property_exists($value, 'index')) {
                                    $this->SetValueInteger(KodiVariables::Subtitle, (int) $value->index);
                                }
                            }
                            break;
                        case 'audiostreams':
                            if ($this->PlayerId != self::Video) {
                                break;
                            }
                            $this->CreateAudioProfil($value);
                            if (count($value) == 1) {
                                $this->DisableAction(KodiVariables::AudioStream);
                            } else {
                                $this->EnableAction(KodiVariables::AudioStream);
                            }
                            break;
                        case 'currentaudiostream':
                            if ($this->PlayerId != self::Video) {
                                break;
                            }
                            if (is_object($value)) {
                                if (property_exists($value, 'index')) {
                                    $this->SetValueInteger(KodiVariables::AudioStream, (int) $value->index);
                                } else {
                                    $this->SetValueInteger(KodiVariables::AudioStream, 0);
                                }
                            } else {
                                $this->SetValueInteger(KodiVariables::AudioStream, 0);
                            }
                            break;
                        case 'videostreams':
                            if ($this->PlayerId != self::Video) {
                                break;
                            }
                            $this->CreateVideoProfil($value);
                            if (count($value) > 1) {
                                $this->EnableAction(KodiVariables::VideoStream);
                            } else {
                                $this->DisableAction(KodiVariables::VideoStream);
                            }
                            break;
                        case 'currentvideostream':
                            if ($this->PlayerId != self::Video) {
                                break;
                            }
                            if (is_object($value) && property_exists($value, 'index')) {
                                $this->SetValueInteger(KodiVariables::VideoStream, (int) $value->index);
                            } else {
                                $this->SetValueInteger(KodiVariables::VideoStream, 0);
                            }
                            break;
                            //time
                        case 'totaltime':
                            $this->SetValueString(KodiVariables::Duration, $this->ConvertTime($value));
                            break;
                        case 'time':
                            $this->SetValueString($param, $this->ConvertTime($value));
                            break;
                            // Anzahl

                        case 'repeat': //off
                            if ($this->PlayerId != self::Picture) {
                                $this->SetValueInteger($param, array_search((string) $value, ['off', 'all', 'one']));
                            }
                            break;
                            //boolean
                        case 'shuffled':
                        case 'partymode':
                            $this->SetValueBoolean($param, (bool) $value);
                            break;
                            //integer
                        case 'speed':
                            $this->SetValueInteger(KodiVariables::Speed, (int) $value);
                            if ((int) $value == 0) {
                                $this->SetValueInteger(KodiVariables::Status, 3);
                            } else {
                                $this->SetValueInteger(KodiVariables::Status, 2);
                                // Läuft beim Verbinden schon eine Wiedergabe, meldet Kodi kein OnPlay. Angehalten wird der Timer nur
                                // durch OnPause und OnStop, weil Kodi beim Puffern am Anfang kurz die Geschwindigkeit 0 liefert.
                                if ($this->GetTimerInterval(KodiTimers::PlayerStatus) == 0) {
                                    $this->SetTimerInterval(KodiTimers::PlayerStatus, 2000);
                                }
                            }
                            break;
                        case 'percentage':
                            $this->SetValueFloat($param, ((float) $value));
                            break;

                            //Action en/disable
                        case 'canseek':
                            if ((bool) $value) {
                                $this->EnableAction(KodiVariables::Percentage);
                            } else {
                                $this->DisableAction(KodiVariables::Percentage);
                            }
                            break;
                        case 'canshuffle':
                            if ((bool) $value) {
                                $this->EnableAction(KodiVariables::Shuffled);
                            } else {
                                $this->DisableAction(KodiVariables::Shuffled);
                            }
                            break;
                        case 'canrepeat':
                            if ($this->PlayerId == self::Picture) {
                                break;
                            }
                            if ((bool) $value) {
                                $this->EnableAction(KodiVariables::Repeat);
                            } else {
                                $this->DisableAction(KodiVariables::Repeat);
                            }
                            break;

                        case 'canchangespeed':
                            if ((bool) $value) {
                                $this->EnableAction(KodiVariables::Speed);
                            } else {
                                $this->DisableAction(KodiVariables::Speed);
                            }
                            break;
                            //ignore
                        case 'canrotate':
                        case 'canzoom':
                        case 'canmove':
                        case 'playlistid':
                        case 'live':
                        case 'cachepercentage':
                        case 'playlist':
                        case 'position':
                        case 'type':
                            break;
                        default:
                            $this->SendDebug('Todo:' . $param, $value, 0);
                            break;
                    }
                }
                break;
            case 'OnStop':
                $this->SetTimerInterval(KodiTimers::PlayerStatus, 0);
                $this->SetValueInteger(KodiVariables::Status, 1);
                $this->SetValueString(KodiVariables::Duration, '');
                $this->SetValueString(KodiVariables::Time, '');
                $this->SetValueFloat(KodiVariables::Percentage, 0);
                $this->SetValueInteger(KodiVariables::Speed, 0);

                $this->SetValueString(KodiVariables::Album, '');
                $this->SetValueInteger(KodiVariables::Track, 0);
                $this->SetValueInteger(KodiVariables::Disc, 0);
                $this->SetValueString(KodiVariables::Artist, '');
                $this->SetValueString(KodiVariables::Lyrics, '');
                $this->SetValueBoolean(KodiVariables::PartyMode, false);
                $this->SetValueInteger(KodiVariables::Year, 0);
                $this->SetValueString(KodiVariables::Genre, '');

                $this->SetValueString(KodiVariables::ShowTitle, '');
                $this->SetValueString(KodiVariables::Channel, '');
                // -1 wie bei GetItemInternal und Kodi selbst: keine Staffel/Episode
                $this->SetValueInteger(KodiVariables::Season, -1);
                $this->SetValueInteger(KodiVariables::Episode, -1);

                $this->SetValueString(KodiVariables::Plot, '');
                $this->SetValueInteger(KodiVariables::AudioStream, 0);
                $this->SetValueInteger(KodiVariables::Subtitle, 0);
                $this->SetValueInteger(KodiVariables::VideoStream, 0);
                // Annahme (nicht live geprüft): Kodi startet die nächste Wiedergabe mit Tempo 1,0
                $this->SetValueFloat(KodiVariables::Tempo, 1.0);

                $this->SetValueInteger(KodiVariables::Repeat, 0);
                $this->SetValueBoolean(KodiVariables::Shuffled, false);

                $this->SetValueString(KodiVariables::Label, '');

                $this->setActivePlayer(false);
                $this->SetCover('');
                $this->RunDelayed(KodiTimers::RequestStateAll, 500, 'KODIPLAYER_RequestState(' . $this->InstanceID . ',"ALL");');
                $this->RunDelayed(KodiTimers::GetItem, 500, 'IPS_RequestAction(' . $this->InstanceID . ',"' . KodiActions::GetItem . '",0);');
                break;
            case 'OnPlay':
            case 'OnResume':
                $this->setActivePlayer(true);
                $this->SetValueInteger(KodiVariables::Status, 2);
                $this->RunDelayed(KodiTimers::RequestStateAll, 500, 'KODIPLAYER_RequestState(' . $this->InstanceID . ',"ALL");');
                $this->RunDelayed(KodiTimers::GetItem, 750, 'IPS_RequestAction(' . $this->InstanceID . ',"' . KodiActions::GetItem . '",0);');
                $this->SetTimerInterval(KodiTimers::PlayerStatus, 2000);
                break;
            case 'OnPause':
                $this->SetTimerInterval(KodiTimers::PlayerStatus, 0);
                $this->SetValueInteger(KodiVariables::Status, 3);
                $this->RunDelayed(KodiTimers::RequestStateAll, 500, 'KODIPLAYER_RequestState(' . $this->InstanceID . ',"ALL");');
                break;
            case 'OnSeek':
                $this->SetValueString(KodiVariables::Time, $this->ConvertTime($KodiPayload->player->time));
                break;
            case 'OnAVStart':
            case 'OnAVChange':
                // Spuren stehen erst jetzt fest, daher Audio, Untertitel und Video neu lesen
                $this->RunDelayed(KodiTimers::RequestStateAll, 0, 'KODIPLAYER_RequestState(' . $this->InstanceID . ',"ALL");');
                break;
            case 'OnSpeedChanged':
                $this->RunDelayed(KodiTimers::RequestStateSpeed, 500, 'KODIPLAYER_RequestState(' . $this->InstanceID . ',"speed");');
                break;
            default:
                $this->SendDebug($Method, $KodiPayload, 0);
                break;
        }
    }

    ################## PUBLIC
    /**
     * Holt sich die Daten des aktuellen wiedergegebenen Items, und bildet die Eigenschaften in IPS-Variablen ab.
     *
     * @access private
     */
    private function GetItemInternal(): void
    {
        if (!$this->isActive) {
            return;
        }

        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetItem(['playerid' => $this->PlayerId, 'properties' => self::$ItemList]);
        $raw = $this->SendDirect($KodiData);

        if (is_null($raw)) {
            return;
        }
        $ret = $raw->item;
        if (is_null($ret)) {
            return;
        }
        switch ($this->PlayerId) {
            case self::Audio:
                $this->SetValueString(KodiVariables::Label, $ret->label);
                if (property_exists($ret, 'displayartist')) {
                    $this->SetValueString(KodiVariables::Artist, $ret->displayartist);
                } else {
                    if (property_exists($ret, 'artist')) {
                        if (is_array($ret->artist)) {
                            $this->SetValueString(KodiVariables::Artist, implode(', ', $ret->artist));
                        } else {
                            $this->SetValueString(KodiVariables::Artist, $ret->artist);
                        }
                    } else {
                        if (property_exists($ret, 'albumartist')) {
                            if (is_array($ret->albumartist)) {
                                $this->SetValueString(KodiVariables::Artist, implode(', ', $ret->albumartist));
                            } else {
                                $this->SetValueString(KodiVariables::Artist, $ret->albumartist);
                            }
                        } else {
                            $this->SetValueString(KodiVariables::Artist, '');
                        }
                    }

                }
                if (property_exists($ret, 'genre')) {
                    if (is_array($ret->genre)) {
                        $this->SetValueString(KodiVariables::Genre, implode(', ', $ret->genre));
                    } else {
                        $this->SetValueString(KodiVariables::Genre, $ret->genre);
                    }
                } else {
                    $this->SetValueString(KodiVariables::Genre, '');
                }

                if (property_exists($ret, 'album')) {
                    $this->SetValueString(KodiVariables::Album, $ret->album);
                } else {
                    $this->SetValueString(KodiVariables::Album, '');
                }

                if (property_exists($ret, 'year')) {
                    $this->SetValueInteger(KodiVariables::Year, $ret->year);
                } else {
                    $this->SetValueInteger(KodiVariables::Year, 0);
                }

                if (property_exists($ret, 'track')) {
                    $this->SetValueInteger(KodiVariables::Track, $ret->track);
                } else {
                    $this->SetValueInteger(KodiVariables::Track, 0);
                }

                if (property_exists($ret, 'disc')) {
                    $this->SetValueInteger(KodiVariables::Disc, $ret->disc);
                } else {
                    $this->SetValueInteger(KodiVariables::Disc, 0);
                }

                if (property_exists($ret, 'duration')) {
                    $this->SetValueString(KodiVariables::Duration, $this->ConvertTime($ret->duration));
                } else {
                    $this->SetValueString(KodiVariables::Duration, '');
                }

                if (property_exists($ret, 'lyrics')) {
                    $this->SetValueString(KodiVariables::Lyrics, $ret->lyrics);
                } else {
                    $this->SetValueString(KodiVariables::Lyrics, '');
                }

                switch ($this->ReadPropertyString(KodiProperties::CoverTyp)) {
                    case 'album':
                        if (property_exists($ret, 'art')) {
                            if (property_exists($ret->art, 'album.thumb')) {
                                if ($ret->art->{'album.thumb'} != '') {
                                    $this->SetCover($ret->art->{'album.thumb'});
                                    break;
                                }
                            }
                        }
                        // Keine Grafik bei artist gefunden, somit greift artist.
                        // No break. Add additional comment above this line if intentional
                    case 'artist':
                        if (property_exists($ret, 'art')) {
                            if (property_exists($ret->art, 'artist.fanart')) {
                                if ($ret->art->{'artist.fanart'} != '') {
                                    $this->SetCover($ret->art->{'artist.fanart'});
                                    break;
                                }
                            }
                        }
                        if (property_exists($ret, 'fanart')) {
                            if ($ret->fanart != '') {
                                $this->SetCover($ret->fanart);
                                break;
                            }
                        }
                        // Keine Grafik bei artist gefunden, somit greift default.
                        // No break. Add additional comment above this line if intentional
                    default:
                        if (property_exists($ret, 'art')) {
                            if (property_exists($ret->art, 'thumb')) {
                                if ($ret->art->thumb != '') {
                                    $this->SetCover($ret->art->thumb);
                                    break;
                                }
                            }
                        }
                        if (property_exists($ret, 'thumbnail')) {
                            if ($ret->thumbnail != '') {
                                $this->SetCover($ret->thumbnail);
                                break;
                            }
                        }
                        $this->SetCover('');
                        break;
                }

                break;
            case self::Video:

                if (property_exists($ret, 'showtitle')) {
                    $this->SetValueString(KodiVariables::ShowTitle, $ret->showtitle);
                } else {
                    $this->SetValueString(KodiVariables::ShowTitle, '');
                }

                if (property_exists($ret, 'title')) {
                    $this->SetValueString(KodiVariables::Label, $ret->title);
                } else {
                    $this->SetValueString(KodiVariables::Label, $ret->label);
                }

                if (property_exists($ret, 'channel')) {
                    $this->SetValueString(KodiVariables::Channel, $ret->channel);
                } else {
                    $this->SetValueString(KodiVariables::Channel, '');
                }

                if (property_exists($ret, 'season')) {
                    $this->SetValueInteger(KodiVariables::Season, $ret->season);
                } else {
                    $this->SetValueInteger(KodiVariables::Season, -1);
                }

                if (property_exists($ret, 'episode')) {
                    $this->SetValueInteger(KodiVariables::Episode, $ret->episode);
                } else {
                    $this->SetValueInteger(KodiVariables::Episode, -1);
                }

                if (property_exists($ret, 'genre')) {
                    if (is_array($ret->genre)) {
                        $this->SetValueString(KodiVariables::Genre, implode(', ', $ret->genre));
                    } else {
                        $this->SetValueString(KodiVariables::Genre, $ret->genre);
                    }
                } else {
                    $this->SetValueString(KodiVariables::Genre, '');
                }

                if (property_exists($ret, 'runtime')) {
                    $this->SetValueString(KodiVariables::Duration, $this->ConvertTime($ret->runtime));
                } else {
                    $this->SetValueString(KodiVariables::Duration, '');
                }

                if (property_exists($ret, 'year')) {
                    $this->SetValueInteger(KodiVariables::Year, $ret->year);
                } else {
                    $this->SetValueInteger(KodiVariables::Year, 0);
                }

                if (property_exists($ret, 'plot')) {
                    $this->SetValueString(KodiVariables::Plot, $ret->plot);
                } else {
                    $this->SetValueString(KodiVariables::Plot, '');
                }

                switch ($this->ReadPropertyString(KodiProperties::CoverTyp)) {
                    case 'fanart':
                        if (property_exists($ret, 'fanart')) {
                            if ($ret->fanart != '') {
                                $this->SetCover($ret->fanart);
                                break;
                            }
                        }
                        //No break, wenn kein Fanart, dann weiter mit poster
                        // No break. Add additional comment above this line if intentional
                    case 'poster':
                        if (property_exists($ret, 'art')) {
                            if (property_exists($ret->art, 'tvshow.poster')) {
                                if ($ret->art->{'tvshow.poster'} != '') {
                                    $this->SetCover($ret->art->{'tvshow.poster'});
                                    break;
                                }
                            }
                            if (property_exists($ret->art, 'poster')) {
                                if ($ret->art->{'poster'} != '') {
                                    $this->SetCover($ret->art->{'poster'});
                                    break;
                                }
                            }
                        }
                        if (property_exists($ret, 'poster')) {
                            if ($ret->poster != '') {
                                $this->SetCover($ret->poster);
                                break;
                            }
                        }
                        if (property_exists($ret, 'art')) {
                            if (property_exists($ret->art, 'tvshow.banner')) {
                                if ($ret->art->{'tvshow.banner'} != '') {
                                    $this->SetCover($ret->art->{'tvshow.banner'});
                                    break;
                                }
                            }
                        }
                        if (property_exists($ret, 'banner')) {
                            if ($ret->banner != '') {
                                $this->SetCover($ret->banner);
                                break;
                            }
                        }
                        if (property_exists($ret, 'art')) {
                            if (property_exists($ret->art, 'thumb')) {
                                if ($ret->art->thumb != '') {
                                    $this->SetCover($ret->art->thumb);
                                    break;
                                }
                            }
                        }
                        if (property_exists($ret, 'thumbnail')) {
                            if ($ret->thumbnail != '') {
                                $this->SetCover($ret->thumbnail);
                                break;
                            }
                        }
                        $this->SetCover('');

                        break;
                    case 'banner':
                        if (property_exists($ret, 'art')) {
                            if (property_exists($ret->art, 'tvshow.banner')) {
                                if ($ret->art->{'tvshow.banner'} != '') {
                                    $this->SetCover($ret->art->{'tvshow.banner'});
                                    break;
                                }
                            }
                        }
                        if (property_exists($ret, 'banner')) {
                            if ($ret->banner != '') {
                                $this->SetCover($ret->banner);
                                break;
                            }
                        }
                        if (property_exists($ret, 'art')) {
                            if (property_exists($ret->art, 'tvshow.poster')) {
                                if ($ret->art->{'tvshow.poster'} != '') {
                                    $this->SetCover($ret->art->{'tvshow.poster'});
                                    break;
                                }
                            }
                            if (property_exists($ret->art, 'poster')) {
                                if ($ret->art->{'poster'} != '') {
                                    $this->SetCover($ret->art->{'poster'});
                                    break;
                                }
                            }
                        }
                        if (property_exists($ret, 'poster')) {
                            if ($ret->poster != '') {
                                $this->SetCover($ret->poster);
                                break;
                            }
                        }
                        // Keine Grafik bei Banner gefunden, somit greift default.
                        // No break. Add additional comment above this line if intentional
                    default:
                        if (property_exists($ret, 'art')) {
                            if (property_exists($ret->art, 'thumb')) {
                                if ($ret->art->thumb != '') {
                                    $this->SetCover($ret->art->thumb);
                                    break;
                                }
                            }
                        }
                        if (property_exists($ret, 'thumbnail')) {
                            if ($ret->thumbnail != '') {
                                $this->SetCover($ret->thumbnail);
                                break;
                            }
                        }
                        $this->SetCover('');

                        break;
                }
                break;
            case self::Picture:
                if (property_exists($ret, 'label')) {
                    $label = (string) $ret->label;
                } elseif (property_exists($ret, 'file')) {
                    $parts = explode('/', (string) $ret->file);
                    $label = array_pop($parts);
                } else {
                    $label = '';
                }

                $this->SetValueString(KodiVariables::Label, $label);
                if (property_exists($ret, 'art')) {
                    if (property_exists($ret->art, 'thumb')) {
                        if ($ret->art->thumb != '') {
                            $this->SetCover($ret->art->thumb);
                        } else {
                            $this->SetCover('');
                        }
                    }
                } else {
                    if (property_exists($ret, 'thumbnail')) {
                        if ($ret->thumbnail != '') {
                            $this->SetCover($ret->thumbnail);
                        }
                    } else {
                        $this->SetCover('');
                    }
                }
                break;
        }
    }

    /**
     * Führt ein Skript einmalig und asynchron aus (optional verzögert), damit der Event-Handler nicht blockiert.
     *
     * @access private
     * @param string $Name Name des einmaligen Timers (pro Name läuft nur ein Aufruf gleichzeitig).
     * @param int $DelayMs Verzögerung in Millisekunden.
     * @param string $Command PHP-Code, der ausgeführt wird.
     */
    private function RunDelayed(string $Name, int $DelayMs, string $Command): void
    {
        $Delay = ($DelayMs > 0) ? 'usleep(' . ($DelayMs * 1000) . ');' : '';
        $this->RegisterOnceTimer($Name, $Delay . '@' . $Command);
    }

    ################## PRIVATE
    /**
     * Übernimmt Statusvariablen früherer Versionen.
     * Gibt es eine kompatible aktuelle Variable, wird nur der Ident geändert (Objekt-ID, Name und Archivdaten bleiben erhalten).
     * Existiert die aktuelle Variable schon oder passt der Typ nicht, wird die alte Variable gelöscht.
     *
     * @access private
     */
    private function MigrateLegacyVariables(): void
    {
        foreach (self::LegacyVariablesRename as $OldIdent => $New) {
            $OldId = @$this->GetIDForIdent($OldIdent);
            if ($OldId === false) {
                continue;
            }
            $NewId = @$this->GetIDForIdent($New['Ident']);
            if (($NewId === false) && (IPS_GetVariable($OldId)['VariableType'] == $New['Type'])) {
                IPS_SetIdent($OldId, $New['Ident']);
                $this->SendDebug('Migrate', $OldIdent . ' => ' . $New['Ident'], 0);
                continue;
            }
            $this->UnregisterVariable($OldIdent);
            $this->SendDebug('Migrate', 'delete ' . $OldIdent, 0);
        }
        foreach (self::LegacyVariablesObsolete as $OldIdent) {
            if (@$this->GetIDForIdent($OldIdent) === false) {
                continue;
            }
            $this->UnregisterVariable($OldIdent);
            $this->SendDebug('Migrate', 'delete ' . $OldIdent, 0);
        }
    }

    /**
     * Sucht die Zielvariable für einen Link der Mediaplayer-Kachel.
     *
     * @access private
     * @param int $SplitterId Splitter, an dem die Quell-Instanz hängen muss.
     * @param string $ModuleId GUID des Quell-Moduls.
     * @param string $Ident Ident der Zielvariable in der Quell-Instanz.
     * @return int|false ID der Variable oder false, wenn nicht gefunden.
     */
    private function FindTileLinkTarget(int $SplitterId, string $ModuleId, string $Ident): int|false
    {
        foreach (IPS_GetInstanceListByModuleID($ModuleId) as $InstanceId) {
            if (IPS_GetInstance($InstanceId)['ConnectionID'] != $SplitterId) {
                continue;
            }
            if (($ModuleId == self::GUIDPlaylist) && (IPS_GetProperty($InstanceId, KodiProperties::PlaylistID) != $this->ReadPropertyInteger(KodiProperties::PlayerID))) {
                continue;
            }
            $VariableId = @IPS_GetObjectIDByIdent($Ident, $InstanceId);
            if ($VariableId !== false) {
                return $VariableId;
            }
        }
        return false;
    }

    /**
     * Fragt Kodi an ob der Playertyp der Instanz gerade aktiv ist.
     *
     * @access private
     * @return bool true wenn Player aktiv ist, sonst false
     */
    private function getActivePlayer(): bool
    {
        $KodiData = new Kodi_RPC_Data(static::$Namespace);
        $KodiData->GetActivePlayers();
        $ret = @$this->SendDirect($KodiData);

        if (is_null($ret) || (count($ret) == 0)) {
            $this->isActive = false;
        } else {
            $this->isActive = ((int) $ret[0]->playerid == $this->PlayerId);
        }

        $this->SendDebug('getActivePlayer', $this->isActive, 0);

        return $this->isActive;
    }

    /**
     * Setzt die Eigenschaft isActive sowie die dazugehörige IPS-Variable.
     *
     * @access private
     * @param bool $isActive True wenn Player als aktive gesetzt werden soll, sonder false.
     */
    private function setActivePlayer(bool $isActive): void
    {
        $this->isActive = $isActive;
        $this->SendDebug('setActive', $this->isActive, 0);
    }

    /**
     * Holt das über $file übergebene Cover vom Kodi-Webinterface, skaliert und konvertiert dieses und speichert es in einem MedienObjekt ab.
     *
     * @access private
     * @param string $file Pfad des Bildes aus Sicht von Kodi.
     */
    private function SetCover(string $file): void
    {
        $CoverID = @IPS_GetObjectIDByIdent('CoverIMG', $this->InstanceID);
        if ($CoverID === false) {
            $CoverID = IPS_CreateMedia(1);
            IPS_SetParent($CoverID, $this->InstanceID);
            IPS_SetIdent($CoverID, 'CoverIMG');
            IPS_SetName($CoverID, 'Cover');
            IPS_SetPosition($CoverID, 27);
            IPS_SetMediaCached($CoverID, true);
            $filename = 'media' . DIRECTORY_SEPARATOR . 'Cover_' . $this->InstanceID . '.png';
            IPS_SetMediaFile($CoverID, $filename, false);
            $this->SendDebug('Create Media', $filename, 0);
        }

        if ($file == '') {
            $CoverRAW = false;
        } else {
            $Size = $this->ReadPropertyInteger(KodiProperties::CoverSize);
            $CoverRAW = $this->GetThumbnail($file, 0, $Size);
        }

        if ($CoverRAW === false) {
            $CoverRAW = file_get_contents(__DIR__ . DIRECTORY_SEPARATOR . 'nocover.png');
        }

        IPS_SetMediaContent($CoverID, base64_encode($CoverRAW));
    }

    /**
     *
     * Springt auf ein bestimmtes Item in der Wiedergabeliste.
     *
     * @access private
     * @param int|string $Value Index oder String-Enum
     *   enum['previous', 'next']
     * @return bool True bei Erfolg, sonst false.
     */
    private function GoToValue(int|string $Value): bool
    {
        if (!$this->isActive) {
            trigger_error($this->Translate('Player not active'), E_USER_NOTICE);
            return false;
        }
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GoTo(['playerid' => $this->PlayerId, 'to' => $Value]);
        $ret = $this->Send($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret === 'OK') {
            return true;
        }
        trigger_error($this->Translate('Error on send ') . $Value . '.', E_USER_NOTICE);
        return false;
    }

    /**
     * Lädt ein Item und startet die Wiedergabe.
     *
     * @access private
     * @param string $ItemTyp Der Typ des Item.
     * @param mixed $ItemValue Der Wert des Item.
     * @param array $Ext Zusätzliche Felder des Item, z.B. ['recursive' => true] (optional).
     * @param array $Options Optionen von Player.Open (shuffled, repeat, resume) (optional).
     * @return bool True bei Erfolg. Sonst false.
     */
    private function Load(string $ItemTyp, mixed $ItemValue, array $Ext = [], array $Options = []): bool
    {
        $Params = ['item' => array_merge([$ItemTyp => $ItemValue], $Ext)];
        if (count($Options) > 0) {
            $Params['options'] = $Options;
        }
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->Open($Params);
        $ret = $this->Send($KodiData);
        if ($ret === 'OK') {
            return true;
        }
        trigger_error($this->Translate('Error on load ') . $ItemTyp . '.', E_USER_NOTICE);
        return false;
    }

    /**
     * Erzeugt aus einem Objekt ein Array für ein IPS-Variablenprofil
     *
     * @access private
     * @param array $Data Die Daten der Einträge.
     * @param array $Assoziation Optionale Zuordnung von Werten zu Texten.
     * @return array Werteliste für das Variablenprofil.
     */
    private function CreateProfilArray(array $Data, array $Assoziation = []): array
    {
        foreach ($Data as $item) {
            if ($item->language == '') {
                if (property_exists($item, 'name')) {
                    $Assoziation[] = [$item->index, $item->name, '', -1];
                } else {
                    $Assoziation[] = [$item->index, 'Unbekannt', '', -1];
                }
            } else {
                if (property_exists($item, 'name')) {
                    $Assoziation[] = [$item->index, $item->language . ' - ' . $item->name, '', -1];
                } else {
                    $Assoziation[] = [$item->index, $item->language, '', -1];
                }
            }
        }
        return $Assoziation;
    }

    /**
     * Erzeugt aus einem Objekt von Untertiteln ein IPS-Variablenprofil.
     *
     * @access private
     * @param array $Subtitles Die Untertitel-Streams des Players.
     */
    private function CreateSubtitleProfil(array $Subtitles): void
    {
        $Assoziation[0] = [-1, 'Aus', '', -1];
        $Assoziation = $this->CreateProfilArray($Subtitles, $Assoziation);
        $this->RegisterProfileIntegerEx(KodiProfiles::Subtitels($this->InstanceID), '', '', '', $Assoziation);
    }

    /**
     * Erzeugt aus einem Objekt von Audiostreams ein IPS-Variablenprofil.
     *
     * @access private
     * @param array $AudioStream Die Audio-Streams des Players.
     */
    private function CreateAudioProfil(array $AudioStream): void
    {
        $Assoziation = $this->CreateProfilArray($AudioStream);
        $this->RegisterProfileIntegerEx(KodiProfiles::AudioStream($this->InstanceID), '', '', '', $Assoziation);
    }

    /**
     * Liefert den Namen des Profils für die Videospuren dieser Instanz.
     *
     * @access private
     * @return string Profilname
     */
    private function GetVideoStreamProfile(): string
    {
        return KodiProfiles::VideoStream($this->InstanceID);
    }

    /**
     * Legt die optionalen Statusvariablen des Video-Players an oder entfernt sie (Videospur, Audio-Verzögerung, Bildformat).
     *
     * @access private
     */
    private function RegisterVideoVariables(): void
    {
        if ($this->ReadPropertyBoolean(KodiProperties::ShowVideoStream)) {
            if (!IPS_VariableProfileExists($this->GetVideoStreamProfile())) {
                $this->RegisterProfileIntegerEx($this->GetVideoStreamProfile(), '', '', '', [[0, '1', '', -1]]);
            }
            $this->RegisterVariableInteger(KodiVariables::VideoStream, $this->Translate('Videostream'), $this->GetVideoStreamProfile(), 31);
        } else {
            $this->UnregisterVariable(KodiVariables::VideoStream);
            $this->UnregisterProfile($this->GetVideoStreamProfile());
        }
        if ($this->ReadPropertyBoolean(KodiProperties::ShowAudioDelay)) {
            // Kodi: Vielfache von 0,025 s, Standardbereich +/-10 s (Schema Player.SetAudioDelay)
            $this->RegisterProfileFloat(KodiProfiles::AudioDelay, 'Clock', '', ' s', -10, 10, 0.025, 3);
            $this->RegisterVariableFloat(KodiVariables::AudioDelay, $this->Translate('Audio delay'), KodiProfiles::AudioDelay, 32);
            $this->EnableAction(KodiVariables::AudioDelay);
        } else {
            $this->UnregisterVariable(KodiVariables::AudioDelay);
        }
        if ($this->ReadPropertyBoolean(KodiProperties::ShowViewMode)) {
            $Associations = [];
            foreach (self::ViewModes as $Index => $Mode) {
                $Associations[] = [$Index, $this->Translate('ViewMode.' . $Mode), '', -1];
            }
            $this->RegisterProfileIntegerEx(KodiProfiles::ViewMode, 'Image', '', '', $Associations);
            $this->RegisterVariableInteger(KodiVariables::ViewMode, $this->Translate('View mode'), KodiProfiles::ViewMode, 33);
            $this->EnableAction(KodiVariables::ViewMode);
        } else {
            $this->UnregisterVariable(KodiVariables::ViewMode);
        }
    }

    /**
     * Entfernt die optionalen Statusvariablen des Video-Players.
     *
     * @access private
     */
    private function UnregisterVideoVariables(): void
    {
        $this->UnregisterVariable(KodiVariables::VideoStream);
        $this->UnregisterVariable(KodiVariables::AudioDelay);
        $this->UnregisterVariable(KodiVariables::ViewMode);
        $this->UnregisterProfile($this->GetVideoStreamProfile());
    }

    /**
     * Liest Audio-Verzögerung und Bildformat, sofern die Variablen existieren.
     * Optionale Abfrage, Fehler nur im Debug.
     *
     * @access private
     */
    private function RequestVideoSettings(): void
    {
        if ($this->PlayerId != self::Video) {
            return;
        }
        if (@$this->GetIDForIdent(KodiVariables::AudioDelay) !== false) {
            if (@$this->GetAudioDelay() === false) {
                $this->SendDebug('RequestVideoSettings', 'GetAudioDelay failed', 0);
            }
        }
        if (@$this->GetIDForIdent(KodiVariables::ViewMode) !== false) {
            if (@$this->GetViewMode() === false) {
                $this->SendDebug('RequestVideoSettings', 'GetViewMode failed', 0);
            }
        }
    }

    /**
     * Prüft, ob die Instanz ein aktiver Video-Player ist.
     *
     * @access private
     * @return bool true wenn Video-Player und aktiv, sonst false (mit Meldung).
     */
    /**
     * Sendet einen Befehl an den Bilder-Player.
     *
     * @access private
     * @param string $Method RPC-Methode im Namespace Player.
     * @param array $Params Parameter ohne playerid.
     * @return bool True bei Erfolg, sonst false.
     */
    private function SendPictureCommand(string $Method, array $Params): bool
    {
        if ($this->PlayerId != self::Picture) {
            trigger_error($this->Translate('Only available for the picture player.'), E_USER_NOTICE);
            return false;
        }
        if (!$this->isActive) {
            trigger_error($this->Translate('Player not active'), E_USER_NOTICE);
            return false;
        }
        $KodiData = new Kodi_RPC_Data(self::$Namespace, $Method, array_merge(['playerid' => $this->PlayerId], $Params));
        $ret = $this->Send($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret === 'OK') {
            return true;
        }
        trigger_error($this->Translate('Error on send ') . $Method . '.', E_USER_NOTICE);
        return false;
    }

    /**
     * Prüft, ob die Instanz der Video-Player ist und dieser aktiv ist; meldet sonst einen Fehler.
     *
     * @access private
     * @return bool true, wenn der Video-Player aktiv ist, sonst false.
     */
    private function CheckVideoPlayer(): bool
    {
        if ($this->PlayerId != self::Video) {
            trigger_error($this->Translate('Only available for the video player.'), E_USER_NOTICE);
            return false;
        }
        if (!$this->isActive) {
            trigger_error($this->Translate('Player not active'), E_USER_NOTICE);
            return false;
        }
        return true;
    }

    /**
     * Erzeugt aus einem Array von Videospuren ein IPS-Variablenprofil.
     *
     * @access private
     * @param array $VideoStreams Die Video-Streams des Players.
     */
    private function CreateVideoProfil(array $VideoStreams): void
    {
        if (@$this->GetIDForIdent(KodiVariables::VideoStream) === false) {
            return;
        }
        $Associations = [];
        foreach ($VideoStreams as $Stream) {
            $Name = trim(($Stream->language ?? '') . ' ' . ($Stream->name ?? ''));
            if ($Name == '') {
                $Name = (string) ($Stream->index + 1);
            }
            if (($Stream->width ?? 0) > 0) {
                $Name .= ' (' . $Stream->width . 'x' . $Stream->height . ')';
            }
            $Associations[] = [$Stream->index, $Name, '', -1];
        }
        if (count($Associations) == 0) {
            $Associations[] = [0, '1', '', -1];
        }
        $this->RegisterProfileIntegerEx($this->GetVideoStreamProfile(), '', '', '', $Associations);
    }
}
