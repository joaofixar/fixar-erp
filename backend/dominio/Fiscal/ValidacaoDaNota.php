<?php

namespace Fx\Dominio\Fiscal;

use Fx\Framework\Banco\Conexao;

/**
 * O que o pedido precisa ter para virar nota: o VEN012::gerarNFValidacaoFormulario (VEN012.php:51),
 * que junta bibliotecas/validacoes/validaT005.php (cabeçalho), validaT006.php (produtos) e
 * validaT090.php (pagamento). As mensagens e os números são os do legado, para quem já conhece.
 *
 * Fica de fora o aviso 08 dos produtos (pedido externo de outra empresa cancelado): o Liberar
 * nativo já recusa item com estoque de outra empresa.
 */
final class ValidacaoDaNota
{
    public const FALHA = 'Não foi possível conferir o pedido.';

    /**
     * @param array<string, string> $c031 permiteTransportarDiferentesUF, ratearFreteVendaNoCusto
     * @param array<string, mixed> $c020 a linha da C020 da empresa
     * @return string|null null quando pode gerar
     */
    public static function conferir(Conexao $banco, string $pedido, int $empresa, array $c031, array $c020): ?string
    {
        if (!ctype_digit($pedido)) {
            return 'Não encontrado o Id do pedido';
        }
        $cabecalho = self::cabecalho($banco, $pedido, $empresa, $c031, $c020);
        $produtos = self::produtos($banco, $pedido, $c031);
        $pagamento = self::pagamento($banco, $pedido, $c020);
        if ($cabecalho === false || $produtos === false || $pagamento === false) {
            return self::FALHA;
        }
        $texto = '';
        if ($cabecalho !== '') {
            $texto .= "CABEÇALHO:\n" . $cabecalho . "\n";
        }
        if ($produtos !== '') {
            $texto .= "PRODUTOS:\n" . $produtos . "\n";
        }
        if ($pagamento !== '') {
            $texto .= "PAGAMENTO:\n" . $pagamento;
        }
        $texto = trim($texto);
        return $texto === '' ? null : $texto;
    }

    private static function cabecalho(Conexao $banco, string $pedido, int $empresa, array $c031, array $c020): string|false
    {
        $linhas = $banco->consultar(
            'SELECT T005_C004_Id, T005_Flag_Frete, D024_D018_Id, D024_Flag_Transporta_Diferentes_UF, D024_Cnpj, D024_Cpf, D024_Cep,'
            . ' D024_Endereco, D024_Bairro, D024_Nome_Empresa, D024_Flag_Pessoa_Fisica_Juridica, D024_Numero, D024_D020_Id,'
            . ' T005_D022_Id, D006_Flag_Gera_Contas, D022_Nome_Empresa, ufTransportadora.D018_UF AS ufTransportadora,'
            . ' ufEntrega.D018_UF AS ufEntrega, D006_D014_Id, D006_D073_Id, T005_C007_Id_Vendedor_Interno, T005_D006_Id,'
            . ' T005_D027_Id_Entrada, T005_Flag_ACP, T005_Numero_Parcelas, T005_Valor_Entrada, T005_Valor_Total, T005_Numero_Dias,'
            . ' (T005_Valor_Total_IPI + T005_Valor_Total_ICMS + T005_Valor_ICMS_Substituicao_Retencao) AS tributos,'
            . ' ufCliente.D018_UF AS ufCliente, cidadeCliente.D020_Flag_Suframa AS suframaCidade, D024_Flag_Isento_IPI,'
            . ' D024_Flag_Isento_PIS_COFINS, D024_Flag_Revenda_Consumidor, D024_Flag_Isento_ICMS_Venda, D024_Flag_Suframa,'
            . ' D024_Numero_Suframa, D030_Nome_Pais, D006_Flag_Atualiza_Custo, D006_Flag_MMF, D006_Flag_Zona_Franca,'
            . ' T005_Peso_Liquido, T005_Peso_Bruto, T005_Quantidade_Volumes, T005_Transportadora_Placa_Veiculo, T005_Estado_Veiculo,'
            . ' T005_D148_Id_Entrega, D148_Nome AS entregaNome, D148_Rua AS entregaRua, D148_Numero AS entregaNumero,'
            . ' D148_Bairro AS entregaBairro, D148_Cnpj AS entregaCnpj, D148_Cpf AS entregaCpf, D148_D018_Id AS entregaUfId,'
            . ' D148_D020_Id AS entregaCidadeId, D148_D030_Id AS entregaPaisId, cidadeEntrega.D020_Nome_Cidade AS entregaCidade'
            . ' FROM T005'
            . ' LEFT JOIN D024 ON D024_Id = T005_D024_Id'
            . ' LEFT JOIN D018 AS ufCliente ON ufCliente.D018_Id = D024_D018_Id'
            . ' LEFT JOIN D020 AS cidadeCliente ON cidadeCliente.D020_Id = D024_D020_Id'
            . ' LEFT JOIN D030 ON D030_Id = D024_D030_Id'
            . ' LEFT JOIN D006 ON D006_Id = T005_D006_Id'
            . ' LEFT JOIN D022 ON D022_Id = T005_D022_Id'
            . ' LEFT JOIN D018 AS ufTransportadora ON ufTransportadora.D018_Id = D022_D018_Id'
            . ' LEFT JOIN D148 ON D148_Id = T005_D148_Id_Entrega'
            . ' LEFT JOIN D018 AS ufEntrega ON ufEntrega.D018_Id = D148_D018_Id'
            . ' LEFT JOIN D020 AS cidadeEntrega ON cidadeEntrega.D020_Id = D148_D020_Id'
            . ' WHERE T005_Id = ?',
            array($pedido)
        );
        if ($linhas === false) {
            return false;
        }
        if (!isset($linhas[0])) {
            return 'Não encontrado o Id do pedido' . $pedido . "\n";
        }
        $p = $linhas[0];
        $v = static fn (string $c): string => trim((string) ($p[$c] ?? ''));
        $n = static fn (string $c): float => (float) ($p[$c] ?? 0);
        $acp = $v('T005_Flag_ACP');
        $r = '';
        if (($c020['C020_Caixa_Cupom_Fiscal'] ?? '') === 'N' && $acp === '4') {
            $r .= "01 - Opção de cupom fiscal não esta habilitada.\n";
        }
        if (($c020['C020_NFe_Habilitada'] ?? '') === 'S' && $acp === '1') {
            $r .= "02 - Você está tentando emitir uma nota fiscal normal e a opção de NF-e esta habilitada para esta empresa.\n";
        }
        if ($n('T005_Peso_Liquido') > $n('T005_Peso_Bruto')) {
            $r .= "03 - O peso líquido é maior que o peso bruto, informe corretamente.\n";
        }
        if ($n('T005_Quantidade_Volumes') <= 0 && $acp === '6') {
            $r .= "04 - Quantidade de volumes não informada, verifique na aba \"Frete\".\n";
        }
        if ($acp !== '8') {
            $tipo = $v('D024_Flag_Pessoa_Fisica_Juridica');
            $faltas = array(
                '05' => array($v('D024_Nome_Empresa') === '', 'O nome da empresa no cadastro do cliente não está preenchido. '),
                '08' => array($v('D024_Cnpj') === '' && $tipo === 'J', 'O CNPJ no cadastro do cliente não está preenchido.'),
                '09' => array($v('D024_Cpf') === '' && $tipo === 'F', 'O CPF no cadastro do cliente não está preenchido.'),
                '10' => array((int) $n('D024_D018_Id') <= 0, 'A UF no cadastro do cliente não está preenchida.'),
                '11' => array($v('D024_Cep') === '', "O CEP no cadastro do cliente não está preenchido, caso não exista, preencher com  '00000-000'."),
                '12' => array($v('D024_Endereco') === '', 'O endereço no cadastro do cliente não está preenchido.'),
                '13' => array($v('D024_Bairro') === '', 'O bairro no cadastro do cliente não está preenchido.'),
                '15' => array($v('D024_Numero') === '', 'O número no cadastro do cliente não está preenchido.'),
                '16' => array((int) $n('D024_D020_Id') <= 0, 'O cidade no cadastro do cliente não está preenchido.'),
            );
            foreach ($faltas as $numero => [$falta, $texto]) {
                if ($falta) {
                    $r .= $numero . ' - ' . $texto . "\n";
                }
            }
        }
        if ($v('T005_Flag_Frete') !== '9' && (int) $n('T005_D022_Id') <= 0) {
            $r .= "20 - O tipo do frete selecionado exige que seja informado uma transportadora.\n";
        }
        $placa = $v('T005_Transportadora_Placa_Veiculo');
        if ($v('D022_Nome_Empresa') !== '') {
            if ($placa !== '' && strlen($placa) !== 7) {
                $r .= "21 - Placa do Veiculo esta incorreta, caso tenha preenchido, não coloque hífen (-) ou espaço.\n";
            }
            if ($placa !== '' && $v('T005_Estado_Veiculo') === '') {
                $r .= "22 - Informe a UF do veículo.\n";
            }
        } elseif ($placa !== '') {
            $r .= "23 - Foi informado a placa do veículo, porém, não foi informado a transportadora.\n";
        }
        if ($v('T005_Flag_Frete') !== '9' && ($c031['permiteTransportarDiferentesUF'] ?? '') === 'N'
            && $v('D024_Flag_Transporta_Diferentes_UF') === 'N' && $v('ufTransportadora') !== $v('ufEntrega')) {
            $r .= '24 - UF ' . $v('ufTransportadora') . ' da transportadora é diferente da UF ' . $v('ufEntrega') . " do endereço de entrega, verifique \n";
        }
        if ($n('tributos') > 0 && $acp === '3') {
            $r .= "25 - Não é permitido tributos para uma ACP.\n";
        }
        $contas = $v('D006_Flag_Gera_Contas');
        if (($contas === 'P' || $contas === 'R') && (int) $n('D006_D014_Id') <= 0) {
            $r .= '27 - A CFOP gera contas a ' . ($contas === 'P' ? 'pagar' : 'receber') . " e está sem uma conta definida, verifique o cadastro da CFOP\n";
        }
        if ($contas === 'P' && (int) $n('D006_D073_Id') <= 0) {
            $r .= "28 - A CFOP gera contas a pagar e está sem um centro de custo definido, verifique o cadastro da CFOP.\n";
        }
        if ((int) $n('T005_D006_Id') === 0) {
            $r .= "29 - Pedido está sem CFOP definida.\n";
        }
        if ((int) $n('T005_C007_Id_Vendedor_Interno') <= 0 && ($c020['C020_Pre_Pedido_Vendedor_Obrigatorio'] ?? '') !== 'N') {
            $r .= "30 - Vendedor Interno não foi gravado no pedido. \n";
        }
        if ((int) $n('T005_C004_Id') !== $empresa) {
            $r .= '31 - A Empresa selecionada não é a mesma do pedido, empresa Selecionada:' . $empresa . "\n";
        }
        if ($n('T005_Valor_Total') <= 0) {
            $r .= "32 - O Valor total do Pedido deve ser maior que 0.\n";
        }
        if ($n('T005_Valor_Entrada') > $n('T005_Valor_Total')) {
            $r .= "33 - Valor da entrada é maior que o valor do pedido.\n";
        }
        if ($n('T005_Valor_Entrada') > 0 && (int) $n('T005_D027_Id_Entrada') <= 0 && $acp !== '2') {
            $r .= "34 - Faltou selecionar o Portador da entrada.\n";
        }
        if ((int) $n('T005_Numero_Dias') === 0 && $n('T005_Numero_Parcelas') > 1 && $acp !== '2') {
            $r .= "35 - Digite o Intervalo entre dias.\n";
        }
        if ($v('D030_Nome_Pais') === 'BRASIL' && $v('ufCliente') === 'EX') {
            $r .= "36 - UF do cliente está definido como EX, verifique o cadastro do cliente.\n";
        }
        if ((int) $n('T005_D006_Id') > 0) {
            if (!in_array($contas, array('N', 'P', 'R'), true)) {
                $r .= "37 - O campo \"Gera Contas\" no cadastro da CFOP está incorreto.\n";
            }
            if (!in_array($v('D006_Flag_MMF'), array('N', 'S'), true)) {
                $r .= "38 - O campo \"Min, Max e Frequência\" no cadastro da CFOP está incorreto. \n";
            }
            if (!in_array($v('D006_Flag_Atualiza_Custo'), array('N', 'S'), true)) {
                $r .= "39 - O campo \"Atualiza custo no cadastro\" da CFOP está incorreto. \n";
            }
        }
        if ($v('D024_Flag_Revenda_Consumidor') === 'S') {
            $r .= self::suframa($p);
        }
        $nota = $banco->consultar(
            "SELECT T007_Numero_Nota_Fiscal, DATE_FORMAT(T007_Data_Emissao, '%d/%m/%Y') AS Emissao FROM T007 WHERE T007_T005_Id = ?"
            . " AND T007_Flag_Cancelada != 'S' AND T007_Flag_Inutilizado != 'S' AND IFNULL(T007_Protocolo_Inutilizacao, '') = ''",
            array($pedido)
        );
        if ($nota === false) {
            return false;
        }
        if ($nota !== array()) {
            $r .= '49 - Este pedido já foi faturado: ';
            foreach ($nota as $linha) {
                $r .= 'NF ' . $linha['T007_Numero_Nota_Fiscal'] . ' no dia ' . $linha['Emissao'] . ", \n";
            }
            return $r;
        }
        if (($c020['C020_Caixa_Obrigatorio_Abrir_Fechar_Caixa'] ?? '') === 'S') {
            $caixa = $banco->consultar("SELECT DATEDIFF(NOW(), T119_Data_Abertura) AS Dias, DATE_FORMAT(T119_Data_Abertura, '%d/%m/%Y %H:%i') AS Abertura"
                . " FROM T119 WHERE T119_Data_Fechamento = '0000-00-00 00:00:00'");
            if ($caixa === false) {
                return false;
            }
            if ($caixa === array()) {
                $r .= "50 - Você deve fazer a abertura do caixa.\n";
            } elseif ((int) $caixa[0]['Dias'] > 0) {
                $r .= '51 - Você deve fazer o fechamento do caixa, pois a data de abertura é ' . $caixa[0]['Abertura'] . "\n";
            }
        }
        if ((int) $n('T005_D148_Id_Entrega') > 0) {
            $faltam = array();
            $exige = array('nome' => $v('entregaNome') === '', 'CPF/CNPJ' => $v('entregaCnpj') === '' && $v('entregaCpf') === '',
                'logradouro' => $v('entregaRua') === '', 'numero' => $v('entregaNumero') === '', 'bairro' => $v('entregaBairro') === '',
                'cidade' => (int) $n('entregaCidadeId') <= 0 || $v('entregaCidade') === '', 'UF' => (int) $n('entregaUfId') <= 0 || $v('ufEntrega') === '',
                'pais' => (int) $n('entregaPaisId') <= 0);
            foreach ($exige as $campo => $falta) {
                if ($falta) {
                    $faltam[] = $campo;
                }
            }
            if ($faltam !== array()) {
                $r .= '52 - O endereço de entrega selecionado está com campos obrigatórios para NF-e não preenchidos: ' . implode(', ', $faltam) . ".\n";
            }
        }
        return $r;
    }

    /** As conferências 40 a 48 do validaT005 (cliente revenda e Suframa). */
    private static function suframa(array $p): string
    {
        $cidade = (string) ($p['suframaCidade'] ?? '') === 'S';
        $numero = trim((string) ($p['D024_Numero_Suframa'] ?? ''));
        $flag = (string) ($p['D024_Flag_Suframa'] ?? '');
        $zona = (string) ($p['D006_Flag_Zona_Franca'] ?? '');
        $isento = (string) ($p['D024_Flag_Isento_PIS_COFINS'] ?? '') === 'S' || (string) ($p['D024_Flag_Isento_IPI'] ?? '') === '1'
            || (string) ($p['D024_Flag_Isento_ICMS_Venda'] ?? '') === 'S';
        $r = '';
        if ($cidade && $numero === '' && $flag !== 'N') {
            $r .= "40 -  Cliente não possui o número Suframa.\n";
        }
        if ($cidade && $flag === '') {
            $r .= "41 -  Não foi definida a excessão do Suframa.\n";
        }
        if (!$cidade && $numero !== '') {
            $r .= "42 - Cidade do cliente não pertence ao Suframa e consta número no cadastro.\n";
        }
        if ($flag !== 'S' && $zona === 'S') {
            $r .= "43 - Natureza selecionala é para zona franca de Manaus, selecione a natureza correte ou verifique o cadastro do cliente.\n";
        }
        if ($flag === 'S' && $zona === 'N') {
            $r .= "44 - Natureza não é para zona frande de Manaus e cliente pertence ao suframa, selecione a natureza correte ou verifique o cadastro do cliente.\n";
        }
        if ($cidade && $numero === '') {
            $r .= "45 -  Revenda e não possui o número Suframa.\n";
        }
        if ($flag === 'S' && (string) ($p['D024_Flag_Isento_PIS_COFINS'] ?? '') === 'N' && (string) ($p['D024_Flag_Isento_IPI'] ?? '') === '2'
            && (string) ($p['D024_Flag_Isento_ICMS_Venda'] ?? '') === 'N') {
            $r .= "46 - Cliente possui Suframa, é necessário informa no cadastro do cliente se é isento de ICMS, IPI ou PIS/CONFINS.\n";
        }
        if ($flag === 'N' && $isento) {
            $r .= "47 - Cliente não possui Suframa, deve ser definido no cadastro do cliente a isenção de impostos.\n";
        }
        if ($flag === '' && $isento) {
            $r .= "48 - Cliente não possui Suframa, deve ser definido no cadastro do cliente as isenções de impostos.\n";
        }
        return $r;
    }

    private static function produtos(Conexao $banco, string $pedido, array $c031): string|false
    {
        $itens = $banco->consultar(
            'SELECT T006_D009_Id, T006_D005_Id, T006_Descricao_Produto, D001_Quantidade_Tributavel, D001_Codigo_Produto,'
            . ' D006_Flag_Unidade_Tributavel, D005_D037_Id_Tributavel, D005_Classificacao_Fiscal, T006_Numero_Pedido_Compra,'
            . ' T006_Valor_Total_Frete, T006_Quantidade, T006_Classificacao_Fiscal, D006_Flag_Estoque, D006_Codigo_CFOP,'
            . ' T006_Valor_Preco_Sem_Desconto_Unitario'
            . ' FROM T006 LEFT JOIN D009 ON D009_Id = T006_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id'
            . ' LEFT JOIN D001 ON D001_Id = D049_D001_Id LEFT JOIN D006 ON D006_Id = T006_D006_Id LEFT JOIN D005 ON D005_Id = T006_D005_Id'
            . ' WHERE T006_T005_Id = ?',
            array($pedido)
        );
        $cabecalho = $banco->consultar('SELECT T005_Valor_Frete, T005_Flag_Frete FROM T005 WHERE T005_Id = ?', array($pedido));
        if ($itens === false || $cabecalho === false) {
            return false;
        }
        $r = '';
        $frete = 0.0;
        foreach ($itens as $i) {
            $codigo = 'Código ' . (string) ($i['D001_Codigo_Produto'] ?? '') . ': ';
            $frete += (float) ($i['T006_Valor_Total_Frete'] ?? 0);
            if (trim((string) ($i['T006_Classificacao_Fiscal'] ?? '')) === '' || (int) ($i['T006_D005_Id'] ?? 0) <= 0) {
                $r .= '01 - ' . $codigo . "Falta NCM.\n";
            }
            if ((string) ($i['D006_Flag_Unidade_Tributavel'] ?? '') === 'S') {
                if ((int) ($i['D005_D037_Id_Tributavel'] ?? 0) <= 0) {
                    $r .= '02 - ' . $codigo . 'A Unidade Tributável no cadastro da NCM ' . (string) ($i['D005_Classificacao_Fiscal'] ?? '') . " deve ser preenchida.\n";
                }
                if ((float) ($i['D001_Quantidade_Tributavel'] ?? 0) <= 0) {
                    $r .= '03 - ' . $codigo . "A Quantidade Tributável no cadastro do produto deve ser preenchida.\n";
                }
            }
            if (strlen(trim((string) ($i['T006_Numero_Pedido_Compra'] ?? ''))) > 15) {
                $r .= '04 - ' . $codigo . "Num. OC do produto deve possuir menos de 15 caracteres.\n";
            }
            if ((string) ($i['D006_Flag_Estoque'] ?? '') !== 'N' && (float) ($i['T006_Quantidade'] ?? 0) > 0 && (int) ($i['T006_D009_Id'] ?? 0) === 0) {
                $r .= '05 - ' . $codigo . 'CFOP ' . (string) ($i['D006_Codigo_CFOP'] ?? '') . " movimenta estoque e tem itens que não possuem cadastro no sistema, verifique. \n";
            }
            if ((float) ($i['T006_Valor_Preco_Sem_Desconto_Unitario'] ?? 0) <= 0) {
                $r .= '06 - ' . $codigo . "Necessário informar o valor do produto no pedido. \n";
            }
            $tamanho = mb_strlen((string) ($i['T006_Descricao_Produto'] ?? ''));
            if ($tamanho > 120) {
                $r .= '07 - ' . $codigo . 'Descrição do produto possui ' . $tamanho . " caracteres, permitido 120 caracteres, verifique. \n";
            }
        }
        $c = $cabecalho[0] ?? array();
        if (($c031['ratearFreteVendaNoCusto'] ?? '') === 'S' && (string) ($c['T005_Flag_Frete'] ?? '') === '0'
            && round((float) ($c['T005_Valor_Frete'] ?? 0), 2) !== round($frete, 2)) {
            $r .= "07 - A soma do frete dos produtos é diferente do valor do frete no cabeçalho do pedido.\n";
        }
        return $r;
    }

    private static function pagamento(Conexao $banco, string $pedido, array $c020): string|false
    {
        $parcelas = $banco->consultar(
            'SELECT D027_Flag_Boleto, D007_Flag_Ativo, IFNULL(D027_D007_Id, 0) AS D027_D007_Id, D027_Portador, T090_D027_Id, D007_Id,'
            . ' T090_Valor_Parcela, T090_Prazos_Dias, D006_Flag_Gera_Contas, D007_Nosso_Numero, D007_Nome_Banco, D007_D062_Id'
            . ' FROM T090 LEFT JOIN D027 ON D027_Id = T090_D027_Id LEFT JOIN D007 ON D007_Id = D027_D007_Id'
            . ' LEFT JOIN T005 ON T005_Id = T090_T005_Id LEFT JOIN D006 ON D006_Id = T005_D006_Id'
            . ' WHERE T090_T005_Id = ? ORDER BY T090_Id',
            array($pedido)
        );
        $total = $banco->consultar('SELECT T005_Valor_Total FROM T005 WHERE T005_Id = ?', array($pedido));
        if ($parcelas === false || $total === false) {
            return false;
        }
        $r = '';
        $soma = 0.0;
        $ultimo = -1;
        $avisos = array();
        foreach ($parcelas as $p) {
            $boleto = (string) ($p['D027_Flag_Boleto'] ?? '') === 'S';
            $conta = (int) ($p['D027_D007_Id'] ?? 0);
            $portador = (string) ($p['D027_Portador'] ?? '');
            if ($boleto && $conta === 0) {
                $avisos['01'] ??= '01 - O portador ' . $portador . " emite boleto e está sem uma conta definida.\n";
            }
            if ($conta > 0 && (string) ($p['D007_Flag_Ativo'] ?? '') !== 'S') {
                $avisos['02'] ??= '02 - O portador ' . $portador . " está com a conta bancária inativa, verifique com o setor financeiro.\n";
            }
            $soma += (float) ($p['T090_Valor_Parcela'] ?? 0);
            if ($ultimo > (int) ($p['T090_Prazos_Dias'] ?? 0)) {
                $avisos['03'] = "03 - Os prazos estão inconsistentes.\n";
            }
            $ultimo = (int) ($p['T090_Prazos_Dias'] ?? 0);
            if ((int) ($p['T090_D027_Id'] ?? 0) <= 0) {
                $avisos['04'] = "04 - Existem parcelas sem portador.\n";
            }
            $nosso = trim((string) ($p['D007_Nosso_Numero'] ?? ''));
            if ((string) ($p['D006_Flag_Gera_Contas'] ?? '') === 'R' && $boleto && $nosso !== '' && !isset($avisos['06'])) {
                $usado = $banco->consultar('SELECT T117_Id FROM T117 WHERE T117_Nosso_Numero = ? AND T117_D007_Id = ? LIMIT 1', array($nosso, (string) ($p['D007_Id'] ?? '0')));
                if ($usado === false) {
                    return false;
                }
                if ($usado !== array()) {
                    $avisos['06'] = '06 - O nosso número ' . $nosso . " já está sendo utilizado, altere em bancos/caixas para o próximo número.\n";
                }
            }
            if ($boleto && $conta > 0 && (int) ($p['D007_D062_Id'] ?? 0) <= 0) {
                $avisos['07'] ??= '07 - O portador ' . $portador . ' está configurado para gerar boleto mas a conta ' . (string) ($p['D007_Nome_Banco'] ?? '') . " não possui um banco definido.\n";
            }
        }
        if ($parcelas === array() && ($c020['C020_Pre_Pedido_Prazos_Obrigatorio'] ?? '') === 'S') {
            $avisos['05'] = "05 - Você deve selecionar um prazo para prosseguir.\n";
        }
        if ($parcelas !== array() && number_format((float) ($total[0]['T005_Valor_Total'] ?? 0), 2) !== number_format($soma, 2)) {
            $avisos['08'] = "08 - O valor total das parcelas está divergente com o valor do pedido.\n";
        }
        ksort($avisos);
        foreach ($avisos as $aviso) {
            $r .= $aviso;
        }
        return $r;
    }
}
