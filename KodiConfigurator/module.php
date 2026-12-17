<?php

declare(strict_types=1);

eval('declare(strict_types=1);namespace KodiConfigurator {?>' . file_get_contents(__DIR__ . '/../libs/helper/BufferHelper.php') . '}');
require_once __DIR__ . '/../libs/KodiConstants.php';  // Konstanten

/**
 * KodiConfigurator Klasse für die einfache Erstellungvon IPS-Instanzen in IPS.
 * Erweitert IPSModule.
 *
 * @project       KodiConfigurator
 * @file          module.php
 * @package       Kodi
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 * @version       3.50
 * @example <b>Ohne</b>
 * @property int $ParentID Die ID des Splitters, dessen Status beobachtet wird.
 */
class KodiConfigurator extends IPSModuleStrict
{
    use \KodiConfigurator\BufferHelper;

    /**
     * Zuordnung der möglichen Kodi-Instanzen zu den GUID
     *
     * @access private
     *  @var array Key ist der Name, Value ist die GUID
     */
    private static $Name = [
        'Addons'        => '{0731DD94-99E6-43D8-9BE3-2854B0C6EF24}',
        'Application'   => '{3AF936C4-9B31-48EC-84D8-A30F0BEF104C}',
        'Audio Library' => '{AA078FB4-30C1-4EF1-A2DE-5F957F58BDDC}',
        'Favorites'     => '{DA2C90A2-3863-4454-9B07-FBD083420E10}',
        'Files'         => '{54827867-BB3B-4ACC-A453-7A8D4DC78130}',
        'GUI'           => '{E15F2C11-0B28-4CFB-AEE6-463BD313A964}',
        'Input'         => '{9F3BE8BB-4610-49F4-A41A-40E14F641F43}',
        'TV/Radio'      => '{9D73D46E-7B80-4814-A7B2-31768DC6AB7E}',
        'Settings'      => '{310E1F8B-D1B2-460C-9DBB-C7C500B28658}',
        'System'        => '{03E18A60-02FD-45E8-8A2C-1F8E247C92D0}',
        'Video Library' => '{07943DF4-FAB9-454F-AA9E-702A5F9C9D57}'
    ];

    /**
     * Zuordnung der möglichen Player-Instanzen zu den GUID und Medientyp.
     *
     * @access private
     *  @var array Key ist der Name, Index "GUID" ist die GUID und Index "Typ" ist der Medientyp.
     */
    private static $PlayerTypes = [
        'Audio Player'   => ['GUID' => '{BA014AD9-9568-4F12-BE31-17D37BFED06D}', KodiProperties::PlayerID => 0],
        'Video Player'   => ['GUID' => '{BA014AD9-9568-4F12-BE31-17D37BFED06D}', KodiProperties::PlayerID => 1],
        'Picture Player' => ['GUID' => '{BA014AD9-9568-4F12-BE31-17D37BFED06D}', KodiProperties::PlayerID => 2],
    ];

    /**
     * Zuordnung der möglichen Playlist-Instanzen zu den GUID und Medientyp.
     *
     * @access private
     *  @var array Key ist der Name, Index "GUID" ist die GUID und Index "Typ" ist der Medientyp.
     */
    private static $PlayerListTypes = [
        'Audio Playlist'   => ['GUID' => '{7D73D0FF-0CC7-43D0-A196-0D6143E52756}', KodiProperties::PlaylistID => 0],
        'Video Playlist'   => ['GUID' => '{7D73D0FF-0CC7-43D0-A196-0D6143E52756}', KodiProperties::PlaylistID => 1],
        'Picture Playlist' => ['GUID' => '{7D73D0FF-0CC7-43D0-A196-0D6143E52756}', KodiProperties::PlaylistID => 2],
    ];

    /**
     * Create
     *
     * @access public
     */
    public function Create(): void
    {
        parent::Create();
        $this->ParentID = 0;
    }

    /**
     * GetCompatibleParents
     *
     * @access public
     * @return string
     */
    public function GetCompatibleParents(): string
    {
        return '{"type": "require", "moduleIDs": ["{D2F106B5-4473-4C19-A48F-812E8BAA316C}"]}';
    }

    /**
     * ApplyChanges
     *
     * @access public
     */
    public function ApplyChanges(): void
    {
        $this->RegisterMessage(0, IPS_KERNELSTARTED);
        $this->RegisterMessage($this->InstanceID, FM_CONNECT);
        $this->RegisterMessage($this->InstanceID, FM_DISCONNECT);
        $this->ParentID = 0;

        parent::ApplyChanges();

        $this->UpdateSummary();
    }

    /**
     * Interne Funktion des SDK.
     * Hält die Zusammenfassung aktuell, wenn sich der Splitter oder dessen Host ändert.
     *
     * @access public
     * @param int $TimeStamp Zeitstempel der Nachricht.
     * @param int $SenderID Die ID des sendenden Objekts.
     * @param int $Message Die Nachrichten-ID.
     * @param array $Data Die Daten der Nachricht.
     */
    public function MessageSink(int $TimeStamp, int $SenderID, int $Message, array $Data): void
    {
        switch ($Message) {
            case IPS_KERNELSTARTED:
            case FM_CONNECT:
            case FM_DISCONNECT:
            case IM_CHANGESTATUS:
                $this->UpdateSummary();
                break;
        }
    }

    ################## PUBLIC
    /**
     * Interne Funktion des SDK.
     *
     * @access public
     * @return string Das Konfigurationsformular als JSON-String.
     */
    public function GetConfigurationForm(): string
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        if ($this->GetStatus() == IS_CREATING) {
            return json_encode($Form);
        }
        $SplitterID = $this->GetSplitter();

        if ($SplitterID === 0) {
            $Form['actions'][] = [
                'type'  => 'PopupAlert',
                'popup' => [
                    'items' => [[
                        'type'    => 'Label',
                        'caption' => $this->Translate('Not connected to Splitter.')
                    ]]
                ]
            ];
            return json_encode($Form);
        }

        if (IPS_GetInstance($SplitterID)['InstanceStatus'] != IS_ACTIVE) {
            $Form['actions'][] = [
                'type'  => 'PopupAlert',
                'popup' => [
                    'items' => [[
                        'type'    => 'Label',
                        'caption' => $this->Translate('Instance has no active parent.')
                    ]]
                ]
            ];
        }

        foreach (static::$PlayerTypes as $Name => $ModuleData) {
            $Value = [
                'type'   => $this->Translate($Name),
                'create' => [
                    'moduleID'      => $ModuleData['GUID'],
                    'configuration' => [KodiProperties::PlayerID => $ModuleData[KodiProperties::PlayerID]],
                    'location'      => [IPS_GetName($this->InstanceID)]
                ]
            ];
            $InstanzID = $this->SearchPlayerInstance($SplitterID, $ModuleData['GUID'], $ModuleData[KodiProperties::PlayerID]);
            if ($InstanzID == false) {
                $Value['name'] = 'Kodi ' . $this->Translate($Name);
                $Value['location'] = '';
            } else {
                $Value['name'] = IPS_GetName($InstanzID);
                $Value['location'] = stristr(IPS_GetLocation($InstanzID), IPS_GetName($InstanzID), true);
                $Value['instanceID'] = $InstanzID;
            }
            $Values[] = $Value;
        }

        foreach (static::$PlayerListTypes as $Name => $ModuleData) {
            $Value = [
                'type'   => $this->Translate($Name),
                'create' => [
                    'moduleID'      => $ModuleData['GUID'],
                    'configuration' => [KodiProperties::PlaylistID => $ModuleData[KodiProperties::PlaylistID]],
                    'location'      => [IPS_GetName($this->InstanceID)]
                ]
            ];
            $InstanzID = $this->SearchPlaylistInstance($SplitterID, $ModuleData['GUID'], $ModuleData[KodiProperties::PlaylistID]);
            if ($InstanzID == false) {
                $Value['name'] = 'Kodi ' . $this->Translate($Name);
                $Value['location'] = '';
            } else {
                $Value['name'] = IPS_GetName($InstanzID);
                $Value['location'] = stristr(IPS_GetLocation($InstanzID), IPS_GetName($InstanzID), true);
                $Value['instanceID'] = $InstanzID;
            }
            $Values[] = $Value;
        }

        foreach (static::$Name as $Name => $ModuleID) {
            $Value = [
                'type'   => $this->Translate($Name),
                'create' => [
                    'moduleID'      => $ModuleID,
                    'configuration' => new stdClass(),
                    'location'      => [IPS_GetName($this->InstanceID)]
                ]
            ];
            $InstanzID = $this->SearchInstance($SplitterID, $ModuleID);
            if ($InstanzID == false) {
                $Value['name'] = 'Kodi ' . $this->Translate($Name);
                $Value['location'] = '';
            } else {
                $Value['name'] = IPS_GetName($InstanzID);
                $Value['location'] = stristr(IPS_GetLocation($InstanzID), IPS_GetName($InstanzID), true);
                $Value['instanceID'] = $InstanzID;
            }
            if ($Name == 'Input') {
                $SystemID = $this->SearchSystemInstance($SplitterID, (int) $InstanzID);
                if ($SystemID > 0) {
                    $Value['create']['configuration'] = [KodiProperties::SystemInstanceID => $SystemID];
                }
            }
            $Values[] = $Value;
        }

        $Form['actions'][0]['values'] = $Values;
        $this->SendDebug('FORM', json_encode($Form), 0);
        $this->SendDebug('FORM', json_last_error_msg(), 0);
        return json_encode($Form);
    }

    ################## PRIVATE
    /**
     * Übernimmt den Host des Splitters in die Zusammenfassung und beobachtet dessen Status.
     *
     * @access private
     */
    private function UpdateSummary(): void
    {
        // Fremde Instanzen sind erst nach dem Start des Kernels lesbar
        if (IPS_GetKernelRunlevel() != KR_READY) {
            return;
        }
        $SplitterID = $this->GetSplitter();
        $OldSplitterID = $this->ParentID;
        if ($SplitterID != $OldSplitterID) {
            if ($OldSplitterID > 0) {
                $this->UnregisterMessage($OldSplitterID, IM_CHANGESTATUS);
            }
            if ($SplitterID > 0) {
                $this->RegisterMessage($SplitterID, IM_CHANGESTATUS);
            }
            $this->ParentID = $SplitterID;
        }
        $IOId = ($SplitterID > 0) ? IPS_GetInstance($SplitterID)['ConnectionID'] : 0;
        $this->SetSummary(($IOId > 0) ? (string) IPS_GetProperty($IOId, KodiProperties::Host) : 'none');
    }

    /**
     * Liefert den aktuell verbundenen Splitter.
     *
     * @access private
     * @return int 0 wenn kein Splitter vorhanden, sonst die ID des Splitter.
     */
    private function GetSplitter(): int
    {
        $SplitterID = IPS_GetInstance($this->InstanceID)['ConnectionID'];
        return $SplitterID;
    }

    /**
     * Sucht anhand einer GUID eine mit dem Splitter verbundene Instanz.
     *
     * @access private
     * @param int $SplitterID ID des Splitter
     * @param string $ModuleID GUID der Instanz welche gesucht wird
     * @return false|int FALSE wenn keine Instanz gefunden, sonst die ID der Instanz.
     */
    private function SearchInstance(int $SplitterID, string $ModuleID): false|int
    {
        $InstanceIDs = IPS_GetInstanceListByModuleID($ModuleID);
        foreach ($InstanceIDs as $InstanceID) {
            if (IPS_GetInstance($InstanceID)['ConnectionID'] == $SplitterID) {
                return $InstanceID;
            }
        }
        return false;
    }

    /**
     * Sucht die Instanz 'Kodi System', über welche die Fernbedienung einschaltet.
     * Gibt es mehrere am Splitter, gilt die in der Fernbedienung bereits ausgewählte als richtig.
     *
     * @access private
     * @param int $SplitterID ID des Splitter
     * @param int $InputID ID der Fernbedienung, 0 wenn noch keine vorhanden ist
     * @return int 0 wenn keine Instanz gefunden, sonst die ID der Instanz.
     */
    private function SearchSystemInstance(int $SplitterID, int $InputID): int
    {
        if ($InputID > 0) {
            $SelectedID = IPS_GetProperty($InputID, KodiProperties::SystemInstanceID);
            if (in_array($SelectedID, IPS_GetInstanceListByModuleID(static::$Name['System'])) && (IPS_GetInstance($SelectedID)['ConnectionID'] == $SplitterID)) {
                return $SelectedID;
            }
        }
        return (int) $this->SearchInstance($SplitterID, static::$Name['System']);
    }

    /**
     * Sucht anhand einer GUID und eines Medientyp eine mit dem Splitter verbundene Instanz.
     *
     * @access private
     * @param int $SplitterID ID des Splitter
     * @param string $ModuleID GUID der Instanz welche gesucht wird
     * @param int $Typ Medientyp
     * @return false|int FALSE wenn keine Instanz gefunden, sonst die ID der Instanz.
     */
    private function SearchPlayerInstance(int $SplitterID, string $ModuleID, int $Typ): false|int
    {
        $InstanceIDs = IPS_GetInstanceListByModuleID($ModuleID);
        foreach ($InstanceIDs as $InstanceID) {
            if (IPS_GetInstance($InstanceID)['ConnectionID'] == $SplitterID) {
                if (IPS_GetProperty($InstanceID, KodiProperties::PlayerID) == $Typ) {
                    return $InstanceID;
                }
            }
        }
        return false;
    }

    /**
     * Sucht anhand einer GUID und eines Medientyp eine mit dem Splitter verbundene Instanz.
     *
     * @access private
     * @param int $SplitterID ID des Splitter
     * @param string $ModuleID GUID der Instanz welche gesucht wird
     * @param int $Typ Medientyp
     * @return false|int FALSE wenn keine Instanz gefunden, sonst die ID der Instanz.
     */
    private function SearchPlaylistInstance(int $SplitterID, string $ModuleID, int $Typ): false|int
    {
        $InstanceIDs = IPS_GetInstanceListByModuleID($ModuleID);
        foreach ($InstanceIDs as $InstanceID) {
            if (IPS_GetInstance($InstanceID)['ConnectionID'] == $SplitterID) {
                if (IPS_GetProperty($InstanceID, KodiProperties::PlaylistID) == $Typ) {
                    return $InstanceID;
                }
            }
        }
        return false;
    }
}
