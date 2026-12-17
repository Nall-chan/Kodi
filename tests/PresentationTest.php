<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Prüft die Darstellungen der Statusvariablen gegen die Parameterlisten aus IPS_GetPresentation (tests/fixtures/presentations.json).
 * Unbekannte Parameter oder falsche Typen meldet Symcon erst beim Anlegen der Variable.
 */
class PresentationTest extends TestCase
{
    private array $Definitions = [];

    protected function setUp(): void
    {
        IPS\Kernel::reset();
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/../library.json');
        foreach (json_decode(file_get_contents(__DIR__ . '/fixtures/presentations.json'), true) as $Definition) {
            $this->Definitions[$Definition['id']] = $Definition;
        }
    }

    public static function modules(): array
    {
        return [
            'Application'  => ['KodiApplication', ['showExit' => true]],
            'AudioLibrary' => ['KodiAudioLibrary', ['showDoScan' => true, 'showDoClean' => true]],
            'VideoLibrary' => ['KodiVideoLibrary', ['showDoScan' => true, 'showDoClean' => true]],
            'PVR'          => ['KodiPVR', ['showDoScanning' => true]],
            'System'       => ['KodiSystem', []],
            'Input'        => ['KodiInput', ['showNavigationButtons' => true, 'showControlButtons' => true]],
            'Playlist'     => ['KodiPlaylist', []],
            'Audio-Player' => ['KodiPlayer', ['PlayerID' => 0, 'showTempo' => true]],
            'Video-Player' => ['KodiPlayer', ['PlayerID' => 1, 'showTempo' => true, 'showVideoStream' => true, 'showAudioDelay' => true, 'showViewMode' => true]],
            'Bild-Player'  => ['KodiPlayer', ['PlayerID' => 2]]
        ];
    }

    #[DataProvider('modules')]
    public function testVariablesUseValidPresentations(string $Dir, array $Properties): void
    {
        $Id = $this->createInstance($Dir, $Properties);
        $Count = 0;
        foreach (IPS_GetChildrenIDs($Id) as $ChildId) {
            if (!IPS_VariableExists($ChildId)) {
                continue;
            }
            $Variable = IPS_GetVariable($ChildId);
            $Presentation = $Variable['VariablePresentation'];
            $Ident = IPS_GetObject($ChildId)['ObjectIdent'];
            if (($Presentation['PRESENTATION'] ?? VARIABLE_PRESENTATION_LEGACY) == VARIABLE_PRESENTATION_LEGACY) {
                // Nur noch Systemprofile
                $this->assertMatchesRegularExpression('/^(~.*)?$/', $Variable['VariableProfile'], $Ident);
                continue;
            }
            $Count++;
            $this->assertPresentation($Presentation, $Variable['VariableType'], $Ident);
            if ($Presentation['PRESENTATION'] == VARIABLE_PRESENTATION_ENUMERATION) {
                $this->assertGreaterThan(0, $Variable['VariableAction'], $Ident . ' braucht eine Aktion');
            }
        }
        $this->assertGreaterThan(0, $Count);
        foreach (IPS_GetVariableProfileList() as $Profile) {
            $this->assertStringStartsWith('~', $Profile);
        }
    }

    public function testSelectionWithoutActionShowsText(): void
    {
        $Presentation = KodiPresentations::Selection([[-1, 'Aus', '', -1], [0, 'Deutsch', '', -1]], 'Intensity', false);
        $this->assertSame(VARIABLE_PRESENTATION_VALUE_PRESENTATION, $Presentation['PRESENTATION']);
        $this->assertPresentation($Presentation, VARIABLETYPE_INTEGER, 'ohne Aktion');
        $this->assertSame(['Aus', 'Deutsch'], array_column(json_decode($Presentation['INTERVALS'], true), 'ConstantValue'));
    }

    public function testSlider(): void
    {
        $this->assertPresentation(KodiPresentations::Slider(0, 10, 1, ' s', 0, '', 'Aus'), VARIABLETYPE_INTEGER, 'mit Text');
        $this->assertPresentation(KodiPresentations::Slider(0, 0, 0, ' s'), VARIABLETYPE_INTEGER, 'ohne Bereich');
        $this->assertSame(VARIABLE_PRESENTATION_VALUE_INPUT, KodiPresentations::Slider(5, 5, 1)['PRESENTATION']);
    }

    /**
     * Einstellungen von Kodi: Aus Typ und Bedienelement entsteht die passende Darstellung.
     */
    public function testSettingsPresentations(): void
    {
        $Id = $this->createInstance('KodiSettings', []);
        $Settings = IPS\InstanceManager::getInstanceInterface($Id);
        $Add = new ReflectionMethod('KodiSettings', 'AddSymconVariables');
        $Get = new ReflectionMethod('KodiSettings', 'GetSettingsPresentation');
        $Options = [['value' => 0, 'label' => 'Aus'], ['value' => 1, 'label' => 'An']];
        $Cases = [
            [['type' => 'boolean', 'control' => ['type' => 'toggle']], VARIABLE_PRESENTATION_LEGACY],
            [['type' => 'integer', 'control' => ['type' => 'spinner', 'formatlabel' => '{0:d} s', 'minimumlabel' => 'Nie'], 'minimum' => 0, 'maximum' => 60, 'step' => 5], VARIABLE_PRESENTATION_SLIDER],
            [['type' => 'integer', 'control' => ['type' => 'spinner'], 'options' => $Options], VARIABLE_PRESENTATION_ENUMERATION],
            [['type' => 'integer', 'control' => ['type' => 'list'], 'options' => $Options], VARIABLE_PRESENTATION_ENUMERATION],
            [['type' => 'integer', 'control' => ['type' => 'edit'], 'minimum' => 0, 'maximum' => 0, 'step' => 0], VARIABLE_PRESENTATION_VALUE_INPUT],
            [['type' => 'number', 'control' => ['type' => 'slider', 'formatlabel' => '{0:2.1f} dB'], 'minimum' => -1, 'maximum' => 1, 'step' => 0.1], VARIABLE_PRESENTATION_SLIDER],
            [['type' => 'string', 'control' => ['type' => 'list'], 'options' => [['value' => 'a', 'label' => 'A']]], VARIABLE_PRESENTATION_ENUMERATION]
        ];
        foreach ($Cases as $Index => [$Setting, $Expected]) {
            $Setting += ['id' => 'test.' . $Index, 'label' => 'Test ' . $Index];
            $Arguments = [&$Setting, $Index];
            $Add->invokeArgs($Settings, $Arguments);
            // Die Daten gehen als JSON durch das Formular
            $Data = json_decode(json_encode($Setting['Data']), true);
            $Presentation = $Get->invoke($Settings, $Data);
            if ($Expected == VARIABLE_PRESENTATION_LEGACY) {
                $this->assertSame('~Switch', $Presentation);
                continue;
            }
            $this->assertSame($Expected, $Presentation['PRESENTATION'], (string) $Index);
            $this->assertPresentation($Presentation, $Data['VarType'], 'Einstellung ' . $Index);
        }
    }

    public function testVideoStreamsSwitchPresentation(): void
    {
        $Id = $this->createInstance('KodiPlayer', ['PlayerID' => 1, 'showVideoStream' => true]);
        $Player = IPS\InstanceManager::getInstanceInterface($Id);
        $Decode = new ReflectionMethod('KodiPlayer', 'Decode');
        $Stream = static fn (int $Index, string $Language): object => (object) ['index' => $Index, 'language' => $Language, 'name' => 'Stereo'];
        $Type = static fn (string $Ident): string => IPS_GetVariable(IPS_GetObjectIDByIdent($Ident, $Id))['VariablePresentation']['PRESENTATION'];

        $Decode->invoke($Player, 'GetProperties', (object) ['audiostreams' => [$Stream(0, 'ger'), $Stream(1, 'jpn')], 'subtitles' => [], 'canchangespeed' => true]);
        $this->assertSame(VARIABLE_PRESENTATION_ENUMERATION, $Type('audiostream'));
        $this->assertSame(VARIABLE_PRESENTATION_VALUE_PRESENTATION, $Type('subtitle'));
        $this->assertSame(VARIABLE_PRESENTATION_ENUMERATION, $Type('speed'));
        $Options = json_decode(IPS_GetVariable(IPS_GetObjectIDByIdent('audiostream', $Id))['VariablePresentation']['OPTIONS'], true);
        $this->assertSame(['ger - Stereo', 'jpn - Stereo'], array_column($Options, 'Caption'));

        $Decode->invoke($Player, 'GetProperties', (object) ['audiostreams' => [$Stream(0, 'ger')], 'subtitles' => [$Stream(0, '')], 'canchangespeed' => false]);
        $this->assertSame(VARIABLE_PRESENTATION_VALUE_PRESENTATION, $Type('audiostream'));
        $this->assertSame(VARIABLE_PRESENTATION_ENUMERATION, $Type('subtitle'));
        $this->assertSame(VARIABLE_PRESENTATION_VALUE_PRESENTATION, $Type('speed'));
    }

    /**
     * Ein altes Profil bleibt erhalten, wenn der Nutzer es als eigenes Profil einer Variable eingetragen hat.
     */
    public function testLegacyProfileInUseIsKept(): void
    {
        $Id = $this->createInstance('KodiInput', ['showNavigationButtons' => true, 'showControlButtons' => true]);
        foreach (['Navigation.Kodi', 'Control.Kodi'] as $Profile) {
            IPS_CreateVariableProfile($Profile, VARIABLETYPE_INTEGER);
        }
        IPS_SetVariableCustomProfile(IPS_GetObjectIDByIdent('navremote', $Id), 'Navigation.Kodi');
        IPS_ApplyChanges($Id);
        $this->assertTrue(IPS_VariableProfileExists('Navigation.Kodi'));
        $this->assertFalse(IPS_VariableProfileExists('Control.Kodi'));
    }

    public function testSubtitleStartsWithTextForExternal(): void
    {
        $Id = $this->createInstance('KodiPlayer', ['PlayerID' => 1]);
        $Intervals = json_decode(IPS_GetVariable(IPS_GetObjectIDByIdent('subtitle', $Id))['VariablePresentation']['INTERVALS'], true);
        $this->assertSame([-1, 0], array_column($Intervals, 'IntervalMinValue'));
    }

    private function assertPresentation(array $Presentation, int $Type, string $Name): void
    {
        $Definition = $this->Definitions[$Presentation['PRESENTATION']] ?? null;
        $this->assertNotNull($Definition, $Name);
        $Parameters = $Definition['parameters'];
        foreach ($Definition['groups'] as $Group) {
            if (in_array($Type, $Group['variableType'])) {
                $Parameters += $Group['parameters'];
            }
        }
        unset($Presentation['PRESENTATION']);
        $this->assertParameters($Presentation, $Parameters, $Type, $Name);
        if (isset($Presentation['MIN'])) {
            $this->assertLessThan($Presentation['MAX'], $Presentation['MIN'], $Name);
            $this->assertGreaterThan(0, $Presentation['STEP_SIZE'], $Name);
        }
    }

    private function assertParameters(array $Values, array $Parameters, int $Type, string $Name): void
    {
        foreach ($Values as $Key => $Value) {
            $this->assertArrayHasKey($Key, $Parameters, $Name . ': unbekannter Parameter ' . $Key);
            $Expected = $Parameters[$Key]['type'] === 'variableType' ? $Type : $Parameters[$Key]['type'];
            $Valid = match ($Expected) {
                VARIABLETYPE_BOOLEAN => is_bool($Value),
                VARIABLETYPE_INTEGER => is_int($Value),
                VARIABLETYPE_FLOAT   => is_float($Value) || is_int($Value),
                default              => is_string($Value)
            };
            $this->assertTrue($Valid, $Name . ': Typ von ' . $Key);
            if (isset($Parameters[$Key]['parameters'])) {
                foreach (json_decode($Value, true) as $Entry) {
                    $this->assertParameters($Entry, $Parameters[$Key]['parameters'], $Type, $Name . '.' . $Key);
                }
            }
        }
    }

    private function createInstance(string $Dir, array $Properties): int
    {
        $Id = IPS_CreateInstance(json_decode(file_get_contents(__DIR__ . '/../' . $Dir . '/module.json'), true)['id']);
        foreach ($Properties as $Property => $Value) {
            $this->assertNotNull(@IPS_GetProperty($Id, $Property), $Property);
            IPS_SetProperty($Id, $Property, $Value);
        }
        // Die Stubs übernehmen geänderte Eigenschaften erst in parent::ApplyChanges()
        IPS_ApplyChanges($Id);
        IPS_ApplyChanges($Id);
        return $Id;
    }
}
