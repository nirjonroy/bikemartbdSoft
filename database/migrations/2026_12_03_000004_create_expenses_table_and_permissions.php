<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('expenses')) {
            Schema::create('expenses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('location_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->cascadeOnUpdate()->nullOnDelete();
                $table->date('expense_date');
                $table->string('title');
                $table->longText('content');
                $table->timestamps();

                $table->index(['location_id', 'expense_date']);
            });
        }

        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $expensePermissions = [
                'view expenses',
                'create expenses',
                'edit expenses',
                'delete expenses',
            ];

            foreach ($expensePermissions as $permissionName) {
                Permission::findOrCreate($permissionName, 'web');
            }

            Role::query()
                ->where('guard_name', 'web')
                ->whereIn('name', ['super-admin', 'manager'])
                ->get()
                ->each(fn (Role $role) => $role->givePermissionTo($expensePermissions));

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');

        if (Schema::hasTable('permissions')) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            Permission::query()
                ->where('guard_name', 'web')
                ->whereIn('name', ['view expenses', 'create expenses', 'edit expenses', 'delete expenses'])
                ->delete();

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
};
