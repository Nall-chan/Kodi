<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/KodiClass.php';  // diverse Klassen

/**
 * KodiSystem Klasse für den Namespace System der KODI-API.
 * Erweitert KodiBase.
 *
 * @project       KodiSystem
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
 */
class KodiSystem extends KodiBase
{
    protected static $Namespace = 'System';
    protected static $Properties = [
        'canshutdown',
        'canhibernate',
        'cansuspend',
        'canreboot'
    ];

    /**
     * Interne Funktion des SDK.
     *
     * @access public
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyInteger(KodiProperties::PowerOnType, 1);
        $this->RegisterPropertyInteger(KodiProperties::PowerOff, 0);
        $this->RegisterPropertyString(KodiProperties::MACAddress, '');
        $this->RegisterPropertyString(KodiProperties::WOLAction, '');
    }

    /**
     * Interne Funktion des SDK.
     * Überträgt das alte Einschalt-Skript (Eigenschaft PowerScript) einmalig in die Aktion WOLAction und entfernt die Eigenschaft.
     *
     * @access public
     * @param string $JSONData Die Konfiguration der Instanz als JSON-String.
     * @return string Die übernommene Konfiguration als JSON-String.
     */
    public function Migrate(string $JSONData): string
    {
        $Data = json_decode($JSONData);
        if (!property_exists($Data->configuration, KodiProperties::PowerScript)) {
            return '';
        }
        $ScriptID = (int) $Data->configuration->{KodiProperties::PowerScript};
        unset($Data->configuration->{KodiProperties::PowerScript});
        if ($ScriptID > 1) {
            // Aktion 'Skript ausführen' mit dem bisherigen Skript
            $Action = [
                'actionID'   => '{7938A5A2-0981-5FE0-BE6C-8AA610D654EB}',
                'parameters' => [
                    'ENVIRONMENT' => 'Default',
                    'PARENT'      => $this->InstanceID,
                    'TARGET'      => $ScriptID
                ]
            ];
            $Data->configuration->{KodiProperties::WOLAction} = json_encode($Action);
            $Data->configuration->{KodiProperties::PowerOnType} = 1;
            $this->LogMessage(sprintf($this->Translate('Power-on script %d migrated to the power-on action.'), $ScriptID), KL_NOTIFY);
        }
        return json_encode($Data);
    }

    /**
     * Interne Funktion des SDK.
     *
     * @access public
     */
    public function ApplyChanges(): void
    {
        $this->RegisterVariableBoolean(KodiVariables::Power, $this->Translate('Power'), KodiPresentations::Toggle(), 0);
        $this->EnableAction(KodiVariables::Power);
        $this->RegisterButton(KodiVariables::Suspend, true);
        $this->RegisterButton(KodiVariables::Hibernate, true);
        $this->RegisterButton(KodiVariables::Reboot, true);
        $this->RegisterButton(KodiVariables::Shutdown, true);
        $this->RegisterButton(KodiVariables::EjectOpticalDrive, true);
        $this->RegisterVariableBoolean(KodiVariables::LowBatteryEvent, $this->Translate('Low battery event'), KodiPresentations::State($this->Translate('Off'), $this->Translate('On'), 'battery-low', 0xFF0000), 6);
        $this->UnregisterLegacyProfile(KodiProfiles::Action); // bis Version 3.12 genutzt
        parent::ApplyChanges();
    }

    /**
     * Liefert das Konfigurationsformular und blendet die Felder abhängig vom Typ des Einschaltens (WOL oder Skript) aus.
     *
     * @access public
     * @return string Das Konfigurationsformular als JSON-String.
     */
    public function GetConfigurationForm(): string
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        switch ($this->ReadPropertyInteger(KodiProperties::PowerOnType)) {
            case 0:
                $Form['elements'][0]['items'][1]['visible'] = false;
                break;
            case 1:
                $Form['elements'][0]['items'][2]['visible'] = false;
                break;
        }
        $this->SendDebug('FORM', json_encode($Form), 0);
        $this->SendDebug('FORM', json_last_error_msg(), 0);
        return json_encode($Form);
    }

    ################## PUBLIC
    /**
     * IPS-Instanz-Funktion 'KODISYS_Power'. Schaltet Kodi ein oder aus. Einschalten erfolgt per hinterlegten PHP-Script in der Instanz. Der Modus für das Ausschalten ist ebenfalls in der Instanz zu konfigurieren.
     *
     * @access public
     * @param bool $Value True für Einschalten, False für Ausschalten.
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function Power(bool $Value): bool
    {
        if ($Value) {
            return $this->WakeUp();
        } else {
            switch ($this->ReadPropertyInteger(KodiProperties::PowerOff)) {
                case 0:
                    return $this->Shutdown();
                case 1:
                    return $this->Hibernate();
                case 2:
                    return $this->Suspend();
            }
        }
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODISYS_WakeUp'. Schaltet 'Kodi' ein.
     *
     * @access public
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function WakeUp(): bool
    {
        switch ($this->ReadPropertyInteger(KodiProperties::PowerOnType)) {
            case 0: // build-in WOL
                return $this->WOLRequest($this->GetMac());
            case 1: // Selected action
                $action = json_decode($this->ReadPropertyString(KodiProperties::WOLAction), true);
                $this->SendDebug('Run WOLAction', $action, 0);
                if ($action == null) {
                    trigger_error($this->Translate('No power-on action selected.'), E_USER_NOTICE);
                    return false;
                }
                $Result = IPS_RunActionWait($action['actionID'], $action['parameters']);
                if ($Result != '') {
                    trigger_error($Result, E_USER_NOTICE);
                    return false;
                }
                return true;
        }
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODISYS_Shutdown'. Führt einen Shutdown auf Betriebssystemebene aus.
     *
     * @access public
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function Shutdown(): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->Shutdown();
        $ret = $this->Send($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret === 'OK') {
            $this->SetValueBoolean(KodiVariables::Power, false);
            return true;
        }
        trigger_error($this->Translate('Error on send shutdown'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODISYS_Hibernate'. Führt einen Hibernate auf Betriebssystemebene aus.
     *
     * @access public
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function Hibernate(): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->Hibernate();
        $ret = $this->Send($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret === 'OK') {
            $this->SetValueBoolean(KodiVariables::Power, false);
            return true;
        }
        trigger_error($this->Translate('Error on send hibernate'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODISYS_Suspend'. Führt einen Suspend auf Betriebssystemebene aus.
     *
     * @access public
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function Suspend(): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->Suspend();
        $ret = $this->Send($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret === 'OK') {
            $this->SetValueBoolean(KodiVariables::Power, false);
            return true;
        }
        trigger_error($this->Translate('Error on send suspend'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODISYS_Reboot'. Führt einen Reboot auf Betriebssystemebene aus.
     *
     * @access public
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function Reboot(): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->Reboot();
        $ret = $this->Send($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret === 'OK') {
            $this->SetValueBoolean(KodiVariables::Power, false);
            return true;
        }
        trigger_error($this->Translate('Error on send reboot'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODISYS_EjectOpticalDrive'. Öffnet das Optische Laufwerk.
     *
     * @access public
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function EjectOpticalDrive(): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->EjectOpticalDrive();
        $ret = $this->Send($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret === 'OK') {
            return true;
        }
        trigger_error($this->Translate('Error on eject optical drive'), E_USER_NOTICE);
        return false;
    }

    /**
     * IPS-Instanz-Funktion 'KODISYS_RequestState'. Frage eine oder mehrere Properties ab.
     *
     * @access public
     * @param string $Ident Enthält den Names des "properties" welches angefordert werden soll.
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
            case KodiProperties::PowerOnType:
                $this->UpdateFormField(KodiProperties::MACAddress, 'visible', $Value == 0);
                $this->UpdateFormField('WOLActionPopup', 'visible', $Value == 1);
                break;
            case 'Power':
                $this->Power($Value);
                return;
            case 'shutdown':
            case 'reboot':
            case 'hibernate':
            case 'suspend':
            case 'ejectOpticalDrive':
                $this->{ucfirst($Ident)}();
                return;
            default:
                trigger_error($this->Translate('Invalid Ident.'), E_USER_NOTICE);
                break;
        }
    }

    /**
     * Wird ausgeführt wenn sich der Status vom Parent ändert.
     * Setzt das Ereignis 'Batterie schwach' bei einer neuen Verbindung zurück.
     *
     * @access protected
     * @param int $State Der neue Status der Parent-Instanz.
     */
    protected function IOChangeState(int $State): void
    {
        if ($State == IS_ACTIVE) {
            $this->SetValueBoolean(KodiVariables::LowBatteryEvent, false);
        }
        parent::IOChangeState($State);
    }

    /**
     * Dekodiert die empfangenen Events und Antworten auf 'GetProperties'.
     *
     * @access protected
     * @param string $Method RPC-Funktion ohne Namespace
     * @param mixed|object $KodiPayload Der zu dekodierende Datensatz als Objekt.
     */
    protected function Decode(string $Method, mixed $KodiPayload): void
    {
        switch ($Method) {
            case 'GetProperties':
                // Aktionen nur anbieten, wenn Kodi sie auf diesem System ausführen kann
                foreach (['canshutdown' => 'shutdown', 'canhibernate' => 'hibernate', 'cansuspend' => 'suspend', 'canreboot' => 'reboot'] as $Property => $Ident) {
                    if (!property_exists($KodiPayload, $Property)) {
                        continue;
                    }
                    $this->RegisterButton($Ident, (bool) $KodiPayload->{$Property});
                }
                break;
            case 'Power':
                $this->SetValueBoolean(KodiVariables::Power, $KodiPayload);
                break;
            case 'OnLowBattery':
                $this->SetValueBoolean(KodiVariables::LowBatteryEvent, true);
                break;
            case 'OnQuit':
            case 'OnRestart':
            case 'OnSleep':
                $this->SetValueBoolean(KodiVariables::Power, false);
                break;
            case 'OnWake':
                $this->SetValueBoolean(KodiVariables::Power, true);
                $this->SetValueBoolean(KodiVariables::LowBatteryEvent, false);
                break;
        }
    }

    ################## PRIVATE
    /**
     * Liest den String auf der Instanz-Eigenschaft MACAddress und konvertiert sie in ein bereinigtes Format.
     *
     * @access private
     * @return string Die bereinigte Adresse.
     */
    private function GetMac(): string
    {
        $Address = $this->ReadPropertyString(KodiProperties::MACAddress);
        $Address = str_replace('-', '', $Address);
        $Address = str_replace(':', '', $Address);
        if (strlen($Address) == 12) {
            return strtoupper($Address);
        }
        return '';
    }

    /**
     * Sendet ein Wake-on-LAN-Paket per UDP-Broadcast.
     *
     * @access private
     * @param string $mac Die MAC-Adresse des Geräts.
     * @return bool true, wenn das Paket gesendet wurde, sonst false.
     */
    private function WOLRequest(string $mac): bool
    {
        $this->SendDebug('SendWOL', $mac, 0);
        $ip = '255.255.255.255'; // Broadcast adresse
        $nic = fsockopen('udp://' . $ip, 9);
        if ($nic) {
            $packet = '';
            for ($i = 0; $i < 6; $i++) {
                $packet .= chr(0xFF);
            }
            for ($j = 0; $j < 16; $j++) {
                for ($k = 0; $k < 6; $k++) {
                    $str = substr($mac, $k * 2, 2);
                    $dec = hexdec($str);
                    $packet .= chr($dec);
                }
            }
            $this->SendDebug('SendWOL', $packet, 1);
            $ret = fwrite($nic, $packet);
            fclose($nic);
            if ($ret) {
                return true;
            }
        }
        return false;
    }

    /**
     * Legt die Statusvariable einer Aktion an bzw. aktualisiert ihre Bedienbarkeit.
     * Darstellung und Aktion gehören zusammen, weil es die Aufzählung nur für bedienbare Variablen gibt.
     *
     * @access private
     * @param string $Ident Ident der Statusvariable.
     * @param bool $Switchable True, wenn Kodi die Aktion auf diesem System ausführen kann.
     */
    private function RegisterButton(string $Ident, bool $Switchable): void
    {
        [$Name, $Position] = match ($Ident) {
            KodiVariables::Suspend           => ['Standby', 1],
            KodiVariables::Hibernate         => ['Hibernate', 2],
            KodiVariables::Reboot            => ['Reboot', 3],
            KodiVariables::Shutdown          => ['Shutdown', 4],
            KodiVariables::EjectOpticalDrive => ['Eject optical drive', 5]
        };
        $this->RegisterVariableInteger($Ident, $this->Translate($Name), KodiPresentations::Button($this->Translate('Execute'), $Switchable), $Position);
        if ($Switchable) {
            $this->EnableAction($Ident);
        } else {
            $this->DisableAction($Ident);
        }
    }
}
