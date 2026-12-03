<?php

declare(strict_types=1);

/**
 * Ersatz für den Client Socket in den Unit-Tests.
 * Der Client Socket der Symcon-Stubs kennt die Eigenschaften Host und Port nicht, die der Splitter liest.
 */
class KodiTestClientSocket extends IPSModule
{
    public function Create()
    {
        parent::Create();
        $this->RegisterPropertyBoolean('Open', false);
        $this->RegisterPropertyString('Host', '');
        $this->RegisterPropertyInteger('Port', 0);
    }
}
