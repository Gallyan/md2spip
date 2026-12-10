<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/**
 * Lists the indexable pages, each with its French and English alternates.
 */
final class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $pages = [
            ['fr' => url('/'), 'en' => url('/en'), 'changefreq' => 'weekly', 'priority' => ['fr' => '1.0', 'en' => '0.9']],
            ['fr' => url('/guide'), 'en' => url('/en/guide'), 'changefreq' => 'monthly', 'priority' => ['fr' => '0.8', 'en' => '0.7']],
        ];

        return response()
            ->view('sitemap', ['pages' => $pages, 'lastmod' => $this->lastModified()])
            ->header('Content-Type', 'application/xml');
    }

    /**
     * Date of the deployed commit, written to VERSION by the deployment.
     */
    private function lastModified(): string
    {
        $version = base_path('VERSION');

        if (! file_exists($version)) {
            return now()->toIso8601String();
        }

        return trim((string) (file($version)[1] ?? ''));
    }
}
