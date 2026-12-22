<?php

namespace Fx\Prog\Fin\Receber;

use Fx\Framework\Contexto;

/**
 * A agenda de cobrança do título (D085 com D085_T002_Id), que a Cobranças do legado abria pela
 * observação da linha (fin001GridAgendaCobranca) e gravava pela agenda do C.R.M.
 * (crm001FormEditarAgenda). Registrar pede a C029 157, a da entrada Cobranças do menu.
 */
final class Agenda
{
    private const PERMISSAO = 157;
    private const SEM_PERMISSAO = 'Seu perfil não tem a permissão de Cobranças.';
    private const FALHA = 'Não foi possível registrar a cobrança.';

    public static function comando(): array
    {
        return array(
            'nome' => 'registrarCobranca',
            'rotulo' => 'Registrar cobrança',
            'permissao' => self::PERMISSAO,
            'descricao' => 'Anota o contato com o cliente na agenda do título e quando retornar.',
            'campos' => array(
                array('id' => 'mensagem', 'rotulo' => 'Mensagem', 'tipo' => 'area', 'valor' => '', 'obrigatorio' => true),
                array('id' => 'retornar', 'rotulo' => 'Retornar em', 'tipo' => 'data', 'valor' => ''),
                array('id' => 'hora', 'rotulo' => 'Hora', 'tipo' => 'tempo', 'valor' => ''),
            ),
        );
    }

    /** O insert do crm001FormEditarAgenda, com o título, o cliente dele e quem registrou. */
    public static function registrar(Contexto $contexto, string $chave, array $dados): array
    {
        if (!$contexto->pode(self::PERMISSAO)) {
            return array('ok' => false, 'geral' => self::SEM_PERMISSAO);
        }
        // Comandos::executar já conferiu a C029 35 e que o título é visível; aqui ele dá o cliente.
        $titulo = Titulos::titulo($contexto, $chave);
        if ($titulo === null) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $mensagem = trim((string) ($dados['mensagem'] ?? ''));
        $retornar = trim((string) ($dados['retornar'] ?? ''));
        $hora = trim((string) ($dados['hora'] ?? ''));
        $erros = array();
        if ($mensagem === '') {
            $erros['mensagem'] = 'Escreva o que foi tratado com o cliente.';
        }
        // Sem data de retornar, o legado grava 0000-00-00 e 00:00:00 (os padrões da D085).
        $data = $retornar === '' ? '0000-00-00' : Baixa::dataIso($retornar);
        if ($data === '') {
            $erros['retornar'] = 'Data inválida.';
        }
        $horario = $hora === '' ? '00:00:00' : self::hora($hora);
        if ($horario === null) {
            $erros['hora'] = 'Hora inválida.';
        }
        if ($erros !== array()) {
            return array('ok' => false, 'erros' => $erros);
        }
        $id = $contexto->banco?->executar(
            'INSERT INTO D085 (D085_D024_Id, D085_T002_Id, D085_C007_Id, D085_C007_Id_Inclusao, D085_Data, D085_Hora,'
            . ' D085_Mensagem, D085_Data_Previsao_Retorno, D085_Hora_Previsao_Retorno, D085_Flag_Manual, D085_D021_Id)'
            // D085_D021_Id é NOT NULL e não tem padrão (infra/banco/fotografia.sql).
            . " VALUES (?, ?, ?, ?, CURDATE(), CURTIME(), ?, ?, ?, 'S', 0)",
            array((string) ($titulo['T002_D024_Id'] ?? ''), (string) $titulo['T002_Id'], (string) $contexto->usuario, (string) $contexto->usuario, $mensagem, $data, $horario),
        );
        if ($id === null || $id === false) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        return array('ok' => true, 'chave' => (string) $titulo['T002_Id'], 'mensagem' => 'Cobrança registrada.');
    }

    /** A tabela COBRANÇA do painel do inspetor: a agenda do título, do mais novo (grid.php: order by). */
    public static function historico(Contexto $contexto, string $chave): array
    {
        $linhas = !ctype_digit($chave) ? array() : ($contexto->banco?->consultar(
            'SELECT D085_Data, D085_Hora, C007_Primeiro_Nome AS Usuario, D085_Data_Previsao_Retorno, D085_Hora_Previsao_Retorno, D085_Mensagem'
            . ' FROM D085 LEFT JOIN C007 ON C007_Id = D085_C007_Id'
            . ' WHERE D085_T002_Id = ? ORDER BY D085_Data DESC, D085_Id DESC',
            array($chave),
        ) ?: array());
        return array(
            'id' => 'cobranca',
            'titulo' => 'Cobrança',
            'colunas' => array(array('rotulo' => 'Data'), array('rotulo' => 'Usuário'), array('rotulo' => 'Retornar'), array('rotulo' => 'Mensagem')),
            'linhas' => array_map(static fn (array $l): array => array(
                self::dataHora((string) ($l['D085_Data'] ?? ''), (string) ($l['D085_Hora'] ?? '')),
                (string) ($l['Usuario'] ?? ''),
                self::dataHora((string) ($l['D085_Data_Previsao_Retorno'] ?? ''), (string) ($l['D085_Hora_Previsao_Retorno'] ?? '')),
                (string) ($l['D085_Mensagem'] ?? ''),
            ), $linhas),
        );
    }

    /** 14:30 ou 14:30:00 → 14:30:00; null quando não é hora. */
    private static function hora(string $texto): ?string
    {
        if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $texto, $p) !== 1) {
            return null;
        }
        return $p[1] . ':' . $p[2] . ':' . ($p[3] ?? '00');
    }

    /** 2026-12-17 e 09:10:00 → 17/12/2026 09:10; a data zerada fica vazia, a hora zerada some. */
    private static function dataHora(string $data, string $hora): string
    {
        $texto = Titulos::data($data);
        return $texto !== '' && $hora !== '' && $hora !== '00:00:00' ? $texto . ' ' . substr($hora, 0, 5) : $texto;
    }
}
