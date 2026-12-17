<?php

declare(strict_types=1);

namespace KodiBase;

/**
 * Instanz-Kachel zum Durchsuchen (Audio-Datenbank, Video-Datenbank, Dateien).
 *
 * Ergänzt den Trait Tile: Die Kachel fordert jede Ansicht seitenweise an (`TileBrowse`) und erhält sie als Nachricht `page`.
 * Alle geöffneten Kacheln einer Instanz erhalten jede Nachricht. Welche Ansicht offen ist, weiß deshalb nur die Kachel,
 * sie übernimmt nur Antworten auf ihre eigene Anfrage (Skript: `libs/tile/browser.js`).
 * Pfade in Kodi bleiben im Modul, die Kachel erhält dafür Kennungen (`RegisterTilePath`).
 *
 * @project       KodiBase
 * @file          KodiTileBrowser.php
 * @package       Kodi
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       3.50
 *
 * @property array $Multi_TilePaths Pfade in Kodi je Kennung, die zuletzt verwendeten am Ende
 * @property null|int $TileCount Anzahl für die kleinste Kachel, null = unbekannt
 * @property int $TileRevision Ändert sich, sobald offene Kacheln ihre Ansicht neu lesen müssen
 * @property bool $TileLibraryBusy Kodi sucht nach Inhalten oder bereinigt die Datenbank
 * @property bool $TileChanged Es gibt Änderungen, welche die Kacheln noch nicht kennen
 */
trait TileBrowser
{
    use Tile;
    use Semaphore;

    /**
     * Texte des gemeinsamen Skripts (browser.js).
     *
     * @var string[]
     */
    private static array $TileBrowserTexts = ['Back', 'Add to playlist', 'Reload', 'Loading …', 'Could not be loaded', 'No entries', 'No matches', 'Kodi unreachable', 'Play', 'Append', 'Entry', 'Episode', 'Episodes'];

    /**
     * Meldet Puffer und Timer an. Aus Create aufrufen.
     *
     * @access protected
     */
    protected function RegisterTileBrowser(): void
    {
        $this->Multi_TilePaths = [];
        $this->TileCount = null;
        $this->TileRevision = time();
        $this->TileLibraryBusy = false;
        $this->TileChanged = false;
        $this->RegisterTimer(\KodiTimers::TileChanged, 0, 'IPS_RequestAction(' . $this->InstanceID . ', \'' . \KodiTimers::TileChanged . '\', true);');
    }

    /**
     * Verarbeitet die Aktionen der Kachel. Aus ActionHandler aufrufen.
     *
     * @access protected
     * @param string $Ident Der Ident der Aktion.
     * @param mixed $Value Der Wert der Aktion.
     * @return bool true, wenn es eine Aktion der Kachel war.
     */
    protected function ProcessTileAction(string $Ident, mixed $Value): bool
    {
        switch ($Ident) {
            case \KodiActions::TileReload:
                $this->PushTile();
                return true;
            case \KodiActions::TileImage:
                $this->SendTileImage($Value);
                return true;
            case \KodiActions::TileBrowse:
                $this->SendTilePage($Value);
                return true;
            case \KodiActions::TileStart:
                $this->StartTileItem($Value);
                return true;
            case \KodiActions::TileQueue:
                $this->QueueTileItem($Value);
                return true;
            case \KodiTimers::TileChanged:
                $this->RefreshTileViews();
                return true;
        }
        return false;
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
        $this->TileLibraryBusy = false;
        if ($State == IS_ACTIVE) {
            $this->RefreshTileViews();
            return;
        }
        $this->SetTimerInterval(\KodiTimers::TileChanged, 0);
        $this->PushTile();
    }

    /**
     * Wertet die Ereignisse der Datenbanken aus. Kodi meldet jeden Eintrag einzeln; die Kacheln lesen ihre Ansicht deshalb
     * gesammelt und höchstens alle 10 Sekunden neu, während einer Suche oder Bereinigung erst nach deren Ende.
     *
     * @access protected
     * @param string $Method Das Ereignis ohne Namespace.
     */
    protected function ProcessTileLibraryEvent(string $Method): void
    {
        switch ($Method) {
            case 'OnScanStarted':
            case 'OnCleanStarted':
                $this->TileLibraryBusy = true;
                $this->SetTimerInterval(\KodiTimers::TileChanged, 0);
                break;
            case 'OnScanFinished':
            case 'OnCleanFinished':
                $this->TileLibraryBusy = false;
                if ($this->TileChanged) {
                    $this->StartTileChangedTimer();
                }
                break;
            case 'OnUpdate':
            case 'OnRemove':
            case 'OnRefresh':
                $this->TileChanged = true;
                if (!$this->TileLibraryBusy) {
                    $this->StartTileChangedTimer();
                }
                break;
        }
    }

    /**
     * Daten für die Kachel. Den Inhalt der Ansicht fordert die Kachel selbst an.
     *
     * @access protected
     * @return array Die Daten der Kachel.
     */
    protected function GetTileData(): array
    {
        return [
            'online' => $this->HasActiveParent(),
            'count'  => $this->TileCount,
            'rev'    => $this->TileRevision
        ];
    }

    /**
     * Skript der Kachel: gemeinsames Skript zum Durchsuchen und das des Moduls.
     *
     * @access protected
     * @return string
     */
    protected function GetTileScript(): string
    {
        return (string) file_get_contents(__DIR__ . '/tile/browser.js') . $this->GetTileModuleScript();
    }

    /**
     * Pfad eines Bildes, das in einer der letzten Ansichten vorkam.
     *
     * @access protected
     * @param mixed $Id Kennung des Bildes.
     * @return string Pfad in Kodi, leer wenn unbekannt.
     */
    protected function GetTileImagePath(mixed $Id): string
    {
        $Path = is_string($Id) ? $this->GetTilePath($Id) : '';
        return str_starts_with($Path, 'image://') ? $Path : '';
    }

    /**
     * Pfad in Kodi zu einer Kennung.
     *
     * @access protected
     * @param string $Id Die Kennung.
     * @return string Pfad in Kodi, leer wenn unbekannt (z.B. nach dem Neuladen des Moduls).
     */
    protected function GetTilePath(string $Id): string
    {
        return $this->GetTilePaths()[$Id] ?? '';
    }

    /**
     * Merkt sich Pfade aus Kodi und liefert ihre Kennungen.
     *
     * @access protected
     * @param string[] $Paths Pfade in Kodi, leere bleiben leer.
     * @return string[] Kennungen mit denselben Schlüsseln.
     */
    protected function RegisterTilePaths(array $Paths): array
    {
        $Ids = array_map(fn (string $Path): string => $Path === '' ? '' : $this->GetTileImageId($Path), $Paths);
        $New = [];
        foreach ($Ids as $Key => $Id) {
            if ($Id !== '') {
                $New[$Id] = $Paths[$Key];
            }
        }
        if ((count($New) > 0) && $this->lock(\KodiLocks::TilePaths)) {
            try {
                // Verwendete Einträge ans Ende, die ältesten entfallen
                $Known = array_diff_key($this->Multi_TilePaths ?: [], $New);
                $this->Multi_TilePaths = array_slice($Known + $New, -\KodiTileTypes::MaxPaths, null, true);
            } finally {
                $this->unlock(\KodiLocks::TilePaths);
            }
        }
        return $Ids;
    }

    /**
     * Liest eine Liste aus Kodi.
     *
     * @access protected
     * @param string $Method RPC-Methode im Namespace des Moduls.
     * @param string $ResultKey Schlüssel der Liste in der Antwort.
     * @param array $Params Parameter der Methode.
     * @return null|array Array mit 'total' (Gesamtzahl) und 'items' oder null bei Fehler.
     */
    protected function GetTileList(string $Method, string $ResultKey, array $Params): ?array
    {
        $KodiData = new \Kodi_RPC_Data(static::$Namespace, $Method, $Params);
        $ret = $this->SendDirect($KodiData);
        if (is_null($ret)) {
            return null;
        }
        return [
            'total' => (int) $ret->limits->total,
            'items' => property_exists($ret, $ResultKey) ? $KodiData->ToArray($ret->{$ResultKey}) : []
        ];
    }

    /**
     * Sucht in einer vollständig gelesenen Liste und liefert die gewünschte Seite.
     *
     * @access protected
     * @param array $Items Einträge für die Kachel, gesucht wird in Name (t) und Nebenzeile (s).
     * @param string $Query Suchtext, leer = alle.
     * @param int $Start Erster Eintrag.
     * @param int $Count Anzahl der Einträge.
     * @return array Array mit 'total' und 'items'.
     */
    protected function SliceTileItems(array $Items, string $Query, int $Start, int $Count): array
    {
        if ($Query !== '') {
            $Items = array_values(array_filter($Items, static fn (array $Item): bool => mb_stripos($Item['t'] . ' ' . ($Item['s'] ?? ''), $Query) !== false));
        }
        return ['total' => count($Items), 'items' => array_slice($Items, $Start, $Count)];
    }

    /**
     * Liefert eine Seite einer Ansicht.
     *
     * @access protected
     * @param string $View Die Ansicht.
     * @param string $Id Der geöffnete Eintrag, leer in der obersten Ebene.
     * @param string $Query Suchtext, leer = alle.
     * @param int $Start Erster Eintrag.
     * @param int $Count Anzahl der Einträge.
     * @return null|array|false Array mit 'total' und 'items', false bei unbekannter Ansicht, null bei einem bereits gemeldeten Fehler.
     *   Felder eines Eintrags: k Art, id, t Name; optional s Nebenzeile, d Dauer, no Nummer, n Anzahl der Episoden, h Überschrift,
     *   img Pfad des Bildes, open Ansicht beim Anklicken, queue an die Playlist anhängen möglich
     */
    abstract protected function GetTilePage(string $View, string $Id, string $Query, int $Start, int $Count): null|array|false;

    /**
     * Anzahl für die kleinste Kachel.
     *
     * @access protected
     * @return null|int Die Anzahl oder null bei Fehler.
     */
    abstract protected function GetTileTotal(): ?int;

    /**
     * Eintrag für Player.Open bzw. Playlist.Add.
     *
     * @access protected
     * @param string $Kind Art des Eintrags.
     * @param string $Id Kennung des Eintrags.
     * @param bool $Queue true zum Anhängen an die Playlist, false zum Starten der Wiedergabe.
     * @return null|array|false Array mit 'playlist' (ID der Playlist) und 'item', false bei unzulässigem Eintrag, null bei einem bereits gemeldeten Fehler.
     */
    abstract protected function GetTileItem(string $Kind, string $Id, bool $Queue): null|array|false;

    /**
     * Liest die Anzahl neu und lässt alle offenen Kacheln ihre Ansicht neu anfordern.
     *
     * @access private
     */
    private function RefreshTileViews(): void
    {
        $this->SetTimerInterval(\KodiTimers::TileChanged, 0);
        $this->TileChanged = false;
        $this->TileCount = $this->GetTileTotal() ?? $this->TileCount;
        $this->TileRevision = $this->TileRevision + 1;
        $this->PushTile();
    }

    /**
     * Startet die Wartezeit nach einer Änderung. Läuft sie schon, bleibt sie unverändert.
     *
     * @access private
     */
    private function StartTileChangedTimer(): void
    {
        if ($this->GetTimerInterval(\KodiTimers::TileChanged) == 0) {
            $this->SetTimerInterval(\KodiTimers::TileChanged, 10000);
        }
    }

    /**
     * Alle bekannten Pfade. Puffer dieser Größe sind geteilt und werden deshalb nur mit Sperre gelesen.
     *
     * @access private
     * @return array Pfade je Kennung.
     */
    private function GetTilePaths(): array
    {
        if (!$this->lock(\KodiLocks::TilePaths)) {
            return [];
        }
        try {
            return $this->Multi_TilePaths ?: [];
        } finally {
            $this->unlock(\KodiLocks::TilePaths);
        }
    }

    /**
     * Beantwortet die Anfrage der Kachel nach einer Seite. Die Antwort enthält die Anfrage, damit nur die richtige Kachel sie
     * übernimmt, und kommt auch bei einem Fehler.
     *
     * @access private
     * @param mixed $Value JSON-Text mit v Ansicht, id, q Suchtext, s erster Eintrag und n Anzahl.
     */
    private function SendTilePage(mixed $Value): void
    {
        $Request = is_string($Value) ? json_decode($Value, true) : null;
        if (!is_array($Request) || !is_string($Request['v'] ?? null) || !is_string($Request['id'] ?? null) || !is_string($Request['q'] ?? null) ||
            !is_int($Request['s'] ?? null) || !is_int($Request['n'] ?? null)) {
            trigger_error($this->Translate('Invalid Value.'), E_USER_NOTICE);
            return;
        }
        $Start = max(0, $Request['s']);
        $Count = max(1, min(\KodiTileTypes::MaxPage, $Request['n']));
        $Page = $this->GetTilePage($Request['v'], $Request['id'], trim($Request['q']), $Start, $Count);
        $Message = ['type' => 'page', 'v' => $Request['v'], 'id' => $Request['id'], 'q' => $Request['q'], 's' => $Request['s'], 'n' => $Request['n']];
        if (!is_array($Page)) {
            // Unbekannte Ansicht, z.B. ein Ordner nach dem Neuladen des Moduls: Die Kachel beginnt wieder oben
            $this->PushTileMessage($Message + [$Page === false ? 'gone' : 'error' => true]);
            return;
        }
        $Images = $this->RegisterTilePaths(array_map(static function (array $Item): string
        {
            $Path = (string) ($Item['img'] ?? '');
            return str_starts_with($Path, 'image://') ? $Path : '';
        }, $Page['items']));
        foreach ($Page['items'] as $Index => &$Item) {
            $Item['img'] = $Images[$Index];
        }
        unset($Item);
        $this->PushTileMessage($Message + ['total' => $Page['total'], 'items' => $Page['items']]);
    }

    /**
     * Startet die Wiedergabe eines Eintrags.
     *
     * @access private
     * @param mixed $Value JSON-Text [Art, Kennung].
     */
    private function StartTileItem(mixed $Value): void
    {
        $Item = $this->ReadTileItem($Value, false);
        if ($Item !== null) {
            $this->Send(new \Kodi_RPC_Data('Player', 'Open', ['item' => $Item['item']]));
        }
    }

    /**
     * Hängt einen Eintrag an die passende Playlist an.
     *
     * @access private
     * @param mixed $Value JSON-Text [Art, Kennung].
     */
    private function QueueTileItem(mixed $Value): void
    {
        $Item = $this->ReadTileItem($Value, true);
        if ($Item !== null) {
            $this->Send(new \Kodi_RPC_Data('Playlist', 'Add', ['playlistid' => $Item['playlist'], 'item' => $Item['item']]));
        }
    }

    /**
     * Prüft die Angabe der Kachel und liefert den Eintrag für Kodi.
     *
     * @access private
     * @param mixed $Value JSON-Text [Art, Kennung].
     * @param bool $Queue true zum Anhängen an die Playlist.
     * @return null|array Der Eintrag oder null, der Fehler ist dann gemeldet.
     */
    private function ReadTileItem(mixed $Value, bool $Queue): ?array
    {
        $Request = is_string($Value) ? json_decode($Value, true) : null;
        $Item = is_array($Request) && is_string($Request[0] ?? null) && is_string($Request[1] ?? null) ? $this->GetTileItem($Request[0], $Request[1], $Queue) : false;
        if ($Item === false) {
            trigger_error($this->Translate('Invalid Value.'), E_USER_NOTICE);
            return null;
        }
        return $Item;
    }
}
