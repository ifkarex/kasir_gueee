<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('tenants', 'slug')) {
            Schema::table('tenants', function (Blueprint $table) {
                $table->string('slug')->nullable()->after('nama_tenants');
            });
        }

        $tenants = DB::table('tenants')->get();
        foreach ($tenants as $tenant) {
            if (empty($tenant->slug)) {
                $slug = Str::slug($tenant->nama_tenants);
                $originalSlug = $slug;
                $counter = 1;
                while (DB::table('tenants')->where('slug', $slug)->where('id', '!=', $tenant->id)->exists()) {
                    $slug = $originalSlug . '-' . $counter;
                    $counter++;
                }
                DB::table('tenants')->where('id', $tenant->id)->update(['slug' => $slug]);
            }
        }

        if (!Schema::hasIndex('tenants', 'tenants_slug_unique')) {
            Schema::table('tenants', function (Blueprint $table) {
                $table->string('slug')->unique()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('slug');
        });
    }
};
