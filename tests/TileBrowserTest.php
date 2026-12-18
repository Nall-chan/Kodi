<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Ersetzt in den Modulen mit Kachel zum Durchsuchen alles, was Symcon oder Kodi braucht.
 */
trait TileBrowserFake
{
    public array $Buffers = ['Multi_TilePaths' => [], 'TileCount' => null, 'TileRevision' => 1, 'TileLibraryBusy' => false, 'TileChanged' => false];
    public array $Timers = ['TileChanged' => 0];
    public array $Messages = [];
    public array $Requests = [];
    public array $Sent = [];
    public array $Answers = [];
    public int $Pushed = 0;

    public function __construct(int $InstanceID)
    {
        $this->InstanceID = $InstanceID;
    }

    public function __set(string $Name, mixed $Value): void
    {
        $this->Buffers[$Name] = $Value;
    }

    public function &__get(string $Name): mixed
    {
        return $this->Buffers[$Name];
    }

    public function Translate(string $Text): string
    {
        return $Text;
    }

    public function Action(string $Ident, mixed $Value): bool
    {
        return $this->ProcessTileAction($Ident, $Value);
    }

    public function Event(string $Method): void
    {
        $this->ProcessTileLibraryEvent($Method);
    }

    public function TextKeys(): array
    {
        return $this->GetTileTextKeys();
    }

    /** Fordert eine Seite an und liefert die Antwort. */
    public function Page(string $View, string $Id = '', string $Query = '', int $Start = 0, int $Count = 50): array
    {
        $this->Action('TileBrowse', json_encode(['v' => $View, 'id' => $Id, 'q' => $Query, 's' => $Start, 'n' => $Count]));
        return end($this->Messages);
    }

    protected function SendDirect(Kodi_RPC_Data $KodiData): mixed
    {
        $Request = json_decode($KodiData->ToRawRPCJSONString(), true);
        $this->Requests[] = [$Request['method'], $Request['params']];
        $Answer = $this->Answers[$Request['method']] ?? null;
        if ($Answer instanceof Closure) {
            $Answer = $Answer($Request['params']);
        }
        return $Answer === null ? null : json_decode(json_encode($Answer));
    }

    protected function Send(Kodi_RPC_Data $KodiData): mixed
    {
        $Request = json_decode($KodiData->ToRawRPCJSONString(), true);
        $this->Sent[] = [$Request['method'], $Request['params']];
        return 'OK';
    }

    protected function HasActiveParent(): bool
    {
        return true;
    }

    protected function SetTimerInterval(string $Ident, int $Milliseconds): bool
    {
        $this->Timers[$Ident] = $Milliseconds;
        return true;
    }

    protected function GetTimerInterval(string $Ident): int
    {
        return $this->Timers[$Ident];
    }

    protected function SendDebug(string $Message, mixed $Data, int $Format): bool
    {
        return true;
    }

    protected function PushTile(): void
    {
        $this->Pushed++;
    }

    protected function PushTileMessage(array $Message): void
    {
        $this->Messages[] = $Message;
    }
}

/**
 * Tests der Kacheln zum Durchsuchen von Audio-Datenbank, Video-Datenbank und Dateien.
 */
class TileBrowserTest extends TestCase
{
    /** Gemeldete Fehler */
    private array $Errors = [];

    public static function setUpBeforeClass(): void
    {
        IPS\Kernel::reset();
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/../library.json');
        // Lädt die Klassen der Module
        foreach (['{AA078FB4-30C1-4EF1-A2DE-5F957F58BDDC}', '{07943DF4-FAB9-454F-AA9E-702A5F9C9D57}', '{54827867-BB3B-4ACC-A453-7A8D4DC78130}'] as $GUID) {
            IPS_CreateInstance($GUID);
        }
    }

    protected function setUp(): void
    {
        ob_start(function (string $Buffer): string
        {
            if (trim($Buffer) !== '') {
                $this->Errors[] = trim($Buffer);
            }
            return '';
        }, 1);
    }

    protected function tearDown(): void
    {
        ob_end_clean();
    }

    public static function modules(): array
    {
        return ['Audio' => ['KodiAudioLibrary'], 'Video' => ['KodiVideoLibrary'], 'Dateien' => ['KodiFiles']];
    }

    #[DataProvider('modules')]
    public function testInvalidRequests(string $Module): void
    {
        $Tile = $this->createTile($Module);
        $Invalid = [1, '', '[]', '{"v":"artists"}', '{"v":1,"id":"","q":"","s":0,"n":50}', '{"v":"x","id":"","q":"","s":"0","n":50}'];
        foreach ($Invalid as $Value) {
            $Tile->Action('TileBrowse', $Value);
            $Tile->Action('TileStart', $Value);
            $Tile->Action('TileQueue', $Value);
        }
        $this->assertSame(array_fill(0, 3 * count($Invalid), 'Invalid Value.'), $this->Errors);
        $this->assertSame([], $Tile->Messages);
        $this->assertSame([], $Tile->Requests);
        $this->assertSame([], $Tile->Sent);
        $this->assertFalse($Tile->Action('unbekannt', 1));
    }

    #[DataProvider('modules')]
    public function testUnknownViewAndErrorAreAnswered(string $Module): void
    {
        $Tile = $this->createTile($Module);
        $this->assertSame(['type' => 'page', 'v' => 'x', 'id' => '', 'q' => ' a ', 's' => 0, 'n' => 50, 'gone' => true], $Tile->Page('x', '', ' a '));
        // Kodi antwortet nicht: Die Kachel darf nicht auf eine Antwort warten
        $View = ['KodiAudioLibrary' => 'artists', 'KodiVideoLibrary' => 'movies', 'KodiFiles' => 'video'][$Module];
        $this->assertTrue($Tile->Page($View)['error']);
    }

    public function testAudioLevels(): void
    {
        $Tile = $this->createTile('KodiAudioLibrary');
        $Tile->Answers = [
            'AudioLibrary.GetArtists' => ['limits' => ['total' => 378], 'artists' => [['artistid' => 7, 'label' => 'A', 'thumbnail' => 'image://a/']]],
            'AudioLibrary.GetAlbums'  => ['limits' => ['total' => 1], 'albums' => [['albumid' => 8, 'label' => 'B', 'displayartist' => 'A', 'year' => 1999, 'thumbnail' => '']]],
            'AudioLibrary.GetSongs'   => ['limits' => ['total' => 1], 'songs' => [['songid' => 9, 'label' => 'C', 'displayartist' => 'A', 'track' => 3, 'duration' => 61, 'thumbnail' => '']]]
        ];
        $Page = $Tile->Page('artists', '', 'a', 50, 50);
        $this->assertSame(378, $Page['total']);
        $this->assertSame(['start' => 50, 'end' => 100], $Tile->Requests[0][1]['limits']);
        $this->assertSame('a', $Tile->Requests[0][1]['filter']['value']);
        $this->assertSame(['artist', '7', 'artist'], [$Page['items'][0]['k'], $Page['items'][0]['id'], $Page['items'][0]['open']]);
        $this->assertSame(substr(sha1('image://a/'), 0, 16), $Page['items'][0]['img'], 'Die Kachel erhält nur die Kennung des Bildes');

        $Album = $Tile->Page('artist', '7')['items'][0];
        $this->assertSame(['album', '8', 'album'], [$Album['k'], $Album['id'], $Album['open']]);
        $Song = $Tile->Page('album', '8')['items'][0];
        $this->assertSame(['song', '9', 3, 61], [$Song['k'], $Song['id'], $Song['no'], $Song['d']]);
        $this->assertArrayNotHasKey('open', $Song);

        $Tile->Action('TileStart', '["song","9"]');
        $Tile->Action('TileQueue', '["artist","7"]');
        $this->assertSame([['Player.Open', ['item' => ['songid' => 9]]], ['Playlist.Add', ['playlistid' => 0, 'item' => ['artistid' => 7]]]], $Tile->Sent);
        $Tile->Action('TileStart', '["album","8"]');
        $Tile->Action('TileQueue', '["song","9 "]');
        $this->assertCount(2, $Tile->Sent);
        $this->assertSame(['Invalid Value.', 'Invalid Value.'], $this->Errors);
    }

    public function testPageSizeIsLimited(): void
    {
        $Tile = $this->createTile('KodiAudioLibrary');
        $Tile->Page('artists', '', '', -5, 100000);
        $this->assertSame(['start' => 0, 'end' => 500], $Tile->Requests[0][1]['limits']);
    }

    public function testVideoQueueAddsEpisodes(): void
    {
        $Tile = $this->createTile('KodiVideoLibrary');
        $Tile->Answers['VideoLibrary.GetEpisodes'] = ['limits' => ['total' => 2], 'episodes' => [['episodeid' => 4], ['episodeid' => 5]]];
        $Tile->Action('TileQueue', '["season","228.1"]');
        $this->assertSame([228, 1], [$Tile->Requests[0][1]['tvshowid'], $Tile->Requests[0][1]['season']]);
        $this->assertSame([['Playlist.Add', ['playlistid' => 1, 'item' => [['episodeid' => 4], ['episodeid' => 5]]]]], $Tile->Sent);
        $Tile->Action('TileStart', '["tvshow","228"]');
        $this->assertSame(['Invalid Value.'], $this->Errors, 'Eine Serie wird geöffnet, nicht gestartet');
    }

    public function testVideoPictures(): void
    {
        $Tile = $this->createTile('KodiVideoLibrary');
        $Tile->Answers = [
            'VideoLibrary.GetTVShows'  => ['limits' => ['total' => 1], 'tvshows' => [['tvshowid' => 1, 'label' => 'A', 'thumbnail' => '', 'art' => ['poster' => 'image://poster/']]]],
            'VideoLibrary.GetEpisodes' => ['limits' => ['total' => 1], 'episodes' => [['episodeid' => 2, 'label' => 'B', 'title' => 'B', 'thumbnail' => 'image://thumb/', 'art' => ['tvshow.poster' => 'image://poster/']]]]
        ];
        $this->assertSame(substr(sha1('image://poster/'), 0, 16), $Tile->Page('tvshows')['items'][0]['img'], 'Serien haben nur ein Poster');
        $this->assertContains('art', $Tile->Requests[0][1]['properties']);
        $this->assertSame(substr(sha1('image://thumb/'), 0, 16), $Tile->Page('season', '1.1')['items'][0]['img']);
    }

    public function testFilesKeepPathsInModule(): void
    {
        $Tile = $this->createTile('KodiFiles');
        $File = static fn (string $Name, string $Type): array => ['label' => $Name, 'file' => 'smb://server/Filme/' . $Name . ($Type == 'directory' ? '/' : ''), 'filetype' => $Type];
        $Tile->Answers = [
            'Files.GetSources'   => ['limits' => ['total' => 1], 'sources' => [['label' => 'Filme', 'file' => 'smb://server/Filme/']]],
            'Files.GetDirectory' => ['limits' => ['total' => 7], 'files' => [
                $File('a.nfo', 'file'), $File('b.MKV', 'file'), $File('.actors', 'directory'), $File('.git', 'directory'), $File('hack', 'directory'), $File('Thumbs.db', 'file'), $File('c.jpg', 'file')]]
        ];
        $Source = $Tile->Page('video')['items'][0];
        $this->assertFalse($Source['queue'], 'Ganze Quellen lassen sich nicht anhängen');
        $this->assertStringNotContainsString('smb', json_encode($Tile->Messages));

        $Page = $Tile->Page('folder', $Source['id']);
        $this->assertSame('files', $Tile->Requests[1][1]['media'], 'Mit video sucht Kodi zu jeder Datei in der Datenbank und blockiert');
        $this->assertSame(['hack', 'b.MKV'], array_column($Page['items'], 't'));
        $this->assertSame(2, $Page['total']);
        $this->assertStringNotContainsString('smb', json_encode($Tile->Messages));
        $this->assertSame(1, $Tile->Page('folder', $Source['id'], 'mkv')['total']);

        [$Folder, $Movie] = $Page['items'];
        $Tile->Action('TileStart', json_encode([$Movie['k'], $Movie['id']]));
        $Tile->Action('TileQueue', json_encode([$Folder['k'], $Folder['id']]));
        $this->assertSame(['item' => ['file' => 'smb://server/Filme/b.MKV']], $Tile->Sent[0][1]);
        $this->assertSame(['directory' => 'smb://server/Filme/hack/', 'recursive' => true, 'media' => 'video'], $Tile->Sent[1][1]['item']);

        // Pfade statt Kennungen nimmt das Modul nicht an, nach dem Neuladen sind die Kennungen unbekannt
        $Tile->Action('TileStart', '["video","video.smb://server/Filme/b.MKV"]');
        $Tile->Multi_TilePaths = [];
        $Tile->Action('TileStart', json_encode([$Movie['k'], $Movie['id']]));
        $this->assertCount(2, $Tile->Sent);
        $this->assertSame(['Invalid Value.', 'Invalid Value.'], $this->Errors);
        $this->assertTrue($Tile->Page('folder', $Source['id'])['gone']);
    }

    public function testPathsAreLimited(): void
    {
        $Tile = $this->createTile('KodiFiles');
        $Register = new ReflectionMethod($Tile, 'RegisterTilePaths');
        $First = $Register->invoke($Tile, ['a', 'b', '']);
        $this->assertSame('', $First[2]);
        $Register->invoke($Tile, array_map(static fn (int $Index): string => 'p' . $Index, range(1, 2999)));
        $this->assertCount(3000, $Tile->Multi_TilePaths);
        $this->assertArrayNotHasKey($First[0], $Tile->Multi_TilePaths, 'Der älteste Eintrag entfällt');
        $this->assertArrayHasKey($First[1], $Tile->Multi_TilePaths);
    }

    public function testChangesAreCollected(): void
    {
        $Tile = $this->createTile('KodiVideoLibrary');
        $Tile->Event('OnExport');
        $this->assertSame(0, $Tile->Timers['TileChanged']);
        $Tile->Event('OnUpdate');
        $this->assertSame(10000, $Tile->Timers['TileChanged']);
        // Läuft die Wartezeit, startet sie nicht neu: sonst käme bei ständigen Änderungen nie eine Aktualisierung
        $Tile->Timers['TileChanged'] = 9999;
        $Tile->Event('OnUpdate');
        $this->assertSame(9999, $Tile->Timers['TileChanged']);
        $this->assertSame(0, $Tile->Pushed);
        $Tile->Action('TileChanged', true);
        $this->assertSame([1, 2, 0, false], [$Tile->Pushed, $Tile->TileRevision, $Tile->Timers['TileChanged'], $Tile->TileChanged]);
    }

    public function testChangesWaitForEndOfScan(): void
    {
        $Tile = $this->createTile('KodiAudioLibrary');
        $Tile->Event('OnUpdate');
        $Tile->Event('OnScanStarted');
        $Tile->Event('OnUpdate');
        $this->assertSame(0, $Tile->Timers['TileChanged']);
        $Tile->Event('OnScanFinished');
        $this->assertSame(10000, $Tile->Timers['TileChanged']);

        $Tile = $this->createTile('KodiAudioLibrary');
        $Tile->Event('OnScanStarted');
        $Tile->Event('OnScanFinished');
        $this->assertSame(0, $Tile->Timers['TileChanged'], 'Suche ohne Änderung');
    }

    /**
     * Die Visu lädt die Kachel beim Maximieren und beim Zurück neu: Pfad, Suche und Scrollposition stehen in
     * sessionStorage und jede Änderung des Pfads wird gemerkt.
     */
    public function testViewIsKeptInSessionStorage(): void
    {
        $Js = file_get_contents(__DIR__ . '/../libs/tile/browser.js');
        $this->assertStringContainsString('sessionStorage.setItem(stateKey()', $Js);
        $this->assertStringContainsString('sessionStorage.getItem(stateKey()', $Js);
        $this->assertStringContainsString("'kodi.' + KODI.cfg.instance + '.browse.state'", $Js);
        $this->assertStringContainsString('stack = load(tabs) ||', $Js);
        // Reiter, Öffnen, Zurück, Pfad, Suche und jede Antwort des Moduls merken den Stand
        foreach (['tab', 'open', 'back', 'level'] as $Handler) {
            $this->assertMatchesRegularExpression('/KODI\.handlers\.' . $Handler . ' = [^;]*=> \{(?:(?!\n  \};).)*\bsave\(\);/s', $Js, $Handler);
        }
        $this->assertSame(6, preg_match_all('/^\s+save\(\);$/m', $Js));
        $this->assertStringContainsString('saving = setTimeout(save, 300)', $Js);
        // Die gemerkte Anzahl bestimmt die erste Anfrage, die Position wird erst mit den Einträgen gesetzt
        $this->assertStringContainsString('Math.max(PAGE, f.rows.length, f.want)', $Js);
        $this->assertStringContainsString('if (f.restore !== null && el && !f.stale && !f.pending)', $Js);
    }

    #[DataProvider('modules')]
    public function testTextsOfBrowser(string $Module): void
    {
        $Keys = $this->createTile($Module)->TextKeys();
        $Translations = json_decode(file_get_contents(__DIR__ . '/../' . $Module . '/locale.json'), true)['translations']['de'];
        foreach ($Keys as $Text) {
            $this->assertArrayHasKey($Text, $Translations);
        }
        preg_match_all("/\\bT\\((?:[^()']*\\? )?'([^']+)'(?: : '([^']+)')?\\)/", file_get_contents(__DIR__ . '/../libs/tile/browser.js'), $Matches);
        $Texts = array_filter(array_unique(array_merge($Matches[1], $Matches[2])));
        $this->assertContains('Entry', $Texts);
        foreach (array_diff($Texts, ['Entries']) as $Text) {
            $this->assertContains($Text, $Keys);
        }
    }

    private function createTile(string $Module): object
    {
        return match ($Module) {
            'KodiAudioLibrary' => new class(12345) extends KodiAudioLibrary {
                use TileBrowserFake;
            },
            'KodiVideoLibrary' => new class(12345) extends KodiVideoLibrary {
                use TileBrowserFake;
            },
            'KodiFiles' => new class(12345) extends KodiFiles {
                use TileBrowserFake;
            }
        };
    }
}
