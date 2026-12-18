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
