<?php

declare(strict_types=1);

namespace KodiBase;

/**
 * Instanz-Kachel für die Kachel-Visualisierung (HTML-SDK).
 *
 * Gemeinsamer Unterbau aller Kacheln der Library: `libs/tile/tile.html` (Gerüst), `tile.css` und `tile.js` (Bausteine)
 * sowie das Skript des Moduls (`tile.js` im Modulordner). Das Modul liefert seine Daten über `GetTileData()`;
 * die Kachel erhält sie beim Aufbau eingebettet und danach per `UpdateVisualizationValue` (`PushTile()`).
 * Bilder aus Kodi fordert die Kachel einzeln per `requestAction` an und erhält sie ebenfalls per `UpdateVisualizationValue`.
 * Damit läuft alles über die angemeldete Kachel-Visualisierung, ein WebHook ist nicht nötig.
 *
 * @project       KodiBase
 * @file          KodiTile.php
 * @package       Kodi
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       3.50
 */
trait Tile
{
    /**
     * Flags für JSON, das in eine Script-Umgebung der Kachel eingebettet wird.
     */
    private static int $TileJsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE;

    /**
     * Texte der gemeinsamen Bausteine (tile.js).
     *
     * @var string[]
     */
    private static array $TileCoreTexts = ['Entries', 'All', 'Search', 'Cancel', 'OK'];

    /**
     * Interne Funktion des SDK.
     * Liefert die Kachel mit den aktuellen Daten.
     *
     * @access public
     * @return string Das HTML der Kachel.
     */
    public function GetVisualizationTile(): string
    {
        $Texts = [];
        foreach (array_merge(self::$TileCoreTexts, $this->GetTileTextKeys()) as $Text) {
            $Texts[$Text] = $this->Translate($Text);
        }
        $Config = [
            'instance' => $this->InstanceID,
            'texts'    => $Texts,
            'data'     => $this->GetTileData()
        ];
        $Dir = __DIR__ . '/tile/';
        return strtr((string) file_get_contents($Dir . 'tile.html'), [
            '/*CONFIG*/null' => json_encode($Config, self::$TileJsonFlags),
            '/*STYLE*/'      => (string) file_get_contents($Dir . 'tile.css'),
            '/*CORE*/'       => (string) file_get_contents($Dir . 'tile.js'),
            '/*MODULE*/'     => $this->GetTileScript()
        ]);
    }

    /**
     * Daten des Moduls für die Kachel.
     *
     * @access protected
     * @return array Die Daten der Kachel.
     */
    abstract protected function GetTileData(): array;

    /**
     * Englische Texte des Modulskripts (Schlüssel für translate() der Kachel, Rückfall ohne Visu).
     *
     * @access protected
     * @return string[]
     */
    abstract protected function GetTileTextKeys(): array;

    /**
     * Skript der Kachel nach den gemeinsamen Bausteinen.
     *
     * @access protected
     * @return string
     */
    protected function GetTileScript(): string
    {
        return $this->GetTileModuleScript();
    }

    /**
     * Liest das Skript `tile.js` aus dem Ordner des Moduls.
     *
     * @access protected
     * @return string
     */
    protected function GetTileModuleScript(): string
    {
        return (string) file_get_contents(dirname((new \ReflectionClass($this))->getFileName()) . '/tile.js');
    }

    /**
     * Meldet die Instanz als Kachel an. Aus ApplyChanges aufrufen.
     * Maximiert erscheint die Kachel erst ab Symcon 9.1, davor nur im Raster.
     *
     * @access protected
     */
    protected function RegisterTile(): void
    {
        $this->SetVisualizationType(defined('INSTANCE_VISUALIZATION_TYPE_HTML_FULLSCREEN') ? \KodiTileTypes::HTMLFullscreen : \KodiTileTypes::HTML);
    }

    /**
     * Sendet die aktuellen Daten an die Kachel.
     *
     * @access protected
     */
    protected function PushTile(): void
    {
        $this->PushTileMessage(['type' => 'state', 'data' => $this->GetTileData()]);
    }

    /**
     * Sendet eine Nachricht an die Kachel, z.B. eine kleine Änderung ohne die vollständigen Daten.
     *
     * @access protected
     * @param array $Message Nachricht mit dem Feld `type` (siehe handleMessage in tile.js).
     */
    protected function PushTileMessage(array $Message): void
    {
        $this->UpdateVisualizationValue(json_encode($Message, self::$TileJsonFlags));
    }

    /**
     * Prüft, ob die Statusvariable bedienbar ist: Sie hat eine Aktion und der Nutzer hat sie nicht deaktiviert.
     *
     * @access protected
     * @param string $Ident Ident der Statusvariable.
     * @return bool true, wenn die Kachel die Bedienung anbieten darf.
     */
    protected function IsTileVariableSwitchable(string $Ident): bool
    {
        $VariableId = @$this->GetIDForIdent($Ident);
        if (!$VariableId) {
            return false;
        }
        return HasAction($VariableId) && (IPS_GetVariable($VariableId)['VariableCustomAction'] != \KodiTileTypes::ActionDisabled);
    }

    /**
     * Kennung eines Bildes aus Kodi. Die Kachel fordert das Bild damit an, den Pfad in Kodi erhält sie nicht.
     *
     * @access protected
     * @param string $Path Pfad des Bildes in Kodi.
     * @return string Die Kennung des Bildes.
     */
    protected function GetTileImageId(string $Path): string
    {
        return substr(sha1($Path), 0, 16);
    }

    /**
     * Pfade aller Bilder in Kodi, welche die Kachel anfordern darf. Wird von den Modulen mit Bildern überschrieben.
     *
     * @access protected
     * @return string[]
     */
    protected function GetTileImagePaths(): array
    {
        return [];
    }

    /**
     * Pfad eines von der Kachel angeforderten Bildes.
     *
     * @access protected
     * @param mixed $Id Kennung des Bildes (siehe GetTileImageId).
     * @return string Pfad des Bildes in Kodi, leer wenn die Kachel dieses Bild nicht anfordern darf.
     */
    protected function GetTileImagePath(mixed $Id): string
    {
        foreach ($this->GetTileImagePaths() as $Path) {
            if ($this->GetTileImageId($Path) === $Id) {
                return $Path;
            }
        }
        return '';
    }

    /**
     * Sendet ein von der Kachel angefordertes Bild. Fehlt das Bild, erhält die Kachel einen leeren Text und behält das Symbol.
     *
     * @access protected
     * @param mixed $Id Kennung des Bildes (siehe GetTileImageId).
     */
    protected function SendTileImage(mixed $Id): void
    {
        $Path = $this->GetTileImagePath($Id);
        if ($Path !== '') {
            $this->PushTileMessage(['type' => 'image', 'id' => $Id, 'data' => $this->GetTileImageData($Path)]);
            return;
        }
        // Die Kachel kann eine ältere Liste zeigen, das ist kein Fehler
        $this->SendDebug('TileImage', 'unknown image', 0);
    }

    /**
     * Liest ein Bild aus Kodi und wandelt es in eine Data-URI.
     *
     * @access private
     * @param string $Path Pfad des Bildes in Kodi.
     * @return string Das Bild als Data-URI, leer wenn es kein Bild gibt.
     */
    private function GetTileImageData(string $Path): string
    {
        // Ein fehlendes Bild ist kein Fehler: Der Fehler-Handler aus RequestAction würde sonst trotz @ eine Meldung ausgeben
        set_error_handler(static fn (): bool => true);
        try {
            $Data = $this->GetThumbnail($Path, \KodiTileTypes::ImageSize, \KodiTileTypes::ImageSize);
            $Image = is_string($Data) ? imagecreatefromstring($Data) : false;
            if ($Image === false) {
                return '';
            }
            if (!function_exists('imagewebp')) {
                return 'data:image/png;base64,' . base64_encode($Data);
            }
            // WebP ist bei Fotos viel kleiner als PNG und kann trotzdem Transparenz (z.B. Senderlogos)
            imagepalettetotruecolor($Image);
            imagealphablending($Image, false);
            imagesavealpha($Image, true);
            ob_start();
            imagewebp($Image, null, 85);
            return 'data:image/webp;base64,' . base64_encode((string) ob_get_clean());
        } finally {
            restore_error_handler();
        }
    }
}
