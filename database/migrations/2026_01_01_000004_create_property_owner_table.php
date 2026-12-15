<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_owner', function (Blueprint $table) {
            $table->string('property_id', 191);
            $table->string('user_id', 191);
            $table->timestamps();

            $table->primary(['property_id', 'user_id']);
            $table->index('user_id');

            $table->foreign('property_id')
                ->references('id')
                ->on('properties')
                ->cascadeOnDelete();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();
        });

        // Backfill existing single-owner assignments into pivot table
        $now = now();
        $rows = DB::table('properties')
            ->whereNotNull('owner_id')
            ->where('owner_id', '!=', '')
            ->get(['id', 'owner_id'])
            ->map(fn ($row) => [
                'property_id' => $row->id,
                'user_id' => $row->owner_id,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->all();

        if ($rows !== []) {
            DB::table('property_owner')->insertOrIgnore($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('property_owner');
    }
};
