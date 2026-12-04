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
            $table->string('phone')->nullable()->unique()->after('email');
            $table->string('role')->default('customer')->index()->after('password');
            $table->string('status')->default('active')->index()->after('role');
            $table->string('avatar')->nullable()->after('status');
            $table->string('google_id')->nullable()->unique()->after('avatar');
            $table->string('address_line')->nullable()->after('google_id');
            $table->string('province_code')->nullable()->after('address_line');
            $table->string('province_name')->nullable()->after('province_code');
            $table->string('ward_code')->nullable()->after('province_name');
            $table->string('ward_name')->nullable()->after('ward_code');
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Restore the original NOT NULL constraint while keeping Google-only accounts valid
        // if this migration is rolled back; an empty password cannot authenticate.
        DB::table('users')->whereNull('password')->update(['password' => '']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable(false)->change();
            $table->dropUnique(['phone']);
            $table->dropIndex(['role']);
            $table->dropIndex(['status']);
            $table->dropUnique(['google_id']);
            $table->dropColumn([
                'phone',
                'role',
                'status',
                'avatar',
                'google_id',
                'address_line',
                'province_code',
                'province_name',
                'ward_code',
                'ward_name',
                'deleted_at',
            ]);
        });
    }
};
