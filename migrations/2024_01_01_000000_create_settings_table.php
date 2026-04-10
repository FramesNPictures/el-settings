<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    public function up(): void
    {
        Schema::create(config('el-settings.table'), function (Blueprint $table): void {
            $table->id();
            $table->string('key')->index();
            $table->tinyInteger('type')->index();
            $table->integer('n')->nullable();
            $table->string('s')->nullable();
            $table->text('e')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('el-settings.table'));
    }
};
