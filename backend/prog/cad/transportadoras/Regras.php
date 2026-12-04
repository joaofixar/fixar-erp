<?php

namespace Fx\Prog\Cad\Transportadoras;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Documento as Conta;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * As regras da D022 que o legado guarda em src/hardness3/configuracoes/D022.php. Pessoa e nome
 * obrigatórios (D022.php:7-12) são o obrigatório da ficha (Formulario). A integração com o WMS
 * (D022.php:74-79 e 85-90) fica fora: a Base local não fala com o mundo.
 */
final class Regras extends Base
{
    public const DUPLICADO = 'Já existe uma transportadora com este documento:';

    /**
     * O CNPJ da jurídica e o CPF da física são obrigatórios e não se repetem na D022, salvo com a
     * conferência de duplicidade desligada na C031 (D022.php:46-71). A conta dos dígitos é a
     * validação do campo (Formulario); o inválido não chega aqui.
     */
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $pessoa = trim((string) ($pedido->campos['D022_Flag_Pessoa_Fisica_Juridica'] ?? ''));
        $campo = $pessoa === 'J' ? 'D022_Cnpj' : ($pessoa === 'F' ? 'D022_Cpf' : '');
        // Campo que o perfil não edita não chega no envio e fica como está.
        if ($campo === '' || !array_key_exists($campo, $pedido->campos)) {
            return array();
        }
        $documento = trim((string) $pedido->campos[$campo]);
        if ($documento === '') {
            return array($campo => 'Preencha o campo.');
        }
        $invalido = $campo === 'D022_Cnpj' ? Conta::cnpj($documento) : Conta::cpf($documento);
        if ($invalido !== null || $contexto->configuracao('validarCadastroClienteCnpjCpfDuplidade') === 'N') {
            return array();
        }
        $dono = self::dono($contexto, $campo, $documento, $pedido->acaoId);
        return $dono === null ? array() : array($campo => self::DUPLICADO . ' ' . $dono . '.');
    }

    /** O insertAfter (D022.php:81): toda transportadora nasce com a sua linha na D022A, ativa. */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return ctype_digit($id) ? array('INSERT INTO D022A (D022A_D022_Id) VALUES (' . $id . ')') : array();
    }

    /**
     * "NOME (id)" de quem já usa o documento, fora o próprio registro. O rDuplicidade do legado
     * (restricoes.php:74-94) compara o texto exato; aqui a pontuação não conta, porque a gravação
     * guarda sem ela e os registros antigos têm com.
     */
    private static function dono(Contexto $contexto, string $coluna, string $valor, ?string $acaoId): ?string
    {
        $sql = 'SELECT D022_Id, D022_Nome_Empresa FROM D022'
            . " WHERE REPLACE(REPLACE(REPLACE(" . $coluna . ", '.', ''), '/', ''), '-', '') = " . Literal::texto(Conta::limpo($valor));
        if ($acaoId !== null && ctype_digit($acaoId)) {
            $sql .= ' AND D022_Id <> ' . $acaoId;
        }
        $linhas = $contexto->banco?->consultar($sql . ' ORDER BY D022_Id LIMIT 1');
        if (!is_array($linhas) || !isset($linhas[0])) {
            return null;
        }
        return trim((string) $linhas[0]['D022_Nome_Empresa']) . ' (' . $linhas[0]['D022_Id'] . ')';
    }
}
