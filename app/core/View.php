<?php
defined('KOPII_APP') or exit('Direct access denied.');

class View
{
    public static function render(string $template, array $data = [], string $layout = 'layouts/main'): void
    {
        extract($data, EXTR_SKIP);
        $templateFile = KOPII_ROOT . '/app/views/' . $template . '.php';
        if (!is_file($templateFile)) {
            throw new RuntimeException("View template not found: {$template}");
        }

        ob_start();
        require $templateFile;
        $content = ob_get_clean();

        clear_old_input();

        // Live search results (app.js) need only the page body. Browsers must not reuse one answer
        // for the other, so the response says it differs by that header.
        if (!headers_sent()) {
            header('Vary: X-Kopii-Partial', false);
        }
        if ($layout === '' || is_partial_request()) {
            echo $content;
            return;
        }

        $layoutFile = KOPII_ROOT . '/app/views/' . $layout . '.php';
        require $layoutFile;
    }

    public static function partial(string $partial, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        require KOPII_ROOT . '/app/views/partials/' . $partial . '.php';
    }
}
