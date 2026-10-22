<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

arch()->preset()->php();
arch()->preset()->strict();
arch()->preset()->security();

arch('env is read only in config')
    ->expect('env')
    ->not->toBeUsed();

it('has no word of a host application', function (): void {
    $root = dirname(__DIR__);

    foreach ([...File::allFiles($root.'/src'), ...File::allFiles($root.'/config')] as $file) {
        expect($file->getContents())->not->toMatch('/\b(dsc|performer|member|gender|site)\b/i', $file->getRelativePathname());
    }
});
