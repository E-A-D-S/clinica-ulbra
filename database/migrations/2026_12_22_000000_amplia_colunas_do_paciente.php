<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// As colunas eram menores que o que o formulario aceita (ex.: "motivo da consulta" ate 500
// caracteres na validacao, mas coluna de 100). No PostgreSQL isso dava erro 500 ao enviar um
// texto maior que a coluna. Aqui as colunas passam a caber o que a validacao permite.
// So aumenta o tamanho: nenhum dado existente e alterado ou perdido.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->string('name', 120)->change();
            $table->string('address', 150)->change();
            $table->string('consultation', 500)->change();
            $table->string('name_father', 120)->nullable()->change();
            $table->string('address_father', 150)->nullable()->change();
        });
    }

    public function down(): void
    {
        // volta ao tamanho antigo; falha de proposito se algum texto novo nao couber (nao corta dado)
        Schema::table('patients', function (Blueprint $table) {
            $table->string('name', 100)->change();
            $table->string('address', 50)->change();
            $table->string('consultation', 100)->change();
            $table->string('name_father', 100)->nullable()->change();
            $table->string('address_father', 100)->nullable()->change();
        });
    }
};
