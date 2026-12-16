<?php

namespace Fx\Framework\Formulario;

use Fx\Framework\Definicao;
use Fx\Framework\Literal;

final class Gravacao
{
    public static function sql(Definicao $definicao, array $enviados, ?string $acaoId): string
    {
        $pares = self::pares($definicao, $enviados, $definicao->tabela);
        if (!self::nomeAceito($definicao->tabela)) {
            return '';
        }
        $inserindo = $acaoId === null || $acaoId === '';
        if ($pares === array() && (!$inserindo && Tabelas::outras($definicao, $enviados))) {
            // Só veio campo de outra tabela (a célula da D049): a principal não muda, mas a gravação
            // passa por ela para seguir com as ligadas (Servico\Gravacao).
            $pares = array($definicao->chave => $definicao->chave);
        }
        if ($pares === array()) {
            return '';
        }
        $pares = Colunas::ajustar($definicao->tabela, $pares, $inserindo);
        if ($inserindo) {
            return 'INSERT INTO ' . $definicao->tabela
                . ' (' . implode(', ', array_keys($pares)) . ')'
                . ' VALUES (' . implode(', ', array_values($pares)) . ')';
        }
        if (!self::colunaAceita($definicao->chave)) {
            return '';
        }
        $atribuicoes = array();
        foreach ($pares as $coluna => $valor) {
            $atribuicoes[] = $coluna . ' = ' . $valor;
        }
        return 'UPDATE ' . $definicao->tabela
            . ' SET ' . implode(', ', $atribuicoes)
            . ' WHERE ' . $definicao->chave . ' = ' . Literal::texto($acaoId);
    }

    /**
     * coluna => valor já em SQL, dos campos de $tabela que vieram no envio e a tela deixa gravar
     * (Formulario\Tabelas::de diz de qual tabela é o campo).
     *
     * @return array<string, string>
     */
    public static function pares(Definicao $definicao, array $enviados, string $tabela): array
    {
        $pares = array();
        foreach ($definicao->campos as $id => $campo) {
            $id = (string) $id;
            if (!is_array($campo) || !self::colunaAceita($id) || !array_key_exists($id, $enviados) || self::bloqueado($campo)) {
                continue;
            }
            if (Tabelas::de($definicao, $id) !== $tabela) {
                continue;
            }
            // O segredo vazio mantém o que está na base: a ficha nunca o recebeu para devolver.
            if (!empty($campo['segredo']) && trim(is_array($enviados[$id]) ? '' : (string) $enviados[$id]) === '') {
                continue;
            }
            $tipo = isset($campo['type']) ? (string) $campo['type'] : 'text';
            if (!in_array($tipo, self::TIPOS, true)) {
                continue;
            }
            $pares[$id] = self::valor($tipo, $enviados[$id], !array_key_exists('uppercase', $campo), self::casas($campo));
        }
        return $pares;
    }

    // arquivo grava o nome; o arquivo vai para Regras::destinoArquivo (Servico\Gravacao).
    private const TIPOS = array('text', 'data', 'hidden', 'pesquisa', 'busca', 'select', 'textarea', 'cep', 'cnpj', 'cpf', 'moeda', 'dataHora', 'tempo', 'arquivo', 'html');

    /**
     * reject é botão ou campo de apoio; disabled e readonly a tela não deixa editar.
     */
    public static function bloqueado(array $campo): bool
    {
        return !empty($campo['reject']) || !empty($campo['disabled']) || !empty($campo['readonly']);
    }

    /** Casas decimais do campo de valor: as que ele declara, 2 por padrão, como o legado. */
    public static function casas(array $campo): int
    {
        // shortcut: o legado deixa a empresa mudar as casas (conf->camposTipo); aqui não. Ler
        // quando o framework ler a personalização de campos.
        return isset($campo['casasDecimais']) && is_numeric($campo['casasDecimais']) ? (int) $campo['casasDecimais'] : 2;
    }

    private static function valor(string $tipo, mixed $enviado, bool $maiusculas, int $casas): string
    {
        if (is_array($enviado)) {
            return Literal::texto('');
        }
        if ($tipo === 'data') {
            $iso = Validacao::dataIso((string) $enviado);
            return Literal::texto($iso ?? '');
        }
        if ($tipo === 'html') {
            return Literal::texto(Html::limpar((string) $enviado));
        }
        $texto = trim((string) $enviado);
        if (in_array($tipo, array('moeda', 'dataHora', 'tempo'), true)) {
            return Literal::texto($texto === '' ? '' : (Validacao::convertido($tipo, $texto, $casas) ?? ''));
        }
        // Documento sem a pontuação (decisão do dono, ticket 06): o legado gravava como digitado,
        // e a base guarda os dois formatos; quem compara tira a pontuação dos dois lados.
        if (in_array($tipo, array('cep', 'cnpj', 'cpf'), true)) {
            $texto = Documento::limpo($texto);
        }
        // Como o gerarSQLInsert/Update do legado: maiúsculas, salvo campo que declara 'uppercase'.
        return Literal::texto($maiusculas ? mb_strtoupper($texto, 'UTF-8') : $texto);
    }

    private static function colunaAceita(string $coluna): bool
    {
        return preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $coluna) === 1;
    }

    private static function nomeAceito(string $nome): bool
    {
        return self::colunaAceita($nome);
    }
}
