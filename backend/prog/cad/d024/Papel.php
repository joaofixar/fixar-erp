<?php

namespace Fx\Prog\Cad\D024;

/**
 * O recorte da D024 que uma tela mostra. Cliente e fornecedor moram na mesma tabela; o que os
 * separa é o flag (D024_Flag_Cliente, D024_Flag_Fornecedor), e um registro pode ter os dois
 * (src/hardness3/prog/cad/cad001/outro.php:38-48).
 */
final class Papel
{
    private function __construct(
        /** A coluna que diz que o registro tem este papel. */
        public string $flag,
        /** A coluna do outro papel. */
        public string $outroFlag,
        /** Como o GLOSSARY.md chama quem tem o papel. */
        public string $nome,
        public string $nomeDoOutro,
        public string $plural,
        /** A seção Comercial (lista de preço, vendedor) é de quem compra da Fixar. */
        public bool $comercial,
    ) {
    }

    public static function cliente(): self
    {
        return new self('D024_Flag_Cliente', 'D024_Flag_Fornecedor', 'cliente', 'fornecedor', 'Clientes', true);
    }

    public static function fornecedor(): self
    {
        return new self('D024_Flag_Fornecedor', 'D024_Flag_Cliente', 'fornecedor', 'cliente', 'Fornecedores', false);
    }

    /** "cliente", "fornecedor" ou "cliente e fornecedor", pelos flags do registro. */
    public static function descrever(array $registro): string
    {
        $papeis = array();
        if (($registro['D024_Flag_Cliente'] ?? '') === 'S') {
            $papeis[] = 'cliente';
        }
        if (($registro['D024_Flag_Fornecedor'] ?? '') === 'S') {
            $papeis[] = 'fornecedor';
        }
        return implode(' e ', $papeis);
    }
}
