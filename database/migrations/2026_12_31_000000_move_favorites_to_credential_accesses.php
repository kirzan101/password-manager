<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('credential_accesses', function (Blueprint $table) {
            $table->boolean('is_favorite')->default(false);
        });

        DB::table('credential_accesses')
            ->whereNotNull('profile_id')
            ->whereExists(function ($query) {
                $query->selectRaw('1')->from('credentials')
                    ->whereColumn('credentials.id', 'credential_accesses.credential_id')
                    ->whereColumn('credentials.owner_profile_id', 'credential_accesses.profile_id')
                    ->where('credentials.is_favorite', true);
            })->update(['is_favorite' => true]);

        Schema::table('credentials', function (Blueprint $table) {
            $table->dropColumn('is_favorite');
        });

        Schema::create('credential_access_favorites', function (Blueprint $table) {
            $table->foreignId('credential_access_id')->constrained('credential_accesses')->cascadeOnDelete();
            $table->foreignId('profile_id')->constrained('profiles')->cascadeOnDelete();
            $table->primary(['credential_access_id', 'profile_id']);
        });
    }

    public function down(): void
    {
        Schema::table('credentials', function (Blueprint $table) {
            $table->boolean('is_favorite')->default(false);
        });

        DB::table('credentials')->whereExists(function ($query) {
            $query->selectRaw('1')->from('credential_accesses')
                ->whereColumn('credential_accesses.credential_id', 'credentials.id')
                ->whereColumn('credential_accesses.profile_id', 'credentials.owner_profile_id')
                ->where('credential_accesses.is_favorite', true);
        })->update(['is_favorite' => true]);

        Schema::dropIfExists('credential_access_favorites');

        Schema::table('credential_accesses', function (Blueprint $table) {
            $table->dropColumn('is_favorite');
        });
    }
};
