<?php

namespace App\Models;

use App\Events\ApplicationStatusBroadcast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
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

        // Só deferido ou indeferido têm resolução. Pendência e complemento deixam o pedido em aberto.
        static::saving(function ($model) {
            if (! $model->isDirty('status')) {
                return;
            }

            if ($model->encerrado()) {
                // Carimba só na mudança de status de um pedido que já existe: não inventa data para registro inserido pronto.
                if ($model->exists && ! $model->isDirty('resolved_at')) {
                    $model->resolved_at = now();
                }
                if ($model->created_at && $model->resolved_at) {
                    $model->tempoResolucao = (int) $model->created_at->diffInHours($model->resolved_at);
                }

                return;
            }

            $model->resolved_at = null;
            $model->tempoResolucao = null;
            if ($model->status !== 'pendente') {
                $model->finalizado_por = null;
            }
        });

        // Telas em tempo real: um aviso por mudança de status, venha de onde vier. O e-mail é outro evento.
        static::updated(function ($model) {
            if ($model->wasChanged('status')) {
                $model->avisarTelas($model->getOriginal('status'));
            }
        });
    }

    // Melhor esforço: com o Reverb fora do ar, a gravação, o sino e o e-mail seguem.
    public function avisarTelas(string $statusAnterior): void
    {
        rescue(fn () => event(new ApplicationStatusBroadcast($this, $statusAnterior, $this->status)));
    }

    public function encaminhamentos()
    {
        return $this->hasMany(RequestForwarding::class, 'requerimento_id');
    }

    public function caminhosAnexos(string $campo): array
    {
        // anexarArquivos recebe json_encode num campo com cast "array" (codificado duas vezes); anexos_finalizacao, uma.
        $valor = $this->getAttribute($campo);
        while (is_string($valor)) {
            $valor = json_decode($valor, true);
        }

        return array_values(array_filter(Arr::flatten((array) $valor)));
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

    // CRADT e Diretor Geral veem todos. Os demais veem os próprios e, o cargo com "consultar", os que passaram por ele.
    public function scopeVisivelPara($query, User $user)
    {
        if ($user->hasAdminAccess()) {
            return $query;
        }

        return $query->where(fn ($q) => $q
            ->where(fn ($proprios) => $proprios->doAluno($user))
            ->when($user->pode('consultar'), fn ($w) => $w->orWhereHas('encaminhamentos', fn ($e) => $e
                ->where('receiver_id', $user->id)
                ->orWhere('sender_id', $user->id))));
    }
}
