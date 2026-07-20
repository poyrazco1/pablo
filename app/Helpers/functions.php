<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\Csrf;

/**
 * Global yardımcı fonksiyonlar (görünümlerde ve denetleyicilerde kullanılır).
 */

if (!function_exists('e')) {
    /** HTML kaçışı (XSS koruması). */
    function e(?string $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('url')) {
    /** Uygulama tabanına göre URL üretir. */
    function url(string $path = ''): string
    {
        $base = rtrim((string)Config::get('app.base_url', ''), '/');
        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return url('assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return Csrf::field();
    }
}

if (!function_exists('old')) {
    /** Form hatalarında eski girdiyi geri getir. */
    function old(string $key, mixed $default = ''): mixed
    {
        return $_SESSION['_old'][$key] ?? $default;
    }
}

if (!function_exists('format_date')) {
    function format_date(?string $date, string $format = 'd.m.Y'): string
    {
        if (empty($date)) return '—';
        try {
            return (new DateTime($date))->format($format);
        } catch (Exception $e) {
            return '—';
        }
    }
}

if (!function_exists('format_datetime')) {
    function format_datetime(?string $date): string
    {
        return format_date($date, 'd.m.Y H:i');
    }
}

if (!function_exists('time_ago')) {
    function time_ago(?string $datetime): string
    {
        if (empty($datetime)) return '—';
        $ts = strtotime($datetime);
        $diff = time() - $ts;
        if ($diff < 60) return 'az önce';
        if ($diff < 3600) return floor($diff / 60) . ' dk önce';
        if ($diff < 86400) return floor($diff / 3600) . ' saat önce';
        if ($diff < 604800) return floor($diff / 86400) . ' gün önce';
        return format_date($datetime);
    }
}

if (!function_exists('nl2p')) {
    /** Metni güvenli paragraflara çevir (markdown-benzeri hafif render). */
    function nl2p(?string $text): string
    {
        if (empty($text)) return '';
        $blocks = preg_split('/\n\s*\n/', trim($text));
        $out = '';
        foreach ($blocks as $block) {
            $out .= '<p>' . nl2br(e($block)) . '</p>';
        }
        return $out;
    }
}

if (!function_exists('str_limit')) {
    function str_limit(?string $text, int $limit = 100): string
    {
        $text = (string)$text;
        if (mb_strlen($text) <= $limit) return $text;
        return mb_substr($text, 0, $limit) . '…';
    }
}

if (!function_exists('percent')) {
    function percent(float|int $part, float|int $total): int
    {
        if ($total <= 0) return 0;
        return (int)round(($part / $total) * 100);
    }
}

if (!function_exists('slugify')) {
    function slugify(string $text): string
    {
        $tr = ['ç'=>'c','ğ'=>'g','ı'=>'i','ö'=>'o','ş'=>'s','ü'=>'u','Ç'=>'c','Ğ'=>'g','İ'=>'i','Ö'=>'o','Ş'=>'s','Ü'=>'u'];
        $text = strtr($text, $tr);
        $text = preg_replace('/[^a-zA-Z0-9]+/', '-', $text);
        return trim(strtolower($text), '-');
    }
}

if (!function_exists('markdown_light')) {
    /**
     * Hafif Markdown render (başlık, kalın, italik, liste, kod).
     * Tam bir Markdown motoru değildir; ders içerikleri için yeterlidir.
     * XSS güvenliği için önce kaçış yapılır, sonra biçimlendirme uygulanır.
     */
    function markdown_light(?string $md): string
    {
        if (empty($md)) return '';
        $md = str_replace("\r\n", "\n", $md);
        $lines = explode("\n", $md);
        $html = '';
        $inList = false;
        $inOl = false;
        $inCode = false;

        foreach ($lines as $line) {
            // Kod bloğu
            if (preg_match('/^```/', $line)) {
                if ($inCode) { $html .= "</code></pre>\n"; $inCode = false; }
                else { $html .= "<pre><code>"; $inCode = true; }
                continue;
            }
            if ($inCode) { $html .= e($line) . "\n"; continue; }

            $trimmed = trim($line);
            if ($trimmed === '') {
                if ($inList) { $html .= "</ul>\n"; $inList = false; }
                if ($inOl) { $html .= "</ol>\n"; $inOl = false; }
                continue;
            }

            // Başlıklar
            if (preg_match('/^(#{1,4})\s+(.*)$/', $line, $m)) {
                if ($inList) { $html .= "</ul>\n"; $inList = false; }
                if ($inOl) { $html .= "</ol>\n"; $inOl = false; }
                $level = strlen($m[1]) + 1; // h2..h5
                $html .= "<h{$level}>" . inline_md(e($m[2])) . "</h{$level}>\n";
                continue;
            }
            // Sırasız liste
            if (preg_match('/^\s*[-*]\s+(.*)$/', $line, $m)) {
                if ($inOl) { $html .= "</ol>\n"; $inOl = false; }
                if (!$inList) { $html .= "<ul>\n"; $inList = true; }
                $html .= '<li>' . inline_md(e($m[1])) . "</li>\n";
                continue;
            }
            // Sıralı liste
            if (preg_match('/^\s*\d+\.\s+(.*)$/', $line, $m)) {
                if ($inList) { $html .= "</ul>\n"; $inList = false; }
                if (!$inOl) { $html .= "<ol>\n"; $inOl = true; }
                $html .= '<li>' . inline_md(e($m[1])) . "</li>\n";
                continue;
            }
            // Alıntı
            if (preg_match('/^>\s?(.*)$/', $line, $m)) {
                $html .= '<blockquote>' . inline_md(e($m[1])) . "</blockquote>\n";
                continue;
            }
            // Paragraf
            if ($inList) { $html .= "</ul>\n"; $inList = false; }
            if ($inOl) { $html .= "</ol>\n"; $inOl = false; }
            $html .= '<p>' . inline_md(e($trimmed)) . "</p>\n";
        }
        if ($inList) $html .= "</ul>\n";
        if ($inOl) $html .= "</ol>\n";
        if ($inCode) $html .= "</code></pre>\n";
        return $html;
    }
}

if (!function_exists('inline_md')) {
    /** Satır içi biçimlendirme (kaçışı yapılmış metin üzerinde çalışır). */
    function inline_md(string $text): string
    {
        $text = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text);
        $text = preg_replace('/(?<!\*)\*(?!\*)(.+?)(?<!\*)\*(?!\*)/', '<em>$1</em>', $text);
        $text = preg_replace('/`(.+?)`/', '<code>$1</code>', $text);
        return $text;
    }
}

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        return Config::get($key, $default);
    }
}
