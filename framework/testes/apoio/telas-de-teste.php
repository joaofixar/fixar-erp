<?php

namespace Fx\Prog\Tst\Tst001 {

    use Fx\Framework\Construtor\Formulario as Construtor;
    use Fx\Framework\Construtor\Grade as ConstrutorGrade;
    use Fx\Framework\Contexto;
    use Fx\Framework\Definicao;
    use Fx\Framework\Tela\Base;
    use Fx\Framework\Tela\Parte;
    use Fx\Framework\Tela\Regras as RegrasBase;

    final class Tela extends Base
    {
        public function permissao(): ?int
        {
            return 5;
        }

        public function titulo(): string
        {
            return 'Teste';
        }
    }

    final class Grade implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            $grade = ConstrutorGrade::de('X001')
                ->juntar('left join X002 on X002_Id=X001_X002_Id')
                ->onde("X001_Ativo='S'")
                ->agrupar('X001_Id')
                ->coluna('X001_Id', 'Código')
                ->oculta('X001_Cor')
                ->filtro('X001_Nome, X001_Apelido', 'Nome')
                ->filtroEscolha('X001_Tipo', 'Tipo', array('A' => 'Alfa'))
                ->corDaLinha('X001_Cor', array('V' => 'linhaVermelho'));
            if ($contexto->configuracao('separar') === 'S') {
                $grade->onde('X001_Empresa = ' . $contexto->empresa);
            }
            return $grade->definicao();
        }
    }

    final class Formulario implements Parte
    {
        public function definicao(Contexto $contexto): Definicao
        {
            return Construtor::de('X001', 'X001_Id')
                ->texto('X001_Nome', 'Nome', array('required' => true))
                ->escolha('X001_Tipo', 'Tipo', array('A' => 'Alfa'))
                ->escolhaDaBase('X001_X002_Id', 'Grupo', 'X002', 'X002_Id', 'X002_Nome', '', true)
                ->dependeDe('X001_X002_Id', 'X002_X003_Id', 'X001_X003_Id')
                ->data('X001_Data', 'Data')
                ->somenteLeitura('X001_Data')
                ->definicao();
        }
    }

    final class Regras extends RegrasBase
    {
        public function depoisDeAlterar(Contexto $contexto, string $id): array
        {
            return array('UPDATE X001 SET X001_Alterado = NOW() WHERE X001_Id = ' . (int) $id);
        }
    }
}

namespace Fx\Prog\Tst\Tst002 {

    use Fx\Framework\Tela\Base;

    // Tela só com Tela.php: sem grade, sem formulário, regras padrão.
    final class Tela extends Base
    {
        public function permissao(): ?int
        {
            return null;
        }

        public function titulo(): string
        {
            return 'Vazia';
        }
    }
}
