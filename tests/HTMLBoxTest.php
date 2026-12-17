<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests der HTML-Boxen (WebFront): Bei neuen Instanzen aus, bei bestehenden Instanzen bleibt der bisherige Zustand erhalten.
 * Die Instanzen haben keinen Parent, es gibt daher keinen Netzwerkzugriff.
 */
class HTMLBoxTest extends TestCase
{
    protected function setUp(): void
    {
        IPS\Kernel::reset();
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/../library.json');
    }

    public static function modules(): array
    {
        // Ordner => [Eigenschaft => Ident der Variable]
        return [
            'KodiAddons'    => ['KodiAddons', ['showAddonlist' => 'Addonlist']],
            'KodiFavorites' => ['KodiFavorites', ['showFavlist' => 'Favlist']],
            'KodiPlaylist'  => ['KodiPlaylist', ['showPlaylist' => 'Playlist']],
            'KodiPVR'       => ['KodiPVR', ['showTVChannellist' => 'TVChannellist', 'showRadioChannellist' => 'RadioChannellist', 'showRecordinglist' => 'Recordinglist']],
            'KodiInput'     => ['KodiInput', ['showSVGRemote' => 'Remote']]
        ];
    }

    #[DataProvider('modules')]
    public function testNewInstanceHasNoHTMLBox(string $Dir, array $Boxes): void
    {
        $Id = $this->createInstance($Dir);
        foreach ($Boxes as $Property => $Ident) {
            $this->assertFalse(IPS_GetProperty($Id, $Property), $Property);
            $this->assertFalse(@IPS_GetObjectIDByIdent($Ident, $Id), $Ident);
        }
    }

    #[DataProvider('modules')]
    public function testHTMLBoxCanBeEnabled(string $Dir, array $Boxes): void
    {
        $Id = $this->createInstance($Dir);
        foreach (array_keys($Boxes) as $Property) {
            IPS_SetProperty($Id, $Property, true);
        }
        // Die Stubs übernehmen geänderte Eigenschaften erst in parent::ApplyChanges() (im Modul am Ende), Symcon schon vorher.
        IPS_ApplyChanges($Id);
        IPS_ApplyChanges($Id);
        foreach ($Boxes as $Ident) {
            $this->assertIsInt(@IPS_GetObjectIDByIdent($Ident, $Id), $Ident);
        }
    }

    #[DataProvider('modules')]
    public function testMigrateKeepsHTMLBoxOfExistingInstances(string $Dir, array $Boxes): void
    {
        $Instance = IPS\InstanceManager::getInstanceInterface($this->createInstance($Dir));

        // Wert fehlt in der gespeicherten Konfiguration: Es galt der alte Standard true
        $Migrated = json_decode($Instance->Migrate('{"attributes":{"A":1},"configuration":{"Other":5}}'), true);
        $this->assertSame(['Other' => 5] + array_fill_keys(array_keys($Boxes), true), $Migrated['configuration']);
        $this->assertSame(['A' => 1], $Migrated['attributes']);

        // Gespeicherte Werte bleiben, egal ob ein oder aus
        foreach ([true, false] as $Value) {
            $Data = ['attributes' => ['A' => 1], 'configuration' => array_fill_keys(array_keys($Boxes), $Value)];
            $this->assertSame('', $Instance->Migrate(json_encode($Data)));
        }
    }

    #[DataProvider('modules')]
    public function testFormShowsHTMLBoxInLastPanel(string $Dir, array $Boxes): void
    {
        $Id = $this->createInstance($Dir);
        foreach ([false, true] as $Show) {
            foreach (array_keys($Boxes) as $Property) {
                IPS_SetProperty($Id, $Property, $Show);
            }
            IPS_ApplyChanges($Id);
            $Elements = json_decode(IPS_GetConfigurationForm($Id), true)['elements'];
            $Panel = array_pop($Elements);
            $this->assertSame('ExpansionPanel', $Panel['type']);
            $this->assertSame('HTML-Box (WebFront)', $Panel['caption']);
            $this->assertFalse($Panel['expanded'] ?? false);
            foreach (array_keys($Boxes) as $Property) {
                $this->assertFalse($this->findSiblings($Elements, $Property), $Property . ' außerhalb des Panels');
                $Siblings = $this->findSiblings([$Panel], $Property);
                $this->assertIsArray($Siblings, $Property . ' fehlt');
                $this->assertGreaterThan(1, count($Siblings));
                // Der Schalter steht oben, alles darunter ist nur bei eingeschalteter HTML-Box sichtbar
                $this->assertSame($Property, $Siblings[0]['name']);
                foreach (array_slice($Siblings, 1) as $Element) {
                    $this->assertSame($Show, $Element['visible'] ?? true, $Property . ' -> ' . ($Element['name'] ?? ''));
                }
            }
        }
    }

    /** Legt eine Instanz des Moduls aus dem angegebenen Ordner an. */
    private function createInstance(string $Dir): int
    {
        return IPS_CreateInstance(json_decode(file_get_contents(__DIR__ . '/../' . $Dir . '/module.json'), true)['id']);
    }

    /** Liefert die Elemente der Ebene, auf der das Element mit dem Namen liegt. */
    private function findSiblings(array $Elements, string $Name): array|false
    {
        foreach ($Elements as $Element) {
            if (($Element['name'] ?? '') === $Name) {
                return $Elements;
            }
            $Found = $this->findSiblings($Element['items'] ?? [], $Name);
            if ($Found !== false) {
                return $Found;
            }
        }
        return false;
    }
}
