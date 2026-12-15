<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests der Instanz-Kacheln (HTML-SDK): gemeinsamer Unterbau und Kachel der Playlist.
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
        $this->Id = IPS_CreateInstance(self::PlaylistGUID);
        $this->Instance = IPS\InstanceManager::getInstanceInterface($this->Id);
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

    /**
     * Ruft eine geschützte Methode der Instanz auf.
     */
    private function call(string $Method, mixed ...$Arguments): mixed
    {
        return (new ReflectionMethod($this->Instance, $Method))->invoke($this->Instance, ...$Arguments);
    }
}
