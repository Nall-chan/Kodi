<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests der Instanz-Kacheln (HTML-SDK): gemeinsamer Unterbau und Kacheln der Module.
 * Die Instanzen haben keinen Parent, es gibt daher keinen Netzwerkzugriff.
 */
class TileTest extends TestCase
{
    private const PlaylistGUID = '{7D73D0FF-0CC7-43D0-A196-0D6143E52756}';
    private const Items = [
        ['type' => 'song', 'title' => 'Eins', 'artist' => ['A', 'B'], 'album' => 'Album', 'duration' => 61, 'thumbnail' => 'image://one/'],
        ['type' => 'song', 'title' => 'Zwei </script>', 'artist' => [], 'albumartist' => ['C'], 'album' => '', 'duration' => 0, 'thumbnail' => 'image://one/'],
        ['type' => 'song', 'title' => 'Drei', 'artist' => [], 'album' => 'Album', 'duration' => 5, 'thumbnail' => '']
    ];

    private int $Id;
    private object $Instance;

    protected function setUp(): void
    {
        IPS\Kernel::reset();
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/../library.json');
        $this->createInstance(self::PlaylistGUID);
    }

    public function testPlaylistData(): void
    {
        $this->Instance->Multi_Playlist = self::Items;
        $Data = $this->call('GetTileData');
        $this->assertFalse($Data['online']);
        $this->assertTrue($Data['action']);
        $this->assertSame(0, $Data['position']);
        $this->assertSame(['t' => 'Eins', 's' => 'A, B · Album', 'd' => 61], $Data['items'][0]);
        $this->assertSame(['t' => 'Zwei </script>', 's' => 'C', 'd' => 0], $Data['items'][1]);
    }

    public function testVideoSubtitle(): void
    {
        IPS_SetProperty($this->Id, 'PlaylistID', 1);
        // Die Stubs übernehmen geänderte Eigenschaften erst in parent::ApplyChanges() (im Modul am Ende), Symcon schon vorher.
        IPS_ApplyChanges($this->Id);
        IPS_ApplyChanges($this->Id);
        $this->Instance->Multi_Playlist = [
            ['title' => 'Pilot', 'showtitle' => 'Serie', 'season' => 1, 'episode' => 2, 'runtime' => 100],
            ['title' => 'Film', 'showtitle' => '', 'season' => -1, 'episode' => -1, 'year' => 1999, 'runtime' => 200]
        ];
        $Items = $this->call('GetTileData')['items'];
        $this->assertSame('Serie · S01E02', $Items[0]['s']);
        $this->assertSame('1999', $Items[1]['s']);
        $this->assertSame(200, $Items[1]['d']);
    }

    public function testTileContainsDataAndScripts(): void
    {
        $this->Instance->Multi_Playlist = self::Items;
        $Html = $this->Instance->GetVisualizationTile();
        foreach (['/*CONFIG*/', '/*STYLE*/', '/*CORE*/', '/*MODULE*/'] as $Placeholder) {
            $this->assertStringNotContainsString($Placeholder, $Html);
        }
        $this->assertStringNotContainsString('Zwei </script>', $Html, 'Daten dürfen das Skript nicht beenden');
        $this->assertStringContainsString('Zwei \u003C/script\u003E', $Html);
    }

    public function testGoToRejectsUnknownEntries(): void
    {
        $this->Instance->Multi_Playlist = self::Items;
        $Message = $this->Instance->Translate('Invalid Value.') . PHP_EOL;
        $this->expectOutputString($Message . $Message . $Message);
        foreach ([3, -1, '1'] as $Value) {
            $this->Instance->RequestAction('TileGoTo', $Value);
        }
    }

    /**
     * Bilder laufen über die angemeldete Kachel-Visualisierung, nur Bilder der Instanz sind abrufbar.
     */
    public function testImagesOnlyFromInstance(): void
    {
        $Tile = new class() {
            use \KodiBase\Tile;
            public array $Messages = [];

            public function Request(mixed $Id): void
            {
                $this->SendTileImage($Id);
            }

            public function Id(string $Path): string
            {
                return $this->GetTileImageId($Path);
            }

            protected function GetTileData(): array
            {
                return [];
            }

            protected function GetTileTextKeys(): array
            {
                return [];
            }

            protected function GetTileImagePaths(): array
            {
                return ['image://one/', 'image://missing/'];
            }

            protected function GetThumbnail(string $Path, int $Width, int $Height): string|false
            {
                if ($Path !== 'image://one/') {
                    trigger_error('missing', E_USER_WARNING);
                    return false;
                }
                ob_start();
                imagepng(imagecreatetruecolor(4, 4));
                return ob_get_clean();
            }

            protected function PushTileMessage(array $Message): void
            {
                $this->Messages[] = $Message;
            }

            protected function SendDebug(string $Message, string $Data, int $Format): void
            {
            }
        };
        foreach ([$Tile->Id('image://one/'), $Tile->Id('image://missing/'), 'image://one/', $Tile->Id('image://other/'), 1] as $Id) {
            $Tile->Request($Id);
        }
        $this->assertCount(2, $Tile->Messages, 'Unbekannte Bilder werden nicht beantwortet');
        $this->assertMatchesRegularExpression('~^data:image/(webp|png);base64,.+~', $Tile->Messages[0]['data']);
        $this->assertSame('', $Tile->Messages[1]['data'], 'Fehlendes Bild ohne Fehlermeldung');
    }

    public function testFavorites(): void
    {
        $Favorites = [
            ['type' => 'window', 'title' => 'Serie', 'window' => 'videos', 'windowparameter' => 'videodb://tvshows/titles/1/', 'thumbnail' => 'smb://user:geheim@server/bild.jpg'],
            ['type' => 'media', 'title' => 'Radio', 'path' => 'plugin://radio/?id=1', 'thumbnail' => '']
        ];
        $this->createInstance('{DA2C90A2-3863-4454-9B07-FBD083420E10}');
        $this->Instance->Multi_Favorites = $Favorites;
        $Data = $this->call('GetTileData');
        $this->assertSame(['Serie', 'Radio'], array_column($Data['items'], 'name'));
        $this->assertSame(['window', 'media'], array_column($Data['items'], 'type'));
        $this->assertSame('', $Data['items'][1]['img']);
        $Html = $this->Instance->GetVisualizationTile();
        foreach (['geheim', 'videodb://', 'plugin://'] as $Path) {
            $this->assertStringNotContainsString($Path, $Html, 'Pfade bleiben im Modul');
        }

        // Die Kennung hängt nicht an der Position, damit eine ältere Kachel nichts Falsches startet
        $this->Instance->Multi_Favorites = array_reverse($Favorites);
        $this->assertSame(array_reverse(array_column($Data['items'], 'id')), array_column($this->call('GetTileData')['items'], 'id'));

        $Message = $this->Instance->Translate('Invalid Value.') . PHP_EOL;
        $this->expectOutputString($Message . $Message);
        foreach (['unbekannt', 0] as $Value) {
            $this->Instance->RequestAction('TileStart', $Value);
        }
    }

    public function testAddons(): void
    {
        $this->createInstance('{0731DD94-99E6-43D8-9BE3-2854B0C6EF24}');
        $this->Instance->Multi_Addons = [
            ['addonid' => 'plugin.a', 'name' => 'A', 'version' => '1.0', 'summary' => 'Text', 'thumbnail' => 'image://a/', 'enabled' => true],
            ['addonid' => 'plugin.b', 'name' => 'B', 'version' => '2.0', 'summary' => '', 'thumbnail' => '', 'enabled' => false]
        ];
        $Items = $this->call('GetTileData')['items'];
        $this->assertSame(['1.0 · Text', '2.0'], array_column($Items, 'info'));
        $this->assertSame([true, false], array_column($Items, 'enabled'));
        $this->assertSame(['image://a/'], $this->call('GetTileImagePaths'));

        // Nur Addons aus der Liste lassen sich starten und schalten
        $Message = $this->Instance->Translate('Invalid Value.') . PHP_EOL;
        $this->expectOutputString(str_repeat($Message, 5));
        $this->Instance->RequestAction('TileStart', 'plugin.c');
        foreach (['["plugin.c",true]', 'plugin.a', '[]', true] as $Value) {
            $this->Instance->RequestAction('TileEnable', $Value);
        }
    }

    public function testRemote(): void
    {
        $this->createInstance('{9F3BE8BB-4610-49F4-A41A-40E14F641F43}');
        $this->assertSame(['online' => false, 'pvr' => false, 'power' => false, 'input' => null], $this->call('GetTileData'));

        $this->call('Decode', 'OnInputRequested', (object) ['type' => 'keyboard', 'title' => 'Suche', 'value' => 'Alt']);
        $this->assertSame(['title' => 'Suche', 'type' => 'keyboard', 'value' => 'Alt'], $this->call('GetTileData')['input']);
        $this->assertTrue(GetValue(IPS_GetObjectIDByIdent('inputrequested', $this->Id)));
        $this->call('Decode', 'OnInputFinished', null);
        $this->assertNull($this->call('GetTileData')['input']);
        $this->assertFalse(GetValue(IPS_GetObjectIDByIdent('inputrequested', $this->Id)), 'Nach der Eingabe erwartet Kodi nichts mehr');

        // Ein vorhandenes Passwort erreicht die Kachel nicht
        $this->call('Decode', 'OnInputRequested', (object) ['type' => 'password', 'title' => 'Passwort', 'value' => 'geheim']);
        $this->assertSame('', $this->call('GetTileData')['input']['value']);
    }

    /**
     * Jede Taste der Kachel kennt das Modul; ohne Verbindung scheitert sie am fehlenden Parent und nicht am Wert.
     */
    public function testRemoteKeys(): void
    {
        $this->createInstance('{9F3BE8BB-4610-49F4-A41A-40E14F641F43}');
        preg_match_all("/\\bkey\\(d, '([a-z]+)'/", file_get_contents(__DIR__ . '/../KodiDeviceInput/tile.js'), $Matches);
        $Keys = array_unique($Matches[1]);
        $this->assertGreaterThan(20, count($Keys));
        $this->expectOutputString(str_repeat($this->Instance->Translate('Instance has no active parent.') . PHP_EOL, count($Keys)) .
            str_repeat($this->Instance->Translate('Invalid Value.') . PHP_EOL, 3) .
            $this->Instance->Translate('No Kodi System instance selected.') . PHP_EOL);
        $this->assertContains('power', $Keys);
        foreach ($Keys as $Key) {
            $this->Instance->RequestAction('TileKey', $Key);
        }
        $this->Instance->RequestAction('TileKey', 'reloadkeymaps');
        $this->Instance->RequestAction('TileKey', 1);
        $this->Instance->RequestAction('TileText', true);
        $this->Instance->RequestAction('TilePower', true);
    }

    /**
     * Zum Einschalten gilt nur eine Instanz vom Typ 'Kodi System'.
     */
    public function testRemotePowerInstance(): void
    {
        $SystemID = IPS_CreateInstance('{03E18A60-02FD-45E8-8A2C-1F8E247C92D0}');
        $this->createInstance('{9F3BE8BB-4610-49F4-A41A-40E14F641F43}');
        IPS_SetProperty($this->Id, 'SystemInstanceID', $this->Id);
        IPS_ApplyChanges($this->Id);
        $this->assertFalse($this->call('GetTileData')['power']);
        IPS_SetProperty($this->Id, 'SystemInstanceID', $SystemID);
        IPS_ApplyChanges($this->Id);
        $this->assertTrue($this->call('GetTileData')['power']);

        $Form = json_decode(file_get_contents(__DIR__ . '/../KodiDeviceInput/form.json'), true);
        $Field = array_column($Form['elements'], null, 'name')['SystemInstanceID'];
        $this->assertSame(['{03E18A60-02FD-45E8-8A2C-1F8E247C92D0}'], $Field['validModules']);
    }

    /**
     * Der Knopf zum Ausschalten der Instanz 'Kodi System' hat eingeschaltet.
     */
    public function testSystemFormPowerOff(): void
    {
        $Form = file_get_contents(__DIR__ . '/../KodiDeviceSystem/form.json');
        $this->assertSame(1, substr_count($Form, 'KODISYS_Power($id,true);'));
        $this->assertSame(1, substr_count($Form, 'KODISYS_Power($id,false);'));
    }

    /**
     * Läuft beim Verbinden schon eine Wiedergabe, meldet Kodi kein OnPlay; die Laufzeit muss trotzdem abgefragt werden.
     */
    public function testPlayerPollsRunningPlayback(): void
    {
        $this->createInstance('{BA014AD9-9568-4F12-BE31-17D37BFED06D}');
        $this->call('Decode', 'GetProperties', (object) ['speed' => 0]);
        $this->assertSame(0, $this->call('GetTimerInterval', 'PlayerStatus'));
        $this->call('Decode', 'GetProperties', (object) ['speed' => 1]);
        $this->assertSame(2000, $this->call('GetTimerInterval', 'PlayerStatus'));
    }

    /**
     * Die Playlists lesen beim Verbinden selbst neu ein. Ein OnClear des Splitters hat sie danach wieder geleert.
     */
    public function testSplitterClearsPlaylistsOnlyOnPowerOff(): void
    {
        $Source = file_get_contents(__DIR__ . '/../KodiSplitter/module.php');
        $this->assertSame(1, substr_count($Source, "'OnClear'"));
        $this->assertMatchesRegularExpression('/if \(\$value\) \{[^}]*return;\s*\}\s*foreach[^}]*OnClear/', $Source);
    }

    #[DataProvider('tileModules')]
    public function testTextsAreTranslated(string $Dir): void
    {
        $Translations = json_decode(file_get_contents($Dir . '/locale.json'), true)['translations']['de'];
        preg_match_all("/\\bT\\('([^']+)'\\)/", file_get_contents(__DIR__ . '/../libs/tile/tile.js') . file_get_contents($Dir . '/tile.js'), $Matches);
        $this->assertNotEmpty($Matches[1]);
        $Module = file_get_contents($Dir . '/module.php') . file_get_contents(__DIR__ . '/../libs/KodiTile.php');
        foreach (array_unique($Matches[1]) as $Text) {
            $this->assertArrayHasKey($Text, $Translations);
            $this->assertStringContainsString("'" . $Text . "'", $Module, 'Text fehlt in GetTileTextKeys');
        }
    }

    /**
     * Farben kommen aus der Visualisierung; feste Farben nur als Variablen in :root. color-scheme an der ganzen Seite
     * macht die Kachel im dunklen Design fast schwarz.
     */
    public function testStyleUsesOnlyVisualizationColors(): void
    {
        $Css = file_get_contents(__DIR__ . '/../libs/tile/tile.css');
        $Css = preg_replace('~/\*.*?\*/~s', '', $Css);
        $Rules = substr($Css, strpos($Css, '}') + 1);
        $this->assertDoesNotMatchRegularExpression('/(?<!box-shadow: 0 )(?<!\w)(color|background|border): *(#|rgb)/', $Rules);
        preg_match_all('/([^{}]+)\{[^{}]*color-scheme/', $Css, $Matches);
        $this->assertSame(['select, input'], array_map('trim', $Matches[1]));
    }

    public static function tileModules(): array
    {
        $Modules = [];
        foreach (glob(__DIR__ . '/../Kodi*/tile.js') as $File) {
            $Modules[basename(dirname($File))] = [dirname($File)];
        }
        return $Modules;
    }

    private function createInstance(string $GUID): void
    {
        $this->Id = IPS_CreateInstance($GUID);
        $this->Instance = IPS\InstanceManager::getInstanceInterface($this->Id);
    }

    /**
     * Ruft eine geschützte Methode der Instanz auf.
     */
    private function call(string $Method, mixed ...$Arguments): mixed
    {
        return (new ReflectionMethod($this->Instance, $Method))->invoke($this->Instance, ...$Arguments);
    }
}
