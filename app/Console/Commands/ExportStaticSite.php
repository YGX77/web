<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Event;
use App\Models\Package;
use App\Models\Post;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;

/**
 * Renders the public website to plain HTML files (e.g. for GitHub Pages).
 * Only public, read-only pages are exported; login, checkout, the learner area and
 * the admin panel need the PHP server and are not part of the static preview.
 *
 *   APP_URL=https://user.github.io/repo STATIC_EXPORT=true php artisan site:export _site
 */
class ExportStaticSite extends Command
{
    protected $signature = 'site:export {dir=_site : Output directory}';

    protected $description = 'Export the public pages as a static HTML site';

    public function handle(Kernel $kernel): int
    {
        $out = base_path($this->argument('dir'));
        File::deleteDirectory($out);
        File::ensureDirectoryExists($out);

        config(['app.static_export' => true, 'session.driver' => 'array']);
        URL::forceRootUrl(rtrim(config('app.url'), '/'));
        URL::forceScheme(parse_url(config('app.url'), PHP_URL_SCHEME) ?: 'https');

        $paths = ['/', '/about', '/dr-ahmed-gad', '/courses', '/packages', '/events', '/blog', '/library',
            '/testimonials', '/faq', '/contact', '/certificates/verify', '/login', '/register', '/forgot-password',
            '/sitemap.xml', '/robots.txt'];
        foreach (Course::published()->get() as $course) {
            $paths[] = '/courses/'.$course->slug;
        }
        foreach (['recorded', 'live', 'program'] as $type) {
            $paths[] = '/courses?type='.$type;
        }
        foreach (Category::all() as $category) {
            $paths[] = '/courses?category='.$category->slug;
        }
        foreach (Package::published()->get() as $package) {
            $paths[] = '/packages/'.$package->slug;
        }
        foreach (Event::where('status', 'published')->get() as $event) {
            $paths[] = '/events/'.$event->slug;
        }
        foreach (Post::published()->get() as $post) {
            $paths[] = '/blog/'.$post->slug;
        }
        foreach (Certificate::whereNull('revoked_at')->get() as $certificate) {
            $paths[] = '/certificates/'.$certificate->code;
        }

        $count = 0;
        $root = rtrim(URL::to('/'), '/');
        $rewrites = [];
        foreach ($paths as $path) {
            if (str_contains($path, '?')) {
                $dir = rtrim(dirname($this->fileFor($path)), '/').'/';
                [$base, $query] = explode('?', $path, 2);
                parse_str($query, $params);
                $href = $root.$base.'?'.str_replace('&', '&amp;', \Illuminate\Support\Arr::query($params));
                $rewrites[$href] = $root.implode('/', array_map('rawurlencode', explode('/', $dir)));
            }
        }
        foreach ($paths as $path) {
            $response = $kernel->handle($request = Request::create($path, 'GET'));
            $kernel->terminate($request, $response);
            if ($response->getStatusCode() !== 200) {
                $this->warn("skip {$path} ({$response->getStatusCode()})");

                continue;
            }
            File::ensureDirectoryExists(dirname($file = $out.$this->fileFor($path)));
            $html = $response->getContent();
            if (str_ends_with($file, '.html')) {
                // Longest first so "?type=live" never clobbers a longer query.
                uksort($rewrites, fn ($a, $b) => strlen($b) <=> strlen($a));
                $html = str_replace(array_map(fn ($u) => '"'.$u.'"', array_keys($rewrites)), array_map(fn ($u) => '"'.$u.'"', $rewrites), $html);
            }
            if (str_ends_with($file, '.html')) {
                // Any other filtered/sorted link falls back to the unfiltered page.
                $html = preg_replace('~"('.preg_quote($root, '~').'/[^"?#]*)\?[^"]*"~', '"$1"', $html);
            }
            File::put($file, $html);
            $count++;
        }

        // Friendly 404 page (GitHub Pages serves /404.html for unknown paths).
        $response = $kernel->handle(Request::create('/__static-404__', 'GET'));
        File::put($out.'/404.html', $response->getContent());

        // Static assets.
        foreach (['css', 'js', 'storage'] as $dir) {
            if (is_dir(public_path($dir))) {
                File::copyDirectory(public_path($dir), $out.'/'.$dir);
            }
        }
        foreach (['favicon.ico'] as $file) {
            if (is_file(public_path($file))) {
                File::copy(public_path($file), $out.'/'.$file);
            }
        }
        File::put($out.'/.nojekyll', '');

        $this->info("Exported {$count} pages to {$out}");

        return self::SUCCESS;
    }

    /** /courses → /courses/index.html, /courses?type=live → /courses/type-live/index.html */
    private function fileFor(string $path): string
    {
        [$path, $query] = array_pad(explode('?', $path, 2), 2, null);
        if (str_contains(basename($path), '.')) {
            return $path;
        }
        $path = rtrim($path, '/');
        if ($query) {
            parse_str($query, $params);
            $path .= '/'.implode('-', array_map(fn ($k, $v) => "{$k}-{$v}", array_keys($params), $params));
        }

        return $path.'/index.html';
    }
}
