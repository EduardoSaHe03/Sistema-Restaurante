<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 80)->nullable()->after('name')->unique();
        });

        DB::table('users')->orderBy('id')->lazy()->each(function ($user): void {
            $base = str($user->email ?: $user->name ?: 'usuario-'.$user->id)
                ->before('@')
                ->ascii()
                ->slug('_')
                ->lower()
                ->value();

            $base = $base !== '' ? $base : 'usuario_'.$user->id;
            $username = $base;
            $counter = 1;

            while (DB::table('users')->where('username', $username)->where('id', '!=', $user->id)->exists()) {
                $username = $base.'_'.$counter;
                $counter++;
            }

            DB::table('users')->where('id', $user->id)->update(['username' => $username]);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_username_unique');
            $table->dropColumn('username');
        });
    }
};
