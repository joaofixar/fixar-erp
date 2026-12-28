<?php

namespace Fx\Prog\Est\Ordens;

use Fx\Dominio\Compras\EmailDaOrdem;
use Fx\Dominio\Email\Caixa;
use Fx\Dominio\Email\Envio as EnvioDeEmail;
use Fx\Framework\Contexto;
use Fx\Framework\Literal;

/**
 * E-mail com o PDF (janela etc006; EST016::montarEmail, EST016.php:115-170) e WhatsApp da ordem (pedidoWhats e
 * est016PhoneWhats, form_func-ajax.php:1621 e 1686). Os dois ficam gravados na T139, que a lista do S.R.M. lê.
 * O WhatsApp sai sem a conferência da alçada, como no legado (est016/content.php:460-476); o PDF e o e-mail passam por ela.
 * Fica de fora o "Enviar link PDF" do WhatsApp (pedidoWhatsPDF): o framework entrega o arquivo só a quem pediu.
 */
final class Envio
{
    public const SEM_CELULAR = ' ** Contato não possui celular cadastrado, atualize agora! ** ';
    public const NAO_ENCONTRADA = 'Ordem de compra não encontrada.';
    public const FALHA = 'Não foi possível gravar na base local.';
    public const SEM_REGISTRO = 'O registro na lista de e-mails do S.R.M. não foi gravado.';
    private const TRACO = '---------------------------------';

    /**
     * Pelo módulo de e-mail (docs/adr/0062, modelo EmailDaOrdem), como na cotação. Enviado, grava a T139
     * (etc006/form.php:955-958); se ela recusar, o e-mail já saiu e a mensagem diz isso.
     *
     * @param \Closure(array, array): ?string|null $carteiro envia; devolve o erro ou null. Os testes trocam.
     */
    public static function email(Contexto $contexto, string $ordem, array $dados, ?\Closure $carteiro = null): array
    {
        $assunto = trim((string) ($dados['assunto'] ?? ''));
        $mensagem = trim((string) ($dados['mensagem'] ?? ''));
        $feito = EnvioDeEmail::enviar($contexto, new EmailDaOrdem(), (int) $ordem, array(
            'para' => (string) ($dados['para'] ?? ''),
            'assunto' => $assunto,
            'texto' => $mensagem,
        ), $carteiro);
        if ($feito['ok'] !== true) {
            return $feito;
        }
        $caixa = Caixa::doUsuario($contexto->banco, $contexto->usuario);
        $de = $caixa === null ? (string) self::nome($contexto) : '"' . $caixa['nome'] . '" <' . $caixa['endereco'] . '>';
        $gravou = self::gravar($contexto, $ordem, $assunto, $de, implode(', ', $feito['para']), nl2br(htmlspecialchars($mensagem), false));
        return array('ok' => true, 'chave' => $ordem, 'mensagem' => $feito['mensagem'] . ($gravou ? '' : ' ' . self::SEM_REGISTRO));
    }

    /** montarEmail (EST016.php:115-170): o e-mail do contato, senão o do fornecedor. */
    public static function destinatario(Contexto $contexto, string $ordem): string
    {
        $linhas = $contexto->banco?->consultar('SELECT D013_E_Mail, D024_E_Mail FROM T224 LEFT JOIN D024 ON D024_Id = T224_D024_Id'
            . ' LEFT JOIN D013 ON D013_Id = T224_D013_Id WHERE T224_Id = ?', array($ordem));
        $linha = is_array($linhas) ? ($linhas[0] ?? array()) : array();
        return trim((string) ($linha['D013_E_Mail'] ?? '')) ?: trim((string) ($linha['D024_E_Mail'] ?? ''));
    }

    /**
     * @return array{ok: bool, chave?: string, geral?: string, arquivo?: array{nome: string, rota: string}}
     */
    public static function whatsapp(Contexto $contexto, string $ordem, string $celular): array
    {
        if (!self::desta($contexto, $ordem)) {
            return array('ok' => false, 'geral' => self::NAO_ENCONTRADA);
        }
        $celular = str_replace('-', '', trim($celular) !== '' ? trim($celular) : self::celular($contexto, $ordem));
        if ($celular === '') {
            return array('ok' => false, 'geral' => self::SEM_CELULAR);
        }
        $texto = self::texto($contexto, $ordem);
        $nome = self::nome($contexto);
        if ($texto === null || $nome === null || !self::gravar($contexto, $ordem, 'Ordem compra N. ' . $ordem, $nome, 'Whatsapp: ' . $celular, $texto)) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        return array('ok' => true, 'chave' => $ordem, 'arquivo' => array(
            'nome' => 'WhatsApp',
            'rota' => 'https://api.whatsapp.com/send?phone=' . rawurlencode($celular) . '&text=' . rawurlencode($texto),
        ));
    }

    /** est016PhoneWhats (form_func-ajax.php:1696-1704): o celular do contato, senão o do fornecedor. */
    public static function celular(Contexto $contexto, string $ordem): string
    {
        $linhas = $contexto->banco?->consultar(
            "SELECT 'fx_oc_fone' AS fx_origem, D024_DDD_Celular, D024_Celular, D013_DDD_Celular, D013_Celular FROM T224"
            . ' LEFT JOIN D024 ON D024_Id = T224_D024_Id LEFT JOIN D013 ON D013_Id = T224_D013_Id WHERE T224_Id = ' . $ordem
        );
        $linha = is_array($linhas) ? ($linhas[0] ?? array()) : array();
        foreach (array('D013', 'D024') as $tabela) {
            if (trim((string) ($linha[$tabela . '_Celular'] ?? '')) !== '') {
                return str_replace('-', '', '+55' . trim((string) ($linha[$tabela . '_DDD_Celular'] ?? '')) . trim((string) $linha[$tabela . '_Celular']));
            }
        }
        return '';
    }

    private static function desta(Contexto $contexto, string $ordem): bool
    {
        return ctype_digit($ordem) && (new Regras())->pertence($contexto, $ordem);
    }

    /** null quando a consulta falha: não vira mensagem sem item. */
    private static function texto(Contexto $contexto, string $ordem): ?string
    {
        $itens = $contexto->banco?->consultar(
            "SELECT 'fx_oc_itens' AS fx_origem, T225_Codigo_Produto, T225_Descricao_Produto, T225_Quantidade,"
            . ' T225_Valor_Preco_Sem_Desconto_Unitario, T225_Valor_Preco_Bruto FROM T225 WHERE T225_T224_Id = ' . $ordem
        );
        if (!is_array($itens)) {
            return null;
        }
        $bruto = $contexto->configuracao('precopadraoVendaProduto') === 'bruto';
        $texto = 'Ordem compra N. ' . $ordem . "\n";
        $texto .= self::TRACO . "\n";
        foreach ($itens as $item) {
            $preco = $bruto ? ($item['T225_Valor_Preco_Bruto'] ?? 0) : ($item['T225_Valor_Preco_Sem_Desconto_Unitario'] ?? 0);
            $texto .= 'Código: ' . $item['T225_Codigo_Produto'] . "\n"
                . 'Descrição: ' . $item['T225_Descricao_Produto'] . "\n"
                . 'Quantidade: ' . number_format((float) $item['T225_Quantidade'], 2, ',', '.') . "\n"
                . 'Preço unitário: ' . number_format((float) $preco, 2, ',', '.') . "\n"
                . self::TRACO . "\n";
        }
        return $texto;
    }

    /** O registro na T139, pasta S, com a ordem (form_func-ajax.php:1653-1678). */
    private static function gravar(Contexto $contexto, string $ordem, string $titulo, string $de, string $para, string $corpo): bool
    {
        if ($contexto->banco === null) {
            return false;
        }
        return $contexto->banco->executar(
            'INSERT INTO T139 (T139_Pasta, T139_Uid, T139_Titulo, T139_De, T139_Para, T139_Data_Hora, T139_Estrutura,'
            . " T139_Mensagem_Corpo, T139_Flag_Lido, T139_D024_Id, T139_D013_Id, T139_T224_Id, T139_C007_Id) SELECT 'S', 0, "
            . Literal::texto($titulo) . ', ' . Literal::texto($de) . ', ' . Literal::texto($para) . ', NOW(), '
            . Literal::texto($corpo) . ', ' . Literal::texto($corpo) . ", '1', T224_D024_Id, T224_D013_Id, T224_Id, "
            . $contexto->usuario . ' FROM T224 WHERE T224_Id = ' . $ordem
        ) !== false;
    }

    /** O "De" é quem envia, como na cotação: o legado lê a C007 por T224_C007_Id, coluna que não existe (form_func-ajax.php:1646). */
    private static function nome(Contexto $contexto): ?string
    {
        $linhas = $contexto->banco?->consultar('SELECT C007_Nome FROM C007 WHERE C007_Id = ?', array($contexto->usuario));
        return is_array($linhas) ? trim((string) ($linhas[0]['C007_Nome'] ?? '')) : null;
    }
}
