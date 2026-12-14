<?php

namespace Fx\Prog\Cad\D024;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Documento as Conta;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Base as Tela;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Ven\Crm\Carteira;

/**
 * As regras da D024 que o legado guarda em src/hardness3/configuracoes/D024.php, para as telas de
 * clientes e de fornecedores. Cada regra cita a linha de onde veio.
 */
abstract class Regras extends Base
{
    public const DUPLICADO = 'Já existe um cadastro com este documento.';

    /** O vendedor principal antes da alteração, para o gatilho da data de ativo. */
    private ?string $vendedorAntes = null;

    abstract protected function papel(): Papel;

    /** O registro é desta tela se tem o flag do papel (e, separando por empresa, se é da empresa atual). */
    public function pertence(Contexto $contexto, string $id): bool
    {
        $registro = self::registro($contexto, $id);
        if ($registro === null || ($registro[$this->papel()->flag] ?? '') !== 'S') {
            return false;
        }
        // O vendedor de fato só abre o cliente da carteira dele (Carteira.php).
        if ($this->papel()->comercial && !Carteira::cliente($contexto, $id)) {
            return false;
        }
        return self::daEmpresa($contexto, $registro);
    }

    /**
     * restricaoTravar (D024.php:5-15): alterar um cadastro que já saiu do pré-cadastro exige a 103.
     */
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        if ($pedido->acaoId === null || $pedido->acaoId === '') {
            return null;
        }
        return self::travado($contexto, self::registro($contexto, $pedido->acaoId)) ? Tela::SEM_PERMISSAO : null;
    }

    /** restricaoTravar (D024.php:5-15): excluir também exige a 103 fora do pré-cadastro. */
    public function recusaExcluir(Contexto $contexto, string $id): ?string
    {
        return self::travado($contexto, self::registro($contexto, $id)) ? Tela::SEM_PERMISSAO : null;
    }

    /**
     * O nome fantasia vazio recebe a razão social (prog/cad/cad001/form_func-js.php:57-61, ligado no
     * onchange do nome em form.php:109). O Fantasia que não veio no envio fica como está gravado.
     */
    public function calcular(Contexto $contexto, array $valores, string $campo): array
    {
        $fantasia = $valores['D024_Nome_Fantasia'] ?? null;
        $nome = trim((string) ($valores['D024_Nome_Empresa'] ?? ''));
        if (!is_string($fantasia) || trim($fantasia) !== '' || $nome === '') {
            return array();
        }
        return array('valores' => array('D024_Nome_Fantasia' => $nome));
    }

    /**
     * restricaoIncluirUpdate de CRT, CNPJ e CPF (D024.php:53-56 e 61-126). As que só pedem o campo
     * preenchido estão no formulário (Ficha, 'obrigatorio').
     */
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $atual = $pedido->acaoId !== null && $pedido->acaoId !== '' ? self::registro($contexto, $pedido->acaoId) : null;
        $this->vendedorAntes = $atual === null ? null : (string) ($atual['D024_C007_Vendedor_Interno'] ?? '');
        // O campo que a tela não enviou (o perfil não o edita) vale o que está gravado.
        $valor = static function (string $campo) use ($pedido, $atual): string {
            $enviado = $pedido->campos[$campo] ?? ($atual[$campo] ?? '');
            return is_array($enviado) ? '' : trim((string) $enviado);
        };
        $erros = array();
        $pessoa = $valor('D024_Flag_Pessoa_Fisica_Juridica');
        $preCadastro = $valor('D024_Flag_Pre_Cadastro');
        if (
            array_key_exists('D024_Codigo_Regime_Tributario', $pedido->campos)
            && $preCadastro === 'N' && $pessoa !== 'I'
            && $valor('D024_Codigo_Regime_Tributario') === ''
        ) {
            $erros['D024_Codigo_Regime_Tributario'] = 'Preencha o campo.';
        }
        // O cadastro do cupom fiscal não tem documento (D024.php:64 e 98).
        $cupom = $contexto->configuracao('codigoClienteCupomFiscal');
        if ($cupom !== '' && $pedido->acaoId === $cupom) {
            return $erros;
        }
        $campo = $pessoa === 'J' ? 'D024_Cnpj' : ($pessoa === 'F' ? 'D024_Cpf' : '');
        // Na alteração, o documento que o perfil não edita não chega no envio e fica como está.
        if ($campo === '' || ($atual !== null && !array_key_exists($campo, $pedido->campos))) {
            return $erros;
        }
        $documento = $valor($campo);
        // Fora do pré-cadastro o documento é obrigatório; de fornecedor, sempre (D024.php:65 e 99).
        $exigido = $preCadastro === 'N'
            || $this->papel()->nome === 'fornecedor'
            || $contexto->configuracao('validarCPFCNPJPreCadastro') === 'S';
        if ($documento === '') {
            if ($exigido) {
                $erros[$campo] = 'Preencha o campo.';
            }
            return $erros;
        }
        // A conta dos dígitos é a validação do campo (Ficha); o inválido não chega aqui.
        if (($campo === 'D024_Cnpj' ? Conta::cnpj($documento) : Conta::cpf($documento)) !== null) {
            return $erros;
        }
        if (self::confereDuplicidade($contexto, $campo)) {
            $dono = Documento::dono($contexto->banco, $campo, $documento, $pedido->acaoId);
            if ($dono !== null) {
                $erros[$campo] = self::DUPLICADO . ' ' . self::identificar($dono) . '.';
            }
        }
        return $erros;
    }

    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        if (!ctype_digit($id)) {
            return array();
        }
        $papel = $this->papel();
        // Quem nasce numa tela nasce com o papel dela e sem o outro, como a inclusão de cliente pelo
        // orçamento e a de fornecedor pela cotação (cad001/form.php:3040-3041 e 3649-3650). A data
        // de cadastro é a do dia (form.php:220).
        $comandos = array(
            'UPDATE D024 SET ' . $papel->flag . " = 'S', " . $papel->outroFlag . " = 'N', D024_Data_Cadastro = CURDATE()"
            . ' WHERE D024_Id = ' . $id,
        );
        // cad001FormCadastro: com separarClientePorEmpresa, o cadastro nasce na empresa atual.
        if ($contexto->configuracao('separarClientePorEmpresa') === 'S') {
            $comandos[] = 'UPDATE D024 SET D024_C004_Id = ' . $contexto->empresa . ' WHERE D024_Id = ' . $id;
        }
        return array_merge($comandos, $this->naCarteira($contexto, $id));
    }

    /**
     * Gatilho updateAfter da D024 (D024.php:193-207): trocar o vendedor principal renova a data de
     * ativo, e toda alteração marca a data de atualização. A integração com o WMS fica fora: a Base
     * local não fala com o mundo.
     */
    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        if (!ctype_digit($id)) {
            return array();
        }
        $comandos = array();
        if ($this->vendedorAntes !== null) {
            $comandos[] = 'UPDATE D024 SET D024_Data_Ativo = CURDATE() WHERE D024_Id = ' . $id
                . " AND IFNULL(D024_C007_Vendedor_Interno, '') <> " . Literal::texto($this->vendedorAntes);
        }
        $comandos[] = 'UPDATE D024 SET D024_Data_Atualizacao = NOW() WHERE D024_Id = ' . $id;
        return array_merge($comandos, $this->naCarteira($contexto, $id));
    }

    /** O cliente que o vendedor de fato inclui ou altera fica (ou continua) na carteira dele. */
    private function naCarteira(Contexto $contexto, string $id): array
    {
        $vendedor = $this->papel()->comercial ? Carteira::vendedor($contexto) : 0;
        if ($vendedor <= 0) {
            return array();
        }
        return array('UPDATE D024 SET D024_C007_Vendedor_Interno = ' . $vendedor . ' WHERE D024_Id = ' . $id);
    }

    /** O registro, com o que as regras olham; null se não existe. */
    public static function registro(Contexto $contexto, ?string $id): ?array
    {
        if ($contexto->banco === null || $id === null || !ctype_digit($id)) {
            return null;
        }
        $linhas = $contexto->banco->consultar('SELECT * FROM D024 WHERE D024_Id = ' . $id . ' LIMIT 1');
        return is_array($linhas) && isset($linhas[0]) && is_array($linhas[0]) ? $linhas[0] : null;
    }

    /** restricaoTravar (D024.php:5-15). */
    public static function travado(Contexto $contexto, ?array $registro): bool
    {
        return $registro !== null && ($registro['D024_Flag_Pre_Cadastro'] ?? '') === 'N' && !$contexto->pode(103);
    }

    /** grid.php do cad001: com separarClientePorEmpresa, só os da empresa atual e os sem empresa. */
    public static function daEmpresa(Contexto $contexto, array $registro): bool
    {
        if ($contexto->configuracao('separarClientePorEmpresa') !== 'S') {
            return true;
        }
        $empresa = (int) ($registro['D024_C004_Id'] ?? 0);
        return $empresa === 0 || $empresa === $contexto->empresa;
    }

    /**
     * A empresa pode desligar a conferência de duplicidade: do CNPJ na C031 (D024.php:71), do CPF
     * na C020 (D024.php:104; a linha da empresa atual, como em bibliotecas/classes/INDEX.php:30).
     */
    public static function confereDuplicidade(Contexto $contexto, string $campo): bool
    {
        if ($campo === 'D024_Cnpj') {
            return $contexto->configuracao('validarCadastroClienteCnpjCpfDuplidade') !== 'N';
        }
        $linhas = $contexto->banco?->consultar(
            'SELECT C020_Cliente_Validar_Duplicidade_CNPJ_CPF AS confere FROM C020 WHERE C020_C004_Id = ' . $contexto->empresa
        );
        return !(is_array($linhas) && ($linhas[0]['confere'] ?? '') === 'N');
    }

    /** "ACME LTDA (15)". */
    public static function identificar(array $registro): string
    {
        return trim((string) ($registro['D024_Nome_Empresa'] ?? '')) . ' (' . (string) ($registro['D024_Id'] ?? '') . ')';
    }
}
