<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';

use PHPUnit\Framework\TestCase;

/**
 * Tests der Fehlermeldung des Splitters bei nicht erreichbarem Kodi (mit den Symcon-Stubs).
 * Wer „Übernehmen“ auslöst, erhält die Meldung als Ausgabe. Beim Kernelstart gibt es keinen Aufrufer,
 * dort steht sie nur im Log (und nicht als Fehler).
 * Der Client Socket hat keinen Host, CheckPort schlägt daher ohne Netzwerkzugriff fehl.
 */
class SplitterKernelStartTest extends TestCase
{
    private const SplitterGUID = '{D2F106B5-4473-4C19-A48F-812E8BAA316C}';
    private const ClientSocketGUID = '{3CFF0FD9-E306-41DB-9B5A-9D06D38576C3}';
    private const NoConnection = 'Could not connect to JSON-RPC TCP-Server.';

    private int $Id;
    private object $Instance;

    protected function setUp(): void
    {
        IPS\Kernel::reset();
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/../library.json');
        IPS\ModuleLoader::loadSingleModule(__DIR__ . '/fixtures/ClientSocket', '{FFE8F225-A566-42A0-AABB-46CCB12CAB3B}');
        $IoId = IPS_CreateInstance(self::ClientSocketGUID);
        $this->Id = IPS_CreateInstance(self::SplitterGUID);
        IPS_ConnectInstance($this->Id, $IoId);
        IPS_SetProperty($this->Id, 'Open', true);
        $this->Instance = IPS\InstanceManager::getInstanceInterface($this->Id);
    }

    public function testApplyChangesReportsToCaller(): void
    {
        $this->expectOutputString(self::NoConnection . PHP_EOL);
        IPS_ApplyChanges($this->Id);
        $this->assertSame([], $this->logged());
    }

    public function testKernelStartWithoutWatchdogLogsWarning(): void
    {
        $this->expectOutputString('');
        $this->kernelStarted();
        $this->assertSame([KL_WARNING], $this->logged());
    }

    public function testKernelStartWithWatchdogLogsNotify(): void
    {
        IPS_SetProperty($this->Id, 'Watchdog', true);
        $this->expectOutputString('');
        $this->kernelStarted();
        $this->assertSame([KL_NOTIFY], $this->logged());
    }

    /**
     * Modul neu geladen, vorher keine Verbindung: Der Fehlschlag ist in Ordnung und wird nirgends gemeldet.
     */
    public function testReloadWithoutConnectionIsQuiet(): void
    {
        $this->expectOutputString(self::NoConnection . PHP_EOL);
        IPS\InstanceManager::setStatus(IPS_GetInstance($this->Id)['ConnectionID'], IS_INACTIVE);
        $this->reloaded();
        $this->assertSame([], $this->logged());
        // Danach erhält der Aufrufer die Meldung wieder
        IPS_ApplyChanges($this->Id);
    }

    /**
     * Modul neu geladen, vorher verbunden: Ein Fehlschlag ist ein echter Fehler.
     */
    public function testReloadWithLostConnectionReportsError(): void
    {
        IPS\InstanceManager::setStatus(IPS_GetInstance($this->Id)['ConnectionID'], IS_ACTIVE);
        $this->expectOutputString(self::NoConnection . PHP_EOL);
        $this->reloaded();
    }

    public function testApplyChangesAfterKernelStartReportsAgain(): void
    {
        $this->kernelStarted();
        $this->expectOutputString(self::NoConnection . PHP_EOL);
        IPS_ApplyChanges($this->Id);
    }

    /**
     * Übernimmt die Konfiguration wie beim Kernelstart (Nachricht IPS_KERNELSTARTED).
     */
    private function kernelStarted(): void
    {
        $this->Instance->MessageSink(time(), 0, IPS_KERNELSTARTED, []);
    }

    /**
     * Übernimmt die Konfiguration wie nach dem Neuladen des Moduls.
     * Den Merker setzt Create, die Stubs erlauben aber keinen zweiten Aufruf davon.
     */
    private function reloaded(): void
    {
        $this->Instance->__set('FirstApply', true);
        $this->Instance->ApplyChanges();
    }

    /**
     * @return int[] Typen der Log-Meldungen „keine Verbindung“ des Splitters
     */
    private function logged(): array
    {
        $Types = [];
        foreach (IPS\LogServer::getLogMessages((string) $this->Id) as $Message) {
            if ($Message['Message'] == self::NoConnection) {
                $Types[] = $Message['Type'];
            }
        }
        return $Types;
    }
}
