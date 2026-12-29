<?php

namespace Fx\Prog\Imp\Gerardi;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;
use Fx\Prog\Imp\Di\Regras as DaDi;

/**
 * Os itens marcados numa D.I. que já existe (adicionarProdutosDI, IMP005.php:3211-3440), com as mesmas travas de gerar.
 *
 * Diferenças: a D.I. se escolhe na lista, em vez de se digitar o número ou a ordem de compra; recusa a que já deu entrada
 * no estoque, e não só a que tem nota; e recusa outra moeda, que a D.I. não guarda por item.
 */
final class Incluir extends Gerar
{
    public const SEM_DI = 'Escolha uma D.I. desta empresa.';
    public const OUTRO_FORNECEDOR = 'A D.I. é de outro fornecedor. Para liberar, veja a configuração da empresa.';
    public const OUTRA_MOEDA = 'A D.I. está em outra moeda.';
    public const NAO_INCLUIU = 'Não foi possível incluir os itens na D.I.';
    public const SEM_PERMISSAO = 'Incluir na D.I. pede a permissão da Importação.';

    /** @param list<string> $itens ids da T296 */
    public static function naDi(Contexto $contexto, array $itens, string $di, bool $confirmado): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !$contexto->pode(self::PERMISSAO)) {
            return self::recusa($banco === null ? self::NAO_INCLUIU : self::SEM_PERMISSAO);
        }
        if ($di === '') {
            return array('ok' => false, 'erros' => array('di' => self::SEM_DI));
        }
        if (!$confirmado) {
            [$aberta, $linhas, $motivo] = self::ler($contexto, $itens, $di);
            return $motivo !== null ? self::recusa($motivo) : array('ok' => false, 'confirmar' => 'Incluir ' . self::contagem($linhas) . ' (' . implode(', ', array_unique(array_map(self::origem(...), $linhas)))
                . ') na D.I. ' . ($aberta['T075_Numero_DI'] ?: $di) . '? Frete e despesas da PO não vão junto.');
        }
        if (!$banco->iniciar()) {
            return self::recusa(self::NAO_INCLUIU);
        }
        [, $linhas, $motivo] = self::ler($contexto, $itens, $di, ' FOR UPDATE');
        if ($motivo !== null || !self::itens($banco, $di, $linhas) || !$banco->confirmar()) {
            $banco->desfazer();
            return self::recusa($motivo ?? self::NAO_INCLUIU);
        }
        $auditoria = Auditoria::sql('U', 'T075', $di, array(), 'incluir na D.I. ' . $di . ' os itens da PO ' . implode(', ', array_column($linhas, 'T296_Id')), $contexto->usuario, $contexto->ip);
        if ($auditoria !== '') {
            $banco->executar($auditoria);
        }
        return array('ok' => true, 'chave' => '', 'mensagem' => 'Itens incluídos na D.I.: ' . count($linhas) . '. Falta calcular.', 'abrir' => array('chave' => $di, 'titulo' => 'D.I.', 'rota' => self::ROTA));
    }

    /**
     * @param list<string> $itens
     * @return array{array<string, mixed>, list<array<string, mixed>>, ?string} a D.I., as linhas e a recusa
     */
    private static function ler(Contexto $contexto, array $itens, string $di, string $trava = ''): array
    {
        $aberta = self::aberta($contexto, $di, $trava);
        $linhas = is_string($aberta) ? $aberta : self::conferir($contexto, $itens, $trava);
        return is_string($aberta) || is_string($linhas) ? array(array(), array(), (string) $linhas) : array($aberta, $linhas, self::combina($contexto, $aberta, $linhas));
    }

    /** @return array<string, mixed>|string a D.I. da empresa, sem nota nem estoque, ou a recusa */
    private static function aberta(Contexto $contexto, string $di, string $trava = ''): array|string
    {
        $linhas = ctype_digit($di) ? $contexto->banco?->consultar(
            "SELECT 'fx_di_aberta' AS fx_origem, T075_Id, T075_Numero_DI, IFNULL(T075_D024_Id, 0) AS Fornecedor, IFNULL(T075_D044_Id, 0) AS Moeda FROM T075 WHERE T075_Id = ? AND T075_C004_Id = ?" . $trava,
            array($di, $contexto->empresa)
        ) : array();
        if (!is_array($linhas) || !isset($linhas[0])) {
            return $linhas === array() ? self::SEM_DI : self::NAO_INCLUIU;
        }
        return DaDi::fechada($contexto, $di, 'A D.I. não recebe mais itens') ?? $linhas[0];
    }

    /**
     * @param array<string, mixed> $di
     * @param non-empty-list<array<string, mixed>> $linhas
     */
    private static function combina(Contexto $contexto, array $di, array $linhas): ?string
    {
        $moeda = (int) $di['Moeda'];
        return match (true) {
            (int) $di['Fornecedor'] !== (int) $linhas[0]['T295_D024_Id'] && $contexto->configuracao('incluirItensPOnaDIFornecedorDiferente') === 'N' => self::OUTRO_FORNECEDOR,
            $moeda > 0 && $moeda !== (int) $linhas[0]['T295_D044_Id'] => self::OUTRA_MOEDA,
            default => null,
        };
    }
}
