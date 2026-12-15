<?php

namespace Fx\Prog\Fin\Limites;

use Fx\Framework\Contexto;
use Fx\Prog\Fin\Receber\Baixa;
use Fx\Prog\Fin\Receber\Titulos;
use Fx\Prog\Ven\Crm\Carteira;

/**
 * O cliente na janela do limite: limite, liberado, em aberto, vencido, saldo do limite, os
 * títulos em aberto e as observações. Alterar grava D024_Valor_Limite, D024_Flag_Liberado e as
 * duas observações, como a grade editável do fin007 (C029 39).
 */
final class Limites
{
    public const PERMISSAO = 39;

    public static function cliente(Contexto $contexto, string $id): ?array
    {
        if (!ctype_digit($id) || $contexto->banco === null) {
            return null;
        }
        $carteira = Carteira::filtro($contexto, 'D024_Id');
        $linhas = $contexto->banco->consultar(
            'SELECT D024_Id, D024_Nome_Empresa, D024_Nome_Fantasia, D024_Cnpj, D024_Flag_Liberado, D024_Valor_Limite, D024_Observacao_Financeiro, D024_Observacao_Administracao,'
            . ' ' . Grade::ABERTO . ' AS Aberto, ' . Grade::VENCIDO . ' AS Vencido FROM D024'
            . " WHERE D024_Id = " . $id . " AND D024_Flag_Cliente = 'S'" . ($carteira !== null ? ' AND ' . $carteira : '')
        );
        return is_array($linhas) && isset($linhas[0]) ? $linhas[0] : null;
    }

    public static function janela(Contexto $contexto, string $id): ?array
    {
        $c = self::cliente($contexto, $id);
        if ($c === null) {
            return null;
        }
        $titulos = $contexto->banco?->consultar(
            'SELECT T002_Id, T002_Numero_Duplicata, T002_Data_Vencimento, T002_Valor_Saldo FROM T002 WHERE T002_D024_Id = ' . $id
            . " AND (T002_Data_Recebimento IS NULL OR T002_Data_Recebimento = '0000-00-00') AND IFNULL(T002_Flag_Cancelada, 'N') <> 'S'"
            . ' AND IFNULL(T002_T002_Id_Agrupado, 0) <= 0 ORDER BY T002_Data_Vencimento LIMIT 200'
        );
        $limite = (float) ($c['D024_Valor_Limite'] ?? 0);
        $aberto = (float) ($c['Aberto'] ?? 0);
        return array(
            'id' => (string) $c['D024_Id'],
            'nome' => trim((string) $c['D024_Nome_Empresa']),
            'fantasia' => trim((string) ($c['D024_Nome_Fantasia'] ?? '')),
            'cnpj' => trim((string) ($c['D024_Cnpj'] ?? '')),
            'liberado' => ($c['D024_Flag_Liberado'] ?? '') === 'S',
            'limite' => Titulos::valor($limite),
            'aberto' => Titulos::valor($aberto),
            'vencido' => Titulos::valor($c['Vencido'] ?? 0),
            'saldo' => Titulos::valor($limite - $aberto),
            'saldoNegativo' => $limite - $aberto < 0,
            'observacaoComercial' => trim((string) ($c['D024_Observacao_Financeiro'] ?? '')),
            'observacaoAdministracao' => trim((string) ($c['D024_Observacao_Administracao'] ?? '')),
            'titulos' => array_map(static fn (array $t): array => array(
                'id' => (string) $t['T002_Id'],
                'duplicata' => trim((string) ($t['T002_Numero_Duplicata'] ?? '')),
                'vencimento' => Titulos::data(trim((string) ($t['T002_Data_Vencimento'] ?? ''))),
                'vencido' => trim((string) ($t['T002_Data_Vencimento'] ?? '')) < date('Y-m-d'),
                'saldo' => Titulos::valor($t['T002_Valor_Saldo'] ?? 0),
            ), is_array($titulos) ? $titulos : array()),
        );
    }

    public static function comando(array $cliente): array
    {
        return array(
            'nome' => 'alterarLimite',
            'rotulo' => 'Alterar limite',
            'permissao' => self::PERMISSAO,
            'campos' => array(
                array('id' => 'limite', 'rotulo' => 'Limite de crédito', 'tipo' => 'valor', 'valor' => Titulos::valor($cliente['D024_Valor_Limite'] ?? 0), 'obrigatorio' => true),
                array('id' => 'liberado', 'rotulo' => 'Crédito', 'tipo' => 'escolha', 'valor' => ($cliente['D024_Flag_Liberado'] ?? '') === 'S' ? 'S' : 'N', 'obrigatorio' => true, 'opcoes' => array('S' => 'Liberado', 'N' => 'Bloqueado')),
                array('id' => 'comercial', 'rotulo' => 'Observação financeira (comercial)', 'tipo' => 'area', 'valor' => trim((string) ($cliente['D024_Observacao_Financeiro'] ?? ''))),
                array('id' => 'administracao', 'rotulo' => 'Observação financeira (administração)', 'tipo' => 'area', 'valor' => trim((string) ($cliente['D024_Observacao_Administracao'] ?? ''))),
            ),
        );
    }

    public static function alterar(Contexto $contexto, array $dados): array
    {
        if (!$contexto->pode(self::PERMISSAO)) {
            return array('ok' => false, 'geral' => 'Seu perfil não altera limite de crédito (C029 39).');
        }
        $id = trim((string) ($dados['chave'] ?? ''));
        if (self::cliente($contexto, $id) === null) {
            return array('ok' => false, 'geral' => 'Cliente não encontrado.');
        }
        $limite = Baixa::numero(trim((string) ($dados['limite'] ?? '')));
        $liberado = (string) ($dados['liberado'] ?? '');
        $erros = array();
        if ($limite === null || $limite < 0 || $limite >= 100000000) {
            $erros['limite'] = 'Valor inválido.';
        }
        if (!in_array($liberado, array('S', 'N'), true)) {
            $erros['liberado'] = 'Escolha liberado ou bloqueado.';
        }
        if ($erros !== array()) {
            return array('ok' => false, 'erros' => $erros);
        }
        $ok = $contexto->banco?->executar(
            'UPDATE D024 SET D024_Valor_Limite = ?, D024_Flag_Liberado = ?, D024_Observacao_Financeiro = ?, D024_Observacao_Administracao = ? WHERE D024_Id = ?',
            array(number_format((float) $limite, 2, '.', ''), $liberado, Baixa::cabido(trim((string) ($dados['comercial'] ?? '')), 2000), Baixa::cabido(trim((string) ($dados['administracao'] ?? '')), 2000), $id),
        );
        if ($ok === false || $ok === null) {
            error_log('[fx financeiro] o banco recusou o limite: ' . ($contexto->banco?->erro() ?? ''));
            return array('ok' => false, 'geral' => 'Não foi possível gravar o limite.');
        }
        return array('ok' => true, 'chave' => $id, 'mensagem' => 'Limite gravado.');
    }
}
