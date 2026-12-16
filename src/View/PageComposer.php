<?php

declare(strict_types=1);

namespace AsimCreative\MaintenancePage\View;

use AsimCreative\MaintenancePage\Page;
use AsimCreative\MaintenancePage\PageFactory;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Gives every maintenance::{code} view a $page built for that code.
 * A $page passed in by the caller is left untouched.
 */
final class PageComposer
{
    public function __construct(private readonly PageFactory $factory) {}

    public function compose(View $view): void
    {
        if (preg_match('/^maintenance::(\d{3}|[45]xx)$/', $view->name(), $match) !== 1) {
            return;
        }

        $data = $view->getData();

        if (($data['page'] ?? null) instanceof Page) {
            return;
        }

        $view->with('page', $this->factory->make($this->code($match[1], $data['exception'] ?? null), $data));
    }

    private function code(string $name, mixed $exception): int
    {
        if (ctype_digit($name)) {
            return (int) $name;
        }

        $family = (int) $name[0];
        $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : null;

        return $status !== null && intdiv($status, 100) === $family ? $status : $family * 100;
    }
}
