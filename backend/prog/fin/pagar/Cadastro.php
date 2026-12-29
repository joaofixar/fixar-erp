<?php

namespace Fx\Prog\Fin\Pagar;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Prog\Fin\Caixa\Lancamento;
use Fx\Prog\Fin\Receber\Baixa;
use Fx\Prog\Fin\Receber\Titulos as Receber;

/**
 * Incluir e alterar o título a pagar à mão, como o formulário do fin002 com as regras de
 * configuracoes/T015.php: valor maior que zero, datas válidas, portador (D031), conta do plano
 * e centro de custo. Depois de gravar rodam T015_Gravar_Totalizacao e T015_Baixar_Titulo.
 * Alterar exige a C029 191 (restricaoTravar). A projeção do FIN009 não roda.
 */
final class Cadastro
{
    /** C029 191: travar (alterar) o título a pagar. */
    public const PERMISSAO_ALTERAR = 191;

    public const FALHA = 'Não foi possível gravar o título. Nada foi alterado.';

    public static function centros(Contexto $contexto): array
    {
        $linhas = $contexto->banco?->consultar('SELECT D073_Id, D073_Nome FROM D073 ORDER BY D073_Nome');
        $saida = array();
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            $saida[(string) $linha['D073_Id']] = trim((string) $linha['D073_Nome']);
        }
        return $saida;
    }

    public static function campos(Contexto $contexto, ?array $titulo = null): array
    {
        $valor = static fn (string $chave, string $padrao = ''): string => $titulo === null ? $padrao : trim((string) ($titulo[$chave] ?? ''));
        $data = static fn (string $chave, string $padrao = ''): string => $titulo === null ? $padrao : Receber::data(trim((string) ($titulo[$chave] ?? '')));
        $campos = array();
        if ($titulo === null) {
            $campos[] = array('id' => 'fornecedor', 'rotulo' => 'Fornecedor', 'tipo' => 'busca', 'busca' => 'cad/fornecedores', 'obrigatorio' => true);
        }
        $campos[] = array('id' => 'duplicata', 'rotulo' => 'Duplicata', 'tipo' => 'texto', 'valor' => $valor('T015_Numero_Duplicata'), 'obrigatorio' => true);
        $campos[] = array('id' => 'documento', 'rotulo' => 'Documento', 'tipo' => 'texto', 'valor' => $valor('T015_Numero_Documento'));
        $campos[] = array('id' => 'emissao', 'rotulo' => 'Emissão', 'tipo' => 'data', 'valor' => $data('T015_Data_Emissao', date('d/m/Y')), 'obrigatorio' => true);
        $campos[] = array('id' => 'vencimento', 'rotulo' => 'Vencimento', 'tipo' => 'data', 'valor' => $data('T015_Data_Vencimento'), 'obrigatorio' => true);
        if ($titulo === null || (float) ($titulo['T015_Valor_Pago'] ?? 0) <= 0) {
            $campos[] = array('id' => 'valor', 'rotulo' => 'Valor', 'tipo' => 'valor', 'valor' => $titulo === null ? '' : Receber::valor($titulo['T015_Valor_Duplicata'] ?? 0), 'obrigatorio' => true);
        }
        $campos[] = array('id' => 'portador', 'rotulo' => 'Portador', 'tipo' => 'escolha', 'valor' => $valor('T015_D031_Id'), 'obrigatorio' => true, 'opcoes' => Pagamento::portadores($contexto));
        $campos[] = array('id' => 'plano', 'rotulo' => 'Conta do plano', 'tipo' => 'escolha', 'valor' => $valor('T015_D014_Id'), 'obrigatorio' => true, 'opcoes' => Lancamento::contasDoPlano($contexto));
        $campos[] = array('id' => 'centro', 'rotulo' => 'Centro de custo', 'tipo' => 'escolha', 'valor' => $valor('T015_D073_Id'), 'opcoes' => array('' => 'Nenhum') + self::centros($contexto));
        $campos[] = array('id' => 'codigo', 'rotulo' => 'Código de barras', 'tipo' => 'texto', 'valor' => $valor('T015_Codigo_Barras'));
        $campos[] = array('id' => 'observacao', 'rotulo' => 'Observação', 'tipo' => 'area', 'valor' => $valor('T015_Observacao'));
        return $campos;
    }

    /** $di: a D.I. a que o título pertence (imp003/form.php:2034). */
    public static function incluir(Contexto $contexto, array $dados, ?string $di = null): array
    {
        $fornecedor = trim((string) ($dados['fornecedor'] ?? ''));
        [$erros, $limpo] = self::conferir($contexto, $dados, true);
        $nome = '';
        $linhas = ctype_digit($fornecedor) ? $contexto->banco?->consultar('SELECT D024_Nome_Empresa FROM D024 WHERE D024_Id = ' . $fornecedor) : null;
        if (!is_array($linhas) || !isset($linhas[0])) {
            $erros['fornecedor'] = 'Escolha o fornecedor.';
        } else {
            $nome = trim((string) $linhas[0]['D024_Nome_Empresa']);
        }
        if ($erros !== array()) {
            return array('ok' => false, 'erros' => $erros);
        }
        $db = $contexto->banco;
        if ($db === null || !$db->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $id = $db->executar(
            'INSERT INTO T015 (T015_D024_Id, T015_D031_Id, T015_D014_Id, T015_D032_Id, T015_D073_Id, T015_C004_Id, T015_Nome_Cliente, T015_Numero_Duplicata,'
            . ' T015_Numero_Documento, T015_Data_Emissao, T015_Data_Vencimento, T015_Data_Vencimento_Original, T015_Valor_Duplicata, T015_Valor_Original,'
            . ' T015_Data_Lancamento, T015_Hora_Lancamento, T015_Numero_Parcela, T015_Total_Parcelas, T015_Codigo_Barras, T015_Observacao, T015_T075_Id)'
            . ' VALUES (?, ?, ?, (SELECT D014_D032_Id FROM D014 WHERE D014_Id = ?), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), CURTIME(), 1, 1, ?, ?, ?)',
            array(
                $fornecedor, $limpo['portador'], $limpo['plano'], $limpo['plano'], $limpo['centro'], $contexto->empresa, Baixa::cabido($nome, 100), Baixa::cabido($limpo['duplicata'], 2000),
                Baixa::cabido($limpo['documento'], 2000), $limpo['emissao'], $limpo['vencimento'], $limpo['vencimento'], $limpo['valor'], $limpo['valor'],
                Baixa::cabido($limpo['codigo'], 100), Baixa::cabido($limpo['observacao'], 2000), $di,
            ),
        );
        if ($id === false || $id === '' || !self::rotinas($db, (string) $id) || !$db->confirmar()) {
            return self::desfazer($db);
        }
        return array('ok' => true, 'chave' => (string) $id, 'mensagem' => 'Título incluído.');
    }

    public static function alterar(Contexto $contexto, string $id, array $dados): array
    {
        if (!$contexto->pode(self::PERMISSAO_ALTERAR)) {
            return array('ok' => false, 'geral' => 'Seu perfil não altera títulos a pagar (C029 191).');
        }
        $titulo = Titulos::titulo($contexto, $id);
        if ($titulo === null) {
            return array('ok' => false, 'geral' => 'Título não encontrado.');
        }
        if ((int) ($titulo['T015_T015_Id_Agrupado'] ?? 0) > 0) {
            return array('ok' => false, 'geral' => 'Título reparcelado, não é possível alterar.');
        }
        $mudaValor = (float) ($titulo['T015_Valor_Pago'] ?? 0) <= 0;
        [$erros, $limpo] = self::conferir($contexto, $dados, $mudaValor);
        if ($erros !== array()) {
            return array('ok' => false, 'erros' => $erros);
        }
        $db = $contexto->banco;
        if ($db === null || !$db->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $sql = 'UPDATE T015 SET T015_Numero_Duplicata = ?, T015_Numero_Documento = ?, T015_Data_Emissao = ?, T015_Data_Vencimento = ?, T015_D031_Id = ?,'
            . ' T015_D014_Id = ?, T015_D032_Id = (SELECT D014_D032_Id FROM D014 WHERE D014_Id = ?), T015_D073_Id = ?, T015_Codigo_Barras = ?, T015_Observacao = ?';
        $valores = array(
            Baixa::cabido($limpo['duplicata'], 2000), Baixa::cabido($limpo['documento'], 2000), $limpo['emissao'], $limpo['vencimento'], $limpo['portador'],
            $limpo['plano'], $limpo['plano'], $limpo['centro'], Baixa::cabido($limpo['codigo'], 100), Baixa::cabido($limpo['observacao'], 2000),
        );
        if ($mudaValor) {
            $sql .= ', T015_Valor_Duplicata = ?';
            $valores[] = $limpo['valor'];
        }
        $valores[] = $id;
        if ($db->executar($sql . ' WHERE T015_Id = ?', $valores) === false || !self::rotinas($db, $id) || !$db->confirmar()) {
            return self::desfazer($db);
        }
        return array('ok' => true, 'chave' => $id, 'mensagem' => 'Título alterado.');
    }

    /** @return array{0: array<string, string>, 1: array<string, mixed>} */
    private static function conferir(Contexto $contexto, array $dados, bool $comValor): array
    {
        $texto = static fn (string $chave): string => trim((string) ($dados[$chave] ?? ''));
        $erros = array();
        $limpo = array(
            'duplicata' => $texto('duplicata'), 'documento' => $texto('documento'), 'observacao' => $texto('observacao'), 'codigo' => $texto('codigo'),
            'portador' => $texto('portador'), 'plano' => $texto('plano'), 'centro' => $texto('centro') === '' ? null : $texto('centro'),
        );
        if ($limpo['duplicata'] === '') {
            $erros['duplicata'] = 'Informe a duplicata.';
        }
        foreach (array('emissao', 'vencimento') as $campo) {
            $limpo[$campo] = Baixa::dataIso($texto($campo));
            if (!Baixa::dataValida($limpo[$campo])) {
                $erros[$campo] = Baixa::DATA;
            }
        }
        if ($comValor) {
            $valor = Baixa::numero($texto('valor'));
            if ($valor === null || $valor <= 0) {
                $erros['valor'] = Baixa::VALOR;
            }
            $limpo['valor'] = number_format((float) $valor, 2, '.', '');
        }
        if (!isset(Pagamento::portadores($contexto)[$limpo['portador']])) {
            $erros['portador'] = Baixa::SEM_PORTADOR;
        }
        if (!isset(Lancamento::contasDoPlano($contexto)[$limpo['plano']])) {
            $erros['plano'] = 'Escolha a conta do plano.';
        }
        if ($limpo['centro'] !== null && !isset(self::centros($contexto)[$limpo['centro']])) {
            $erros['centro'] = 'Centro de custo inválido.';
        }
        return array($erros, $limpo);
    }

    /** As rotinas do título gravado, na transação de quem chama. */
    public static function rotinas(Conexao $db, string $id): bool
    {
        foreach (array(array('CALL T015_Gravar_Totalizacao(?)', array($id)), array('CALL T015_Baixar_Titulo(?, ?)', array($id, date('Y-m-d')))) as [$sql, $valores]) {
            if ($db->executar($sql, $valores) === false) {
                error_log('[fx financeiro] o banco recusou: ' . $db->erro() . ' | ' . $sql);
                return false;
            }
        }
        return true;
    }

    private static function desfazer(Conexao $db): array
    {
        $db->desfazer();
        return array('ok' => false, 'geral' => self::FALHA);
    }
}
