<?php

namespace Fx\Prog\Rel\Inventario;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Grade\Filtro;
use Fx\Framework\Tela\Parte;

/**
 * O estoque da empresa no fim da data base. O produto que não se moveu depois dela usa o saldo e o
 * custo do cadastro (D009), como no legado (grid.php:200); o que se moveu, os do último movimento até ela.
 *
 * Diferente do legado, de propósito: lá o produto que se moveu depois sai com o fechamento do mês
 * anterior ao desse movimento (T001_*_Mes_Anterior, :126 e :129), que só é o saldo da data quando ela
 * é fim de mês; e a categoria filtra uma coluna que não existe (D001_Flag_Tipo_Categoria, :82).
 */
final class Grade implements Parte
{
    private const NUMERO = array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2);
    private const SEM_SOMA = self::NUMERO + array('colunaTotal' => false);

    /** Opção do filtro => a coluna do cadastro e a do movimento (vazia: só existe o valor de hoje). */
    private const CUSTOS = array(
        '' => array('D009_Valor_Custo_Ultima_Compra', 'T001_Valor_Custo_Unitario'),
        'medio' => array('D009_Valor_Custo_Medio_Unitario', 'T001_Valor_Custo_Medio_Unitario'),
        'tabela' => array('D009_Valor_Custo_Tabela', ''),
        'manual' => array('D009_Valor_Preco_Tabela', ''),
        'preenchido' => array('D009_Valor_Custo_Compra', ''),
    );

    public function definicao(Contexto $contexto): Definicao
    {
        return self::com($contexto, array());
    }

    /** @param array<string, mixed> $filtro */
    private static function com(Contexto $contexto, array $filtro): Definicao
    {
        $pedida = $filtro['DataBase'] ?? '';
        $dia = $pedida === '' ? null : self::dia($pedida);
        $data = $dia ?? date('Y-m-d');
        $ate = "T001_Data_Lancamento <= '{$data}'";
        $custo = is_string($filtro['Custo'] ?? '') ? ($filtro['Custo'] ?? '') : '';
        $saldo = 'IF(Depois.Dono IS NULL, D009_Quantidade_Estoque, IFNULL(Ultimo.T001_Quantidade_Saldo, 0))';
        $grade = Construtor::de('D009')
            ->juntar('INNER JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('INNER JOIN D001 ON D001_Id = D049_D001_Id')
            ->juntar('LEFT JOIN D005 ON D005_Id = D001_D005_Id')
            ->juntar('LEFT JOIN C008 ON C008_Id = D001_C008_Id')
            ->juntar('LEFT JOIN D060 ON D060_Id = D001_D060_Id')
            ->juntar('LEFT JOIN D003 ON D003_Id = D001_D003_Id')
            ->juntar('LEFT JOIN D002 ON D002_Id = D001_D002_Id')
            ->juntar('LEFT JOIN D037 ON D037_Id = D001_D037_Id')
            ->juntar('LEFT JOIN D082 ON D082_Id = D049_D082_Id')
            ->juntar("LEFT JOIN D149 ON D149_D005_Id = D005_Id AND D149_C004_Id = {$contexto->empresa}")
            ->juntar("LEFT JOIN (SELECT T001_D009_Id AS Dono FROM T001 WHERE T001_Data_Lancamento > '{$data}' GROUP BY T001_D009_Id) Depois ON Depois.Dono = D009_Id")
            ->juntar('LEFT JOIN T001 AS Ultimo ON Depois.Dono IS NOT NULL AND Ultimo.T001_Id = ' . self::movimento('T001_Id', $ate))
            ->onde('D009_C004_Id = ' . $contexto->empresa)
            ->onde(match ($filtro['Estoque'] ?? '') {
                'positivo' => "{$saldo} > 0",
                'zero' => "{$saldo} = 0",
                'negativo' => "{$saldo} < 0",
                default => '',
            })
            ->ordenar('D001_Codigo_Produto, D009_Id')
            ->coluna('D009_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D001_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('D005_Classificacao_Fiscal', 'NCM', array('estreita' => true))
            ->coluna('D001_Descricao_Produto', 'Descrição', array('titulo' => true))
            ->coluna('D037_Unidade', 'UN', array('estreita' => true))
            ->coluna("{$saldo} as Saldo", 'Saldo', self::SEM_SOMA);
        if ($custo !== 'sem') {
            [$cadastro, $movimento] = self::CUSTOS[$custo] ?? self::CUSTOS[''];
            // A compra que não atualiza o custo guarda o preço dela, que não é o custo do estoque.
            $antigo = $custo === 'medio' ? "Ultimo.{$movimento}" : self::movimento($movimento, "{$ate} AND T001_Flag_Atualiza_Custo = 'S' AND T001_Flag_Operacao NOT IN ('S', 'C')");
            $valor = $movimento === '' ? "IFNULL({$cadastro}, 0)" : "IFNULL(IF(Depois.Dono IS NULL, {$cadastro}, {$antigo}), 0)";
            $grade->coluna("{$valor} as Custo", 'Custo', self::SEM_SOMA);
            if ($custo === 'preenchido') {
                $grade->coluna("IF({$cadastro} > 0, CASE D009_Flag_Custo_Utilizado WHEN 'MA' THEN 'M' WHEN 'M' THEN 'ME' WHEN 'U' THEN 'U' WHEN 'T' THEN 'T' ELSE '' END, '') as Tipo_Custo", 'Tipo custo', array('estreita' => true));
            }
            $grade->coluna("{$saldo} * {$valor} as Total", 'Total custo', self::NUMERO);
        }
        // Na data de hoje o crédito sai zero, como no legado (grid.php:113).
        $icms = $data === date('Y-m-d') ? '0' : "IFNULL((SELECT T001_Valor_ICMS FROM T001 INNER JOIN D006 ON D006_Id = T001_D006_Id WHERE T001_D009_Id = D009_Id AND {$ate}"
            . " AND D006_Flag_Deb_Crd_ICMS = 'S' AND D006_Flag_Venda_Compra_Outros = 'C' AND T001_Flag_Operacao = 'E' AND T001_Valor_ICMS > 0 ORDER BY T001_Id DESC LIMIT 1), 0)";
        $grade->coluna("{$icms} as ICMS", 'ICMS créd', self::SEM_SOMA)
            ->coluna('D001_Peso_Unitario_Kg', 'Peso kg', array('colunaCasasDecimais' => 3) + self::SEM_SOMA)
            ->coluna("{$saldo} * D001_Peso_Unitario_Kg as Peso_Total", 'Total kg', array('colunaCasasDecimais' => 3) + self::NUMERO)
            ->coluna('D149_Flag_ST', 'NCM ST', array('estreita' => true))
            ->coluna('D082_Marca', 'Marca', array('estreita' => true))
            ->coluna('D001_Flag_Tipo_Item', 'Categoria', array('estreita' => true))
            ->parametro('DataBase', 'Data base (um dia)', 'data')
            ->filtro('C008_Tipo', 'Departamento')
            ->filtro('D060_Descricao_Grupo', 'Setor')
            ->filtro('D003_Nome_Linha', 'Grupo')
            ->filtro('D002_Descricao_Produto', 'Subgrupo')
            ->filtro('D001_Codigo_Produto', 'Código', rapida: true)
            ->filtro('D001_Descricao_Produto', 'Descrição', rapida: true)
            ->filtroEscolha('D049_Origem_Mercadoria', 'Nac/Imp', array('0;3;4;5' => 'Nacional', '1;2;6;7' => 'Importado'))
            ->parametro('Custo', 'Custo', opcoes: array('medio' => 'Custo médio', 'tabela' => 'Custo tabela', 'manual' => 'Custo manual', 'preenchido' => 'Custo preenchido', 'sem' => 'Não exibir'), todos: 'Custo última compra')
            ->parametro('Estoque', 'Estoque', opcoes: array('positivo' => 'Positivo', 'zero' => 'Zero', 'negativo' => 'Negativo'), todos: 'Todos')
            ->filtroEscolha("IFNULL(D149_Flag_ST, 'N')", 'NCM ST', array('S' => 'Sim', 'N' => 'Não'))
            ->filtro('D082_Marca', 'Marca')
            ->filtro('D001_Flag_Tipo_Item', 'Categoria')
            ->conforme(static fn (array $valores): Definicao => self::com($contexto, $valores));
        // Sem data vale hoje, mas pede algum outro filtro; a data que não é um dia não lê nada.
        return ($dia !== null ? $grade : $grade->filtroObrigatorio()->onde($pedida === '' ? '' : '1 = 0'))->definicao();
    }

    /** O dia do filtro, ou null se for um período, uma comparação ou não for data (o legado também só aceita um dia, :95). */
    private static function dia(mixed $pedida): ?string
    {
        if (preg_match("/^x >= '(\d{4}-\d{2}-\d{2})' AND x < '(\d{4}-\d{2}-\d{2})'$/", Filtro::clausula('x', 'data', $pedida), $m) !== 1) {
            return null;
        }
        return date('Y-m-d', (int) strtotime($m[1] . ' +1 day')) === $m[2] ? $m[1] : null;
    }

    private static function movimento(string $coluna, string $onde): string
    {
        return "(SELECT {$coluna} FROM T001 WHERE T001_D009_Id = D009_Id AND {$onde} ORDER BY T001_Data_Lancamento DESC, T001_Id DESC LIMIT 1)";
    }
}
