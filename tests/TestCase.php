<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Build the dynamic internal admin panel URL from config('app.admin_panel_path').
     */
    protected function adminUrl(string $path = ''): string
    {
        $base = '/' . trim((string) config('app.admin_panel_path', 'miqa-console-9x72'), '/');
        $suffix = ltrim($path, '/');

        return $suffix !== '' ? "{$base}/{$suffix}" : $base;
    }
}
