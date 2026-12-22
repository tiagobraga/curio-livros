<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 32)->nullable()->unique()->after('name');
            $table->string('avatar_url', 512)->nullable()->after('phone');
            $table->string('profile_visibility', 20)->default('public')->after('is_public_readings');
        });

        // Backfill unique usernames for existing real accounts (skip placeholder quick readers)
        $reserved = [
            'login', 'logout', 'register', 'dashboard', 'catalog', 'loans', 'profile',
            'users', 'libraries', 'transactions', 'reviews', 'language', 'admin', 'api',
            'build', 'covers', 'logos', 'images', 'storage', 'up', 'forgot-password',
            'reset-password', 'register-library', 'leituras', 'readings', 'explorar',
            'explore', 'feed', 'rede', 'clubes', 'clubs', 'notificacoes', 'notifications',
            'pedidos', 'borrow-requests', 'perfil', 'seguir', 'follow', 'review-comments',
            'review-likes',
        ];

        $used = [];
        $users = DB::table('users')
            ->select('id', 'name', 'email', 'username')
            ->orderBy('id')
            ->get();

        foreach ($users as $u) {
            if (!empty($u->username)) {
                $used[strtolower($u->username)] = true;
                continue;
            }
            if (str_ends_with(strtolower((string) $u->email), '@local.biblio.invalid')) {
                continue;
            }

            $base = Str::of((string) $u->name)
                ->ascii()
                ->lower()
                ->replaceMatches('/[^a-z0-9]+/', '_')
                ->trim('_')
                ->value();

            if (strlen($base) < 3) {
                $base = 'leitor';
            }
            $base = substr($base, 0, 24);
            $candidate = $base;
            $counter = 1;

            while (in_array($candidate, $reserved, true) || isset($used[$candidate])) {
                $suffix = '_' . $counter;
                $candidate = substr($base, 0, 32 - strlen($suffix)) . $suffix;
                $counter++;
            }

            $used[$candidate] = true;
            DB::table('users')->where('id', $u->id)->update(['username' => $candidate]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'avatar_url', 'profile_visibility']);
        });
    }
};
