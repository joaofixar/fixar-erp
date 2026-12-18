<?php

namespace Fx\Prog\Fin\Serasa;

use Fx\Dominio\Financeiro\SerasaRelato;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Json\Desenho;
use Fx\Framework\Tela\Base;

/**
 * Serasa - Relato no desktop novo (fin001ContentSerasaRelato, C029 178): tela livre com a Remessa
 * normal (fin001FormSerasaRelatoNormal), que entrega o arquivo do Relato para subir no portal.
 */
final class Tela extends Base
{
    public const PERMISSAO = 178;
    public const REMESSA = 'remessaNormal';

    public function permissao(): ?int
    {
        return self::PERMISSAO;
    }

    public function nome(): string
    {
        return 'Serasa - Relato';
    }

    public function titulo(): string
    {
        return 'Serasa - Relato';
    }

    public function tituloEditar(): string
    {
        return 'Serasa - Relato';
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

    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        return array(array(
            'nome' => self::REMESSA,
            'rotulo' => 'Remessa normal',
            'permissao' => self::PERMISSAO,
            'arquivo' => true,
            'descricao' => 'Gera o arquivo de remessa normal do Relato para subir no portal do Serasa.',
            'campos' => array(
                array('id' => 'periodo', 'rotulo' => 'Periodicidade', 'tipo' => 'escolha', 'opcoes' => SerasaRelato::PERIODICIDADES, 'valor' => 'M', 'obrigatorio' => true),
                array('id' => 'dataInicio', 'rotulo' => 'Data início', 'tipo' => 'data', 'obrigatorio' => true),
                array('id' => 'dataFim', 'rotulo' => 'Data fim', 'tipo' => 'data', 'obrigatorio' => true),
            ),
        ));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return $nome === self::REMESSA ? self::remessa($contexto, $dados) : null;
    }

    private static function remessa(Contexto $contexto, array $dados): array
    {
        $periodo = (string) ($dados['periodo'] ?? '');
        $inicio = Validacao::dataIso((string) ($dados['dataInicio'] ?? ''));
        $fim = Validacao::dataIso((string) ($dados['dataFim'] ?? ''));
        $erros = array();
        if (!isset(SerasaRelato::PERIODICIDADES[$periodo])) {
            $erros['periodo'] = 'Escolha a periodicidade.';
        }
        if ($inicio === null) {
            $erros['dataInicio'] = 'Informe a data de início.';
        }
        if ($fim === null) {
            $erros['dataFim'] = 'Informe a data de fim.';
        } elseif ($inicio !== null && $fim < $inicio) {
            $erros['dataFim'] = 'A data de fim é antes da de início.';
        }
        if ($erros !== array()) {
            return array('ok' => false, 'erros' => $erros);
        }
        if ($contexto->banco === null) {
            return array('ok' => false, 'geral' => 'Não foi possível ler os títulos do período.');
        }
        $arquivo = SerasaRelato::remessaNormal($contexto->banco, (string) $contexto->empresa, (string) $inicio, (string) $fim, $periodo);
        if (is_array($arquivo)) {
            return array('ok' => false, 'geral' => $arquivo['erro']);
        }
        // O nome do legado (form.php:2777): o gCorrigeDataInverte já devolve aaaa-mm-dd, sem barra a tirar.
        return array('ok' => true, 'chave' => '', 'mensagem' => 'Arquivo gerado.', 'arquivo' => array(
            'nome' => $inicio . '-' . $fim . '-' . $periodo . '.txt',
            'tipo' => 'text/plain',
            'conteudo' => $arquivo,
        ));
    }
}
