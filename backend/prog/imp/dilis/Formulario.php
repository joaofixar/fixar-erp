<?php

namespace Fx\Prog\Imp\Dilis;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** imp003FormCadastroLI (src/hardness3/prog/imp/imp003/form.php:2507-2683). */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $terco = static fn (int $maximo): array => array('maximo' => $maximo, 'largura' => 4);
        return Construtor::de('T270', 'T270_Id')
            ->texto('T270_Numero_LI', 'Número L.I.', $terco(20))
            ->texto('T270_Numero_Destaque_NCM', 'Destaque NCM', $terco(9) + array('value' => '999'))
            ->texto('T270_Numero_Processo_Anuente', 'Processo anuente', $terco(9))
            ->texto('T270_Sigla_Orgao_Anuente', 'Órgão anuente', $terco(10))
            ->secao('Acordo e drawback')
            ->texto('T270_Regime_Acordo_Tributario', 'Regime do acordo tributário', $terco(10))
            ->texto('T270_Fundamento_Legal_Regime', 'Fundamento legal do regime', $terco(10))
            ->texto('T270_Tipo_Acordo_Tarifario', 'Tipo de acordo tarifário', $terco(50))
            ->texto('T270_Codigo_Acordo_Alardi', 'Código do acordo Aladi', $terco(9))
            ->texto('T270_Drawback_Ato_Isencao', 'Drawback, ato de isenção', $terco(9))
            ->texto('T270_Drawback_Ato_Suspensao', 'Drawback, ato de suspensão', $terco(9))
            ->secao('Pagamento')
            ->escolha('T270_Cobertura_Cambial', 'Cobertura cambial', array('' => '...', '1' => 'Com cobertura cambial', '2' => 'Sem cobertura cambial'), array('largura' => 4))
            ->texto('T270_Codigo_Motivo_Sem_Cobertura', 'Motivo sem cobertura', $terco(9))
            ->texto('T270_Modalidade_Pagamento', 'Modalidade de pagamento', $terco(20))
            ->texto('T270_Numero_Dias_Limite_Pagamento', 'Dias limite para pagamento', $terco(9))
            ->texto('T270_Codigo_Orgao_Financeiro_Internacional', 'Órgão financeiro internacional', $terco(10))
            ->areaDeTexto('T270_Informacoes_Complementares', 'Informações complementares')
            ->campo('T270_T055_Id', 'hidden', 'Item')
            ->campo('T270_T075_Id', 'hidden', 'D.I.')
            ->definicao();
    }
}
