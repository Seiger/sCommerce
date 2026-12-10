<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Separate opt-in permission for the server-side external-refund recording API.
 *
 * Only administrator role 1 is assigned automatically. The existing refund right
 * is also required at runtime; no manager button or HTTP endpoint is introduced.
 *
 * @since 1.5.0
 */
return new class extends Migration {
    private const KEY = 'scommerce_payment_external_refund';

    /**
     * Register the permission idempotently using the package permission group.
     *
     * @since 1.5.0
     */
    public function up(): void
    {
        if (!Schema::hasTable('permissions_groups') || !Schema::hasTable('permissions')) { return; }
        $group = DB::table('permissions_groups')->where('name', 'Seiger packages')->first();
        $groupId = $group ? $group->id : DB::table('permissions_groups')->insertGetId([
            'name' => 'Seiger packages', 'lang_key' => 'seiger_packages', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $values = ['name' => 'sCommerce: record external refunds', 'lang_key' => 'sCommerce::global.permission_payment_external_refund',
            'group_id' => $groupId, 'disabled' => 0, 'updated_at' => now()];
        if (DB::table('permissions')->where('key', self::KEY)->exists()) {
            DB::table('permissions')->where('key', self::KEY)->update($values);
        } else {
            DB::table('permissions')->insert(['key' => self::KEY, 'created_at' => now()] + $values);
        }
        if (Schema::hasTable('role_permissions') && !DB::table('role_permissions')->where('role_id', 1)->where('permission', self::KEY)->exists()) {
            DB::table('role_permissions')->insert(['role_id' => 1, 'permission' => self::KEY, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    /**
     * Remove only this API permission and its grants; retain shared package permissions.
     *
     * @since 1.5.0
     */
    public function down(): void
    {
        if (Schema::hasTable('role_permissions')) { DB::table('role_permissions')->where('permission', self::KEY)->delete(); }
        if (Schema::hasTable('permissions')) { DB::table('permissions')->where('key', self::KEY)->delete(); }
    }
};
