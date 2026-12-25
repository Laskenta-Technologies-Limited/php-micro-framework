<?php

declare(strict_types=1);

namespace Micro;

/**
 * Plain PHP templates with automatic layout support.
 * Inside a template use e($value) to escape output.
 */
final class View
{
    public function __construct(private string $directory, private ?string $layout = 'layout')
    {
    }

    public function render(string $template, array $data = [], ?string $layout = null): string
    {
        $content = $this->renderFile($template, $data);
        $layout ??= $this->layout;
        if ($layout === null || $layout === '') {
            return $content;
        }
        return $this->renderFile($layout, $data + ['content' => $content]);
    }

    private function renderFile(string $template, array $data): string
    {
        $file = $this->directory . '/' . str_replace('.', '/', $template) . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: $template");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            include $file;
        } finally {
            $output = ob_get_clean();
        }
        return (string) $output;
    }
}
