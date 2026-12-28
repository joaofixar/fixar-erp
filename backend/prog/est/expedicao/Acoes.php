<?php

namespace Fx\Prog\Est\Expedicao;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Json\Desenho;
use Fx\Framework\Literal;
use Fx\Dominio\Fiscal\GeracaoDaNota;
use Fx\Prog\Ven\Crm\Apoio;
use Fx\Prog\Ven\Crm\Separacao;

/**
 * Os comandos da expedição: Separado (est002PreencherSeparados e EST002::SeparacaoPedido),
 * Conferido (EST002::FaturamentoPedido, a conferência simples que o Jhon escolheu em 13/12/2026)
 * e Imprimir pedido (o imprimirPedido.php do est002, em PDF). Quem age é o usuário da sessão,
 * como na impressão autenticada (EST002.php:100); o legado pedia login e senha de novo.
 */
final class Acoes
{
    public const SEPARADO = 'separado';
    public const LIMPAR = 'limparSeparacao';
    public const CONFERIDO = 'conferido';
    public const IMPRIMIR = 'imprimir';
    // Na lista os nomes são outros: o Servico\Json exige marcadas para o comando de seleção com o
    // mesmo nome, e a ficha manda só a chave.
    public const SEPARADO_MARCADOS = 'separadoMarcados';
    public const IMPRIMIR_MARCADOS = 'imprimirMarcados';
    // Gerar NF-e: gera no framework (GeracaoDaNota) e manda para a Sefaz.
    public const GERAR_NFE = 'gerarNfe';
    public const GERAR_NFE_MARCADOS = 'gerarNfeMarcados';
    /** A C029 do Gerar Notas Fiscais (ven012) no menu. */
    public const PERMISSAO_NFE = 17;
    public const NAO_EMITE = 'O pedido não está na etapa Emitir NF.';

    public const FALHA = 'Não foi possível gravar na base local.';
    public const NAO_ACHADO = 'Pedido não encontrado.';
    public const NF_ATIVA = 'Existe uma NF-e ativa para este pedido. Atualize a tela antes de continuar.';
    public const OUTRO_USUARIO = 'O pedido foi atualizado por outro usuário ou já possui NF-e ativa. Atualize a tela antes de continuar.';
    public const SEPARADO_MAIOR = 'Há item com quantidade separada maior que a do pedido. Abra o pedido, use Limpar separação e separe de novo: ';
    public const NAO_CONFERIDO = 'Existem um ou mais itens que não foram conferidos!';
    public const LIMPAR_BOX = 'Você deve limpar o box para prosseguir.';
    public const NUMERO = 'Informe um número.';

    /** O pedido da empresa da sessão, com o que a ficha e os comandos leem. null = não é desta tela. */
    public static function pedido(Contexto $contexto, string $id): ?array
    {
        if (!ctype_digit($id) || $contexto->banco === null || $contexto->empresa <= 0) {
            return null;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T005_Id, T005_Flag_Status, T005_Nome_Status, T005_Valor_Total, T005_Quantidade_Volumes, T005_Especie,'
            . ' T005_Peso_Bruto, T005_Peso_Liquido, T005_Estoque_Box, T005_Flag_ACP, T005_Flag_Expedicao, T005_Flag_Pdv_Importado,'
            . ' D024_Nome_Fantasia, D022_Nome_Empresa, Vendedor.C007_Primeiro_Nome AS Vendedor'
            . ' FROM T005 LEFT JOIN D024 ON D024_Id = T005_D024_Id LEFT JOIN D022 ON D022_Id = T005_D022_Id'
            . ' LEFT JOIN C007 AS Vendedor ON Vendedor.C007_Id = T005_C007_Id_Vendedor_Interno'
            . ' WHERE T005_Id = ' . $id . ' AND T005_C004_Id = ' . $contexto->empresa
        );
        return is_array($linhas) && isset($linhas[0]) ? $linhas[0] : null;
    }

    /** O nome da etapa no desktop novo: o 1 (Imprimir) é Separação (docs/adr/0036). */
    public static function nomeDaEtapa(string $flag, string $nome): string
    {
        return $flag === '1' ? 'Separando' : $nome;
    }

    /** Os comandos da ficha, pela etapa do pedido. */
    public static function daFicha(Contexto $contexto, array $pedido): array
    {
        $comandos = array();
        $flag = (string) ($pedido['T005_Flag_Status'] ?? '');
        if ($flag === '1' || $flag === '2') {
            $comandos[] = self::declaracaoSeparado();
            $comandos[] = array(
                'nome' => self::LIMPAR,
                'rotulo' => 'Limpar separação',
                'permissao' => 20,
                'perigo' => true,
                'descricao' => 'Zera a quantidade separada de todos os itens. Depois, separe o pedido de novo.',
            );
        }
        if ($flag === '10') {
            $comandos[] = array(
                'nome' => self::CONFERIDO,
                'rotulo' => 'Conferido',
                'permissao' => 20,
                'descricao' => 'Os itens foram conferidos. O pedido vai para a emissão da NF.',
                // O est002FormFaturamentoPedido (form.php:367-370): volumes, espécie e pesos.
                'campos' => array(
                    array('id' => 'volumes', 'rotulo' => 'Volumes', 'tipo' => 'texto', 'valor' => self::semZero((string) ($pedido['T005_Quantidade_Volumes'] ?? ''))),
                    array('id' => 'especie', 'rotulo' => 'Espécie', 'tipo' => 'texto', 'valor' => trim((string) ($pedido['T005_Especie'] ?? ''))),
                    array('id' => 'pesoBruto', 'rotulo' => 'Peso bruto', 'tipo' => 'texto', 'valor' => self::decimal((string) ($pedido['T005_Peso_Bruto'] ?? ''))),
                    array('id' => 'pesoLiquido', 'rotulo' => 'Peso líquido', 'tipo' => 'texto', 'valor' => self::decimal((string) ($pedido['T005_Peso_Liquido'] ?? ''))),
                ),
            );
        }
        if ($flag === '3' && $contexto->pode(self::PERMISSAO_NFE)) {
            $comandos[] = self::declaracaoGerarNfe();
        }
        if ($flag === '4' && $contexto->pode(self::PERMISSAO_NFE)) {
            $nota = Transmissao::nota($contexto, (string) $pedido['T005_Id']);
            if (is_array($nota)) {
                $comandos[] = trim((string) ($nota['T007_Numero_Protocolo_Nfe'] ?? '')) === ''
                    ? Transmissao::declaracaoTransmitir() : Transmissao::declaracaoDanfe();
                if (trim((string) ($nota['T007_Numero_Protocolo_Nfe'] ?? '')) !== '') {
                    $comandos[] = Transmissao::declaracaoEmail();
                }
            }
        }
        $comandos[] = self::declaracaoImprimir();
        return $comandos;
    }

    /** Os comandos da lista: imprimir em qualquer aba, e Separado na Separação para os marcados. */
    public static function daLista(Contexto $contexto, string $aba): array
    {
        $comandos = array();
        if ($aba === '') {
            $comandos[] = array('nome' => self::SEPARADO_MARCADOS, 'onde' => 'selecao') + self::declaracaoSeparado();
        }
        if ($aba === 'emitir' && $contexto->pode(self::PERMISSAO_NFE)) {
            $comandos[] = array('nome' => self::GERAR_NFE_MARCADOS, 'onde' => 'selecao') + self::declaracaoGerarNfe();
        }
        if ($aba === 'notas') {
            $comandos[] = array('nome' => Transmissao::TRANSMITIR_MARCADOS, 'onde' => 'selecao') + Transmissao::declaracaoTransmitir();
        }
        if ($aba === 'coleta') {
            $comandos[] = array('nome' => Transmissao::DANFE_MARCADA, 'onde' => 'selecao') + Transmissao::declaracaoDanfe();
            $comandos[] = array('nome' => Transmissao::EMAIL_MARCADOS, 'onde' => 'selecao') + Transmissao::declaracaoEmail();
        }
        $comandos[] = array('nome' => self::IMPRIMIR_MARCADOS, 'onde' => 'selecao') + self::declaracaoImprimir();
        return $comandos;
    }

    private static function declaracaoSeparado(): array
    {
        return array(
            'nome' => self::SEPARADO,
            'rotulo' => 'Separado',
            'permissao' => 20,
            'descricao' => 'Marca todos os itens como separados e manda o pedido para a conferência.',
        );
    }

    private static function declaracaoGerarNfe(): array
    {
        return array(
            'nome' => self::GERAR_NFE,
            'rotulo' => 'Emitir NF-e',
            'permissao' => self::PERMISSAO_NFE,
            'descricao' => 'Gera a nota fiscal do pedido e manda para a Sefaz. Acompanhe o retorno na aba Notas.',
        );
    }

    private static function declaracaoImprimir(): array
    {
        return array('nome' => self::IMPRIMIR, 'rotulo' => 'Imprimir pedido', 'permissao' => 20, 'arquivo' => true);
    }

    public static function executar(string $nome, Contexto $contexto, array $dados): ?array
    {
        $daLista = array(
            self::SEPARADO_MARCADOS => self::SEPARADO,
            self::IMPRIMIR_MARCADOS => self::IMPRIMIR,
            self::GERAR_NFE_MARCADOS => self::GERAR_NFE,
            Transmissao::TRANSMITIR_MARCADOS => Transmissao::TRANSMITIR,
            Transmissao::DANFE_MARCADA => Transmissao::DANFE,
            Transmissao::EMAIL_MARCADOS => Transmissao::EMAIL,
        );
        if (isset($daLista[$nome])) {
            if (!is_array($dados['chaves'] ?? null)) {
                return self::geral(self::NAO_ACHADO);
            }
            $nome = $daLista[$nome];
        } elseif (in_array($nome, array(self::SEPARADO, self::LIMPAR, self::CONFERIDO, self::IMPRIMIR, self::GERAR_NFE, Transmissao::TRANSMITIR, Transmissao::DANFE, Transmissao::EMAIL), true)) {
            unset($dados['chaves']);
        } else {
            return null;
        }
        if ($contexto->banco === null || $contexto->empresa <= 0 || $contexto->usuario <= 0) {
            return self::geral(self::FALHA);
        }
        // A ficha manda a chave; a lista, as marcadas (já conferidas pelo Servico\Json).
        $chaves = is_array($dados['chaves'] ?? null) ? $dados['chaves'] : array((string) ($dados['chave'] ?? ''));
        $pedidos = array();
        foreach ($chaves as $chave) {
            $pedido = self::pedido($contexto, (string) $chave);
            if ($pedido === null) {
                return self::geral(self::NAO_ACHADO);
            }
            $pedidos[] = $pedido;
        }
        if ($nome === self::IMPRIMIR) {
            return Impressao::pedidos($contexto, array_map(static fn (array $p): string => (string) $p['T005_Id'], $pedidos));
        }
        if ($nome === self::GERAR_NFE) {
            return self::gerarNfe($contexto, $pedidos);
        }
        if ($nome === Transmissao::TRANSMITIR || $nome === Transmissao::DANFE || $nome === Transmissao::EMAIL) {
            if (!$contexto->pode(self::PERMISSAO_NFE)) {
                return self::geral(Desenho::SEM_PERMISSAO_DO_COMANDO);
            }
            if ($nome === Transmissao::EMAIL) {
                return Transmissao::email($contexto, $pedidos);
            }
            if ($nome === Transmissao::DANFE) {
                return count($pedidos) === 1 ? Transmissao::danfe($contexto, $pedidos[0]) : self::geral(Transmissao::UMA_NOTA);
            }
            return Transmissao::transmitir($contexto, $pedidos);
        }
        if ($nome === self::CONFERIDO) {
            return count($pedidos) === 1 ? self::conferido($contexto, $pedidos[0], $dados) : self::geral(self::NAO_ACHADO);
        }
        if ($nome === self::LIMPAR) {
            if ((string) ($dados['confirmado'] ?? '') !== 'S') {
                return array('ok' => false, 'confirmar' => 'Zerar a separação do pedido ' . $pedidos[0]['T005_Id'] . '? O item dividido em mais de uma locação perde a divisão:'
                    . ' ao separar de novo, ele sai inteiro da locação do item.');
            }
            $recusa = self::limpar($contexto, $pedidos[0]);
            return $recusa === null ? array('ok' => true, 'chave' => (string) $pedidos[0]['T005_Id']) : self::geral($recusa);
        }
        $feitos = array();
        foreach ($pedidos as $pedido) {
            $recusa = self::separado($contexto, $pedido);
            if ($recusa !== null) {
                $antes = $feitos === array() ? '' : 'Separados: ' . implode(', ', $feitos) . '. ';
                return self::geral($antes . 'Pedido ' . $pedido['T005_Id'] . ': ' . $recusa);
            }
            $feitos[] = (string) $pedido['T005_Id'];
        }
        return array('ok' => true, 'chave' => (string) $pedidos[0]['T005_Id']);
    }

    /**
     * Separado. O pedido em Imprimir passa antes pelo que a impressão fazia (Separacao::separar).
     * Depois, o est002PreencherSeparados (grid_func-ajax.php:803-860): cada item fica separado na
     * quantidade do pedido, com a linha da T238 (o gatilho dela refaz o T006_Quantidade_Separacao pela
     * soma). No item com mais de uma linha o Hardness gravava a quantidade cheia em cada uma, e o pedido
     * nunca passava: aqui a divisão que já soma o pedido fica, e a que não soma vai inteira na primeira.
     * Por fim, o SeparacaoPedido (EST002.php:226-325) passa de 2 a 10, ou a 3 sem conferência.
     * O BOX do pedido parcial não existe aqui: o pedido sai 100% separado.
     */
    private static function separado(Contexto $contexto, array $pedido): ?string
    {
        $banco = $contexto->banco;
        $id = (string) $pedido['T005_Id'];
        if ((string) $pedido['T005_Flag_Status'] === '1') {
            $resposta = Separacao::separar($contexto, array('chave' => $id));
            if (($resposta['ok'] ?? false) !== true) {
                return (string) ($resposta['geral'] ?? self::FALHA);
            }
            if (($resposta['status'] ?? '') !== '2') {
                return null;
            }
        }
        $recusa = self::podeAvancar($banco, $id, '2');
        if ($recusa !== null) {
            return $recusa;
        }

        // EST002.php:238-254, antes de regravar: o que se mostra é o que está separado.
        $maior = $banco->consultar(
            'SELECT T006_Codigo_Produto, T006_Quantidade, T006_Quantidade_Separacao FROM T006 LEFT JOIN T005 ON T005_Id = T006_T005_Id WHERE T006_T005_Id = ' . $id
            . ' AND T006_Quantidade < T006_Quantidade_Separacao'
            . ' AND IF(IFNULL(T006_C004_Id_Estoque, 0) > 0, T006_C004_Id_Estoque, T005_C004_Id) = T005_C004_Id'
        );
        if ($maior === false) {
            return self::FALHA;
        }
        if ($maior !== array()) {
            return self::SEPARADO_MAIOR . implode('; ', array_map(static fn (array $i): string => $i['T006_Codigo_Produto'] . ' (pedido '
                . self::quantidade((string) $i['T006_Quantidade']) . ', separado ' . self::quantidade((string) $i['T006_Quantidade_Separacao']) . ')', $maior)) . '.';
        }

        $banco->iniciar();
        if (!self::travar($banco, $id)) {
            $banco->desfazer();
            return self::FALHA;
        }
        $passos = array("UPDATE T006 SET T006_Quantidade_Separacao = T006_Quantidade WHERE T006_T005_Id = " . $id . " AND IFNULL(T006_Flag_Cancelado, 'N') != 'S'");
        if (!self::rodar($banco, $passos)) {
            return self::FALHA;
        }
        $itens = $banco->consultar(
            'SELECT T006_Id, T006_T005_Id, T006_T066_Id, D004_Id, T238_Id, T006_Quantidade_Separacao, T238_Quantidade_Separacao FROM T006'
            . ' LEFT JOIN T066 ON T066_Id = T006_T066_Id LEFT JOIN D004 ON D004_Id = T066_D004_Id'
            . ' LEFT JOIN T238 ON T006_Id = T238_T006_Id WHERE T006_T005_Id = ' . $id . ' ORDER BY T006_Id, T238_Id'
        );
        if ($itens === false) {
            $banco->desfazer();
            return self::FALHA;
        }
        $linhas = array();
        foreach ($itens as $item) {
            $linhas[(string) $item['T006_Id']][] = (float) ($item['T238_Quantidade_Separacao'] ?? 0);
        }
        $passos = array();
        $itemAnterior = '';
        foreach ($itens as $item) {
            $doItem = $linhas[(string) $item['T006_Id']];
            if (count($doItem) > 1 && abs(array_sum($doItem) - (float) $item['T006_Quantidade_Separacao']) < 0.000005) {
                continue;
            }
            $quantidade = $itemAnterior === (string) $item['T006_Id'] ? 0.0 : (float) ($item['T006_Quantidade_Separacao'] ?? 0);
            $itemAnterior = (string) $item['T006_Id'];
            // Números, e NULL sem endereço (T066) ou depósito: o banco em modo estrito recusa ''
            // em coluna int, e o item sem endereço de estoque não tem um nem outro.
            $valores = array(
                'T238_T006_Id' => (string) (int) $item['T006_Id'],
                'T238_T005_Id' => (string) (int) $item['T006_T005_Id'],
                'T238_T066_Id' => (int) ($item['T006_T066_Id'] ?? 0) > 0 ? (string) (int) $item['T006_T066_Id'] : 'NULL',
                'T238_D004_Id' => (int) ($item['D004_Id'] ?? 0) > 0 ? (string) (int) $item['D004_Id'] : 'NULL',
                'T238_Quantidade_Separacao' => number_format($quantidade, 5, '.', ''),
            );
            if ((int) ($item['T238_Id'] ?? 0) > 0) {
                $sets = array();
                foreach ($valores as $coluna => $valor) {
                    $sets[] = $coluna . ' = ' . $valor;
                }
                $passos[] = 'UPDATE T238 SET ' . implode(', ', $sets) . ' WHERE T238_Id = ' . (int) $item['T238_Id'];
            } else {
                $passos[] = 'INSERT INTO T238 (' . implode(', ', array_keys($valores)) . ') VALUES (' . implode(', ', $valores) . ')';
            }
        }
        if (!self::rodar($banco, $passos)) {
            return self::FALHA;
        }

        $semConferencia = $contexto->configuracao('desabilitarConferencia') === 'S';
        $destino = $semConferencia ? '3' : '10';
        $frase = $semConferencia ? 'Enviou para emissão de NF' : 'Enviou para conferência';
        $passos = array(
            "UPDATE T005 SET T005_Flag_Status = '" . $destino . "', T005_Nome_Status = T005_Status_Pedido(T005_Flag_Status, 1),"
                . " T005_Estoque_Box = '' WHERE T005_Id = " . $id . " AND T005_Flag_Status = '2' AND " . self::semNotaAtiva(),
            "UPDATE T006 SET T006_Flag_Divergencia = 'N' WHERE T006_T005_Id = " . $id,
            self::historico($contexto, $id, $frase),
        );
        if (!self::rodar($banco, $passos)) {
            return self::FALHA;
        }
        if (!self::avancou($banco, $id, $destino)) {
            $banco->desfazer();
            return self::OUTRO_USUARIO;
        }
        $banco->confirmar();
        return null;
    }

    /**
     * Limpar separação (est002LimparSeparados, grid_func-ajax.php:872-880). A T238A fica, como lá: é da
     * conferência por volumes, que vem depois desta etapa. O pedido fica travado enquanto se confere, para
     * não zerar o que outra pessoa acabou de mandar adiante.
     */
    private static function limpar(Contexto $contexto, array $pedido): ?string
    {
        $banco = $contexto->banco;
        $id = (string) $pedido['T005_Id'];
        // A etapa Separação junta o 1 e o 2 (ADR 0036).
        $etapa = (string) $pedido['T005_Flag_Status'] === '1' ? '1' : '2';
        $banco->iniciar();
        $recusa = self::travar($banco, $id) ? self::podeAvancar($banco, $id, $etapa) : self::FALHA;
        if ($recusa !== null) {
            $banco->desfazer();
            return $recusa;
        }
        if (!self::rodar($banco, array(
            'UPDATE T238 SET T238_Quantidade_Separacao = 0 WHERE T238_T005_Id = ' . $id,
            'UPDATE T006 SET T006_Quantidade_Separacao = 0 WHERE T006_T005_Id = ' . $id,
            self::historico($contexto, $id, 'Limpou a separação'),
        ))) {
            return self::FALHA;
        }
        $banco->confirmar();
        return null;
    }

    /**
     * Conferido (EST002::FaturamentoPedido, 334-468), sem login e senha: confere quem está na
     * sessão. Vai a 3 (Emitir NF); cupom, entrega 2 e PDV importado vão a 4 (Aguardando coleta);
     * o modelo de expedição 2 vai a 22. O "não faturar" da ACP 2 fica no Hardness.
     */
    private static function conferido(Contexto $contexto, array $pedido, array $dados): array
    {
        $banco = $contexto->banco;
        $id = (string) $pedido['T005_Id'];
        $erros = array();
        $volumes = trim((string) ($dados['volumes'] ?? ''));
        if ($volumes !== '' && !ctype_digit($volumes)) {
            $erros['volumes'] = self::NUMERO;
        }
        $bruto = self::numero((string) ($dados['pesoBruto'] ?? ''));
        $liquido = self::numero((string) ($dados['pesoLiquido'] ?? ''));
        if ($bruto === null) {
            $erros['pesoBruto'] = self::NUMERO;
        }
        if ($liquido === null) {
            $erros['pesoLiquido'] = self::NUMERO;
        }
        if ($erros !== array()) {
            return array('ok' => false, 'erros' => $erros);
        }
        $recusa = self::podeAvancar($banco, $id, '10');
        if ($recusa !== null) {
            return self::geral($recusa);
        }
        // EST002.php:358-381: com a conferência cega ligada, todo item tem de ter sido conferido.
        if ($contexto->configuracao('conferenciaCegaVendas') === 'S') {
            $faltam = $banco->consultar(
                'SELECT T006_Id FROM T006 LEFT JOIN T005 ON T005_Id = T006_T005_Id WHERE T006_T005_Id = ' . $id
                . " AND (T006_T006_Id IS NULL OR T006_T006_Id <= 0) AND T006_Quantidade > 0 AND T006_Flag_Conf_Cega = 'N'"
                . ' AND IF(IFNULL(T006_C004_Id_Estoque, 0) > 0, T006_C004_Id_Estoque, T005_C004_Id) = T005_C004_Id LIMIT 1'
            );
            if ($faltam === false || $faltam !== array()) {
                return self::geral($faltam === false ? self::FALHA : self::NAO_CONFERIDO);
            }
        }
        if (trim((string) ($pedido['T005_Estoque_Box'] ?? '')) !== '') {
            return self::geral(self::LIMPAR_BOX);
        }
        $destino = $contexto->configuracao('modeloExpedicao') === '2' ? '22' : '3';
        $acp = (string) ($pedido['T005_Flag_ACP'] ?? '');
        if ($destino === '3' && ($acp === '4' || (string) ($pedido['T005_Flag_Expedicao'] ?? '') === '2'
            || ($acp === '8' && (string) ($pedido['T005_Flag_Pdv_Importado'] ?? '') === 'S'))) {
            $destino = '4';
        }
        $frase = match ($destino) {
            '4' => 'Enviou para coleta',
            '22' => 'Conferiu',
            default => 'Enviou para emissão NF',
        };
        $banco->iniciar();
        $passos = array(
            "UPDATE T005 SET T005_Flag_Status = '" . $destino . "', T005_Nome_Status = T005_Status_Pedido(T005_Flag_Status, 1),"
                // Volumes é int: vazio vai como 0 (o modo estrito recusa ''); espécie cabe em 20.
                . " T005_Flag_Situacao = '', T005_Quantidade_Volumes = " . ($volumes === '' ? '0' : (string) (int) $volumes) . ','
                . ' T005_Especie = ' . Apoio::textoCabido(mb_strtoupper(trim((string) ($dados['especie'] ?? ''))), 20) . ','
                . " T005_Peso_Liquido = '" . $liquido . "', T005_Peso_Bruto = '" . $bruto . "',"
                . " T005_C007_Id_Conferiu = '" . $contexto->usuario . "'"
                . ' WHERE T005_Id = ' . $id . " AND T005_Flag_Status = '10' AND " . self::semNotaAtiva(),
            self::historico($contexto, $id, $frase),
        );
        if (!self::rodar($banco, $passos)) {
            return self::geral(self::FALHA);
        }
        if (!self::avancou($banco, $id, $destino)) {
            $banco->desfazer();
            return self::geral(self::OUTRO_USUARIO);
        }
        $banco->confirmar();
        return array('ok' => true, 'chave' => $id);
    }

    /**
     * Emitir NF-e: o mesmo filtro do ven012PrepararFaturamentoLote (ven012/grid_func-ajax.php:40-90),
     * a nota gerada no framework (Fx\Dominio\Fiscal\GeracaoDaNota, ADR 0044), pedido a pedido, e as
     * notas geradas vão direto para a Sefaz (Transmissao::transmitir), como o Jhon escolheu em 15/12.
     * Um pedido recusado não para os outros; a resposta diz o que saiu e o que ficou.
     */
    private static function gerarNfe(Contexto $contexto, array $pedidos): array
    {
        if (!$contexto->pode(self::PERMISSAO_NFE)) {
            return self::geral('Seu perfil não pode gerar nota fiscal.');
        }
        $qualquerStatus = $contexto->configuracao('pedidoGerarNFEmQualquerStatus') === 'S';
        foreach ($pedidos as $pedido) {
            $flag = (string) $pedido['T005_Flag_Status'];
            $emite = $qualquerStatus ? !in_array($flag, array('', '0', '4', '5', '8'), true) : $flag === '3';
            if (!$emite) {
                return self::geral('Pedido ' . $pedido['T005_Id'] . ': ' . self::NAO_EMITE);
            }
        }
        $c031 = array();
        foreach (GeracaoDaNota::chavesDaConfiguracao() as $chave) {
            $c031[$chave] = $contexto->configuracao($chave);
        }
        $gerados = array();
        $notas = array();
        $falhas = array();
        foreach ($pedidos as $pedido) {
            $id = (string) $pedido['T005_Id'];
            $r = GeracaoDaNota::gerar($contexto->banco, $id, $contexto->empresa, $contexto->usuario, $c031);
            if ($r['ok']) {
                $gerados[] = $pedido;
                $notas[] = $r['numero'];
            } else {
                $falhas[] = 'Pedido ' . $id . ': ' . $r['motivo'];
            }
        }
        if ($gerados === array()) {
            return self::geral(implode("\n\n", $falhas));
        }
        $linhas = array((count($notas) === 1 ? 'NF-e ' : 'NF-es ') . implode(', ', $notas) . ' gerada' . (count($notas) === 1 ? '' : 's') . '.');
        $envio = Transmissao::transmitir($contexto, $gerados);
        if (($envio['ok'] ?? false) === true) {
            $linhas[] = (string) $envio['mensagem'];
        } else {
            $linhas[] = 'Não foi para a Sefaz: ' . (string) ($envio['geral'] ?? self::FALHA) . ' Use Transmitir na aba Notas para mandar de novo.';
        }
        return array('ok' => true, 'chave' => (string) $gerados[0]['T005_Id'], 'mensagem' => implode("\n\n", array_merge($linhas, $falhas)));
    }

    /** O validarPedidoParaAvancar do EST002 (19-59): o status esperado e nenhuma NF-e ativa. */
    private static function podeAvancar(Conexao $banco, string $id, string $esperado): ?string
    {
        $linhas = $banco->consultar('SELECT T005_Flag_Status, T005_Nome_Status, T005_Flag_Pdv_Importado FROM T005 WHERE T005_Id = ' . $id);
        if ($linhas === false || !isset($linhas[0])) {
            return $linhas === false ? self::FALHA : self::NAO_ACHADO;
        }
        if ((string) $linhas[0]['T005_Flag_Status'] !== $esperado) {
            return 'O pedido foi atualizado por outro usuário e está no status ' . (string) $linhas[0]['T005_Nome_Status'] . '. Atualize a tela antes de continuar.';
        }
        $pdv = (string) ($linhas[0]['T005_Flag_Pdv_Importado'] ?? '') === 'S' ? " AND IFNULL(T007_Flag_PDV, 'N') != 'S'" : '';
        $nota = $banco->consultar(
            'SELECT T007_Id FROM T007 WHERE T007_T005_Id = ' . $id . " AND T007_Flag_Cancelada != 'S' AND T007_Flag_Inutilizado != 'S'" . $pdv . ' LIMIT 1'
        );
        if ($nota === false) {
            return self::FALHA;
        }
        return $nota === array() ? null : self::NF_ATIVA;
    }

    /** Separar e limpar travam o pedido antes dos itens, na mesma ordem: um espera o outro. */
    private static function travar(Conexao $banco, string $id): bool
    {
        return $banco->consultar('SELECT T005_Id FROM T005 WHERE T005_Id = ' . $id . ' FOR UPDATE') !== false;
    }

    /** A trava do UPDATE de status do EST002 (281-296 e 437): nenhuma NF-e ativa fora a do PDV importado. */
    private static function semNotaAtiva(): string
    {
        return 'NOT EXISTS (SELECT 1 FROM T007 WHERE T007_T005_Id = T005.T005_Id'
            . " AND T007_Flag_Cancelada != 'S' AND T007_Flag_Inutilizado != 'S'"
            . " AND NOT (IFNULL(T005.T005_Flag_Pdv_Importado, 'N') = 'S' AND IFNULL(T007.T007_Flag_PDV, 'N') = 'S'))";
    }

    /** O pedidoFoiAvancado do EST002: o UPDATE condicional pegou? */
    private static function avancou(Conexao $banco, string $id, string $destino): bool
    {
        $linhas = $banco->consultar('SELECT T005_Flag_Status FROM T005 WHERE T005_Id = ' . $id);
        return is_array($linhas) && (string) ($linhas[0]['T005_Flag_Status'] ?? '') === $destino;
    }

    private static function historico(Contexto $contexto, string $id, string $frase): string
    {
        return 'INSERT INTO T178 (T178_T005_Id, T178_C007_Id, T178_Data, T178_Descricao, T178_Observacao) VALUES ('
            . $id . ', ' . $contexto->usuario . ', CURRENT_TIMESTAMP(), ' . Literal::texto($frase) . ", '')";
    }

    /** @param list<string> $passos Falhou = desfeito. */
    private static function rodar(Conexao $banco, array $passos): bool
    {
        foreach ($passos as $sql) {
            if ($banco->executar($sql) === false) {
                Apoio::registrarFalha($banco, $sql);
                $banco->desfazer();
                return false;
            }
        }
        return true;
    }

    /** 1.234,567 ou 1234.567 → 1234.567; vazio → 0. null = não é número. */
    private static function numero(string $valor): ?string
    {
        $texto = trim($valor);
        if ($texto === '') {
            return '0';
        }
        if (str_contains($texto, ',')) {
            $texto = str_replace(array('.', ','), array('', '.'), $texto);
        }
        return is_numeric($texto) && (float) $texto >= 0 ? number_format((float) $texto, 3, '.', '') : null;
    }

    private static function decimal(string $valor): string
    {
        return is_numeric($valor) ? number_format((float) $valor, 3, ',', '.') : '';
    }

    /** 1000.50000 → 1.000,5 */
    private static function quantidade(string $valor): string
    {
        return rtrim(rtrim(number_format((float) $valor, 5, ',', '.'), '0'), ',');
    }

    private static function semZero(string $valor): string
    {
        $texto = trim($valor);
        return $texto === '0' ? '' : $texto;
    }

    private static function geral(string $mensagem): array
    {
        return array('ok' => false, 'geral' => $mensagem);
    }
}
