<?php

namespace Fx\Prog\Fis\Spedfiscal;

use Fx\Dominio\Fiscal\SpedFiscal\Arquivo;
use Fx\Dominio\Fiscal\SpedFiscal\Ciap;
use Fx\Dominio\Fiscal\SpedFiscal\LeituraFalhou;
use Fx\Dominio\Fiscal\SpedFiscal\Texto;
use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Json\Desenho;
use Fx\Framework\Tela\Base;

/**
 * Fiscal > SPED Fiscal (fis011FormSpedFiscal, prog/fis/fis011/form.php): tela livre com o comando que gera o
 * arquivo do período. As pendências de cadastro voltam como pergunta; confirmando, o arquivo vem.
 * A baixa dos ativos do CIAP é outro comando: gerar não grava nada. O menu ainda abre a do Hardness.
 */
final class Tela extends Base
{
    // backend/menu/entradas.php: Fiscal > SPED Fiscal.
    public const PERMISSAO = 174;
    public const GERAR = 'gerar';
    public const BAIXAR = 'baixar';
    /** Quantos ativos a pergunta da baixa mostra pelo nome. */
    private const NA_PERGUNTA = 20;
    private const SEM_BAIXA = 'Não foi possível dar a baixa. Nada foi gravado.';

    public function permissao(): ?int
    {
        return self::PERMISSAO;
    }

    public function titulo(): string
    {
        return 'SPED Fiscal';
    }

    public function desenho(): string
    {
        return 'livre';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        return $nome === 'comandos' ? array('comandos' => Desenho::comandos($this->comandos($contexto, null), $contexto)) : null;
    }

    /** form.php:104-245, com as opções e os valores de partida do Hardness. */
    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        $contadores = array('' => '');
        foreach ($contexto->banco?->consultar('SELECT C007_Id AS id, C007_Nome AS nome FROM C007 ORDER BY C007_Nome') ?: array() as $linha) {
            $contadores[(string) $linha['id']] = (string) $linha['nome'];
        }
        $escolha = static fn (string $id, string $rotulo, array $opcoes, string $valor): array => array('id' => $id, 'rotulo' => $rotulo, 'tipo' => 'escolha', 'opcoes' => $opcoes, 'valor' => $valor);
        $simNao = array('S' => 'Sim', 'N' => 'Não');
        $campos = array(
            array('id' => 'dataInicial', 'rotulo' => 'Data inicial', 'tipo' => 'data', 'obrigatorio' => true),
            array('id' => 'dataFinal', 'rotulo' => 'Data final', 'tipo' => 'data', 'obrigatorio' => true),
            $escolha('tipoEscrituracao', 'Tipo de escrituração', array('0' => 'Original', '1' => 'Retificadora'), '0'),
            array('id' => 'numeroRecibo', 'rotulo' => 'Nº do recibo (retificadora)', 'tipo' => 'texto'),
            $escolha('situacaoEspecial', 'Situação especial', array('' => 'Nenhuma', '0' => 'Abertura', '1' => 'Cisão', '2' => 'Fusão', '3' => 'Incorporação', '4' => 'Encerramento'), ''),
            $escolha('contador', 'Contador', $contadores, '') + array('obrigatorio' => true),
            array('id' => 'dataInventario', 'rotulo' => 'Data do inventário', 'tipo' => 'data'),
            $escolha('gerarK200', 'Gerar K200', $simNao, 'S'),
            $escolha('gerarBlocoH', 'Gerar bloco H', $simNao, 'N'),
            array('id' => 'dataBlocoH', 'rotulo' => 'Data do bloco H', 'tipo' => 'data'),
            $escolha('tipoCusto', 'Custo do bloco H', array('1' => 'Custo última compra', '2' => 'Custo médio', '3' => 'Custo manual'), '1'),
            $escolha('gerarBlocoG', 'Gerar bloco G', $simNao, 'N'),
            $escolha('gerarBlocoEDetalhado', 'Gerar bloco E detalhado', $simNao, 'N'),
        );
        if ($contexto->configuracao('SeparaProdutoPorEmpresa') === 'S') {
            $campos[] = $escolha('apenasProdutoEmpresa', 'Apenas produtos da empresa', $simNao, 'N');
        }
        return array(array(
            'nome' => self::GERAR,
            'rotulo' => 'Gerar arquivo',
            'permissao' => self::PERMISSAO,
            'arquivo' => true,
            'descricao' => 'Gera o arquivo do SPED Fiscal do período para o validador da Receita.',
            'campos' => $campos,
        ), array(
            'nome' => self::BAIXAR,
            'rotulo' => 'Baixar ativos do CIAP',
            'permissao' => self::PERMISSAO,
            'perigo' => true,
            'descricao' => 'Dá baixa nos ativos que chegaram à última parcela do crédito de ICMS.',
        ));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if (!in_array($nome, array(self::GERAR, self::BAIXAR), true)) {
            return null;
        }
        if ($contexto->banco === null) {
            return self::semLeitura();
        }
        if ($nome === self::BAIXAR) {
            return self::baixar($contexto, $contexto->banco, ($dados['confirmado'] ?? '') === 'S');
        }
        $pedido = $erros = array();
        foreach ($this->comandos($contexto, null)[0]['campos'] as $campo) {
            $id = $campo['id'];
            $valor = trim((string) ($dados[$id] ?? $campo['valor'] ?? ''));
            if ($campo['tipo'] === 'data' && $valor !== '') {
                $valor = Validacao::dataIso($valor);
                if ($valor === null) {
                    $erros[$id] = 'A data não existe.';
                }
            } elseif ($campo['tipo'] === 'escolha' && !isset($campo['opcoes'][$valor])) {
                $erros[$id] = 'Escolha uma das opções.';
            }
            $pedido[$id] = (string) $valor;
            if ($pedido[$id] === '' && ($campo['obrigatorio'] ?? false)) {
                $erros[$id] ??= 'Preencha ' . $campo['rotulo'] . '.';
            }
        }
        if (!isset($erros['dataInicial']) && !isset($erros['dataFinal']) && $pedido['dataFinal'] < $pedido['dataInicial']) {
            $erros['dataFinal'] = 'A data final é antes da inicial.';
        }
        if ($pedido['tipoEscrituracao'] === '1' && $pedido['numeroRecibo'] === '') {
            $erros['numeroRecibo'] = 'Para uma retificação, informe o número do recibo.';
        }
        if ($erros !== array()) {
            return array('ok' => false, 'erros' => $erros);
        }
        return self::gerar($contexto, $pedido, ($dados['confirmado'] ?? '') === 'S');
    }

    private static function gerar(Contexto $contexto, array $pedido, bool $confirmado): array
    {
        $arquivo = new Arquivo($contexto->banco, $contexto->empresa, $contexto->configuracoes, $pedido);
        try {
            $cnpj = $arquivo->ler('SELECT C004_Cnpj FROM C004 WHERE C004_Id = ?', array($contexto->empresa))[0]['C004_Cnpj'] ?? '';
            $conteudo = $arquivo->gerar();
        } catch (LeituraFalhou) {
            return self::semLeitura();
        }
        $pendencias = $arquivo->pendencias;
        if ($pendencias !== array() && !$confirmado) {
            return array('ok' => false, 'confirmar' => implode(' ', $pendencias) . ' Gerar o arquivo mesmo assim?');
        }
        return array('ok' => true, 'chave' => '', 'mensagem' => 'Arquivo gerado.', 'arquivo' => array(
            // form.php:293 e fiscal.php:124.
            'nome' => 'FISCAL_' . Texto::codigo($cnpj) . '_' . $pedido['dataInicial'] . '_' . $pedido['dataFinal'] . '.txt',
            'tipo' => 'text/plain',
            'conteudo' => $conteudo,
        ));
    }

    /** A baixa que o Hardness tentava ao gerar, com mysqli_query sem a conexão (fiscal.php:371-377). */
    private static function baixar(Contexto $contexto, Conexao $banco, bool $confirmado): array
    {
        if ($confirmado && !$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::SEM_BAIXA);
        }
        try {
            $ativos = Ciap::terminados(new Arquivo($banco, $contexto->empresa, $contexto->configuracoes, array()), $confirmado);
        } catch (LeituraFalhou) {
            if ($confirmado) {
                $banco->desfazer();
            }
            return array('ok' => false, 'geral' => 'Não foi possível ler os ativos do CIAP.');
        }
        if ($ativos === array()) {
            if ($confirmado) {
                $banco->desfazer();
            }
            return array('ok' => false, 'geral' => 'Nenhum ativo do CIAP chegou à última parcela.');
        }
        $quantos = count($ativos);
        if (!$confirmado) {
            $nomes = array_map(static fn (array $ativo): string => Ciap::bem($ativo) . ' (' . $ativo['parcelas'] . ' parcelas desde ' . substr((string) $ativo['inicio'], 5, 2) . '/' . substr((string) $ativo['inicio'], 0, 4) . ')', array_slice($ativos, 0, self::NA_PERGUNTA));
            return array('ok' => false, 'confirmar' => 'Baixar ' . ($quantos === 1 ? '1 ativo' : $quantos . ' ativos') . ' do CIAP? ' . implode(', ', $nomes) . ($quantos > self::NA_PERGUNTA ? ' e mais ' . ($quantos - self::NA_PERGUNTA) : '')
                . '. O ativo baixado sai do bloco G: gere antes o arquivo do período da última parcela.');
        }
        $hoje = $ativos[0]['hoje'];
        $ids = array_column($ativos, 'id');
        $sql = "UPDATE T316 SET T316_Flag_Ativo_Baixado = 'S', T316_Data_Fim_Apropriacao_Credito = ? WHERE T316_Id IN (" . implode(', ', array_fill(0, $quantos, '?')) . ')';
        if ($banco->executar($sql, array($hoje, ...$ids)) === false || !$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::SEM_BAIXA);
        }
        // Como a gravação do formulário: a T162 pode ser MyISAM, e só o que foi gravado é auditado.
        foreach ($ativos as $ativo) {
            $auditoria = Auditoria::sql('U', 'T316', (string) $ativo['id'], array('T316_Flag_Ativo_Baixado' => array('N', 'S'), 'T316_Data_Fim_Apropriacao_Credito' => array($ativo['fim'], $hoje)), 'baixar ativo do CIAP', $contexto->usuario, $contexto->ip);
            if ($auditoria !== '') {
                $banco->executar($auditoria);
            }
        }
        return array('ok' => true, 'chave' => '', 'mensagem' => $quantos === 1 ? '1 ativo baixado.' : $quantos . ' ativos baixados.');
    }

    private static function semLeitura(): array
    {
        return array('ok' => false, 'geral' => 'Não foi possível ler os dados do período.');
    }
}
