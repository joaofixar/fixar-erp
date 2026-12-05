<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;

/**
 * Grava o cabeçalho do orçamento (T003) e, quando o pedido está Pendente, o da T005.
 * O cliente sem lista de preço ou sem tipo recusa com o texto do Hardness
 * (ven001/form_func-ajax.php:1122-1134). Orçamento com pedido não cancelado não muda
 * (configuracoes/T003.php restricaoTravar, 201-214).
 */
final class Cabecalho
{
    public static function gravar(Contexto $contexto, array $dados): array
    {
        $banco = $contexto->banco;
        if ($banco === null || $contexto->empresa <= 0 || $contexto->usuario <= 0) {
            return Apoio::geral(Apoio::FALHA);
        }
        $tipo = ($dados['tipo'] ?? '') === 'pedido' ? 'pedido' : 'orcamento';
        return $tipo === 'pedido' ? self::pedido($contexto, $dados) : self::orcamento($contexto, $dados);
    }

    /** @param array<string, mixed> $dados */
    private static function orcamento(Contexto $contexto, array $dados): array
    {
        $banco = $contexto->banco;
        $chave = Apoio::id($dados['chave'] ?? '');
        $atual = null;
        if ($chave !== '') {
            $linhas = $banco->consultar(
                'SELECT T003_Id, T003_C004_Id, T003_Data_Emissao, T003_Valor_Total_Produtos, T003_Valor_Frete'
                . ' FROM T003 WHERE T003_Id = ' . $chave
            );
            if ($linhas === false) {
                return Apoio::geral(Apoio::FALHA);
            }
            if (!isset($linhas[0]) || (string) ($linhas[0]['T003_C004_Id'] ?? '') !== (string) $contexto->empresa) {
                return Apoio::geral(Apoio::NAO_ACHADO);
            }
            $pedidos = $banco->consultar(
                'SELECT T005_Id, T005_Flag_Status FROM T005 WHERE T005_T003_Id = ' . $chave
                . " AND T005_Flag_Status != '8' AND T005_C004_Id = " . $contexto->empresa
            );
            if ($pedidos === false) {
                return Apoio::geral(Apoio::FALHA);
            }
            // configuracoes/T003.php:209. O banco falso não aplica o WHERE: status 8 não trava.
            $pedidos = array_values(array_filter(
                $pedidos,
                static fn (array $linha): bool => (string) ($linha['T005_Flag_Status'] ?? '') !== '8'
            ));
            if ($pedidos !== array()) {
                return Apoio::geral(Apoio::JA_GEROU);
            }
            $atual = $linhas[0];
        }

        $clienteId = Apoio::id((string) ($dados['cliente'] ?? ''));
        if ($clienteId === '') {
            // rVerificaFK (restricoes.php:224): o cliente vazio não grava.
            return Apoio::erros(array('cliente' => 'Não pode ser vazio.'));
        }
        $cliente = self::cliente($contexto, $clienteId);
        if (is_string($cliente)) {
            return Apoio::erros(array('cliente' => $cliente));
        }
        $frete = Apoio::decimal((string) ($dados['frete'] ?? ''));
        if ($frete === null) {
            return Apoio::erros(array('frete' => 'Tem que ser um número.'));
        }
        [$cfop, $erroCfop] = self::cfop($contexto, (string) ($dados['cfop'] ?? ''));
        if ($erroCfop !== null) {
            return Apoio::erros(array('cfop' => $erroCfop));
        }

        $forma = trim((string) ($dados['forma'] ?? ''));
        $validade = trim((string) ($dados['validade'] ?? ''));
        $ordem = trim((string) ($dados['ordemCompra'] ?? ''));
        $prazo = trim((string) ($dados['prazoEntrega'] ?? ''));
        $observacao = trim((string) ($dados['observacao'] ?? ''));
        // Lista, vendedor, emissão e o documento do cliente não entram no que o post manda.
        $lista = (string) $cliente['D024_Flag_Lista_Preco'];
        $nome = (string) ($cliente['D024_Nome_Fantasia'] !== '' ? $cliente['D024_Nome_Fantasia'] : $cliente['D024_Nome_Empresa']);

        $valores = array(
            'T003_D024_Id' => $clienteId,
            'T003_Nome_Cliente' => Literal::texto($nome),
            'T003_Flag_Lista_Preco' => Literal::texto($lista),
            'T003_Forma_Pagamento' => Literal::texto($forma),
            'T003_Validade_Proposta' => Literal::texto($validade),
            'T003_Valor_Frete' => $frete,
            'T003_Ordem_Compra' => Literal::texto($ordem),
            'T003_Prazo_Entrega' => Literal::texto($prazo),
            'T003_Observacao' => Literal::texto($observacao),
        );
        if ($cfop !== null) {
            $valores['T003_D006_Id'] = $cfop;
        }

        $emissao = date('Y-m-d');
        $totalProdutos = 0.0;
        if ($atual === null) {
            $valores['T003_C004_Id'] = (string) $contexto->empresa;
            $valores['T003_Data_Emissao'] = 'CURDATE()';
            $valores['T003_C007_Id'] = (string) $contexto->usuario;
            // O usuário da sessão é o vendedor interno. O Hardness prefere o vendedor do cliente
            // (VEN001.php incluirCabecalhoOrcamento, por volta da linha 96); esta leva segue o pedido da janela.
            $valores['T003_C007_Id_Vendedor_Interno'] = (string) $contexto->usuario;
            $valores['T003_Flag_Status_Orcamento'] = Literal::texto('P');
            $valores['T003_Valor_Total_Produtos'] = '0.00';
            $valores['T003_Valor_Total'] = $frete;
            $sql = 'INSERT INTO T003 (' . implode(', ', array_keys($valores)) . ') VALUES ('
                . implode(', ', array_values($valores)) . ')';
            $passos = array($sql);
        } else {
            $totalProdutos = (float) ($atual['T003_Valor_Total_Produtos'] ?? 0);
            $valores['T003_Valor_Total'] = number_format($totalProdutos + (float) $frete, 2, '.', '');
            $emissao = substr((string) ($atual['T003_Data_Emissao'] ?? ''), 0, 10);
            if ($emissao === '' || $emissao === '0000-00-00') {
                $emissao = date('Y-m-d');
            }
            $sets = array();
            foreach ($valores as $coluna => $valor) {
                $sets[] = $coluna . ' = ' . $valor;
            }
            $passos = array('UPDATE T003 SET ' . implode(', ', $sets) . ' WHERE T003_Id = ' . $chave . ' AND T003_C004_Id = ' . $contexto->empresa);
        }

        if (array_key_exists('condicao', $dados)) {
            $parcelas = Parcelas::aplicar(
                $contexto,
                'T089',
                'T089_T003_Id',
                $chave === '' ? '0' : $chave,
                trim((string) $dados['condicao']),
                $emissao,
                $totalProdutos + (float) $frete,
            );
            if (is_string($parcelas)) {
                return Apoio::erros(array('condicao' => $parcelas));
            }
            // O id do insert ainda não existe: o placeholder 0 é trocado depois.
            foreach ($parcelas as $sql) {
                $passos[] = $sql;
            }
        }

        $banco->iniciar();
        $gerado = $chave;
        foreach ($passos as $indice => $sql) {
            if ($gerado !== '' && $gerado !== $chave) {
                $sql = str_replace('T089_T003_Id, ', 'T089_T003_Id, ', $sql);
                $sql = str_replace('(0, ', '(' . $gerado . ', ', $sql);
                $sql = str_replace('= 0', '= ' . $gerado, $sql);
            }
            $resultado = $banco->executar($sql);
            if ($resultado === false) {
                $banco->desfazer();
                return Apoio::geral(Apoio::FALHA);
            }
            if ($indice === 0 && $chave === '') {
                $gerado = $resultado;
            }
        }
        $banco->confirmar();
        return Apoio::ok($gerado);
    }

    /** Procura cliente ativo (ven001/form.php:250). Com a chave, só o da Empresa ou o sem Empresa. */
    public static function procurar(Contexto $contexto, array $dados): ?array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return array('erro' => Documentos::FALHA);
        }
        $texto = trim((string) ($dados['q'] ?? ''));
        if ($texto === '') {
            return array('opcoes' => array());
        }
        $empresa = '';
        $separa = $contexto->configuracao('separarClientePorEmpresa') === 'S';
        if ($separa) {
            $empresa = ' AND (IFNULL(D024_C004_Id, 0) = ' . $contexto->empresa . ' OR IFNULL(D024_C004_Id, 0) = 0)';
        }
        $linhas = $banco->consultar(
            'SELECT D024_Id, D024_C004_Id, D024_Nome_Fantasia, D024_Nome_Empresa, D024_Flag_Cliente, D024_Flag_Ativo'
            . ' FROM D024 WHERE D024_Flag_Cliente = \'S\' AND D024_Flag_Ativo = \'S\''
            . ' AND (D024_Nome_Fantasia LIKE ' . Literal::contem($texto) . ' OR D024_Nome_Empresa LIKE ' . Literal::contem($texto) . ')'
            . $empresa . ' ORDER BY D024_Nome_Fantasia LIMIT 20'
        );
        if ($linhas === false) {
            return array('erro' => Documentos::FALHA);
        }
        $opcoes = array();
        foreach ($linhas as $linha) {
            if ((string) ($linha['D024_Flag_Cliente'] ?? '') !== 'S' || (string) ($linha['D024_Flag_Ativo'] ?? '') !== 'S') {
                continue;
            }
            $daEmpresa = (string) ($linha['D024_C004_Id'] ?? '0');
            if ($separa && $daEmpresa !== '0' && $daEmpresa !== (string) $contexto->empresa) {
                continue;
            }
            $nome = trim((string) ($linha['D024_Nome_Fantasia'] ?? ''));
            if ($nome === '') {
                $nome = trim((string) ($linha['D024_Nome_Empresa'] ?? ''));
            }
            $opcoes[] = array('valor' => (string) ($linha['D024_Id'] ?? ''), 'rotulo' => $nome);
        }
        return array('opcoes' => $opcoes);
    }

    /**
     * O cliente da Empresa, ativo e marcado como cliente (ven001/form.php:250).
     * Sem lista ou sem tipo, a frase do verificaFlagContribuinte.
     *
     * @return array<string, mixed>|string
     */
    private static function cliente(Contexto $contexto, string $id): array|string
    {
        $empresa = '';
        if ($contexto->configuracao('separarClientePorEmpresa') === 'S') {
            // ven001/form.php:156-158.
            $empresa = ' AND (IFNULL(D024_C004_Id, 0) = ' . $contexto->empresa . ' OR IFNULL(D024_C004_Id, 0) = 0)';
        }
        $linhas = $contexto->banco->consultar(
            'SELECT D024_Id, D024_Nome_Empresa, D024_Nome_Fantasia, D024_Flag_Lista_Preco, D024_Flag_Contribuinte,'
            . ' D024_C004_Id, D024_Flag_Cliente, D024_Flag_Ativo,'
            . " IF(D024_Flag_Pessoa_Fisica_Juridica = 'F', D024_Cpf, D024_Cnpj) AS Documento"
            . ' FROM D024 WHERE D024_Id = ' . $id . " AND D024_Flag_Cliente = 'S' AND D024_Flag_Ativo = 'S'" . $empresa
        );
        if ($linhas === false) {
            return Apoio::FALHA;
        }
        if (!isset($linhas[0])) {
            return 'A entrada (' . $id . ') não existe na tabela (D024). Restrição de chave estrangeira.';
        }
        $cliente = $linhas[0];
        $lista = trim((string) ($cliente['D024_Flag_Lista_Preco'] ?? ''));
        $tipo = $cliente['D024_Flag_Contribuinte'] ?? null;
        $temTipo = is_numeric($tipo) && (int) $tipo > -1;
        $mensagem = '';
        if ($lista === '') {
            $mensagem .= 'Favor preencher o campo LISTA PREÇO no cadastro do cliente';
        }
        if (!$temTipo) {
            $mensagem .= ($mensagem === '' ? '' : ' ') . 'Favor preencher o campo TIPO no cadastro do cliente';
        }
        if ($mensagem !== '') {
            return $mensagem;
        }
        $cliente['D024_Flag_Lista_Preco'] = $lista;
        return $cliente;
    }

    /**
     * @return array{0: ?string, 1: ?string} o D006_Id (null se em branco) e a recusa
     */
    private static function cfop(Contexto $contexto, string $codigo): array
    {
        $codigo = trim($codigo);
        if ($codigo === '') {
            return array(null, null);
        }
        $linhas = $contexto->banco->consultar(
            'SELECT D006_Id FROM D006 WHERE D006_Codigo_CFOP = ' . Literal::texto($codigo) . ' LIMIT 1'
        );
        if ($linhas === false) {
            return array(null, Apoio::FALHA);
        }
        if (!isset($linhas[0]['D006_Id']) || !ctype_digit((string) $linhas[0]['D006_Id'])) {
            return array(null, 'Selecione um valor.');
        }
        return array((string) $linhas[0]['D006_Id'], null);
    }

    /**
     * A linha da T005 da Empresa, se ainda está Pendente. A string é a recusa.
     *
     * @return array<string, mixed>|string
     */
    public static function pedidoDaEmpresa(Contexto $contexto, string $id): array|string
    {
        if ($id === '' || $contexto->banco === null) {
            return Apoio::NAO_ACHADO;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T005_Id, T005_C004_Id, T005_Flag_Status, T005_Nome_Status, T005_Data_Emissao, T005_Valor_Frete, T005_Valor_Total_Produtos, T005_Valor_Total, T005_D006_Id'
            . ' FROM T005 WHERE T005_Id = ' . $id
        );
        if ($linhas === false) {
            return Apoio::FALHA;
        }
        if (!isset($linhas[0]) || (string) ($linhas[0]['T005_C004_Id'] ?? '') !== (string) $contexto->empresa) {
            return Apoio::NAO_ACHADO;
        }
        $flag = (string) ($linhas[0]['T005_Flag_Status'] ?? '');
        $nome = (string) ($linhas[0]['T005_Nome_Status'] ?? '');
        // VEN001.php:2274 grava Flag_Status 0. Fora disso, T005.php restricaoTravar:215.
        $pendente = $flag === '0' || ($flag === '' && $nome === 'Pendente');
        if (!$pendente) {
            return Apoio::PEDIDO_FECHADO;
        }
        return $linhas[0];
    }

    /** @param array<string, mixed> $dados */
    private static function pedido(Contexto $contexto, array $dados): array
    {
        $banco = $contexto->banco;
        $chave = Apoio::id($dados['chave'] ?? '');
        $atual = self::pedidoDaEmpresa($contexto, $chave);
        if (is_string($atual)) {
            return Apoio::geral($atual);
        }
        $frete = Apoio::decimal((string) ($dados['frete'] ?? ''));
        if ($frete === null) {
            return Apoio::erros(array('frete' => 'Tem que ser um número.'));
        }
        [$cfop, $erroCfop] = self::cfop($contexto, (string) ($dados['cfop'] ?? ''));
        if ($erroCfop !== null) {
            return Apoio::erros(array('cfop' => $erroCfop));
        }
        // Só o que a janela mostra. Lista, vendedor, emissão, status e o que a geração
        // gravou além disso ficam como estão.
        $valores = array(
            'T005_Ordem_Compra' => Literal::texto(trim((string) ($dados['ordemCompra'] ?? ''))),
            'T005_Prazo_Entrega' => Literal::texto(trim((string) ($dados['prazoEntrega'] ?? ''))),
            'T005_Observacao' => Literal::texto(trim((string) ($dados['observacao'] ?? ''))),
            'T005_Validade_Proposta' => Literal::texto(trim((string) ($dados['validade'] ?? ''))),
            'T005_Valor_Frete' => $frete,
        );
        if ($cfop !== null) {
            $valores['T005_D006_Id'] = $cfop;
        }
        $produtos = (float) ($atual['T005_Valor_Total_Produtos'] ?? 0);
        $valores['T005_Valor_Total'] = number_format($produtos + (float) $frete, 2, '.', '');
        $sets = array();
        foreach ($valores as $coluna => $valor) {
            $sets[] = $coluna . ' = ' . $valor;
        }
        $sql = 'UPDATE T005 SET ' . implode(', ', $sets) . ' WHERE T005_Id = ' . $chave
            . ' AND T005_C004_Id = ' . $contexto->empresa;
        $passos = array($sql);
        if (array_key_exists('condicao', $dados)) {
            $emissao = substr((string) ($atual['T005_Data_Emissao'] ?? ''), 0, 10);
            if ($emissao === '' || $emissao === '0000-00-00') {
                $emissao = date('Y-m-d');
            }
            $parcelas = Parcelas::aplicar(
                $contexto,
                'T090',
                'T090_T005_Id',
                $chave,
                trim((string) $dados['condicao']),
                $emissao,
                $produtos + (float) $frete,
            );
            if (is_string($parcelas)) {
                return Apoio::erros(array('condicao' => $parcelas));
            }
            foreach ($parcelas as $parcela) {
                $passos[] = $parcela;
            }
        }
        [, $gravou] = Apoio::gravar($banco, $passos);
        if ($gravou === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        return Apoio::ok($chave);
    }
}
