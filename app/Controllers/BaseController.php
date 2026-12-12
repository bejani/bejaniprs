<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Security\Csrf;

abstract class BaseController
{
    /** @var array<string, mixed>|null */
    protected ?array $user;

    /** @param array<string, mixed>|null $user */
    public function __construct(?array $user)
    {
        $this->user = $user;
    }

    protected function page(string $view, array $data = [], string $layout = 'public', int $status = 200): void
    {
        render_view($view, array_merge([
            'site' => app_settings(),
            'user' => $this->user,
            'csrfToken' => Csrf::token(),
            'notice' => flash('success'),
            'problem' => flash('error'),
        ], $data), $layout, $status);
    }

    public function notFound(): void
    {
        $this->page('errors/not-found', [], 'public', 404);
    }

    public function methodNotAllowed(): void
    {
        header('Allow: GET, POST');
        $this->page('errors/not-found', ['message' => 'این روش درخواست پشتیبانی نمی‌شود.'], 'public', 405);
    }
}
