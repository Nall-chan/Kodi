<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/KodiClass.php';  // diverse Klassen

/**
 * KodiFavorites Klasse für den Namespace Favorites der KODI-API.
 * Erweitert KodiBase.
 *
 * @project       KodiFavorites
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
 * @property array $FavouriteItemList Alle Properties eines Favoriten
 * @property array $Multi_Favorites Favoriten für die Kachel
 */
class KodiFavorites extends KodiBase
{
    use \KodiBase\Tile;

    public const FormPanelDesign = 'HTMLDesign';

    /** Spalten der Favoriten-Tabelle: Schlüssel, Überschrift, Breite (em), sichtbar. */
    private const TableColumns = [
        ['Thumbnail', '', 100, true],
        ['Title', 'Name', 300, true],
        ['Path', 'Path', 600, true],
        ['Type', 'Type', 100, true]
    ];

    protected static $Namespace = 'Favourites';
    protected static $Properties = [];
    protected static $FavouriteItemList = [
        'window',
        'windowparameter',
        'thumbnail',
        'path'
    ];

    /**
     * Interne Funktion des SDK.
     *
     * @access public
     */
    public function Create(): void
    {
        parent::Create();
        $this->Multi_Favorites = [];
        $this->RegisterPropertyBoolean(KodiProperties::ShowFavlist, false);
        $this->RegisterPropertyInteger(KodiProperties::ThumbSize, 100);
        $this->RegisterTableProperties('', $this->GetDefaultTableConfig(self::TableColumns));
        $this->RegisterTimer(KodiTimers::RefreshFavs, 0, 'KODIFAV_RefreshFavoriteList(' . $this->InstanceID . ');');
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
        $Changed = $this->KeepHTMLBoxes($Data->configuration, KodiProperties::ShowFavlist);
        if ($this->MigrateTableScript($Data->configuration, KodiProperties::FavlistConfigScript, '', $this->GetDefaultTableConfig(self::TableColumns))) {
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
        $this->UnregisterScript('WebHookFavlist');

        if ($this->ReadPropertyBoolean(KodiProperties::ShowFavlist)) {
            $this->RegisterVariableString(KodiVariables::FavList, $this->Translate('Favorites'), KodiPresentations::HTML(), 1);
            $this->RegisterHook(KodiHooks::Favlist . $this->InstanceID);
        } else {
            $this->UnregisterVariable(KodiVariables::FavList);
            $this->UnregisterHook(KodiHooks::Favlist . $this->InstanceID);
        }
        $this->SetTimerInterval(KodiTimers::RefreshFavs, 15 * 60 * 1000);
        $this->RegisterTile();
        parent::ApplyChanges();
    }

    /**
     * GetConfigurationForm
     *
     * @access public
     * @return string
     */
    public function GetConfigurationForm(): string
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        $Show = $this->ReadPropertyBoolean(KodiProperties::ShowFavlist);
        $this->FillTableFormPanel($Form['elements'], self::FormPanelDesign, '', $Show);
        $Form['elements'][0]['items'][2]['visible'] = $Show;
        return json_encode($Form);
    }
    ################## PUBLIC
    /**
     * IPS-Instanz-Funktion 'KODIFAV_LoadFavoriteMedia'. Lädt einen Media-Favoriten.
     *
     * @access public
     * @param string $Path Der Pfad des Favoriten.
     * @return bool True bei Erfolg, sonst false.
     */
    public function LoadFavoriteMedia(string $Path): bool
    {
        $KodiData = new Kodi_RPC_Data('Player');
        $KodiData->Open(['item' => ['file' => $Path]]);
        $ret = $this->Send($KodiData);
        return $ret === 'OK';
    }

    /**
     * IPS-Instanz-Funktion 'KODIFAV_LoadFavoriteScript'. Startet einen Skript-Favoriten.
     *
     * @access public
     * @param string $Script Das Script des Favoriten.
     * @return bool True bei Erfolg, sonst false.
     */
    public function LoadFavoriteScript(string $Script): bool
    {
        $KodiData = new Kodi_RPC_Data('Addons');
        $KodiData->ExecuteAddon(['addonid' => $Script]);
        $ret = $this->SendDirect($KodiData);
        return $ret === 'OK';
    }

    /**
     * IPS-Instanz-Funktion 'KODIFAV_LoadFavoriteWindow'. Lädt einen Fenster-Favoriten.
     *
     * @access public
     * @param string $Window Das Ziel-Fenster des Favoriten.
     * @param string $WindowParameter Die Parameter für das Ziel-Fenster des Favoriten.
     * @return bool True bei Erfolg, sonst false.
     */
    public function LoadFavoriteWindow(string $Window, string $WindowParameter): bool
    {
        $KodiData = new Kodi_RPC_Data('GUI');
        if ($WindowParameter == '') {
            $KodiData->ActivateWindow(['window' => $Window]);
        } else {
            $KodiData->ActivateWindow(['window' => $Window, 'parameters' => [$WindowParameter]]);
        }
        $ret = $this->Send($KodiData);
        return $ret === 'OK';
    }

    /**
     * IPS-Instanz-Funktion 'KODIFAV_AddFavorite'. Legt einen Favoriten in Kodi an.
     * Achtung: Kodi schaltet um. Existiert der Favorit bereits, wird er entfernt.
     *
     * @access public
     * @param string $Title Name des Favoriten.
     * @param string $Type Typ des Favoriten: 'media', 'window', 'script' oder 'androidapp'.
     * @param string $Path Pfad zur Datei, ID des Skript-Addons bzw. der Android-App (Pflicht bei media, script, androidapp).
     * @param string $Window Ziel-Fenster (Pflicht bei window).
     * @param string $WindowParameter Parameter für das Fenster (optional, nur bei window).
     * @param string $Thumbnail Pfad zum Vorschaubild (optional).
     * @return bool True bei Erfolg, sonst false.
     */
    public function AddFavorite(string $Title, string $Type, string $Path, string $Window, string $WindowParameter, string $Thumbnail): bool
    {
        $Type = strtolower($Type);
        if (!in_array($Type, ['media', 'window', 'script', 'androidapp'], true)) {
            trigger_error($this->Translate('Type must be "media", "window", "script" or "androidapp".'), E_USER_NOTICE);
            return false;
        }
        if (trim($Title) === '') {
            trigger_error($this->Translate('Title must not be empty.'), E_USER_NOTICE);
            return false;
        }
        $Params = ['title' => $Title, 'type' => $Type];
        if ($Type == 'window') {
            if ($Window === '') {
                trigger_error($this->Translate('Window must not be empty.'), E_USER_NOTICE);
                return false;
            }
            $Params['window'] = $Window;
            if ($WindowParameter !== '') {
                $Params['windowparameter'] = $WindowParameter;
            }
        } else {
            if ($Path === '') {
                trigger_error($this->Translate('Path must not be empty.'), E_USER_NOTICE);
                return false;
            }
            $Params['path'] = $Path;
        }
        if ($Thumbnail !== '') {
            $Params['thumbnail'] = $Thumbnail;
        }
        $KodiData = new Kodi_RPC_Data(self::$Namespace);
        $KodiData->AddFavourite($Params);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret !== 'OK') {
            trigger_error($this->Translate('Error on add favorite.'), E_USER_NOTICE);
            return false;
        }
        $this->RefreshFavoriteList();
        return true;
    }

    /**
     * IPS-Instanz-Funktion 'KODIFAV_GetFavorites'. Liefert die Favoriten.
     *
     * @access public
     * @param string $Type Der Typ der zu suchenden Favoriten.
     *   enum["media"=Media, "window"=Fenster, "script"=Skript, "unknown"=Unbekannt]
     * @return false|array | bool Array mit den Daten oder false bei Fehlern.
     */
    public function GetFavorites(string $Type): false|array
    {
        $Type = strtolower($Type);
        if (!in_array($Type, ['all', 'media', 'window', 'script', 'unknown'])) {
            trigger_error($this->Translate('Type must be "all", "media", "window", "script" or "unknown".'), E_USER_NOTICE);
            return false;
        }
        $KodiData = new Kodi_RPC_Data(self::$Namespace);

        if ($Type == 'all') {
            $KodiData->GetFavourites(['properties' => static::$FavouriteItemList]);
        } else {
            $KodiData->GetFavourites(['type' => $Type, 'properties' => static::$FavouriteItemList]);
        }

        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return false;
        }
        if ($ret->limits->total > 0) {
            return $KodiData->ToArray($ret->favourites);
        }
        return [];
    }

    /**
     * IPS-Instanz-Funktion 'KODIFAV_RefreshFavoriteList'.
     * Liest die Favoriten aus Kodi und aktualisiert die Kachel sowie, falls aktiviert, die HTML-Tabelle (wird auch vom Timer aufgerufen).
     *
     * @access public
     * @return bool True bei Erfolg, sonst false.
     */
    public function RefreshFavoriteList(): bool
    {
        $AllFavs = $this->GetFavorites('all');
        if ($AllFavs === false) {
            return false;
        }
        $Data = array_filter($AllFavs, [$this, 'FilterFav'], ARRAY_FILTER_USE_BOTH);
        $this->Multi_Favorites = array_values($Data);
        $this->PushTile();
        if (!$this->ReadPropertyBoolean(KodiProperties::ShowFavlist)) {
            return true;
        }
        $Config = $this->GetTableConfig();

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
                if (!array_key_exists('Path', $Line)) {
                    if (array_key_exists('Windowparameter', $Line)) {
                        $Line['Path'] = $Line['Windowparameter'];
                    } else {
                        $Line['Path'] = '';
                    }
                }

                $HTMLData .= $this->GetTableRow($Config, $pos % 2 ? \KodiBase\TableRow::Odd : \KodiBase\TableRow::Even, $Line, $this->GetWebHookLink($Line, $NewSecret));
                $pos++;
            }
        }
        $HTMLData .= $this->GetTableFooter();
        $this->SetValueString(KodiVariables::FavList, $HTMLData);
        return true;
    }

    ################## DEPRECATED (Entfernung in Version 4.0)
    /**
     * IPS-Instanz-Funktion 'KODIFAV_LoadFavouriteMedia'.
     *
     * @access public
     * @param string $Path Der Pfad des Favoriten.
     * @deprecated 3.10 Wird in Version 4.0 entfernt, ersetzt durch KODIFAV_LoadFavoriteMedia.
     * @return bool true bei Erfolg, sonst false.
     */
    public function LoadFavouriteMedia(string $Path): bool
    {
        $this->DeprecatedFunction('KODIFAV_LoadFavouriteMedia', 'KODIFAV_LoadFavoriteMedia');
        return $this->LoadFavoriteMedia($Path);
    }

    /**
     * IPS-Instanz-Funktion 'KODIFAV_LoadFavouriteScript'.
     *
     * @access public
     * @param string $Script Das Skript des Favoriten.
     * @deprecated 3.10 Wird in Version 4.0 entfernt, ersetzt durch KODIFAV_LoadFavoriteScript.
     * @return bool true bei Erfolg, sonst false.
     */
    public function LoadFavouriteScript(string $Script): bool
    {
        $this->DeprecatedFunction('KODIFAV_LoadFavouriteScript', 'KODIFAV_LoadFavoriteScript');
        return $this->LoadFavoriteScript($Script);
    }

    /**
     * IPS-Instanz-Funktion 'KODIFAV_LoadFavouriteWindow'.
     *
     * @access public
     * @param string $Window Der Name des Fensters.
     * @param string $WindowParameter Der Parameter für das Fenster.
     * @deprecated 3.10 Wird in Version 4.0 entfernt, ersetzt durch KODIFAV_LoadFavoriteWindow.
     * @return bool true bei Erfolg, sonst false.
     */
    public function LoadFavouriteWindow(string $Window, string $WindowParameter): bool
    {
        $this->DeprecatedFunction('KODIFAV_LoadFavouriteWindow', 'KODIFAV_LoadFavoriteWindow');
        return $this->LoadFavoriteWindow($Window, $WindowParameter);
    }

    /**
     * IPS-Instanz-Funktion 'KODIFAV_GetFavourites'.
     *
     * @access public
     * @param string $Type Der Typ der Favoriten (media, script oder window).
     * @deprecated 3.10 Wird in Version 4.0 entfernt, ersetzt durch KODIFAV_GetFavorites.
     * @return array|false Liste der Favoriten oder false bei Fehler.
     */
    public function GetFavourites(string $Type): false|array
    {
        $this->DeprecatedFunction('KODIFAV_GetFavourites', 'KODIFAV_GetFavorites');
        return $this->GetFavorites($Type);
    }

    /**
     * IPS-Instanz-Funktion 'KODIFAV_RefreshFavouriteList'.
     *
     * @access public
     * @deprecated 3.10 Wird in Version 4.0 entfernt, ersetzt durch KODIFAV_RefreshFavoriteList.
     * @return bool true bei Erfolg, sonst false.
     */
    public function RefreshFavouriteList(): bool
    {
        $this->DeprecatedFunction('KODIFAV_RefreshFavouriteList', 'KODIFAV_RefreshFavoriteList');
        return $this->RefreshFavoriteList();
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
            case KodiProperties::ShowFavlist:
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
                $this->RefreshFavoriteList();
                return;
            case KodiActions::TileStart:
                $this->StartTileFavorite($Value);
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
        $this->SetTimerInterval(KodiTimers::RefreshFavs, 0);
        parent::IOChangeState($State);
        if ($State == IS_ACTIVE) {
            $this->SetTimerInterval(KodiTimers::RefreshFavs, 15 * 60 * 1000);
            if ($this->RefreshFavoriteList()) {
                return;
            }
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
        $Items = [];
        foreach ($this->Multi_Favorites ?: [] as $Favorite) {
            $Thumbnail = (string) ($Favorite['thumbnail'] ?? '');
            $Items[] = [
                'id'   => $this->GetTileFavoriteId($Favorite),
                'name' => (string) ($Favorite['title'] ?? ''),
                'type' => $Favorite['type'],
                'img'  => $Thumbnail == '' ? '' : $this->GetTileImageId($Thumbnail)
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
        return ['Favorites', 'Media', 'Windows', 'Scripts', 'No favorites', 'No matches', 'Reload favorites', 'Kodi unreachable'];
    }

    /**
     * Pfade der Bilder, welche die Kachel anfordern darf: nur die der Favoriten.
     *
     * @access protected
     * @return string[]
     */
    protected function GetTileImagePaths(): array
    {
        return array_values(array_filter(array_map('strval', array_column($this->Multi_Favorites ?: [], 'thumbnail'))));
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
    }

    /**
     * Filter die aktuell nicht unterstützten Favoriten aus.
     *
     * @access protected
     * @param array $Fav Array mit allen Favoriten.
     * @return bool True für behalten, False für verwerfen.
     */
    protected function FilterFav(array $Fav): bool
    {
        if (($Fav['type'] == 'window') || ($Fav['type'] == 'media') || ($Fav['type'] == 'script')) {
            return true;
        }
        return false;
    }

    /**
     * Verarbeitet Daten aus dem Webhook.
     *
     * @access protected
     * @global array $_GET
     */
    protected function ProcessHookdata(): void
    {
        if ((!isset($_GET['Type'])) || (!isset($_GET['Path'])) || (!isset($_GET['Secret']))) {
            echo $this->Translate('Bad Request');
            return;
        }
        $CalcSecret = base64_encode(sha1($this->WebHookSecret . '0' . $_GET['Path'], true));
        if ($CalcSecret != rawurldecode($_GET['Secret'])) {
            echo $this->Translate('Access denied');
            return;
        }
        $Path = rawurldecode($_GET['Path']);
        switch ($_GET['Type']) {
            case 'media':
                $this->SendDebug('media HOOK', $Path, 0);
                $KodiData = new Kodi_RPC_Data('Player');
                $KodiData->Open(['item' => ['file' => $Path]]);
                $ret = $this->Send($KodiData);
                $this->SendDebug('media HOOK', $ret, 0);
                echo $ret;
                break;
            case 'window':
                $this->SendDebug('window HOOK', $Path, 0);
                $KodiData = new Kodi_RPC_Data('GUI');
                $KodiData->ActivateWindow(['window' => $_GET['Window'], 'parameters' => [$Path]]);
                $ret = $this->Send($KodiData);
                $this->SendDebug('window HOOK', $ret, 0);
                echo $ret;
                break;
            case 'script':
                $this->SendDebug('script HOOK', $Path, 0);
                $KodiData = new Kodi_RPC_Data('Addons');
                $KodiData->ExecuteAddon(['addonid' => $Path]);
                $ret = $this->SendDirect($KodiData);
                $this->SendDebug('script HOOK', $ret, 0);
                echo $ret;
                break;
            case 'unknown':
                $this->SendDebug('unknown HOOK', $_GET, 0);
                echo $this->Translate('unknown Hook');
                break;
            default:
                echo $this->Translate('Bad Request');
                break;
        }
    }

    /**
     * Kennung eines Favoriten für die Kachel. Sie hängt am Inhalt und nicht an der Position in der Liste,
     * damit eine Kachel mit älterer Liste keinen falschen Favoriten startet.
     *
     * @access private
     * @param array $Favorite Der Favorit aus Kodi.
     * @return string Die Kennung.
     */
    private function GetTileFavoriteId(array $Favorite): string
    {
        return substr(sha1(serialize([
            $Favorite['type'],
            $Favorite['title'] ?? '',
            $Favorite['path'] ?? '',
            $Favorite['window'] ?? '',
            $Favorite['windowparameter'] ?? ''
        ])), 0, 16);
    }

    /**
     * Startet einen Favoriten aus der Kachel.
     *
     * @access private
     * @param mixed $Id Kennung des Favoriten.
     */
    private function StartTileFavorite(mixed $Id): void
    {
        foreach ($this->Multi_Favorites ?: [] as $Favorite) {
            if ($this->GetTileFavoriteId($Favorite) !== $Id) {
                continue;
            }
            switch ($Favorite['type']) {
                case 'media':
                    $this->LoadFavoriteMedia((string) ($Favorite['path'] ?? ''));
                    return;
                case 'window':
                    $this->LoadFavoriteWindow((string) ($Favorite['window'] ?? ''), (string) ($Favorite['windowparameter'] ?? ''));
                    return;
                case 'script':
                    $this->LoadFavoriteScript((string) ($Favorite['path'] ?? ''));
                    return;
            }
        }
        trigger_error($this->Translate('Invalid Value.'), E_USER_NOTICE);
    }

    /**
     * Liefert JS-Code für einen Webhook-Request.
     *
     * @access private
     * @param array $Data Daten des Favoriten.
     * @param string $NewSecret Das neue Webhook-Geheimnis; leer lässt es unverändert.
     * @return string JS-Code
     */
    private function GetWebHookLink(array $Data, string $NewSecret): string
    {
        $Extra = '';
        switch ($Data['Type']) {
            case 'media':
                $this->SendDebug('create media HOOK', $Data, 0);
                break;
            case 'window':
                $this->SendDebug('create window HOOK', $Data, 0);
                $Extra = '&Window=' . $Data['Window'];
                break;
            case 'script':
                $this->SendDebug('create script HOOK', $Data, 0);
                break;
            case 'unknown':
                $this->SendDebug('create unknown HOOK', $Data, 0);
                break;
            default:
                $this->SendDebug('create illegal HOOK', $Data, 0);
                return '';
        }
        $LineSecret = rawurlencode(base64_encode(sha1($NewSecret . '0' . $Data['Path'], true)));
        return 'onclick="xhrGet' . $this->InstanceID . '({ url: \'hook/' . KodiHooks::Favlist . $this->InstanceID . '?Type=' . $Data['Type'] . '&Path=' . rawurlencode($Data['Path']) . '&Secret=' . $LineSecret . $Extra . '\' })"';
    }
}
