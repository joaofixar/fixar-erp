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
 *                          tipo (escolha|texto|valor), opcoes: [{valor, rotulo}], valor, padrao,
 *                          alterada, explicacao}]}]}, mais o aviso de quando o Hardness passa a usar;
 *  POST comando/gravar/    secao + valores[campo], só as chaves que a pessoa mudou (uma escolha fora das
 *                          opções é recusada, e um valor antigo fora delas não deve travar a seção);
 *                          'valor' vai e volta com ponto decimal, como na C031 (aceita 1.234,50);
 *                          grava só as chaves da seção, só na empresa atual;
 *                          {ok: true, aviso} ou {ok: false, geral} / {ok: false, erros: {campo: texto}};
 *  POST comando/padrao/    chave: volta a chave ao C031_Valor_Padrao da empresa atual.
 *
 * Geral e Cadastros pedem a C029 185 ou o administrador (a conta 63 antes da virada, docs/adr/0061); Interface (o tamanho da fonte, na C007 de quem
 * está na sessão) é de todos (cad058/tab.php:7-30).
 */
final class Tela extends Base
{
    public const FALHA = 'Não foi possível ler as opções.';
    public const FALHA_GRAVAR = 'Não foi possível gravar.';
    public const SEM_CHAVE = 'Opção desconhecida ou fora do seu acesso.';
    public const SEM_SECAO = 'Seção desconhecida ou fora do seu acesso.';
    public const FORA_DAS_OPCOES = 'Escolha uma das opções.';
    public const NAO_NUMERO = 'Informe um número.';
    public const NADA = 'Nenhuma opção da seção foi enviada.';
    // A C031 fica na sessão e no APC do Hardness (docs/adr/0023): não há recarga barata.
    public const AVISO = 'O Hardness passa a usar a mudança no próximo login.';

    private const PERMISSAO = 185;
    private const FONTE = 'C007_Tamanho_Fonte_Sistema';
    private const INTERFACE = array('rotulo' => 'Interface', 'grupos' => array(
        'geral' => array('rotulo' => 'Geral', 'chaves' => array(
            self::FONTE => array('rotulo' => 'Tamanho da fonte', 'tipo' => 'escolha', 'opcoes' => array('12' => 'Pequeno', '13' => 'Médio', '14' => 'Grande')),
        )),
    ));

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
        if ($nome !== 'opcoes') {
            return null;
        }
        $banco = $contexto->banco;
        if ($banco === null || $contexto->empresa <= 0) {
            return array('erro' => self::FALHA);
        }
        $c031 = $this->c031($contexto);
        $fonte = $banco->consultar('SELECT ' . self::FONTE . ' FROM C007 WHERE C007_Id = ?', array($contexto->usuario));
        if ($c031 === false || $fonte === false) {
            return array('erro' => self::FALHA);
        }
        $linhas = $c031;
        $linhas[self::FONTE] = array('C031_Valor' => (string) ($fonte[0][self::FONTE] ?? ''));
        $secoes = array();
        foreach ($this->secoes($contexto) as $id => $secao) {
            $grupos = array();
            foreach ($secao['grupos'] as $idGrupo => $grupo) {
                $campos = array();
                foreach ($grupo['chaves'] as $campo => $chave) {
                    $linha = $linhas[$campo] ?? array();
                    $valor = isset($linha['C031_Valor']) ? (string) $linha['C031_Valor'] : null;
                    $padrao = isset($linha['C031_Valor_Padrao']) ? (string) $linha['C031_Valor_Padrao'] : null;
                    $campos[] = array(
                        'campo' => $campo,
                        'rotulo' => $chave['rotulo'],
                        'tipo' => $chave['tipo'],
                        'opcoes' => array_map(static fn ($v, $r): array => array('valor' => (string) $v, 'rotulo' => $r), array_keys($chave['opcoes'] ?? array()), $chave['opcoes'] ?? array()),
                        'valor' => $valor,
                        'padrao' => $padrao,
                        'alterada' => $padrao !== null && $valor !== $padrao,
                        'explicacao' => (string) ($linha['C031_Observacao'] ?? ''),
                    );
                }
                $grupos[] = array('id' => $idGrupo, 'rotulo' => $grupo['rotulo'], 'campos' => $campos);
            }
            $secoes[] = array('id' => $id, 'rotulo' => $secao['rotulo'], 'grupos' => $grupos);
        }
        return array('secoes' => $secoes, 'aviso' => self::AVISO);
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
            if ($chave === self::FONTE || $this->secaoDaChave($secoes, $chave) === null) {
                return array('ok' => false, 'geral' => self::SEM_CHAVE);
            }
            $gravou = $banco->executar('UPDATE C031 SET C031_Valor = C031_Valor_Padrao WHERE C031_C004_Id = ? AND C031_Campo = ?', array($contexto->empresa, $chave));
            return $gravou === false ? array('ok' => false, 'geral' => self::FALHA_GRAVAR) : array('ok' => true, 'aviso' => self::AVISO);
        }
        $secao = (string) ($dados['secao'] ?? '');
        if (!isset($secoes[$secao])) {
            return array('ok' => false, 'geral' => self::SEM_SECAO);
        }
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
                if ($chave['tipo'] === 'escolha' && !array_key_exists($valor, $chave['opcoes'])) {
                    $erros[$campo] = self::FORA_DAS_OPCOES;
                } elseif ($chave['tipo'] === 'valor' && $valor !== '') {
                    // Como o gCorrigeNumeroInverte do CAD058::atualizarConfGlobal: 1.234,50 vira 1234.50.
                    $valor = str_contains($valor, ',') ? str_replace(array('.', ','), array('', '.'), $valor) : $valor;
                    if (!is_numeric($valor)) {
                        $erros[$campo] = self::NAO_NUMERO;
                    }
                }
                $gravar[$campo] = $valor;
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
                    $secao['grupos'][$idGrupo]['chaves'] = array_filter($grupo['chaves'], static fn (array $chave): bool => empty($chave['root']) || $administrador);
                }
                $secoes[$id] = $secao;
            }
        }
        $secoes['interface'] = self::INTERFACE;
        return $secoes;
    }

    private function secaoDaChave(array $secoes, string $chave): ?string
    {
        foreach ($secoes as $id => $secao) {
            foreach ($secao['grupos'] as $grupo) {
                if (isset($grupo['chaves'][$chave])) {
                    return $id;
                }
            }
        }
        return null;
    }

    /** @return array<string, array<string, mixed>>|false as linhas da C031 da empresa atual, por campo */
    private function c031(Contexto $contexto): array|false
    {
        $linhas = $contexto->banco->consultar('SELECT C031_Campo, C031_Valor, C031_Valor_Padrao, C031_Observacao FROM C031 WHERE C031_C004_Id = ?', array($contexto->empresa));
        return $linhas === false ? false : array_column($linhas, null, 'C031_Campo');
    }
}
