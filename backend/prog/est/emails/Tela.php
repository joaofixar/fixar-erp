<?php

namespace Fx\Prog\Est\Emails;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Grade\Celula;
use Fx\Framework\Tela\Base;

/**
 * A caixa de e-mails do usuário (etc006TabLeitura), também na faixa do S.R.M.: os enviados, a lixeira e a leitura
 * de cada um. Recebidos, spam e os comandos deles só existem com recebimentoEmail = S
 * (src/hardness3/prog/etc/etc006/tab.php:24-27).
 *
 *  GET  consulta/leitura/?id=   cabeçalho, corpo, aviso de corpo indisponível e anexos, sem marcar;
 *  POST comando/abrir/          chave: a mesma leitura, com o corpo que falta buscado no servidor, e a mensagem fica lida;
 *  POST comando/anexo/          chave e anexo (o id em anexos): o arquivo gravado, ou o do servidor;
 *  POST comando/lidas/, naolidas/, lixeira/ e restaurar/   chaves: as mensagens marcadas na lista;
 *  POST comando/buscar/         as mensagens novas do servidor;
 *  POST comando/apagarspam/     chaves: apaga de vez o spam marcado;
 *  POST comando/novo/           para, cc, assunto, mensagem: e-mail novo pela caixa do usuário;
 *  POST comando/responder/      chaves (uma só) e os mesmos campos; em branco, o padrão da resposta.
 */
final class Tela extends Base
{
    public const ABAS = array('recebidos' => 'Recebidos', 'spam' => 'Spam', 'lixeira' => 'Lixeira');

    public function permissao(): ?int
    {
        // Vendas > Emails (backend/menu/entradas.php) e srm001/tab.php:63-65.
        return 13;
    }

    public function nome(): string
    {
        return 'Enviados';
    }

    public function titulo(): string
    {
        return 'E-mail';
    }

    public function abasDaLista(): array
    {
        return self::ABAS;
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return !$this->abaLigada($nome, $contexto) ? null : match ($nome) {
            'recebidos' => Grade::recebidos($contexto, spam: false),
            'spam' => Grade::recebidos($contexto, spam: true),
            'lixeira' => Grade::lixeira($contexto),
            default => null,
        };
    }

    public function abaLigada(string $nome, Contexto $contexto): bool
    {
        return !in_array($nome, array('recebidos', 'spam'), true) || Recebimento::ligado($contexto);
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        return $nome === 'leitura' ? Leitura::doUsuario($contexto, $dados) : null;
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        $comandos = array(
            ...(in_array($aba, array('recebidos', 'spam'), true) ? array(Recebimento::comando()) : array()),
            // No spam não se escreve (etc006/grid.php:379).
            ...($aba === 'spam' ? array() : Escrita::comandos($contexto)),
            array('nome' => 'lidas', 'rotulo' => 'Marcar como lidas', 'onde' => 'selecao'),
            array('nome' => 'naolidas', 'rotulo' => 'Marcar como não lidas', 'onde' => 'selecao'),
        );
        if ($aba === 'spam') {
            $comandos[] = array('nome' => 'apagarspam', 'rotulo' => 'Apagar spam', 'onde' => 'selecao', 'perigo' => true, 'descricao' => 'Os e-mails marcados saem de vez, sem passar pela lixeira.');
        } elseif ($aba === 'lixeira') {
            $comandos[] = array('nome' => 'restaurar', 'rotulo' => 'Restaurar', 'onde' => 'selecao');
        } else {
            $comandos[] = array('nome' => 'lixeira', 'rotulo' => 'Mandar para a lixeira', 'onde' => 'selecao', 'perigo' => true);
        }
        return $comandos;
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        $chave = is_string($dados['chave'] ?? null) ? $dados['chave'] : '';
        return match ($nome) {
            'abrir' => Leitura::abrir($contexto, $chave),
            'anexo' => Leitura::anexo($contexto, $chave, is_string($dados['anexo'] ?? null) ? $dados['anexo'] : ''),
            'novo' => Escrita::novo($contexto, $dados),
            'responder' => Escrita::responder($contexto, $dados),
            'buscar' => Recebimento::ligado($contexto) ? Recebimento::buscar($contexto) : null,
            'apagarspam' => Recebimento::ligado($contexto) ? Marcacao::apagarSpam($contexto, $dados['chaves'] ?? null) : null,
            default => Marcacao::aplicar($contexto, $nome, $dados['chaves'] ?? null),
        };
    }

    /** A mensagem em texto. Não marca como lido: andar na lista não é abrir. */
    public function inspetor(Contexto $contexto, string $chave, string $aba): ?array
    {
        $email = Leitura::doUsuario($contexto, array('id' => $chave))['email'] ?? null;
        if ($email === null) {
            return null;
        }
        $secao = static fn (string $titulo, array $valores): array => array('titulo' => $titulo, 'linhas' => array_map(
            static fn (string $rotulo, string $valor): array => array('rotulo' => $rotulo, 'valor' => $valor),
            array_map('strval', array_keys($valores)),
            array_values($valores)
        ));
        $secoes = array($secao('Mensagem', array_filter(array(
            'De' => $email['de'], 'Para' => $email['para'], 'Cc' => $email['cc'], 'Cco' => $email['cco'], 'Data' => Celula::texto(array('colunaValor' => 'data'), $email), 'Documento' => $email['documento'],
        ), static fn (string $valor): bool => $valor !== '')));
        if ($email['anexos'] !== array()) {
            $nomes = array_column($email['anexos'], 'nome');
            $secoes[] = $secao('Anexos', array_combine(range(1, count($nomes)), $nomes));
        }
        $linhas = $email['aviso'] !== '' ? array($email['aviso']) : Leitura::linhas($email['corpo']);
        return array('secoes' => $secoes, 'tabelas' => array(array(
            'id' => 'conteudo', 'titulo' => 'Conteúdo', 'colunas' => array(array('rotulo' => 'Mensagem')),
            'linhas' => array_map(static fn (string $linha): array => array($linha), $linhas),
        )));
    }
}
