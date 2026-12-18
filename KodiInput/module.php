<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/KodiClass.php';  // diverse Klassen

/**
 * KodiInput Klasse für den Namespace Input der KODI-API.
 * Erweitert KodiBase.
 *
 * @project       KodiInput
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
 * @property array $ExecuteAction Alle Aktionen der RPC-Methode ExecuteAction
 * @property array $InputRequest Eingabe, welche Kodi gerade erwartet (title, type, value), sonst leer
 * @property bool $HasPVR Kodi hat TV- oder Radiosender
 */
class KodiInput extends KodiBase
{
    use \KodiBase\Tile;

    /** Tasten der Kachel, die eine Aktion aus Input.ExecuteAction auslösen. */
    private const TileActions = [
        'volumeup', 'volumedown', 'mute', 'channelup', 'channeldown',
        'skipprevious', 'stepback', 'playpause', 'stop', 'stepforward', 'skipnext'
    ];

    /** Schnellwahl der Kachel: Fenster und Parameter. */
    private const TileWindows = [
        'movies'    => ['videos', 'movietitles'],
        'tvshows'   => ['videos', 'tvshowtitles'],
        'music'     => ['music', 'musicdb://'],
        'favorites' => ['favouritesbrowser', ''],
        // Ausschaltmenü von Kodi mit Verlassen, Herunterfahren, Standby, Ausschalttimer usw.
        'power'     => ['shutdownmenu', '']
    ];

    /** Modul 'Kodi System', über dessen Instanz die Kachel einschaltet. */
    private const SystemModuleID = '{03E18A60-02FD-45E8-8A2C-1F8E247C92D0}';

    protected static $Namespace = 'Input';
    protected static $Properties = [];
    /** Aktionen der RPC-Methode Input.ExecuteAction (Kodi 21, aus xbmc/input/actions/ActionTranslator.cpp). */
    protected static $ExecuteAction = [
        'analogfastforward',
        'analogmove',
        'analogmovexleft',
        'analogmovexright',
        'analogmoveydown',
        'analogmoveyup',
        'analogrewind',
        'analogseekback',
        'analogseekforward',
        'aspectratio',
        'audiodelay',
        'audiodelayminus',
        'audiodelayplus',
        'audionextlanguage',
        'audiotoggledigital',
        'back',
        'backspace',
        'bigstepback',
        'bigstepforward',
        'blue',
        'browsesubtitle',
        'channeldown',
        'channelnumberseparator',
        'channelup',
        'chapterorbigstepback',
        'chapterorbigstepforward',
        'close',
        'codecinfo',
        'contextmenu',
        'copy',
        'createbookmark',
        'createepisodebookmark',
        'cursorleft',
        'cursorright',
        'cyclesubtitle',
        'cycletonemapmethod',
        'decreasepar',
        'decreaserating',
        'decreasevisrating',
        'delete',
        'doubleclick',
        'down',
        'enter',
        'error',
        'fastforward',
        'filter',
        'filterclear',
        'filtersms2',
        'filtersms3',
        'filtersms4',
        'filtersms5',
        'filtersms6',
        'filtersms7',
        'filtersms8',
        'filtersms9',
        'firstpage',
        'fullscreen',
        'green',
        'guiprofile',
        'hdrtoggle',
        'highlight',
        'increasepar',
        'increaserating',
        'increasevisrating',
        'info',
        'jumpsms2',
        'jumpsms3',
        'jumpsms4',
        'jumpsms5',
        'jumpsms6',
        'jumpsms7',
        'jumpsms8',
        'jumpsms9',
        'lastpage',
        'left',
        'leftclick',
        'lockpreset',
        'longclick',
        'longpress',
        'menu',
        'middleclick',
        'mousedrag',
        'mousedragend',
        'mousemove',
        'move',
        'moveitemdown',
        'moveitemup',
        'mute',
        'nextcalibration',
        'nextchannelgroup',
        'nextletter',
        'nextpicture',
        'nextpreset',
        'nextresolution',
        'nextscene',
        'nextstereomode',
        'nextsubtitle',
        'noop',
        'number0',
        'number1',
        'number2',
        'number3',
        'number4',
        'number5',
        'number6',
        'number7',
        'number8',
        'number9',
        'osd',
        'pagedown',
        'pageup',
        'pangesture',
        'parentdir',
        'parentfolder',
        'pause',
        'play',
        'playerdebug',
        'playerdebugvideo',
        'playerprocessinfo',
        'playerprogramselect',
        'playerresolutionselect',
        'playlist',
        'playnext',
        'playpause',
        'playpvr',
        'playpvrradio',
        'playpvrtv',
        'previouschannelgroup',
        'previousmenu',
        'previouspicture',
        'previouspreset',
        'previousscene',
        'previousstereomode',
        'prevletter',
        'queue',
        'randompreset',
        'record',
        'red',
        'reloadkeymaps',
        'rename',
        'resetcalibration',
        'rewind',
        'right',
        'rightclick',
        'rotate',
        'rotateccw',
        'rotategesture',
        'scanitem',
        'screenshot',
        'scrolldown',
        'scrollup',
        'select',
        'setrating',
        'settingslevelchange',
        'settingsreset',
        'shift',
        'showpreset',
        'showsubtitles',
        'showtime',
        'showtimerrule',
        'showvideomenu',
        'skipnext',
        'skipprevious',
        'smallstepback',
        'stepback',
        'stepforward',
        'stereomode',
        'stereomodetomono',
        'stop',
        'subtitlealign',
        'subtitledelay',
        'subtitledelayminus',
        'subtitledelayplus',
        'subtitleshiftdown',
        'subtitleshiftup',
        'swipedown',
        'swipeleft',
        'swiperight',
        'swipeup',
        'switchplayer',
        'symbols',
        'tap',
        'tempodown',
        'tempoup',
        'togglecommskip',
        'togglefont',
        'togglefullscreen',
        'togglestereomode',
        'togglewatched',
        'up',
        'verticalshiftdown',
        'verticalshiftup',
        'videonextstream',
        'voicerecognizer',
        'volampdown',
        'volampup',
        'volumeamplification',
        'volumedown',
        'volumeup',
        'wheeldown',
        'wheelup',
        'yellow',
        'zoomgesture',
        'zoomin',
        'zoomlevel1',
        'zoomlevel2',
        'zoomlevel3',
        'zoomlevel4',
        'zoomlevel5',
        'zoomlevel6',
        'zoomlevel7',
        'zoomlevel8',
        'zoomlevel9',
        'zoomnormal',
        'zoomout'
    ];

    /**
     * Interne Funktion des SDK.
     *
     * @access public
     */
    public function Create(): void
    {
        parent::Create();
        $this->InputRequest = [];
        $this->HasPVR = false;
        $this->RegisterPropertyBoolean(KodiProperties::ShowSVGRemote, false);
        $this->RegisterPropertyInteger(KodiProperties::RemoteId, 1);
        $this->RegisterPropertyBoolean(KodiProperties::ShowNavigationButtons, true);
        $this->RegisterPropertyBoolean(KodiProperties::ShowControlButtons, true);
        $this->RegisterPropertyBoolean(KodiProperties::ShowInputRequested, true);
        $this->RegisterPropertyBoolean(KodiProperties::ShowTextInput, true);
        $this->RegisterPropertyInteger(KodiProperties::SystemInstanceID, 1);
    }

    /**
     * Interne Funktion des SDK.
     * Erhält die HTML-Box bestehender Instanzen.
     *
     * @access public
     * @param string $JSONData Die Konfiguration der Instanz als JSON-String.
     * @return string Die übernommene Konfiguration als JSON-String.
     */
    public function Migrate(string $JSONData): string
    {
        $Data = json_decode($JSONData);
        return $this->KeepHTMLBoxes($Data->configuration, KodiProperties::ShowSVGRemote) ? json_encode($Data) : '';
    }

    /**
     * Interne Funktion des SDK.
     *
     * @access public
     */
    public function ApplyChanges(): void
    {
        $this->UnregisterScript('WebHookRemote');

        if ($this->ReadPropertyBoolean(KodiProperties::ShowSVGRemote)) {
            $this->RegisterHook(KodiHooks::Remote . $this->InstanceID);
            $this->RegisterVariableString(KodiVariables::Remote, $this->Translate('Remote'), KodiPresentations::HTML(), 1);
            include 'generateRemote' . ($this->ReadPropertyInteger(KodiProperties::RemoteId)) . '.php';
            $this->SetValue(KodiVariables::Remote, $remote);
        } else {
            $this->UnregisterVariable(KodiVariables::Remote);
            $this->UnregisterHook(KodiHooks::Remote . $this->InstanceID);
        }

        if ($this->ReadPropertyBoolean(KodiProperties::ShowNavigationButtons)) {
            $this->RegisterVariableInteger(KodiVariables::NavRemote, $this->Translate('Navigation'), KodiPresentations::Selection([
                [1, '<', '', -1],
                [2, '>', '', -1],
                [3, '^', '', -1],
                [4, 'v', '', -1],
                [5, 'OK', '', -1],
                [6, $this->Translate('Back'), '', -1],
                [7, 'Home', '', -1]
            ]), 2);
            $this->EnableAction(KodiVariables::NavRemote);
        } else {
            $this->UnregisterVariable(KodiVariables::NavRemote);
        }

        if ($this->ReadPropertyBoolean(KodiProperties::ShowControlButtons)) {
            $this->RegisterVariableInteger(KodiVariables::CtrlRemote, $this->Translate('Control'), KodiPresentations::Selection([
                [1, '<<', '', -1],
                [2, $this->Translate('Menu'), '', -1],
                [3, 'Play', '', -1],
                [4, 'Pause', '', -1],
                [5, 'Stop', '', -1],
                [6, '>>', '', -1]
            ]), 3);
            $this->EnableAction(KodiVariables::CtrlRemote);
        } else {
            $this->UnregisterVariable(KodiVariables::CtrlRemote);
        }

        if ($this->ReadPropertyBoolean(KodiProperties::ShowInputRequested)) {
            $this->RegisterVariableBoolean(KodiVariables::InputRequested, $this->Translate('Input expected'), KodiPresentations::State($this->Translate('Off'), $this->Translate('On'), 'keyboard'), 4);
            if (IPS_GetKernelRunlevel() == KR_INIT) {
                $this->SetValueBoolean(KodiVariables::InputRequested, false);
            }
        } else {
            $this->UnregisterVariable(KodiVariables::InputRequested);
        }

        if ($this->ReadPropertyBoolean(KodiProperties::ShowTextInput)) {
            $this->RegisterVariableString(KodiVariables::InputText, $this->Translate('Send input'), KodiPresentations::Input(), 5);
            $this->EnableAction(KodiVariables::InputText);
        } else {
            $this->UnregisterVariable(KodiVariables::InputText);
        }

        $this->RegisterTile();
        // bis Version 3.12 genutzt
        $this->UnregisterProfile(KodiProfiles::Navigation);
        $this->UnregisterProfile(KodiProfiles::Control);
        parent::ApplyChanges();
        // Vorhandene Referenzen hat parent::ApplyChanges entfernt
        if ($this->GetSystemInstance() > 0) {
            $this->RegisterReference($this->GetSystemInstance());
        }
        $this->PushTile();
    }

    /**
     * Liefert das Konfigurationsformular und blendet die SVG-Fernbedienung abhängig von der Eigenschaft ein oder aus.
     *
     * @access public
     * @return string Das Konfigurationsformular als JSON-String.
     */
    public function GetConfigurationForm(): string
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        $Form['elements'][5]['items'][1]['visible'] = $this->ReadPropertyBoolean(KodiProperties::ShowSVGRemote);
        $this->SendDebug('FORM', json_encode($Form), 0);
        $this->SendDebug('FORM', json_last_error_msg(), 0);
        return json_encode($Form);
    }

    ################## PUBLIC
    /**
     * IPS-Instanz-Funktion 'KODIINPUT_Up'. Tastendruck 'Hoch' ausführen.
     *
     * @access public
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function Up(): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->Up();
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $ret === 'OK';
    }

    /**
     * IPS-Instanz-Funktion 'KODIINPUT_Down'. Tastendruck 'Runter' ausführen.
     *
     * @access public
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function Down(): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->Down();
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $ret === 'OK';
    }

    /**
     * IPS-Instanz-Funktion 'KODIINPUT_Left'. Tastendruck 'Links' ausführen.
     *
     * @access public
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function Left(): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->Left();
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $ret === 'OK';
    }

    /**
     * IPS-Instanz-Funktion 'KODIINPUT_Right'. Tastendruck 'Rechts' ausführen.
     *
     * @access public
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function Right(): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->Right();
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $ret === 'OK';
    }

    /**
     * IPS-Instanz-Funktion 'KODIINPUT_Back'. Tastendruck 'Zurück' ausführen.
     *
     * @access public
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function Back(): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->Back();
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $ret === 'OK';
    }

    /**
     * IPS-Instanz-Funktion 'KODIINPUT_ContextMenu'. Tastendruck 'ContextMenu' ausführen.
     *
     * @access public
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function ContextMenu(): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->ContextMenu();
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $ret === 'OK';
    }

    /**
     * IPS-Instanz-Funktion 'KODIINPUT_Home'. Tastendruck 'Home' ausführen.
     *
     * @access public
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function Home(): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->Home();
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $ret === 'OK';
    }

    /**
     * IPS-Instanz-Funktion 'KODIINPUT_Info'. Tastendruck 'Info' ausführen.
     *
     * @access public
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function Info(): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->Info();
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $ret === 'OK';
    }

    /**
     * IPS-Instanz-Funktion 'KODIINPUT_Select'. Tastendruck 'Select' ausführen.
     *
     * @access public
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function Select(): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->Select();
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $ret === 'OK';
    }

    /**
     * IPS-Instanz-Funktion 'KODIINPUT_ShowOSD'. Tastendruck 'ShowOSD' ausführen.
     *
     * @access public
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function ShowOSD(): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->ShowOSD();
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $ret === 'OK';
    }

    /**
     * IPS-Instanz-Funktion 'KODIINPUT_ShowCodec'. Tastendruck 'ShowCodec' ausführen.
     *
     * @access public
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function ShowCodec(): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->ShowCodec();
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $ret === 'OK';
    }

    /**
     * IPS-Instanz-Funktion 'KODIINPUT_ShowPlayerProcessInfo'. Zeigt die Informationen zur Wiedergabe (Decoder, Bildformat usw.) an.
     *
     * @access public
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function ShowPlayerProcessInfo(): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->ShowPlayerProcessInfo();
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $ret === 'OK';
    }

    /**
     * IPS-Instanz-Funktion 'KODIINPUT_ExecuteAction'. Als Parameter übergebenen Tastendruck ausführen.
     *
     * @access public
     * @param string $Action Auszuführende Aktion.
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function ExecuteAction(string $Action): bool
    {
        if (!in_array($Action, self::$ExecuteAction)) {
            echo $this->Translate('Unknown action.') . PHP_EOL;
            return false;
        }
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->ExecuteAction(['action' => $Action]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $ret === 'OK';
    }

    /**
     * IPS-Instanz-Funktion 'KODIINPUT_ButtonEvent'. Simuliert einen Tastendruck einer Tastatur oder Fernbedienung.
     * Ausgeführt wird die Funktion, welche in der Tastenbelegung (Keymap) von Kodi für die Taste hinterlegt ist.
     *
     * @access public
     * @param string $Button Name der Taste aus der Keymap von Kodi (z.B. 'up', 'enter', 'escape', 'f1').
     * @param string $Keymap Tastenbelegung: 'KB' (Tastatur), 'XG' (Xbox-Gamepad), 'R1' oder 'R2' (Fernbedienungen).
     * @param int $HoldTime Dauer des Tastendrucks in Millisekunden (0 = kurzer Druck).
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function ButtonEvent(string $Button, string $Keymap, int $HoldTime): bool
    {
        if (!in_array($Keymap, ['KB', 'XG', 'R1', 'R2'])) {
            echo $this->Translate('Keymap must be "KB", "XG", "R1" or "R2".') . PHP_EOL;
            return false;
        }
        if ($HoldTime < 0) {
            echo $this->Translate('Hold time must not be negative.') . PHP_EOL;
            return false;
        }
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->ButtonEvent(['button' => $Button, 'keymap' => $Keymap, 'holdtime' => $HoldTime]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $ret === 'OK';
    }

    /**
     * IPS-Instanz-Funktion 'KODIINPUT_SendText'. Als Parameter übergebenen Text senden.
     *
     * @access public
     * @param string $Text Der zu sendende Text.
     * @param bool $Done True wenn die Eingabe beendet werden soll, sonst false.
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function SendText(string $Text, bool $Done): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->SendText(['text' => $Text, 'done' => $Done]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $ret === 'OK';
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
        // Meldungen der Tastenfunktionen sammeln, damit ein Fehler nur einmal gemeldet wird
        ob_start();
        try {
            $ret = $this->HandleAction($Ident, $Value);
        } finally {
            $Message = (string) ob_get_clean();
            echo $Message;
        }
        if (($ret === false) && ($Message === '')) {
            echo $this->Translate('Error on execute action.') . PHP_EOL;
        }
    }

    /**
     * Führt die Aktion einer Statusvariable bzw. der Kachel aus.
     *
     * @access protected
     * @param string $Ident Der Ident der Statusvariable.
     * @param bool|float|int|string $Value Der angeforderte neue Wert.
     * @return bool|null Ergebnis der Tastenfunktion, null wenn die Aktion kein Ergebnis hat oder schon gemeldet wurde.
     */
    protected function HandleAction(string $Ident, mixed $Value): ?bool
    {
        switch ($Ident) {
            case 'navremote':
                switch ($Value) {
                    case 1:
                        $ret = $this->Left();
                        break;
                    case 2:
                        $ret = $this->Right();
                        break;
                    case 3:
                        $ret = $this->Up();
                        break;
                    case 4:
                        $ret = $this->Down();
                        break;
                    case 5:
                        $ret = $this->Select();
                        break;
                    case 6:
                        $ret = $this->Back();
                        break;
                    case 7:
                        $ret = $this->Home();
                        break;
                    default:
                        echo $this->Translate('Invalid Value.') . PHP_EOL;
                        return null;
                }
                break;
            case 'ctrlremote':
                switch ($Value) {
                    case 1:
                        $ret = $this->ExecuteAction('rewind');
                        break;
                    case 2:
                        $ret = $this->ShowOSD();
                        break;
                    case 3:
                        $ret = $this->ExecuteAction('play');
                        break;
                    case 4:
                        $ret = $this->ExecuteAction('pause');
                        break;
                    case 5:
                        $ret = $this->ExecuteAction('stop');
                        break;
                    case 6:
                        $ret = $this->ExecuteAction('fastforward');
                        break;
                    default:
                        echo $this->Translate('Invalid Value.') . PHP_EOL;
                        return null;
                }
                break;
            case 'inputtext':
                $ret = $this->SendText((string) $Value, true);
                break;
            case KodiProperties::ShowSVGRemote:
                $this->UpdateFormField(KodiProperties::RemoteId, 'visible', (bool) $Value);
                return null;
            case KodiActions::TileReload:
                $this->PushTile();
                return null;
            case KodiActions::TileKey:
                try {
                    $this->PressTileKey($Value);
                } finally {
                    // Bestätigung, erst danach sendet die Kachel beim Halten die nächste Wiederholung
                    $this->PushTileMessage(['type' => 'key']);
                }
                return null;
            case KodiActions::TileText:
                if (!is_string($Value)) {
                    echo $this->Translate('Invalid Value.') . PHP_EOL;
                    return null;
                }
                $this->SendText($Value, true);
                return null;
            case KodiActions::TilePower:
                $this->SwitchPowerOn();
                return null;
            default:
                echo $this->Translate('Invalid Ident.') . PHP_EOL;
                return null;
        }
        return $ret;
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
            $this->HasPVR = $this->RequestHasPVR();
        } else {
            // Ohne Verbindung meldet Kodi das Ende der Eingabe nicht mehr
            $this->InputRequest = [];
            $this->SetValueBoolean(KodiVariables::InputRequested, false);
        }
        $this->PushTile();
    }

    /**
     * Liefert die Daten für die Kachel (Aufbau siehe tile.js des Moduls).
     *
     * @access protected
     * @return array Die Daten der Kachel.
     */
    protected function GetTileData(): array
    {
        return [
            'online' => $this->HasActiveParent(),
            'pvr'    => (bool) $this->HasPVR,
            'power'  => $this->GetSystemInstance() > 0,
            'input'  => $this->InputRequest ?: null
        ];
    }

    /**
     * Englische Texte der Kachel.
     *
     * @access protected
     * @return string[]
     */
    protected function GetTileTextKeys(): array
    {
        return [
            'Up', 'Down', 'Left', 'Right', 'OK', 'Back', 'Home', 'Context menu', 'Info', 'Playback menu', 'Louder', 'Quieter', 'Mute',
            'Previous channel', 'Next channel', 'Previous title', 'Next title', 'Step back', 'Step forward', 'Play/Pause', 'Stop',
            'Movies', 'TV shows', 'Music', 'Favorites', 'Switch on', 'Shutdown menu', 'Enter text', 'Send', 'Kodi unreachable'
        ];
    }

    ################## PRIVATE
    /**
     * Verarbeitet Daten aus dem Webhook.
     *
     * @access protected
     * @global array $_GET
     */
    protected function ProcessHookdata(): void
    {
        if (isset($_GET['button'])) {
            if ($_GET['button'] === 'eject') {
                // Keine Aktion von Input.ExecuteAction, das Laufwerk öffnet der Namespace System
                $Result = $this->SendDirect(new Kodi_RPC_Data('System', 'EjectOpticalDrive')) === 'OK';
            } else {
                $Result = $this->ExecuteAction($_GET['button']);
            }
            if ($Result === true) {
                echo 'OK';
            }
        } else {
            $this->SendDebug('illegal HOOK', $_GET, 0);
            echo $this->Translate('Bad Request');
        }
    }

    /**
     * Dekodiert die empfangenen Events und Antworten auf 'GetProperties'.
     *
     * @access protected
     * @param string $Method RPC-Funktion ohne Namespace
     * @param object $KodiPayload Der zu dekodierende Datensatz als Objekt.
     */
    protected function Decode(string $Method, mixed $KodiPayload): void
    {
        switch ($Method) {
            case 'OnInputRequested':
                $Type = (string) ($KodiPayload->type ?? 'keyboard');
                $this->InputRequest = [
                    'title' => (string) ($KodiPayload->title ?? ''),
                    'type'  => $Type,
                    // Vorhandene Passwörter nicht an die Kachel geben
                    'value' => in_array($Type, ['password', 'numericpassword'], true) ? '' : (string) ($KodiPayload->value ?? '')
                ];
                $this->SetValueBoolean(KodiVariables::InputRequested, true);
                $this->PushTile();
                break;
            case 'OnInputFinished':
                $this->InputRequest = [];
                $this->SetValueBoolean(KodiVariables::InputRequested, false);
                $this->PushTile();
                break;
        }
    }

    /**
     * Liefert die ausgewählte Instanz 'Kodi System' zum Einschalten.
     *
     * @access private
     * @return int Die ID der Instanz, 0 ohne gültige Auswahl.
     */
    private function GetSystemInstance(): int
    {
        $InstanceId = $this->ReadPropertyInteger(KodiProperties::SystemInstanceID);
        if (!IPS_InstanceExists($InstanceId) || (IPS_GetInstance($InstanceId)['ModuleInfo']['ModuleID'] != self::SystemModuleID)) {
            return 0;
        }
        return $InstanceId;
    }

    /**
     * Schaltet über die ausgewählte Instanz 'Kodi System' ein. Wie eingeschaltet wird, legt deren Konfiguration fest.
     *
     * @access private
     */
    private function SwitchPowerOn(): void
    {
        $InstanceId = $this->GetSystemInstance();
        if ($InstanceId == 0) {
            echo $this->Translate('No Kodi System instance selected.') . PHP_EOL;
            return;
        }
        KODISYS_Power($InstanceId, true);
    }

    /**
     * Fragt, ob Kodi TV- oder Radiosender hat. Optionale Abfrage, Fehler stehen nur im Debug.
     *
     * @access private
     * @return bool true, wenn es Sender gibt.
     */
    private function RequestHasPVR(): bool
    {
        $ret = null;
        ob_start();
        try {
            $ret = $this->SendDirect(new Kodi_RPC_Data('XBMC', 'GetInfoBooleans', ['booleans' => ['Pvr.HasTVChannels', 'Pvr.HasRadioChannels']]));
        } finally {
            ob_end_clean();
        }
        return is_object($ret) && in_array(true, get_object_vars($ret), true);
    }

    /**
     * Führt eine Taste der Kachel aus.
     *
     * @access private
     * @param mixed $Key Name der Taste.
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    private function PressTileKey(mixed $Key): bool
    {
        if (is_string($Key)) {
            if (in_array($Key, self::TileActions, true)) {
                return $this->ExecuteAction($Key);
            }
            if (isset(self::TileWindows[$Key])) {
                [$Window, $Parameter] = self::TileWindows[$Key];
                $Params = ['window' => $Window];
                if ($Parameter != '') {
                    $Params['parameters'] = [$Parameter];
                }
                return $this->SendDirect(new Kodi_RPC_Data('GUI', 'ActivateWindow', $Params)) === 'OK';
            }
            switch ($Key) {
                case 'up':
                    return $this->Up();
                case 'down':
                    return $this->Down();
                case 'left':
                    return $this->Left();
                case 'right':
                    return $this->Right();
                case 'select':
                    return $this->Select();
                case 'back':
                    return $this->Back();
                case 'home':
                    return $this->Home();
                case 'contextmenu':
                    return $this->ContextMenu();
                case 'info':
                    return $this->Info();
                case 'osd':
                    return $this->ShowOSD();
            }
        }
        echo $this->Translate('Invalid Value.') . PHP_EOL;
        return false;
    }
}
