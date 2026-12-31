<?php
use Illuminate\Database\Migrations\Migration;
return new class extends Migration {
    public function up(): void { \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'marketing.operar', 'guard_name' => 'web']); app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions(); }
    public function down(): void { /* Conserva las asignaciones administrativas existentes. */ }
};
