<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Elimina los datos de plan y pago de las cuentas y permite que el año de
     * nacimiento del usuario principal quede vacío.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasColumn('cuentas', 'plan')) {
            Schema::table('cuentas', function (Blueprint $table) {
                $table->dropColumn('plan');
            });
        }

        if (Schema::hasColumn('cuentas', 'datos_de_pago')) {
            Schema::table('cuentas', function (Blueprint $table) {
                $table->dropColumn('datos_de_pago');
            });
        }

        // Laravel 9 necesita doctrine/dbal para modificar columnas, así que en
        // MySQL lo hacemos con SQL nativo. En instalaciones nuevas la columna
        // ya se crea como nullable (ver migration de usuarios).
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `usuarios` MODIFY `anoNacimiento` INT NULL');
        } elseif (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "usuarios" ALTER COLUMN "anoNacimiento" DROP NOT NULL');
        }
    }

    /**
     * Revert the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('cuentas', function (Blueprint $table) {
            if (! Schema::hasColumn('cuentas', 'plan')) {
                $table->enum('plan', ['basico', 'premium', 'vip'])->default('basico');
            }

            if (! Schema::hasColumn('cuentas', 'datos_de_pago')) {
                $table->string('datos_de_pago')->default('No requerido');
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::table('usuarios')->whereNull('anoNacimiento')->update(['anoNacimiento' => 0]);
            DB::statement('ALTER TABLE `usuarios` MODIFY `anoNacimiento` INT NOT NULL');
        } elseif (DB::getDriverName() === 'pgsql') {
            DB::table('usuarios')->whereNull('anoNacimiento')->update(['anoNacimiento' => 0]);
            DB::statement('ALTER TABLE "usuarios" ALTER COLUMN "anoNacimiento" SET NOT NULL');
        }
    }
};
