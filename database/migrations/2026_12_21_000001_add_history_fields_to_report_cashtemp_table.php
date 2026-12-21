<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('db_200')->table('report_cashtemp', function (Blueprint $table)
        {
            if (! Schema::connection('db_200')->hasColumn('report_cashtemp', 'tanggal_report'))
            {
                $table->date('tanggal_report')->nullable();
            }

            if (! Schema::connection('db_200')->hasColumn('report_cashtemp', 'saldo_awal_id'))
            {
                $table->unsignedBigInteger('saldo_awal_id')->nullable();
            }

            if (! Schema::connection('db_200')->hasColumn('report_cashtemp', 'is_deleted'))
            {
                $table->boolean('is_deleted')->default(false);
            }

            if (! Schema::connection('db_200')->hasColumn('report_cashtemp', 'deleted_by'))
            {
                $table->unsignedBigInteger('deleted_by')->nullable();
            }

            if (! Schema::connection('db_200')->hasColumn('report_cashtemp', 'deleted_at'))
            {
                $table->timestamp('deleted_at')->nullable();
            }

            if (! Schema::connection('db_200')->hasColumn('report_cashtemp', 'updated_by'))
            {
                $table->unsignedBigInteger('updated_by')->nullable();
            }
        });
    }

    public function down(): void
    {
        $columns = [
            'tanggal_report',
            'saldo_awal_id',
            'is_deleted',
            'deleted_by',
            'deleted_at',
            'updated_by',
        ];

        foreach ($columns as $column)
        {
            if (Schema::connection('db_200')->hasColumn('report_cashtemp', $column))
            {
                Schema::connection('db_200')->table('report_cashtemp', function (Blueprint $table) use ($column)
                {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
