<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';

use PHPUnit\Framework\TestCase;

/**
 * Fehler melden die Module per echo an den Aufrufer. trigger_error hängt bei Aufrufen aus Skripten zusätzlich
 * Datei und Zeile des Moduls an die Meldung und wird deshalb nicht verwendet.
 */
class ErrorOutputTest extends TestCase
{
    public function testModulesDoNotUseTriggerError(): void
    {
        $Files = array_merge(glob(__DIR__ . '/../*/module.php'), glob(__DIR__ . '/../libs/*.php'), glob(__DIR__ . '/../libs/tile/*.php'));
        $this->assertNotEmpty($Files);
        foreach ($Files as $File) {
            $Source = file_get_contents($File);
            $Name = basename(dirname($File)) . '/' . basename($File);
            $this->assertDoesNotMatchRegularExpression('/\btrigger_error\s*\(/', $Source, $Name . ' nutzt trigger_error');
            $this->assertStringNotContainsString('ModulErrorHandler', $Source, $Name . ' nutzt den früheren Fehler-Handler');
            // Ein @ unterdrückt keine Ausgabe per echo: eigene Funktionen laufen über Quiet(), Idents über FindIDForIdent()
            $Allowed = ($Name === 'libs/KodiClass.php') ? 1 : 0;
            $this->assertSame($Allowed, preg_match_all('/@\$this->\w+\(/', $Source), $Name . ' unterdrückt Meldungen mit @');
        }
    }

    /**
     * Eine Meldung des Splitters trifft beim Kind als PHP-Warnung ein und geht als reiner Text an den Aufrufer.
     */
    public function testSplitterMessageIsPlainOutput(): void
    {
        $Module = new class() extends KodiApplication {
            public function __construct()
            {
            }

            public function Translate(string $Text): string
            {
                return $Text;
            }

            public function CallSend(): mixed
            {
                return $this->Send(new Kodi_RPC_Data('Application', 'SetVolume', ['volume' => 500]));
            }

            protected function HasActiveParent(): bool
            {
                return true;
            }

            protected function SendDataToParent(string $Data): string
            {
                trigger_error('Error (-32602) on Application.SetVolume: Invalid params.' . PHP_EOL, E_USER_WARNING);
                return '';
            }

            protected function SendDebug(string $Message, mixed $Data, int $Format): bool
            {
                return true;
            }
        };
        $this->expectOutputString('Error (-32602) on Application.SetVolume: Invalid params.' . PHP_EOL);
        $this->assertNull($Module->CallSend());
    }

    /**
     * Die Fernbedienung meldet einen Fehler einer Taste nur einmal: Hat die Tastenfunktion schon eine Meldung
     * ausgegeben, folgt keine zweite. Ohne Meldung bleibt der allgemeine Text.
     */
    public function testRemoteReportsErrorOnlyOnce(): void
    {
        $Module = new class() extends KodiInput {
            public mixed $Answer = null;

            public function __construct()
            {
            }

            public function Translate(string $Text): string
            {
                return $Text;
            }

            public function CallAction(string $Ident, mixed $Value): void
            {
                $this->ActionHandler($Ident, $Value);
            }

            protected function SendDirect(Kodi_RPC_Data $KodiData): mixed
            {
                if ($this->Answer === null) {
                    echo 'Error (-32100) on Input.Left: Failed to execute method.' . PHP_EOL;
                }
                return $this->Answer;
            }
        };
        ob_start();
        $Module->CallAction('navremote', 1);
        $this->assertSame('Error (-32100) on Input.Left: Failed to execute method.' . PHP_EOL, ob_get_clean());

        $Module->Answer = 'Busy';
        ob_start();
        $Module->CallAction('navremote', 1);
        $this->assertSame('Error on execute action.' . PHP_EOL, ob_get_clean());

        $Module->Answer = 'OK';
        ob_start();
        $Module->CallAction('navremote', 1);
        $Module->CallAction('navremote', 99);
        $this->assertSame('Invalid Value.' . PHP_EOL, ob_get_clean());
    }

    public function testQuietDiscardsMessages(): void
    {
        IPS\Kernel::reset();
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/../library.json');
        $Instance = IPS\InstanceManager::getInstanceInterface(IPS_CreateInstance('{3AF936C4-9B31-48EC-84D8-A30F0BEF104C}'));
        $Quiet = new ReflectionMethod(KodiBase::class, 'Quiet');
        $this->expectOutputString('');
        $this->assertFalse($Quiet->invoke($Instance, static fn (): bool => $Instance->RequestState('unknown')));
    }

    public function testErrorIsPlainOutput(): void
    {
        IPS\Kernel::reset();
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/../library.json');
        $Id = IPS_CreateInstance('{3AF936C4-9B31-48EC-84D8-A30F0BEF104C}');
        $this->expectOutputString(IPS\InstanceManager::getInstanceInterface($Id)->Translate('Property not found.') . PHP_EOL);
        $this->assertFalse(KODIAPP_RequestState($Id, 'unknown'));
    }
}
