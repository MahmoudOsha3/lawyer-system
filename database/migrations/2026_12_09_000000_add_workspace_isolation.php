<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workspaces', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('status')->default('unpaid');
            $table->timestamps();
        });

        $tables = [
            'users',
            'clients',
            'cases',
            'case_payments',
            'case_expenses',
            'case_sessions',
            'case_files',
            'settings',
        ];

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('workspace_id')
                    ->nullable()
                    ->constrained('workspaces')
                    ->restrictOnDelete();
            });
        }

        $legacySettings = DB::table('settings')->orderBy('id')->first();
        $now = now();
        $legacyWorkspaceId = DB::table('workspaces')->insertGetId([
            'name' => $legacySettings->office_name ?? 'المكتب الحالي',
            'status' => 'unpaid',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ($tables as $tableName) {
            DB::table($tableName)->whereNull('workspace_id')->update([
                'workspace_id' => $legacyWorkspaceId,
            ]);
        }

    }

    public function down(): void
    {
        foreach ([
            'settings',
            'case_files',
            'case_sessions',
            'case_expenses',
            'case_payments',
            'cases',
            'clients',
            'users',
        ] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('workspace_id');
            });
        }

        Schema::dropIfExists('workspaces');
    }
};
