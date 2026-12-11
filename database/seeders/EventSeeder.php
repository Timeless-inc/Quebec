<?php

namespace Database\Seeders;

use App\Http\Controllers\ApplicationController;
use App\Models\Event;
use App\Models\RequisitionTypeEvent;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Períodos de exemplo em torno de hoje. Cada tipo com evento fica restrito: o aluno só consegue abri-lo dentro do período.
 * Não há eventos passados porque o sistema não os exibe.
 */
class EventSeeder extends Seeder
{
    public function run(): void
    {
        $cradt = User::where('role', 'Cradt')->firstOrFail();
        $aluno = User::where('email', 'aluno@aluno.com')->first();
        $tipos = app(ApplicationController::class)->getTiposRequisicao();

        // [tipo, início e fim em dias a partir de hoje, exceção para um aluno]
        $eventos = [
            [2, -5, 10, null],    // aberto: Ajuste de Matrícula Semestral
            [21, -20, 2, null],   // encerrando: Justificativa de falta ou 2ª chamada
            [20, -10, 25, null],  // aberto: Isenção de disciplinas
            [27, 15, 45, null],   // em breve: Trancamento de Matrícula
            [23, 60, 90, null],   // em breve: Reabertura de Matrícula
            [28, 120, 135, null], // mais adiante: Transferência de Turno
            [27, -1, 6, $aluno],  // exceção: o aluno de teste já pode trancar
        ];

        foreach ($eventos as [$tipo, $inicio, $fim, $excecao]) {
            RequisitionTypeEvent::updateOrCreate(['requisition_type_id' => $tipo], ['requires_event' => true]);

            $comeca = today()->addDays($inicio);
            Event::create([
                'requisition_type_id' => $tipo,
                'title' => $tipos[$tipo] . ' ' . $comeca->year . '.' . ($comeca->month <= 6 ? 1 : 2),
                'start_date' => $comeca,
                'end_date' => today()->addDays($fim),
                'is_active' => true,
                'created_by' => $cradt->id,
                'is_exception' => (bool) $excecao,
                'exception_user_id' => $excecao?->id,
            ]);
        }
    }
}
