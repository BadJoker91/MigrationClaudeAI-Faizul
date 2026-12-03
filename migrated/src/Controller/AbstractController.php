<?php

declare(strict_types=1);

namespace MedCare\Controller;

use MedCare\Http\Response;
use MedCare\View\View;

abstract class AbstractController
{
    public function __construct(protected readonly View $view)
    {
    }

    /** @param array<string, mixed> $data */
    protected function render(string $template, array $data = [], string $title = '', int $status = 200): Response
    {
        return new Response($this->view->render($template, $data, $title), $status);
    }
}
