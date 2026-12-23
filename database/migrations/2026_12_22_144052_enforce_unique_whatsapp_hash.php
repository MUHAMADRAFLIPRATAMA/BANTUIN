<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $legacyUsers = User::query()
                ->whereNotNull('no_whatsapp')
                ->whereNull('no_whatsapp_hash')
                ->get(['id', 'no_whatsapp']);

            foreach ($legacyUsers as $user) {
                $hash = PhoneNumber::hash($user->no_whatsapp);

                if ($hash === null) {
                    throw new RuntimeException(
                        'Nomor WhatsApp lama tidak valid pada pengguna ID '.$user->id.'. '
                        .'Tinjau data secara manual; migration tidak menghapus data.',
                    );
                }

                DB::table('users')->where('id', $user->id)->update(['no_whatsapp_hash' => $hash]);
            }

            $duplicate = DB::table('users')
                ->select('no_whatsapp_hash')
                ->whereNotNull('no_whatsapp_hash')
                ->groupBy('no_whatsapp_hash')
                ->havingRaw('COUNT(*) > 1')
                ->limit(1)
                ->first();

            if ($duplicate !== null) {
                throw new RuntimeException(
                    'Unique WhatsApp index tidak dapat dibuat karena data lama memiliki nomor duplikat. '
                    .'Tinjau dan selesaikan duplikat secara manual; migration tidak menghapus atau menggabungkan data.',
                );
            }

            Schema::table('users', function (Blueprint $table): void {
                $table->dropIndex('users_no_whatsapp_hash_index');
                $table->unique('no_whatsapp_hash', 'users_no_whatsapp_hash_unique');
            });
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique('users_no_whatsapp_hash_unique');
            $table->index('no_whatsapp_hash');
        });
    }
};
