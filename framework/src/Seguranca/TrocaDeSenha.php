<?php

namespace Fx\Framework\Seguranca;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;

/**
 * O comando de tela que troca a senha de um usuário (C007): confere a política e o histórico
 * (Senha), grava numa transação e audita na T162 sem a senha nem o hash. Não manda e-mail, ao
 * contrário de sistema/funcoes/senha.php do legado. Quem chama já conferiu a C029 e o registro,
 * ou o link de recuperação.
 */
final class TrocaDeSenha
{
    public const NAO_ACHADO = 'Usuário não encontrado.';
    public const FALHA = 'Não foi possível gravar a senha. Tente de novo.';

    /** Os campos que o comando pede, na janela antes do envio. Com $atual, a troca é da própria pessoa. */
    public static function campos(bool $atual): array
    {
        $campos = $atual ? array(array('id' => 'atual', 'rotulo' => 'Senha atual', 'tipo' => 'texto', 'segredo' => true, 'obrigatorio' => true)) : array();
        $campos[] = array('id' => 'nova', 'rotulo' => 'Nova senha', 'tipo' => 'texto', 'segredo' => true, 'obrigatorio' => true);
        $campos[] = array('id' => 'confirmacao', 'rotulo' => 'Confirme a nova senha', 'tipo' => 'texto', 'segredo' => true, 'obrigatorio' => true);
        return $campos;
    }

    /**
     * @param array<string, mixed> $dados o envio: nova, confirmacao e, com $conferirAtual, atual
     * @param \Closure(): ?string|null $naTransacao roda antes do UPDATE, na mesma transação; a mensagem desfaz tudo
     * @param string $origem de onde veio a troca, para a auditoria
     * @return array{ok: bool} no formato da gravação: erros pelo campo, ou geral
     */
    public static function executar(Contexto $contexto, string $id, array $dados, bool $conferirAtual, ?\DateTimeImmutable $hoje = null, ?\Closure $naTransacao = null, string $origem = ''): array
    {
        $texto = static fn (string $chave): string => is_string($dados[$chave] ?? null) ? $dados[$chave] : '';
        $banco = $contexto->banco;
        $linhas = ctype_digit($id)
            ? $banco->consultar('SELECT C007_Id, ' . implode(', ', Senha::COLUNAS) . ' FROM C007 WHERE C007_Id = ?', array($id))
            : array();
        if (!is_array($linhas) || $linhas === array()) {
            return array('ok' => false, 'geral' => self::NAO_ACHADO);
        }
        $usuario = $linhas[0];
        $erros = Senha::errosDaTroca($texto('nova'), $texto('confirmacao'), $usuario, $conferirAtual ? $texto('atual') : null);
        if ($erros !== array()) {
            return array('ok' => false, 'erros' => self::porCampo($erros));
        }
        $colunas = Senha::gravacao($texto('nova'), $usuario, $hoje ?? new \DateTimeImmutable('today'));
        $sql = 'UPDATE C007 SET ' . implode(', ', array_map(static fn (string $coluna): string => $coluna . ' = ?', array_keys($colunas)))
            . ' WHERE C007_Id = ?';
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $recusa = $naTransacao !== null ? $naTransacao() : null;
        if ($recusa !== null) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => $recusa);
        }
        if ($banco->executar($sql, array_merge(array_values($colunas), array($id))) === false || !$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA);
        }
        Acesso::refletir($banco, 'C007', array('C007_Id' => $id));
        // A T162 é MyISAM e fica fora da transação, como na gravação do formulário. O SQL vai com
        // os ?, e as colunas da senha só como alteradas, mascaradas.
        $auditoria = Auditoria::sql(
            'U',
            'C007',
            $id,
            Auditoria::alterados($usuario, $colunas),
            $sql . ($origem !== '' ? ' | ' . $origem : ''),
            $contexto->usuario,
            $contexto->ip,
            array_fill_keys(Senha::COLUNAS, ''),
        );
        if ($auditoria !== '') {
            $banco->executar($auditoria);
        }
        return array('ok' => true, 'chave' => $id);
    }

    /** A mensagem vai para o campo que a causou; a política e o histórico, para a nova senha. */
    private static function porCampo(array $erros): array
    {
        $porCampo = array();
        foreach ($erros as $erro) {
            $campo = match ($erro) {
                Senha::ATUAL_ERRADA => 'atual',
                Senha::CONFIRMACAO => 'confirmacao',
                default => 'nova',
            };
            $porCampo[$campo] = isset($porCampo[$campo]) ? $porCampo[$campo] . ' ' . $erro : $erro;
        }
        return $porCampo;
    }
}
