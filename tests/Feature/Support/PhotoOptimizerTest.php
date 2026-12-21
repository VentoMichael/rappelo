<?php

use App\Support\PhotoOptimizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('local'));

test('a large photo is shrunk and re-encoded as JPEG', function () {
    $photo = UploadedFile::fake()->image('fuite.png', 4000, 3000);

    $stored = app(PhotoOptimizer::class)->store($photo, 'leads/1/1');

    [$width, $height, $type] = getimagesizefromstring(Storage::disk('local')->get($stored['path']));
    expect($stored['path'])->toStartWith('leads/1/1/')->toEndWith('.jpg')
        ->and([$width, $height, $type])->toBe([1600, 1200, IMAGETYPE_JPEG])
        ->and($stored['size'])->toBe(Storage::disk('local')->size($stored['path']));
});

test('a small photo keeps its size', function () {
    $stored = app(PhotoOptimizer::class)->store(UploadedFile::fake()->image('robinet.jpg', 800, 600), 'leads/1/1');

    expect(getimagesizefromstring(Storage::disk('local')->get($stored['path']))[0])->toBe(800);
});

test('a format GD cannot read is stored unchanged', function () {
    $photo = UploadedFile::fake()->createWithContent('photo.heic', 'not really a heic file');

    $stored = app(PhotoOptimizer::class)->store($photo, 'leads/1/1');

    expect(Storage::disk('local')->get($stored['path']))->toBe('not really a heic file');
});
