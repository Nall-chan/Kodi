<?php

declare(strict_types=1);

/**
 * Konstanten, die von mehreren Kodi-Modulen genutzt werden.
 * Die Werte sind Bestandteil der gespeicherten Konfiguration (Properties, Attribute, Profile) und dürfen nie geändert werden.
 *
 * @project       KodiBase
 * @file          KodiConstants.php
 * @package       Kodi
 * @author        Michael Tröger <nall4chan@gmail.com>
 */

/**
 * Namen der Properties (Konfigurationsparameter) aller Kodi-Module. Entsprechen den Namen in form.json.
 */
class KodiProperties
{
    public const ShowAddonlist = 'showAddonlist';
    public const ThumbSize = 'ThumbSize';
    public const AddonlistConfigScript = 'Addonlistconfig';
    public const ShowName = 'showName';
    public const ShowVersion = 'showVersion';
    public const ShowExit = 'showExit';
    public const ShowDoScan = 'showDoScan';
    public const ShowDoClean = 'showDoClean';
    public const ShowScan = 'showScan';
    public const ShowClean = 'showClean';
    public const ShowFavlist = 'showFavlist';
    public const FavlistConfigScript = 'Favlistconfig';
    public const ShowCurrentWindow = 'showCurrentWindow';
    public const ShowCurrentControl = 'showCurrentControl';
    public const ShowSkin = 'showSkin';
    public const ShowFullscreen = 'showFullscreen';
    public const ShowScreensaver = 'showScreensaver';
    public const ShowDpms = 'showDpms';
    public const ShowSVGRemote = 'showSVGRemote';
    public const ShowNavigationButtons = 'showNavigationButtons';
    public const ShowControlButtons = 'showControlButtons';
    public const ShowInputRequested = 'showInputRequested';
    public const ShowTextInput = 'showTextInput';
    public const ShowIsAvailable = 'showIsAvailable';
    public const ShowIsRecording = 'showIsRecording';
    public const ShowDoRecording = 'showDoRecording';
    public const ShowIsScanning = 'showIsScanning';
    public const ShowDoScanning = 'showDoScanning';
    public const ShowTVChannellist = 'showTVChannellist';
    public const ShowMaxTVChannels = 'showMaxTVChannels';
    public const TVThumbSize = 'TVThumbSize';
    public const ShowRadioChannellist = 'showRadioChannellist';
    public const ShowMaxRadioChannels = 'showMaxRadioChannels';
    public const RadioThumbSize = 'RadioThumbSize';
    public const ShowRecordinglist = 'showRecordinglist';
    public const ShowMaxRecording = 'showMaxRecording';
    public const RecordingThumbSize = 'RecordingThumbSize';
    public const PlayerID = 'PlayerID';
    public const CoverSize = 'CoverSize';
    public const CoverTyp = 'CoverTyp';
    public const ShowVideoStream = 'showVideoStream';
    public const ShowAudioDelay = 'showAudioDelay';
    public const ShowViewMode = 'showViewMode';
    public const ShowTempo = 'showTempo';
    public const PlaylistID = 'PlaylistID';
    public const ShowPlaylist = 'showPlaylist';
    public const PlaylistConfigScript = 'Playlistconfig';
    public const RefreshState = 'RefreshState';
    public const PowerOnType = 'PowerOnType';
    public const PowerOff = 'PowerOff';
    public const MACAddress = 'MACAddress';
    public const WOLAction = 'WOLAction';
    public const PowerScript = 'PowerScript';
    public const Open = 'Open';
    public const Port = 'Port';
    public const Webport = 'Webport';
    public const BasisAuth = 'BasisAuth';
    public const Username = 'Username';
    public const Password = 'Password';
    public const Watchdog = 'Watchdog';
    public const ConditionType = 'ConditionType';
    public const Host = 'Host';
    public const Interval = 'Interval';
    public const WatchdogCondition = 'WatchdogCondition';
    public const RemoteId = 'RemoteId';
    public const SystemInstanceID = 'SystemInstanceID';
}

/**
 * Namen der Timer und der einmaligen Timer.
 */
class KodiTimers
{
    public const PlayerStatus = 'PlayerStatus';
    public const RequestState = 'RequestState';
    public const KeepAlive = 'KeepAlive';
    public const Watchdog = 'Watchdog';
    public const RefreshFavs = 'RefreshFavs';
    public const RefreshLists = 'RefreshLists';
    public const RefreshTile = 'RefreshTile';
    public const WaitForPVR = 'WaitForPVR';
    public const TileChanged = 'TileChanged';
    public const RequestStateAll = 'RequestStateAll';
    public const RequestStateSpeed = 'RequestStateSpeed';
    public const GetItem = 'GetItem';
}

/**
 * Namen der Attribute.
 */
class KodiAttributes
{
    public const Username = 'Username';
    public const Password = 'Password';
}

/**
 * Namen der Semaphoren (lock/unlock).
 */
class KodiLocks
{
    public const ReplyJSONData = 'ReplyJSONData';
    public const TilePaths = 'TilePaths';
}

/**
 * Idents für RequestAction, die keine Statusvariable sind.
 */
class KodiActions
{
    public const ShowVariableHint = 'ShowVariableHint';
    public const ShowPlayerTypeHint = 'ShowPlayerTypeHint';
    public const GetItem = 'GetItem';
    public const ReloadForm = 'ReloadForm';
    public const CreateVariable = 'CreateVariable';
    public const DeleteVariable = 'DeleteVariable';
    public const TileReload = 'TileReload';
    public const TileRefresh = 'TileRefresh';
    public const TileGoTo = 'TileGoTo';
    public const TileRemove = 'TileRemove';
    public const TileClear = 'TileClear';
    public const TileImage = 'TileImage';
    public const TileStart = 'TileStart';
    public const TileBrowse = 'TileBrowse';
    public const TileQueue = 'TileQueue';
    public const TileEnable = 'TileEnable';
    public const TileKey = 'TileKey';
    public const TilePower = 'TilePower';
    public const TileRecord = 'TileRecord';
    public const TileScan = 'TileScan';
    public const TileText = 'TileText';
}

/**
 * Namen der WebHooks (ohne angehängte InstanzID).
 */
class KodiHooks
{
    public const Addonlist = 'KodiAddonlist';
    public const Favlist = 'KodiFavlist';
    public const Remote = 'KodiRemote';
    public const TVChannellist = 'KodiTVChannellist';
    public const RadioChannellist = 'KodiRadioChannellist';
    public const Recordinglist = 'KodiRecordinglist';
    public const Playlist = 'KodiPlaylist';
}

/**
 * Werte für die Instanz-Kacheln. Eigene Konstanten, weil die des Kernels nicht in allen unterstützten Versionen
 * existieren (INSTANCE_VISUALIZATION_TYPE_HTML_FULLSCREEN erst ab 9.1).
 */
class KodiTileTypes
{
    /** Eigene Kachel nur im Raster */
    public const HTML = 1;
    /** Eigene Kachel im Raster und maximiert (ab Symcon 9.1) */
    public const HTMLFullscreen = 2;
    /** Wert von VariableCustomAction, wenn der Nutzer die Aktion einer Variable deaktiviert hat */
    public const ActionDisabled = 1;
    /** Größte Breite und Höhe der Bilder in Pixel */
    public const ImageSize = 240;
    /** Größte Seite beim Durchsuchen */
    public const MaxPage = 500;
    /** Anzahl der gemerkten Pfade beim Durchsuchen (Bilder und Dateien der letzten Ansichten) */
    public const MaxPaths = 3000;
}

/**
 * Namen der Variablenprofile. Profile mit Instanz-ID werden über die Methoden erzeugt.
 */
class KodiProfiles
{
    public const Prefix = 'Kodi.';
    public const Action = 'Action.Kodi';
    public const Navigation = 'Navigation.Kodi';
    public const Control = 'Control.Kodi';
    public const Intensity = 'Intensity.Kodi';
    public const Repeat = 'Repeat.Kodi';
    public const Status = 'Status.Kodi';
    public const AudioDelay = 'Kodi.AudioDelay';
    public const ViewMode = 'Kodi.ViewMode';
    public const Tempo = 'Kodi.Tempo';

    /**
     * Name des Profils Speed einer Instanz (Schreibweise bleibt, bestehende Profile dürfen nicht umbenannt werden).
     *
     * @access public
     * @param int $InstanceId ID der Instanz.
     * @return string
     */
    public static function Speed(int $InstanceId): string
    {
        return 'Speed.' . $InstanceId . '.Kodi';
    }

    /**
     * Name des Profils AudioStream einer Instanz (Schreibweise bleibt, bestehende Profile dürfen nicht umbenannt werden).
     *
     * @access public
     * @param int $InstanceId ID der Instanz.
     * @return string
     */
    public static function AudioStream(int $InstanceId): string
    {
        return 'AudioStream.' . $InstanceId . '.Kodi';
    }

    /**
     * Name des Profils Subtitels einer Instanz (Schreibweise bleibt, bestehende Profile dürfen nicht umbenannt werden).
     *
     * @access public
     * @param int $InstanceId ID der Instanz.
     * @return string
     */
    public static function Subtitels(int $InstanceId): string
    {
        return 'Subtitels.' . $InstanceId . '.Kodi';
    }

    /**
     * Name des Profils Tracklist einer Instanz (Schreibweise bleibt, bestehende Profile dürfen nicht umbenannt werden).
     *
     * @access public
     * @param int $InstanceId ID der Instanz.
     * @return string
     */
    public static function Tracklist(int $InstanceId): string
    {
        return 'Tracklist.' . $InstanceId . '.Kodi';
    }

    /**
     * Name des Profils der Videostreams einer Instanz.
     *
     * @access public
     * @param int $InstanceId ID der Instanz.
     * @return string
     */
    public static function VideoStream(int $InstanceId): string
    {
        return self::Prefix . $InstanceId . '.VideoStream';
    }
}
