<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Менеджеры отдела продаж, чьи диалоги анализируются. Это не пользователи системы:
        // в систему входят руководитель и аналитики, а менеджеры — объект анализа.
        Schema::create('managers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('email')->nullable()->unique();
            $table->timestampsTz();
        });

        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('contact', 150)->nullable()->comment('Телефон, ник или профиль на площадке');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
        Schema::dropIfExists('managers');
    }
};
