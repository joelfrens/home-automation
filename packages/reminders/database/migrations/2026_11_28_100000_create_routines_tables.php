<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * routines       – daily checklists with a time window, e.g. "Leave for school" 07:45–08:45 on school days
 * routine_items  – what's on the list ("water bottle"), optionally for one child or only when cold/rainy
 * routine_checks – what was ticked, per item, child and day (a new day starts with nothing ticked)
 * days_off       – INSET days and holidays: school routines are hidden on these dates
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('routines', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->foreignId('child_id')->nullable()->constrained('children')->nullOnDelete(); // null = everyone
            $table->string('starts_at', 5);               // "07:45", household time
            $table->string('ends_at', 5);                 // "08:45": the widget moves on at this time
            $table->json('days');                         // ISO weekdays, [1,2,3,4,5] = Monday–Friday
            $table->boolean('school_day')->default(true); // hidden on days off
            $table->boolean('prepares_next_morning')->default(false); // shows tomorrow's morning list
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('routine_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('routine_id')->constrained('routines')->cascadeOnDelete();
            $table->string('label', 100);
            $table->foreignId('child_id')->nullable()->constrained('children')->cascadeOnDelete(); // only for this child
            $table->json('condition')->nullable();        // {"below":5}, {"rain":50}, {"days":[2]}; null = always
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('routine_checks', function (Blueprint $table) {
            $table->id();
            $table->string('item_key', 40);               // "item:12", or "event:5" for a need from an event
            $table->foreignId('child_id')->nullable()->constrained('children')->cascadeOnDelete();
            $table->date('date');                         // household date
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['date', 'item_key']);
        });

        Schema::create('days_off', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('child_id')->nullable()->constrained('children')->cascadeOnDelete(); // null = everyone
            $table->string('reason', 100)->nullable();
            $table->timestamps();

            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('days_off');
        Schema::dropIfExists('routine_checks');
        Schema::dropIfExists('routine_items');
        Schema::dropIfExists('routines');
    }
};
