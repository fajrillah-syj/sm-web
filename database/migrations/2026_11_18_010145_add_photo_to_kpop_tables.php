<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->string('photo')->nullable()->after('debut_date');
        });

        Schema::table('artists', function (Blueprint $table) {
            $table->string('photo')->nullable()->after('position');
        });
    }

    public function down(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->dropColumn('photo');
        });

        Schema::table('artists', function (Blueprint $table) {
            $table->dropColumn('photo');
        });
    }
};