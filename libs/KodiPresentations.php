<?php

declare(strict_types=1);

/**
 * Darstellungen der Statusvariablen.
 * Nicht enthalten sind die Variablen, bei denen die Mediaplayer-Kachel ein Systemprofil verlangt: ~PlaybackPreviousNext, ~Repeat,
 * ~Shuffle, ~Artist, ~Song und ~Playlist. Fortschritt, Lautstärke und Stumm erkennt sie an der Verwendung der Darstellung.
 */
class KodiPresentations
{
    /** Verwendung eines Schiebereglers (USAGE_TYPE) */
    public const SliderVolume = 3;
    public const SliderProgress = 4;
    public const SliderNone = 5;

    /** Verwendung eines Schalters (USAGE_TYPE) */
    public const SwitchOnOff = 0;
    public const SwitchMute = 1;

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
     * @param int $Usage Verwendung, siehe Slider-Konstanten.
     * @return array Die Darstellung.
     */
    public static function Slider(float|int $Min, float|int $Max, float|int $Step, string $Suffix = '', int $Digits = 0, string $Icon = '', string $MinLabel = '', int $Usage = self::SliderNone): array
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
            'SUFFIX'       => $Suffix,
            'USAGE_TYPE'   => $Usage
        ];
        if ($MinLabel !== '') {
            $Presentation['INTERVALS_ACTIVE'] = true;
            // Das klassische WebFront wendet ein Intervall auch auf alle größeren Werte an, deshalb ein zweites für den Rest
            $Presentation['INTERVALS'] = json_encode([
                self::Interval($Min, $MinLabel),
                array_merge(self::Interval($Min + $Step, ''), ['IntervalMaxValue' => $Max, 'ConstantActive' => false])
            ]);
        }
        return $Presentation;
    }

    /**
     * Schalter für eine bedienbare Boolean-Variable.
     *
     * @access public
     * @param string $IconTrue Symbol bei true, ohne $IconFalse für beide Zustände.
     * @param string $IconFalse Symbol bei false (optional).
     * @param int $Usage Verwendung, siehe Switch-Konstanten.
     * @return array Die Darstellung.
     */
    public static function Toggle(string $IconTrue = 'power-off', string $IconFalse = '', int $Usage = self::SwitchOnOff): array
    {
        return [
            'PRESENTATION'   => VARIABLE_PRESENTATION_SWITCH,
            'USAGE_TYPE'     => $Usage,
            'USE_ICON_FALSE' => $IconFalse !== '',
            'ICON_TRUE'      => $IconTrue,
            'ICON_FALSE'     => $IconFalse === '' ? $IconTrue : $IconFalse
        ];
    }

    /**
     * Anzeige einer Boolean-Variable ohne Aktion, der Schalter ist dort nicht zulässig.
     *
     * @access public
     * @param string $Off Übersetzter Text für false.
     * @param string $On Übersetzter Text für true.
     * @param string $Icon Symbol der Variable.
     * @param int $Color Farbe bei true, -1 für keine. Die Kachel-Visualisierung füllt damit die ganze Kachel.
     * @return array Die Darstellung.
     */
    public static function State(string $Off, string $On, string $Icon = '', int $Color = -1): array
    {
        return [
            'PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
            'ICON'         => $Icon,
            'OPTIONS'      => json_encode(array_map(static fn (array $Option): array => [
                'Value'              => $Option[0],
                'Caption'            => $Option[1],
                'IconActive'         => false,
                'IconValue'          => '',
                'ColorActive'        => $Option[2] !== -1,
                'ColorValue'         => $Option[2],
                'ContentColorActive' => false,
                'ContentColorValue'  => -1
            ], [[false, $Off, -1], [true, $On, $Color]]))
        ];
    }

    /**
     * Anzeige eines Textes.
     *
     * @access public
     * @param bool $Multiline True für mehrzeilige Texte.
     * @return array Die Darstellung.
     */
    public static function Text(bool $Multiline = false): array
    {
        return ['PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION, 'MULTILINE' => $Multiline];
    }

    /**
     * Anzeige einer ganzen Zahl.
     *
     * @access public
     * @return array Die Darstellung.
     */
    public static function Number(): array
    {
        return ['PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION, 'DIGITS' => 0];
    }

    /**
     * Eingabefeld für eine bedienbare Variable.
     *
     * @access public
     * @return array Die Darstellung.
     */
    public static function Input(): array
    {
        return ['PRESENTATION' => VARIABLE_PRESENTATION_VALUE_INPUT];
    }

    /**
     * HTML-Inhalt ohne Ränder.
     *
     * @access public
     * @return array Die Darstellung.
     */
    public static function HTML(): array
    {
        return ['PRESENTATION' => VARIABLE_PRESENTATION_WEB_CONTENT, 'HTML_TYPE' => 0, 'PADDING' => true];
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
