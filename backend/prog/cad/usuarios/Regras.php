<?php

namespace Fx\Prog\Cad\Usuarios;

use Fx\Dominio\Usuario\CaixaDeEmail;
use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Seguranca\Senha;
use Fx\Framework\Tela\Regras as Base;

/**
 * O recorte dos ativos (C007_Ativo = S), a regra do login, a senha inicial e a caixa de e-mail no
 * provedor do ambiente (ADR 0070, CaixaDeEmail); Usuariosinativos\Regras troca o recorte. A conta 63 é a
 * especial e fica na porta do Hardness (ADR 0027): não abre nem grava aqui.
 */
class Regras extends Base
{
    protected const ATIVO = 'S';
    public const SENHA = 'fx_senha_inicial';
    public const CONFIRMACAO = 'fx_senha_confirmacao';
    public const SENHA_NA_ALTERACAO = 'A senha se troca pelo comando Alterar senha.';

    /**
     * As colunas da senha inicial, conferida em erros() e gravada em depoisDeIncluir(), na mesma
     * gravação: a Regras é uma só por pedido.
     *
     * @var array<string, ?string>|null
     */
    private ?array $senhaInicial = null;

    /** O envio da gravação, para o depoisDeIncluir e o depoisDeAlterar escreverem a caixa. */
    private array $campos = array();

    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($id === '63' || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco?->consultar('SELECT C007_Ativo FROM C007 WHERE C007_Id = ?', array($id));
        return is_array($linhas) && ($linhas[0]['C007_Ativo'] ?? null) === static::ATIVO;
    }

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $this->campos = $pedido->campos;
        return $this->errosDoLogin($contexto, $pedido) + $this->errosDaSenha($pedido)
            + CaixaDeEmail::erros(CaixaDeEmail::gravada($contexto, (string) $pedido->acaoId), $pedido->campos);
    }

    public function calcular(Contexto $contexto, array $valores, string $campo): array
    {
        return CaixaDeEmail::calculo($valores, $campo);
    }

    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return CaixaDeEmail::gravacao($id, $this->campos);
    }

    /** form.php:278: o hash da senha inicial, com a data da troca, e a caixa de e-mail. */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        $caixa = CaixaDeEmail::gravacao($id, $this->campos);
        if ($this->senhaInicial === null) {
            return $caixa;
        }
        $pares = array();
        foreach ($this->senhaInicial as $coluna => $valor) {
            $pares[] = $coluna . ' = ' . ($valor === null ? 'NULL' : Literal::texto($valor));
        }
        return array_merge(array('UPDATE C007 SET ' . implode(', ', $pares) . ' WHERE C007_Id = ' . Literal::texto($id)), $caixa);
    }

    /** form.php:266-283: o login não pode ser o de outro usuário ativo. */
    private function errosDoLogin(Contexto $contexto, Pedido $pedido): array
    {
        $login = trim((string) ($pedido->campos['C007_Login'] ?? ''));
        if ($login === '') {
            return array();
        }
        $outros = $contexto->banco?->consultar(
            "SELECT CONCAT(C007_Id, ' - ', C007_Primeiro_Nome) AS usuario FROM C007 WHERE C007_Login = ? AND C007_Id <> ? AND C007_Ativo = 'S'",
            array($login, (string) ($pedido->acaoId ?? '')),
        );
        if (!is_array($outros) || $outros === array()) {
            return array();
        }
        return array('C007_Login' => 'Esse login já está sendo utilizado pelos usuários: ' . implode(', ', array_column($outros, 'usuario')) . '.');
    }

    /** form.php:270-278: na inclusão a senha passa pela política (SegurancaSenha::validarNovaSenha). */
    private function errosDaSenha(Pedido $pedido): array
    {
        $this->senhaInicial = null;
        $senha = (string) ($pedido->campos[self::SENHA] ?? '');
        $confirmacao = (string) ($pedido->campos[self::CONFIRMACAO] ?? '');
        if ($pedido->acaoId !== null && $pedido->acaoId !== '') {
            return $senha === '' && $confirmacao === '' ? array() : array(self::SENHA => self::SENHA_NA_ALTERACAO);
        }
        $erros = array();
        foreach (Senha::errosDaTroca($senha, $confirmacao, array()) as $erro) {
            $campo = $erro === Senha::CONFIRMACAO ? self::CONFIRMACAO : self::SENHA;
            $erros[$campo] = isset($erros[$campo]) ? $erros[$campo] . ' ' . $erro : $erro;
        }
        if ($erros === array()) {
            $this->senhaInicial = Senha::gravacao($senha, array(), new \DateTimeImmutable('today'));
        }
        return $erros;
    }
}
