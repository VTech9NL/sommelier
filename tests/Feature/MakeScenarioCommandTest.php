<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

afterEach(function (): void {
    File::deleteDirectory(app_path('Recommendations'));
});

it('writes a scenario class', function (): void {
    $this->artisan('make:scenario', ['name' => 'ForYou'])->assertSuccessful();

    expect(File::get(app_path('Recommendations/ForYou.php')))
        ->toContain('namespace App\Recommendations;')
        ->toContain('final class ForYou extends Scenario')
        ->toContain('return ScenarioKind::Recommend;');
});
