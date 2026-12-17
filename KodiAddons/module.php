<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/KodiClass.php';  // diverse Klassen

/**
 * KodiAddons Klasse für den Namespace Addons der KODI-API.
 * Erweitert KodiBase.
 *
 * @project       KodiAddons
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
 * @property array $AddOnItemList Alle Properties eines Item
 * @property array $Multi_Addons Startbare Addons für die Kachel
 */
class KodiAddons extends KodiBase
{
    use \KodiBase\Tile;

    public const FormPanelDesign = 'HTMLDesign';

    /** Spalten der Addon-Tabelle: Schlüssel, Überschrift, Breite (em), sichtbar. */
    private const TableColumns = [
        ['Thumbnail', '', 100, true],
        ['Enabled', 'Active', 120, true],
        ['Name', 'Name', 200, true],
        ['Version', 'Version', 100, true],
        ['Summary', 'Summary', 400, true],
        ['Execute', 'Start', 100, true],
        ['Description', 'Description', 400, false],
        ['Path', 'Path', 100, false],
        ['Author', 'Author', 100, false],
        ['Disclaimer', 'Disclaimer', 100, false],
        ['Fanart', 'Fanart', 100, false],
        ['Broken', 'Broken', 50, false],
        ['Rating', 'Rating', 50, false],
        ['Type', 'Type', 100, false],
        ['Addonid', 'Addon ID', 200, false]
    ];

    /** Gemeinsamer Teil der Button-Styles. */
    private const ButtonBaseStyle = 'display:inline-block; margin:2px 0px 1px 3px; font-family:arial,sans-serif; font-size:17px; line-height:28px; border-color:transparent; border-style:solid; border-width:1px 0px; min-height:28px; padding:0px 10px; vertical-align:middle; background-image:linear-gradient(to bottom,rgba(0,0,0,0) 0,rgba(0,0,0,0.3) 28%,rgba(0,0,0,0.3) 100%);';

    /** CSS-Klassen der Buttons: isenabled/isdisabled = Zustand, doenabled/dodisabled = schalten, execute = ausführen. */
    private const TableButtons = [
        'isenabled'  => 'color:rgb(255,255,255); background-color:rgb(0,255,0); width:25%;',
        'isdisabled' => 'background-color:rgba(255,255,255,0.3); width:25%;',
        'doenabled'  => 'background-color:rgba(0,255,0,0.3); width:25%;',
        'dodisabled' => 'color:rgba(255,255,255,0.3); background-color:rgba(255,255,255,0.1); width:25%;',
        'execute'    => 'background-color:rgb(0,255,0); width:80%;'
    ];

    protected static $Namespace = 'Addons';
    protected static $Properties = [];
    protected static $AddOnItemList = [
        'name',
        'version',
        'summary',
        'description',
        'path',
        'author',
        'thumbnail',
        'disclaimer',
        'fanart',
        'dependencies',
        'broken',
        'extrainfo',
        'rating',
        'enabled'
    ];

    /**
     * Interne Funktion des SDK.
     *
     * @access public
     */
    public function Create(): void
    {
        parent::Create();
        $this->Multi_Addons = [];
        $this->RegisterPropertyBoolean(KodiProperties::ShowAddonlist, false);
        $this->RegisterPropertyInteger(KodiProperties::ThumbSize, 100);
        $this->RegisterTableProperties('', $this->GetDefaultAddonTable());
    }

    /**
     * Interne Funktion des SDK.
     * Überträgt das Design aus dem alten Konfigurations-Skript in die Eigenschaften und erhält die HTML-Box bestehender Instanzen.
     *
     * @access public
     * @param string $JSONData Die Konfiguration der Instanz als JSON-String.
     * @return string Die übernommene Konfiguration als JSON-String.
     */
    public function Migrate(string $JSONData): string
    {
        $Data = json_decode($JSONData);
        $Changed = $this->KeepHTMLBoxes($Data->configuration, KodiProperties::ShowAddonlist);
        if ($this->MigrateTableScript($Data->configuration, KodiProperties::AddonlistConfigScript, '', $this->GetDefaultAddonTable())) {
            $Changed = true;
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
        if ($this->ReadPropertyBoolean(KodiProperties::ShowAddonlist)) {
            $this->RegisterVariableString(KodiVariables::AddonList, $this->Translate('Addons'), KodiPresentations::HTML(), 1);
            $this->RegisterHook(KodiHooks::Addonlist . $this->InstanceID);
        } else {
            $this->UnregisterVariable(KodiVariables::AddonList);
            $this->UnregisterHook(KodiHooks::Addonlist . $this->InstanceID);
        }
        $this->RegisterTile();
        parent::ApplyChanges();
    }

    /**
     * Interne Funktion des SDK.
     *
     * @access public
     * @return string Das Konfigurationsformular als JSON-String.
     */
    public function GetConfigurationForm(): string
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        $Show = $this->ReadPropertyBoolean(KodiProperties::ShowAddonlist);
        $this->FillTableFormPanel($Form['elements'], self::FormPanelDesign, '', $Show, true);
        $Form['elements'][0]['items'][2]['visible'] = $Show;
        return json_encode($Form);
    }

    ################## PUBLIC
    /**
     * IPS-Instanz-Funktion '*_RequestState'. Frage eine oder mehrere Properties eines Namespace ab.
     *
     * @access public
     * @param string $Ident Enthält den Names des "properties" welches angefordert werden soll.
     * @return bool true bei erfolgreicher Ausführung, sonst false.
     */
    public function RequestState(string $Ident): bool
    {
        return $this->RefreshAddonlist();
    }

    /**
     * IPS-Instanz-Funktion 'KODIADDONS_ExecuteAddon'. Startet ein Addon
     *
     * @access public
     * @param string $AddonId Die Id des Addons (`addonid`) aus `KODIADDONS_GetAddons`.
     * @return bool true bei Erfolg oder false bei Fehler.
     */
    public function ExecuteAddon(string $AddonId): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->ExecuteAddon(['addonid' => $AddonId]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $ret === 'OK';
    }

    /**
     * IPS-Instanz-Funktion 'KODIADDONS_ExecuteAddonWait'. Startet ein Addon und wartet auf die Ausführung.
     *
     * @access public
     * @param string $AddonId Die Id des Addons (`addonid`) aus `KODIADDONS_GetAddons`.
     * @return bool true bei Erfolg oder false bei Fehler.
     */
    public function ExecuteAddonWait(string $AddonId): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->ExecuteAddon(['addonid' => $AddonId, 'wait' => true]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $ret === 'OK';
    }

    /**
     * IPS-Instanz-Funktion 'KODIADDONS_ExecuteAddonEx'. Startet ein Addon mit Parametern.
     *
     * @access public
     * @param string $AddonId Die Id des Addons (`addonid`) aus `KODIADDONS_GetAddons`.
     * @param string $Params Die zu übergebenden Parameter an das AddOn als JSON-String.
     * @return bool true bei Erfolg oder false bei Fehler.
     */
    public function ExecuteAddonEx(string $AddonId, string $Params): bool
    {
        $param = json_decode($Params, true);
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->ExecuteAddon(['addonid' => $AddonId, 'params' => $param]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $ret === 'OK';
    }

    /**
     * IPS-Instanz-Funktion 'KODIADDONS_ExecuteAddonExWait'. Startet ein Addon mit Parametern und wartet auf die Ausführung.
     *
     * @access public
     * @param string $AddonId Die Id des Addons (`addonid`) aus `KODIADDONS_GetAddons`.
     * @param string $Params Die zu übergebenden Parameter an das AddOn als JSON-String.
     * @return bool true bei Erfolg oder false bei Fehler.
     */
    public function ExecuteAddonExWait(string $AddonId, string $Params): bool
    {
        $param = json_decode($Params, true);
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->ExecuteAddon(['addonid' => $AddonId, 'params' => $param, 'wait' => true]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $ret === 'OK';
    }

    /**
     * IPS-Instanz-Funktion 'KODIADDONS_GetAddonDetails'. Liefert alle Details zu einem Addon.
     *
     * @access public
     * @param string $AddonId Die Id des Addons (`addonid`) aus `KODIADDONS_GetAddons`.
     * @return false|array Array mit den Eigenschaften des Addon oder false bei Fehler.
     */
    public function GetAddonDetails(string $AddonId): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetAddonDetails(['addonid' => $AddonId, 'properties' => static::$AddOnItemList]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        return $KodiData->ToArray($ret->addon);
    }

    /**
     * IPS-Instanz-Funktion 'KODIADDONS_GetAddons'. Liefert Informationen zu allen Addons.
     *
     * @access public
     * @return false|array Array mit den Eigenschaften der Addons oder false bei Fehler.
     */
    public function GetAddons(): false|array
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->GetAddons(['properties' => static::$AddOnItemList]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }

        if ($ret->limits->total > 0) {
            return $KodiData->ToArray($ret->addons);
        }
        return [];
    }

    /**
     * IPS-Instanz-Funktion 'KODIADDONS_SetAddonEnabled'. Aktiviert oder deaktiviert ein Addon und erneuert danach die Addon-Liste.
     *
     * @access public
     * @param string $AddonId Die Id des Addons (`addonid`) aus `KODIADDONS_GetAddons`.
     * @param bool $Value True zum aktivieren, false zum deaktivieren des Addon.
     * @return bool true bei Erfolg oder false bei Fehler.
     */
    public function SetAddonEnabled(string $AddonId, bool $Value): bool
    {
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->SetAddonEnabled(['addonid' => $AddonId, 'enabled' => $Value]);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        $this->RefreshAddonlist();
        return $ret === 'OK';
    }

    ################## DEPRECATED (Entfernung in Version 4.0)
    /**
     * IPS-Instanz-Funktion 'KODIADDONS_EnableAddon'.
     *
     * @access public
     * @param string $AddonId Die Id des Addons (`addonid`) aus `KODIADDONS_GetAddons`.
     * @param bool $Value true aktiviert das Addon, false deaktiviert es.
     * @deprecated 3.10 Wird in Version 4.0 entfernt, ersetzt durch KODIADDONS_SetAddonEnabled.
     * @return bool true bei Erfolg, sonst false.
     */
    public function EnableAddon(string $AddonId, bool $Value): bool
    {
        $this->DeprecatedFunction('KODIADDONS_EnableAddon', 'KODIADDONS_SetAddonEnabled');
        return $this->SetAddonEnabled($AddonId, $Value);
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
            case KodiProperties::ShowAddonlist:
                $this->UpdateFormField(self::FormPanelDesign, 'visible', (bool) $Value);
                $this->UpdateFormField('ThumbRow', 'visible', (bool) $Value);
                return;
            case KodiActions::TileReload:
                $this->PushTile();
                return;
            case KodiActions::TileImage:
                $this->SendTileImage($Value);
                return;
            case KodiActions::TileRefresh:
                $this->RefreshAddonlist();
                return;
            case KodiActions::TileStart:
                if ($this->IsTileAddon($Value)) {
                    $this->ExecuteAddon($Value);
                }
                return;
            case KodiActions::TileEnable:
                // JSON-Text [Addon-ID, Aktiv], RequestAction nimmt nur einfache Werte an
                $Request = is_string($Value) ? json_decode($Value, true) : null;
                if ($this->IsTileAddon($Request[0] ?? null)) {
                    $this->SetAddonEnabled($Request[0], (bool) ($Request[1] ?? false));
                }
                return;
            default:
                trigger_error($this->Translate('Invalid Ident.'), E_USER_NOTICE);
        }
    }

    ################## PRIVATE

    /**
     * Wird ausgeführt wenn sich der Status vom Parent ändert.
     * Erzeugt die Addon-Liste neu, sobald Kodi verbunden ist.
     *
     * @access protected
     * @param int $State Der neue Status der Parent-Instanz.
     */
    protected function IOChangeState(int $State): void
    {
        parent::IOChangeState($State);
        if (($State != IS_ACTIVE) || !$this->RefreshAddonlist()) {
            $this->PushTile();
        }
    }

    /**
     * Liefert die Daten für die Kachel (Aufbau siehe tile.js des Moduls).
     *
     * @access protected
     * @return array Die Daten der Kachel.
     */
    protected function GetTileData(): array
    {
        $Items = [];
        foreach ($this->Multi_Addons ?: [] as $Addon) {
            $Items[] = [
                'id'      => $Addon['addonid'],
                'name'    => $Addon['name'],
                'info'    => implode(' · ', array_filter([$Addon['version'], $Addon['summary']])),
                'enabled' => $Addon['enabled'],
                'img'     => $Addon['thumbnail'] == '' ? '' : $this->GetTileImageId($Addon['thumbnail'])
            ];
        }
        return [
            'online' => $this->HasActiveParent(),
            'items'  => $Items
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
        return ['Addons', 'Active', 'Inactive', 'Execute', 'No addons', 'No matches', 'Reload addons', 'Kodi unreachable'];
    }

    /**
     * Pfade der Bilder, welche die Kachel anfordern darf: nur die der angezeigten Addons.
     *
     * @access protected
     * @return string[]
     */
    protected function GetTileImagePaths(): array
    {
        return array_values(array_filter(array_column($this->Multi_Addons ?: [], 'thumbnail')));
    }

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
     * Filter die Liste der Addons.
     *
     * @access protected
     * @param array $Addon Array aller Addons
     * @return bool True für behalten, False für verwerfen.
     */
    protected function FilterAddons(array $Addon): bool
    {
        if (($Addon['type'] == 'xbmc.python.pluginsource') || ($Addon['type'] == 'xbmc.python.script')) {
            return true;
        }
        return false;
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
        if ((!isset($_GET['Addonid'])) || (!isset($_GET['Action'])) || (!isset($_GET['Secret']))) {
            echo $this->Translate('Bad Request');
            return;
        }
        $CalcSecret = base64_encode(sha1($this->WebHookSecret . '0' . $_GET['Addonid'], true));
        if ($CalcSecret != rawurldecode($_GET['Secret'])) {
            echo $this->Translate('Access denied');
            return;
        }

        switch ($_GET['Action']) {
            case 'Execute':
                if ($this->ExecuteAddon($_GET['Addonid']) === true) {
                    echo 'OK';
                }
                break;
            case 'Enable':
                if ($this->SetAddonEnabled($_GET['Addonid'], true) === true) {
                    echo 'OK';
                }
                break;
            case 'Disable':
                if ($this->SetAddonEnabled($_GET['Addonid'], false) === true) {
                    echo 'OK';
                }
                break;
            default:
                echo $this->Translate('Bad Request');
                break;
        }
    }

    /**
     * Erzeugt aus der Liste der Addons eine HTML-Tabelle für eine ~HTMLBox-Variable.
     *
     * @access private
     * @return bool False, wenn die Addons nicht gelesen werden konnten.
     */
    private function RefreshAddonlist(): bool
    {
        $AllAddons = $this->GetAddons();
        $Result = ($AllAddons !== false);
        if ($AllAddons === false) {
            $AllAddons = [];
        }
        $Data = array_filter($AllAddons, [$this, 'FilterAddons'], ARRAY_FILTER_USE_BOTH);
        if ($Result) {
            $Addons = [];
            foreach ($Data as $Addon) {
                $Addons[] = [
                    'addonid'   => (string) $Addon['addonid'],
                    'name'      => trim((string) ($Addon['name'] ?? '')) ?: (string) $Addon['addonid'],
                    'version'   => (string) ($Addon['version'] ?? ''),
                    'summary'   => trim((string) ($Addon['summary'] ?? '')),
                    'thumbnail' => (string) ($Addon['thumbnail'] ?? ''),
                    'enabled'   => (bool) ($Addon['enabled'] ?? false)
                ];
            }
            $this->Multi_Addons = $Addons;
            $this->PushTile();
        }
        if (!$this->ReadPropertyBoolean(KodiProperties::ShowAddonlist)) {
            return $Result;
        }
        $Config = $this->GetTableConfig('', true);

        $NewSecret = base64_encode(openssl_random_pseudo_bytes(12));
        $this->WebHookSecret = $NewSecret;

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
                        $CoverRAW = $this->GetThumbnail($Line['Thumbnail'], $this->ReadPropertyInteger(KodiProperties::ThumbSize), 0);
                        if ($CoverRAW === false) {
                            $Line['Thumbnail'] = '';
                        } else {
                            $Line['Thumbnail'] = '<img src="data:image/png;base64,' . base64_encode($CoverRAW) . '" />';
                        }
                    }
                }
                if (isset($Config['Columns']['Fanart']) && (($Line['Fanart'] ?? '') != '')) {
                    $CoverRAW = $this->GetThumbnail($Line['Fanart'], $this->ReadPropertyInteger(KodiProperties::ThumbSize), 0);
                    if ($CoverRAW === false) {
                        $Line['Fanart'] = '';
                    } else {
                        $Line['Fanart'] = '<img src="data:image/png;base64,' . base64_encode($CoverRAW) . '" />';
                    }
                }

                $Line['Enabled'] = $Line['Enabled'] == true ? '<div class="dodisabled" ' . $this->GetWebHookLink($Line['Addonid'], 'Disable', $NewSecret) . '>' . $this->Translate('Off') . '</div><div class="isenabled" ' . $this->GetWebHookLink($Line['Addonid'], 'Enable', $NewSecret) . '>' . $this->Translate('On') . '</div>' : '<div class="isdisabled" ' . $this->GetWebHookLink($Line['Addonid'], 'Disable', $NewSecret) . '>' . $this->Translate('Off') . '</div><div class="doenabled" ' . $this->GetWebHookLink($Line['Addonid'], 'Enable', $NewSecret) . '>' . $this->Translate('On') . '</div>';
                $Line['Execute'] = '<div class="execute" ' . $this->GetWebHookLink($Line['Addonid'], 'Execute', $NewSecret) . '>' . $this->Translate('Execute') . '</div>';

                $HTMLData .= $this->GetTableRow($Config, $pos % 2 ? \KodiBase\TableRow::Odd : \KodiBase\TableRow::Even, $Line);
                $pos++;
            }
        }
        $HTMLData .= $this->GetTableFooter();
        $this->SetValueString(KodiVariables::AddonList, $HTMLData);
        return $Result;
    }

    /**
     * Prüft, ob das Addon in der Kachel steht, sonst wird ein Fehler gemeldet.
     *
     * @access private
     * @param mixed $AddonId Die ID des Addons.
     * @return bool true, wenn das Addon bekannt ist.
     */
    private function IsTileAddon(mixed $AddonId): bool
    {
        if (is_string($AddonId) && in_array($AddonId, array_column($this->Multi_Addons ?: [], 'addonid'), true)) {
            return true;
        }
        trigger_error($this->Translate('Invalid Value.'), E_USER_NOTICE);
        return false;
    }

    /**
     * Liefert die Standardkonfiguration der Addon-Tabelle.
     *
     * @access private
     * @return array Konfiguration (Table, Columns, Rows, Buttons).
     */
    private function GetDefaultAddonTable(): array
    {
        $Buttons = [];
        foreach (self::TableButtons as $Class => $Style) {
            $Buttons[] = ['class' => $Class, 'style' => self::ButtonBaseStyle . ' ' . $Style];
        }
        return $this->GetDefaultTableConfig(self::TableColumns, false, $Buttons);
    }

    /**
     *  Erzeugt JS für einen Webhook-Request
     *
     * @access private
     * @param string $Addonid ID des Addon.
     * @param string $Action Die Aktion welche der Webhook auslösen soll.
     * @param string $NewSecret Das neue Webhook-Geheimnis; leer lässt es unverändert.
     * @return string JS-Code
     */
    private function GetWebHookLink(string $Addonid, string $Action, string $NewSecret): string
    {
        //return 'onclick="window.xhrGet' . $this->InstanceID . '({ url: \'hook/' . KodiHooks::Addonlist . $this->InstanceID . '?Addonid=' . $Addonid . '&Action=' . $Action . '\' })"';
        $LineSecret = rawurlencode(base64_encode(sha1($NewSecret . '0' . $Addonid, true)));
        return 'onclick="xhrGet' . $this->InstanceID . '({ url: \'hook/' . KodiHooks::Addonlist . $this->InstanceID . '?Addonid=' . $Addonid . '&Action=' . $Action . '&Secret=' . $LineSecret . '\' })"';
    }
}
