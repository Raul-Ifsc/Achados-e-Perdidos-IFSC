<?php

namespace App\Models;

use App\Enums\TipoUsuario;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Usuário do sistema (tabela `usuarios`).
 *
 * Especializado em Aluno (matrícula) ou Servidor (siape, setor),
 * conforme o diagrama de classes do relatório técnico. Em produção,
 * a autenticação real ocorre via LDAP institucional do IFSC
 * (ver App\Services\LdapAuthService); os campos de senha locais
 * servem de fallback para ambiente de desenvolvimento/homologação.
 */
class User extends Authenticatable
{
    use HasFactory, HasUuids, Notifiable;

    protected $table = 'usuarios';

    protected $fillable = [
        'nome',
        'email',
        'password',
        'tipo',
        'matricula',
        'siape',
        'setor',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'tipo' => TipoUsuario::class,
            'email_verified_at' => 'datetime',
            'administrador' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /** Qualquer servidor (comum ou administrador): gerencia os itens. */
    public function isServidor(): bool
    {
        return $this->tipo === TipoUsuario::SERVIDOR;
    }

    /**
     * Servidor administrador: além de gerenciar itens, vê todos os usuários,
     * cadastra/gerencia responsáveis e promove outros servidores.
     */
    public function isAdministrador(): bool
    {
        return $this->isServidor() && $this->administrador;
    }

    /** Nome do perfil para exibir na tela. */
    public function rotulo(): string
    {
        return $this->isAdministrador() ? 'Servidor administrador' : $this->tipo->label();
    }

    public function isAluno(): bool
    {
        return $this->tipo === TipoUsuario::ALUNO;
    }

    public function isResponsavel(): bool
    {
        return $this->tipo === TipoUsuario::RESPONSAVEL;
    }

    /** Exclusivo de Responsável: todos os alunos pelos quais ele responde. */
    public function alunosVinculados()
    {
        return $this->belongsToMany(User::class, 'aluno_responsavel', 'responsavel_id', 'aluno_id')
            ->withTimestamps();
    }

    /** Exclusivo de Aluno: todos os responsáveis vinculados a ele. */
    public function responsaveisVinculados()
    {
        return $this->belongsToMany(User::class, 'aluno_responsavel', 'aluno_id', 'responsavel_id')
            ->withTimestamps();
    }

    /** Quem deve receber os avisos do aluno: ele mesmo e seus responsáveis. */
    public function destinatariosDeAviso()
    {
        return collect([$this])->merge($this->responsaveisVinculados);
    }

    /** Itens cadastrados por este usuário. */
    public function itensCadastrados()
    {
        return $this->hasMany(Item::class, 'usuario_id');
    }

    /** Itens dos quais este usuário é o dono confirmado. */
    public function itensComoDono()
    {
        return $this->hasMany(Item::class, 'dono_id');
    }

    /** Reivindicações ("É meu") feitas por este aluno. */
    public function reivindicacoes()
    {
        return $this->hasMany(Reivindicacao::class, 'aluno_id');
    }

    /** Registros de custódia sob responsabilidade deste servidor. */
    public function custodias()
    {
        return $this->hasMany(ItemEncontrado::class, 'responsavel_id');
    }

    /**
     * Sobrescreve o envio padrão (em inglês) da notificação de redefinição
     * de senha do Laravel por uma versão em português.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\RedefinirSenhaNotification($token));
    }
}
