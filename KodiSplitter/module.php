<?php

declare(strict_types=1);

eval('declare(strict_types=1);namespace KodiSplitter {?>' . file_get_contents(__DIR__ . '/../libs/helper/BufferHelper.php') . '}');
eval('declare(strict_types=1);namespace KodiSplitter {?>' . file_get_contents(__DIR__ . '/../libs/helper/ParentIOHelper.php') . '}');
eval('declare(strict_types=1);namespace KodiSplitter {?>' . file_get_contents(__DIR__ . '/../libs/helper/SemaphoreHelper.php') . '}');
require_once __DIR__ . '/../libs/DebugHelper.php';  // diverse Klassen
require_once __DIR__ . '/../libs/KodiRPCClass.php';  // diverse Klassen

/**
 * KodiSplitter Klasse für die Kommunikation mit der Kodi-RPC-Api.
 * Enthält den Namespace JSONRPC.
 * Erweitert IPSModule.
 *
 * @project       KodiSplitter
 * @file          module.php
 * @package       Kodi
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       3.12
 *
 * @property int $ParentID
 * @property array $ReplyJSONData
 * @property string $BufferIN
 * @property string $Host
 * @property string $Namespace RPC-Namespace
 * @property bool $StatusIsChanging
 * @method bool lock(string $ident)
 * @method void unlock(string $ident)
 */
class KodiSplitter extends IPSModuleStrict
{
    use \KodiSplitter\BufferHelper,
        \KodiSplitter\InstanceStatus,
        \KodiBase\DebugHelper,
        \KodiSplitter\Semaphore {
            \KodiSplitter\InstanceStatus::MessageSink as IOMessageSink;
            \KodiSplitter\InstanceStatus::RegisterParent as IORegisterParent;
            \KodiSplitter\InstanceStatus::RequestAction as IORequestAction;
        }

    public const PropertyOpen = 'Open';
    public const PropertyPort = 'Port';
    public const PropertyWebport = 'Webport';
    public const PropertyBasisAuth = 'BasisAuth';
    public const PropertyUsername = 'Username';
    public const PropertyPassword = 'Password';
    public const PropertyWatchdog = 'Watchdog';
    public const PropertyConditionType = 'ConditionType';
    public const PropertyInterval = 'Interval';
    public const PropertyWatchdogCondition = 'WatchdogCondition';

    public const TimerKeepAlive = 'KeepAlive';
    public const TimerWatchdog = 'Watchdog';

    public const ActionVisibleFormElementsWatchdog = 'Watchdog';
    public const ActionVisibleFormElementsBasisAuth = 'BasisAuth';
    public const ActionVisibleFormElementsConditionType = 'ConditionType';

    protected static $Namespace = 'JSONRPC';

    /**
     * Create
     *
     * @return void
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyBoolean(self::PropertyOpen, false);
        $this->RegisterPropertyInteger(self::PropertyPort, 9090);
        $this->RegisterPropertyInteger(self::PropertyWebport, 80);
        $this->RegisterPropertyBoolean(self::PropertyBasisAuth, false);
        $this->RegisterPropertyString(self::PropertyUsername, '');
        $this->RegisterPropertyString(self::PropertyPassword, '');
        $this->RegisterPropertyBoolean(self::PropertyWatchdog, false);
        $this->RegisterPropertyInteger(self::PropertyConditionType, 0);
        $this->RegisterPropertyInteger(self::PropertyInterval, 5);
        $this->RegisterPropertyString(self::PropertyWatchdogCondition, '');
        $this->RegisterTimer(self::TimerKeepAlive, 0, 'KODIRPC_KeepAlive($_IPS[\'TARGET\']);');
        $this->RegisterTimer(self::TimerWatchdog, 0, 'KODIRPC_Watchdog($_IPS[\'TARGET\']);');
        $this->ParentID = 0;
        $this->ReplyJSONData = [];
        $this->BufferIN = '';
        $this->Host = '';
        $this->StatusIsChanging = false;
    }

    /**
     * GetCompatibleParents
     *
     * @return string
     */
    public function GetCompatibleParents(): string
    {
        return '{"type": "require", "moduleIDs": ["{3CFF0FD9-E306-41DB-9B5A-9D06D38576C3}"]}';
    }

    /**
     * ApplyChanges
     *
     * @return void
     */
    public function ApplyChanges(): void
    {
        $this->SetStatus(IS_INACTIVE);
        $this->RegisterMessage($this->InstanceID, FM_CONNECT);
        $this->RegisterMessage($this->InstanceID, FM_DISCONNECT);
        $this->RegisterMessage($this->InstanceID, IM_CHANGESTATUS);

        $this->ParentID = 0;
        $this->ReplyJSONData = [];
        $this->BufferIN = '';
        $this->UnregisterVariable('BufferIN');
        $this->UnregisterVariable('ReplyJSONData');
        $this->SetWatchdogTimer(false);
        parent::ApplyChanges();

        if (IPS_GetKernelRunlevel() != KR_READY) {
            $this->RegisterMessage(0, IPS_KERNELSTARTED);
            return;
        }

        $ParentID = $this->RegisterParent();

        // Nie öffnen
        if (!$this->ReadPropertyBoolean(self::PropertyOpen)) {
            $this->StatusIsChanging = false;
            if ($ParentID > 0) {
                IPS_SetProperty($ParentID, self::PropertyOpen, false);
                @IPS_ApplyChanges($ParentID);
            } else {
                $this->IOChangeState(IS_INACTIVE);
            }
            return;
        }

        // Kein Parent
        if ($ParentID == 0) {
            $this->IOChangeState(IS_INACTIVE);
            return;
        }

        // Keine Verbindung erzwingen wenn Host offline ist
        $Open = $this->CheckCondition();
        if ($Open) {
            if (!$this->CheckPort()) {
                echo $this->Translate('Could not connect to JSON-RPC TCP-Server.');
                $Open = false;
            }
        }
        if ($Open) {
            if (!$this->CheckWebserver()) {
                $Open = false;
            }
        }
        if (!$Open) {
            IPS_SetProperty($ParentID, self::PropertyOpen, false);
            @IPS_ApplyChanges($ParentID);
            $this->SetWatchdogTimer(true);
            return;
        }

        if (IPS_GetProperty($ParentID, self::PropertyPort) != $this->ReadPropertyInteger(self::PropertyPort)) {
            IPS_SetProperty($ParentID, self::PropertyPort, $this->ReadPropertyInteger(self::PropertyPort));
        }

        if (IPS_GetProperty($ParentID, self::PropertyOpen) != true) {
            IPS_SetProperty($ParentID, self::PropertyOpen, true);
        }

        @IPS_ApplyChanges($ParentID);
        return;
    }

    /**
     * Interne Funktion des SDK.
     *
     * @access public
     */
    public function MessageSink(int $TimeStamp, int $SenderID, int $Message, array $Data): void
    {
        $this->IOMessageSink($TimeStamp, $SenderID, $Message, $Data);
        switch ($Message) {
            case IPS_KERNELSTARTED:
                $this->KernelReady();
                break;
            case IM_CHANGESTATUS:
                if ($SenderID == $this->InstanceID) {
                    if ($this->StatusIsChanging) {
                        $this->SendDebug('MessageSink', 'StatusIsChanging already locked', 0);
                        return;
                    }
                    $this->StatusIsChanging = true;
                    $this->SendDebug('MessageSink', 'StatusIsChanging now locked', 0);
                    switch ($Data[0]) {
                        case IS_ACTIVE:
                            $this->SendDebug('IM_CHANGESTATUS', 'active', 0);
                            $this->LogMessage('Connected to Kodi', KL_NOTIFY);
                            $this->ReadJSONRPCVersion();
                            $this->SetWatchdogTimer(false);
                            $this->SetTimerInterval(self::TimerKeepAlive, 180 * 1000);
                            $this->SendPowerEvent(true);
                            break;
                        case IS_EBASE + 3: //ERROR RCP-Server
                        case IS_EBASE + 4: //ERROR WebServer
                        case IS_INACTIVE:
                            $this->SendDebug('IM_CHANGESTATUS', 'not active', 0);
                            $this->SetWatchdogTimer(true);
                            $this->SetTimerInterval(self::TimerKeepAlive, 0);
                            $this->SendPowerEvent(false);
                            break;
                    }
                    $this->SendDebug('MessageSink', 'StatusIsChanging now unlocked', 0);
                    $this->StatusIsChanging = false;
                }
                break;
        }
    }

    public function GetConfigurationForm(): string
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        $Form['elements'][2]['items'][1]['objectID'] = $this->ParentID;
        $Form['elements'][4]['expanded'] = $this->ReadPropertyBoolean(self::PropertyBasisAuth);
        $Form['elements'][5]['expanded'] = $this->ReadPropertyBoolean(self::PropertyWatchdog);
        $Form['elements'][5]['items'][0]['items'][1]['visible'] = $this->ReadPropertyBoolean(self::PropertyWatchdog);
        $Form['elements'][5]['items'][1]['items'][0]['visible'] = $this->ReadPropertyBoolean(self::PropertyWatchdog);
        if ($this->ReadPropertyBoolean(self::PropertyWatchdog)) {
            $Form['elements'][5]['items'][1]['items'][1]['visible'] = ($this->ReadPropertyInteger(self::PropertyConditionType) == 1);
        }
        $this->SendDebug('FORM', json_encode($Form), 0);
        $this->SendDebug('FORM', json_last_error_msg(), 0);
        return json_encode($Form);
    }

    public function RequestAction(string $Ident, mixed $Value): void
    {
        if ($this->IORequestAction($Ident, $Value)) {
            return;
        }
        switch ($Ident) {
            case self::ActionVisibleFormElementsBasisAuth:
                $this->UpdateFormField('Username', 'enabled', (bool) $Value);
                $this->UpdateFormField('Password', 'enabled', (bool) $Value);
                break;
            case self::ActionVisibleFormElementsWatchdog:
                $this->UpdateFormField('Watchdog', 'caption', (bool) $Value ? 'Check every' : 'Check never');
                $this->UpdateFormField('Interval', 'visible', (bool) $Value);
                $this->UpdateFormField('ConditionType', 'visible', (bool) $Value);
                $this->UpdateFormField('ConditionPopup', 'visible', $this->ReadPropertyInteger(self::PropertyConditionType) == 1);
                break;
            case self::ActionVisibleFormElementsConditionType:
                $this->UpdateFormField('ConditionPopup', 'visible', $Value == 1);
                break;
        }
    }

    /**
     * Interne Funktion des SDK.
     *
     * @access public
     */
    public function GetConfigurationForParent(): string
    {
        $Config[self::PropertyOpen] = false;
        if ($this->ReadPropertyBoolean(self::PropertyOpen)) {
            $Config[self::PropertyOpen] = ($this->GetStatus() == IS_ACTIVE);
        }
        $Config[self::PropertyPort] = $this->ReadPropertyInteger(self::PropertyPort);
        return json_encode($Config);
    }

    ################## PUBLIC
    /**
     * IPS-Instanz-Funktion 'KODIRPC_GetImage'. Holt ein Bild vom Kodi-Webfront.
     *
     * @access public
     * @param string $path Pfad des Bildes.
     * @return string Bildinhalt als Bytestring.
     */
    public function GetImage(string $path): string|false
    {
        $CoverRAW = $this->DoWebserverRequest('/image/' . rawurlencode($path));

        if ($CoverRAW === false) {
            trigger_error($this->Translate('Error on load image from Kodi.'), E_USER_NOTICE);
        }
        return $CoverRAW;
    }

    /**
     * IPS-Instanz-Funktion 'KODIRPC_GetImageBase64'. Holt ein Bild vom Kodi-Webfront.
     * Rückgabe Base64-kodiert, weil Instanz-Funktionen ab der Rust-Edition nur gültiges UTF-8 zurückgeben können.
     *
     * @access public
     * @param string $path Pfad des Bildes (image://-Pfad oder roher Pfad, z.B. smb://, http://, special://).
     * @return string|false Bildinhalt Base64-kodiert oder false bei Fehler.
     */
    public function GetImageBase64(string $path): string|false
    {
        $CoverRAW = $this->DoWebserverRequest('/image/' . rawurlencode($path));
        if ($CoverRAW === false) {
            return false;
        }
        return base64_encode($CoverRAW);
    }

    /**
     * IPS-Instanz-Funktion 'KODIRPC_KeepAlive'.
     * Sendet einen RPC-Ping an Kodi und prüft die Erreichbarkeit.
     * Kodi antwortet bei Last (z. B. langsame Netzwerkfreigaben) verzögert: Der Ping wartet bis zu 15 s
     * und wird einmal wiederholt, bevor die Verbindung als verloren gilt.
     *
     * @access public
     * @return bool true wenn Kodi erreichbar, sonst false.
     */
    public function KeepAlive(): bool
    {
        $ret = null;
        for ($Try = 0; ($Try < 2) && ($ret !== 'pong'); $Try++) {
            $KodiData = new Kodi_RPC_Data('JSONRPC', 'Ping');
            $ret = @$this->Send($KodiData, 15000);
        }
        if ($ret !== 'pong') {
            trigger_error($this->Translate('Connection to Kodi lost.'), E_USER_NOTICE);
            $this->SetStatus(IS_EBASE + 3);
            return false;
        }
        return true;
    }

    /**
     * IPS-Instanz-Funktion 'KODIRPC_Watchdog'.
     * Sendet einen TCP-Ping an Kodi und prüft die Erreichbarkeit des OS.
     * Wird erkannt, dass das OS erreichbar ist, wird versucht eine RPC-Verbindung zu Kodi aufzubauen.
     *
     * @access public
     */
    public function Watchdog(): void
    {
        $this->SendDebug(__FUNCTION__, 'run', 0);
        if (!$this->ReadPropertyBoolean(self::PropertyOpen)) {
            return;
        }
        if ($this->Host != '') {
            if ($this->HasActiveParent()) {
                return;
            }
            if (!$this->CheckCondition()) {
                return;
            }
            if (!$this->CheckPort()) {
                return;
            }
            IPS_SetProperty($this->ParentID, self::PropertyOpen, true);
            @IPS_ApplyChanges($this->ParentID);
        }
    }

    ################## DATAPOINTS DEVICE
    /**
     * Interne Funktion des SDK. Nimmt Daten von Children entgegen und sendet Diese weiter.
     *
     * @access public
     * @param string $JSONString Ein Kodi_RPC_Data-Objekt welches als JSONString kodiert ist.
     * @return bool true wenn Daten gesendet werden konnten, sonst false.
     */
    public function ForwardData(string $JSONString): string
    {
        $Data = json_decode($JSONString);
        $KodiData = new Kodi_RPC_Data();
        $KodiData->CreateFromGenericObject($Data);
        $ret = $this->Send($KodiData);
        if (!is_null($ret)) {
            return serialize($ret);
        }
        return '';
    }

    ################## DATAPOINTS PARENT
    /**
     * Empfängt Daten vom Parent.
     *
     * @access public
     * @param string $JSONString Das empfangene JSON-kodierte Objekt vom Parent.
     * @return bool True wenn Daten verarbeitet wurden, sonst false.
     */
    public function ReceiveData(string $JSONString): string
    {
        $data = json_decode($JSONString);

        // DatenStream zusammenfügen
        $head = $this->BufferIN;
        $Data = $head . hex2bin($data->Buffer);

        // Stream in einzelne JSON-Objekte schneiden (beachtet Strings, Rest bleibt im Empfangsbuffer)
        [$JSONLine, $tail, $Skipped] = Kodi_JSON_StreamSplitter::Split($Data);
        if ($Skipped > 0) {
            $this->SendDebug('Skip invalid data', $Skipped . ' bytes', 0);
        }
        if (strlen($tail) > 256 * 1024) { //Drop large Paket
            $this->SendDebug('Skip data over 256 kB', '', 0);
            $this->LogMessage('Kodi-RPC server sent data over 256 kB', KL_DEBUG);
            $tail = '';
        }
        $this->BufferIN = $tail;

        // Pakete verarbeiten
        foreach ($JSONLine as $JSON) {
            $KodiData = new Kodi_RPC_Data();
            if (!$KodiData->CreateFromJSONString($JSON)) {
                $this->SendDebug('Skip error on receive', $JSON, 0);
                continue;
            }
            if ($KodiData->Typ == Kodi_RPC_Data::$ResultTyp) { // Reply
                try {
                    $this->SendQueueUpdate((int) $KodiData->Id, $KodiData);
                } catch (Exception $exc) {
                    $buffer = $this->BufferIN;
                    $this->BufferIN = $JSON . $buffer;
                    trigger_error($exc->getMessage(), E_USER_NOTICE);
                    continue;
                }
            } elseif ($KodiData->Typ == Kodi_RPC_Data::$EventTyp) { // Event
                if ($KodiData->Namespace == 'Other') {
                    //skip
                    continue;
                }
                $this->SendDebug('Receive Event', $KodiData, 0);
                $this->SendDataToDevice($KodiData);
            }
        }
        return '';
    }

    protected function RegisterParent(): int
    {
        $ParentID = $this->IORegisterParent();
        if ($ParentID > 0) {
            $this->Host = IPS_GetProperty($ParentID, 'Host');
        } else {
            $this->Host = '';
        }
        $this->SetSummary($this->Host);
        return $ParentID;
    }

    /**
     * Wird ausgeführt wenn der Kernel hochgefahren wurde.
     */
    protected function KernelReady(): void
    {
        $this->UnregisterMessage(0, IPS_KERNELSTARTED);
        $this->ApplyChanges();
    }

    /**
     * Wird ausgeführt wenn sich der Status vom Parent ändert.
     * @access protected
     */
    protected function IOChangeState(int $State): void
    {
        $this->LogMessage('KodiSplitter: IOChangeState(' . $State . ')', KL_DEBUG);
        if ($this->StatusIsChanging) {
            $this->SendDebug('IOChangeState', 'StatusIsChanging already locked', 0);
            return;
        }
        $this->StatusIsChanging = true;
        $this->SendDebug('IOChangeState', 'StatusIsChanging now locked', 0);
        if (!$this->ReadPropertyBoolean(self::PropertyOpen)) {
            if ($this->GetStatus() != IS_INACTIVE) {
                $this->SetStatus(IS_INACTIVE);
            }
            $this->SendDebug('IOChangeState', 'StatusIsChanging now unlocked', 0);
            $this->StatusIsChanging = false;
            return;
        }
        switch ($State) {
            case IS_ACTIVE:
                // Keine Verbindung erzwingen wenn Host offline ist
                $NewState = IS_ACTIVE;
                $KodiData = new Kodi_RPC_Data('JSONRPC', 'Ping');
                $ret = @$this->Send($KodiData);
                if ($ret == 'pong') {
                    if (!$this->CheckWebserver()) {
                        $NewState = IS_EBASE + 4;
                    }
                } else {
                    $NewState = IS_INACTIVE;
                }
                if ($this->GetStatus() != $NewState) {
                    $this->SetStatus($NewState);
                }
                break;
            case IS_INACTIVE:
                if ($this->GetStatus() != IS_INACTIVE) {
                    $this->SetStatus(IS_INACTIVE);
                } break;
            default:
                if ($this->ParentID > 0) {
                    IPS_SetProperty($this->ParentID, self::PropertyOpen, false);
                    @IPS_ApplyChanges($this->ParentID);
                }
                break;
        }
        $this->SendDebug('IOChangeState', 'StatusIsChanging now unlocked', 0);
        $this->StatusIsChanging = false;
    }

    /**
     * Versendet ein Kodi_RPC-Objekt und empfängt die Antwort.
     *
     * @access protected
     * @param Kodi_RPC_Data $KodiData Das Objekt welches versendet werden soll.
     * @param int $TimeoutMs Wartezeit auf die Antwort in Millisekunden.
     * @return mixed Enthält die Antwort auf das Versendete Objekt oder NULL im Fehlerfall.
     */
    protected function Send(Kodi_RPC_Data $KodiData, int $TimeoutMs = 5000): mixed
    {
        try {
            if ($this->ReadPropertyBoolean(self::PropertyOpen) === false) {
                throw new Exception($this->Translate('Instance inactive.'), E_USER_NOTICE);
            }

            if (!$this->HasActiveParent()) {
                throw new Exception($this->Translate('Instance has no active parent.'), E_USER_NOTICE);
            }
            $this->SendDebug('Send', $KodiData, 0);
            $this->SendQueuePush((int) $KodiData->Id);
            $JsonString = $KodiData->ToRPCJSONString('{79827379-F36E-4ADA-8A95-5F8D1DC92FA9}');
            $this->SendDataToParent($JsonString);
            $ReplyKodiData = $this->WaitForResponse((int) $KodiData->Id, $TimeoutMs);

            if (is_null($ReplyKodiData)) {
                throw new Exception($this->Translate('No answer from Kodi.'), E_USER_NOTICE);
            }

            $ret = $ReplyKodiData->GetResult();
            if (is_a($ret, 'KodiRPCException')) {
                throw $ret;
            }
            $this->SendDebug('Receive', $ReplyKodiData, 0);
            return $ret;
        } catch (KodiRPCException $ex) {
            $this->SendDebug('Receive', $ex, 0);
            trigger_error(sprintf($this->Translate('Error (%d) on %s: %s'), $ex->getCode(), $KodiData->GetCalledMethod(), $ex->getMessage()), E_USER_NOTICE);
        } catch (Exception $ex) {
            $this->SendDebug('Receive', $ex->getMessage(), 0);
            trigger_error($ex->getMessage(), E_USER_NOTICE);
        }
        return null;
    }

    ################## PRIVATE
    private function ReadJSONRPCVersion()
    {
        $KodiData = new Kodi_RPC_Data('JSONRPC', 'Version');
        $ret = @$this->Send($KodiData);
        if ($ret !== null) {
            $this->LogMessage('Kodi RPC-Version: ' . $ret->version->major . '.' . $ret->version->minor . '.' . $ret->version->patch, KL_NOTIFY);
        }
    }
    private function CheckPort(): bool
    {
        $Socket = @stream_socket_client('tcp://' . $this->Host . ':' . $this->ReadPropertyInteger(self::PropertyPort), $errno, $errstr, 2);
        if (!$Socket) {
            $this->SendDebug('CheckPort', false, 0);
            return false;
        }
        stream_set_timeout($Socket, 1);
        $KodiData = new Kodi_RPC_Data('JSONRPC', 'Ping');
        $JSON = $KodiData->ToRawRPCJSONString();
        fwrite($Socket, $JSON);
        $Result = stream_get_line($Socket, 1024, '}');
        stream_socket_shutdown($Socket, STREAM_SHUT_RDWR);
        if ($Result === false) {
            $this->SendDebug('CheckPort', false, 0);
            return false;
        }
        $KodiResult = new Kodi_RPC_Data();
        $KodiResult->CreateFromJSONString($Result . '}');
        $ret = $KodiResult->GetResult();

        if (is_a($ret, 'KodiRPCException')) {
            trigger_error(sprintf($this->Translate('Error (%d): %s'), $ret->getCode(), $ret->getMessage()), E_USER_NOTICE);
        }

        $Result = false;
        if ($KodiResult->GetResult() == 'pong') {
            $Result = true;
        }
        $this->SendDebug('CheckPort', $Result, 0);
        return $Result;
    }

    /**
     * Prüft die Verbindung zum WebServer.
     *
     * @return boolean True bei Erfolg, sonst false.
     */
    private function CheckWebserver(): bool
    {
        $KodiData = new Kodi_RPC_Data('JSONRPC', 'Ping');
        $JSON = $KodiData->ToRawRPCJSONString();
        $http_response_code = 0;
        $Result = $this->DoWebserverRequest('/jsonrpc?request=' . rawurlencode($JSON), $http_response_code);
        if ($Result !== false) {
            $KodiResult = new Kodi_RPC_Data();
            $KodiResult->CreateFromJSONString($Result);
            $ret = $KodiResult->GetResult();
            if (is_a($ret, 'KodiRPCException')) {
                trigger_error(sprintf($this->Translate('Error (%d): %s'), $ret->getCode(), $ret->getMessage()), E_USER_NOTICE);
            }
            if ($KodiResult->GetResult() == 'pong') {
                return true;
            }
        }
        if ($http_response_code == 401) {
            echo $this->Translate('Unauthorized! Check username and password.');
        } else {
            echo $this->Translate('Could not connect to webserver.');
        }
        return false;
    }

    /**
     * Führt eine Anfrage an den Kodi-Webserver aus.
     *
     * @param string $URI URI welche angefragt wird.
     * @return false|string Inhalt der Antwort, False bei Fehler.
     */
    private function DoWebserverRequest(string $URI, int &$http_code = 0): false|string
    {
        $Host = $this->Host;
        $Port = $this->ReadPropertyInteger(self::PropertyWebport);
        $UseBasisAuth = $this->ReadPropertyBoolean(self::PropertyBasisAuth);
        $User = $this->ReadPropertyString(self::PropertyUsername);
        $Pass = $this->ReadPropertyString(self::PropertyPassword);
        $URL = 'http://' . $Host . ':' . $Port . $URI;
        $ch = curl_init();
        $timeout = 1; // 0 wenn kein Timeout
        curl_setopt($ch, CURLOPT_URL, $URL);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, 5000);
        if ($UseBasisAuth) {
            curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
            curl_setopt($ch, CURLOPT_USERPWD, $User . ':' . $Pass);
        }

        $this->SendDebug('DoWebRequest', $URL, 0);
        $Result = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($http_code >= 400) {
            $this->SendDebug('WebRequest Error', $http_code, 0);
            $Result = false;
        } else {
            if ($Result === false) {
                $this->SendDebug('WebRequest Result:' . $http_code, $Result, 0);
            } else {
                $this->SendDebug('WebRequest Result:' . $http_code, substr($Result, 0, 100), 0);
            }
        }
        return $Result;
    }

    /**
     * Aktiviert / Deaktiviert den WatchdogTimer.
     *
     * @param bool $Active True für aktiv, false für desaktiv.
     */
    private function SetWatchdogTimer(bool $Active): void
    {
        if ($this->ReadPropertyBoolean(self::PropertyOpen)) {
            if ($this->ReadPropertyBoolean(self::PropertyWatchdog)) {
                $Interval = $this->ReadPropertyInteger(self::PropertyInterval);
                $Interval = ($Interval < 5) ? 0 : $Interval;
                if ($Active) {
                    $this->SetTimerInterval(self::TimerWatchdog, $Interval * 1000);
                    $this->SendDebug(self::TimerWatchdog, 'active', 0);
                    return;
                }
            }
        }
        $this->SetTimerInterval(self::TimerWatchdog, 0);
        $this->SendDebug(self::TimerWatchdog, 'inactive', 0);
    }

    /**
     * Sendet ein PowerEvent an die Children.
     * Ermöglicht es dass der Children vom Typ KodiDeviceSystem den aktuellen an/aus Zustand von Kodi kennt.
     *
     * @access private
     * @param bool $value true für an, false für aus.
     */
    private function SendPowerEvent(bool $value): void
    {
        $KodiData = new Kodi_RPC_Data('System', 'Power', ['data' => $value], 0);
        $this->SendDataToDevice($KodiData);
        $KodiData = new Kodi_RPC_Data('Playlist', 'OnClear', ['data' => ['playlistid' => 0]], 0);
        $this->SendDataToDevice($KodiData);
        $KodiData = new Kodi_RPC_Data('Playlist', 'OnClear', ['data' => ['playlistid' => 1]], 0);
        $this->SendDataToDevice($KodiData);
        $KodiData = new Kodi_RPC_Data('Playlist', 'OnClear', ['data' => ['playlistid' => 2]], 0);
        $this->SendDataToDevice($KodiData);
    }

    private function CheckCondition(): bool
    {
        if (!$this->ReadPropertyBoolean(self::PropertyWatchdog)) {
            return true;
        }
        switch ($this->ReadPropertyInteger(self::PropertyConditionType)) {
            case 0:
                $Result = @Sys_Ping($this->Host, 500);
                $this->SendDebug('Pinging', $Result, 0);
                return $Result;
            case 1:
                $Result = IPS_IsConditionPassing($this->ReadPropertyString(self::PropertyWatchdogCondition));
                $this->SendDebug('CheckCondition', $Result, 0);
                return $Result;
        }
        return false;
    }

    /**
     * Sendet Kodi_RPC_Data an die Children.
     *
     * @access private
     * @param Kodi_RPC_Data $KodiData Ein Kodi_RPC_Data-Objekt.
     */
    private function SendDataToDevice(Kodi_RPC_Data $KodiData): void
    {
        $Data = $KodiData->ToJSONString('{73249F91-710A-4D24-B1F1-A72F216C2BDC}');
        $this->SendDataToChildren($Data);
    }

    /**
     * Wartet auf eine RPC-Antwort.
     *
     * @access private
     * @param int $Id Die RPC-ID auf die gewartet wird.
     * @param int $TimeoutMs Maximale Wartezeit in Millisekunden.
     * @return mixed Enthält ein Kodi_RPC_Data-Objekt mit der Antwort, oder null bei einem Timeout.
     */
    private function WaitForResponse(int $Id, int $TimeoutMs = 5000): ?Kodi_RPC_Data
    {
        $Loops = (int) ceil($TimeoutMs / 5);
        for ($i = 0; $i < $Loops; $i++) {
            $ret = $this->ReplyJSONData;
            if (!array_key_exists($Id, $ret)) {
                return null;
            }
            if ($ret[$Id] != '') {
                return $this->SendQueuePop($Id);
            }
            IPS_Sleep(5);
        }
        $this->SendQueueRemove($Id);
        return null;
    }

    ################## SENDQUEUE
    /**
     * Fügt eine Anfrage in die SendQueue ein.
     *
     * @access private
     * @param int $Id die RPC-ID des versendeten RPC-Objektes.
     */
    private function SendQueuePush(int $Id): void
    {
        if (!$this->lock('ReplyJSONData')) {
            throw new Exception($this->Translate('Internal error: receive buffer is locked.'), E_USER_NOTICE);
        }
        $data = $this->ReplyJSONData;
        $data[$Id] = '';
        $this->ReplyJSONData = $data;
        $this->unlock('ReplyJSONData');
    }

    /**
     * Fügt eine RPC-Antwort in die SendQueue ein.
     *
     * @access private
     * @param int $Id die RPC-ID des empfangenen Objektes.
     * @param Kodi_RPC_Data $KodiData Das empfangene RPC-Result.
     */
    private function SendQueueUpdate(int $Id, Kodi_RPC_Data $KodiData): void
    {
        if (!$this->lock('ReplyJSONData')) {
            throw new Exception($this->Translate('Internal error: receive buffer is locked.'), E_USER_NOTICE);
        }
        $data = $this->ReplyJSONData;
        $data[$Id] = $KodiData->ToJSONString('');
        $this->ReplyJSONData = $data;
        $this->unlock('ReplyJSONData');
    }

    /**
     * Holt eine RPC-Antwort aus der SendQueue.
     *
     * @access private
     * @param int $Id die RPC-ID des empfangenen Objektes.
     * @return Kodi_RPC_Data Das empfangene RPC-Result.
     */
    private function SendQueuePop(int $Id): Kodi_RPC_Data
    {
        $data = $this->ReplyJSONData;
        $Result = new Kodi_RPC_Data();
        $JSONObject = json_decode($data[$Id]);
        $Result->CreateFromGenericObject($JSONObject);
        $this->SendQueueRemove($Id);
        return $Result;
    }

    /**
     * Löscht einen RPC-Eintrag aus der SendQueue.
     *
     * @access private
     * @param int $Id Die RPC-ID des zu löschenden Objektes.
     */
    private function SendQueueRemove(int $Id): void
    {
        if (!$this->lock('ReplyJSONData')) {
            throw new Exception($this->Translate('Internal error: receive buffer is locked.'), E_USER_NOTICE);
        }
        $data = $this->ReplyJSONData;
        unset($data[$Id]);
        $this->ReplyJSONData = $data;
        $this->unlock('ReplyJSONData');
    }
}
