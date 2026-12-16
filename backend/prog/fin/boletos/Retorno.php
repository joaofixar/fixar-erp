<?php

namespace Fx\Prog\Fin\Boletos;

use Fx\Dominio\Financeiro\Cobranca\Retorno\Arquivo;
use Fx\Dominio\Financeiro\Cobranca\Retorno\ArquivoInvalido;
use Fx\Dominio\Financeiro\Cobranca\Retorno\ContaDoArquivo;
use Fx\Dominio\Financeiro\Cobranca\Retorno\Decisao;
use Fx\Dominio\Financeiro\Cobranca\Retorno\Leitor;
use Fx\Dominio\Financeiro\Cobranca\Retorno\Titulo;
use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Prog\Fin\Receber\Baixa;
use Fx\Prog\Fin\Receber\Titulos;

/**
 * Retorno bancário nativo: importa o arquivo (T037 + uma T038 por título, como o importarRetorno
 * de layouts_remessa/{banco}/retorno_*.php) e já baixa os pagos pela baixa nova (Receber\Baixa),
 * na conta do arquivo, com a regra de Decisao. O que não fecha fica pendente na T038 com o motivo
 * em T038_Descricao_Situacao; Processar de novo relê só as linhas ainda não processadas.
 *
 * A T038 guarda o texto de cada título (T038_String): o processar remonta o arquivo do header,
 * desses textos e do trailer, sem depender do T037_Conteudo_Arquivo (TEXT de 64 KB, que um
 * retorno grande estoura).
 */
final class Retorno
{
    public const JA_IMPORTADO = 'Este arquivo de retorno já foi importado';
    public const FALHA = 'Não foi possível gravar o retorno. Nada foi alterado.';

    /**
     * @return array{ok: bool, chave?: string, mensagem?: string, geral?: string, resumo?: array<string, int>}
     */
    public static function importar(Contexto $contexto, string $nome, string $conteudo): array
    {
        $db = $contexto->banco;
        if ($db === null) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        try {
            $arquivo = Leitor::ler($conteudo);
        } catch (ArquivoInvalido $e) {
            return array('ok' => false, 'geral' => $e->getMessage());
        }
        $repetido = $db->consultar('SELECT T037_Id, T037_Data_Processamento FROM T037 WHERE T037_Linha_Header = ? AND T037_C004_Id = ? LIMIT 1', array($arquivo->header, $contexto->empresa));
        if (is_array($repetido) && isset($repetido[0])) {
            return array('ok' => false, 'geral' => self::JA_IMPORTADO . ' (retorno ' . $repetido[0]['T037_Id'] . ').');
        }
        [$conta, $erro] = self::conta($db, $contexto, $arquivo);
        if ($erro !== null) {
            return array('ok' => false, 'geral' => $erro);
        }
        if (!$db->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $texto = (string) preg_replace('/\r\n|\r/', "\n", $conteudo);
        $id = $db->executar(
            'INSERT INTO T037 (T037_C004_Id, T037_Nome_Arquivo, T037_Data_Processamento, T037_Numero_Titulos, T037_Linha_Header,'
            . ' T037_Linha_Trailler, T037_Codigo_Banco, T037_Conteudo_Arquivo, T037_D007_Id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            array(
                $contexto->empresa, Baixa::cabido($nome, 20), $arquivo->data !== '' ? $arquivo->data : date('Y-m-d'), count($arquivo->titulos),
                $arquivo->header, $arquivo->trailer, $arquivo->banco, strlen($texto) <= 65535 ? $texto : mb_strcut($texto, 0, 65535), $conta,
            ),
        );
        if ($id === false) {
            $db->desfazer();
            return array('ok' => false, 'geral' => self::FALHA);
        }
        foreach ($arquivo->titulos as $titulo) {
            $achado = self::achar($db, $contexto, $conta, $arquivo->banco, $titulo);
            if ($db->executar(self::INSERT_T038, self::valoresDaT038($contexto, $id, $achado, $titulo)) === false) {
                $db->desfazer();
                return array('ok' => false, 'geral' => self::FALHA);
            }
        }
        if (!$db->confirmar()) {
            $db->desfazer();
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $resumo = self::processar($contexto, $id);
        return array('ok' => true, 'chave' => $id, 'mensagem' => self::mensagem($resumo), 'resumo' => $resumo);
    }

    /**
     * Baixa os pagos do retorno $id que ainda não foram processados.
     *
     * @return array{baixados: int, pendentes: int, outros: int}
     */
    public static function processar(Contexto $contexto, string $id): array
    {
        $resumo = array('baixados' => 0, 'pendentes' => 0, 'outros' => 0);
        $db = $contexto->banco;
        if ($db === null || !ctype_digit($id)) {
            return $resumo;
        }
        $cabeca = $db->consultar(
            'SELECT T037_Id, T037_D007_Id, T037_Linha_Header, T037_Linha_Trailler, IFNULL(D007_Baixar_Automatico_Valor_Excedido_Retorno, \'N\') AS Excedente'
            . ' FROM T037 LEFT JOIN D007 ON D007_Id = T037_D007_Id WHERE T037_Id = ? AND T037_C004_Id = ?',
            array($id, $contexto->empresa),
        );
        if (!is_array($cabeca) || !isset($cabeca[0])) {
            return $resumo;
        }
        $cabeca = $cabeca[0];
        $linhas = $db->consultar('SELECT T038_Id, T038_String, T038_C007_Id_Processado FROM T038 WHERE T038_T037_Id = ? ORDER BY T038_Id', array($id));
        if (!is_array($linhas) || $linhas === array()) {
            return $resumo;
        }
        try {
            $arquivo = Leitor::ler(implode("\n", array_merge(
                array((string) $cabeca['T037_Linha_Header']),
                array_map(static fn (array $l): string => (string) $l['T038_String'], $linhas),
                array((string) $cabeca['T037_Linha_Trailler']),
            )));
        } catch (ArquivoInvalido) {
            return $resumo;
        }
        if (count($arquivo->titulos) !== count($linhas)) {
            error_log('[fx financeiro] retorno ' . $id . ': ' . count($linhas) . ' linhas na T038 e ' . count($arquivo->titulos) . ' títulos no texto');
            return $resumo;
        }
        $conta = (string) $cabeca['T037_D007_Id'];
        foreach ($linhas as $n => $linha) {
            if ((int) ($linha['T038_C007_Id_Processado'] ?? 0) > 0) {
                continue;
            }
            $ocorrencia = $arquivo->titulos[$n];
            $achado = self::achar($db, $contexto, $conta, $arquivo->banco, $ocorrencia);
            $decisao = Decisao::para($ocorrencia, $achado === null ? null : array('saldo' => (float) $achado['saldo'], 'aberto' => $achado['aberto']), $cabeca['Excedente'] === 'S');
            $situacao = $decisao['situacao'];
            $processado = $decisao['acao'] !== Decisao::PENDENTE;
            if ($decisao['acao'] === Decisao::BAIXAR && $achado !== null) {
                $data = $ocorrencia->dataCredito !== '' ? $ocorrencia->dataCredito : ($ocorrencia->dataOcorrencia !== '' ? $ocorrencia->dataOcorrencia : date('Y-m-d'));
                $baixa = Baixa::baixar($contexto, array($achado['T002_Id'] => array(
                    'valor' => (float) $achado['saldo'],
                    'juros' => $decisao['juros'],
                    'desconto' => $decisao['desconto'],
                    'portador' => '',
                )), $conta, $data, $data, true);
                if (empty($baixa['ok'])) {
                    $situacao = (string) ($baixa['geral'] ?? 'A baixa falhou');
                    $processado = false;
                }
            }
            if ($decisao['acao'] === Decisao::BAIXAR && $processado) {
                $resumo['baixados']++;
            } elseif ($processado) {
                $resumo['outros']++;
            } else {
                $resumo['pendentes']++;
            }
            $db->executar(
                'UPDATE T038 SET T038_T002_Id = ?, T038_Descricao_Situacao = ?, T038_Flag_Autorizado = ?, T038_C007_Id_Processado = ?,'
                . ' T038_Data_Hora_Processado = IF(? = \'S\', NOW(), NULL) WHERE T038_Id = ?',
                array(
                    $achado['T002_Id'] ?? null, Baixa::cabido($situacao, 50), $processado ? 'S' : 'N',
                    $processado ? $contexto->usuario : null, $processado ? 'S' : 'N', $linha['T038_Id'],
                ),
            );
        }
        return $resumo;
    }

    /** "3 títulos baixados, 1 pendente." @param array{baixados: int, pendentes: int, outros: int} $resumo */
    public static function mensagem(array $resumo): string
    {
        $partes = array(
            $resumo['baixados'] === 1 ? '1 título baixado' : $resumo['baixados'] . ' títulos baixados',
        );
        if ($resumo['pendentes'] > 0) {
            $partes[] = $resumo['pendentes'] === 1 ? '1 pendente para conferir' : $resumo['pendentes'] . ' pendentes para conferir';
        }
        if ($resumo['outros'] > 0) {
            $partes[] = $resumo['outros'] === 1 ? '1 aviso sem pagamento' : $resumo['outros'] . ' avisos sem pagamento';
        }
        return 'Retorno importado: ' . implode(', ', $partes) . '.';
    }

    /** A D007 do arquivo, ou a mensagem para a pessoa. @return array{0: string, 1: ?string} */
    private static function conta(Conexao $db, Contexto $contexto, Arquivo $arquivo): array
    {
        $contas = $db->consultar(
            'SELECT D007_Id, D007_Numero_Agencia, D007_Numero_Conta, D007_Digito_Verificador_Conta, D007_Numero_Convenio, D007_Codigo_Cedente, D062_Numero_Banco'
            . " FROM D007 LEFT JOIN D062 ON D062_Id = D007_D062_Id WHERE D007_C004_Id = ? AND IFNULL(D007_Flag_Ativo, 'S') = 'S'",
            array($contexto->empresa),
        );
        $iguais = array_values(array_filter(is_array($contas) ? $contas : array(), static fn (array $c): bool => ContaDoArquivo::confere($arquivo, $c)));
        if (count($iguais) === 1) {
            return array((string) $iguais[0]['D007_Id'], null);
        }
        $qual = ContaDoArquivo::descricao($arquivo);
        return array('', count($iguais) === 0
            ? 'Nenhuma conta ativa desta empresa tem ' . $qual . ' (banco ' . $arquivo->banco . '). Confira o cadastro em Bancos.'
            : 'Mais de uma conta ativa tem ' . $qual . ' (banco ' . $arquivo->banco . '). Deixe só uma ativa.');
    }

    /**
     * O título do boleto: primeiro na conta do arquivo, depois em qualquer conta da empresa.
     * Pelo id do boleto no uso da empresa (só o Itaú manda o T117_Id na remessa) ou pelo nosso
     * número sem zeros, hífen e barra (a T117 guarda cada banco de um jeito).
     *
     * @return array{T002_Id: string, saldo: float, aberto: bool}|null
     */
    private static function achar(Conexao $db, Contexto $contexto, string $conta, string $banco, Titulo $titulo): ?array
    {
        $boleto = $banco === '341' ? $titulo->boleto() : '';
        $nosso = $titulo->nossoNumeroLimpo();
        if ($boleto === '' && $nosso === '') {
            return null;
        }
        $limpo = "TRIM(LEADING '0' FROM REPLACE(REPLACE(REPLACE(T117_Nosso_Numero, '-', ''), '/', ''), ' ', ''))";
        foreach (array('T117_D007_Id = ' . (int) $conta, '1 = 1') as $recorte) {
            $linhas = $db->consultar(
                'SELECT T002_Id, T002_Valor_Saldo, IF(' . Titulos::ABERTO . " AND IFNULL(T002_Flag_Cancelada, 'N') <> 'S' AND IFNULL(T002_T002_Id_Agrupado, 0) <= 0, 1, 0) AS Aberto"
                . ' FROM T117 JOIN T002 ON T002_T117_Id = T117_Id'
                . ' WHERE T117_C004_Id = ? AND ' . $recorte . ' AND (T117_Id = ? OR ' . $limpo . ' = ?)'
                . ' ORDER BY (T117_Id = ?) DESC, T117_Id DESC LIMIT 1',
                array($contexto->empresa, $boleto !== '' ? $boleto : '0', $nosso !== '' ? $nosso : '-', $boleto !== '' ? $boleto : '0'),
            );
            if (is_array($linhas) && isset($linhas[0])) {
                return array('T002_Id' => (string) $linhas[0]['T002_Id'], 'saldo' => (float) $linhas[0]['T002_Valor_Saldo'], 'aberto' => (int) $linhas[0]['Aberto'] === 1);
            }
        }
        return null;
    }

    private const INSERT_T038 = 'INSERT INTO T038 (T038_T037_Id, T038_T002_Id, T038_C004_Id, T038_Numero_Documento, T038_Nosso_Numero,'
        . ' T038_Codigo_Natureza_Recebimento, T038_Carteira, T038_Data_Recebimento, T038_Codigo_Motivo, T038_Data_Vencimento,'
        . ' T038_Valor_Titulo, T038_Codigo_Banco_Recebedor, T038_Prefixo_Agencia_Recebedora, T038_Especie_Titulo, T038_Data_Credito,'
        . ' T038_Valor_Tarifa, T038_Valor_Outros_Recebimentos, T038_Valor_Taxa_IOF, T038_Valor_Abatimento, T038_Valor_Desconto,'
        . ' T038_Valor_Recebido, T038_Valor_Juros_Mora, T038_Numero_Linha, T038_String, T038_Flag_Autorizado)'
        . ' VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'\')';

    /**
     * Os valores da T038 cabidos nas colunas (modo estrito): IOF é decimal(4,1) e tarifa
     * decimal(5,2) na tabela do legado; o valor exato fica no texto da linha.
     *
     * @param array{T002_Id: string}|null $achado
     * @return list<string|int|float|null>
     */
    private static function valoresDaT038(Contexto $contexto, string $id, ?array $achado, Titulo $t): array
    {
        $inteiro = static fn (string $v): int => ctype_digit($v) ? min((int) $v, 2147483647) : 0;
        $dinheiro = static fn (float $v, float $maximo = 999999999.99): string => number_format(min($v, $maximo), 2, '.', '');
        return array(
            $id, $achado['T002_Id'] ?? null, $contexto->empresa, Baixa::cabido($t->documento, 25), Baixa::cabido($t->nossoNumero, 25),
            $inteiro($t->ocorrencia), $inteiro($t->carteira), $t->dataOcorrencia !== '' ? $t->dataOcorrencia : null, Baixa::cabido($t->motivo, 10),
            $t->vencimento !== '' ? $t->vencimento : null,
            $dinheiro($t->valor), $inteiro($t->bancoRecebedor), $inteiro($t->agenciaRecebedora), $inteiro($t->especie),
            $t->dataCredito !== '' ? $t->dataCredito : null,
            $dinheiro($t->tarifa, 999.99), $dinheiro($t->outros), number_format(min($t->iof, 999.9), 1, '.', ''), $dinheiro($t->abatimento), $dinheiro($t->desconto),
            $dinheiro($t->pago), $dinheiro($t->juros), $t->linha, $t->texto,
        );
    }
}
