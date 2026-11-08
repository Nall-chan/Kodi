<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';

use PHPUnit\Framework\TestCase;

/**
 * Tests der Stream-Zerlegung in KodiSplitter::ReceiveData (mit den Symcon-Stubs).
 * Events werden über die Debug-Meldung 'Receive Event Method' erkannt, Antworten
 * über den Puffer ReplyJSONData, der Rest-Stream über BufferIN.
 */
class SplitterStreamTest extends TestCase
{
    private const SplitterGUID = '{D2F106B5-4473-4C19-A48F-812E8BAA316C}';
    private const Play = '{"jsonrpc":"2.0","method":"Player.OnPlay","params":{"data":{"item":{"type":"song"}},"sender":"xbmc"}}';
    private const Pause = '{"jsonrpc":"2.0","method":"Player.OnPause","params":{"data":{},"sender":"xbmc"}}';
    private const Reply = '{"id":4711,"jsonrpc":"2.0","result":"OK"}';

    private int $Id;
    private object $Instance;

    protected function setUp(): void
    {
        IPS\Kernel::reset();
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/../library.json');
        $this->Id = IPS_CreateInstance(self::SplitterGUID);
        $this->Instance = IPS\InstanceManager::getInstanceInterface($this->Id);
    }

    public function testCompleteEvent(): void
    {
        $this->feed(self::Play);
        $this->assertSame(['Player.OnPlay'], $this->events());
        $this->assertSame('', $this->getBuffer('BufferIN'));
    }

    public function testCompleteResultIsQueued(): void
    {
        $this->feed(self::Reply);
        $Queue = $this->getBuffer('ReplyJSONData');
        $this->assertSame([4711], array_keys($Queue));
        $this->assertSame('OK', json_decode($Queue[4711])->Result);
        $this->assertSame([], $this->events());
    }

    public function testTwoMessagesInOnePacket(): void
    {
        $this->feed(self::Play . self::Pause);
        $this->assertSame(['Player.OnPlay', 'Player.OnPause'], $this->events());
        $this->assertSame('', $this->getBuffer('BufferIN'));
    }

    public function testEventAndResultInOnePacket(): void
    {
        $this->feed(self::Reply . self::Play);
        $this->assertSame(['Player.OnPlay'], $this->events());
        $this->assertSame([4711], array_keys($this->getBuffer('ReplyJSONData')));
    }

    public function testMessageSplitOverTwoPackets(): void
    {
        $Cut = 40;
        $this->feed(substr(self::Play, 0, $Cut));
        $this->assertSame([], $this->events());
        $this->assertSame(substr(self::Play, 0, $Cut), $this->getBuffer('BufferIN'));
        $this->feed(substr(self::Play, $Cut));
        $this->assertSame(['Player.OnPlay'], $this->events());
        $this->assertSame('', $this->getBuffer('BufferIN'));
    }

    public function testSplitInEveryPosition(): void
    {
        $Stream = self::Play . self::Pause;
        for ($Cut = 1; $Cut < strlen($Stream); $Cut++) {
            $this->setUp();
            $this->feed(substr($Stream, 0, $Cut));
            $this->feed(substr($Stream, $Cut));
            $this->assertSame(['Player.OnPlay', 'Player.OnPause'], $this->events(), 'Schnitt bei ' . $Cut);
            $this->assertSame('', $this->getBuffer('BufferIN'), 'Schnitt bei ' . $Cut);
        }
    }

    public function testCompleteMessageFollowedByPartial(): void
    {
        $this->feed(self::Play . substr(self::Pause, 0, 30));
        $this->assertSame(['Player.OnPlay'], $this->events());
        $this->assertSame(substr(self::Pause, 0, 30), $this->getBuffer('BufferIN'));
        $this->feed(substr(self::Pause, 30));
        $this->assertSame(['Player.OnPlay', 'Player.OnPause'], $this->events());
    }

    public function testEmptyFragment(): void
    {
        $this->feed('');
        $this->assertSame([], $this->events());
        $this->assertSame('', $this->getBuffer('BufferIN'));
        $this->feed(self::Play);
        $this->assertSame(['Player.OnPlay'], $this->events());
    }

    public function testEmptyFragmentKeepsPartialMessage(): void
    {
        $this->feed(substr(self::Play, 0, 25));
        $this->feed('');
        $this->feed(substr(self::Play, 25));
        $this->assertSame(['Player.OnPlay'], $this->events());
    }

    public function testNestedObjectsAndBracesInStrings(): void
    {
        $Json = '{"jsonrpc":"2.0","method":"Player.OnPlay","params":{"data":{"item":{"title":"a } b { c","extra":{"x":{"y":"}"}}}},"sender":"xbmc"}}';
        $this->assertNotNull(json_decode($Json));
        $this->feed($Json . self::Pause);
        $this->assertSame(['Player.OnPlay', 'Player.OnPause'], $this->events());
        // Gesplittet mitten in der verschachtelten Zeichenkette
        $this->setUp();
        $Cut = strpos($Json, 'b { c') + 2;
        $this->feed(substr($Json, 0, $Cut));
        $this->feed(substr($Json, $Cut));
        $this->assertSame(['Player.OnPlay'], $this->events());
    }

    public function testBraceSequenceInsideString(): void
    {
        // "}{" innerhalb einer Zeichenkette ist gültiges JSON und trennt keine Nachricht.
        $Json = '{"jsonrpc":"2.0","method":"Player.OnPlay","params":{"data":{"title":"a}{b"},"sender":"xbmc"}}';
        $this->feed($Json);
        $this->assertSame(['Player.OnPlay'], $this->events());
    }

    public function testEscapedQuoteAndBackslashInsideString(): void
    {
        $Json = '{"jsonrpc":"2.0","method":"Player.OnPlay","params":{"data":{"title":"x\\\\\\"}{\\\\"},"sender":"xbmc"}}';
        $this->assertNotNull(json_decode($Json));
        $this->feed($Json . self::Pause);
        $this->assertSame(['Player.OnPlay', 'Player.OnPause'], $this->events());
    }

    public function testOtherNamespaceIsSkipped(): void
    {
        $this->feed('{"jsonrpc":"2.0","method":"Other.Something","params":{"data":{}}}' . self::Play);
        $this->assertSame(['Player.OnPlay'], $this->events());
    }

    public function testInvalidJsonBetweenValidMessages(): void
    {
        $this->feed(self::Play . '{broken}' . self::Pause);
        // Das fehlerhafte Fragment wird gemeldet, die gültigen Nachrichten bleiben erhalten.
        $this->assertSame(['Player.OnPlay', 'Player.OnPause'], $this->events());
        $this->assertGreaterThan(0, $this->skipped());
    }

    public function testGarbageIsDroppedAndDoesNotBlockFollowingMessages(): void
    {
        $this->feed('this is not json');
        $this->assertSame([], $this->events());
        $this->assertSame('', $this->getBuffer('BufferIN'));
        $this->feed(self::Play);
        $this->assertSame(['Player.OnPlay'], $this->events());
    }

    public function testOversizedFragmentIsDropped(): void
    {
        $this->feed('{"a":"' . str_repeat('x', 256 * 1024 + 10));
        $this->assertSame('', $this->getBuffer('BufferIN'));
        $this->feed(self::Play);
        $this->assertSame(['Player.OnPlay'], $this->events());
    }

    private function feed(string $Raw): void
    {
        $this->assertSame('', $this->Instance->ReceiveData(json_encode(['DataID' => '{018EF6B5-AB94-40C6-AA53-46943E824ACF}', 'Buffer' => bin2hex($Raw)])));
    }

    private function getBuffer(string $Name): mixed
    {
        $Method = new ReflectionMethod($this->Instance, 'GetBuffer');
        return unserialize($Method->invoke($this->Instance, $Name));
    }

    /**
     * @return string[] Methoden aller weitergeleiteten Events
     */
    private function events(): array
    {
        $Events = [];
        foreach (IPS\DebugServer::getDebugMessages($this->Id) as $Message) {
            if ($Message['Message'] == 'Receive Event Method') {
                $Events[] = $Message['Data'];
            }
        }
        return $Events;
    }

    private function skipped(): int
    {
        return count(array_filter(IPS\DebugServer::getDebugMessages($this->Id), fn ($M) => $M['Message'] == 'Skip error on receive'));
    }
}
