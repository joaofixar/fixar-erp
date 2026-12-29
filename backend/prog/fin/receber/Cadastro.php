<?php

namespace Fx\Prog\Fin\Receber;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Prog\Fin\Caixa\Lancamento;
use Fx\Prog\Ven\Crm\Carteira;

/**
 * Incluir e alterar o título a receber à mão, como o formulário do fin001 com as regras de
 * configuracoes/T002.php: valor maior que zero, datas válidas, portador e conta do plano.
 * Depois de gravar, a taxa do portador (D027_Taxa) vira desconto 'T' na T020, rodam
 * T002_Gravar_Totalizacao e T002_Baixar_Titulo e nasce a T002A (insertAfter).
 * Alterar exige a C029 190 e recusa cancelado e reparcelado (restricaoTravar).
 * Diferença do legado: a projeção orçamentária do FIN009 não roda.
 */
final class Cadastro
{
    public const FALHA = 'Não foi possível gravar o título. Nada foi alterado.';

    public static function campos(Contexto $contexto, ?array $titulo = null): array
    {
        $valor = static fn (string $chave, string $padrao = ''): string => $titulo === null ? $padrao : trim((string) ($titulo[$chave] ?? ''));
        $data = static fn (string $chave, string $padrao = ''): string => $titulo === null ? $padrao : Titulos::data(trim((string) ($titulo[$chave] ?? '')));
        $campos = array();
        if ($titulo === null) {
            $campos[] = array('id' => 'cliente', 'rotulo' => 'Cliente', 'tipo' => 'busca', 'busca' => 'cad/clientes', 'obrigatorio' => true);
        }
        $campos[] = array('id' => 'duplicata', 'rotulo' => 'Duplicata', 'tipo' => 'texto', 'valor' => $valor('T002_Numero_Duplicata'), 'obrigatorio' => true);
        $campos[] = array('id' => 'documento', 'rotulo' => 'Documento', 'tipo' => 'texto', 'valor' => $valor('T002_Numero_Documento'));
        $campos[] = array('id' => 'emissao', 'rotulo' => 'Emissão', 'tipo' => 'data', 'valor' => $data('T002_Data_Emissao', date('d/m/Y')), 'obrigatorio' => true);
        $campos[] = array('id' => 'vencimento', 'rotulo' => 'Vencimento', 'tipo' => 'data', 'valor' => $data('T002_Data_Vencimento'), 'obrigatorio' => true);
        // O valor só muda enquanto nada foi recebido.
        if ($titulo === null || (float) ($titulo['T002_Valor_Recebido'] ?? 0) <= 0) {
            $campos[] = array('id' => 'valor', 'rotulo' => 'Valor', 'tipo' => 'valor', 'valor' => $titulo === null ? '' : Titulos::valor($titulo['T002_Valor_Duplicata'] ?? 0), 'obrigatorio' => true);
        }
        $campos[] = array('id' => 'portador', 'rotulo' => 'Portador', 'tipo' => 'escolha', 'valor' => $valor('T002_D027_Id'), 'obrigatorio' => true, 'opcoes' => Baixa::portadores($contexto));
        $campos[] = array('id' => 'plano', 'rotulo' => 'Conta do plano', 'tipo' => 'escolha', 'valor' => $valor('T002_D014_Id'), 'obrigatorio' => true, 'opcoes' => Lancamento::contasDoPlano($contexto));
        $campos[] = array('id' => 'observacao', 'rotulo' => 'Observação', 'tipo' => 'area', 'valor' => $valor('T002_Observacao'));
        return $campos;
    }

    /** $di: a D.I. a que o título pertence (imp003/form.php:2223). */
    public static function incluir(Contexto $contexto, array $dados, ?string $di = null): array
    {
        $cliente = trim((string) ($dados['cliente'] ?? ''));
        [$erros, $limpo] = self::conferir($contexto, $dados, true);
        $nome = '';
        if (!ctype_digit($cliente) || !Carteira::cliente($contexto, $cliente)) {
            $erros['cliente'] = 'Escolha o cliente.';
        } else {
            $linhas = $contexto->banco?->consultar('SELECT D024_Nome_Empresa FROM D024 WHERE D024_Id = ' . $cliente);
            if (!is_array($linhas) || !isset($linhas[0])) {
                $erros['cliente'] = 'Escolha o cliente.';
            } else {
                $nome = trim((string) $linhas[0]['D024_Nome_Empresa']);
            }
        }
        if ($erros !== array()) {
            return array('ok' => false, 'erros' => $erros);
        }
        $db = $contexto->banco;
        if ($db === null || !$db->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $id = $db->executar(
            'INSERT INTO T002 (T002_D024_Id, T002_D027_Id, T002_D014_Id, T002_D032_Id, T002_C004_Id, T002_Nome_Cliente, T002_Numero_Duplicata,'
            . ' T002_Numero_Documento, T002_Data_Emissao, T002_Data_Vencimento, T002_Data_Vencimento_Original, T002_Data_Recebimento, T002_Valor_Duplicata, T002_Valor_Original,'
            . " T002_Data_Lancamento, T002_Hora_Lancamento, T002_Numero_Parcela, T002_Total_Parcelas, T002_Observacao, T002_Flag_Status, T002_Observacao_Reparcelamento, T002_T075_Id)"
            . " VALUES (?, ?, ?, (SELECT D014_D032_Id FROM D014 WHERE D014_Id = ?), ?, ?, ?, ?, ?, ?, ?, '0000-00-00', ?, ?, CURDATE(), CURTIME(), 1, 1, ?, '1', '', ?)",
            array(
                $cliente, $limpo['portador'], $limpo['plano'], $limpo['plano'], $contexto->empresa, Baixa::cabido($nome, 100), Baixa::cabido($limpo['duplicata'], 255),
                Baixa::cabido($limpo['documento'], 2000), $limpo['emissao'], $limpo['vencimento'], $limpo['vencimento'], $limpo['valor'], $limpo['valor'], Baixa::cabido($limpo['observacao'], 2000), $di,
            ),
        );
        if ($id === false || $id === '' || !self::depois($db, $contexto, (string) $id, true) || !$db->confirmar()) {
            return self::desfazer($db);
        }
        return array('ok' => true, 'chave' => (string) $id, 'mensagem' => 'Título incluído.');
    }

    public static function alterar(Contexto $contexto, string $id, array $dados): array
    {
        if (!$contexto->pode(Baixa::PERMISSAO_ALTERAR)) {
            return array('ok' => false, 'geral' => 'Seu perfil não altera títulos (C029 190).');
        }
        $titulo = Titulos::titulo($contexto, $id);
        if ($titulo === null) {
            return array('ok' => false, 'geral' => 'Título não encontrado.');
        }
        if ((int) ($titulo['T002_T002_Id_Agrupado'] ?? 0) > 0) {
            return array('ok' => false, 'geral' => 'Título reparcelado, não é possível alterar.');
        }
        $mudaValor = (float) ($titulo['T002_Valor_Recebido'] ?? 0) <= 0;
        [$erros, $limpo] = self::conferir($contexto, $dados, $mudaValor);
        if ($erros !== array()) {
            return array('ok' => false, 'erros' => $erros);
        }
        $db = $contexto->banco;
        if ($db === null || !$db->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $sql = 'UPDATE T002 SET T002_Numero_Duplicata = ?, T002_Numero_Documento = ?, T002_Data_Emissao = ?, T002_Data_Vencimento = ?, T002_D027_Id = ?,'
            . ' T002_D014_Id = ?, T002_D032_Id = (SELECT D014_D032_Id FROM D014 WHERE D014_Id = ?), T002_Observacao = ?';
        $valores = array(Baixa::cabido($limpo['duplicata'], 255), Baixa::cabido($limpo['documento'], 2000), $limpo['emissao'], $limpo['vencimento'], $limpo['portador'], $limpo['plano'], $limpo['plano'], Baixa::cabido($limpo['observacao'], 2000));
        if ($mudaValor) {
            $sql .= ', T002_Valor_Duplicata = ?';
            $valores[] = $limpo['valor'];
        }
        $valores[] = $id;
        if ($db->executar($sql . ' WHERE T002_Id = ?', $valores) === false || !self::depois($db, $contexto, $id, false) || !$db->confirmar()) {
            return self::desfazer($db);
        }
        return array('ok' => true, 'chave' => $id, 'mensagem' => 'Título alterado.');
    }

    /** @return array{0: array<string, string>, 1: array<string, string>} */
    private static function conferir(Contexto $contexto, array $dados, bool $comValor): array
    {
        $texto = static fn (string $chave): string => trim((string) ($dados[$chave] ?? ''));
        $erros = array();
        $limpo = array('duplicata' => $texto('duplicata'), 'documento' => $texto('documento'), 'observacao' => $texto('observacao'), 'portador' => $texto('portador'), 'plano' => $texto('plano'));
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
        if (!isset(Baixa::portadores($contexto)[$limpo['portador']])) {
            $erros['portador'] = Baixa::SEM_PORTADOR;
        }
        if (!isset(Lancamento::contasDoPlano($contexto)[$limpo['plano']])) {
            $erros['plano'] = 'Escolha a conta do plano.';
        }
        return array($erros, $limpo);
    }

    /** O insertAfter/updateAfter do configuracoes/T002.php, sem a projeção do FIN009. */
    private static function depois(Conexao $db, Contexto $contexto, string $id, bool $novo): bool
    {
        $passos = array();
        if ($novo) {
            $passos[] = array(
                "INSERT INTO T020 (T020_T002_Id, T020_C004_Id, T020_Data_Lancamento, T020_Historico, T020_Valor, T020_Flag_Deb_Cred)"
                . " SELECT T002_Id, ?, CURDATE(), D027_Descricao_Taxa, ROUND(D027_Taxa / 100 * T002_Valor_Duplicata, 2), 'T'"
                . ' FROM T002 INNER JOIN D027 ON D027_Id = T002_D027_Id WHERE T002_Id = ? AND D027_Taxa > 0',
                array($contexto->empresa, $id),
            );
        }
        $passos[] = array('CALL T002_Gravar_Totalizacao(?)', array($id));
        $passos[] = array('CALL T002_Baixar_Titulo(?, ?)', array($id, date('Y-m-d')));
        if ($novo) {
            $passos[] = array('INSERT INTO T002A (T002A_T002_Id) VALUES (?)', array($id));
        }
        foreach ($passos as [$sql, $valores]) {
            if ($db->executar($sql, $valores) === false) {
                error_log('[fx financeiro] o banco recusou: ' . $db->erro() . ' | ' . mb_substr($sql, 0, 200));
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
