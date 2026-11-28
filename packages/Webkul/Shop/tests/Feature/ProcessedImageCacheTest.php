<?php

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

class CountingProductImageFilter
{
    public static int $calls = 0;

    public function applyFilter($image)
    {
        self::$calls++;

        return $image->contain((int) (core()->getConfigData('catalog.products.cache_probe_image.width') ?? 40), 40, 'ffffff');
    }
}

beforeEach(function () {
    $this->imageDirectory = sys_get_temp_dir().'/shamim-images-'.bin2hex(random_bytes(8));
    File::makeDirectory($this->imageDirectory);
    config([
        'imagecache.paths' => [$this->imageDirectory],
        'imagecache.templates.probe' => CountingProductImageFilter::class,
        'imagecache.cache_driver' => 'file',
        'cache.stores.file.path' => $this->imageDirectory.'/cache',
        'cache.stores.file.lock_path' => $this->imageDirectory.'/locks',
    ]);
    Cache::forgetDriver('file');
    CountingProductImageFilter::$calls = 0;
    file_put_contents($this->imageDirectory.'/sample.png', (string) image_manager()->create(60, 60)->fill('ff0000')->toPng());
});

afterEach(function () {
    File::deleteDirectory($this->imageDirectory);
});

it('reuses the processed image across requests and supports quoted conditional ETags', function () {
    $first = $this->get('/cache/probe/sample.png')->assertOk()->assertHeader('Content-Type', 'image/png');
    $second = $this->get('/cache/probe/sample.png')->assertOk();
    expect($second->getContent())->toBe($first->getContent())
        ->and(CountingProductImageFilter::$calls)->toBe(1);
    $this->withHeader('If-None-Match', $first->headers->get('ETag'))
        ->get('/cache/probe/sample.png')->assertStatus(304)->assertContent('');
    expect(CountingProductImageFilter::$calls)->toBe(1);
});

it('invalidates cached output when source contents change at the same path', function () {
    $first = $this->get('/cache/probe/sample.png')->assertOk()->getContent();
    file_put_contents($this->imageDirectory.'/sample.png', (string) image_manager()->create(60, 60)->fill('0000ff')->toPng());
    $second = $this->get('/cache/probe/sample.png')->assertOk()->getContent();
    expect($second)->not->toBe($first)->and(CountingProductImageFilter::$calls)->toBe(2);
});

it('invalidates processed output when the processing revision changes', function () {
    $this->get('/cache/probe/sample.png')->assertOk();
    config(['imagecache.revision' => 2]);
    $this->get('/cache/probe/sample.png')->assertOk();
    expect(CountingProductImageFilter::$calls)->toBe(2);
});

it('invalidates processed output when configured dimensions change', function () {
    config(['products.cache_probe_image.width' => 20]);
    $first = $this->get('/cache/probe/sample.png')->assertOk();
    config(['products.cache_probe_image.width' => 30]);
    $second = $this->get('/cache/probe/sample.png')->assertOk();
    expect(getimagesizefromstring($first->getContent())[0])->toBe(20)
        ->and(getimagesizefromstring($second->getContent())[0])->toBe(30)
        ->and(CountingProductImageFilter::$calls)->toBe(2);
});

it('regenerates expired processed output', function () {
    config(['imagecache.lifetime' => 1]);
    $this->get('/cache/probe/sample.png')->assertOk();
    $this->travel(61)->seconds();
    $this->get('/cache/probe/sample.png')->assertOk();
    expect(CountingProductImageFilter::$calls)->toBe(2);
});

it('does not cache missing or broken images and recovers after replacement', function () {
    $this->get('/cache/probe/missing.png')->assertNotFound();
    file_put_contents($this->imageDirectory.'/broken.png', 'invalid');
    $this->get('/cache/probe/broken.png')->assertNotFound();
    copy($this->imageDirectory.'/sample.png', $this->imageDirectory.'/broken.png');
    $this->get('/cache/probe/broken.png')->assertOk();
    $this->get('/cache/unknown/sample.png')->assertNotFound();
});

it('serves a valid image if the cache backend is unavailable', function () {
    Cache::shouldReceive('store')->once()->andThrow(new RuntimeException('Cache unavailable'));
    $this->get('/cache/probe/sample.png')->assertOk();
    expect(CountingProductImageFilter::$calls)->toBe(1);
});

it('returns a retryable response instead of duplicating work when an image lock times out', function () {
    $store = Mockery::mock();
    $lock = Mockery::mock();
    Cache::shouldReceive('store')->once()->andReturn($store);
    $store->shouldReceive('get')->once()->andReturnNull();
    $store->shouldReceive('lock')->once()->andReturn($lock);
    $lock->shouldReceive('block')->once()->andThrow(new LockTimeoutException);
    $this->get('/cache/probe/sample.png')->assertStatus(503)->assertHeader('Retry-After', '1');
    expect(CountingProductImageFilter::$calls)->toBe(0);
});
