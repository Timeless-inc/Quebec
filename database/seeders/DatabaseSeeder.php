<?php

namespace Database\Seeders;

use App\Models\ApplicationRequest;
use App\Models\Event;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Database\Seeders\ApplicationSeeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::updateOrCreate(['email' => 'adm@adm.com'], [
            'name' => 'Carla Mendes',
            'username' => 'carlamendes',
            'password' => Hash::make('12345678'),
            'cpf' => '123.456.789-00',
            'rg' => '1234567',
            'rg_uf' => 'PE',
            'matricula' => 'CRADT002',
            'role'=> 'Cradt',
        ]);

        User::updateOrCreate(['email' => 'aluno@aluno.com'], [
            'name' => 'Lucas Ferreira da Silva',
            'username' => 'lucasferreira',
            'password' => Hash::make('12345678'),
            'cpf' => '987.654.321-00',
            'rg' => '17654321',
            'rg_uf' => 'PE',
            'matricula' => '20231INFOI0001',
            'role'=> 'Aluno',
        ]);

        User::updateOrCreate(['email' => 'diretor@diretor.com'], [
            'name' => 'Roberto Albuquerque',
            'username' => 'robertoalbuquerque',
            'password' => Hash::make('12345678'),
            'cpf' => '725.426.889-02',
            'rg' => '9235528',
            'rg_uf' => 'PE',
            'matricula' => 'DIR001',
            'role'=> 'Diretor Geral',
        ]);

        if (ApplicationRequest::doesntExist()) {
            $this->call(ApplicationSeeder::class);
        }

        // Inclui os já encerrados e excluídos: rodar o seeder de novo não duplica os eventos.
        if (Event::withoutGlobalScopes()->doesntExist()) {
            $this->call(EventSeeder::class);
        }
    }
}
