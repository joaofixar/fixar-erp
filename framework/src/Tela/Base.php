<?php

namespace Fx\Framework\Tela;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Pedido;

/**
 * Tela.php de backend/prog/{modulo}/{tela}/: o que a tela é. O motor descobre a classe pela rota
 * /fx/{modulo}/{tela}/ e lê Grade.php, Formulario.php e Regras.php da mesma pasta.
 */
abstract class Base
{
    public const SEM_PERMISSAO = 'Você não possui permissão para gravar neste cadastro.';

    /**
     * C029 da entrada do menu (menu.php: [N]); quem não a tem não grava.
     * null: a tela não tem entrada própria e Regras::recusa decide sozinha.
     */
    abstract public function permissao(): ?int;

    /** Título da janela de inclusão. */
    abstract public function titulo(): string;

    public function tituloEditar(): string
    {
        return $this->titulo();
    }

    /** Como a tela se chama no menu e na aba, no termo do GLOSSARY.md. */
    public function nome(): string
    {
        return $this->titulo();
    }

    /** @return array{0: int, 1: int} largura e altura da janela de inclusão */
    public function tamanho(): array
    {
        return array(930, 583);
    }

    /** @return array{0: int, 1: int} */
    public function tamanhoEditar(): array
    {
        return $this->tamanho();
    }

    /** A Grade.php da pasta, com os botões de incluir e o clique na linha que abrem o formulário. */
    public function grade(Contexto $contexto): ?Definicao
    {
        $definicao = $this->parte('Grade', $contexto);
        if ($definicao === null) {
            return null;
        }
        $definicao->comandos = array(
            array(
                'acao' => 'abrir',
                'quando' => 'incluir',
                'titulo' => $this->titulo(),
                'rota' => $this->rota() . 'form/',
                'tamanho' => $this->tamanho(),
            ),
            array(
                'acao' => 'abrir',
                'quando' => 'clique',
                'titulo' => $this->tituloEditar(),
                'rota' => $this->rota() . 'form/',
                'tamanho' => $this->tamanhoEditar(),
            ),
        );
        return $definicao;
    }

    /** O Formulario.php da pasta, travado pela C029 da tela e pelas Regras; gravar fecha e atualiza a grade. */
    public function formulario(Contexto $contexto): ?Definicao
    {
        $definicao = $this->parte('Formulario', $contexto);
        if ($definicao === null) {
            return null;
        }
        $permissao = $this->permissao();
        $regras = $this->regras();
        $definicao->travar = static function (Contexto $contexto, Pedido $pedido) use ($permissao, $regras): ?string {
            if ($permissao !== null && !$contexto->pode($permissao)) {
                return self::SEM_PERMISSAO;
            }
            return $regras->recusa($contexto, $pedido);
        };
        $definicao->comandos = array(
            array('acao' => 'fechar'),
            array('acao' => 'atualizar', 'alvo' => 'pai'),
        );
        return $definicao;
    }

    /**
     * As outras listas da tela, em abas ao lado da principal (o tab.php do legado): nome => título.
     * Cada uma vem de gradeDaAba() e se pede em GET lista/{nome}/. Vazio = só a lista principal.
     *
     * @return array<string, string>
     */
    public function abasDaLista(): array
    {
        return array();
    }

    /**
     * Listas de outra tela presas ao registro desta (Contatos e Endereços na ficha do cliente):
     * nome => [rotulo, tela 'modulo/tela', coluna da filha que guarda a chave deste registro].
     * Cada uma responde em filha/{nome}/{chave}/, com a lista, o formulário e os comandos da filha
     * (Tela\Filha). Vazio = a ficha não tem listas.
     * edicao (opcional): 'janela', o padrão, abre o registro filho numa janela; 'aoLado' põe o
     * formulário ao lado da lista e o esvazia depois de gravar, para o próximo (os itens do pedido).
     *
     * @return array<string, array{rotulo: string, tela: string, coluna: string, edicao?: string}>
     */
    public function filhas(): array
    {
        return array();
    }

    /** A lista da aba $nome; null = a tela não tem essa aba. */
    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return null;
    }

    /**
     * Abas da janela de edição (o tab.php do legado), como comando 'abas'.
     * shortcut: só lista; a aba filha ainda abre a tela do legado.
     */
    public function abas(?string $acaoId, Contexto $contexto): array
    {
        return array();
    }

    /**
     * Quem desenha a tela: 'html' é o fragmento do motor dentro da janela do Hardness; 'react' é a
     * tela do desktop novo, que pede os dados em JSON pela mesma rota (docs/adr/0020); 'livre' é a
     * tela do desktop novo com desenho próprio (frontend/src/desktop/telas/{modulo}/{tela}.tsx),
     * sem Grade nem Formulario: ela fala só por consulta() e comando() (docs/adr/0019).
     */
    public function desenho(): string
    {
        return 'html';
    }

    /**
     * Como a edição abre no desktop novo: 'janela' sobre a lista, ou 'ficha' em aba própria.
     */
    public function edicao(): string
    {
        return 'janela';
    }

    /**
     * O cabeçalho da ficha de um registro: array('titulo' => ..., 'resumo' => lista de
     * array('rotulo' => ..., 'valor' => ...), 'selos' => lista de textos). Vazio = sem cabeçalho.
     */
    public function cabecalho(Contexto $contexto, array $valores, ?string $acaoId): array
    {
        return array();
    }

    /**
     * Pergunta que a tela responde sem gravar (GET consulta/{nome}/), como conferir um CNPJ ao sair
     * do campo. null = a tela não conhece a pergunta (404); array('erro' => texto) = não conseguiu
     * responder (500).
     */
    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        return null;
    }

    /**
     * Os comandos da barra da ficha de um registro já gravado ($acaoId). Cada um:
     * array('nome' => ..., 'rotulo' => ..., 'permissao' => C029 ou null, 'perigo' => bool,
     * 'campos' => lista de array('id' => ..., 'rotulo' => ..., 'tipo' => ...)). Os campos são
     * pedidos numa janela antes do envio. Quem executa é comando(), que confere tudo de novo.
     */
    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        return array();
    }

    /**
     * Os comandos da barra da lista ($aba vazia) ou de uma aba dela, no formato de comandos(), mais
     * 'onde': 'lista' age sem registro; 'selecao' age sobre as linhas marcadas, que chegam a
     * comando() em $dados['chaves'] já conferidas (a C029 do comando e Regras::pertence de cada uma).
     */
    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array();
    }

    /**
     * Ação que grava fora do formulário (POST comando/{nome}/), como reativar um cadastro.
     * null = a tela não conhece a ação.
     */
    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return null;
    }

    /**
     * A ficha tem o comando Excluir, que apaga o registro de verdade (Servico\Exclusao). Por
     * padrão nenhuma tela exclui; a que exclui diz aqui.
     */
    public function exclui(): bool
    {
        return false;
    }

    public function regras(): Regras
    {
        $classe = $this->vizinha('Regras');
        return class_exists($classe) && is_subclass_of($classe, Regras::class) ? new $classe() : new Regras();
    }

    /** /fx/{modulo}/{tela}/, tirado do namespace Fx\Prog\{Modulo}\{Tela}. */
    public function rota(): string
    {
        $partes = explode('\\', static::class);
        $quantas = count($partes);
        return '/fx/' . strtolower($partes[$quantas - 3]) . '/' . strtolower($partes[$quantas - 2]) . '/';
    }

    private function parte(string $nome, Contexto $contexto): ?Definicao
    {
        $classe = $this->vizinha($nome);
        if (!class_exists($classe) || !is_subclass_of($classe, Parte::class)) {
            return null;
        }
        return (new $classe())->definicao($contexto);
    }

    private function vizinha(string $nome): string
    {
        return substr(static::class, 0, (int) strrpos(static::class, '\\')) . '\\' . $nome;
    }
}
