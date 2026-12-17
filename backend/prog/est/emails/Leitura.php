<?php

namespace Fx\Prog\Est\Emails;

use Fx\Framework\Contexto;

/**
 * Um e-mail da T139: o cabeçalho (sistema/comunicacaoEmail.php:632-638) e o corpo guardado em
 * T139_Mensagem_Corpo (399-409). O corpo é HTML de fora: o front o mostra isolado (iframe com sandbox).
 * Ficam de fora: buscar o corpo no servidor de e-mail quando a T139 não o tem, os anexos, que vêm da
 * estrutura MIME, e marcar como lido, que é escrita (etc006/form.php:25).
 */
final class Leitura
{
    /** O e-mail do usuário da sessão, na faixa. */
    public static function doUsuario(Contexto $contexto, array $dados): ?array
    {
        return self::ler($contexto, $dados, 'T139_C007_Id', (string) (int) $contexto->usuario);
    }

    /** O e-mail do fornecedor aberto, na lista filha; null sem o fornecedor. */
    public static function doFornecedor(Contexto $contexto, array $dados): ?array
    {
        $fornecedor = (string) ($dados['fornecedor'] ?? '');
        return ctype_digit($fornecedor) ? self::ler($contexto, $dados, 'T139_D024_Id', $fornecedor) : null;
    }

    /**
     * $dono é uma das colunas fixas acima, nunca valor de fora.
     *
     * @return array{email: array<string, string>}|array{erro: string}|null null se o e-mail não existe ou não é dele
     */
    private static function ler(Contexto $contexto, array $dados, string $dono, string $valor): ?array
    {
        $id = (string) ($dados['id'] ?? '');
        if (!ctype_digit($id)) {
            return null;
        }
        $linhas = $contexto->banco?->consultar(
            'SELECT T139_Titulo, T139_De, T139_Para, T139_Cc, T139_Cco, T139_Data_Hora, T139_Mensagem_Corpo FROM T139'
            . ' WHERE T139_Id = ? AND ' . $dono . ' = ?',
            array($id, $valor)
        );
        if (!is_array($linhas)) {
            return array('erro' => 'Não foi possível ler o e-mail.');
        }
        if ($linhas === array()) {
            return null;
        }
        $linha = $linhas[0];
        return array('email' => array(
            'titulo' => (string) ($linha['T139_Titulo'] ?? ''),
            'de' => (string) ($linha['T139_De'] ?? ''),
            'para' => (string) ($linha['T139_Para'] ?? ''),
            'cc' => (string) ($linha['T139_Cc'] ?? ''),
            'cco' => (string) ($linha['T139_Cco'] ?? ''),
            'data' => (string) ($linha['T139_Data_Hora'] ?? ''),
            'corpo' => (string) ($linha['T139_Mensagem_Corpo'] ?? ''),
        ));
    }
}
