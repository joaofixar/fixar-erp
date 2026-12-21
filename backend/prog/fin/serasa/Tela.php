<?php

namespace Fx\Prog\Fin\Serasa;

use Fx\Dominio\Financeiro\SerasaRelato;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Json\Desenho;
use Fx\Framework\Tela\Base;

/**
 * Serasa - Relato no desktop novo (fin001ContentSerasaRelato, C029 178): tela livre com a Remessa
 * normal (fin001FormSerasaRelatoNormal), que entrega o arquivo do Relato para subir no portal, e a
 * Conciliação (fin001FormSerasaRelatoConciliacao), que responde ao arquivo que o Serasa devolve.
 */
final class Tela extends Base
{
    public const PERMISSAO = 178;
    public const REMESSA = 'remessaNormal';
    public const CONCILIACAO = 'conciliacao';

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
        ), array(
            'nome' => self::CONCILIACAO,
            'rotulo' => 'Conciliação',
            'permissao' => self::PERMISSAO,
            'arquivo' => true,
            'descricao' => 'Recebe o arquivo de conciliação do Serasa e devolve a resposta com as datas de pagamento da base.',
            'campos' => array(
                array('id' => 'arquivo', 'rotulo' => 'Arquivo de conciliação', 'tipo' => 'arquivo'),
            ),
        ));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return match ($nome) {
            self::REMESSA => self::remessa($contexto, $dados),
            self::CONCILIACAO => self::conciliacao($contexto, $dados),
            default => null,
        };
    }

    private static function conciliacao(Contexto $contexto, array $dados): array
    {
        $enviado = $dados['arquivo'] ?? null;
        $origem = is_array($enviado) ? (string) ($enviado['origem'] ?? '') : '';
        $conteudo = $origem !== '' && is_file($origem) && filesize($origem) <= 10 * 1024 * 1024 ? file_get_contents($origem) : false;
        if ($conteudo === false || trim($conteudo) === '') {
            return array('ok' => false, 'erros' => array('arquivo' => 'Envie o arquivo de conciliação do Serasa (até 10 MB).'));
        }
        if ($contexto->banco === null) {
            return array('ok' => false, 'geral' => 'Não foi possível ler os títulos da conciliação.');
        }
        $resposta = SerasaRelato::conciliacao($contexto->banco, $conteudo);
        if (is_array($resposta)) {
            return array('ok' => false, 'geral' => $resposta['erro']);
        }
        // O nome do legado (form.php:2869).
        return array('ok' => true, 'chave' => '', 'mensagem' => 'Arquivo gerado.', 'arquivo' => array(
            'nome' => 'CONCILIADO-' . basename((string) ($enviado['nome'] ?? 'conciliacao.txt')),
            'tipo' => 'text/plain',
            'conteudo' => $resposta,
        ));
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
