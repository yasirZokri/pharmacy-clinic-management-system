<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $oldestId = DB::table('users')->orderBy('id')->value('id');

        if ($oldestId !== null) {
            DB::table('users')->where('id', $oldestId)->update(['role' => 'admin']);
        }
    }

    public function down(): void
    {
        $oldestId = DB::table('users')->orderBy('id')->value('id');

        if ($oldestId !== null) {
            DB::table('users')->where('id', $oldestId)->update(['role' => 'user']);
        }
    }
};
