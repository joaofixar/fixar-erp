<?php

namespace Fx\Framework\Json;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Formulario\Busca;
use Fx\Framework\Formulario\Gravacao;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Grade\Celula;
use Fx\Framework\Grade\Sql;
use Fx\Framework\Pedido;
use Fx\Framework\Resposta;
use Fx\Framework\Tela\Base;

/**
 * A mesma Definicao que o Html desenha, no formato que o desktop novo lê
 * (frontend/src/desktop/tela/contrato.ts, docs/adr/0020). Só monta arrays: quem lê a base é o serviço.
 *
 * Chaves que o campo e a coluna podem trazer além das do legado, todas opcionais:
 *   coluna: id (estável), tipo ('texto', 'numero', 'data'), estreita, titulo (nomeia o registro)
 *   campo:  secao, grupo, largura (de 1 a 12), desenho (tipo no desktop, quando difere do type),
 *           quando (array('campo' => ..., 'valores' => array(...))), confere (nome da consulta),
 *           descricao, maximo, vazio (o valor que a coluna guarda quando o campo está vazio)
 */
final class Desenho
{
    public const SEM_PERMISSAO_DO_COMANDO = 'Você não possui permissão para esta ação.';
    private const TIPOS = array(
        'text' => 'texto',
        'textarea' => 'area',
        'html' => 'html',
        'select' => 'escolha',
        'data' => 'data',
        'hidden' => 'oculto',
        'cep' => 'cep',
        'cnpj' => 'cnpj',
        'cpf' => 'cpf',
        'moeda' => 'valor',
        'dataHora' => 'dataHora',
        'tempo' => 'tempo',
        'busca' => 'busca',
        'arquivo' => 'arquivo',
    );

    private const FILTROS = array('texto' => 'texto', 'numero' => 'numero', 'select' => 'escolha', 'data' => 'data', 'busca' => 'busca');

    private const DATA_VAZIA = '00/00/0000';

    private const TONS = array('sucesso', 'perigo', 'atencao', 'info', 'neutro', 'apagado', 'andamento');

    public static function lista(Base $tela, Definicao $definicao, Resposta $resposta, Pedido $pedido, ?string $recusa, Contexto $contexto): array
    {
        $colunas = array();
        foreach ($resposta->colunas as $coluna) {
            if (!is_array($coluna) || ($coluna['colunaTipo'] ?? '') === 'livre') {
                continue;
            }
            $colunas[] = $coluna;
        }
        $chave = '';
        $titulo = '';
        // A linha que é de outro registro (o contato, na aba de contatos) abre a ficha dele.
        $abre = '';
        foreach ($definicao->colunas as $coluna) {
            if (is_array($coluna) && !empty($coluna['chavePrimaria'])) {
                $chave = (string) ($coluna['colunaValor'] ?? '');
            }
            if (is_array($coluna) && !empty($coluna['abrir'])) {
                $abre = (string) ($coluna['colunaValor'] ?? '');
            }
        }
        // O nome da linha: o título da ficha e o texto que a busca devolve ao campo de origem.
        $colunaDoTitulo = Busca::colunaDoTexto($definicao);
        $titulo = $colunaDoTitulo === null ? '' : (string) ($colunaDoTitulo['colunaValor'] ?? '');
        $linhas = array();
        foreach ($resposta->linhas as $linha) {
            if (!is_array($linha)) {
                continue;
            }
            $celulas = array();
            foreach ($colunas as $coluna) {
                $celulas[] = Celula::texto($coluna, $linha);
            }
            $item = array(
                'chave' => (string) ($linha[$chave] ?? ''),
                'titulo' => (string) ($linha[$titulo] ?? ''),
                'celulas' => $celulas,
            );
            if ($abre !== '') {
                $item['abre'] = (string) ($linha[$abre] ?? '');
            }
            $linhas[] = $item;
        }
        $filtros = array();
        $porExpressao = array();
        foreach ($colunas as $coluna) {
            $porExpressao[strtolower(Sql::expressao($coluna))] ??= Sql::id($coluna);
        }
        $rapidos = \Fx\Framework\Grade\Filtro::rapidos($definicao);
        foreach ($definicao->filtros as $id => $filtro) {
            if (!is_array($filtro)) {
                continue;
            }
            $tipo = self::FILTROS[strtolower((string) ($filtro['tipo'] ?? 'texto'))] ?? null;
            if ($tipo === null) {
                continue;
            }
            $item = array('id' => (string) $id, 'rotulo' => (string) ($filtro['titulo'] ?? ''), 'tipo' => $tipo);
            if ($tipo === 'escolha') {
                $item['opcoes'] = self::opcoes($filtro['select'] ?? array());
            }
            if ($tipo === 'busca') {
                $item['busca'] = array('rota' => Busca::rota((string) ($filtro['busca'] ?? ''), $contexto));
            }
            // A caixa mora embaixo da coluna da grade (ADR 0059): a pedida, ou a de mesma expressão.
            $coluna = (string) ($filtro['coluna'] ?? '') !== '' ? (string) $filtro['coluna'] : ($porExpressao[strtolower(trim((string) $id))] ?? '');
            if ($coluna !== '') {
                $item['coluna'] = $coluna;
            }
            if (in_array((string) $id, $rapidos, true)) {
                $item['rapida'] = true;
            }
            $filtros[] = $item;
        }
        $tamanho = $tela->tamanho();
        $saida = array(
            'titulo' => $tela->nome(),
            'colunas' => array_map(static fn(array $coluna): array => self::coluna($coluna, $resposta->totais), $colunas),
            'filtros' => $filtros,
            'linhas' => $linhas,
            'total' => $resposta->total ?? count($linhas),
            'pagina' => max(1, $pedido->pagina),
            'porPagina' => $pedido->tamanho,
            'incluir' => self::permissao($recusa),
            // A fila não tem Incluir: o botão some (Tela::inclui).
            'semIncluir' => !$tela->inclui(),
            'edicao' => self::edicao($tela, $contexto),
            'janela' => array('incluir' => $tela->titulo(), 'editar' => $tela->tituloEditar(), 'largura' => $tamanho[0]),
        );
        if ($resposta->contagem !== array()) {
            $saida['contagem'] = self::contagem($definicao, $resposta->contagem);
        }
        // A coluna pela qual a lista veio ordenada, como o pedido mandou ("-Id" é decrescente).
        if (Sql::ordem($definicao, $pedido->ordem) !== '') {
            $saida['ordem'] = $pedido->ordem;
        }
        // Sem filtro, a lista não consultou. A marca não carrega frase: o vazio é do desktop.
        if ($resposta->pedeFiltro) {
            $saida['pedeFiltro'] = true;
        }
        return $saida;
    }

    /**
     * Como a linha abre: 'ficha', 'livre', 'janela' (o formulário da pasta) ou 'nenhuma', a tela só
     * de lista, sem formulário: a linha não abre janela (só o inspetor mostra o que ela traz).
     */
    private static function edicao(Base $tela, Contexto $contexto): string
    {
        if (in_array($tela->edicao(), array('ficha', 'livre'), true)) {
            return $tela->edicao();
        }
        return $tela->formulario($contexto) === null ? 'nenhuma' : 'janela';
    }

    /**
     * @param array<string, mixed> $valores o registro lido; vazio na inclusão
     */
    public static function formulario(Definicao $definicao, array $valores, ?string $acaoId, ?string $recusa, array $cabecalho, Contexto $contexto): array
    {
        $campos = array();
        $secoes = array();
        foreach ($definicao->campos as $id => $campo) {
            $id = (string) $id;
            $tipo = self::tipo($campo);
            if (!is_array($campo) || $tipo === null) {
                continue;
            }
            $item = array(
                'id' => $id,
                'rotulo' => self::rotulo((string) ($campo['label'] ?? '')),
                'tipo' => $tipo,
                'valor' => self::valor($campo, $valores, $id, $acaoId),
            );
            // O segredo não volta: a ficha mostra o campo vazio e diz que é segredo.
            if (!empty($campo['segredo'])) {
                $item['valor'] = '';
                $item['segredo'] = true;
            }
            if ($tipo === 'escolha') {
                $item['opcoes'] = self::opcoes($campo['select'] ?? array());
                // Valor que não é opção (o 0 de uma chave sem vínculo) não tem o que mostrar.
                if (!in_array($item['valor'], array_column($item['opcoes'], 'valor'), true)) {
                    $item['valor'] = '';
                }
            }
            if ($tipo === 'valor') {
                $item['casas'] = Gravacao::casas($campo);
            }
            if ($tipo === 'busca') {
                // O texto do valor gravado vem de Servico\Json, que tem a base.
                $item['busca'] = array('rota' => Busca::rota((string) ($campo['busca'] ?? ''), $contexto));
            }
            if (array_intersect(Validacao::regras($campo), array('naoVazio', 'naoSelecionado', 'maiorQueZero')) !== array()) {
                $item['obrigatorio'] = true;
            }
            if (Gravacao::bloqueado($campo)) {
                $item['somenteLeitura'] = true;
            }
            // O valor do campo arquivo é o nome do que já está guardado; o envio leva o arquivo novo.
            if ($tipo === 'arquivo' && isset($campo['extensoes'])) {
                $item['extensoes'] = array_values(array_map('strval', $campo['extensoes']));
            }
            // length do legado: tamanho da caixa e limite do texto. No textarea são linhas e colunas.
            $maximo = (int) ($campo['maximo'] ?? ($tipo === 'area' ? 0 : ($campo['length'][1] ?? 0)));
            if ($maximo > 0 && in_array($tipo, array('texto', 'area', 'inteiro'), true)) {
                $item['maximo'] = $maximo;
            }
            // Formulario\Gravacao grava em maiúsculas, salvo campo que declara 'uppercase'.
            if (in_array($tipo, array('texto', 'area'), true) && !array_key_exists('uppercase', $campo)) {
                $item['maiusculas'] = true;
            }
            if (isset($definicao->dependencias[$id]['campo'])) {
                $item['dependeDe'] = (string) $definicao->dependencias[$id]['campo'];
            }
            if (!empty($campo['calcula'])) {
                $item['calcula'] = true;
            }
            if ($tipo === 'html' && isset($campo['imagens'])) {
                $item['imagens'] = (string) $campo['imagens'];
            }
            foreach (array('largura', 'quando', 'confere', 'descricao') as $chave) {
                if (isset($campo[$chave])) {
                    $item[$chave] = $campo[$chave];
                }
            }
            $campos[] = $item;
            if ($tipo !== 'oculto' && isset($campo['secao'])) {
                $secao = (string) $campo['secao'];
                $grupo = (string) ($campo['grupo'] ?? '');
                $secoes[$secao][$grupo][] = $id;
            }
        }
        $saida = array(
            'chave' => (string) $acaoId,
            'campos' => $campos,
            'gravar' => self::permissao($recusa),
        );
        if ($secoes !== array()) {
            $saida['secoes'] = array();
            foreach ($secoes as $secao => $grupos) {
                $lista = array();
                foreach ($grupos as $grupo => $ids) {
                    $lista[] = array('rotulo' => (string) $grupo, 'campos' => $ids);
                }
                $saida['secoes'][] = array('id' => self::slug((string) $secao), 'rotulo' => (string) $secao, 'grupos' => $lista);
            }
        }
        if ($cabecalho !== array()) {
            $saida['cabecalho'] = $cabecalho;
        }
        return $saida;
    }

    /**
     * @param array<string, string> $erros os do Resultado: chave com "_" na frente não é de um campo só
     */
    public static function recusa(array $erros): array
    {
        $porCampo = array();
        $gerais = array();
        foreach ($erros as $campo => $mensagem) {
            if (str_starts_with((string) $campo, '_')) {
                $gerais[] = (string) $mensagem;
            } else {
                $porCampo[(string) $campo] = (string) $mensagem;
            }
        }
        $saida = array('ok' => false, 'erros' => (object) $porCampo);
        if ($gerais !== array()) {
            $saida['geral'] = implode(' ', $gerais);
        }
        return $saida;
    }

    /** As opções de um select do legado (title, value) no formato do desktop. */
    public static function opcoes(mixed $select): array
    {
        $opcoes = array();
        foreach (is_array($select) ? $select : array() as $opcao) {
            if (is_array($opcao) && array_key_exists('value', $opcao)) {
                $opcoes[] = array('valor' => (string) $opcao['value'], 'rotulo' => self::rotulo((string) ($opcao['title'] ?? '')));
            }
        }
        return $opcoes;
    }

    /** Os comandos declarados pela tela (Tela\Base::comandos), com o que a pessoa pode fazer. */
    public static function comandos(array $comandos, Contexto $contexto): array
    {
        $saida = array();
        foreach ($comandos as $comando) {
            $permissao = $comando['permissao'] ?? null;
            $item = array(
                'nome' => (string) $comando['nome'],
                'rotulo' => (string) $comando['rotulo'],
                'permitido' => self::permissao($permissao === null || $contexto->pode((int) $permissao) ? null : self::SEM_PERMISSAO_DO_COMANDO),
            );
            if (!empty($comando['perigo'])) {
                $item['perigo'] = true;
            }
            if (isset($comando['onde'])) {
                $item['onde'] = (string) $comando['onde'];
            }
            // O botão traz este item da faixa. Sem isto, o comando abre a janela dele.
            if (isset($comando['aba'])) {
                $item['aba'] = (string) $comando['aba'];
            }
            // O comando devolve arquivo (PDF, anexo): só ele reserva a aba no clique, que o navegador
            // bloquearia depois da resposta. Os outros não abrem aba nenhuma.
            if (!empty($comando['arquivo'])) {
                $item['arquivo'] = true;
            }
            // Sem botão na barra: outra parte da tela o chama (o envio de foto pelo inspetor).
            if (!empty($comando['escondido'])) {
                $item['escondido'] = true;
            }
            // Só lê (uma simulação): fechar a janela não recarrega a lista nem desmarca as linhas.
            if (!empty($comando['leitura'])) {
                $item['leitura'] = true;
            }
            if (isset($comando['descricao'])) {
                $item['descricao'] = (string) $comando['descricao'];
            }
            foreach ($comando['campos'] ?? array() as $campo) {
                $saidaDoCampo = array('id' => (string) $campo['id'], 'rotulo' => (string) $campo['rotulo'], 'tipo' => (string) $campo['tipo'], 'valor' => (string) ($campo['valor'] ?? ''));
                if (isset($campo['extensoes'])) {
                    $saidaDoCampo['extensoes'] = array_values(array_map('strval', $campo['extensoes']));
                }
                // Na escolha: valor => rótulo, como no filtroEscolha.
                if (isset($campo['opcoes'])) {
                    foreach ($campo['opcoes'] as $valor => $rotulo) {
                        $saidaDoCampo['opcoes'][] = array('valor' => (string) $valor, 'rotulo' => (string) $rotulo);
                    }
                }
                if (isset($campo['busca'])) {
                    $saidaDoCampo['busca'] = array('rota' => Busca::rota((string) $campo['busca'], $contexto));
                }
                if (!empty($campo['obrigatorio'])) {
                    $saidaDoCampo['obrigatorio'] = true;
                }
                // A senha que o comando pede: o desktop não mostra o que se digita.
                if (!empty($campo['segredo'])) {
                    $saidaDoCampo['segredo'] = true;
                }
                $item['campos'][] = $saidaDoCampo;
            }
            $saida[] = $item;
        }
        return $saida;
    }

    public static function permissao(?string $recusa): array
    {
        return $recusa === null || $recusa === ''
            ? array('permitido' => true)
            : array('permitido' => false, 'motivo' => $recusa);
    }

    /** @param array<string, string> $totais id da coluna => soma */
    private static function coluna(array $coluna, array $totais = array()): array
    {
        $id = Sql::id($coluna);
        $tipo = (string) ($coluna['tipo'] ?? 'texto');
        $saida = array(
            'id' => $id,
            'rotulo' => self::rotulo((string) ($coluna['colunaTitulo'] ?? '')),
            'tipo' => in_array($tipo, array('texto', 'numero', 'data'), true) ? $tipo : 'texto',
        );
        if (!empty($coluna['estreita'])) {
            $saida['estreita'] = true;
        }
        if (Sql::ordenavel($coluna)) {
            $saida['ordenavel'] = true;
        }
        // tons: o texto da célula (sem caixa) => o tom da etiqueta (sucesso, perigo, atencao,
        // info, neutro, apagado, andamento). "apagado" também esmaece a linha (cancelado);
        // "andamento" gira e faz a lista se atualizar sozinha enquanto houver um.
        if (isset($coluna['tons']) && is_array($coluna['tons'])) {
            $tons = array();
            foreach ($coluna['tons'] as $texto => $tom) {
                if (in_array($tom, self::TONS, true)) {
                    $tons[mb_strtolower(trim((string) $texto))] = $tom;
                }
            }
            if ($tons !== array()) {
                $saida['tons'] = $tons;
            }
        }
        // vence: a data (validade, vencimento) que já passou sai em vermelho.
        if (!empty($coluna['vence'])) {
            $saida['vence'] = true;
        }
        // abreAba: os números da célula abrem o registro daquela aba (o pedido na lista de orçamentos).
        if (isset($coluna['abreAba']) && is_string($coluna['abreAba']) && $coluna['abreAba'] !== '') {
            $saida['abreAba'] = $coluna['abreAba'];
        }
        if (isset($totais[$id])) {
            $saida['total'] = $totais[$id];
        }
        return $saida;
    }

    /**
     * A barra de contagem: cada valor do filtro com o rótulo (a opção da escolha, ou o próprio
     * valor no filtro de texto), a quantidade e o tom da bolinha (Definicao::contar['tons']).
     */
    private static function contagem(Definicao $definicao, array $contagem): array
    {
        $campo = (string) ($definicao->contar['filtro'] ?? '');
        $filtro = $definicao->filtros[$campo] ?? array();
        $rotulos = array();
        foreach (is_array($filtro['select'] ?? null) ? $filtro['select'] : array() as $opcao) {
            if (is_array($opcao) && (string) ($opcao['value'] ?? '') !== '') {
                $rotulos[(string) $opcao['value']] = (string) ($opcao['title'] ?? '');
            }
        }
        $tons = array();
        foreach (is_array($definicao->contar['tons'] ?? null) ? $definicao->contar['tons'] : array() as $texto => $tom) {
            if (in_array($tom, self::TONS, true)) {
                $tons[mb_strtolower(trim((string) $texto))] = $tom;
            }
        }
        $valores = array();
        foreach ($contagem as $valor => $quantidade) {
            $valor = (string) $valor;
            // Na escolha, valor fora das opções não filtraria nada: fica de fora.
            if ($rotulos !== array() && !isset($rotulos[$valor])) {
                continue;
            }
            $rotulo = $rotulos[$valor] ?? $valor;
            $item = array('valor' => $valor, 'rotulo' => $rotulo, 'quantidade' => (int) $quantidade);
            $tom = $tons[mb_strtolower(trim($rotulo))] ?? null;
            if ($tom !== null) {
                $item['tom'] = $tom;
            }
            $valores[] = $item;
        }
        return array('filtro' => $campo, 'valores' => $valores);
    }

    /** O tipo do campo no desktop; null = não é campo (botão, título, campo de apoio do legado). */
    private static function tipo(mixed $campo): ?string
    {
        if (!is_array($campo)) {
            return null;
        }
        $tipo = (string) ($campo['type'] ?? 'text');
        if ($tipo === 'hidden') {
            return empty($campo['reject']) ? 'oculto' : null;
        }
        if (!empty($campo['reject'])) {
            return null;
        }
        if (isset($campo['desenho']) && is_string($campo['desenho'])) {
            return $campo['desenho'];
        }
        return self::TIPOS[$tipo] ?? null;
    }

    private static function valor(array $campo, array $valores, string $id, ?string $acaoId): string
    {
        if (array_key_exists($id, $valores)) {
            $valor = is_array($valores[$id]) ? '' : (string) $valores[$id];
            // A data vazia do MariaDB chega formatada como 00/00/0000. 'vazio' é o que a coluna
            // guarda quando o campo não foi preenchido (o 0 de um inteiro).
            return $valor === self::DATA_VAZIA || $valor === (string) ($campo['vazio'] ?? self::DATA_VAZIA) ? '' : $valor;
        }
        // Na inclusão vale o valor inicial que o formulário declara.
        if (($acaoId === null || $acaoId === '') && isset($campo['value']) && is_scalar($campo['value'])) {
            return (string) $campo['value'];
        }
        return '';
    }

    /** O rótulo do legado traz "<br>" e espaços de alinhamento. */
    private static function rotulo(string $texto): string
    {
        $limpo = preg_replace('/\s+/u', ' ', strip_tags(str_ireplace(array('<br>', '</br>', '<br/>', '<br />'), ' ', $texto)));
        return trim(html_entity_decode((string) $limpo, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private static function slug(string $texto): string
    {
        $semAcento = strtr(mb_strtolower($texto, 'UTF-8'), array(
            'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i',
            'ó' => 'o', 'õ' => 'o', 'ô' => 'o', 'ú' => 'u', 'ü' => 'u', 'ç' => 'c',
        ));
        return trim((string) preg_replace('/[^a-z0-9]+/', '-', $semAcento), '-');
    }
}
