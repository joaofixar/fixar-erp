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
    public const PRAZO_DATA = 'No pedido o prazo de entrega é uma data: dd/mm/aaaa.';

    /** dd/mm/aaaa (ou aaaa-mm-dd) vira a data do SQL; vazio, NULL; fora disso, null. */
    public static function dataDoPedido(string $texto): ?string
    {
        $texto = trim($texto);
        if ($texto === '') {
            return 'NULL';
        }
        foreach (array('!d/m/Y', '!Y-m-d') as $formato) {
            $data = \DateTime::createFromFormat($formato, $texto);
            if ($data instanceof \DateTime && $data->format(substr($formato, 1)) === $texto) {
                return Literal::texto($data->format('Y-m-d'));
            }
        }
        return null;
    }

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
                'SELECT T003_Id, T003_C004_Id, T003_D024_Id, T003_Data_Emissao, T003_Valor_Total_Produtos, T003_Valor_Frete,'
                . ' T003_Flag_Frete, T003_D022_Id, T003_D036_Id, T003_D027_Id, T003_Flag_Destino_Produto, T003_D013_Id,'
                . ' D148_D018_Id AS ufEntrega'
                . ' FROM T003 LEFT JOIN D148 ON D148_Id = T003_D148_Id_Entrega WHERE T003_Id = ' . $chave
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
        $frete = self::frete($dados, $atual);
        if (isset($frete['campo'])) {
            return Apoio::erros(array((string) $frete['campo'] => (string) $frete['mensagem']));
        }
        $trocouCliente = $atual !== null && (string) ($atual['T003_D024_Id'] ?? '') !== $clienteId;
        $portador = self::portador($contexto, $cliente, $dados, $atual, 'T003_D027_Id', $trocouCliente);
        if ($trocouCliente) {
            $itens = self::cfopDosItens($contexto, 'T004', 'T004_T003_Id', $chave, $clienteId, trim((string) ($atual['ufEntrega'] ?? '')));
            if (is_string($itens)) {
                return Apoio::geral($itens);
            }
        } else {
            $itens = array();
        }
        $transportadora = self::transportadora($contexto, $cliente, $dados, $frete, $atual, 'T003_D022_Id', $trocouCliente);
        $contato = Contatos::doDocumento($contexto, $dados, $clienteId, $atual === null ? null : (string) ($atual['T003_D013_Id'] ?? ''), $trocouCliente);
        if (isset($contato['erro'])) {
            return Apoio::erros(array('contato' => $contato['erro']));
        }

        $validade = trim((string) ($dados['validade'] ?? ''));
        $ordem = trim((string) ($dados['ordemCompra'] ?? ''));
        $prazo = trim((string) ($dados['prazoEntrega'] ?? ''));
        $observacao = trim((string) ($dados['observacao'] ?? ''));
        // Lista, vendedor, emissão e o documento do cliente não entram no que o post manda.
        // Forma de pagamento e CFOP de cabeçalho não são desta janela.
        $lista = (string) $cliente['D024_Flag_Lista_Preco'];
        $nome = (string) ($cliente['D024_Nome_Fantasia'] !== '' ? $cliente['D024_Nome_Fantasia'] : $cliente['D024_Nome_Empresa']);

        $valores = array(
            'T003_D024_Id' => $clienteId,
            'T003_Nome_Cliente' => Apoio::textoCabido($nome, 100),
            'T003_Flag_Lista_Preco' => Literal::texto($lista),
            'T003_Validade_Proposta' => Apoio::textoCabido($validade, 40),
            'T003_Flag_Frete' => $frete['flag'] === '' ? 'T003_Flag_Frete' : Literal::texto($frete['flag']),
            'T003_Valor_Frete' => $frete['valor'],
            'T003_D022_Id' => $transportadora['id'],
            'T003_D013_Id' => $contato['id'],
            'T003_Nome_Transportadora' => Apoio::textoCabido($transportadora['nome'], 35),
            'T003_D036_Id' => $frete['tipo'],
            'T003_D027_Id' => $portador === '' ? 'NULL' : $portador,
            'T003_Ordem_Compra' => Apoio::textoCabido($ordem, 40),
            'T003_Prazo_Entrega' => Apoio::textoCabido($prazo, 40),
            'T003_Observacao' => Apoio::textoCabido($observacao, 65535),
            'T003_Flag_Destino_Produto' => Literal::texto(self::destino($contexto, $dados, $cliente, $atual, 'T003_Flag_Destino_Produto', $trocouCliente)),
        );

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
            // O tipo de documento do ven001 (form.php:298-308 e form_func-ajax.php:894): NFCe para o
            // cliente do cupom fiscal (C031 codigoClienteCupomFiscal), NFe para os outros.
            $cupom = $clienteId === $contexto->configuracao('codigoClienteCupomFiscal');
            $valores['T003_Flag_Acp'] = Literal::texto($cupom ? '8' : '6');
            $valores['T003_Valor_Total_Produtos'] = '0.00';
            $valores['T003_Valor_Total'] = $frete['valor'];
            $sql = 'INSERT INTO T003 (' . implode(', ', array_keys($valores)) . ') VALUES ('
                . implode(', ', array_values($valores)) . ')';
            // O cabeçalho estendido nasce junto (VEN001.php:141; ven001/form.php:632): recebe os totais da
            // reforma e diz se o total RT é o valor comercial (C031 considerarTotalReformaNFe/NFCe).
            $sim = static fn (string $campo): string => $contexto->configuracao($campo) === 'S' ? "'S'" : "'N'";
            $passos = array($sql, 'INSERT INTO T003A (T003A_T003_Id, T003A_Hora_Inclusao, T003A_Flag_Ratear_Frete_Custo,'
                . ' T003A_Flag_Conversao_Unidade, T003A_Flag_Usar_Total_Reforma) VALUES (0, CURTIME(), '
                . $sim('ratearFreteVendaNoCusto') . ', ' . $sim('utilizaUnidadeConversaoVenda') . ', '
                . $sim($cupom ? 'considerarTotalReformaNFCe' : 'considerarTotalReformaNFe') . ')');
        } else {
            $totalProdutos = (float) ($atual['T003_Valor_Total_Produtos'] ?? 0);
            $valores['T003_Valor_Total'] = number_format($totalProdutos + (float) $frete['valor'], 2, '.', '');
            $emissao = substr((string) ($atual['T003_Data_Emissao'] ?? ''), 0, 10);
            if ($emissao === '' || $emissao === '0000-00-00') {
                $emissao = date('Y-m-d');
            }
            $sets = array();
            foreach ($valores as $coluna => $valor) {
                $sets[] = $coluna . ' = ' . $valor;
            }
            $passos = array('UPDATE T003 SET ' . implode(', ', $sets) . ' WHERE T003_Id = ' . $chave . ' AND T003_C004_Id = ' . $contexto->empresa);
            foreach ($itens as $sqlItem) {
                $passos[] = $sqlItem;
            }
        }

        $condicao = self::condicaoParaParcelas($contexto, $dados, $atual, 'T089', 'T089_T003_Id', $chave, $frete['valor']);
        if ($condicao !== null) {
            $parcelas = Parcelas::aplicar(
                $contexto,
                'T089',
                'T089_T003_Id',
                $chave === '' ? '0' : $chave,
                $condicao,
                $emissao,
                Parcelas::totalComercial($contexto, 'T003', $chave, $totalProdutos + (float) $frete['valor']),
                $portador,
            );
            if (is_string($parcelas)) {
                return Apoio::erros(array('condicao' => $parcelas));
            }
            // O id do insert ainda não existe: o placeholder 0 é trocado depois.
            foreach ($parcelas as $sql) {
                $passos[] = $sql;
            }
        } elseif ($atual !== null && $portador !== Apoio::id((string) ($atual['T003_D027_Id'] ?? ''))) {
            $passos[] = Parcelas::aplicarPortador('T089', 'T089_T003_Id', $chave, $portador);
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
                Apoio::registrarFalha($banco, $sql);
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

    /**
     * A contratação do frete. Documento novo sem opção nasce em 9, valor zero.
     * A opção 9 zera o valor e limpa transportadora e tipo. A opção vazia não inventa contratação.
     *
     * @param array<string, mixed> $dados
     * @param array<string, mixed>|null $atual
     * @return array{flag: string, valor: string, tipo: string}|array{campo: string, mensagem: string}
     */
    private static function frete(array $dados, ?array $atual): array
    {
        $novo = $atual === null;
        $opcao = array_key_exists('fretePorConta', $dados)
            ? trim((string) $dados['fretePorConta'])
            : ($novo ? '9' : trim((string) ($atual['T003_Flag_Frete'] ?? $atual['T005_Flag_Frete'] ?? '')));
        if ($novo && $opcao === '') {
            $opcao = '9';
        }
        if (!in_array($opcao, array('', '0', '1', '2', '3', '4', '9'), true)) {
            return array('campo' => 'fretePorConta', 'mensagem' => 'Selecione um valor.');
        }
        if ($opcao === '9') {
            return array('flag' => '9', 'valor' => '0.00', 'tipo' => 'NULL');
        }
        if ($opcao === '') {
            return array(
                'flag' => '',
                'valor' => self::freteGuardado($atual),
                'tipo' => self::tipoGuardado($atual),
            );
        }
        // Campo ausente não zera o que já está no documento. O zero explícito zera.
        if (!array_key_exists('frete', $dados) && $atual !== null) {
            $valor = self::freteGuardado($atual);
        } else {
            $valor = Apoio::decimal((string) ($dados['frete'] ?? ''));
            if ($valor === null) {
                return array('campo' => 'frete', 'mensagem' => 'Tem que ser um número.');
            }
        }
        if (!array_key_exists('tipoTransporte', $dados) && $atual !== null) {
            $tipo = self::tipoGuardado($atual);
        } else {
            $tipoId = Apoio::id((string) ($dados['tipoTransporte'] ?? ''));
            $tipo = $tipoId === '' ? 'NULL' : $tipoId;
        }
        return array('flag' => $opcao, 'valor' => $valor, 'tipo' => $tipo);
    }

    /** @param array<string, mixed>|null $atual */
    private static function freteGuardado(?array $atual): string
    {
        return Apoio::decimal((string) ($atual['T003_Valor_Frete'] ?? $atual['T005_Valor_Frete'] ?? '0')) ?? '0.00';
    }

    /** @param array<string, mixed>|null $atual */
    private static function tipoGuardado(?array $atual): string
    {
        $tipo = Apoio::id((string) ($atual['T003_D036_Id'] ?? $atual['T005_D036_Id'] ?? ''));
        return $tipo === '' ? 'NULL' : $tipo;
    }

    /**
     * @param array<string, mixed> $cliente
     * @param array<string, mixed> $dados
     * @param array<string, mixed>|null $atual
     */
    private static function portador(Contexto $contexto, array $cliente, array $dados, ?array $atual, string $coluna, bool $trocouCliente): string
    {
        $doCliente = Apoio::id((string) ($cliente['D024_D027_Id'] ?? ''));
        $padrao = Apoio::id($contexto->configuracao('D027portadorEmpresa'));
        $resolvido = $doCliente !== '' ? $doCliente : $padrao;
        $travado = $contexto->configuracao('desabilitarEdicaoPortador') === 'S' && $doCliente !== '' && $contexto->alcada !== 4;
        if ($travado || $atual === null || $trocouCliente) {
            return $atual === null && !$travado && Apoio::id((string) ($dados['portador'] ?? '')) !== ''
                ? Apoio::id((string) $dados['portador'])
                : $resolvido;
        }
        if (array_key_exists('portador', $dados)) {
            return Apoio::id((string) $dados['portador']);
        }
        return Apoio::id((string) ($atual[$coluna] ?? ''));
    }

    /**
     * Com opção 0 a 4, a transportadora do cliente entra ao trocar o cliente, quando ele tem uma.
     * No documento novo fica a escolhida no campo. Sem transportadora no cliente, fica a do documento.
     * Apagar o texto tira a transportadora. A opção 9 não carrega.
     *
     * @param array<string, mixed> $cliente
     * @param array<string, mixed> $dados
     * @param array{flag: string, valor: string, tipo: string} $frete
     * @param array<string, mixed>|null $atual
     * @return array{id: string, nome: string}
     */
    private static function transportadora(Contexto $contexto, array $cliente, array $dados, array $frete, ?array $atual, string $coluna, bool $trocouCliente): array
    {
        if ($frete['flag'] === '9' || $frete['flag'] === '') {
            if ($frete['flag'] === '9') {
                return array('id' => 'NULL', 'nome' => '');
            }
            $id = Apoio::id((string) ($atual[$coluna] ?? ''));
            return array('id' => $id === '' ? 'NULL' : $id, 'nome' => self::nomeTransportadora($contexto, $id));
        }
        // A do cliente só entra ao trocar o cliente. No documento novo fica a escolhida no campo.
        $doCliente = $trocouCliente ? Apoio::id((string) ($cliente['D024_D022_Id'] ?? '')) : '';
        if ($doCliente !== '') {
            return array('id' => $doCliente, 'nome' => self::nomeTransportadora($contexto, $doCliente));
        }
        if (!array_key_exists('transportadora', $dados) && $atual !== null) {
            $id = Apoio::id((string) ($atual[$coluna] ?? ''));
            return array('id' => $id === '' ? 'NULL' : $id, 'nome' => self::nomeTransportadora($contexto, $id));
        }
        $id = Apoio::id((string) ($dados['transportadora'] ?? ''));
        return array('id' => $id === '' ? 'NULL' : $id, 'nome' => self::nomeTransportadora($contexto, $id));
    }

    private static function nomeTransportadora(Contexto $contexto, string $id): string
    {
        if ($id === '' || $contexto->banco === null) {
            return '';
        }
        $linhas = $contexto->banco->consultar('SELECT D022_Nome_Empresa FROM D022 WHERE D022_Id = ' . $id);
        if (!is_array($linhas) || !isset($linhas[0])) {
            return '';
        }
        return trim((string) ($linhas[0]['D022_Nome_Empresa'] ?? ''));
    }

    /**
     * A condição enviada, ou a já gravada quando o valor do frete mudou.
     * null = as parcelas ficam.
     *
     * @param array<string, mixed> $dados
     * @param array<string, mixed>|null $atual
     */
    private static function condicaoParaParcelas(Contexto $contexto, array $dados, ?array $atual, string $tabela, string $coluna, string $id, string $valorFrete): ?string
    {
        if (array_key_exists('condicao', $dados)) {
            return trim((string) $dados['condicao']);
        }
        if ($atual === null || $id === '') {
            return null;
        }
        $colunaFrete = str_starts_with($tabela, 'T090') ? 'T005_Valor_Frete' : 'T003_Valor_Frete';
        $anterior = number_format((float) ($atual[$colunaFrete] ?? 0), 2, '.', '');
        if ($anterior === $valorFrete) {
            return null;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT ' . $tabela . '_Prazos_Dias AS prazo FROM ' . $tabela
            . ' WHERE ' . $coluna . ' = ' . $id
            . ' ORDER BY ' . $tabela . '_Numero_Parcela'
        );
        if (!is_array($linhas) || $linhas === array()) {
            return null;
        }
        $prazos = array();
        foreach ($linhas as $linha) {
            $prazo = trim((string) ($linha['prazo'] ?? $linha[$tabela . '_Prazos_Dias'] ?? ''));
            if ($prazo !== '') {
                $prazos[] = $prazo;
            }
        }
        return $prazos === array() ? null : implode('/', $prazos);
    }

    /**
     * Os SQL que gravam o CFOP novo de cada item. A string é a recusa, e nada grava.
     *
     * @return list<string>|string
     */
    private static function cfopDosItens(Contexto $contexto, string $tabela, string $colunaPai, string $id, string $clienteId, string $ufEntrega = ''): array|string
    {
        $linhas = $contexto->banco->consultar(
            'SELECT ' . $tabela . '_Id AS id, ' . $tabela . '_D009_Id AS produto, ' . $tabela . '_Descricao_Produto AS descricao,'
            . ' ' . $tabela . '_Flag_Destino_Produto AS destino'
            . ' FROM ' . $tabela . ' WHERE ' . $colunaPai . ' = ' . $id
            . ' ORDER BY ' . $tabela . '_Item, ' . $tabela . '_Id'
        );
        if ($linhas === false) {
            return Apoio::FALHA;
        }
        $sql = array();
        foreach ($linhas as $linha) {
            $produto = Apoio::id((string) ($linha['produto'] ?? $linha[$tabela . '_D009_Id'] ?? ''));
            $item = Apoio::id((string) ($linha['id'] ?? $linha[$tabela . '_Id'] ?? ''));
            $descricao = trim((string) ($linha['descricao'] ?? $linha[$tabela . '_Descricao_Produto'] ?? ''));
            if ($item === '') {
                continue;
            }
            if ($produto === '') {
                return Cfop::semRegra($descricao !== '' ? $descricao : $item);
            }
            // Destino vazio no item permanece vazio: a regra não herda o do cabeçalho (VEN001.php:8898).
            $destinoItem = trim((string) ($linha['destino'] ?? $linha[$tabela . '_Flag_Destino_Produto'] ?? ''));
            $cfop = Cfop::doItem($contexto, $clienteId, $produto, $destinoItem, $ufEntrega);
            if ($cfop === 0 || $cfop === false || $cfop === '0' || $cfop === '') {
                return Cfop::semRegra($descricao !== '' ? $descricao : $produto);
            }
            $sql[] = 'UPDATE ' . $tabela . ' SET ' . $tabela . '_D006_Id = ' . $cfop
                . ' WHERE ' . $tabela . '_Id = ' . $item . ' AND ' . $colunaPai . ' = ' . $id;
        }
        return $sql;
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
        $daCarteira = Carteira::filtro($contexto, 'D024_Id');
        $carteira = $daCarteira === null ? '' : ' AND ' . $daCarteira;
        $linhas = $banco->consultar(
            'SELECT D024_Id, D024_C004_Id, D024_Nome_Fantasia, D024_Nome_Empresa, D024_Flag_Cliente, D024_Flag_Ativo'
            . ' FROM D024 WHERE D024_Flag_Cliente = \'S\' AND D024_Flag_Ativo = \'S\''
            . ' AND (D024_Nome_Fantasia LIKE ' . Literal::contem($texto) . ' OR D024_Nome_Empresa LIKE ' . Literal::contem($texto) . ')'
            . $empresa . $carteira . ' ORDER BY D024_Nome_Fantasia LIMIT 20'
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

    /** Procura transportadora ativa (ven001/form.php:334). No máximo vinte. */
    public static function transportadoras(Contexto $contexto, array $dados): ?array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return array('erro' => Documentos::FALHA);
        }
        $texto = trim((string) ($dados['q'] ?? ''));
        if ($texto === '') {
            return array('opcoes' => array());
        }
        $linhas = $banco->consultar(
            'SELECT D022_Id, D022_Nome_Empresa, D022A_Flag_Ativo'
            . ' FROM D022'
            . ' LEFT JOIN D022A ON D022_Id = D022A_D022_Id'
            . ' WHERE IFNULL(D022A_Flag_Ativo, \'S\') != \'N\''
            . ' AND D022_Nome_Empresa LIKE ' . Literal::contem($texto)
            . ' ORDER BY D022_Nome_Empresa LIMIT 20'
        );
        if ($linhas === false) {
            return array('erro' => Documentos::FALHA);
        }
        $opcoes = array();
        foreach ($linhas as $linha) {
            if ((string) ($linha['D022A_Flag_Ativo'] ?? 'S') === 'N') {
                continue;
            }
            $nome = trim((string) ($linha['D022_Nome_Empresa'] ?? ''));
            if ($nome === '') {
                continue;
            }
            $opcoes[] = array('valor' => (string) ($linha['D022_Id'] ?? ''), 'rotulo' => $nome);
        }
        return array('opcoes' => $opcoes);
    }

    /**
     * O cliente da Empresa, ativo e marcado como cliente (ven001/form.php:250).
     * Sem lista ou sem tipo, a frase do verificaFlagContribuinte.
     *
     * @return array<string, mixed>|string
     */
    /** As opções do Destino (CAD002::retornaDestinoProdutos). */
    public const DESTINOS = array(
        '1' => '1 - Industrialização', '2' => '2 - Revenda', '3' => '3 - Consumo', '4' => '4 - Especial',
        '5' => '5 - Bonificação', '6' => '6 - Troca', '7' => '7 - Demonstração', '8' => '8 - Consignação',
        '9' => '9 - Venda futura', '10' => '10 - Venda conta e ordem', '11' => '11 - Venda pró-emprego',
        '12' => '12 - Remessa para conserto', '13' => '13 - Remessa para industrialização', '14' => '14 - Outras saídas',
        '15' => '15 - Amostra', '16' => '16 - Doação', '17' => '17 - Venda de ativo imobilizado',
        '18' => '18 - Transferência entre empresas', '19' => '19 - Remessa triangular', '20' => '20 - Remessa venda futura',
        '21' => '21 - Pró-emprego consumo', '22' => '22 - Pró-emprego sem destaque', '23' => '23 - Conta e ordem (transformação)',
        '24' => '24 - Sucata', '25' => '25 - Drawback', '26' => '26 - REIDI', '27' => '27 - Material publicitário',
    );

    /**
     * O destino da mercadoria do cabeçalho. O que a janela manda vale; sem ele, o documento
     * guarda o seu, e o novo (ou o que trocou de cliente) recebe o padrão do cliente.
     *
     * @param array<string, mixed> $dados
     * @param array<string, mixed> $cliente
     * @param array<string, mixed>|null $atual
     */
    private static function destino(Contexto $contexto, array $dados, array $cliente, ?array $atual, string $coluna, bool $trocouCliente): string
    {
        $enviado = trim((string) ($dados['destino'] ?? ''));
        if (isset(self::DESTINOS[$enviado])) {
            return $enviado;
        }
        $gravado = trim((string) ($atual[$coluna] ?? ''));
        if ($gravado !== '' && !$trocouCliente) {
            return $gravado;
        }
        $padrao = self::destinoDoCliente($contexto, $cliente);
        return $padrao !== '' ? $padrao : $gravado;
    }

    /**
     * Ao escolher o cliente (ven001/form_func-ajax.php:811-839): o destino do cadastro do
     * cliente; sem ele, com definirDestinoVendaTipoCliente, o tipo de contribuinte
     * (5 indústria → 1, 2 revenda → 2, 1 consumidor final → 3).
     *
     * @param array<string, mixed> $cliente
     */
    public static function destinoDoCliente(Contexto $contexto, array $cliente): string
    {
        $doCliente = trim((string) ($cliente['D024_Flag_Destino_Produto'] ?? ''));
        if ($doCliente !== '' && $doCliente !== '0') {
            return $doCliente;
        }
        if ($contexto->configuracao('definirDestinoVendaTipoCliente') === 'S') {
            return array('5' => '1', '2' => '2', '1' => '3')[trim((string) ($cliente['D024_Flag_Contribuinte'] ?? ''))] ?? '';
        }
        return '';
    }

    private static function cliente(Contexto $contexto, string $id): array|string
    {
        $empresa = '';
        if ($contexto->configuracao('separarClientePorEmpresa') === 'S') {
            // ven001/form.php:156-158.
            $empresa = ' AND (IFNULL(D024_C004_Id, 0) = ' . $contexto->empresa . ' OR IFNULL(D024_C004_Id, 0) = 0)';
        }
        $linhas = $contexto->banco->consultar(
            'SELECT D024_Id, D024_Nome_Empresa, D024_Nome_Fantasia, D024_Flag_Lista_Preco, D024_Flag_Contribuinte,'
            . ' D024_C004_Id, D024_Flag_Cliente, D024_Flag_Ativo, D024_D027_Id, D024_D022_Id, D024_Flag_Destino_Produto,'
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
            'SELECT T005_Id, T005_C004_Id, T005_D024_Id, T005_Flag_Status, T005_Nome_Status, T005_Data_Emissao, T005_Valor_Frete, T005_Flag_Frete, T005_D022_Id, T005_D036_Id, T005_D027_Id, T005_Valor_Total_Produtos, T005_Valor_Total, T005_D006_Id, T005_Flag_Destino_Produto, T005_D013_Id, D148_D018_Id AS ufEntrega'
            . ' FROM T005 LEFT JOIN D148 ON D148_Id = T005_D148_Id_Entrega WHERE T005_Id = ' . $id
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
        $frete = self::frete($dados, $atual);
        if (isset($frete['campo'])) {
            return Apoio::erros(array((string) $frete['campo'] => (string) $frete['mensagem']));
        }
        $clienteId = Apoio::id((string) ($dados['cliente'] ?? ''));
        $cliente = null;
        $trocouCliente = $clienteId !== '' && $clienteId !== (string) ($atual['T005_D024_Id'] ?? '');
        if ($trocouCliente) {
            $cliente = self::cliente($contexto, $clienteId);
            if (is_string($cliente)) {
                return Apoio::erros(array('cliente' => $cliente));
            }
            $itens = self::cfopDosItens($contexto, 'T006', 'T006_T005_Id', $chave, $clienteId, trim((string) ($atual['ufEntrega'] ?? '')));
            if (is_string($itens)) {
                return Apoio::geral($itens);
            }
        } else {
            $itens = array();
            if ((string) ($atual['T005_D024_Id'] ?? '') !== '') {
                $cliente = self::cliente($contexto, (string) $atual['T005_D024_Id']);
                if (is_string($cliente)) {
                    $cliente = array();
                }
            }
        }
        $cliente = is_array($cliente) ? $cliente : array();
        $portador = self::portador($contexto, $cliente, $dados, $atual, 'T005_D027_Id', $trocouCliente);
        $transportadora = self::transportadora($contexto, $cliente, $dados, $frete, $atual, 'T005_D022_Id', $trocouCliente);
        $contato = Contatos::doDocumento($contexto, $dados, $trocouCliente ? $clienteId : (string) ($atual['T005_D024_Id'] ?? ''), (string) ($atual['T005_D013_Id'] ?? ''), $trocouCliente);
        if (isset($contato['erro'])) {
            return Apoio::erros(array('contato' => $contato['erro']));
        }
        // T005_Prazo_Entrega é DATE (no orçamento é texto): vazio grava NULL, e a data vem dd/mm/aaaa.
        $prazoEntrega = self::dataDoPedido((string) ($dados['prazoEntrega'] ?? ''));
        if ($prazoEntrega === null) {
            return Apoio::erros(array('prazoEntrega' => self::PRAZO_DATA));
        }
        // Lista, vendedor, emissão, status e o que a geração gravou além da janela ficam.
        // O cliente do pedido só muda quando o comando pede, no pendente.
        $valores = array(
            'T005_Ordem_Compra' => Apoio::textoCabido((string) ($dados['ordemCompra'] ?? ''), 40),
            'T005_Prazo_Entrega' => $prazoEntrega,
            'T005_Observacao' => Apoio::textoCabido((string) ($dados['observacao'] ?? ''), 65535),
            'T005_Validade_Proposta' => Apoio::textoCabido((string) ($dados['validade'] ?? ''), 50),
            'T005_Flag_Frete' => $frete['flag'] === '' ? 'T005_Flag_Frete' : Literal::texto($frete['flag']),
            'T005_Valor_Frete' => $frete['valor'],
            'T005_D022_Id' => $transportadora['id'],
            'T005_D013_Id' => $contato['id'],
            'T005_Nome_Transportadora' => Apoio::textoCabido($transportadora['nome'], 35),
            'T005_D036_Id' => $frete['tipo'],
            'T005_D027_Id' => $portador === '' ? 'NULL' : $portador,
            'T005_Flag_Destino_Produto' => Literal::texto(self::destino($contexto, $dados, $cliente, $atual, 'T005_Flag_Destino_Produto', $trocouCliente)),
        );
        if ($trocouCliente && $clienteId !== '') {
            $valores['T005_D024_Id'] = $clienteId;
            $valores['T005_Flag_Lista_Preco'] = Literal::texto((string) ($cliente['D024_Flag_Lista_Preco'] ?? ''));
        }
        $produtos = (float) ($atual['T005_Valor_Total_Produtos'] ?? 0);
        $valores['T005_Valor_Total'] = number_format($produtos + (float) $frete['valor'], 2, '.', '');
        $sets = array();
        foreach ($valores as $coluna => $valor) {
            $sets[] = $coluna . ' = ' . $valor;
        }
        $sql = 'UPDATE T005 SET ' . implode(', ', $sets) . ' WHERE T005_Id = ' . $chave
            . ' AND T005_C004_Id = ' . $contexto->empresa;
        $passos = array($sql);
        foreach ($itens as $sqlItem) {
            $passos[] = $sqlItem;
        }
        $emissao = substr((string) ($atual['T005_Data_Emissao'] ?? ''), 0, 10);
        if ($emissao === '' || $emissao === '0000-00-00') {
            $emissao = date('Y-m-d');
        }
        $condicao = self::condicaoParaParcelas($contexto, $dados, $atual, 'T090', 'T090_T005_Id', $chave, $frete['valor']);
        if ($condicao !== null) {
            $parcelas = Parcelas::aplicar(
                $contexto,
                'T090',
                'T090_T005_Id',
                $chave,
                $condicao,
                $emissao,
                Parcelas::totalComercial($contexto, 'T005', $chave, $produtos + (float) $frete['valor']),
                $portador,
            );
            if (is_string($parcelas)) {
                return Apoio::erros(array('condicao' => $parcelas));
            }
            foreach ($parcelas as $parcela) {
                $passos[] = $parcela;
            }
        } elseif ($portador !== Apoio::id((string) ($atual['T005_D027_Id'] ?? ''))) {
            $passos[] = Parcelas::aplicarPortador('T090', 'T090_T005_Id', $chave, $portador);
        }
        [, $gravou] = Apoio::gravar($banco, $passos);
        if ($gravou === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        return Apoio::ok($chave);
    }
}
