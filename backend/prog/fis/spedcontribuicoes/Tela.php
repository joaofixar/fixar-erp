<?php

namespace Fx\Prog\Fis\Spedcontribuicoes;

use Fx\Dominio\Fiscal\SpedContribuicoes\Arquivo;
use Fx\Dominio\Fiscal\SpedFiscal\LeituraFalhou;
use Fx\Dominio\Fiscal\SpedFiscal\Pedido;
use Fx\Framework\Contexto;
use Fx\Framework\Json\Desenho;
use Fx\Framework\Tela\Base;

/**
 * Fiscal > SPED Contribuições (fis011FormSpedContribuicoes, prog/fis/fis011/form.php): tela livre com o comando
 * que gera o arquivo de PIS e COFINS do período. As pendências voltam como pergunta; confirmando, o arquivo vem.
 * Em construção: faltam os blocos de Arquivo::BLOCOS_QUE_FALTAM. O menu ainda abre a do Hardness.
 */
final class Tela extends Base
{
    // backend/menu/entradas.php: Fiscal > SPED Contribuições.
    public const PERMISSAO = 160;
    public const GERAR = 'gerar';

    public function permissao(): ?int
    {
        return self::PERMISSAO;
    }

    public function titulo(): string
    {
        return 'SPED Contribuições';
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

    /** form.php:47-76, com as opções e os valores de partida do Hardness. */
    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        $opcoes = static fn (string $sql): array => array_column($contexto->banco?->consultar($sql) ?: array(), 'nome', 'id');
        $escolha = static fn (string $id, string $rotulo, array $opcoes, string $valor): array => array('id' => $id, 'rotulo' => $rotulo, 'tipo' => 'escolha', 'opcoes' => $opcoes, 'valor' => $valor);
        return array(array(
            'nome' => self::GERAR,
            'rotulo' => 'Gerar arquivo',
            'permissao' => self::PERMISSAO,
            'arquivo' => true,
            'descricao' => 'Gera o arquivo do SPED Contribuições do período para o validador da Receita.',
            'campos' => array(
                array('id' => 'dataInicial', 'rotulo' => 'Data inicial', 'tipo' => 'data', 'obrigatorio' => true),
                array('id' => 'dataFinal', 'rotulo' => 'Data final', 'tipo' => 'data', 'obrigatorio' => true),
                $escolha('tipoEscrituracao', 'Tipo de escrituração', array('0' => 'Original', '1' => 'Retificadora'), '0'),
                array('id' => 'numeroRecibo', 'rotulo' => 'Nº do recibo (retificadora)', 'tipo' => 'texto'),
                $escolha('situacaoEspecial', 'Situação especial', array('' => 'Nenhuma', '0' => 'Abertura', '1' => 'Cisão', '2' => 'Fusão', '3' => 'Incorporação', '4' => 'Encerramento'), ''),
                $escolha('contador', 'Contador', array('' => '') + $opcoes('SELECT C007_Id AS id, C007_Nome AS nome FROM C007 ORDER BY C007_Nome'), '') + array('obrigatorio' => true),
                $escolha('matriz', 'Matriz', $opcoes('SELECT C004_Id AS id, C004_Nome_Abreviado AS nome FROM C004 ORDER BY C004_Id'), (string) $contexto->empresa) + array('obrigatorio' => true),
            ),
        ));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== self::GERAR) {
            return null;
        }
        $semLeitura = array('ok' => false, 'geral' => 'Não foi possível ler os dados do período.');
        if ($contexto->banco === null) {
            return $semLeitura;
        }
        [$pedido, $erros] = Pedido::ler($this->comandos($contexto, null)[0]['campos'], $dados);
        if ($erros !== array()) {
            return array('ok' => false, 'erros' => $erros);
        }
        $arquivo = new Arquivo($contexto->banco, (int) $pedido['matriz'], $contexto->configuracoes, $pedido);
        try {
            $conteudo = $arquivo->gerar();
        } catch (LeituraFalhou) {
            return $semLeitura;
        }
        $pendencias = $arquivo->pendencias;
        if (Arquivo::BLOCOS_QUE_FALTAM !== array()) {
            array_unshift($pendencias, 'Esta tela ainda não gera os blocos ' . preg_replace('/, (\w)$/', ' e $1', implode(', ', Arquivo::BLOCOS_QUE_FALTAM)) . ': para entregar, use a do Hardness.');
        }
        if ($pendencias !== array() && ($dados['confirmado'] ?? '') !== 'S') {
            return array('ok' => false, 'confirmar' => implode(' ', array_unique($pendencias)) . ' Gerar o arquivo mesmo assim?');
        }
        return array('ok' => true, 'chave' => '', 'mensagem' => 'Arquivo gerado.', 'arquivo' => array(
            // contribuicoes.php:94-97. O Hardness usa o CNPJ da empresa da sessão mesmo com outra matriz.
            'nome' => 'EFDCONTRIBUICOES_' . $arquivo->cnpj . '_' . $pedido['dataInicial'] . '_' . $pedido['dataFinal'] . '.txt',
            'tipo' => 'text/plain',
            'conteudo' => $conteudo,
        ));
    }
}
