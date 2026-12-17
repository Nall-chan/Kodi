<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../KodiAudioLibrary/module.php';
require_once __DIR__ . '/../KodiPlayer/module.php';

/**
 * Ersetzt Kommunikation und Buffer der Module, damit die Tests ohne Kernel und Netzwerk auskommen.
 */
trait KodiFake
{
    public array $Calls = [];
    public \Closure $Answer;
    private array $Fake = [];

    public function __construct()
    {
    }

    public function __get(string $Name): mixed
    {
        return $this->Fake[$Name] ?? null;
    }

    public function __set(string $Name, mixed $Value): void
    {
        $this->Fake[$Name] = $Value;
    }

    public function Translate(string $Text): string
    {
        return $Text;
    }

    protected function SendDirect(Kodi_RPC_Data $KodiData): mixed
    {
        $Request = json_decode($KodiData->ToRawRPCJSONString(), true);
        $this->Calls[] = $Request['method'];
        return ($this->Answer)($Request['method'], $Request['params'] ?? []);
    }

    protected function Send(Kodi_RPC_Data $KodiData): mixed
    {
        return $this->SendDirect($KodiData);
    }

    protected function SendDebug(string $Message, mixed $Data, int $Format): bool
    {
        return true;
    }
}

class FakeAudioLibrary extends KodiAudioLibrary
{
    use KodiFake;
}

class FakePlayer extends KodiPlayer
{
    use KodiFake;

    public function CheckActive(): bool
    {
        return (new ReflectionMethod(KodiPlayer::class, 'getActivePlayer'))->invoke($this);
    }

    protected function SetValueInteger(string $Ident, int $Value): bool
    {
        return true;
    }
}

/**
 * Tests der Listenfunktionen bei großen Bibliotheken und der Meldungen des Players ohne Wiedergabe.
 */
class ListAndPlayerStateTest extends TestCase
{
    private array $Errors = [];

    protected function setUp(): void
    {
        $this->Errors = [];
        set_error_handler(function (int $No, string $Text): bool
        {
            $this->Errors[] = $Text;
            return true;
        }, E_USER_NOTICE);
    }

    protected function tearDown(): void
    {
        restore_error_handler();
    }

    public function testListIsReadInPages(): void
    {
        $Library = $this->library(1201, 10);
        $Songs = $Library->GetSongs();
        $this->assertSame(range(0, 1200), array_column($Songs, 'songid'));
        $this->assertCount(3, $Library->Calls);
        $this->assertSame([], $this->Errors);
    }

    public function testEmptyList(): void
    {
        $this->assertSame([], $this->library(0, 10)->GetSongs());
        $this->assertSame([], $this->Errors);
    }

    public function testHugeListStopsAfterFirstPage(): void
    {
        $Library = $this->library(35000, 900);
        $this->assertFalse($Library->GetSongs());
        $this->assertCount(1, $Library->Calls);
        $this->assertCount(1, $this->Errors);
        $this->assertStringContainsString('35000', $this->Errors[0]);
        $this->assertStringContainsString('KODIAUDIOLIB_GetSongsEx', $this->Errors[0]);
    }

    public function testSlightlyTooLargeList(): void
    {
        $Library = $this->library(1300, 900);
        $this->assertFalse($Library->GetSongs());
        $this->assertCount(1, $this->Errors);
    }

    public function testPageTooLarge(): void
    {
        $Library = $this->library(35000, 900);
        $this->assertCount(500, $Library->GetSongsEx(0, 500)['items']);
        $this->assertFalse($Library->GetSongsEx(0, 2000));
        $this->assertSame(['The page is too large. Please reduce the number of entries.'], $this->Errors);
    }

    /**
     * Jede genannte Funktion zum seitenweisen Lesen muss es geben.
     */
    public function testPageFunctionsExist(): void
    {
        foreach (['KodiAudioLibrary', 'KodiVideoLibrary'] as $Dir) {
            $Source = file_get_contents(__DIR__ . '/../' . $Dir . '/module.php');
            $Prefix = json_decode(file_get_contents(__DIR__ . '/../' . $Dir . '/module.json'), true)['prefix'];
            $this->assertGreaterThan(0, preg_match_all("/GetFullList\(.*'(\w+?)_(\w+)'\);/", $Source, $Matches));
            foreach ($Matches[2] as $Index => $Function) {
                $this->assertSame($Prefix, $Matches[1][$Index]);
                $this->assertStringContainsString('public function ' . $Function . '(int $Start, int $Count)', $Source);
            }
        }
    }

    public function testActivePlayerWithSeveralPlayers(): void
    {
        $Player = $this->player(2, [['playerid' => 0, 'type' => 'audio'], ['playerid' => 2, 'type' => 'picture']]);
        $this->assertTrue($Player->CheckActive());
        $this->assertFalse($this->player(1, [['playerid' => 0, 'type' => 'audio']])->CheckActive());
        $this->assertFalse($this->player(0, [])->CheckActive());
    }

    public function testSameMessageWithoutPlayback(): void
    {
        foreach (['Play', 'Pause', 'Stop'] as $Function) {
            $this->Errors = [];
            $Player = $this->player(0, []);
            $this->assertFalse($Player->$Function(), $Function);
            $this->assertSame(['Player not active'], $this->Errors, $Function);
            $this->assertNotContains('Player.Open', $Player->Calls);
        }
    }

    public function testPlayStartsPlaylist(): void
    {
        $Player = $this->player(0, [], 3);
        $this->assertTrue($Player->Play());
        $this->assertContains('Player.Open', $Player->Calls);
        $this->assertSame([], $this->Errors);
    }

    private function library(int $Total, int $Size): FakeAudioLibrary
    {
        $Library = new FakeAudioLibrary();
        $Library->Answer = function (string $Method, array $Params) use ($Total, $Size): object
        {
            $Songs = [];
            for ($Id = $Params['limits']['start']; $Id < min($Total, $Params['limits']['end']); $Id++) {
                $Songs[] = (object) ['songid' => $Id, 'label' => str_repeat('x', $Size)];
            }
            $Result = ['limits' => (object) ['total' => $Total]];
            if (count($Songs) > 0) {
                $Result['songs'] = $Songs;
            }
            return (object) $Result;
        };
        return $Library;
    }

    private function player(int $PlayerId, array $Active, int $PlaylistSize = 0): FakePlayer
    {
        $Player = new FakePlayer();
        $Player->PlayerId = $PlayerId;
        $Player->isActive = false;
        $Player->Answer = fn (string $Method): mixed => match ($Method) {
            'Player.GetActivePlayers' => array_map(fn (array $Entry): object => (object) $Entry, $Active),
            'Playlist.GetProperties'  => (object) ['size' => $PlaylistSize],
            default                   => 'OK'
        };
        return $Player;
    }
}
