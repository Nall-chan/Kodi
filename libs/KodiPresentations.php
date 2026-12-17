<?php

declare(strict_types=1);

/**
 * Darstellungen der Statusvariablen, die keine Systemprofile nutzen.
 * Die Variablen der Mediaplayer-Kachel brauchen ihre Systemprofile (z.B. ~PlaybackPreviousNext) und stehen deshalb nicht hier.
 */
class KodiPresentations
{
    /**
     * Schaltfläche mit einem einzigen Wert (0).
     *
     * @access public
     * @param string $Caption Übersetzte Beschriftung.
     * @param bool $Switchable False, wenn die Variable gerade keine Aktion hat.
     * @return array Die Darstellung.
     */
    public static function Button(string $Caption, bool $Switchable = true): array
    {
        return self::Selection([[0, $Caption, '', -1]], '', $Switchable);
    }

    /**
     * Auswahl fester Werte.
     * Die Aufzählung gibt es nur für bedienbare Variablen, ohne Aktion zeigt die Visualisierung sonst den Rohwert.
     *
     * @access public
     * @param array $Options Liste der Werte, je Eintrag [Wert, übersetzter Text, Symbol, Farbe].
     * @param string $Icon Symbol der Variable.
     * @param bool $Switchable False, wenn die Variable gerade keine Aktion hat (nur Integer).
     * @return array Die Darstellung.
     */
    public static function Selection(array $Options, string $Icon = '', bool $Switchable = true): array
    {
        if (!$Switchable) {
            return [
                'PRESENTATION'     => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
                'ICON'             => $Icon,
                'DIGITS'           => 0,
                'INTERVALS_ACTIVE' => true,
                'INTERVALS'        => json_encode(array_map(static fn (array $Option): array => self::Interval($Option[0], $Option[1]) + [
                    'ColorActive'        => false,
                    'ColorValue'         => -1,
                    'ContentColorActive' => false,
                    'ContentColorValue'  => -1
                ], $Options))
            ];
        }
        return [
            'PRESENTATION' => VARIABLE_PRESENTATION_ENUMERATION,
            'ICON'         => $Icon,
            'OPTIONS'      => json_encode(array_map(static fn (array $Option): array => [
                'Value'      => $Option[0],
                'Caption'    => $Option[1],
                'IconActive' => $Option[2] !== '',
                'IconValue'  => $Option[2],
                'Color'      => $Option[3]
            ], $Options))
        ];
    }

    /**
     * Schieberegler.
     *
     * @access public
     * @param float|int $Min Kleinster Wert.
     * @param float|int $Max Größter Wert.
     * @param float|int $Step Schrittweite.
     * @param string $Suffix Einheit einschließlich Leerzeichen.
     * @param int $Digits Nachkommastellen.
     * @param string $Icon Symbol der Variable.
     * @param string $MinLabel Text anstelle des kleinsten Werts (optional).
     * @return array Die Darstellung.
     */
    public static function Slider(float|int $Min, float|int $Max, float|int $Step, string $Suffix = '', int $Digits = 0, string $Icon = '', string $MinLabel = ''): array
    {
        // Symcon verlangt Minimum < Maximum und eine positive Schrittweite
        if (($Max <= $Min) || ($Step <= 0)) {
            return ['PRESENTATION' => VARIABLE_PRESENTATION_VALUE_INPUT, 'SUFFIX' => $Suffix];
        }
        $Presentation = [
            'PRESENTATION' => VARIABLE_PRESENTATION_SLIDER,
            'ICON'         => $Icon,
            'MIN'          => $Min,
            'MAX'          => $Max,
            'STEP_SIZE'    => $Step,
            'DIGITS'       => $Digits,
            'SUFFIX'       => $Suffix
        ];
        if ($MinLabel !== '') {
            $Presentation['INTERVALS_ACTIVE'] = true;
            $Presentation['INTERVALS'] = json_encode([self::Interval($Min, $MinLabel)]);
        }
        return $Presentation;
    }

    /**
     * Ein Intervall, das einen einzelnen Wert durch einen Text ersetzt.
     *
     * @access private
     * @param float|int $Value Der Wert.
     * @param string $Caption Der angezeigte Text.
     * @return array Das Intervall.
     */
    private static function Interval(float|int $Value, string $Caption): array
    {
        return [
            'IntervalMinValue' => $Value,
            'IntervalMaxValue' => $Value,
            'ConstantActive'   => true,
            'ConstantValue'    => $Caption,
            'ConversionFactor' => 1,
            'PrefixActive'     => false,
            'PrefixValue'      => '',
            'SuffixActive'     => false,
            'SuffixValue'      => '',
            'DigitsActive'     => false,
            'DigitsValue'      => 0,
            'IconActive'       => false,
            'IconValue'        => ''
        ];
    }
}
