<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Ubah notasi matematika dan kimia yang diketik sebagai teks biasa menjadi
 * HTML aman memakai kelas rumus yang sudah ada. Teks Arab tidak diubah di sini,
 * tetapi HtmlSanitizer memberi arah tulis otomatis saat teks dibungkus.
 */
final class MathText
{
    private const TOKEN_START = "\x02MATH";
    private const TOKEN_END = "\x03";

    private const ELEMENTS = 'H He Li Be B C N O F Ne Na Mg Al Si P S Cl Ar K Ca '
        . 'Sc Ti V Cr Mn Fe Co Ni Cu Zn Ga Ge As Se Br Kr Rb Sr Y Zr Nb Mo Tc Ru '
        . 'Rh Pd Ag Cd In Sn Sb Te I Xe Cs Ba La Ce Pr Nd Pm Sm Eu Gd Tb Dy Ho Er '
        . 'Tm Yb Lu Hf Ta W Re Os Ir Pt Au Hg Tl Pb Bi Po At Rn Fr Ra Ac Th Pa U '
        . 'Np Pu Am Cm Bk Cf Es Fm Md No Lr Rf Db Sg Bh Hs Mt Ds Rg Cn Nh Fl Mc '
        . 'Lv Ts Og';

    /** @var array<string, string> */
    private const SYMBOLS = [
        'pi' => 'π',
        'alpha' => 'α',
        'beta' => 'β',
        'gamma' => 'γ',
        'delta' => 'δ',
        'Delta' => 'Δ',
        'epsilon' => 'ε',
        'theta' => 'θ',
        'lambda' => 'λ',
        'mu' => 'μ',
        'sigma' => 'σ',
        'omega' => 'ω',
        'infty' => '∞',
        'times' => '×',
        'div' => '÷',
        'pm' => '±',
        'mp' => '∓',
        'leq' => '≤',
        'ge' => '≥',
        'geq' => '≥',
        'neq' => '≠',
        'ne' => '≠',
        'approx' => '≈',
        'sim' => '∼',
        'to' => '→',
        'rightarrow' => '→',
        'leftarrow' => '←',
        'Rightarrow' => '⇒',
        'Leftarrow' => '⇐',
        'cdot' => '·',
        'circ' => '∘',
        'degree' => '°',
        'percent' => '%',
        'sum' => '∑',
        'int' => '∫',
        'prod' => '∏',
    ];

    public static function convert(?string $text): string
    {
        $out = (string)$text;
        if ($out === '') {
            return '';
        }

        $fragments = [];
        $store = static function (string $html) use (&$fragments): string {
            $token = self::TOKEN_START . count($fragments) . self::TOKEN_END;
            $fragments[] = $html;
            return $token;
        };

        $out = self::latex($out, $store);
        $out = self::symbols($out);
        $out = self::plain($out, $store);

        $safe = htmlspecialchars($out, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        foreach ($fragments as $index => $fragment) {
            $safe = str_replace(self::TOKEN_START . $index . self::TOKEN_END, $fragment, $safe);
        }

        return $safe;
    }

    private static function latex(string $text, callable $store): string
    {
        $text = preg_replace_callback(
            '/\\\\(?:dfrac|tfrac|frac)\{([^{}]*)\}\{([^{}]*)\}/u',
            static fn(array $m): string => $store(self::fraction($m[1], $m[2])),
            $text
        ) ?? $text;

        $text = preg_replace_callback(
            '/\\\\sqrt(?:\[([^{}\]]*)\])?\{([^{}]*)\}/u',
            static fn(array $m): string => $store(self::root($m[1] ?? '', $m[2])),
            $text
        ) ?? $text;

        $text = preg_replace_callback(
            '/\\\\(sum|int|prod)(?:_\{([^{}]*)\})?(?:\^\{([^{}]*)\})?/u',
            static fn(array $m): string => $store(self::nary($m[1], $m[2] ?? '', $m[3] ?? '')),
            $text
        ) ?? $text;

        $text = preg_replace_callback(
            '/([A-Za-z]|\d+)\^\{([^{}]*)\}/u',
            static fn(array $m): string => $store(self::script($m[1], $m[2], 'sup')),
            $text
        ) ?? $text;

        $text = preg_replace_callback(
            '/([A-Za-z]|\d+)_\{([^{}]*)\}/u',
            static fn(array $m): string => $store(self::script($m[1], $m[2], 'sub')),
            $text
        ) ?? $text;

        return $text;
    }

    private static function symbols(string $text): string
    {
        return preg_replace_callback(
            '/\\\\([A-Za-z]+)/u',
            static function (array $m): string {
                $key = (string)$m[1];
                if (isset(self::SYMBOLS[$key])) {
                    return self::SYMBOLS[$key];
                }
                $lower = strtolower($key);
                return isset(self::SYMBOLS[$lower]) ? self::SYMBOLS[$lower] : $m[0];
            },
            $text
        ) ?? $text;
    }

    private static function plain(string $text, callable $store): string
    {
        $text = preg_replace_callback(
            '/(?<![\w])√\s*(\([^()]*\)|[A-Za-z0-9]+)/u',
            static fn(array $m): string => $store(self::root('', $m[1])),
            $text
        ) ?? $text;

        $text = preg_replace_callback(
            '/(?<![\d\/])(\d+(?:\.\d+)?)\s*\/\s*(\d+(?:\.\d+)?)(?![\d\/])/u',
            static fn(array $m): string => $store(self::fraction($m[1], $m[2])),
            $text
        ) ?? $text;

        $text = preg_replace_callback(
            '/([A-Za-z]|\d+)\^(?:\{([^{}]*)\}|(-?\d+(?:\.\d+)?|[A-Za-z]+))/u',
            static fn(array $m): string => $store(self::script($m[1], ($m[2] ?? '') !== '' ? $m[2] : $m[3], 'sup')),
            $text
        ) ?? $text;

        $text = preg_replace_callback(
            '/([A-Za-z]|\d+)_(?:\{([^{}]*)\}|(\d+))/u',
            static fn(array $m): string => $store(self::script($m[1], ($m[2] ?? '') !== '' ? $m[2] : $m[3], 'sub')),
            $text
        ) ?? $text;

        return preg_replace_callback(
            '/\b[A-Z][a-z]?(?:\d*[A-Z][a-z]?)*\d*\b/u',
            static function (array $m) use ($store): string {
                $html = self::chemical($m[0]);
                return $html !== '' ? $store($html) : $m[0];
            },
            $text
        ) ?? $text;
    }

    private static function fraction(string $numerator, string $denominator): string
    {
        return self::open($numerator . '/' . $denominator, 'm-math')
            . '<span class="m-frac">'
            . '<span class="m-num">' . self::esc($numerator) . '</span>'
            . '<span class="m-den">' . self::esc($denominator) . '</span>'
            . '</span></span>';
    }

    private static function script(string $base, string $value, string $kind): string
    {
        $tag = $kind === 'sub' ? 'sub' : 'sup';
        $plain = $base . ($kind === 'sub' ? '_' : '^') . $value;
        return self::open($plain, 'm-math m-script')
            . self::esc($base) . '<' . $tag . '>' . self::esc($value) . '</' . $tag . '>'
            . '</span>';
    }

    private static function root(string $index, string $radicand): string
    {
        $radical = $index !== ''
            ? '<span class="m-root-index">' . self::esc($index) . '</span>'
            : '<span class="m-radic">√</span>';
        $plain = '√' . ($index !== '' ? '[' . $index . ']' : '') . $radicand;

        return self::open($plain, 'm-math m-sqrt') . $radical
            . '<span class="m-radicand">' . self::esc($radicand) . '</span></span>';
    }

    private static function nary(string $operator, string $lower, string $upper): string
    {
        $symbol = match ($operator) {
            'sum' => '∑',
            'int' => '∫',
            'prod' => '∏',
            default => $operator,
        };

        $limits = '';
        if ($lower !== '' || $upper !== '') {
            $limits = '<span class="m-lim">'
                . ($lower !== '' ? '<span class="m-limit-base">' . self::esc($lower) . '</span>' : '')
                . ($upper !== '' ? '<span>' . self::esc($upper) . '</span>' : '')
                . '</span>';
        }

        $plain = '\\' . $operator
            . ($lower !== '' ? '_{' . $lower . '}' : '')
            . ($upper !== '' ? '^{' . $upper . '}' : '');

        return self::open($plain, 'm-math m-nary') . '<span class="m-nary-op">' . $symbol . '</span>'
            . $limits . '</span>';
    }

    private static function chemical(string $token): string
    {
        if (preg_match('/^(?:[A-Z][a-z]?\d*)+$/', $token) !== 1 || preg_match('/\d/', $token) !== 1) {
            return '';
        }

        preg_match_all('/([A-Z][a-z]?)(\d*)/', $token, $matches, PREG_SET_ORDER);
        $elements = self::elementMap();
        foreach ($matches as $part) {
            if (!isset($elements[$part[1]])) {
                return '';
            }
        }

        $html = self::open($token, 'm-math');
        foreach ($matches as $part) {
            $html .= self::esc($part[1]);
            if ($part[2] !== '') {
                $html .= '<sub>' . self::esc($part[2]) . '</sub>';
            }
        }

        return $html . '</span>';
    }

    /** @return array<string, true> */
    private static function elementMap(): array
    {
        static $map = null;
        if ($map === null) {
            $symbols = preg_split('/\s+/', trim(self::ELEMENTS)) ?: [];
            $map = array_fill_keys($symbols, true);
        }

        return $map;
    }

    private static function open(string $plain, string $classes): string
    {
        return '<span class="' . $classes . '" data-plain="' . self::esc($plain) . '">';
    }

    private static function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
