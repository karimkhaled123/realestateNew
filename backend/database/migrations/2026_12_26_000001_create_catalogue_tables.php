<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 50)->unique();
            $table->string('name_en', 100);
            $table->string('name_ar', 100);
            // schema.org type that tells Google what kind of business this is
            $table->string('schema_type', 50);
        });

        // New kinds of shop are new rows here. Nothing else has to change.
        DB::table('categories')->insert([
            ['slug' => 'restaurants', 'name_en' => 'Restaurants', 'name_ar' => 'مطاعم', 'schema_type' => 'Restaurant'],
            ['slug' => 'supermarkets', 'name_en' => 'Supermarkets', 'name_ar' => 'سوبرماركت', 'schema_type' => 'GroceryStore'],
            ['slug' => 'electronics', 'name_en' => 'Electronics', 'name_ar' => 'إلكترونيات', 'schema_type' => 'ElectronicsStore'],
        ]);

        Schema::create('shops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained();
            $table->string('slug', 120)->unique();
            $table->string('name_en', 120);
            $table->string('name_ar', 120);
            $table->string('area_en', 120);
            $table->string('area_ar', 120);
            $table->string('address_en');
            $table->string('address_ar');
            $table->decimal('lat', 9, 6);
            $table->decimal('lng', 9, 6);
            $table->string('phone', 30)->nullable();
            $table->string('website', 500)->nullable();
            $table->boolean('is_published')->default(false);
            $table->boolean('is_sample')->default(false);
            // The shop asked to be left out: never show it and never read its prices
            $table->boolean('is_opted_out')->default(false);
            $table->string('search_text', 1000);
            $table->timestamps();
            $table->index(['is_published', 'lat', 'lng']);
        });

        Schema::create('shop_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day'); // 0 = Sunday
            $table->time('opens_at');
            $table->time('closes_at'); // at or before opens_at means it closes the next day
            $table->index(['shop_id', 'day']);
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('section_en', 80);
            $table->string('section_ar', 80);
            $table->string('name_en', 150);
            $table->string('name_ar', 150);
            $table->decimal('price', 14, 2);
            $table->char('currency', 3);
            $table->date('price_checked_at');
            $table->string('source_url', 500)->nullable();
            $table->boolean('is_available')->default(true);
            $table->string('search_text', 600);
            $table->timestamps();
            $table->index(['shop_id', 'is_available']);
        });

        Schema::create('price_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->string('reason', 20);
            $table->decimal('reported_price', 14, 2)->nullable();
            $table->char('currency', 3)->nullable();
            $table->string('status', 20)->default('open')->index();
            $table->timestamps();
        });

        // Corrections and removals asked for by shop owners. Text columns are encrypted by the model.
        Schema::create('owner_requests', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20);
            $table->text('shop_name');
            $table->text('contact');
            $table->text('message');
            $table->dateTime('handled_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['owner_requests', 'price_reports', 'items', 'shop_hours', 'shops', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
