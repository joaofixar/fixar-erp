<?php

namespace Fx\Prog\Cad\Cad007;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

final class Regras extends Base
{
    public const MENSAGEM = 'Você  não possui permissão para incluir/alterar/excluir produtos';

    public const CONFLITO_ARQUIVO = 'Deve ser enviado uma Foto ou um Link.';

    public const EXTENSAO_RECUSADA = 'Envie o certificado em PDF ou imagem (jpg, png, gif, webp).';

    public const CAMPO_ARQUIVO = 'T140_Nome_Arquivo';

    // A pasta dos certificados é servida pelo nginx. O .php de dados_usuarios não roda (docs/adr/0035), mas a lista continua: só documento e imagem entram.
    public const EXTENSOES = array('pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp');

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        $alterando = $pedido->acaoId !== null && $pedido->acaoId !== '';
        $preCadastro = $alterando ? self::preCadastro($contexto, $pedido->acaoId) : null;
        return self::pode($alterando ? 'alterar' : 'incluir', $contexto->permissoes, $preCadastro) ? null : self::MENSAGEM;
    }

    /** 186 altera o cadastro completo, 187 o pré-cadastro; incluir aceita qualquer uma. */
    public static function pode(string $operacao, array $permissoes, ?string $preCadastro): bool
    {
        $tem = static function (int $id) use ($permissoes): bool {
            return in_array($id, $permissoes, true);
        };
        if ($operacao === 'incluir') {
            return $tem(186) || $tem(187);
        }
        if ($preCadastro === 'S') {
            return $tem(187);
        }
        return $tem(186);
    }

    /** O pré-cadastro do produto do certificado; null quando não há produto. */
    private static function preCadastro(Contexto $contexto, string $id): ?string
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return null;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT D001_Flag_Pre_Cadastro AS flag FROM T140 LEFT JOIN D001 ON D001_Id = T140_D001_Id WHERE T140_Id = ' . $id . ' LIMIT 1'
        );
        $flag = is_array($linhas) && isset($linhas[0]['flag']) ? (string) $linhas[0]['flag'] : '';
        return $flag === '' ? null : $flag;
    }

    public function campoArquivo(): string
    {
        return self::CAMPO_ARQUIVO;
    }

    public function recusaArquivo(string $nome, array $campos): ?string
    {
        return self::conflitoArquivo($nome, trim((string) ($campos['T140_Link'] ?? '')))
            ?? self::extensaoRecusada($nome);
    }

    /** dados_usuarios/{base}/certificados/{id}.{extensão}, onde o legado guarda e abre (grid_func-ajax.php:39). */
    public function destinoArquivo(string $diretorio, string $id, string $nome, array $registro = array()): string
    {
        return parent::destinoArquivo(rtrim($diretorio, "/\\") . DIRECTORY_SEPARATOR . 'certificados', $id, $nome);
    }

    /**
     * O legado exclui sem conferir a 186/187 (grid_func-ajax.php:19-30); aqui excluir pede o mesmo
     * que alterar, porque a tela não tem C029 própria. Certificado com produto na T303 a
     * conferência de referências já recusa (Servico\Exclusao).
     */
    public function recusaExcluir(Contexto $contexto, string $id): ?string
    {
        return self::pode('alterar', $contexto->permissoes, self::preCadastro($contexto, $id)) ? null : self::MENSAGEM;
    }

    public static function conflitoArquivo(string $nomeArquivo, string $link): ?string
    {
        return trim($nomeArquivo) !== '' && trim($link) !== '' ? self::CONFLITO_ARQUIVO : null;
    }

    public static function extensaoRecusada(string $nomeArquivo): ?string
    {
        $extensao = strtolower(pathinfo(trim($nomeArquivo), PATHINFO_EXTENSION));
        return in_array($extensao, self::EXTENSOES, true) ? null : self::EXTENSAO_RECUSADA;
    }
}
