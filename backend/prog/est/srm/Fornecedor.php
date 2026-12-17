<?php

namespace Fx\Prog\Est\Srm;

use Fx\Framework\Contexto;

/**
 * A visão do fornecedor no S.R.M.: o cabeçalho (srm001InfoCliente e srm001Observacoes,
 * src/hardness3/prog/srm/srm001/outro.php:8-113 e 318-340) e os fornecedores recentes do
 * usuário, as abas da T240 (tab.php:7-22, form_func-ajax.php:26-57).
 *
 * O srm001DadosFinanceiro não entra: calcula o resumo, mas o HTML dele está comentado
 * (outro.php:262-305) e o comprador nunca o viu.
 */
final class Fornecedor
{
    /** form_func-ajax.php:46: o máximo de abas de fornecedor abertas. */
    private const LIMITE = 7;

    private const NO_LIMITE = 'Limite de tabs. Feche uma tab para abrir outra.';

    private const FALHA = 'Não foi possível ler os dados na base.';

    private const FALHA_GRAVAR = 'Não foi possível gravar na base local.';

    private const NAO_ACHADO = 'Fornecedor não encontrado.';

    /** Fecha a aba do fornecedor, só do usuário. */
    private const FECHAR = "UPDATE T240 SET T240_Status = 'F' WHERE T240_C007_Id = ? AND T240_D024_Id = ? AND T240_Status = 'A'";

    /** Os campos que a C031 SRMNomeTab pode escolher (cad058/form.php:1810); o padrão é a fantasia (configuracoes/_GLOBAL.php:183). */
    private const NOMES = array('D024_Nome_Fantasia', 'D024_Nome_Empresa');

    /** @return array<string, mixed>|null null = fornecedor não achado */
    public static function cabecalho(Contexto $contexto, array $dados): ?array
    {
        $id = self::id($dados['id'] ?? '');
        if ($id === '' || $contexto->banco === null) {
            return null;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT D024.*, D020_Nome_Cidade, D018_UF, C007_Primeiro_Nome FROM D024'
            . ' LEFT JOIN D020 ON D020_Id = D024_D020_Id'
            . ' LEFT JOIN D018 ON D018_Id = D024_D018_Id'
            . ' LEFT JOIN C007 ON C007_Id = D024_C007_Vendedor_Interno'
            . ' WHERE D024_Id = ?',
            array($id)
        );
        if ($linhas === false) {
            return array('erro' => self::FALHA);
        }
        $linha = $linhas[0] ?? null;
        if ($linha === null) {
            return null;
        }
        $texto = static fn (string $campo): string => trim((string) ($linha[$campo] ?? ''));
        // outro.php:16-20: o CNPJ; sem ele, o CPF.
        $documento = $texto('D024_Cnpj') !== ''
            ? array('tipo' => 'CNPJ', 'numero' => $texto('D024_Cnpj'))
            : array('tipo' => 'CPF', 'numero' => $texto('D024_Cpf'));
        // O legado escreve FALTA no campo vazio; aqui vai vazio e o desenho decide.
        return array(
            'id' => $id,
            'razao' => $texto('D024_Nome_Empresa'),
            'fantasia' => $texto('D024_Nome_Fantasia'),
            'endereco' => trim($texto('D024_Endereco') . ($texto('D024_Numero') !== '' ? ', ' . $texto('D024_Numero') : '')),
            'bairro' => $texto('D024_Bairro'),
            'cidade' => $texto('D020_Nome_Cidade') . '/' . $texto('D018_UF'),
            'vendedor' => $texto('C007_Primeiro_Nome'),
            'telefone' => $texto('D024_Telefone_1') === '' ? '' : $texto('D024_DDD_Telefone_1') . '-' . $texto('D024_Telefone_1'),
            'documento' => $documento,
            'ie' => $texto('D024_Inscricao_Estadual'),
            'contato' => $texto('D024_Nome_Contato'),
            'observacoes' => array(
                'comercial' => $texto('D024_Observacao_Comercial'),
                'financeiro' => $texto('D024_Observacao_Financeiro'),
            ),
        );
    }

    /** @return array{fornecedores: list<array{id: string, nome: string}>}|array{erro: string} */
    public static function recentes(Contexto $contexto): array
    {
        if ($contexto->banco === null) {
            return array('erro' => self::FALHA);
        }
        $linhas = $contexto->banco->consultar(
            'SELECT D024_Id, D024_Nome_Empresa, D024_Nome_Fantasia FROM T240'
            . ' JOIN D024 ON D024_Id = T240_D024_Id'
            . " WHERE T240_C007_Id = ? AND T240_Status = 'A'"
            . ' ORDER BY T240_Ordem LIMIT ' . self::LIMITE,
            array($contexto->usuario)
        );
        if ($linhas === false) {
            return array('erro' => self::FALHA);
        }
        $configurado = $contexto->configuracao('SRMNomeTab');
        $campo = in_array($configurado, self::NOMES, true) ? $configurado : self::NOMES[0];
        return array('fornecedores' => array_map(static fn (array $linha): array => array(
            'id' => (string) $linha['D024_Id'],
            'nome' => trim((string) ($linha[$campo] ?? '')),
        ), $linhas));
    }

    /**
     * Abre a aba do fornecedor, no fim da fila (adicionarFornecedor). O legado fechava a aba do
     * fornecedor de todos os usuários (form_func-ajax.php:31); aqui só a do usuário.
     */
    public static function lembrar(Contexto $contexto, array $dados): array
    {
        $id = self::id($dados['id'] ?? '');
        $banco = $contexto->banco;
        if ($id === '' || $banco === null || $contexto->usuario <= 0) {
            return array('ok' => false, 'geral' => self::NAO_ACHADO);
        }
        $outras = $banco->consultar(
            'SELECT COUNT(*) AS quantos, MAX(T240_Ordem) AS ultima FROM T240'
            . " WHERE T240_C007_Id = ? AND T240_Status = 'A' AND T240_D024_Id != ?",
            array($contexto->usuario, $id)
        );
        if ($outras === false) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        if ((int) ($outras[0]['quantos'] ?? 0) >= self::LIMITE) {
            return array('ok' => false, 'geral' => self::NO_LIMITE);
        }
        $ultima = $outras[0]['ultima'] ?? null;
        $ordem = $ultima === null ? 0 : (int) $ultima + 1;
        $banco->iniciar();
        $gravou = $banco->executar(self::FECHAR, array($contexto->usuario, $id)) !== false
            && $banco->executar(
                "INSERT INTO T240 (T240_D024_Id, T240_C007_Id, T240_Data, T240_Status, T240_Ordem) VALUES (?, ?, CURDATE(), 'A', ?)",
                array($id, $contexto->usuario, $ordem)
            ) !== false;
        if (!$gravou) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA_GRAVAR);
        }
        $banco->confirmar();
        return array('ok' => true, 'chave' => $id);
    }

    /** Fecha a aba do fornecedor (removerFornecedor), só do usuário. */
    public static function esquecer(Contexto $contexto, array $dados): array
    {
        $id = self::id($dados['id'] ?? '');
        if ($id === '' || $contexto->banco === null || $contexto->usuario <= 0) {
            return array('ok' => false, 'geral' => self::NAO_ACHADO);
        }
        if ($contexto->banco->executar(self::FECHAR, array($contexto->usuario, $id)) === false) {
            return array('ok' => false, 'geral' => self::FALHA_GRAVAR);
        }
        return array('ok' => true, 'chave' => $id);
    }

    private static function id(mixed $valor): string
    {
        return is_string($valor) && ctype_digit($valor) ? $valor : '';
    }
}
