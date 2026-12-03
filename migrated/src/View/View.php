<?php

declare(strict_types=1);

namespace MedCare\View;

use RuntimeException;
use Throwable;

/**
 * Renders plain-PHP templates from templates/ inside templates/layout.php
 * (replaces CakePHP .ctp views). Always escape output with e().
 */
final class View
{
    /** @param array<string, mixed> $shared variables available to every template */
    public function __construct(
        private readonly string $templateDir,
        private array $shared = [],
    ) {
    }

    public function share(string $name, mixed $value): void
    {
        $this->shared[$name] = $value;
    }

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data = [], string $title = ''): string
    {
        $content = $this->renderFile($template, $data);

        return $this->renderFile('layout', ['content' => $content, 'title' => $title] + $data);
    }

    /** @param array<string, mixed> $vars */
    public function renderFile(string $template, array $vars = []): string
    {
        if (!preg_match('#^[a-z0-9_/-]+$#', $template)) {
            throw new RuntimeException("Invalid template name: $template");
        }

        $file = $this->templateDir . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("Template not found: $template");
        }

        $vars += $this->shared;

        ob_start();
        try {
            (/** @param array<string, mixed> $__vars */ static function (string $__file, array $__vars): void {
                extract($__vars, EXTR_SKIP);
                require $__file;
            })($file, $vars);
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        return (string) ob_get_clean();
    }
}
