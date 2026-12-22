<?php

namespace Fx\Prog\Cad\Opcoes;

use Fx\Framework\Contexto;
use Fx\Framework\Seguranca\Acesso;
use Fx\Framework\Tela\Base;

/**
 * Configuração > Opções (legado cad058): as opções da C031 da empresa atual, uma seção por assunto.
 * Tela livre (docs/adr/0019); o desenho fica em frontend/src/desktop/livres/cad/opcoes.tsx.
 *
 *  GET  consulta/opcoes/   secoes: lista de {id, rotulo, grupos: [{id, rotulo, campos: [{campo, rotulo,
 *                          tipo, valor, padrao, alterada, explicacao, ...}]}]}, mais o aviso de quando o
 *                          Hardness passa a usar. Por tipo:
 *                            escolha  opcoes: [{valor, rotulo}] (a vazia, valor 0, vem primeiro quando vale); com
 *                                     'depende', as opções seguem o valor daquela chave (consulta/escolhas);
 *                            texto    o valor como está na C031;
 *                            valor    número com ponto decimal, como na C031 (o gravar aceita 1.234,50);
 *                            busca    busca: a tela que procura (cad/clientes...), texto: o nome guardado;
 *                            segredo  valor e padrao sempre null, definida: se há senha guardada;
 *  GET  consulta/escolhas/?chave=&de=   as opções de uma escolha com 'depende', para o valor de = da outra;
 *  POST comando/gravar/    secao + valores[campo]: grava só as chaves da seção, só na empresa atual. Uma
 *                          escolha fora das opções e um número inválido são recusados, mas o valor que já
 *                          está guardado passa; o segredo vazio mantém a senha guardada;
 *                          {ok: true, aviso} ou {ok: false, geral} / {ok: false, erros: {campo: texto}};
 *  POST comando/padrao/    chave: volta a chave ao C031_Valor_Padrao da empresa atual.
 *
 * As seções da C031 pedem a C029 185 ou o administrador (a conta 63 antes da virada, docs/adr/0061);
 * Interface (o tamanho da fonte, na C007 de quem está na sessão) é de todos (cad058/tab.php:7-30).
 */
final class Tela extends Base
{
    public const FALHA = 'Não foi possível ler as opções.';
    public const FALHA_GRAVAR = 'Não foi possível gravar.';
    public const SEM_CHAVE = 'Opção desconhecida ou fora do seu acesso.';
    public const SEM_SECAO = 'Seção desconhecida ou fora do seu acesso.';
    public const FORA_DAS_OPCOES = 'Escolha uma das opções.';
    public const NAO_NUMERO = 'Informe um número.';
    public const SEM_CADASTRO = 'Cadastro não encontrado.';
    public const NADA = 'Nenhuma opção da seção foi enviada.';
    // cad058/form.php:2608, que recusa também o igual apesar do texto.
    public const PARCELAS = 'Número de parcelas padrão não pode ser maior que o número máximo de parcelas.';
    // A C031 fica na sessão e no APC do Hardness (docs/adr/0023): não há recarga barata.
    public const AVISO = 'O Hardness passa a usar a mudança no próximo login.';

    private const PERMISSAO = 185;
    private const FONTE = 'C007_Tamanho_Fonte_Sistema';
    private const INTERFACE = array('rotulo' => 'Interface', 'grupos' => array(
        'geral' => array('rotulo' => 'Geral', 'chaves' => array(
            self::FONTE => array('rotulo' => 'Tamanho da fonte', 'tipo' => 'escolha', 'opcoes' => array('12' => 'Pequeno', '13' => 'Médio', '14' => 'Grande')),
        )),
    ));
    // As duas buscas do cad058 são da D024; na chave, 'coluna' é o texto mostrado (o do cliente do cupom
    // é id - nome - CNPJ, form.php:1526) e 'ativo' é o where do fornecedor (form.php:2006).

    /** @var array<string, array<string, string>|false> as opções da base já lidas neste pedido */
    private array $lidas = array();
    /** @var array<string, bool> as tabelas opcionais já conferidas */
    private array $tabelas = array();

    public function permissao(): ?int
    {
        // Interface é de todos; as seções da C031 conferem a 185 uma a uma.
        return null;
    }

    public function titulo(): string
    {
        return 'Opções';
    }

    public function desenho(): string
    {
        return 'livre';
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        if (!in_array($nome, array('opcoes', 'escolhas'), true)) {
            return null;
        }
        $banco = $contexto->banco;
        if ($banco === null || $contexto->empresa <= 0) {
            return array('erro' => self::FALHA);
        }
        $secoes = $this->secoes($contexto);
        if ($nome === 'escolhas') {
            $chave = $this->chave($secoes, (string) ($dados['chave'] ?? ''));
            if ($chave === null || !isset($chave['base']['depende'])) {
                return array('erro' => self::SEM_CHAVE);
            }
            $opcoes = $this->opcoes($contexto, $chave, (string) ($dados['de'] ?? ''));
            return $opcoes === false ? array('erro' => self::FALHA) : array('opcoes' => self::lista($opcoes));
        }
        $linhas = $this->linhas($contexto);
        if ($linhas === false) {
            return array('erro' => self::FALHA);
        }
        $lista = array();
        foreach ($secoes as $id => $secao) {
            $grupos = array();
            foreach ($secao['grupos'] as $idGrupo => $grupo) {
                $campos = array();
                foreach ($grupo['chaves'] as $campo => $chave) {
                    $linha = $linhas[$campo] ?? array();
                    $valor = isset($linha['C031_Valor']) ? (string) $linha['C031_Valor'] : null;
                    $padrao = isset($linha['C031_Valor_Padrao']) ? (string) $linha['C031_Valor_Padrao'] : null;
                    $item = array(
                        'campo' => $campo,
                        'rotulo' => $chave['rotulo'],
                        'tipo' => $chave['tipo'],
                        'valor' => $valor,
                        'padrao' => $padrao,
                        'alterada' => $padrao !== null && $valor !== $padrao,
                        'explicacao' => (string) ($linha['C031_Observacao'] ?? ''),
                    );
                    if ($chave['tipo'] === 'escolha') {
                        $de = isset($chave['base']['depende']) ? (string) ($linhas[$chave['base']['depende']]['C031_Valor'] ?? '') : '';
                        $opcoes = $this->opcoes($contexto, $chave, $de);
                        if ($opcoes === false) {
                            return array('erro' => self::FALHA);
                        }
                        $item['opcoes'] = self::lista($opcoes);
                        if (isset($chave['base']['depende'])) {
                            $item['depende'] = $chave['base']['depende'];
                        }
                    } elseif ($chave['tipo'] === 'busca') {
                        $texto = $this->textoDaBusca($contexto, $chave, (string) $valor);
                        if ($texto === false) {
                            return array('erro' => self::FALHA);
                        }
                        $item += array('busca' => $chave['busca'], 'texto' => $texto ?? '');
                    } elseif ($chave['tipo'] === 'segredo') {
                        // A senha guardada nunca volta ao navegador.
                        $item = array('valor' => null, 'padrao' => null, 'alterada' => false, 'definida' => (string) $valor !== '') + $item;
                    }
                    $campos[] = $item;
                }
                $grupos[] = array('id' => $idGrupo, 'rotulo' => $grupo['rotulo'], 'campos' => $campos);
            }
            $lista[] = array('id' => $id, 'rotulo' => $secao['rotulo'], 'grupos' => $grupos);
        }
        return array('secoes' => $lista, 'aviso' => self::AVISO);
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if (!in_array($nome, array('gravar', 'padrao'), true)) {
            return null;
        }
        $banco = $contexto->banco;
        if ($banco === null || $contexto->empresa <= 0 || $contexto->usuario <= 0) {
            return array('ok' => false, 'geral' => self::FALHA_GRAVAR);
        }
        $secoes = $this->secoes($contexto);
        if ($nome === 'padrao') {
            $chave = (string) ($dados['chave'] ?? '');
            if ($chave === self::FONTE || $this->chave($secoes, $chave) === null) {
                return array('ok' => false, 'geral' => self::SEM_CHAVE);
            }
            $gravou = $banco->executar('UPDATE C031 SET C031_Valor = C031_Valor_Padrao WHERE C031_C004_Id = ? AND C031_Campo = ?', array($contexto->empresa, $chave));
            return $gravou === false ? array('ok' => false, 'geral' => self::FALHA_GRAVAR) : array('ok' => true, 'aviso' => self::AVISO);
        }
        $secao = (string) ($dados['secao'] ?? '');
        if (!isset($secoes[$secao])) {
            return array('ok' => false, 'geral' => self::SEM_SECAO);
        }
        $linhas = $this->linhas($contexto);
        if ($linhas === false) {
            return array('ok' => false, 'geral' => self::FALHA_GRAVAR);
        }
        $atual = static fn (string $campo): string => (string) ($linhas[$campo]['C031_Valor'] ?? '');
        $enviados = is_array($dados['valores'] ?? null) ? $dados['valores'] : array();
        $gravar = array();
        $erros = array();
        foreach ($secoes[$secao]['grupos'] as $grupo) {
            foreach ($grupo['chaves'] as $campo => $chave) {
                if (!array_key_exists($campo, $enviados) || !is_scalar($enviados[$campo])) {
                    continue;
                }
                // Sem trim, como o CAD058::atualizarConfGlobal: a máscara de código pode ter espaço.
                $valor = (string) $enviados[$campo];
                if ($chave['tipo'] === 'segredo' && $valor === '') {
                    continue;
                }
                if ($chave['tipo'] === 'valor' && $valor !== '') {
                    // Como o gCorrigeNumeroInverte do CAD058::atualizarConfGlobal: 1.234,50 vira 1234.50.
                    $valor = str_contains($valor, ',') ? str_replace(array('.', ','), array('', '.'), $valor) : $valor;
                }
                // O que já está guardado passa: um valor antigo fora das opções não trava a seção.
                $erro = $valor === $atual($campo) ? null : $this->recusa($contexto, $chave, $valor, $enviados, $atual);
                if ($erro === false) {
                    return array('ok' => false, 'geral' => self::FALHA_GRAVAR);
                }
                if ($erro !== null) {
                    $erros[$campo] = $erro;
                }
                $gravar[$campo] = $valor;
            }
        }
        // Só quando uma das duas vem: um par antigo fora da regra não trava o resto do Financeiro.
        if ($secao === 'financeiro' && (isset($gravar['numeroParcelasPadrao']) || isset($gravar['numeroMaxParcelas']))) {
            $padrao = $gravar['numeroParcelasPadrao'] ?? $atual('numeroParcelasPadrao');
            $maximo = $gravar['numeroMaxParcelas'] ?? $atual('numeroMaxParcelas');
            if (is_numeric($padrao) && is_numeric($maximo) && (float) $padrao >= (float) $maximo) {
                $erros[isset($gravar['numeroParcelasPadrao']) ? 'numeroParcelasPadrao' : 'numeroMaxParcelas'] ??= self::PARCELAS;
            }
        }
        if ($erros !== array()) {
            return array('ok' => false, 'erros' => $erros);
        }
        if ($gravar === array()) {
            return array('ok' => false, 'geral' => self::NADA);
        }
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA_GRAVAR);
        }
        foreach ($gravar as $campo => $valor) {
            $gravou = $campo === self::FONTE
                ? $banco->executar('UPDATE C007 SET ' . self::FONTE . ' = ? WHERE C007_Id = ?', array($valor, $contexto->usuario))
                : $banco->executar('UPDATE C031 SET C031_Valor = ? WHERE C031_C004_Id = ? AND C031_Campo = ?', array($valor, $contexto->empresa, $campo));
            if ($gravou === false) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => self::FALHA_GRAVAR);
            }
        }
        if (!$banco->confirmar()) {
            return array('ok' => false, 'geral' => self::FALHA_GRAVAR);
        }
        return array('ok' => true, 'aviso' => self::AVISO);
    }

    /**
     * Por que o valor novo não serve (null = serve; false = o banco falhou).
     * @param callable(string): string $atual
     */
    private function recusa(Contexto $contexto, array $chave, string $valor, array $enviados, callable $atual): string|false|null
    {
        if ($chave['tipo'] === 'escolha') {
            $depende = $chave['base']['depende'] ?? null;
            $de = $depende === null ? '' : (string) (is_scalar($enviados[$depende] ?? null) ? $enviados[$depende] : $atual($depende));
            $opcoes = $this->opcoes($contexto, $chave, $de);
            if ($opcoes === false) {
                return false;
            }
            return array_key_exists($valor, $opcoes) ? null : self::FORA_DAS_OPCOES;
        }
        if ($chave['tipo'] === 'valor') {
            return $valor === '' || is_numeric($valor) ? null : self::NAO_NUMERO;
        }
        if ($chave['tipo'] === 'busca' && $valor !== '') {
            $texto = $this->textoDaBusca($contexto, $chave, $valor);
            return $texto === false ? false : ($texto === null ? self::SEM_CADASTRO : null);
        }
        return null;
    }

    /**
     * As opções de uma escolha, valor => rótulo: as fixas ou as da base (com a vazia primeiro quando o
     * cad058 a punha). $de é o valor da chave de que a escolha depende.
     * @return array<string, string>|false
     */
    private function opcoes(Contexto $contexto, array $chave, string $de): array|false
    {
        if (!isset($chave['base'])) {
            return array_combine(array_map('strval', array_keys($chave['opcoes'])), $chave['opcoes']);
        }
        $base = $chave['base'];
        $parametros = isset($base['depende']) ? array($de) : array();
        $memoria = $base['sql'] . '|' . implode('|', $parametros);
        if (!array_key_exists($memoria, $this->lidas)) {
            $linhas = $contexto->banco->consultar($base['sql'], $parametros);
            // A primeira vazia do gGeraSelect tem valor 0 e texto '...' (funcoesGerais.php, gGeraSelect).
            $opcoes = empty($base['vazia']) ? array() : array('0' => '...');
            foreach ($linhas === false ? array() : $linhas as $linha) {
                [$valor, $rotulo] = array_values($linha) + array('', '');
                $opcoes[(string) $valor] = (string) $rotulo;
            }
            $this->lidas[$memoria] = $linhas === false ? false : $opcoes;
        }
        return $this->lidas[$memoria];
    }

    /** O nome do cadastro guardado numa busca: null = não há (ou não está ativo); false = o banco falhou. */
    private function textoDaBusca(Contexto $contexto, array $chave, string $valor): string|false|null
    {
        if ($valor === '' || !ctype_digit($valor)) {
            return null;
        }
        $coluna = $chave['coluna'] ?? 'D024_Nome_Empresa';
        $linhas = $contexto->banco->consultar("SELECT {$coluna} FROM D024 WHERE D024_Id = ?" . (empty($chave['ativo']) ? '' : " AND D024_Flag_Ativo = 'S'"), array($valor));
        if ($linhas === false) {
            return false;
        }
        return isset($linhas[0]) ? (string) array_values($linhas[0])[0] : null;
    }

    /** @param array<string, string> $opcoes */
    private static function lista(array $opcoes): array
    {
        return array_map(static fn ($valor, $rotulo): array => array('valor' => (string) $valor, 'rotulo' => $rotulo), array_keys($opcoes), $opcoes);
    }

    /** As seções que a pessoa vê, na ordem das abas do cad058. */
    private function secoes(Contexto $contexto): array
    {
        $secoes = array();
        // O administrador no lugar da conta 63 do cad058 (docs/adr/0061).
        $administrador = Acesso::administrador($contexto->banco, $contexto->usuario);
        if ($administrador || $contexto->pode(self::PERMISSAO)) {
            foreach (Chaves::SECOES as $id => $secao) {
                foreach ($secao['grupos'] as $idGrupo => $grupo) {
                    // tipoSistema, usarSenhaRootPadrao e alertasSqlLentos: só a conta 63 (cad058/form.php:145).
                    $secao['grupos'][$idGrupo]['chaves'] = array_filter($grupo['chaves'], fn (array $chave): bool => (empty($chave['root']) || $administrador) && (!isset($chave['base']['tabela']) || $this->existe($contexto, $chave['base']['tabela'])));
                }
                $secoes[$id] = $secao;
            }
        }
        $secoes['interface'] = self::INTERFACE;
        return $secoes;
    }

    private function chave(array $secoes, string $campo): ?array
    {
        foreach ($secoes as $secao) {
            foreach ($secao['grupos'] as $grupo) {
                if (isset($grupo['chaves'][$campo])) {
                    return $grupo['chaves'][$campo];
                }
            }
        }
        return null;
    }

    /** A SMT012 é de um módulo que nem toda base tem: sem ela o cad058 esconde o campo (form.php:1786-1791). */
    private function existe(Contexto $contexto, string $tabela): bool
    {
        if (!isset($this->tabelas[$tabela])) {
            $linhas = $contexto->banco?->consultar('SHOW TABLES LIKE ?', array($tabela));
            $this->tabelas[$tabela] = is_array($linhas) && $linhas !== array();
        }
        return $this->tabelas[$tabela];
    }

    /** @return array<string, array<string, mixed>>|false as linhas da C031 da empresa atual, por campo, e a fonte da C007 */
    private function linhas(Contexto $contexto): array|false
    {
        $c031 = $contexto->banco->consultar('SELECT C031_Campo, C031_Valor, C031_Valor_Padrao, C031_Observacao FROM C031 WHERE C031_C004_Id = ?', array($contexto->empresa));
        $fonte = $contexto->banco->consultar('SELECT ' . self::FONTE . ' FROM C007 WHERE C007_Id = ?', array($contexto->usuario));
        if ($c031 === false || $fonte === false) {
            return false;
        }
        return array_column($c031, null, 'C031_Campo') + array(self::FONTE => array('C031_Valor' => (string) ($fonte[0][self::FONTE] ?? '')));
    }
}
