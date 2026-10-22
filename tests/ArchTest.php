<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Vtech9\Sommelier\Console\MakeScenarioCommand;
use Vtech9\Sommelier\Engines\Gorse\GorseClient;
use Vtech9\Sommelier\Facades\Sommelier;
use Vtech9\Sommelier\Scenario;

arch()->preset()->php();
arch()->preset()->strict()->ignoring([
    MakeScenarioCommand::class,
    Scenario::class,
    Sommelier::class,
]);
arch()->preset()->security()->ignoring([
    'assert',
]);

arch('only the gorse client calls http')
    ->expect(Http::class)
    ->toOnlyBeUsedIn(GorseClient::class);

arch('env is read only in config')
    ->expect('env')
    ->not->toBeUsed();

it('has no word of a host application', function (): void {
    $root = dirname(__DIR__);

    foreach ([...File::allFiles($root.'/src'), ...File::allFiles($root.'/config')] as $file) {
        expect($file->getContents())->not->toMatch('/\b(dsc|performer|member|gender|site)\b/i', $file->getRelativePathname());
    }
});
