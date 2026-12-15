<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'username',
        'name',
        'email',
        'matricula',
        'second_matricula',
        'rg_uf',
        'cpf',
        'rg',
        'password',
        'role',
        'profile_photo_path'       
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // O CPF liga o aluno aos requerimentos dele: sempre só números, venha de onde vier.
    protected function cpf(): Attribute
    {
        return Attribute::set(fn (?string $valor) => $valor === null ? null : preg_replace('/\D/', '', $valor));
    }

    // Cadastros antigos guardaram o CPF com pontos e traço: a busca precisa aceitar as duas formas.
    public static function formasDoCpf(?string $cpf): array
    {
        $numeros = preg_replace('/\D/', '', (string) $cpf);

        return array_values(array_filter([$numeros, preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{2})$/', '$1.$2.$3-$4', $numeros)]));
    }

    protected function secondMatricula(): Attribute
    {
        return Attribute::set(fn (?string $valor) => $valor ?: null);
    }

    /**
     * Send the password reset notification.
     *
     * @param  string  $token
     * @return void
     */
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new \App\Notifications\ResetPasswordNotification($token));
    }

    public function isDiretorGeral(): bool
    {
        return $this->role === 'Diretor Geral';
    }

    public function hasAdminAccess(): bool
    {
        return in_array($this->role, ['Cradt', 'Diretor Geral']);
    }

    // consultar, decidir ou administrar. CRADT e Diretor Geral têm tudo; os cargos criados, o que foi marcado neles.
    public function pode(string $permissao): bool
    {
        if ($this->hasAdminAccess()) {
            return true;
        }

        $coluna = ['consultar' => 'can_consult', 'decidir' => 'can_decide', 'administrar' => 'can_administer'][$permissao];

        return (bool) \App\Models\Role::where('label', $this->role)->value($coluna);
    }

    public function canReceiveForwardings(): bool
    {
        if ($this->role === 'Diretor Geral') {
            return true;
        }
        return \App\Models\Role::where('label', $this->role)
            ->where('can_receive_forwardings', true)
            ->exists();
    }

    public function getRouteSlug(): string
    {
        return \Illuminate\Support\Str::slug($this->role);
    }

    public function getDashboardRoute(): string
    {
        if (in_array($this->role, ['Cradt'])) {
            return route('cradt');
        }
        if ($this->isDiretorGeral()) {
            return route('diretor-geral.dashboard');
        }
        if ($this->role === 'Aluno') {
            return route('dashboard');
        }
        
        $slug = $this->getRouteSlug();
        if (\App\Models\Role::where('label', $this->role)->exists()) {
            return route('painel.dashboard', ['cargoSlug' => $slug]);
        }

        return route('dashboard'); 
    }
}

