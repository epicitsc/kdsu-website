<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('editor')->after('email');
            $table->text('app_authentication_secret')->nullable();
            $table->text('app_authentication_recovery_codes')->nullable();
            $table->timestamp('last_login_at')->nullable();
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->string('slug', 120)->unique();
            $table->boolean('is_home')->default(false)->index();
            $table->string('status', 20)->default('draft')->index();
            $table->json('blocks')->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->boolean('noindex')->default(false);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('news_posts', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 140)->unique();
            $table->date('published_on')->index();
            $table->string('date_label', 60)->nullable();
            $table->string('cover_image')->nullable();
            $table->string('cover_alt', 250)->nullable();
            $table->text('excerpt')->nullable();
            $table->longText('body')->nullable();
            $table->json('gallery')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('placement', 20)->index(); // top, main, footer, legal
            $table->string('heading', 100)->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('menu_items')->cascadeOnDelete();
            $table->string('label', 100);
            $table->json('link')->nullable();
            $table->string('style', 20)->default('link'); // link, button
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('global_sections', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->json('blocks')->nullable();
            $table->timestamps();
        });

        Schema::create('interest_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('email', 254)->unique();
            $table->string('country', 100)->index();
            $table->string('source', 200)->nullable();
            $table->string('status', 20)->default('valid')->index(); // valid, suspicious, blocked
            $table->string('flag_reason', 255)->nullable();
            $table->string('ip_hash', 64)->nullable()->index();
            $table->timestamps();
        });

        Schema::create('blocked_emails', function (Blueprint $table) {
            $table->id();
            $table->string('pattern', 254)->unique();
            $table->string('note', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_emails');
        Schema::dropIfExists('interest_registrations');
        Schema::dropIfExists('global_sections');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('menus');
        Schema::dropIfExists('news_posts');
        Schema::dropIfExists('pages');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'app_authentication_secret', 'app_authentication_recovery_codes', 'last_login_at']);
        });
    }
};
