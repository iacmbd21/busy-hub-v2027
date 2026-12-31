<?php
namespace App\Core;

final class View
{
    public static function render(string $name, array $data = []): string
    {
        $file = BASE_PATH . '/app/Views/' . $name . '.php';
        if (!is_file($file)) throw new \RuntimeException("View not found: {$name}");
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        $content = ob_get_clean();
        ob_start();
        require BASE_PATH . '/app/Views/layouts/main.php';
        return (string) ob_get_clean();
    }
}
