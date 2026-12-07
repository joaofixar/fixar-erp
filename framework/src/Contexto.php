<?php

namespace Fx\Framework;

/**
 * Quem pede e onde: o que o legado espalha no $g (empresa, usuário, C029, C031) num objeto só.
 */
final class Contexto
{
    public function __construct(
        public array $camadas = array(),
        public ?Banco\Conexao $banco = null,
        /** @var list<int> C029 liberadas para o perfil */
        public array $permissoes = array(),
        public ?string $preCadastro = null,
        public int $empresa = 0,
        public int $usuario = 0,
        public int $perfil = 0,
        /** @var array<string, string> C031: campo => valor da empresa atual */
        public array $configuracoes = array(),
        public string $ip = '',
        /** Raiz do Hardness, para o Leitor; null usa src/hardness3. */
        public ?string $raiz = null,
        /** A pasta da pessoa onde o arquivo devolvido por um comando espera ser buscado (Servico\Entrega). */
        public string $entregas = '',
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

    /**
     * O $g que os programas do legado leem, para o Leitor capturar com os valores reais.
     */
    public function g(): array
    {
        return array(
            'C031' => $this->configuracoes,
            'empresaAtual' => $this->empresa,
            'usuarioAtual' => $this->usuario,
            'c029Ids' => array_fill_keys($this->permissoes, true),
        );
    }
}
