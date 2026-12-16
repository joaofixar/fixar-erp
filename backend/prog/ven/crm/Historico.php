<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Dominio\Email\Historico as Envios;
use Fx\Dominio\Usuario\Avatar;
use Fx\Framework\Contexto;

/**
 * O histórico que a janela lista. O pedido usa a T178 (ven002/grid.php:1356). O orçamento
 * não tem tabela própria: a linha de aprovação fica na T178 com a observação T003:{id},
 * e a geração aparece pela T178 do pedido ligado.
 */
final class Historico
{
    private const IMPRESSAO = 'Enviou para impressão';

    /**
     * Mais recente primeiro (ORDER BY T178_Id DESC).
     *
     * @param list<string> $pedidos
     * @return list<array{quando: string, quem: string, texto: string, usuario: int}>|null
     */
    public static function orcamento($banco, string $id, array $pedidos): ?array
    {
        $filtros = array('T178_Observacao = ' . Apoio::texto('T003:' . $id));
        $ids = array_values(array_filter($pedidos, static fn (string $pedido): bool => ctype_digit($pedido)));
        if ($ids !== array()) {
            $filtros[] = 'T178_T005_Id IN (' . implode(', ', $ids) . ')';
        }
        return self::linhas($banco, implode(' OR ', $filtros));
    }

    /**
     * A decisão da análise comercial do orçamento. O Aprovar passa pelo VEN005 do legado, que
     * grava quem e quando na T003 (Liberou_Alcada_C007_Id e _Data) e não escreve na T178; o Negar segue o
     * mesmo VEN005. A linha entra na ordem da data, como as da T178.
     *
     * @param list<array{quando: string, quem: string, texto: string, usuario: int}> $eventos
     * @return list<array{quando: string, quem: string, texto: string, usuario: int}>
     */
    public static function comDecisao(array $eventos, array $linha): array
    {
        $liberacao = trim((string) ($linha['T003_Flag_Status_Liberacao'] ?? ''));
        $quando = trim((string) ($linha['T003_Liberou_Alcada_Data'] ?? ''));
        if (($liberacao !== '2' && $liberacao !== '3') || $quando === '' || str_starts_with($quando, '0000')) {
            return $eventos;
        }
        // A decisão gravada na T178 (Analise) já está na lista: não repete.
        foreach ($eventos as $evento) {
            if ($evento['quando'] === $quando || preg_match('/^(Aprovou|Negou) na análise comercial/u', $evento['texto']) === 1) {
                return $eventos;
            }
        }
        $motivo = trim((string) ($linha['T003_Liberou_Alcada_Observacao_Nao_Liberado'] ?? ''));
        $decisao = array(
            'quando' => $quando,
            'quem' => trim((string) ($linha['Liberou'] ?? '')),
            'texto' => $liberacao === '2'
                ? 'Aprovou na análise comercial'
                : 'Negou na análise comercial' . ($motivo === '' ? '' : ': ' . $motivo),
            'usuario' => (int) ($linha['T003_Liberou_Alcada_C007_Id'] ?? 0),
        );
        $saida = array();
        $entrou = false;
        foreach ($eventos as $evento) {
            if (!$entrou && strcmp($quando, $evento['quando']) >= 0) {
                $saida[] = $decisao;
                $entrou = true;
            }
            $saida[] = $evento;
        }
        if (!$entrou) {
            $saida[] = $decisao;
        }
        return $saida;
    }

    /**
     * Os e-mails do documento (o módulo de e-mail, docs/adr/0062) entram na linha do tempo, na
     * ordem da data. Sem a tabela ainda, a linha do tempo fica como estava.
     *
     * @param list<array{quando: string, quem: string, texto: string, usuario: int}> $eventos
     * @return list<array{quando: string, quem: string, texto: string, usuario: int}>
     */
    public static function comEmails($banco, int $empresa, string $modelo, string $id, array $eventos): array
    {
        $envios = ctype_digit($id) ? Envios::doDocumento($banco, $empresa, $modelo, (int) $id) : false;
        if ($envios === false || $envios === array()) {
            return $eventos;
        }
        foreach ($envios as $envio) {
            $eventos[] = array('quando' => $envio['quando'], 'quem' => $envio['quem'], 'texto' => Envios::frase($envio), 'usuario' => $envio['usuario']);
        }
        usort($eventos, static fn (array $a, array $b): int => strcmp($b['quando'], $a['quando']));
        return $eventos;
    }

    /** @return list<array{quando: string, quem: string, texto: string, usuario: int}>|null */
    public static function pedido($banco, string $id): ?array
    {
        return self::linhas($banco, 'T178_T005_Id = ' . $id);
    }

    /**
     * Troca o id de quem fez pelo endereço do avatar (ADR 0032), um por pessoa: o ponto da linha
     * do tempo mostra a foto, ou a inicial do nome quando não há foto (ou armazenador).
     *
     * @param list<array{quando: string, quem: string, texto: string, usuario: int}> $eventos
     * @return list<array{quando: string, quem: string, texto: string, avatar: string}>
     */
    public static function comAvatares(Contexto $contexto, array $eventos): array
    {
        $enderecos = array();
        foreach ($eventos as $evento) {
            $usuario = $evento['usuario'];
            if ($usuario > 0 && !array_key_exists($usuario, $enderecos)) {
                $enderecos[$usuario] = Avatar::endereco($contexto, $usuario) ?? '';
            }
        }
        return array_map(static function (array $evento) use ($enderecos): array {
            $avatar = $enderecos[$evento['usuario']] ?? '';
            unset($evento['usuario']);
            $evento['avatar'] = $avatar;
            return $evento;
        }, $eventos);
    }

    /** @return list<array{quando: string, quem: string, texto: string, usuario: int}>|null */
    private static function linhas($banco, string $filtro): ?array
    {
        $linhas = $banco->consultar(
            'SELECT T178_Data AS quando, C007_Primeiro_Nome AS quem, T178_C007_Id AS usuario, T178_Descricao AS texto'
            . ' FROM T178'
            . ' LEFT JOIN C007 AS Quem ON Quem.C007_Id = T178_C007_Id'
            . ' WHERE ' . $filtro
            . ' ORDER BY T178_Id DESC'
        );
        if ($linhas === false) {
            return null;
        }
        $eventos = array_map(static fn (array $linha): array => array(
            'quando' => (string) ($linha['quando'] ?? ''),
            'quem' => (string) ($linha['quem'] ?? ''),
            'texto' => self::resumo(self::semHtml((string) ($linha['texto'] ?? ''))),
            'usuario' => (int) ($linha['usuario'] ?? 0),
        ), $linhas);
        // O faturar do legado grava "Enviou para impressão", etapa que a tela nova não tem: o
        // pedido segue direto para a separação, que tem a sua própria linha.
        return array_values(array_filter($eventos, static fn (array $evento): bool => $evento['texto'] !== self::IMPRESSAO));
    }

    /**
     * O verificaAlcadaNovo do legado (VEN001.php:11714) grava, a cada conferência dentro da alçada,
     * o motivo com todas as regras da faixa. Na linha do tempo basta o resultado.
     */
    private static function resumo(string $texto): string
    {
        // Alçada e crédito conferidos sem pedir análise: basta o resultado.
        if (str_starts_with($texto, 'Motivo não caiu na liberação de crédito')) {
            return 'Crédito liberado sem análise';
        }
        if (str_starts_with($texto, 'Motivo não caiu na liberação')) {
            return 'Dentro da alçada';
        }
        // O faturar do legado é o Liberar para Expedição da tela nova (VEN002.php:2706, 4912).
        if (strcasecmp($texto, 'Faturou pedido') === 0) {
            return 'Liberou para expedição';
        }
        // VEN002.php:6996: os motivos da análise de crédito, cada um começando por "- ".
        if (str_starts_with($texto, '- Obrigatório análise de crédito')) {
            // O primeiro só diz que o portador (id) exige análise: fica o porquê.
            $motivos = array_values(array_filter(array_map(
                static fn (string $parte): string => rtrim(trim($parte), '.'),
                explode(' - ', ' ' . trim(substr($texto, 1))),
            ), static fn (string $motivo): bool => $motivo !== '' && !str_starts_with($motivo, 'Obrigatório análise de crédito')));
            if ($motivos === array()) {
                return 'Enviado para análise de crédito';
            }
            return 'Enviado para análise de crédito: ' . implode('; ', array_map(
                static fn (string $motivo): string => mb_strtolower(mb_substr($motivo, 0, 1)) . mb_substr($motivo, 1),
                $motivos,
            )) . '.';
        }
        // A análise de crédito do legado (FIN007.php:303-321 e :103) na linguagem da tela nova,
        // onde a impressão virou a Separação.
        if (str_starts_with($texto, 'Autorizou crédito')) {
            return str_replace(array('Autorizou crédito', 'Enviado para impressão'), array('Liberou crédito', 'Enviado para separação'), $texto);
        }
        if ($texto === 'Retornou para o Vendedor') {
            return 'Devolveu ao vendedor';
        }
        if ($texto === 'Não aprovado na primeira liberação' || $texto === 'Não liberado') {
            return 'Crédito não liberado';
        }
        return $texto;
    }

    /** O legado grava a descrição com <b> e entidades; a linha do tempo mostra texto. */
    private static function semHtml(string $texto): string
    {
        $quebras = preg_replace('/<br\s*\/?>/i', ' ', $texto) ?? $texto;
        $limpo = html_entity_decode(strip_tags($quebras), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/\s+/u', ' ', $limpo) ?? $limpo);
    }
}
