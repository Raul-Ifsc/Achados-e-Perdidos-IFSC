<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;

/**
 * Ponto de integração com o LDAP institucional do IFSC.
 *
 * Em produção (LDAP_ENABLED=true em config/ldap.php), este serviço deve
 * autenticar o usuário via bind LDAP (host, base_dn e filtro configurados
 * em config/ldap.php) e, no primeiro acesso bem-sucedido, sincronizar
 * (criar/atualizar) o registro correspondente na tabela `usuarios` —
 * de onde o restante do sistema (papéis aluno/servidor, matrícula/siape)
 * é lido normalmente. Também é o ponto de integração para o SSO via Moodle.
 *
 * Enquanto o pacote de LDAP não está instalado (ambiente de
 * desenvolvimento/homologação, ou banca do TCC), o autenticador cai
 * para a verificação local de e-mail/senha na tabela `usuarios`. A tela
 * de login já imita o formato do LDAP real: para Aluno/Servidor, o
 * usuário digita apenas a parte antes do "@" (como no Moodle/SIGAA) e
 * escolhe o perfil; para Responsável (que normalmente não tem e-mail
 * institucional), digita o e-mail completo. O e-mail final é montado em
 * AuthenticatedSessionController antes de chegar até aqui.
 */
class LdapAuthService
{
    public function attempt(string $email, string $password): bool
    {
        if (Config::get('ldap.enabled')) {
            return $this->attemptLdap($email, $password);
        }

        return Auth::attempt(['email' => $email, 'password' => $password]);
    }

    /**
     * Bind real contra o diretório LDAP institucional.
     *
     * Implementação de referência (requer a extensão `ldap` do PHP e,
     * idealmente, um pacote como directorytree/ldaprecord-laravel):
     *
     *   $connection = ldap_connect(config('ldap.host'), config('ldap.port'));
     *   ldap_set_option($connection, LDAP_OPT_PROTOCOL_VERSION, 3);
     *   if (config('ldap.use_tls')) { ldap_start_tls($connection); }
     *   $bind = @ldap_bind($connection, $email, $password);
     *   if (!$bind) { return false; }
     *   // localizar/():sincronizar o usuário local a partir do filtro
     *   // configurado em config('ldap.user_filter') e então:
     *   // Auth::login($usuarioLocalCorrespondente);
     *   return true;
     */
    protected function attemptLdap(string $email, string $password): bool
    {
        // TODO (implantação em produção no IFSC): habilitar o bind LDAP real
        // descrito no docblock acima. Por ora, mantém fallback local para
        // não travar o ambiente de homologação caso LDAP_ENABLED seja
        // ativado por engano sem a extensão `ldap` disponível.
        return Auth::attempt(['email' => $email, 'password' => $password]);
    }
}
