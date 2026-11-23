<?php

use App\Modules\Admin\Support\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * C §5.3/§7: admin role layer. The permission CATALOG is fixed in code
 * (PermissionCatalog); the database only stores role → permission mappings.
 *
 * Self-built minimal layer with the contracts the doc assigns to
 * spatie/laravel-permission (roles.is_system, owner-irrevocable ★
 * permissions, description, created_by_admin_id) — spatie itself is not
 * installed in this slice [documented deviation, §2 fallback].
 *
 * System roles per C §7.2 [assumption], seeded idempotently.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 64)->unique();
            $table->string('description', 200)->nullable();
            $table->boolean('is_system')->default(false);
            $table->unsignedBigInteger('created_by_admin_id')->nullable();
            $table->timestamps(6);
        });

        Schema::create('admin_role_assignments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('admin_id');
            $table->unsignedBigInteger('role_id');
            $table->dateTime('created_at', 6);

            $table->unique(['admin_id', 'role_id']);
            $table->foreign('admin_id')->references('id')->on('admins')->cascadeOnDelete();
            $table->foreign('role_id')->references('id')->on('admin_roles')->cascadeOnDelete();
        });

        Schema::create('admin_role_permissions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('role_id');
            $table->string('permission', 64);

            $table->unique(['role_id', 'permission']);
            $table->foreign('role_id')->references('id')->on('admin_roles')->cascadeOnDelete();
        });

        // system roles (C §7.2) — owner always holds the full catalog
        foreach (PermissionCatalog::SYSTEM_ROLES as $name => $description) {
            DB::table('admin_roles')->insertOrIgnore([
                'name' => $name,
                'description' => $description,
                'is_system' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach (PermissionCatalog::SYSTEM_ROLES as $name => $description) {
            $roleId = (int) DB::table('admin_roles')->where('name', $name)->value('id');
            $rows = [];
            foreach (PermissionCatalog::grantedPermissions($name) as $permission) {
                $rows[] = ['role_id' => $roleId, 'permission' => $permission];
            }
            if ($rows !== []) {
                DB::table('admin_role_permissions')->insertOrIgnore($rows);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_role_permissions');
        Schema::dropIfExists('admin_role_assignments');
        Schema::dropIfExists('admin_roles');
    }
};
