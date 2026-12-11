<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ApplicationRequest extends Model
{
    use HasFactory;

    public const STATUS_TEXTOS = [
        'pendente' => 'Pendente',
        'em_andamento' => 'Em Análise',
        'finalizado' => 'Aprovado',
        'indeferido' => 'Indeferido',
    ];

    protected $table = 'requerimentos';

    protected $fillable = [
        'key',
        'nomeCompleto',
        'cpf',
        'celular',
        'email',
        'rg',
        'orgaoExpedidor',
        'campus',
        'matricula',
        'situacao',
        'curso',
        'periodo',
        'turno',
        'tipoRequisicao',
        'anexarArquivos',
        'observacoes',
        'status',
        'motivo',
        'dadosExtra',
        'resolved_at',
        'tempoResolucao'
    ];

    protected $casts = [
        'anexarArquivos' => 'array',
        'dadosExtra' => 'array', // Garante que dadosExtra seja tratado como array
    ];

    protected $attributes = [
        'status' => 'em_andamento',
    ];

    public $incrementing = false;
    protected $keyType = 'string';

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->key)) {
                $model->key = (string) Str::uuid();
            }
        });
    }

    public function forwardingReturned()
    {
        return $this->hasOne(RequestForwarding::class, 'requerimento_id')
            ->where('is_returned', true) 
            ->latest();  
    }

    public function forwarding()
{
    return $this->hasOne(RequestForwarding::class, 'requerimento_id')
        ->latest();  
}

    // Já decidido (deferido ou indeferido): o aluno não altera nem exclui.
    public function encerrado(): bool
    {
        return in_array($this->status, ['finalizado', 'indeferido']);
    }

    // Requerimentos do próprio aluno: pelo CPF e, sem CPF no cadastro, pelo e-mail.
    public function scopeDoAluno($query, User $user)
    {
        return $user->cpf ? $query->whereIn('cpf', User::formasDoCpf($user->cpf)) : $query->where('email', $user->email);
    }

    // Aluno vê só os próprios; CRADT, Diretor Geral e cargos de análise veem todos.
    public function scopeVisivelPara($query, User $user)
    {
        return $user->role === 'Aluno' ? $query->doAluno($user) : $query;
    }
}
