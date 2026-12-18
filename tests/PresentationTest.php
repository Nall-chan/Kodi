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
    /** Nur für diese Variablen verlangt die Mediaplayer-Kachel ein Systemprofil. */
    private const RequiredProfiles = ['~PlaybackPreviousNext', '~Repeat', '~Shuffle', '~Artist', '~Song', '~Playlist'];

    private array $Definitions = [];

    protected function setUp(): void
    {
        IPS\Kernel::reset();
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/../library.json');
        foreach (json_decode(file_get_contents(__DIR__ . '/fixtures/presentations.json'), true) as $Definition) {
            $this->Definitions[$Definition['id']] = $Definition;
        }
        // Die Instanzen haben keinen Splitter, ihre Meldungen dazu gehören nicht in die Testausgabe
        ob_start();
    }

    protected function tearDown(): void
    {
        ob_end_clean();
    }

    public static function modules(): array
    {
        return [
            'Addons'       => ['KodiAddons', ['showAddonlist' => true]],
            'Favorites'    => ['KodiFavorites', ['showFavlist' => true]],
            'GUI'          => ['KodiGUI', ['showDpms' => true]],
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
                $this->assertContains($Variable['VariableProfile'], self::RequiredProfiles, $Ident);
                continue;
            }
            $Count++;
            $this->assertPresentation($Presentation, $Variable['VariableType'], $Ident);
            if (in_array($Presentation['PRESENTATION'], [VARIABLE_PRESENTATION_ENUMERATION, VARIABLE_PRESENTATION_SWITCH, VARIABLE_PRESENTATION_SLIDER, VARIABLE_PRESENTATION_VALUE_INPUT])) {
                $this->assertGreaterThan(0, $Variable['VariableAction'], $Ident . ' braucht eine Aktion');
            } else {
                $this->assertEquals(0, $Variable['VariableAction'], $Ident . ' hat eine Aktion');
            }
        }
        $this->assertGreaterThan(0, $Count);
        foreach (IPS_GetVariableProfileList() as $Profile) {
            $this->assertStringStartsWith('~', $Profile);
        }
    }

    /** Symbole im Modulcode sind Font-Awesome-Namen (klein, mit Bindestrich), keine klassischen Symcon-Symbole. */
    public function testIconsAreFontAwesomeNames(): void
    {
        $Icons = [];
        foreach (self::modules() as [$Dir, $Properties]) {
            $Id = $this->createInstance($Dir, $Properties);
            foreach (IPS_GetChildrenIDs($Id) as $ChildId) {
                if (!IPS_VariableExists($ChildId)) {
                    continue;
                }
                $Presentation = IPS_GetVariable($ChildId)['VariablePresentation'];
                array_push($Icons, $Presentation['ICON'] ?? '', $Presentation['ICON_TRUE'] ?? '', $Presentation['ICON_FALSE'] ?? '');
                foreach (['OPTIONS', 'INTERVALS'] as $List) {
                    array_push($Icons, ...array_column(json_decode($Presentation[$List] ?? '[]', true), 'IconValue'));
                }
            }
        }
        $Icons = array_unique(array_filter($Icons));
        $this->assertNotEmpty($Icons);
        foreach ($Icons as $Icon) {
            $this->assertMatchesRegularExpression('/^[a-z0-9]+(-[a-z0-9]+)*$/', $Icon);
        }
    }

    /** Die Tabelle "Folgende Profile werden genutzt" jeder README entspricht den Profilen im Modulcode. */
    public function testReadmesListUsedProfiles(): void
    {
        foreach (glob(__DIR__ . '/../Kodi*/module.php') as $File) {
            $Dir = basename(dirname($File));
            if ($Dir === 'KodiSettings') {
                // Profile hängen dort von der Einstellung ab
                continue;
            }
            preg_match_all("/RegisterVariable\\w+\\(KodiVariables::(\\w+),.*?, '(~[^']+)'/", file_get_contents($File), $Matches, PREG_SET_ORDER);
            $Used = [];
            foreach ($Matches as [, $Constant, $Profile]) {
                $Used[constant('KodiVariables::' . $Constant)] = $Profile;
            }
            $Readme = explode('Folgende Profile werden genutzt:', file_get_contents(dirname($File) . '/README.md'), 2)[1] ?? '';
            preg_match_all('/^\\| (\\w+) +\\| `(~[^`]+)` +\\|/m', explode("\n## ", $Readme)[0], $Matches);
            $this->assertEquals($Used, array_combine($Matches[1], $Matches[2]), $Dir);
        }
    }

    public function testSelectionWithoutActionShowsText(): void
    {
        $Presentation = KodiPresentations::Selection([[-1, 'Aus', '', -1], [0, 'Deutsch', '', -1]], 'gauge', false);
        $this->assertSame(VARIABLE_PRESENTATION_VALUE_PRESENTATION, $Presentation['PRESENTATION']);
        $this->assertPresentation($Presentation, VARIABLETYPE_INTEGER, 'ohne Aktion');
        $this->assertSame(['Aus', 'Deutsch'], array_column(json_decode($Presentation['INTERVALS'], true), 'ConstantValue'));
    }

    public function testSlider(): void
    {
        $Presentation = KodiPresentations::Slider(0, 10, 2, ' s', 0, '', 'Aus');
        $this->assertPresentation($Presentation, VARIABLETYPE_INTEGER, 'mit Text');
        $Intervals = json_decode($Presentation['INTERVALS'], true);
        $this->assertSame([[0, 0, true], [2, 10, false]], array_map(static fn (array $Interval): array => [$Interval['IntervalMinValue'], $Interval['IntervalMaxValue'], $Interval['ConstantActive']], $Intervals));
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
            [['type' => 'boolean', 'control' => ['type' => 'toggle']], VARIABLE_PRESENTATION_SWITCH],
            [['type' => 'integer', 'control' => ['type' => 'slider', 'formatlabel' => '{0:d} %'], 'minimum' => 0, 'maximum' => 100, 'step' => 1], VARIABLE_PRESENTATION_SLIDER],
            [['type' => 'integer', 'control' => ['type' => 'slider', 'format' => 'percentage', 'formatlabel' => '{} %'], 'minimum' => 0, 'maximum' => 0, 'step' => 1], VARIABLE_PRESENTATION_SLIDER],
            [['type' => 'string', 'control' => ['type' => 'edit']], VARIABLE_PRESENTATION_VALUE_INPUT],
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
            $this->assertSame($Expected, $Presentation['PRESENTATION'], (string) $Index);
            $this->assertPresentation($Presentation, $Data['VarType'], 'Einstellung ' . $Index);
        }
    }

    /** Die Mediaplayer-Kachel erkennt Fortschritt, Lautstärke und Stumm an der Verwendung der Darstellung. */
    public function testMediaPlayerUsageTypes(): void
    {
        $Get = static fn (int $Id, string $Ident): array => IPS_GetVariable(IPS_GetObjectIDByIdent($Ident, $Id))['VariablePresentation'];
        $Application = $this->createInstance('KodiApplication', []);
        $this->assertSame(3, $Get($Application, 'volume')['USAGE_TYPE']);
        $this->assertSame(VARIABLE_PRESENTATION_SLIDER, $Get($Application, 'volume')['PRESENTATION']);
        $this->assertSame(1, $Get($Application, 'mute')['USAGE_TYPE']);
        $this->assertSame(VARIABLE_PRESENTATION_SWITCH, $Get($Application, 'mute')['PRESENTATION']);
        $Player = $this->createInstance('KodiPlayer', ['PlayerID' => 0]);
        $this->assertSame(4, $Get($Player, 'percentage')['USAGE_TYPE']);
        $this->assertSame(VARIABLE_PRESENTATION_SLIDER, $Get($Player, 'percentage')['PRESENTATION']);
    }

    /** Ohne Springen bleibt die Aktion des Schiebereglers erhalten, SetPosition lehnt ab. */
    public function testPositionWithoutSeeking(): void
    {
        $Id = $this->createInstance('KodiPlayer', ['PlayerID' => 1]);
        $Player = IPS\InstanceManager::getInstanceInterface($Id);
        (new ReflectionMethod('KodiPlayer', 'Decode'))->invoke($Player, 'GetProperties', (object) ['canseek' => false]);
        $this->assertGreaterThan(0, IPS_GetVariable(IPS_GetObjectIDByIdent('percentage', $Id))['VariableAction']);
        (new ReflectionMethod('KodiPlayer', '__set'))->invoke($Player, 'isActive', true);
        $Messages = [];
        ob_start(static function (string $Buffer) use (&$Messages): string
        {
            if (trim($Buffer) !== '') {
                $Messages[] = trim($Buffer);
            }
            return '';
        }, 1);
        try {
            $this->assertFalse($Player->SetPosition(50));
        } finally {
            ob_end_clean();
        }
        $this->assertCount(1, $Messages);
        $this->assertMatchesRegularExpression('/seeking|Springen/', $Messages[0]);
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
     * Ein altes Profil gehört zum Modul: Es wird auch entfernt, wenn es an einer Variable der eigenen Instanz als
     * eigenes Profil eingetragen ist. Nutzt es eine Variable außerhalb der Instanz, bleibt es erhalten.
     */
    public function testLegacyProfileIsRemovedUnlessUsedElsewhere(): void
    {
        $Id = $this->createInstance('KodiInput', ['showNavigationButtons' => true, 'showControlButtons' => true]);
        foreach (['Navigation.Kodi', 'Control.Kodi'] as $Profile) {
            IPS_CreateVariableProfile($Profile, VARIABLETYPE_INTEGER);
        }
        IPS_SetVariableCustomProfile(IPS_GetObjectIDByIdent('navremote', $Id), 'Navigation.Kodi');
        IPS_SetVariableCustomProfile(IPS_CreateVariable(VARIABLETYPE_INTEGER), 'Control.Kodi');
        IPS_ApplyChanges($Id);
        $this->assertFalse(IPS_VariableProfileExists('Navigation.Kodi'));
        $this->assertTrue(IPS_VariableProfileExists('Control.Kodi'));
    }

    /** Einstellungen: Alte Profile der Instanz verschwinden erst, wenn keine Variable sie mehr nutzt. */
    public function testSettingsRemoveUnusedProfiles(): void
    {
        $Id = $this->createInstance('KodiSettings', []);
        $Prefix = 'Kodi.' . $Id . '.';
        foreach ([$Prefix . 'frei', $Prefix . 'standard', $Prefix . 'eigenes', $Prefix . 'intern', 'Kodi.1' . $Id . '.fremd'] as $Profile) {
            IPS_CreateVariableProfile($Profile, VARIABLETYPE_INTEGER);
        }
        (new ReflectionMethod('KodiSettings', 'MaintainVariable'))->invoke(IPS\InstanceManager::getInstanceInterface($Id), 'standard', 'Standard', VARIABLETYPE_INTEGER, $Prefix . 'standard', 0, true);
        $Custom = IPS_CreateVariable(VARIABLETYPE_INTEGER);
        IPS_SetVariableCustomProfile($Custom, $Prefix . 'eigenes');
        // Ein eigenes Profil an einer Variable der Instanz selbst schützt das Profil nicht
        IPS_SetVariableCustomProfile(IPS_GetObjectIDByIdent('standard', $Id), $Prefix . 'intern');
        IPS_ApplyChanges($Id);
        $this->assertFalse(IPS_VariableProfileExists($Prefix . 'frei'));
        $this->assertFalse(IPS_VariableProfileExists($Prefix . 'intern'));
        $this->assertTrue(IPS_VariableProfileExists($Prefix . 'standard'));
        $this->assertTrue(IPS_VariableProfileExists($Prefix . 'eigenes'));
        $this->assertTrue(IPS_VariableProfileExists('Kodi.1' . $Id . '.fremd'));

        (new ReflectionMethod('KodiSettings', 'DeleteSettingsVariable'))->invoke(IPS\InstanceManager::getInstanceInterface($Id), 'standard');
        $this->assertFalse(IPS_VariableProfileExists($Prefix . 'standard'));
        $this->assertTrue(IPS_VariableProfileExists($Prefix . 'eigenes'));
    }

    /** Kodi bietet das Tempo nur für Video an, der Audio-Player hat die Variable auch mit showTempo nicht. */
    public function testTempoOnlyForVideoPlayer(): void
    {
        $Audio = $this->createInstance('KodiPlayer', ['PlayerID' => 0, 'showTempo' => true]);
        $Video = $this->createInstance('KodiPlayer', ['PlayerID' => 1, 'showTempo' => true]);
        $this->assertFalse(@IPS_GetObjectIDByIdent('tempo', $Audio));
        $this->assertGreaterThan(0, IPS_GetObjectIDByIdent('tempo', $Video));
    }

    public function testSubtitleStartsWithTextForExternal(): void
    {
        $Id = $this->createInstance('KodiPlayer', ['PlayerID' => 1]);
        $Intervals = json_decode(IPS_GetVariable(IPS_GetObjectIDByIdent('subtitle', $Id))['VariablePresentation']['INTERVALS'], true);
        $this->assertSame([-1, 0], array_column($Intervals, 'IntervalMinValue'));
    }

    public function testSubtitleIsOffAfterStop(): void
    {
        $Id = $this->createInstance('KodiPlayer', ['PlayerID' => 1]);
        $Player = IPS\InstanceManager::getInstanceInterface($Id);
        $SubtitleId = IPS_GetObjectIDByIdent('subtitle', $Id);
        (new ReflectionMethod('KodiPlayer', 'Decode'))->invoke($Player, 'GetProperties', (object) ['currentsubtitle' => (object) ['index' => 0]]);
        $this->assertSame(0, GetValue($SubtitleId));
        (new ReflectionMethod('KodiPlayer', 'Decode'))->invoke($Player, 'OnStop', (object) ['item' => (object) ['type' => 'movie'], 'end' => false]);
        $this->assertSame(-1, GetValue($SubtitleId));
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
