<?php

namespace Fx\Prog\Fis\Spedfiscal;

use Fx\Dominio\Fiscal\SpedFiscal\Arquivo;
use Fx\Dominio\Fiscal\SpedFiscal\LeituraFalhou;
use Fx\Dominio\Fiscal\SpedFiscal\Texto;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Json\Desenho;
use Fx\Framework\Tela\Base;

/**
 * Fiscal > SPED Fiscal (fis011FormSpedFiscal, prog/fis/fis011/form.php): tela livre com o comando que gera o
 * arquivo do período. As pendências de cadastro voltam como pergunta; confirmando, o arquivo vem.
 *
 * Em construção: faltam os blocos de Arquivo::BLOCOS_QUE_FALTAM. O menu ainda abre a do Hardness.
 */
final class Tela extends Base
{
    // backend/menu/entradas.php: Fiscal > SPED Fiscal.
    public const PERMISSAO = 174;
    public const GERAR = 'gerar';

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
        ));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== self::GERAR) {
            return null;
        }
        if ($contexto->banco === null) {
            return self::semLeitura();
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
        if (Arquivo::BLOCOS_QUE_FALTAM !== array()) {
            array_unshift($pendencias, 'Esta tela ainda não gera os blocos ' . implode(', ', Arquivo::BLOCOS_QUE_FALTAM) . ': para entregar, use a do Hardness.');
        }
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

    private static function semLeitura(): array
    {
        return array('ok' => false, 'geral' => 'Não foi possível ler os dados do período.');
    }
}
