<?php

namespace Fx\Prog\Cad\D024;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Formulario\Auditoria;
use Fx\Framework\Formulario\Documento as Conta;
use Fx\Framework\Json\Desenho;
use Fx\Framework\Tela\Base;

/**
 * O que as telas de clientes e de fornecedores têm em comum: a mesma tabela (D024), cada uma com
 * o seu papel. A tela é desenhada pelo desktop novo e a edição abre em ficha, numa aba própria.
 *
 * Um CNPJ ou CPF nunca vira um segundo cadastro. Ao sair do campo, a tela pergunta quem já usa o
 * documento (consulta "documento") e oferece o caminho: abrir o cadastro que já existe neste
 * papel, dar este papel a quem só tem o outro (comando "tornar") ou reativar quem está inativo
 * (comando "reativar").
 */
abstract class TelaDoPapel extends Base
{
    abstract public function papel(): Papel;

    public function edicao(): string
    {
        return 'ficha';
    }

    public function nome(): string
    {
        return $this->papel()->plural;
    }

    public function titulo(): string
    {
        return 'Novo ' . $this->papel()->nome;
    }

    public function tituloEditar(): string
    {
        return ucfirst($this->papel()->nome);
    }

    public function cabecalho(Contexto $contexto, array $valores, ?string $acaoId): array
    {
        if ($acaoId === null || $acaoId === '') {
            return array('titulo' => $this->titulo(), 'resumo' => array(), 'selos' => array());
        }
        $registro = Regras::registro($contexto, $acaoId) ?? array();
        $lugar = $contexto->banco?->consultar(
            'SELECT D020_Nome_Cidade AS cidade, D018_UF AS uf FROM D024'
            . ' LEFT JOIN D020 ON D020_Id = D024_D020_Id LEFT JOIN D018 ON D018_Id = D024_D018_Id'
            . ' WHERE D024_Id = ' . (ctype_digit($acaoId) ? $acaoId : '0')
        );
        $lugar = is_array($lugar) && isset($lugar[0]) ? $lugar[0] : array();
        $selos = array();
        foreach (array('D024_Flag_Cliente' => 'Cliente', 'D024_Flag_Fornecedor' => 'Fornecedor') as $flag => $texto) {
            if (($registro[$flag] ?? '') === 'S') {
                $selos[] = $texto;
            }
        }
        if (($registro['D024_Flag_Pre_Cadastro'] ?? '') === 'S') {
            $selos[] = 'Pré-cadastro';
        }
        if (($registro['D024_Flag_Ativo'] ?? 'S') === 'N') {
            $selos[] = 'Inativo';
        }
        return array(
            'titulo' => (string) ($registro['D024_Nome_Empresa'] ?? ''),
            'resumo' => array(
                array('rotulo' => 'Código', 'valor' => $acaoId),
                array('rotulo' => 'Cidade', 'valor' => (string) ($lugar['cidade'] ?? '')),
                array('rotulo' => 'UF', 'valor' => (string) ($lugar['uf'] ?? '')),
            ),
            'selos' => $selos,
        );
    }

    /** O inspetor da bancada: o cabeçalho, CADASTRO, FINANCEIRO e os títulos e pedidos no painel. */
    public function inspetor(Contexto $contexto, string $chave, string $aba): ?array
    {
        $proprio = Inspecao::daPessoa($contexto, $this->papel(), $chave);
        return $proprio === null ? null : array('cabecalho' => $this->cabecalho($contexto, array(), $chave)) + $proprio;
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== 'documento') {
            return null;
        }
        $campo = (string) ($dados['campo'] ?? '');
        $valor = trim((string) ($dados['valor'] ?? ''));
        $acaoId = (string) ($dados['chave'] ?? '');
        if (!in_array($campo, array('D024_Cnpj', 'D024_Cpf'), true)) {
            return null;
        }
        if ($valor === '') {
            return array('tom' => 'ok');
        }
        $invalido = $campo === 'D024_Cnpj' ? Conta::cnpj($valor) : Conta::cpf($valor);
        if ($invalido !== null) {
            return array('tom' => 'erro', 'mensagem' => $invalido);
        }
        $dono = Documento::dono($contexto->banco, $campo, $valor, $acaoId !== '' ? $acaoId : null);
        if ($dono === null) {
            return array('tom' => 'ok');
        }
        return $this->jaCadastrado($contexto, $campo, $dono);
    }

    public function abasDaLista(): array
    {
        return Lista::abas();
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return Lista::daAba($nome, $contexto, $this->papel());
    }

    /**
     * As abas do registro gravado no cad001tabCadastro (src/hardness3/prog/cad/cad001/tab.php:54-71).
     * Contatos e Documentos punham o formulário em cima da lista; Endereços abria em janela.
     * Ficam de fora Agenda (vai com o CRM), Créditos (vai com o fin001) e Sintegra (consulta de
     * CNPJ, ticket 34).
     */
    public function filhas(): array
    {
        return array(
            'contatos' => array('rotulo' => 'Contatos', 'tela' => 'cad/contatos', 'coluna' => 'D013_D024_Id', 'edicao' => 'aoLado'),
            'enderecos' => array('rotulo' => 'Endereços', 'tela' => 'cad/enderecos', 'coluna' => 'D148_D024_Id'),
            'documentos' => array('rotulo' => 'Documentos', 'tela' => 'cad/documentos', 'coluna' => 'D087_D024_Id', 'edicao' => 'aoLado'),
        );
    }

    /** A lixeira da grade do cad001 (grid.php:30), que o excluirLinha do legado atende. */
    public function exclui(): bool
    {
        return true;
    }

    /** Juntar fica na ficha do cadastro que sai, com a 103 do botão do cad001 (grid.php:152). */
    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        return array(array(
            'nome' => 'juntar',
            'rotulo' => 'Juntar a outro cadastro',
            'permissao' => 103,
            'perigo' => true,
            'campos' => array(array('id' => 'D024_Id_Novo', 'rotulo' => 'Código do cadastro que fica', 'tipo' => 'inteiro')),
        ));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome === 'juntar') {
            return $this->juntar($contexto, $dados);
        }
        if ($nome !== 'tornar' && $nome !== 'reativar') {
            return null;
        }
        $papel = $this->papel();
        $id = (string) ($dados['chave'] ?? '');
        $registro = Regras::registro($contexto, $id);
        if ($registro === null || !Regras::daEmpresa($contexto, $registro)) {
            return array('ok' => false, 'geral' => 'Cadastro não encontrado.');
        }
        $permissao = $this->permissao();
        if (($permissao !== null && !$contexto->pode($permissao)) || Regras::travado($contexto, $registro)) {
            return array('ok' => false, 'geral' => self::SEM_PERMISSAO);
        }
        $inativo = ($registro['D024_Flag_Ativo'] ?? 'S') === 'N';
        if ($nome === 'tornar' && $inativo) {
            return array('ok' => false, 'geral' => 'Este cadastro está inativo. Reative para usá-lo.');
        }
        $mudancas = array($papel->flag . " = 'S'");
        if ($nome === 'reativar') {
            $mudancas[] = "D024_Flag_Ativo = 'S'";
        }
        $sql = 'UPDATE D024 SET ' . implode(', ', $mudancas) . ', D024_Data_Atualizacao = NOW() WHERE D024_Id = ' . $id;
        $banco = $contexto->banco;
        if ($banco === null || $banco->executar($sql) === false) {
            return array('ok' => false, 'geral' => 'Não foi possível gravar na base local.');
        }
        // Como a gravação do formulário: a T162 é MyISAM, e só o que foi gravado é auditado.
        $auditoria = Auditoria::sql(
            'U',
            'D024',
            $id,
            Auditoria::alterados($registro, Regras::registro($contexto, $id) ?? array()),
            $sql,
            $contexto->usuario,
            $contexto->ip,
        );
        if ($auditoria !== '') {
            $banco->executar($auditoria);
        }
        return array('ok' => true, 'chave' => $id);
    }

    /**
     * O cadastro da ficha (chave) sai e o D024_Id_Novo fica com tudo o que apontava para ele. Sem
     * confirmado=S, só confere e devolve a pergunta com os dois nomes.
     */
    private function juntar(Contexto $contexto, array $dados): array
    {
        $permissao = $this->permissao();
        if (($permissao !== null && !$contexto->pode($permissao)) || !$contexto->pode(103)) {
            return array('ok' => false, 'geral' => Desenho::SEM_PERMISSAO_DO_COMANDO);
        }
        $antigoId = (string) ($dados['chave'] ?? '');
        $novoId = trim((string) ($dados['D024_Id_Novo'] ?? ''));
        // As mensagens do gJuntarCodigos (funcoesGerais.php:317).
        if ((int) $antigoId <= 0 || (int) $novoId <= 0 || !ctype_digit($novoId)) {
            return array('ok' => false, 'erros' => array('D024_Id_Novo' => 'Os dois códigos devem ser preenchidos.'));
        }
        if ((int) $antigoId === (int) $novoId) {
            return array('ok' => false, 'erros' => array('D024_Id_Novo' => 'Os códigos não podem ser o mesmo.'));
        }
        $antigo = Regras::registro($contexto, $antigoId);
        if ($antigo === null || !Regras::daEmpresa($contexto, $antigo)) {
            return array('ok' => false, 'geral' => 'Cadastro não encontrado.');
        }
        $novo = Regras::registro($contexto, $novoId);
        if ($novo === null || !Regras::daEmpresa($contexto, $novo)) {
            return array('ok' => false, 'erros' => array('D024_Id_Novo' => 'Cadastro não encontrado.'));
        }
        if (($dados['confirmado'] ?? '') !== 'S') {
            return array('ok' => false, 'confirmar' => 'Juntar ' . Regras::identificar($antigo) . ' em ' . Regras::identificar($novo)
                . '? Tudo o que aponta para o ' . $antigoId . ' passa para o ' . $novoId . ', e o ' . $antigoId
                . ' é apagado. Não dá para desfazer.');
        }
        $banco = $contexto->banco;
        if ($banco === null || !$banco->iniciar()) {
            return array('ok' => false, 'geral' => 'Não foi possível gravar na base local.');
        }
        $passos = array();
        $erro = Juntar::executar($banco, (int) $antigoId, (int) $novoId, $passos);
        if ($erro !== null || !$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => $erro ?? 'Não foi possível gravar na base local.');
        }
        // Como a gravação do formulário: a T162 é MyISAM, e só o que foi gravado é auditado.
        $auditoria = Auditoria::sql('D', 'D024', $antigoId, array_map(static fn ($valor): array => array($valor, null), $antigo), implode('; ', $passos), $contexto->usuario, $contexto->ip);
        if ($auditoria !== '') {
            $banco->executar($auditoria);
        }
        return array('ok' => true, 'chave' => $novoId);
    }

    /**
     * O documento já tem dono. O que a tela diz e oferece depende de onde o dono está:
     * inativo, já neste papel, ou só no outro papel.
     */
    private function jaCadastrado(Contexto $contexto, string $campo, array $dono): array
    {
        $papel = $this->papel();
        $quem = Regras::identificar($dono);
        $registro = array('chave' => (string) $dono['D024_Id'], 'titulo' => (string) ($dono['D024_Nome_Empresa'] ?? ''));
        $como = Papel::descrever($dono);
        if (($dono['D024_Flag_Ativo'] ?? 'S') === 'N') {
            return array(
                'tom' => 'atencao',
                'mensagem' => 'Já cadastrado e inativo: ' . $quem . '.',
                'registro' => $registro,
                'acao' => array('comando' => 'reativar', 'rotulo' => 'Reativar como ' . $papel->nome),
            );
        }
        if (($dono[$papel->flag] ?? '') === 'S') {
            // Com a conferência de duplicidade desligada pela empresa, o aviso não impede de gravar.
            return array(
                'tom' => Regras::confereDuplicidade($contexto, $campo) ? 'erro' : 'atencao',
                'mensagem' => 'Já cadastrado como ' . $papel->nome . ': ' . $quem . '.',
                'registro' => $registro,
                'acao' => array('rotulo' => 'Abrir cadastro'),
            );
        }
        return array(
            'tom' => 'atencao',
            'mensagem' => 'Já cadastrado' . ($como !== '' ? ' como ' . $como : '') . ': ' . $quem . '.',
            'registro' => $registro,
            'acao' => array('comando' => 'tornar', 'rotulo' => 'Tornar também ' . $papel->nome),
        );
    }
}
