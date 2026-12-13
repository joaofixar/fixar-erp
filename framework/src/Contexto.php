<?php

namespace Fx\Framework;

/**
 * Quem pede e onde: empresa, usuário, C029 liberadas, C031 e as pastas da base.
 */
final class Contexto
{
    public function __construct(
        public array $camadas = array(),
        public ?Banco\Conexao $banco = null,
        /** @var list<int> C029 liberadas para o perfil */
        public array $permissoes = array(),
        public int $empresa = 0,
        public int $usuario = 0,
        public int $perfil = 0,
        /** @var array<string, string> C031: campo => valor da empresa atual */
        public array $configuracoes = array(),
        public string $ip = '',
        /** A pasta de dados da base (dados_usuarios/{base}), onde Regras::destinoArquivo guarda os arquivos. */
        public string $dados = '',
        /** A pasta da pessoa onde o arquivo devolvido por um comando espera ser buscado (Servico\Entrega). */
        public string $entregas = '',
        /** $g['nivelAlcada']. 4 é a alçada que edita o portador travado. */
        public int $alcada = 0,
        /** O bucket privado do ERP (o avatar). Null quando o ambiente não o configurou. */
        public ?Arquivo\Armazenador $armazenador = null,
    ) {
    }

    public function pode(int $permissao): bool
    {
        return $permissao > 0 && in_array($permissao, $this->permissoes, true);
    }

    public function configuracao(string $campo): string
    {
        return (string) ($this->configuracoes[$campo] ?? '');
    }
}
