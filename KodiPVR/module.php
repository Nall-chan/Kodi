<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/KodiClass.php';  // diverse Klassen

/**
 * KodiPVR Klasse für den Namespace PVR der KODI-API.
 * Erweitert KodiBase.
 *
 * @project       KodiPVR
 * @file          module.php
 * @package       Kodi
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       3.50
 * @example <b>Ohne</b>
 *
 *
 * @property string $WebHookSecretTv
 * @property string $WebHookSecretRadio
 * @property string $WebHookSecretRecording
 *
 * @property string $Namespace RPC-Namespace
 * @property array $Properties Alle Properties des RPC-Namespace
 * @property array $ChannelItemList Alle Eigenschaften von Kanal-Items
 * @property array $ChannelItemListFull Alle Eigenschaften von Kanal-Items
 * @property array $BroadcastItemList Alle Eigenschaften von Sendung-Items
 * @property array $RecordingItemList Alle Eigenschaften von Aufnahmen
 * @property array $TimerItemList Alle Eigenschaften von Timer
 *
 * @property string $PVRState Zustand von TV/Radio in Kodi (State*-Konstanten)
 * @property int $PVRWaitUntil Zeitstempel, bis zu dem auf TV/Radio gewartet wird
 * @property array $PVRProperties Zuletzt gelesene Eigenschaften (available, recording, scanning)
 * @property array $PVRFeatures Fähigkeiten der PVR-Addons (record, scan)
 * @property int $CurrentChannel ID des laufenden Senders, 0 wenn keiner läuft
 * @property array $Multi_Channels Sender für die Kachel
 * @property array $Multi_Recordings Aufnahmen für die Kachel
 */
class KodiPVR extends KodiBase
{
    use \KodiBase\Tile;

    /** Präfixe der Eigenschaften für das Design der drei Tabellen. */
    public const TablePrefixTV = 'TV';
    public const TablePrefixRadio = 'Radio';
    public const TablePrefixRecording = 'Recording';

    /** Zustände von TV/Radio in Kodi, die Kachel zeigt sie an. */
    private const StateOffline = 'offline';
    private const StateNone = 'none';
    private const StateWaiting = 'waiting';
    private const StateFailed = 'failed';
    private const StateReady = 'ready';

    /**
     * Kodi nimmt Verbindungen an, bevor TV/Radio bereit ist (PVR-Anfragen enden dann mit -32100), und meldet den Wechsel
     * nicht. Deshalb wird nach dem Verbinden nachgefragt: Abstand und längste Dauer in Sekunden.
     */
    private const WaitInterval = 5;
    private const WaitTimeout = 60;

    /** Abstand zum Einlesen der Listen in Sekunden, normal und während einer Sendersuche. */
    private const RefreshInterval = 900;
    private const RefreshIntervalScan = 60;

    /**
     * Die Tabellen der Instanz: alte Eigenschaft mit der ID des Konfigurations-Skripts (bis 3.02, nur noch in Migrate vorhanden),
     * Name des Panels im Formular und Eigenschaft für die Anzeige der HTML-Box.
     */
    private const Tables = [
        self::TablePrefixTV => [
            'Legacy' => 'TVChannellistconfig',
            'Panel'  => 'TVRow2',
            'Show'   => KodiProperties::ShowTVChannellist
        ],
        self::TablePrefixRadio => [
            'Legacy' => 'RadioChannellistconfig',
            'Panel'  => 'RadioRow2',
            'Show'   => KodiProperties::ShowRadioChannellist
        ],
        self::TablePrefixRecording => [
            'Legacy' => 'Recordinglistconfig',
            'Panel'  => 'RecordingRow2',
            'Show'   => KodiProperties::ShowRecordinglist
        ]
    ];

    /** Spalten der Kanal-Tabellen (TV und Radio): Schlüssel, Überschrift, Breite (em), sichtbar. */
    private const ChannelTableColumns = [
        ['Thumbnail', '', 100, true],
        ['Label', 'Name', 150, true],
        ['Now', 'Now playing', 300, true],
        ['Next', 'Up next', 300, true],
        ['Lastplayed', 'Last played', 300, false]
    ];

    /** Spalten der Tabelle der Aufzeichnungen: Schlüssel, Überschrift, Breite (em), sichtbar. */
    private const RecordingTableColumns = [
        ['Thumbnail', '', 100, true],
        ['Label', 'Name', 300, true],
        ['Runtime', 'Duration', 100, true],
        ['Starttime', 'Start time', 200, true],
        ['Channel', 'Channel', 150, true],
        ['Endtime', 'End time', 200, false],
        ['Plot', 'Plot', 400, false],
        ['Genre', 'Genre', 200, false]
    ];

    protected static $Namespace = 'PVR';
    protected static $Properties = [
        'available',
        'recording',
        'scanning'
    ];
    protected static $ChannelItemList = [
        'thumbnail',
        'channeltype',
        'hidden',
        'locked',
        'channel',
        'lastplayed'
    ];
    protected static $ChannelItemListFull = [
        'thumbnail',
        'channeltype',
        'hidden',
        'locked',
        'channel',
        'lastplayed',
        'broadcastnow',
        'broadcastnext'
    ];
    protected static $BroadcastItemList = [
        'title',
        'plot',
        'plotoutline',
        'starttime',
        'endtime',
        'runtime',
        'progress',
        'progresspercentage',
        'genre',
        'episodename',
        'episodenum',
        'episodepart',
        'firstaired',
        'hastimer',
        'isactive',
        'parentalrating',
        'wasactive',
        'thumbnail',
        'rating'
    ];
    protected static $RecordingItemList = [
        'title',
        'plot',
        'plotoutline',
        'genre',
        'playcount',
        'resume',
        'channel',
        'starttime',
        'endtime',
        'runtime',
        'lifetime',
        'icon',
        'art',
        'streamurl',
        'file',
        'directory'
    ];
    protected static $TimerItemList = [
        'title',
        'summary',
        'channelid',
        'isradio',
        'istimerrule',
        'starttime',
        'endtime',
        'runtime',
        'lifetime',
        'firstday',
        'weekdays',
        'priority',
        'startmargin',
        'endmargin',
        'state',
        'file',
        'directory'
    ];

    /**
     * Interne Funktion des SDK.
     *
     * @access public
     */
    public function Create(): void
    {
        parent::Create();
        $this->WebHookSecretTv = '';
        $this->WebHookSecretRadio = '';
        $this->WebHookSecretRecording = '';
        $this->PVRState = self::StateOffline;
        $this->PVRWaitUntil = 0;
        $this->PVRProperties = [];
        $this->PVRFeatures = [];
        $this->CurrentChannel = 0;
        $this->Multi_Channels = [];
        $this->Multi_Recordings = [];
        $this->RegisterPropertyBoolean(KodiProperties::ShowIsAvailable, true);
        $this->RegisterPropertyBoolean(KodiProperties::ShowIsRecording, true);
        $this->RegisterPropertyBoolean(KodiProperties::ShowDoRecording, true);
        $this->RegisterPropertyBoolean(KodiProperties::ShowIsScanning, true);
        $this->RegisterPropertyBoolean(KodiProperties::ShowDoScanning, true);
        $this->RegisterPropertyBoolean(KodiProperties::ShowTVChannellist, false);
        $this->RegisterPropertyInteger(KodiProperties::ShowMaxTVChannels, 20);
        $this->RegisterPropertyInteger(KodiProperties::TVThumbSize, 100);
        $this->RegisterPropertyBoolean(KodiProperties::ShowRadioChannellist, false);
        $this->RegisterPropertyInteger(KodiProperties::ShowMaxRadioChannels, 20);
        $this->RegisterPropertyInteger(KodiProperties::RadioThumbSize, 100);
        $this->RegisterPropertyBoolean(KodiProperties::ShowRecordinglist, false);
        $this->RegisterPropertyInteger(KodiProperties::ShowMaxRecording, 20);
        $this->RegisterPropertyInteger(KodiProperties::RecordingThumbSize, 100);
        $this->RegisterTimer(KodiTimers::RefreshLists, 0, 'KODIPVR_RefreshAll(' . $this->InstanceID . ');');
        $this->RegisterTimer(KodiTimers::WaitForPVR, 0, 'IPS_RequestAction(' . $this->InstanceID . ', \'' . KodiTimers::WaitForPVR . '\', true);');

        foreach (self::Tables as $Prefix => $Table) {
            $this->RegisterTableProperties($Prefix, $this->GetDefaultPVRTable($Prefix));
        }
    }

    /**
     * Interne Funktion des SDK.
     * Überträgt das Design aus den alten Konfigurations-Skripten in die Eigenschaften und erhält die HTML-Boxen bestehender Instanzen.
     *
     * @access public
     * @param string $JSONData Die Konfiguration der Instanz als JSON-String.
     * @return string Die übernommene Konfiguration als JSON-String.
     */
    public function Migrate(string $JSONData): string
    {
        $Data = json_decode($JSONData);
        $Changed = $this->KeepHTMLBoxes($Data->configuration, ...array_column(self::Tables, 'Show'));
        foreach (self::Tables as $Prefix => $Table) {
            if ($this->MigrateTableScript($Data->configuration, $Table['Legacy'], $Prefix, $this->GetDefaultPVRTable($Prefix))) {
                $Changed = true;
            }
        }
        return $Changed ? json_encode($Data) : '';
    }

    /**
     * Interne Funktion des SDK.
     *
     * @access public
     */
    public function ApplyChanges(): void
    {
        $Button = KodiPresentations::Button($this->Translate('Execute'));
        if ($this->ReadPropertyBoolean(KodiProperties::ShowIsAvailable)) {
            $this->RegisterVariableBoolean(KodiVariables::Available, $this->Translate('Available'), KodiPresentations::State($this->Translate('Off'), $this->Translate('On'), 'tv'), 1);
        } else {
            $this->UnregisterVariable(KodiVariables::Available);
        }

        if ($this->ReadPropertyBoolean(KodiProperties::ShowIsRecording)) {
            $this->RegisterVariableBoolean(KodiVariables::Recording, $this->Translate('Recording is in progress'), KodiPresentations::State($this->Translate('Off'), $this->Translate('On'), 'circle-dot'), 3);
        } else {
            $this->UnregisterVariable(KodiVariables::Recording);
        }

        if ($this->ReadPropertyBoolean(KodiProperties::ShowDoRecording)) {
            $this->RegisterVariableBoolean(KodiVariables::Record, $this->Translate('Recording current channel'), KodiPresentations::Toggle('circle-dot'), 4);
            $this->EnableAction(KodiVariables::Record);
        } else {
            $this->UnregisterVariable(KodiVariables::Record);
        }

        if ($this->ReadPropertyBoolean(KodiProperties::ShowIsScanning)) {
            $this->RegisterVariableBoolean(KodiVariables::Scanning, $this->Translate('Channel search active'), KodiPresentations::State($this->Translate('Off'), $this->Translate('On'), 'magnifying-glass'), 5);
        } else {
            $this->UnregisterVariable(KodiVariables::Scanning);
        }

        if ($this->ReadPropertyBoolean(KodiProperties::ShowDoScanning)) {
            $this->RegisterVariableInteger(KodiVariables::Scan, $this->Translate('Start channel search'), $Button, 6);
            $this->EnableAction(KodiVariables::Scan);
        } else {
            $this->UnregisterVariable(KodiVariables::Scan);
        }

        $this->UnregisterScript('WebHookTVChannellist');
        $this->UnregisterScript('WebHookRadioChannellist');
        $this->UnregisterScript('WebHookRecordinglist');

        if ($this->ReadPropertyBoolean(KodiProperties::ShowTVChannellist)) {
            $this->RegisterVariableString(KodiVariables::TVChannelList, $this->Translate('TV channels'), KodiPresentations::HTML(), 1);
            $this->RegisterHook(KodiHooks::TVChannellist . $this->InstanceID);
        } else {
            $this->UnregisterVariable(KodiVariables::TVChannelList);
            $this->UnregisterHook(KodiHooks::TVChannellist . $this->InstanceID);
        }

        if ($this->ReadPropertyBoolean(KodiProperties::ShowRadioChannellist)) {
            $this->RegisterVariableString(KodiVariables::RadioChannelList, $this->Translate('Radio channels'), KodiPresentations::HTML(), 1);
            $this->RegisterHook(KodiHooks::RadioChannellist . $this->InstanceID);
        } else {
            $this->UnregisterVariable(KodiVariables::RadioChannelList);
            $this->UnregisterHook(KodiHooks::RadioChannellist . $this->InstanceID);
        }

        if ($this->ReadPropertyBoolean(KodiProperties::ShowRecordinglist)) {
            $this->RegisterVariableString(KodiVariables::RecordingList, $this->Translate('Recordings'), KodiPresentations::HTML(), 1);
            $this->RegisterHook(KodiHooks::Recordinglist . $this->InstanceID);
        } else {
            $this->UnregisterVariable(KodiVariables::RecordingList);
            $this->UnregisterHook(KodiHooks::Recordinglist . $this->InstanceID);
        }

        $this->RegisterTile();
        $this->UnregisterLegacyProfile(KodiProfiles::Action); // bis Version 3.12 genutzt
        parent::ApplyChanges();
        // Die Ereignisse des Players melden den laufenden Sender
        $this->SetReceiveDataFilter('.*"Namespace":"(' . self::$Namespace . '|Player)".*');
    }

    /**
     * Liefert das Konfigurationsformular und blendet die Panels der Listen abhängig von den Eigenschaften ein oder aus.
     *
     * @access public
     * @return string Das Konfigurationsformular als JSON-String.
     */
    public function GetConfigurationForm(): string
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        // Unter dem Panel der HTML-Boxen liegt je Tabelle ein Panel mit Schalter, Anzahl, Design und Bildgröße
        foreach (array_keys(self::Tables) as $Index => $Prefix) {
            $Show = $this->ReadPropertyBoolean(self::Tables[$Prefix]['Show']);
            $Form['elements'][1]['items'][$Index]['items'][1]['visible'] = $Show;
            $Form['elements'][1]['items'][$Index]['items'][3]['visible'] = $Show;
            $this->FillTableFormPanel($Form['elements'], self::Tables[$Prefix]['Panel'], $Prefix, $Show);
        }
        return json_encode($Form);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPVR_Scan'. Startet einen Suchlauf.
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
        trigger_error($this->Translate('Error start scan.'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODIPVR_Record'. Startet/Beendet eine Aufnahme.
     *
     * @access public
     * @param bool $Record True für starten, false zum stoppen.
     * @param string $Channel 'current' für den laufenden Kanal oder die Kanal-ID (`channelid`) aus `KODIPVR_GetChannels`.
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function Record(bool $Record, string $Channel): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        // Kodi erwartet 'current' oder die Kanal-ID als Zahl
        $KodiData->Record(['record' => $Record, 'channel' => ctype_digit($Channel) ? (int) $Channel : $Channel]);
        $ret = $this->Send($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret === 'OK') {
            return true;
        }
        trigger_error($this->Translate('Error start recording.'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODIPVR_GetChannels'. Liest die Kanalliste
     *
     * @access public
     * @param string $ChannelTyp [enum 'tv', 'radio'] Kanaltyp welcher gelesen werden soll.
     * @return false|array Ein Array mit den Daten oder FALSE bei Fehler.
     */
    public function GetChannels(string $ChannelTyp): false|array
    {
        if (!in_array($ChannelTyp, ['radio', 'tv'])) {
            trigger_error($this->Translate('ChannelTyp must be "tv" or "radio".'), E_USER_NOTICE);
            return false;
        }

        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetChannels(['channelgroupid' => 'all' . $ChannelTyp, 'properties' => static::$ChannelItemList]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret->limits->total > 0) {
            return $KodiData->ToArray($ret->channels);
        }
        return [];
    }

    /**
     * IPS-Instanz-Funktion 'KODIPVR_GetChannelDetails'. Liefert die Eigenschaften eines Kanals.
     *
     * @access public
     * @param int $ChannelId Die Id des Kanals (`channelid`) aus `KODIPVR_GetChannels`.
     * @return false|array Ein Array mit den Daten oder FALSE bei Fehler.
     */
    public function GetChannelDetails(int $ChannelId): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetChannelDetails(['channelid' => $ChannelId, 'properties' => static::$ChannelItemListFull]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $KodiData->ToArray($ret->channeldetails);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPVR_GetChannelGroups'. Liest alle Kanalgruppen.
     *
     * @access public
     * @param string $ChannelTyp [enum 'tv', 'radio'] Kanaltyp welcher gelesen werden soll.
     * @return false|array Ein Array mit den Daten oder FALSE bei Fehler.
     */
    public function GetChannelGroups(string $ChannelTyp): false|array
    {
        if (!in_array($ChannelTyp, ['radio', 'tv'])) {
            trigger_error($this->Translate('ChannelTyp must be "tv" or "radio".'), E_USER_NOTICE);
            return false;
        }

        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetChannelGroups(['channeltype' => $ChannelTyp]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret->limits->total > 0) {
            return $KodiData->ToArray($ret->channelgroups);
        }
        return [];
    }

    /**
     * IPS-Instanz-Funktion 'KODIPVR_GetChannelGroupDetails'. Liefert die Eigenschaften einer Kanalgruppe.
     *
     * @access public
     * @param int $ChannelGroupId Die Id der Kanalgruppe (`channelgroupid`) aus `KODIPVR_GetChannelGroups`.
     * @return false|array Ein Array mit den Daten oder FALSE bei Fehler.
     */
    public function GetChannelGroupDetails(int $ChannelGroupId): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetChannelGroupDetails(['channelgroupid' => $ChannelGroupId]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        // Eine einzelne Gruppe liefert Kodi ohne 'limits'
        return $KodiData->ToArray($ret->channelgroupdetails);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPVR_GetBroadcasts'. Liest die Sendungen eines Senders.
     *
     * @access public
     * @param string $ChannelId Die Id des Kanals (`channelid`) aus `KODIPVR_GetChannels`.
     * @return false|array Ein Array mit den Daten oder FALSE bei Fehler.
     */
    public function GetBroadcasts(int $ChannelId): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetBroadcasts(['channelid' => $ChannelId, 'properties' => static::$BroadcastItemList]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret->limits->total > 0) {
            return $KodiData->ToArray($ret->broadcasts);
        }
        return [];
    }

    /**
     * IPS-Instanz-Funktion 'KODIPVR_GetBroadcastDetails'. Liefert die Eigenschaften einer Sendung.
     *
     * @access public
     * @param int $BroadcastId Die Id der Sendung (`broadcastid`) aus `KODIPVR_GetBroadcasts`.
     * @return false|array Ein Array mit den Daten oder FALSE bei Fehler.
     */
    public function GetBroadcastDetails(int $BroadcastId): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetBroadcastDetails(['broadcastid' => $BroadcastId, 'properties' => static::$BroadcastItemList]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $KodiData->ToArray($ret->broadcastdetails);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPVR_GetRecordings'. Liefert alle Aufnahmen.
     *
     * @access public
     * @return false|array Ein Array mit den Daten oder FALSE bei Fehler.
     */
    public function GetRecordings(): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetRecordings(['properties' => static::$RecordingItemList]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret->limits->total > 0) {
            return $KodiData->ToArray($ret->recordings);
        }
        return [];
    }

    /**
     * IPS-Instanz-Funktion 'KODIPVR_GetRecordingDetails'. Liefert die Eigenschaften einer Aufnahme.
     *
     * @access public
     * @param int $RecordingId Die Id der Aufnahme (`recordingid`) aus `KODIPVR_GetRecordings`.
     * @return false|array Ein Array mit den Daten oder FALSE bei Fehler.
     */
    public function GetRecordingDetails(int $RecordingId): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetRecordingDetails(['recordingid' => $RecordingId, 'properties' => static::$RecordingItemList]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $KodiData->ToArray($ret->recordingdetails);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPVR_GetBroadcastIsPlayable'. Prüft, ob eine Sendung von Kodi selbst abgespielt werden kann (z. B. als Catch-up).
     *
     * @access public
     * @param int $BroadcastId Die Id der Sendung (`broadcastid`) aus `KODIPVR_GetBroadcasts`.
     * @return bool True wenn abspielbar, false wenn nicht abspielbar oder bei Fehler.
     */
    public function GetBroadcastIsPlayable(int $BroadcastId): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetBroadcastIsPlayable(['broadcastid' => $BroadcastId]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $ret === true;
    }

    /**
     * IPS-Instanz-Funktion 'KODIPVR_GetClients'. Liefert alle PVR-Clients (PVR-Addons) und deren Fähigkeiten.
     *
     * @access public
     * @return false|array Ein Array mit den Daten oder FALSE bei Fehler.
     */
    public function GetClients(): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetClients();
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret->limits->total > 0) {
            return $KodiData->ToArray($ret->clients);
        }
        return [];
    }

    /**
     * IPS-Instanz-Funktion 'KODIPVR_GetTimers'. Liefert alle AufnahmeTimer.
     *
     * @access public
     * @return false|array Ein Array mit den Daten oder FALSE bei Fehler.
     */
    public function GetTimers(): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetTimers(['properties' => static::$TimerItemList]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret->limits->total > 0) {
            return $KodiData->ToArray($ret->timers);
        }
        return [];
    }

    /**
     * IPS-Instanz-Funktion 'KODIPVR_GetTimerDetails'. Liefert die Eigenschaften einer AufnahmeTimers.
     *
     * @access public
     * @param int $TimerId Die Id des Timers (`timerid`) aus `KODIPVR_GetTimers`.
     * @return false|array Ein Array mit den Daten oder FALSE bei Fehler.
     */
    public function GetTimerDetails(int $TimerId): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetTimerDetails(['timerid' => $TimerId, 'properties' => static::$TimerItemList]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $KodiData->ToArray($ret->timerdetails);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPVR_AddTimer'. Legt einen Timer für eine Sendung an.
     *
     * @access public
     * @param int $BroadcastId Die Id der Sendung (`broadcastid`) aus `KODIPVR_GetBroadcasts`.
     * @param bool $TimerRule true legt eine Timer-Regel (Serienaufnahme) an, false einen einmaligen Timer.
     * @param bool $Reminder true legt eine Erinnerung an, false eine Aufnahme.
     * @return bool true bei Erfolg, sonst false.
     */
    public function AddTimer(int $BroadcastId, bool $TimerRule, bool $Reminder): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->AddTimer(['broadcastid' => $BroadcastId, 'timerrule' => $TimerRule, 'reminder' => $Reminder]);
        $ret = $this->Send($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret === 'OK') {
            return true;
        }
        trigger_error($this->Translate('Error on add timer.'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODIPVR_DeleteTimer'. Löscht einen Timer oder eine Timer-Regel.
     *
     * @access public
     * @param int $TimerId Die Id des Timers (`timerid`) aus `KODIPVR_GetTimers`.
     * @return bool true bei Erfolg, sonst false.
     */
    public function DeleteTimer(int $TimerId): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->DeleteTimer(['timerid' => $TimerId]);
        $ret = $this->Send($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret === 'OK') {
            return true;
        }
        trigger_error($this->Translate('Error on delete timer.'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODIPVR_ToggleTimer'. Legt für eine Sendung einen Timer an oder löscht den vorhandenen.
     *
     * @access public
     * @param int $BroadcastId Die Id der Sendung (`broadcastid`) aus `KODIPVR_GetBroadcasts`.
     * @param bool $TimerRule true für eine Timer-Regel (Serienaufnahme), false für einen einmaligen Timer.
     * @return bool true bei Erfolg, sonst false.
     */
    public function ToggleTimer(int $BroadcastId, bool $TimerRule): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->ToggleTimer(['broadcastid' => $BroadcastId, 'timerrule' => $TimerRule]);
        $ret = $this->Send($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret === 'OK') {
            return true;
        }
        trigger_error($this->Translate('Error on toggle timer.'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODIPVR_RefreshAll'. Liest Sender und Aufnahmen neu ein, aktualisiert die Kachel und erzeugt alle HTML-Tabellen neu.
     *
     * @access public
     */
    public function RefreshAll(): void
    {
        if (!$this->RequestProperties(['properties' => static::$Properties])) {
            return;
        }
        $this->SetTimerInterval(KodiTimers::WaitForPVR, 0);
        $this->PVRState = self::StateReady;
        $this->SetTimerInterval(KodiTimers::RefreshLists, (($this->PVRProperties['scanning'] ?? false) ? self::RefreshIntervalScan : self::RefreshInterval) * 1000);

        $TV = $this->LoadChannels('tv');
        $Radio = $this->LoadChannels('radio');
        $Recordings = $this->GetRecordings();
        if (($TV !== false) && ($Radio !== false)) {
            $this->Multi_Channels = array_merge($this->GetTileChannels($TV, 'tv'), $this->GetTileChannels($Radio, 'radio'));
        }
        if ($Recordings !== false) {
            $this->Multi_Recordings = $this->GetTileRecordings($Recordings);
        }
        $this->LoadFeatures();
        $this->LoadCurrentChannel();
        $this->PushTile();

        // Die HTML-Tabellen laden jedes Bild einzeln, deshalb erst nach der Kachel
        $this->RefreshTVChannellist($TV ?: []);
        $this->RefreshRadioChannellist($Radio ?: []);
        $this->RefreshRecordinglist($Recordings ?: []);
    }

    /**
     * IPS-Instanz-Funktion 'KODIPVR_RequestState'. Frage eine oder mehrere Properties eines Namespace ab.
     *
     * @access public
     * @param string $Ident Enthält den Names des 'properties' welches angefordert werden soll.
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function RequestState(string $Ident): bool
    {
        return parent::RequestState($Ident);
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
            case 'scan':
                $this->Scan();
                return;
            case 'record':
                $this->Record($Value, 'current');
                return;
            case KodiProperties::ShowTVChannellist:
                $this->UpdateFormField('TVRow1', 'visible', (bool) $Value);
                $this->UpdateFormField(self::Tables[self::TablePrefixTV]['Panel'], 'visible', (bool) $Value);
                $this->UpdateFormField('TVRow3', 'visible', (bool) $Value);
                return;
            case KodiProperties::ShowRadioChannellist:
                $this->UpdateFormField('RadioRow1', 'visible', (bool) $Value);
                $this->UpdateFormField(self::Tables[self::TablePrefixRadio]['Panel'], 'visible', (bool) $Value);
                $this->UpdateFormField('RadioRow3', 'visible', (bool) $Value);
                return;
            case KodiProperties::ShowRecordinglist:
                $this->UpdateFormField('RecordingRow1', 'visible', (bool) $Value);
                $this->UpdateFormField(self::Tables[self::TablePrefixRecording]['Panel'], 'visible', (bool) $Value);
                $this->UpdateFormField('RecordingRow3', 'visible', (bool) $Value);
                return;
            case KodiTimers::WaitForPVR:
                $this->WaitForPVR();
                return;
            case KodiActions::TileReload:
                $this->PushTile();
                return;
            case KodiActions::TileImage:
                $this->SendTileImage($Value);
                return;
            case KodiActions::TileRefresh:
                $this->RefreshAll();
                return;
            case KodiActions::TileStart:
                $this->StartTileItem($Value);
                return;
            case KodiActions::TileRecord:
                if ($this->IsTileVariableSwitchable(KodiVariables::Record) && $this->Record((bool) $Value, 'current')) {
                    $this->RefreshTileDelayed();
                }
                return;
            case KodiActions::TileScan:
                if ($this->IsTileVariableSwitchable(KodiVariables::Scan) && $this->Scan()) {
                    $this->RefreshTileDelayed();
                }
                return;
            default:
                trigger_error($this->Translate('Invalid Ident.'), E_USER_NOTICE);
        }
    }

    ################## PUBLIC
    /**
     * Verarbeitet Daten aus dem Webhook.
     *
     * @access protected
     * @global array $_GET
     */
    protected function ProcessHookdata(): void
    {
        if ((!isset($_GET['ID'])) || (!isset($_GET['TYP'])) || (!isset($_GET['Secret']))
            || (!in_array($_GET['TYP'], ['tv', 'radio', 'recording'], true))) {
            echo $this->Translate('Bad Request');
            return;
        }
        $CalcSecret = base64_encode(sha1($this->{'WebHookSecret' . ucfirst($_GET['TYP'])} . '0' . $_GET['ID'], true));
        if ($CalcSecret != rawurldecode($_GET['Secret'])) {
            echo $this->Translate('Access denied');
            return;
        }
        $this->SendDebug($_GET['TYP'] . ' HOOK', $_GET['ID'], 0);
        echo $this->Open($_GET['TYP'] == 'recording' ? 'recordingid' : 'channelid', (int) $_GET['ID']);
    }

    /**
     * Wird ausgeführt wenn sich der Status vom Parent ändert.
     *
     * @access protected
     * @param int $State Der neue Status der Parent-Instanz.
     */
    protected function IOChangeState(int $State): void
    {
        $this->SetTimerInterval(KodiTimers::RefreshLists, 0);
        $this->SetTimerInterval(KodiTimers::WaitForPVR, 0);
        $this->PVRState = self::StateOffline;
        $this->CurrentChannel = 0;
        if ($State == IS_ACTIVE) {
            if (!$this->PVRAvaiable()) {
                $State = IS_EBASE + 1;
                $this->PVRState = self::StateNone;
            }
        }
        $this->SetStatus($State);
        // Nicht parent::IOChangeState: Die Eigenschaften fragt WaitForPVR ab, weil TV/Radio beim Start von Kodi später bereit ist
        $this->SendDebug('ParentChangeState', $State, 0);
        if ($State != IS_ACTIVE) {
            $this->PushTile();
            return;
        }
        $this->PVRState = self::StateWaiting;
        $this->PVRWaitUntil = time() + self::WaitTimeout;
        $this->WaitForPVR();
    }
    ################## PRIVATE

    /**
     * Daten der Kachel (siehe KodiBase\Tile).
     *
     * @access protected
     * @return array Die Daten der Kachel.
     */
    protected function GetTileData(): array
    {
        $State = $this->HasActiveParent() ? $this->PVRState : self::StateOffline;
        $Channels = [];
        foreach ($this->Multi_Channels ?: [] as $Channel) {
            $Channel['img'] = $Channel['img'] == '' ? '' : $this->GetTileImageId($Channel['img']);
            $Channels[] = $Channel;
        }
        $Recordings = [];
        foreach ($this->Multi_Recordings ?: [] as $Recording) {
            $Recording['img'] = $Recording['img'] == '' ? '' : $this->GetTileImageId($Recording['img']);
            $Recordings[] = $Recording;
        }
        $Features = $this->PVRFeatures;
        return [
            'online'     => $State == self::StateReady,
            'state'      => $State,
            'channel'    => $this->CurrentChannel,
            'record'     => ($Features['record'] ?? true) && $this->IsTileVariableSwitchable(KodiVariables::Record),
            'scan'       => ($Features['scan'] ?? true) && $this->IsTileVariableSwitchable(KodiVariables::Scan),
            'scanning'   => $this->PVRProperties['scanning'] ?? false,
            'channels'   => $Channels,
            'recordings' => $Recordings
        ];
    }

    /**
     * Texte der Kachel (siehe KodiBase\Tile).
     *
     * @access protected
     * @return string[]
     */
    protected function GetTileTextKeys(): array
    {
        return [
            'TV', 'Radio', 'Recordings', 'Channels', 'No channels', 'No matches', 'Now playing', 'Up next', 'Reload channels',
            'Record', 'Stop recording', 'Recording is in progress', 'Start channel search', 'Channel search active',
            'Kodi unreachable', 'TV and radio are starting', 'PVR not ready', 'No active PVR addon'
        ];
    }

    /**
     * Senderlogos und Bilder der Aufnahmen, welche die Kachel anfordern darf.
     *
     * @access protected
     * @return string[]
     */
    protected function GetTileImagePaths(): array
    {
        return array_values(array_filter(array_merge(array_column($this->Multi_Channels ?: [], 'img'), array_column($this->Multi_Recordings ?: [], 'img'))));
    }

    /**
     * Dekodiert die empfangenen Events des Players (laufender Sender) und Antworten auf 'GetProperties'.
     *
     * @access protected
     * @param string $Method RPC-Funktion ohne Namespace
     * @param object $KodiPayload Der zu dekodierende Datensatz als Objekt.
     */
    protected function Decode(string $Method, mixed $KodiPayload): void
    {
        switch ($Method) {
            case 'GetProperties':
                $Properties = $this->PVRProperties;
                foreach ($KodiPayload as $param => $value) {
                    $Properties[$param] = (bool) $value;
                    $this->SetValueBoolean($param, $value);
                }
                $this->PVRProperties = $Properties;
                break;
            case 'OnPlay':
            case 'OnAVStart':
            case 'OnAVChange':
                $this->SetCurrentChannel($this->GetChannelId($KodiPayload));
                break;
            case 'OnStop':
                // Beim Umschalten kann das Ende des alten Senders nach dem Start des neuen eintreffen
                if (in_array($this->GetChannelId($KodiPayload), [0, $this->CurrentChannel], true)) {
                    $this->SetCurrentChannel(0);
                }
                break;
            default:
                $this->SendDebug('KODI_Event', $KodiPayload, 0);
                break;
        }
    }

    /**
     * Filter die aktuell versteckten Kanäle aus.
     *
     * @access protected
     * @param array $Channel Array mit allen Kanälen.
     * @return bool True für behalten, False für verwerfen.
     */
    protected function FilterChannels($Channel): bool
    {
        return !$Channel['hidden'];
    }

    /**
     * Fragt nach, ob TV/Radio in Kodi bereit ist, und liest dann die Listen ein.
     * Solange Kodi noch startet, ist die fehlgeschlagene Abfrage kein Fehler und wird still wiederholt.
     * Erst nach Ablauf der Wartezeit wird genau ein Fehler gemeldet.
     *
     * @access private
     */
    private function WaitForPVR(): void
    {
        if (($this->PVRState != self::StateWaiting) || !$this->HasActiveParent()) {
            $this->SetTimerInterval(KodiTimers::WaitForPVR, 0);
            return;
        }
        $Error = '';
        $this->PVRProperties = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$Error): bool
        {
            $Error = $errstr;
            return true;
        }, E_USER_NOTICE | E_USER_WARNING);
        try {
            $this->RequestProperties(['properties' => static::$Properties]);
        } finally {
            restore_error_handler();
        }
        // Während der Abfrage kann die Verbindung abgebrochen sein
        if ($this->PVRState != self::StateWaiting) {
            return;
        }
        if ($this->PVRProperties['available'] ?? false) {
            $this->SetTimerInterval(KodiTimers::WaitForPVR, 0);
            $this->RefreshAll();
            return;
        }
        if (time() < $this->PVRWaitUntil) {
            $this->SendDebug('WaitForPVR', $Error, 0);
            $this->SetTimerInterval(KodiTimers::WaitForPVR, self::WaitInterval * 1000);
            $this->PushTile();
            return;
        }
        $this->SetTimerInterval(KodiTimers::WaitForPVR, 0);
        $this->PVRState = self::StateFailed;
        $this->PushTile();
        trigger_error(trim(sprintf($this->Translate('TV and radio in Kodi were not ready after %d seconds.'), self::WaitTimeout) . ' ' . $Error), E_USER_NOTICE);
    }

    /**
     * Liest alle Sender mit laufender und folgender Sendung.
     *
     * @access private
     * @param string $ChannelTyp [enum 'tv', 'radio'] Kanaltyp welcher gelesen werden soll.
     * @return false|array Die Sender oder false bei Fehler.
     */
    private function LoadChannels(string $ChannelTyp): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetChannels(['channelgroupid' => 'all' . $ChannelTyp, 'properties' => array_merge(static::$ChannelItemListFull, ['channelnumber', 'isrecording'])]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $ret->limits->total > 0 ? $KodiData->ToArray($ret->channels) : [];
    }

    /**
     * Liest, ob ein PVR-Addon aufnehmen und Sender suchen kann. Ohne Antwort (ältere Kodi-Version) bietet die Kachel beides an.
     *
     * @access private
     */
    private function LoadFeatures(): void
    {
        $Clients = false;
        set_error_handler(static fn (): bool => true);
        try {
            $Clients = $this->GetClients();
        } finally {
            restore_error_handler();
        }
        $Features = ['record' => true, 'scan' => true];
        if ($Clients !== false) {
            $Features = ['record' => false, 'scan' => false];
            foreach ($Clients as $Client) {
                // Kodi nimmt einen laufenden Sender über einen Timer auf
                $Features['record'] = $Features['record'] || (($Client['supportsrecordings'] ?? false) && ($Client['supportstimers'] ?? false));
                $Features['scan'] = $Features['scan'] || ($Client['supportschannelscan'] ?? false);
            }
        }
        $this->PVRFeatures = $Features;
    }

    /**
     * Fragt den laufenden Sender ab. Danach melden ihn die Ereignisse des Players.
     *
     * @access private
     */
    private function LoadCurrentChannel(): void
    {
        $KodiData = new Kodi_RPC_Data('Player');
        $KodiData->GetActivePlayers();
        $Players = $this->SendDirect($KodiData);
        $ChannelId = 0;
        foreach (is_array($Players) ? $Players : [] as $Player) {
            $KodiData = new Kodi_RPC_Data('Player');
            $KodiData->GetItem(['playerid' => $Player->playerid]);
            $ret = $this->SendDirect($KodiData);
            $ChannelId = is_object($ret) ? $this->GetChannelId($ret) : 0;
            if ($ChannelId > 0) {
                break;
            }
        }
        $this->CurrentChannel = $ChannelId;
    }

    /**
     * Liefert die ID des Senders aus einem Ereignis des Players.
     *
     * @access private
     * @param mixed $Payload Daten mit dem Feld `item`.
     * @return int ID des Senders, 0 wenn kein Sender läuft.
     */
    private function GetChannelId(mixed $Payload): int
    {
        return (($Payload->item->type ?? '') == 'channel') ? (int) ($Payload->item->id ?? 0) : 0;
    }

    /**
     * Übernimmt den laufenden Sender und zeigt ihn in der Kachel an.
     *
     * @access private
     * @param int $ChannelId ID des Senders, 0 wenn keiner läuft.
     */
    private function SetCurrentChannel(int $ChannelId): void
    {
        if ($this->CurrentChannel !== $ChannelId) {
            $this->CurrentChannel = $ChannelId;
            $this->PushTileMessage(['type' => 'channel', 'id' => $ChannelId]);
        }
    }

    /**
     * Startet die Wiedergabe eines Senders oder einer Aufnahme.
     *
     * @access private
     * @param string $Key `channelid` oder `recordingid`.
     * @param int $Id Die ID des Senders oder der Aufnahme.
     * @return mixed Die Antwort von Kodi, null bei Fehler.
     */
    private function Open(string $Key, int $Id): mixed
    {
        $KodiData = new Kodi_RPC_Data('Player');
        $KodiData->Open(['item' => [$Key => $Id]]);
        return $this->Send($KodiData);
    }

    /**
     * Startet einen Eintrag aus der Kachel. Nur Einträge aus den Listen der Instanz sind erlaubt.
     *
     * @access private
     * @param mixed $Value JSON-Text [Art, ID], RequestAction nimmt nur einfache Werte an.
     */
    private function StartTileItem(mixed $Value): void
    {
        $Request = is_string($Value) ? json_decode($Value, true) : null;
        $Kind = $Request[0] ?? null;
        $Id = $Request[1] ?? null;
        $Items = match ($Kind) {
            'channel'   => $this->Multi_Channels ?: [],
            'recording' => $this->Multi_Recordings ?: [],
            default     => []
        };
        if (!in_array($Id, array_column($Items, 'id'), true)) {
            trigger_error($this->Translate('Invalid Value.'), E_USER_NOTICE);
            return;
        }
        $this->Open($Kind . 'id', $Id);
    }

    /**
     * Liest die Daten der Kachel kurz nach einer Bedienung neu ein, Kodi startet Aufnahme und Suche verzögert.
     *
     * @access private
     */
    private function RefreshTileDelayed(): void
    {
        $this->RegisterOnceTimer(KodiTimers::RefreshTile, 'usleep(2000000); IPS_RequestAction(' . $this->InstanceID . ', \'' . KodiActions::TileRefresh . '\', true);');
    }

    /**
     * Kürzt die Sender auf die Felder der Kachel. Versteckte Sender entfallen.
     *
     * @access private
     * @param array $Channels Sender von Kodi.
     * @param string $ChannelTyp [enum 'tv', 'radio'] Kanaltyp der Sender.
     * @return array Sender für die Kachel (img ist der Pfad in Kodi).
     */
    private function GetTileChannels(array $Channels, string $ChannelTyp): array
    {
        $Result = [];
        foreach ($Channels as $Channel) {
            if ($Channel['hidden'] ?? false) {
                continue;
            }
            $Result[] = [
                'id'   => (int) $Channel['channelid'],
                'type' => $ChannelTyp,
                'no'   => (int) ($Channel['channelnumber'] ?? 0),
                'name' => trim((string) ($Channel['label'] ?? $Channel['channel'] ?? '')),
                'img'  => (string) ($Channel['thumbnail'] ?? ''),
                'rec'  => (bool) ($Channel['isrecording'] ?? false),
                'now'  => $this->GetTileBroadcast($Channel['broadcastnow'] ?? null),
                'next' => $this->GetTileBroadcast($Channel['broadcastnext'] ?? null)
            ];
        }
        return $Result;
    }

    /**
     * Kürzt eine Sendung auf Titel, Beginn und Ende.
     *
     * @access private
     * @param mixed $Broadcast Sendung von Kodi, null ohne Programmdaten.
     * @return null|array Sendung für die Kachel oder null.
     */
    private function GetTileBroadcast(mixed $Broadcast): ?array
    {
        $Title = trim((string) ($Broadcast['title'] ?? ''));
        $Start = $this->GetTimestamp($Broadcast['starttime'] ?? '');
        $End = $this->GetTimestamp($Broadcast['endtime'] ?? '');
        if (($Title == '') || ($End <= $Start)) {
            return null;
        }
        $Episode = trim((string) ($Broadcast['episodename'] ?? ''));
        return ['t' => $Title . ($Episode == '' ? '' : ' - ' . $Episode), 's' => $Start, 'e' => $End];
    }

    /**
     * Kürzt die Aufnahmen auf die Felder der Kachel, neueste zuerst.
     *
     * @access private
     * @param array $Recordings Aufnahmen von Kodi.
     * @return array Aufnahmen für die Kachel (img ist der Pfad in Kodi).
     */
    private function GetTileRecordings(array $Recordings): array
    {
        $Result = [];
        foreach ($Recordings as $Recording) {
            $Result[] = [
                'id'      => (int) $Recording['recordingid'],
                'name'    => trim((string) ($Recording['title'] ?? '')) ?: (string) ($Recording['label'] ?? ''),
                'channel' => (string) ($Recording['channel'] ?? ''),
                'start'   => $this->GetTimestamp($Recording['starttime'] ?? ''),
                'length'  => (int) ($Recording['runtime'] ?? 0),
                'img'     => (string) ($Recording['art']['thumb'] ?? $Recording['icon'] ?? '')
            ];
        }
        usort($Result, static fn (array $a, array $b): int => $b['start'] <=> $a['start']);
        return $Result;
    }

    /**
     * Wandelt eine Zeitangabe von Kodi (UTC) in einen Zeitstempel.
     *
     * @access private
     * @param string $Time Zeit im Format `Y-m-d H:i:s`.
     * @return int Der Zeitstempel, 0 ohne gültige Angabe.
     */
    private function GetTimestamp(string $Time): int
    {
        $DateTime = DateTime::createFromFormat('Y-m-d H:i:s', $Time, new DateTimeZone('UTC'));
        return $DateTime === false ? 0 : $DateTime->getTimestamp();
    }

    /**
     * Kürzt eine Liste auf die eingestellte Anzahl der HTML-Tabelle (0 = alle).
     *
     * @access private
     * @param array $Items Die vollständige Liste.
     * @param string $Property Eigenschaft mit der Anzahl.
     * @return array Die gekürzte Liste.
     */
    private function LimitTableItems(array $Items, string $Property): array
    {
        $Max = $this->ReadPropertyInteger($Property);
        return $Max > 0 ? array_slice($Items, 0, $Max) : $Items;
    }

    /**
     * Prüft, ob in Kodi ein PVR-Client-Addon installiert ist.
     *
     * @access private
     * @return bool true, wenn ein PVR-Client-Addon installiert ist, sonst false.
     */
    private function PVRAvaiable(): bool
    {
        $KodiData = new Kodi_RPC_Data('Addons');
        $KodiData->GetAddons(['type'=>'kodi.pvrclient', 'properties' => ['enabled']]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }

        if ($ret->limits->total > 0) {
            foreach ($KodiData->ToArray($ret->addons) as $Addon) {
                if ((bool) $Addon['enabled']) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Erzeugt aus der Liste der TV-Kanäle eine HTML-Tabelle für eine ~HTMLBox-Variable.
     *
     * @access private
     * @param array $Channels Alle Kanäle aus Kodi, leer lässt die Tabelle unverändert.
     */
    private function RefreshTVChannellist(array $Channels): void
    {
        if ((count($Channels) == 0) || !$this->ReadPropertyBoolean(KodiProperties::ShowTVChannellist)) {
            return;
        }
        $Config = $this->GetTableConfig(self::TablePrefixTV);

        $Data = array_filter($this->LimitTableItems($Channels, KodiProperties::ShowMaxTVChannels), [$this, 'FilterChannels'], ARRAY_FILTER_USE_BOTH);

        $NewSecretTV = base64_encode(openssl_random_pseudo_bytes(12));
        $this->WebHookSecretTv = $NewSecretTV;

        $HTMLData = $this->GetTableHeader($Config);
        $pos = 0;
        if (count($Data) > 0) {
            foreach ($Data as $line) {
                $Line = [];
                foreach ($line as $key => $value) {
                    if (is_string($key)) {
                        $Line[ucfirst($key)] = $value;
                    } else {
                        $Line[$key] = $value;
                    } //$key is not a string
                }
                if (isset($Config['Columns']['Thumbnail'])) {
                    if (($Line['Thumbnail'] ?? '') != '') {
                        $CoverRAW = $this->GetThumbnail($Line['Thumbnail'], $this->ReadPropertyInteger(KodiProperties::TVThumbSize), 0);
                        if ($CoverRAW === false) {
                            $Line['Thumbnail'] = '';
                        } else {
                            $Line['Thumbnail'] = '<img src="data:image/png;base64,' . base64_encode($CoverRAW) . '" />';
                        }
                    }
                }
                if (isset($Config['Columns']['Now']) && array_key_exists('Broadcastnow', $Line)) {
                    if (array_key_exists('title', $Line['Broadcastnow'])) {
                        $Line['Now'] = $Line['Broadcastnow']['title'];
                        if (array_key_exists('episodename', $Line['Broadcastnow'])) {
                            if ($Line['Broadcastnow']['episodename'] != '') {
                                $Line['Now'] .= ' - ' . $Line['Broadcastnow']['episodename'];
                            }
                        }
                        if (array_key_exists('progresspercentage', $Line['Broadcastnow'])) {
                            $Line['Now'] .= ' (' . (int) $Line['Broadcastnow']['progresspercentage'] . '%)';
                        }
                    }
                } else {
                    $Line['Now'] = 'No Info';
                }
                if (isset($Config['Columns']['Next']) && array_key_exists('Broadcastnext', $Line)) {
                    if (array_key_exists('title', $Line['Broadcastnext'])) {
                        $Line['Next'] = $Line['Broadcastnext']['title'];
                        if (array_key_exists('episodename', $Line['Broadcastnext'])) {
                            if ($Line['Broadcastnext']['episodename'] != '') {
                                $Line['Next'] .= ' - ' . $Line['Broadcastnext']['episodename'];
                            }
                        }
                        if (array_key_exists('starttime', $Line['Broadcastnext'])) {
                            $starttime = DateTime::createFromFormat('Y-m-d H:i:s', $Line['Broadcastnext']['starttime'], new DateTimeZone('UTC'));
                            $starttime->setTimezone(new DateTimeZone(date_default_timezone_get()));
                            $Line['Next'] .= ' (' . $starttime->format('H:i') . ')';
                        }
                    }
                } else {
                    $Line['Next'] = 'No Info';
                }
                $LineSecret = rawurlencode(base64_encode(sha1($NewSecretTV . '0' . $Line['Channelid'], true)));
                $HTMLData .= $this->GetTableRow($Config, $pos % 2 ? \KodiBase\TableRow::Odd : \KodiBase\TableRow::Even, $Line, 'onclick="xhrGet' . $this->InstanceID . '({ url: \'hook/' . KodiHooks::TVChannellist . $this->InstanceID . '?TYP=tv&ID=' . $Line['Channelid'] . '&Secret=' . $LineSecret . '\' })"');
                $pos++;
                //                if ($pos == $max)
                //                    break;
            }
        }
        $HTMLData .= $this->GetTableFooter();
        $this->SetValueString(KodiVariables::TVChannelList, $HTMLData);
    }

    /**
     * Erzeugt aus der Liste der Radio Kanäle eine HTML-Tabelle für eine ~HTMLBox-Variable.
     *
     * @access private
     * @param array $Channels Alle Kanäle aus Kodi, leer lässt die Tabelle unverändert.
     */
    private function RefreshRadioChannellist(array $Channels): void
    {
        if ((count($Channels) == 0) || !$this->ReadPropertyBoolean(KodiProperties::ShowRadioChannellist)) {
            return;
        }
        $Config = $this->GetTableConfig(self::TablePrefixRadio);

        $Data = array_filter($this->LimitTableItems($Channels, KodiProperties::ShowMaxRadioChannels), [$this, 'FilterChannels'], ARRAY_FILTER_USE_BOTH);

        $NewSecretRadio = base64_encode(openssl_random_pseudo_bytes(12));
        $this->WebHookSecretRadio = $NewSecretRadio;

        $HTMLData = $this->GetTableHeader($Config);
        $pos = 0;

        if (count($Data) > 0) {
            foreach ($Data as $line) {
                $Line = [];
                foreach ($line as $key => $value) {
                    if (is_string($key)) {
                        $Line[ucfirst($key)] = $value;
                    } else {
                        $Line[$key] = $value;
                    } //$key is not a string
                }
                if (isset($Config['Columns']['Thumbnail'])) {
                    if (($Line['Thumbnail'] ?? '') != '') {
                        $CoverRAW = $this->GetThumbnail($Line['Thumbnail'], $this->ReadPropertyInteger(KodiProperties::RadioThumbSize), 0);
                        if ($CoverRAW === false) {
                            $Line['Thumbnail'] = '';
                        } else {
                            $Line['Thumbnail'] = '<img src="data:image/png;base64,' . base64_encode($CoverRAW) . '" />';
                        }
                    }
                }
                if (isset($Config['Columns']['Now']) && array_key_exists('Broadcastnow', $Line)) {
                    if (array_key_exists('title', $Line['Broadcastnow'])) {
                        $Line['Now'] = $Line['Broadcastnow']['title'];
                        if (array_key_exists('episodename', $Line['Broadcastnow'])) {
                            if ($Line['Broadcastnow']['episodename'] != '') {
                                $Line['Now'] .= ' - ' . $Line['Broadcastnow']['episodename'];
                            }
                        }
                        if (array_key_exists('progresspercentage', $Line['Broadcastnow'])) {
                            $Line['Now'] .= ' (' . (int) $Line['Broadcastnow']['progresspercentage'] . '%)';
                        }
                    }
                } else {
                    $Line['Now'] = 'No Info';
                }
                if (isset($Config['Columns']['Next']) && array_key_exists('Broadcastnext', $Line)) {
                    if (array_key_exists('title', $Line['Broadcastnext'])) {
                        $Line['Next'] = $Line['Broadcastnext']['title'];
                        if (array_key_exists('episodename', $Line['Broadcastnext'])) {
                            if ($Line['Broadcastnext']['episodename'] != '') {
                                $Line['Next'] .= ' - ' . $Line['Broadcastnext']['episodename'];
                            }
                        }
                        if (array_key_exists('starttime', $Line['Broadcastnext'])) {
                            $starttime = DateTime::createFromFormat('Y-m-d H:i:s', $Line['Broadcastnext']['starttime'], new DateTimeZone('UTC'));
                            $starttime->setTimezone(new DateTimeZone(date_default_timezone_get()));
                            $Line['Next'] .= ' (' . $starttime->format('H:i') . ')';
                        }
                    }
                } else {
                    $Line['Next'] = 'No Info';
                }
                $LineSecret = rawurlencode(base64_encode(sha1($NewSecretRadio . '0' . $Line['Channelid'], true)));
                $HTMLData .= $this->GetTableRow($Config, $pos % 2 ? \KodiBase\TableRow::Odd : \KodiBase\TableRow::Even, $Line, 'onclick="xhrGet' . $this->InstanceID . '({ url: \'hook/' . KodiHooks::RadioChannellist . $this->InstanceID . '?TYP=radio&ID=' . $Line['Channelid'] . '&Secret=' . $LineSecret . '\' })"');
                $pos++;
                //                if ($pos == $max)
                //                    break;
            }
        }
        $HTMLData .= $this->GetTableFooter();
        $this->SetValueString(KodiVariables::RadioChannelList, $HTMLData);
    }

    /**
     * Erzeugt aus der Liste der Aufzeichnungen eine HTML-Tabelle für eine ~HTMLBox-Variable.
     *
     * @access private
     * @param array $Recordings Alle Aufnahmen aus Kodi, leer lässt die Tabelle unverändert.
     */
    private function RefreshRecordinglist(array $Recordings): void
    {
        if ((count($Recordings) == 0) || !$this->ReadPropertyBoolean(KodiProperties::ShowRecordinglist)) {
            return;
        }
        $Config = $this->GetTableConfig(self::TablePrefixRecording);

        $Data = $this->LimitTableItems($Recordings, KodiProperties::ShowMaxRecording);

        $NewSecretRecording = base64_encode(openssl_random_pseudo_bytes(12));
        $this->WebHookSecretRecording = $NewSecretRecording;

        $HTMLData = $this->GetTableHeader($Config);
        $pos = 0;

        if (count($Data) > 0) {
            foreach ($Data as $line) {
                $Line = [];
                foreach ($line as $key => $value) {
                    if (is_string($key)) {
                        $Line[ucfirst($key)] = $value;
                    } else {
                        $Line[$key] = $value;
                    } //$key is not a string
                }
                if (isset($Config['Columns']['Thumbnail'])) {
                    if (array_key_exists('thumb', $Line['Art'])) {
                        if ($Line['Art']['thumb'] != '') {
                            $CoverRAW = $this->GetThumbnail($Line['Art']['thumb'], $this->ReadPropertyInteger(KodiProperties::RecordingThumbSize), 0);
                            if ($CoverRAW === false) {
                                $Line['Thumbnail'] = '';
                            } else {
                                $Line['Thumbnail'] = '<img src="data:image/png;base64,' . base64_encode($CoverRAW) . '" />';
                            }
                        }
                    }
                }
                $Start = $this->GetTimestamp((string) ($Line['Starttime'] ?? ''));
                if ($Start > 0) {
                    // Kodi liefert UTC, angezeigt wird die Ortszeit
                    $Line['Starttime'] = date('Y-m-d H:i:s', $Start);
                }
                $Line['Runtime'] = $this->ConvertTime($Line['Runtime']);
                $LineSecret = rawurlencode(base64_encode(sha1($NewSecretRecording . '0' . $Line['Recordingid'], true)));
                $HTMLData .= $this->GetTableRow($Config, $pos % 2 ? \KodiBase\TableRow::Odd : \KodiBase\TableRow::Even, $Line, 'onclick="xhrGet' . $this->InstanceID . '({ url: \'hook/' . KodiHooks::Recordinglist . $this->InstanceID . '?TYP=recording&ID=' . $Line['Recordingid'] . '&Secret=' . $LineSecret . '\' })"');
                $pos++;
                //                if ($pos == $max)
                //                    break;
            }
        }
        $HTMLData .= $this->GetTableFooter();
        $this->SetValueString(KodiVariables::RecordingList, $HTMLData);
    }

    /**
     * Liefert die Standardkonfiguration einer der drei Tabellen.
     *
     * @access private
     * @param string $Prefix Präfix der Tabelle (TablePrefixTV, TablePrefixRadio oder TablePrefixRecording).
     * @return array Konfiguration (Table, Columns, Rows, Buttons).
     */
    private function GetDefaultPVRTable(string $Prefix): array
    {
        if ($Prefix == self::TablePrefixRecording) {
            return $this->GetDefaultTableConfig(self::RecordingTableColumns);
        }
        return $this->GetDefaultTableConfig(self::ChannelTableColumns);
    }
}
