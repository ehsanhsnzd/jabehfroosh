<?php

namespace Webkul\ImageCache\Http\Controllers;

use Closure;
use Composer\InstalledVersions;
use Exception;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Webkul\Core\Helpers\InstalledPackages;

class ImageCacheController extends Controller
{
    /**
     * The Bagisto logo URL.
     */
    protected const BAGISTO_LOGO = 'https://updates.bagisto.com/bagisto.png';

    /**
     * The current cache template name.
     */
    protected string $template = '';

    /**
     * Get the HTTP response for the requested image.
     */
    public function getResponse(string $template, string $filename): Response
    {
        $this->template = $template;

        return match (strtolower($template)) {
            'original' => $this->getOriginal($filename),
            'download' => $this->getDownload($filename),
            'logo' => $this->getLogo(),
            default => $this->getImage($template, $filename),
        };
    }

    /**
     * Get the HTTP response for a template-processed image.
     */
    protected function getImage(string $template, string $filename): Response
    {
        $templateConfig = $this->getTemplate($template);

        if (! $templateConfig) {
            abort(404, 'Template not found.');
        }

        $path = $this->getImagePath($filename);

        if (! file_exists($path)) {
            abort(404, 'Image not found.');
        }

        try {
            $render = fn () => $this->renderImage($path, $templateConfig);

            // Closures can depend on request state; only cache named filter classes.
            if (! is_string($templateConfig) || ! class_exists($templateConfig)) {
                return $this->buildResponse($render());
            }

            $filterFile = (new \ReflectionClass($templateConfig))->getFileName();
            $key = 'processed-image:'.hash('sha256', serialize([
                $path, hash_file('sha256', $path), $template, $templateConfig, request()->path(),
                $filterFile ? hash_file('sha256', $filterFile) : $templateConfig,
                core()->getConfigData("catalog.products.cache_{$template}_image.width"),
                core()->getConfigData("catalog.products.cache_{$template}_image.height"),
                config('imagecache.revision', 1), config('image.driver'),
                InstalledVersions::getPrettyVersion('intervention/image'),
            ]));
            try {
                $cache = Cache::store(config('imagecache.cache_driver') ?: 'file');
                $content = $cache->get($key);
                if (! is_string($content) || $content === '') {
                    $content = $cache->lock($key.':lock', 60)->block(10, fn () => $cache->remember(
                        $key, max(1, (int) config('imagecache.lifetime', 43200)) * 60, $render
                    ));
                }
            } catch (LockTimeoutException) {
                abort(503, 'Image is being prepared. Please retry.', ['Retry-After' => '1']);
            } catch (Exception $exception) {
                // A cache outage must not hide otherwise valid product images.
                report($exception);
                $content = $render();
            }

            return $this->buildResponse($content);
        } catch (HttpException $exception) {
            throw $exception;
        } catch (Exception) {
            abort(404, 'Unable to process image.');
        }
    }

    protected function renderImage(string $path, mixed $templateConfig): string
    {
        $image = image_manager()->read($path);

        if (is_object($templateConfig) && method_exists($templateConfig, 'applyFilter')) {
            $image = $templateConfig->applyFilter($image);
        } elseif (class_exists($templateConfig)) {
            $filter = new $templateConfig;

            if (method_exists($filter, 'applyFilter')) {
                $image = $filter->applyFilter($image);
            }
        } elseif ($templateConfig instanceof Closure) {
            $image = $templateConfig($image);
        }

        return (string) $image->encodeByMediaType();
    }

    /**
     * Get the logo image from a remote URL.
     */
    protected function getLogo(): Response
    {
        try {
            $content = $this->fetchFromUrl($this->getLogoUrl());

            return $this->buildResponse($content);
        } catch (Exception) {
            abort(404, 'Unable to fetch logo.');
        }
    }

    /**
     * Build the logo URL, appending the packages this installation is running so
     * the tracker can record what its live instances are made up of.
     */
    protected function getLogoUrl(): string
    {
        $url = self::BAGISTO_LOGO;

        $packages = app(InstalledPackages::class)->all();

        if (! empty($packages)) {
            $url .= (str_contains($url, '?') ? '&' : '?').http_build_query(['modules' => $packages]);
        }

        return $url;
    }

    /**
     * Fetch image content from a URL.
     *
     * @throws Exception
     */
    protected function fetchFromUrl(string $url): string
    {
        $domain = config('app.url');

        $options = [
            'http' => [
                'method' => 'GET',
                'protocol_version' => 1.1,
                'header' => "Accept-language: en\r\n".
                    "Domain: $domain\r\n".
                    "User-Agent: Mozilla/5.0 (Windows NT 6.1) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/97.0.4692.71 Safari/537.36\r\n",
            ],
        ];

        $context = stream_context_create($options);

        $data = @file_get_contents($url, false, $context);

        if ($data === false) {
            throw new Exception('Unable to fetch from URL: '.$url);
        }

        return $data;
    }

    /**
     * Get the original image without any transformations.
     */
    protected function getOriginal(string $filename): Response
    {
        $path = $this->getImagePath($filename);

        if (! file_exists($path)) {
            abort(404, 'Image not found.');
        }

        $content = file_get_contents($path);

        return $this->buildResponse($content);
    }

    /**
     * Get the image as a download.
     */
    protected function getDownload(string $filename): Response
    {
        $path = $this->getImagePath($filename);

        if (! file_exists($path)) {
            abort(404, 'Image not found.');
        }

        $content = file_get_contents($path);

        $response = $this->buildResponse($content);

        $response->header('Content-Disposition', 'attachment; filename="'.basename($filename).'"');

        return $response;
    }

    /**
     * Get the full image path from the filename.
     */
    protected function getImagePath(string $filename): string
    {
        $filename = $this->sanitizeFilename($filename);

        $paths = config('imagecache.paths', []);

        foreach ($paths as $basePath) {
            $basePath = realpath(rtrim($basePath, '/'));

            if (! $basePath) {
                continue;
            }

            $realPath = realpath($basePath.'/'.$filename);

            if (
                $realPath
                && str_starts_with($realPath, $basePath.'/')
            ) {
                return $realPath;
            }
        }

        $storageBase = realpath(storage_path('app/public'));

        if ($storageBase) {
            $realPath = realpath($storageBase.'/'.$filename);

            if (
                $realPath
                && str_starts_with($realPath, $storageBase.'/')
            ) {
                return $realPath;
            }
        }

        $publicBase = realpath(public_path());

        if ($publicBase) {
            $realPath = realpath($publicBase.'/'.$filename);

            if (
                $realPath
                && str_starts_with($realPath, $publicBase.'/')
            ) {
                return $realPath;
            }
        }

        $storagePublicBase = realpath(public_path('storage'));

        if ($storagePublicBase) {
            $realPath = realpath($storagePublicBase.'/'.$filename);

            if (
                $realPath
                && str_starts_with($realPath, $storagePublicBase.'/')
            ) {
                return $realPath;
            }
        }

        return storage_path('app/public/'.$filename);
    }

    /**
     * Sanitize the filename to prevent path traversal.
     */
    protected function sanitizeFilename(string $filename): string
    {
        do {
            $sanitized = str_replace(['../', '..\\', '/..', '\\..'], '', $filename);

            if ($sanitized === $filename) {
                break;
            }

            $filename = $sanitized;
        } while (true);

        return ltrim($filename, '/\\');
    }

    /**
     * Get the template class or closure.
     */
    protected function getTemplate(string $template): mixed
    {
        $templates = config('imagecache.templates', []);

        return $templates[$template] ?? null;
    }

    /**
     * Build the HTTP response with the image content.
     */
    protected function buildResponse(string $content): Response
    {
        $mime = finfo_buffer(finfo_open(FILEINFO_MIME_TYPE), $content);

        $eTag = md5($content);

        $maxAge = ($this->template === 'logo' ? 10080 : config('imagecache.lifetime', 43200)) * 60;

        $response = new Response($content, 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'max-age='.$maxAge.', public',
            'Content-Length' => strlen($content),
        ]);
        $response->setEtag($eTag);
        $response->isNotModified(request());

        return $response;
    }
}
