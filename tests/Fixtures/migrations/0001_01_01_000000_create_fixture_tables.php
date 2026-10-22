<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('topic');
            $table->boolean('published')->default(true);
            $table->unsignedInteger('views')->default(0);
            $table->timestamps();
        });

        Schema::create('readers', function (Blueprint $table): void {
            $table->id();
            $table->string('language');
            $table->timestamp('seen_at')->nullable();
            $table->timestamps();
        });
    }
};
