<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';

use PHPUnit\Framework\TestCase;

/**
 * Tests der Zeile „Fernbedienung“ im Konfigurator: Die Instanz 'Kodi System' am gleichen Splitter wird vorgegeben.
 */
class ConfiguratorTest extends TestCase
{
    private const InputGUID = '{9F3BE8BB-4610-49F4-A41A-40E14F641F43}';
    private const SystemGUID = '{03E18A60-02FD-45E8-8A2C-1F8E247C92D0}';
    private const SplitterGUID = '{D2F106B5-4473-4C19-A48F-812E8BAA316C}';

    private int $Id;
    private int $SplitterId;

    protected function setUp(): void
    {
        IPS\Kernel::reset();
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/../library.json');
        $this->SplitterId = IPS_CreateInstance(self::SplitterGUID);
        $this->Id = $this->createChild('{7B4F8B62-7AB4-4877-AD60-F3B294DDB43E}', $this->SplitterId);
    }

    public function testNoSystemInstance(): void
    {
        // Eine Instanz an einem anderen Splitter zählt nicht
        $this->createChild(self::SystemGUID, IPS_CreateInstance(self::SplitterGUID));
        $this->assertSame([], $this->inputRow()['create']['configuration']);
    }

    public function testSystemInstanceIsSuggested(): void
    {
        $SystemId = $this->createChild(self::SystemGUID, $this->SplitterId);
        $Row = $this->inputRow();
        $this->assertArrayNotHasKey('instanceID', $Row);
        $this->assertSame(['SystemInstanceID' => $SystemId], $Row['create']['configuration']);
    }

    public function testWrongAssignmentDiffers(): void
    {
        $ForeignId = $this->createChild(self::SystemGUID, IPS_CreateInstance(self::SplitterGUID));
        $SystemId = $this->createChild(self::SystemGUID, $this->SplitterId);
        $InputId = $this->createChild(self::InputGUID, $this->SplitterId);
        foreach ([1, $ForeignId, $InputId] as $Wrong) {
            $this->select($InputId, $Wrong);
            $Row = $this->inputRow();
            $this->assertSame($InputId, $Row['instanceID']);
            $this->assertSame(['SystemInstanceID' => $SystemId], $Row['create']['configuration']);
        }
    }

    public function testEverySystemInstanceOfSplitterIsValid(): void
    {
        $SystemIds = [$this->createChild(self::SystemGUID, $this->SplitterId), $this->createChild(self::SystemGUID, $this->SplitterId)];
        $InputId = $this->createChild(self::InputGUID, $this->SplitterId);
        foreach ($SystemIds as $SystemId) {
            $this->select($InputId, $SystemId);
            $this->assertSame(['SystemInstanceID' => $SystemId], $this->inputRow()['create']['configuration']);
        }
    }

    public function testSummaryShowsHostOfSplitter(): void
    {
        IPS\ModuleLoader::loadSingleModule(__DIR__ . '/fixtures/ClientSocket', '{FFE8F225-A566-42A0-AABB-46CCB12CAB3B}');
        $IOId = IPS_CreateInstance('{3CFF0FD9-E306-41DB-9B5A-9D06D38576C3}');
        IPS_ConnectInstance($this->SplitterId, $IOId);
        IPS_SetProperty($IOId, 'Host', 'kodi.local');
        IPS_ApplyChanges($IOId);
        IPS_ApplyChanges($this->Id);
        $this->assertSame('kodi.local', IPS_GetObject($this->Id)['ObjectSummary']);

        // Der Statuswechsel des Splitters nach einer Änderung des Hosts aktualisiert die Anzeige
        IPS_SetProperty($IOId, 'Host', 'anderer.local');
        IPS_ApplyChanges($IOId);
        IPS\InstanceManager::getInstanceInterface($this->Id)->MessageSink(0, $this->SplitterId, IM_CHANGESTATUS, [IS_ACTIVE]);
        $this->assertSame('anderer.local', IPS_GetObject($this->Id)['ObjectSummary']);

        IPS_DisconnectInstance($this->Id);
        IPS_ApplyChanges($this->Id);
        $this->assertSame('none', IPS_GetObject($this->Id)['ObjectSummary']);
    }

    private function select(int $InputId, int $SystemId): void
    {
        IPS_SetProperty($InputId, 'SystemInstanceID', $SystemId);
        IPS_ApplyChanges($InputId);
    }

    private function createChild(string $ModuleId, int $SplitterId): int
    {
        $Id = IPS_CreateInstance($ModuleId);
        if (IPS_GetInstance($Id)['ConnectionID'] > 0) {
            IPS_DisconnectInstance($Id);
        }
        IPS_ConnectInstance($Id, $SplitterId);
        return $Id;
    }

    /**
     * @return array Die Zeile der Fernbedienung aus dem Formular des Konfigurators.
     */
    private function inputRow(): array
    {
        $Form = json_decode(IPS_GetConfigurationForm($this->Id), true);
        foreach ($Form['actions'][0]['values'] as $Row) {
            if (($Row['create']['moduleID'] ?? '') == self::InputGUID) {
                return $Row;
            }
        }
        $this->fail('Keine Zeile für die Fernbedienung');
    }
}
