<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Banco sem dados de exemplo: só a conta da CRADT. Os dados de teste continuam no DatabaseSeeder.
 *
 * Rodar em banco zerado (APAGA todos os dados do banco):
 *   php artisan migrate:fresh --seeder=LimpoSeeder
 */
class LimpoSeeder extends Seeder
{
    public function run(): void
    {
        // Mesmo acesso da CRADT no DatabaseSeeder. A senha é padrão: troque depois do primeiro acesso.
        User::firstOrCreate(['email' => 'cradt@cradt.com'], [
            'name' => 'CRADT',
            'username' => 'cradt',
            'password' => Hash::make('12345678'),
            'cpf' => '123.456.789-00',
            'rg' => '1234567',
            'rg_uf' => 'PE',
            'matricula' => 'CRADT001',
            'role' => 'Cradt',
        ]);
    }
}
