<?php

declare(strict_types=1);

namespace Fx\Dominio\Usuario;

use Closure;
use Fx\Framework\Contexto;
use Fx\Framework\Seguranca\TrocaDeSenha;

/**
 * A janela da senha vencida da página logada (frontend/src/sistema/senha.ts) manda ao endereço do Hardness
 * (prog/sistema/funcoes/senha.php, alterar), que o nginx entrega ao framework. O envio e a resposta são os de
 * antes; a troca é a do framework, que chega às tabelas próprias, e o aviso não leva a senha. Como no Hardness,
 * a janela não pede a senha atual. O csrf que ela manda não serve: o Hardness fecha a sessão antes de guardá-lo
 * (sistema/index-framework.php). Quem barra o envio de outro site é a rota, por Rota\Origem.
 */
final class JanelaDaSenha
{
    /**
     * @param array<string, mixed> $post novaSenha e confirmacaoNovaSenha
     * @return array{code: true, dataVencimento: string, email: string, emailEnviado: bool}|array{code: false, data: list<string>}
     */
    public static function alterar(Contexto $contexto, array $post, int $prazoDias, \DateTimeImmutable $hoje, ?Closure $carteiro = null): array
    {
        $texto = static fn (string $campo): string => is_string($post[$campo] ?? null) ? $post[$campo] : '';
        $linhas = $contexto->banco?->consultar("SELECT C007_Email FROM C007 WHERE C007_Id = ? AND C007_Ativo = 'S'", array($contexto->usuario));
        if (!is_array($linhas) || !isset($linhas[0])) {
            return array('code' => false, 'data' => array(TrocaDeSenha::NAO_ACHADO));
        }
        $dados = array('nova' => $texto('novaSenha'), 'confirmacao' => $texto('confirmacaoNovaSenha'));
        $r = TrocaDeSenha::executar($contexto, (string) $contexto->usuario, $dados, false, $hoje, null, 'senha vencida');
        if (!$r['ok']) {
            return array('code' => false, 'data' => array_values($r['erros'] ?? array($r['geral'] ?? TrocaDeSenha::FALHA)));
        }
        return array(
            'code' => true,
            'dataVencimento' => $hoje->modify('+' . $prazoDias . ' days')->format('d/m/Y'),
            'email' => trim((string) $linhas[0]['C007_Email']),
            'emailEnviado' => Recuperacao::avisar($contexto->banco, $contexto->usuario, $carteiro),
        );
    }

    /**
     * O prazo da senha, em dias: o último arquivo que o define vale (configuracoes/_GLOBAL.php e, por cima, as
     * personalizações da base). Lido como texto, sem executar código do Hardness.
     *
     * @param list<string> $arquivos
     */
    public static function prazo(array $arquivos): int
    {
        $prazo = 120;
        foreach ($arquivos as $arquivo) {
            $conteudo = is_file($arquivo) ? (string) file_get_contents($arquivo) : '';
            if (preg_match('/^\s*\$conf\[.ini.\]\[.senhaPrazoVencimentoDias.\]\s*=\s*[\'"]?(\d+)/m', $conteudo, $m) === 1) {
                $prazo = (int) $m[1];
            }
        }
        return $prazo;
    }
}
