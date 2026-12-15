<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/Validator.php';

class LibraryTest extends TestCaseSymconValidation
{
    public function testValidateLibrary(): void
    {
        $this->validateLibrary(__DIR__ . '/..');
    }

    public function testValidateConfigurator(): void
    {
        $this->validateModule(__DIR__ . '/../KodiConfigurator');
    }

    public function testValidateDiscovery(): void
    {
        $this->validateModule(__DIR__ . '/../KodiDiscovery');
    }

    public function testValidateSplitter(): void
    {
        $this->validateModule(__DIR__ . '/../KodiSplitter');
    }

    public function testValidateKodiAddons(): void
    {
        $this->validateModule(__DIR__ . '/../KodiAddons');
    }
    public function testValidateKodiApplication(): void
    {
        $this->validateModule(__DIR__ . '/../KodiApplication');
    }
    public function testValidateKodiAudioLibrary(): void
    {
        $this->validateModule(__DIR__ . '/../KodiAudioLibrary');
    }
    public function testValidateKodiFavorites(): void
    {
        $this->validateModule(__DIR__ . '/../KodiFavorites');
    }
    public function testValidateKodiFiles(): void
    {
        $this->validateModule(__DIR__ . '/../KodiFiles');
    }
    public function testValidateKodiGUI(): void
    {
        $this->validateModule(__DIR__ . '/../KodiGUI');
    }
    public function testValidateKodiInput(): void
    {
        $this->validateModule(__DIR__ . '/../KodiInput');
    }
    public function testValidateKodiPlayer(): void
    {
        $this->validateModule(__DIR__ . '/../KodiPlayer');
    }
    public function testValidateKodiPlaylist(): void
    {
        $this->validateModule(__DIR__ . '/../KodiPlaylist');
    }
    public function testValidateKodiPVR(): void
    {
        $this->validateModule(__DIR__ . '/../KodiPVR');
    }
    public function testValidateKodiSystem(): void
    {
        $this->validateModule(__DIR__ . '/../KodiSystem');
    }
    public function testValidateKodiSettings(): void
    {
        $this->validateModule(__DIR__ . '/../KodiSettings');
    }
    public function testValidateKodiVideoLibrary(): void
    {
        $this->validateModule(__DIR__ . '/../KodiVideoLibrary');
    }

    /**
     * Der Modulname ist übersetzt, Klasse und Ordner heißen gleich, ein Alias ist nicht nötig.
     */
    public function testModuleNames(): void
    {
        $Files = glob(__DIR__ . '/../*/module.json');
        $this->assertCount(16, $Files);
        foreach ($Files as $File) {
            $Folder = basename(dirname($File));
            $Module = json_decode(file_get_contents($File), true);
            $Locale = json_decode(file_get_contents(dirname($File) . '/locale.json'), true);
            $this->assertArrayHasKey($Module['name'], $Locale['translations']['de'], $Folder);
            $this->assertSame([], $Module['aliases'], $Folder);
            $this->assertSame($Folder, str_replace(' ', '', $Module['name']));
            $this->assertStringContainsString('class ' . $Folder . ' extends', file_get_contents(dirname($File) . '/module.php'));
        }
    }
}
