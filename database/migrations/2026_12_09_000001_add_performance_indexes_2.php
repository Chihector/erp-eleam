<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Segunda tanda de índices de rendimiento:
 *
 *  - Actividad Reciente del dashboard: filtros y orden por created_at en los
 *     seis módulos que alimentan el UNION (liquidaciones, licencias, finiquitos,
 *    vacaciones, gastos e ingresos).
 *  - Contratos: vencimientos próximos y contrato vigente por trabajador.
 *  - Estadísticas del dashboard: conteos por estado (vacaciones, finiquitos) y
 *    licencias por estado con su fecha de término.
 *  - Notificaciones: consultas por fecha y deduplicación por JSON.
 *  - Asistencias: días con marca por trabajador para las liquidaciones.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('liquidacions', function (Blueprint $table) {
            $table->index('created_at', 'liquidacions_created_at_index');
        });

        Schema::table('licencias_medicas', function (Blueprint $table) {
            $table->index('created_at', 'licencias_medicas_created_at_index');
            $table->index(['estado', 'fecha_fin'], 'licencias_medicas_estado_fecha_fin_index');
        });

        Schema::table('finiquitos', function (Blueprint $table) {
            $table->index('created_at', 'finiquitos_created_at_index');
            $table->index('estado', 'finiquitos_estado_index');
        });

        Schema::table('vacaciones', function (Blueprint $table) {
            $table->index('created_at', 'vacaciones_created_at_index');
            $table->index('estado', 'vacaciones_estado_index');
        });

        Schema::table('gastos', function (Blueprint $table) {
            $table->index('created_at', 'gastos_created_at_index');
        });

        Schema::table('ingresos', function (Blueprint $table) {
            $table->index('created_at', 'ingresos_created_at_index');
        });

        Schema::table('contratos', function (Blueprint $table) {
            $table->index('fecha_termino', 'contratos_fecha_termino_index');
            $table->index(['trabajador_id', 'fecha_inicio'], 'contratos_trabajador_fecha_inicio_index');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->index('created_at', 'notifications_created_at_index');
        });

        Schema::table('asistencias', function (Blueprint $table) {
            $table->index(['trabajador_id', 'fecha_hora_entrada'], 'asistencias_trabajador_entrada_index');
        });
    }

    public function down(): void
    {
        Schema::table('liquidacions', function (Blueprint $table) {
            $table->dropIndex('liquidacions_created_at_index');
        });

        Schema::table('licencias_medicas', function (Blueprint $table) {
            $table->dropIndex('licencias_medicas_created_at_index');
            $table->dropIndex('licencias_medicas_estado_fecha_fin_index');
        });

        Schema::table('finiquitos', function (Blueprint $table) {
            $table->dropIndex('finiquitos_created_at_index');
            $table->dropIndex('finiquitos_estado_index');
        });

        Schema::table('vacaciones', function (Blueprint $table) {
            $table->dropIndex('vacaciones_created_at_index');
            $table->dropIndex('vacaciones_estado_index');
        });

        Schema::table('gastos', function (Blueprint $table) {
            $table->dropIndex('gastos_created_at_index');
        });

        Schema::table('ingresos', function (Blueprint $table) {
            $table->dropIndex('ingresos_created_at_index');
        });

        Schema::table('contratos', function (Blueprint $table) {
            $table->dropIndex('contratos_fecha_termino_index');
            $table->dropIndex('contratos_trabajador_fecha_inicio_index');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('notifications_created_at_index');
        });

        Schema::table('asistencias', function (Blueprint $table) {
            $table->dropIndex('asistencias_trabajador_entrada_index');
        });
    }
};
