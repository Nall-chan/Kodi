<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../libs/KodiConstants.php';

/**
 * Prüft, dass jede Eingabe in den form.json-Dateien als Property-Konstante existiert.
 */
class KodiConstantsTest extends TestCase
{
    private const InputTypes = ['CheckBox', 'NumberSpinner', 'Select', 'ValidationTextBox', 'PasswordTextBox', 'SelectScript', 'SelectVariable', 'SelectInstance', 'SelectObject', 'Slider', 'List'];

    public function testFormPropertiesExistAsConstants(): void
    {
        $Values = (new ReflectionClass(KodiProperties::class))->getConstants();
        $Missing = [];
        foreach (glob(__DIR__ . '/../Kodi*/form.json') as $File) {
            $Form = json_decode(file_get_contents($File), true);
            $this->collect($Form['elements'] ?? [], $Values, $Missing, basename(dirname($File)));
        }
        $this->assertSame([], $Missing, 'Properties ohne Konstante in KodiProperties');
    }

    private function collect(array $Elements, array $Values, array &$Missing, string $Module): void
    {
        foreach ($Elements as $Element) {
            if (isset($Element['name'], $Element['type']) && in_array($Element['type'], self::InputTypes, true) && !in_array($Element['name'], $Values, true)) {
                $Missing[] = $Module . ': ' . $Element['name'];
            }
            foreach (['items', 'elements'] as $Key) {
                if (isset($Element[$Key]) && is_array($Element[$Key])) {
                    $this->collect($Element[$Key], $Values, $Missing, $Module);
                }
            }
        }
    }
}
