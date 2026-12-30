<?php

namespace Fx\Framework\Tela;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Grade\Procura;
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

    /**
     * Outras C029 que a rota também exige, além de permissao(). A aba da bancada do C.R.M.
     * pede a 104 da janela e a C029 da aba (crm001/tab.php).
     *
     * @return list<int>
     */
    public function tambemExige(): array
    {
        return array();
    }

    /**
     * C029 em que basta uma, além de permissao() e tambemExige(). A Tabela Preço do C.R.M.
     * aparece com orçamentos, pedidos ou a 200 (crm001/tab.php:120-122).
     *
     * @return list<int>
     */
    public function ouExige(): array
    {
        return array();
    }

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

    /** @return array{0: int, 1: int} largura e altura da janela de edição (a largura vai no JSON) */
    public function tamanho(): array
    {
        return array(930, 583);
    }

    /** A Grade.php da pasta. */
    public function grade(Contexto $contexto): ?Definicao
    {
        return $this->parte('Grade', $contexto);
    }

    /** O Formulario.php da pasta, travado pela C029 da tela e pelas Regras. */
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
        return $definicao;
    }

    /**
     * As outras listas da tela, em abas ao lado da principal (o tab.php do legado): nome => título.
     * Cada uma vem de gradeDaAba() e se pede em GET lista/{nome}/. Vazio = só a lista principal.
     * A aba que é outra tela vem como ['rotulo' => ..., 'tela' => 'modulo/tela']: o desktop abre a
     * rota dela, e quem não tem a C029 de lá não vê a aba. Com 'tela' => [rotas], a aba abre a
     * primeira que a pessoa pode abrir (o item do legado que aparece com a C029 94 ou 95).
     *
     * @return array<string, string|array{rotulo: string, tela: string|list<string>}>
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
     * vinculo (no lugar de coluna): o SQL que recorta a filha pelo pai, com {pai} no lugar da chave,
     * quando a ligação não é uma coluna (os itens das cotações do mesmo grupo). Sem coluna, a filha
     * não grava a chave do pai: a tela dela recusa incluir.
     *
     * @return array<string, array{rotulo: string, tela: string, coluna?: string, vinculo?: string, edicao?: string}>
     */
    public function filhas(): array
    {
        return array();
    }

    /**
     * A configuração da empresa (C031) liga a tela? Desligada, a rota dela responde 404 e a aba que
     * aponta para ela some, como o legado que nem monta a aba (srm001/tab.php:132-150).
     */
    public function ligada(Contexto $contexto): bool
    {
        return true;
    }

    /** A configuração da empresa mostra a aba $nome de abasDaLista()? Desligada, ela some; gradeDaAba() a recusa. */
    public function abaLigada(string $nome, Contexto $contexto): bool
    {
        return true;
    }

    /** Segundos que cada consulta da tela pode levar no banco; 0 é sem limite. Passou, a lista pede um filtro menor. */
    public function tempoLimite(): int
    {
        return 0;
    }

    /** A lista da aba $nome; null = a tela não tem essa aba. */
    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return null;
    }

    /**
     * Quem desenha a tela no desktop novo: 'react' a desenha pela Grade e pelo Formulario, que ela
     * pede em JSON pela mesma rota (docs/adr/0020); 'livre' tem desenho próprio
     * (frontend/src/desktop/livres/{modulo}/{tela}.tsx), sem Grade nem Formulario: ela fala só por
     * consulta() e comando() (docs/adr/0019).
     */
    public function desenho(): string
    {
        return 'react';
    }

    /**
     * O registro em que a tela abre, sem lista: a ficha de quem está na sessão (a janela do
     * usuário, cad/usuario). Com ele, a lista responde só esse registro, e a tela não inclui nem abre outro.
     * null: a tela tem lista, como as outras.
     */
    public function registro(Contexto $contexto): ?string
    {
        return null;
    }

    /**
     * A chave do registro que o número digitado no Ir para aponta ("VEN 174688", ADR 0048), na lista
     * $aba ('' = a principal). null: não existe, ou a pessoa não o veria na lista. O padrão procura a
     * chave na própria grade, com o recorte dela (empresa, fila, carteira do vendedor), e confere
     * Regras::pertence. A tela cujo número não é a chave (a duplicata do título) sobrescreve.
     */
    public function registroDoNumero(Contexto $contexto, string $numero, string $aba): ?string
    {
        $grade = $aba === '' ? $this->grade($contexto) : $this->gradeDaAba($aba, $contexto);
        $chave = $grade === null ? null : Procura::chave($contexto, $grade, $numero);
        return $chave !== null && $this->regras()->pertence($contexto, $chave) ? $chave : null;
    }

    /**
     * O que o inspetor da bancada mostra do registro $chave da lista $aba (ADR 0049), quando a tela
     * quer mais do que o padrão (o cabeçalho com os valores do formulário e as filhas). O formato é
     * o do cabeçalho: array('cabecalho' => array('titulo', 'resumo', 'selos')). null = o padrão.
     * O registro já foi conferido (Base::registroDoNumero).
     */
    public function inspetor(Contexto $contexto, string $chave, string $aba): ?array
    {
        return null;
    }

    /**
     * A faixa de indicadores acima da lista $aba (modelo F, ADR 0053): uma célula por indicador,
     * array('rotulo', 'quantidade' => int, 'soma' => '58.230,75', 'tom' => 'perigo', 'aba' => 'vencidos').
     * aba: a lista que o clique abre. Vazio: a lista mostra a contagem por status, se tiver.
     * Respeita o recorte da grade (empresa, carteira do vendedor).
     *
     * @return list<array{rotulo: string, quantidade: int, soma?: string, tom?: string, aba?: string}>
     */
    public function indicadores(Contexto $contexto, string $aba): array
    {
        return array();
    }

    /**
     * Como a edição abre no desktop novo: 'janela' sobre a lista, 'ficha' em aba própria, ou
     * 'livre', a janela sobre a lista com desenho próprio (a janela livre de docs/adr/0019):
     * o corpo vem de frontend/src/desktop/livres/{modulo}/{tela}.tsx, registrado pela rota,
     * e fala por consulta() e comando(), sem o Formulario.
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
     * 'campos' => lista de array('id' => ..., 'rotulo' => ..., 'tipo' => ...), com 'valor' inicial,
     * 'opcoes' (valor => rótulo) na escolha, 'busca' (modulo/tela), 'obrigatorio' e 'segredo' se preciso). Os
     * campos são pedidos numa janela antes do envio. Quem executa é comando(), que confere tudo de novo.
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
     * A lista tem o botão Incluir. Uma fila (as análises comerciais) não inclui nada: some o
     * botão, em vez de ficar desabilitado. A recusa de Regras continua valendo no servidor.
     */
    public function inclui(): bool
    {
        return true;
    }

    /**
     * O registro que não se grava (Regras::recusa) abre com os campos travados. Por padrão só o
     * Gravar trava: há tela que usa os campos como entrada dos comandos.
     */
    public function travaCampos(): bool
    {
        return false;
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

    /**
     * A chave do arranjo desta lista (docs/adr/0028). A aba entra com o nome dela;
     * a principal fica só com a rota.
     */
    public function chaveDaLista(string $aba): string
    {
        return $aba === '' ? $this->rota() : $this->rota() . 'lista/' . $aba . '/';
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
