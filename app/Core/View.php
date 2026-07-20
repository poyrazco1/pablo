<?php
declare(strict_types=1);

namespace App\Core;

/**
 * View — Basit PHP şablon motoru.
 * Layout desteği: render('dashboard/index', $data, 'app')
 * Kısmi (partial) desteği: $this->partial('partials/card', [...])
 */
final class View
{
    private static string $viewPath = __DIR__ . '/../Views/';

    public static function render(string $template, array $data = [], ?string $layout = 'app'): string
    {
        $content = self::renderPartial($template, $data);

        if ($layout === null) {
            return $content;
        }

        $data['content'] = $content;
        return self::renderPartial('layouts/' . $layout, $data);
    }

    public static function renderPartial(string $template, array $data = []): string
    {
        $file = self::$viewPath . str_replace('.', '/', $template) . '.php';
        if (!is_file($file)) {
            return "<!-- Görünüm bulunamadı: {$template} -->";
        }
        extract($data, EXTR_SKIP);
        ob_start();
        include $file;
        return (string)ob_get_clean();
    }
}
