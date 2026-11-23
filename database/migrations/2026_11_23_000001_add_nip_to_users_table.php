<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nip', 18)->unique()->nullable()->after('id');
        });

        // Set dummy nip for existing rows so next step can make it NOT NULL
        \Illuminate\Support\Facades\DB::table('users')->whereNull('nip')->update(['nip' => '000000000000000000']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('nip', 18)->nullable(false)->change();
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('nip');
            $table->string('email')->nullable(false)->change();
        });
    }
};