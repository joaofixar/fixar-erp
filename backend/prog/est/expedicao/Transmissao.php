<?php

namespace Fx\Prog\Est\Expedicao;

use Fx\Dominio\Fiscal\Nfe\Danfe;
use Fx\Dominio\Email\Envio;
use Fx\Dominio\Fiscal\Nfe\EmailDaNota;
use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Prog\Ven\Crm\Apoio;

/**
 * A transmissão da NF-e à Sefaz pela Expedição nova (docs/adr/0040). Faz o que o Enviar da
 * aba "Enviar NFe para Sefaz" faz (ven012/grid_func-ajax.php:388-404): marca a nota como
 * "Iniciando processo" (código 12) e grava a linha em global.Q001. Quem transmite é o serviço
 * nfe (backend/ferramentas/fila-nfe.php, sped-nfe; ADR 0045), que grava na T007 o andamento, o
 * protocolo ou a rejeição. O DANFE e o e-mail ao cliente saem pela sped-da (Danfe, EmailDaNota).
 *
 * A aba Notas lê esse andamento: os códigos de 1 a 15 são o caminho, 9 é autorizada, de 100 em
 * diante é erro (scripts/queueNF/codigos.php), e 201/202 trazem o retorno da Sefaz.
 */
final class Transmissao
{
    public const TRANSMITIR = 'transmitirNfe';
    public const TRANSMITIR_MARCADOS = 'transmitirNfeMarcados';
    public const DANFE = 'danfe';
    public const DANFE_MARCADA = 'danfeMarcada';
    public const EMAIL = 'enviarEmail';
    public const EMAIL_MARCADOS = 'enviarEmailMarcados';

    public const SEM_NOTA = 'ainda não tem NF-e gerada.';
    public const AUTORIZADA = 'a NF-e já está autorizada.';
    public const ABERTA = 'a NF-e está aberta para edição. Finalize a nota em Notas Fiscais antes de transmitir.';
    public const EM_ANDAMENTO = 'a NF-e já está na fila da Sefaz. Aguarde o retorno.';
    public const SEM_FILA = 'A fila de transmissão da NF-e não está disponível no servidor. Avise o suporte.';
    public const SEM_AUTORIZACAO = 'A NF-e ainda não foi autorizada pela Sefaz.';
    public const UMA_NOTA = 'Marque uma nota para abrir o DANFE.';

    /** O andamento que a fila grava (codigos.php). Antes de 1 minuto, a nota está na fila. */
    private const ANDANDO = array(1, 2, 3, 4, 5, 6, 7, 8, 10, 11, 12, 13, 14);

    /**
     * Andamento mais velho que isso é transmissão que parou: o processo da fila caiu no meio
     * (erro fatal) e a nota ficou com o último código. A Sefaz responde em segundos.
     */
    public const MINUTOS_PARADA = 3;

    public const PAROU = 'A transmissão parou sem resposta. Clique em Transmitir de novo; se repetir, avise o suporte.';

    /** O tom de cada situação na coluna; "andamento" gira e faz a aba se atualizar sozinha. */
    public const TONS = array(
        'Gerada' => 'neutro',
        'Na fila' => 'andamento',
        'Transmitindo' => 'andamento',
        'Parou' => 'perigo',
        'Rejeitada' => 'perigo',
        'Autorizada' => 'sucesso',
    );

    /** Os erros internos da fila (codigos.php, 100 a 123), para a coluna Motivo. */
    private const ERROS = array(
        100 => 'Erro interno: a nota não foi encontrada.',
        102 => 'A nota está sem versão (T007_Versao_NFe).',
        103 => 'A NF-e está em treinamento e o ambiente não é homologação.',
        104 => 'Certificado A3 não é mais suportado.',
        105 => 'O documento não é NF-e.',
        106 => 'A nota está cancelada e não pode ser transmitida.',
        107 => 'Senha do certificado inválida.',
        108 => 'Senha do certificado em branco.',
        109 => 'Erro ao gerar o XML.',
        113 => 'A nota não foi assinada.',
        116 => 'A NF-e foi enviada, mas a consulta do protocolo falhou.',
        119 => 'A nota já tem protocolo.',
        121 => 'Certificado digital não encontrado. Suba o certificado no cadastro de Empresas.',
        122 => 'Erro de banco na fila de transmissão.',
        123 => 'Erro ao carregar a empresa da nota.',
    );

    /** A NF-e viva do pedido (a última não cancelada nem inutilizada), só NF-e e NFC-e. */
    public static function juntarNota(): string
    {
        return 'left join T007 on T007_Id = (SELECT MAX(N.T007_Id) FROM T007 N WHERE N.T007_T005_Id = T005_Id'
            . " AND IFNULL(N.T007_Flag_Cancelada, '') != 'S' AND IFNULL(N.T007_Flag_Inutilizado, '') != 'S'"
            . ' AND N.T007_Flag_ACP IN (6, 8))';
    }

    /** A nota autorizada: tem protocolo. */
    public static function autorizada(): string
    {
        return "IFNULL(T007_Numero_Protocolo_Nfe, '') != ''";
    }

    /** A situação da nota, em palavras, para a coluna e a etiqueta. */
    public static function situacao(): string
    {
        $andando = implode(', ', self::ANDANDO);
        return 'CASE'
            . ' WHEN ' . self::autorizada() . " THEN 'Autorizada'"
            . ' WHEN T007_TX_Resposta_Codigo = 9 THEN \'Autorizada\''
            . ' WHEN ' . self::parada() . " THEN 'Parou'"
            . " WHEN T007_TX_Resposta_Codigo = 12 THEN 'Na fila'"
            . ' WHEN T007_TX_Resposta_Codigo IN (' . $andando . ") THEN 'Transmitindo'"
            . " WHEN T007_TX_Resposta_Codigo >= 100 THEN 'Rejeitada'"
            . " ELSE 'Gerada' END";
    }

    /** Andamento sem notícia da fila há mais de MINUTOS_PARADA. */
    public static function parada(): string
    {
        return 'T007_TX_Resposta_Codigo IN (' . implode(', ', self::ANDANDO) . ')'
            . " AND IFNULL(T007_TX_Timestamp_Envio_Sefaz, '2000-01-01') < NOW() - INTERVAL " . self::MINUTOS_PARADA . ' MINUTE';
    }

    /** O motivo da rejeição: o retorno da Sefaz ou o erro da fila. */
    public static function motivo(): string
    {
        $erros = '';
        foreach (self::ERROS as $codigo => $texto) {
            $erros .= ' WHEN ' . $codigo . ' THEN ' . Literal::texto($texto);
        }
        // As colunas são latin1; o texto daqui, utf8mb4: CONVERT evita a mistura de collation.
        return 'CASE WHEN ' . self::parada() . ' THEN ' . Literal::texto(self::PAROU)
            . ' WHEN T007_TX_Resposta_Codigo >= 200'
            . " THEN CONVERT(TRIM(CONCAT(IFNULL(T007_TX_Resposta_Extra, ''), ' ', IFNULL(T007_TX_Retorno_Sefaz, ''))) USING utf8mb4)"
            // O transmissor novo (ADR 0045) grava o motivo detalhado na T007_TX_Mensagem: ele vem antes do texto do código.
            . " WHEN T007_TX_Resposta_Codigo >= 100 AND IFNULL(T007_TX_Mensagem, '') != '' THEN CONVERT(T007_TX_Mensagem USING utf8mb4)"
            . ' WHEN T007_TX_Resposta_Codigo >= 100 THEN CASE T007_TX_Resposta_Codigo' . $erros
            . " ELSE 'Erro na transmissão.' END"
            . " ELSE '' END";
    }

    public static function declaracaoTransmitir(): array
    {
        return array(
            'nome' => self::TRANSMITIR,
            'rotulo' => 'Transmitir',
            'permissao' => Acoes::PERMISSAO_NFE,
            'descricao' => 'Manda a NF-e para a Sefaz. Use depois de corrigir uma nota rejeitada.',
        );
    }

    public static function declaracaoDanfe(): array
    {
        return array('nome' => self::DANFE, 'rotulo' => 'DANFE', 'permissao' => Acoes::PERMISSAO_NFE, 'arquivo' => true);
    }

    /**
     * Põe na fila as notas dos pedidos. Devolve o texto para a pessoa: o que foi e o que não foi.
     * O pedido sem nota, com nota autorizada ou já na fila fica de fora, com o motivo.
     *
     * @param list<array> $pedidos
     */
    public static function transmitir(Contexto $contexto, array $pedidos): array
    {
        $banco = $contexto->banco;
        $feitos = array();
        $fora = array();
        foreach ($pedidos as $pedido) {
            $id = (string) $pedido['T005_Id'];
            $nota = self::nota($contexto, $id);
            if ($nota === false) {
                return Apoio::geral(Acoes::FALHA);
            }
            $recusa = self::recusa($nota);
            if ($recusa !== null) {
                $fora[] = 'Pedido ' . $id . ': ' . $recusa;
                continue;
            }
            $notaId = (string) (int) $nota['T007_Id'];
            $falha = self::enfileirar($contexto, $notaId);
            if ($falha !== null) {
                return Apoio::geral($falha);
            }
            $feitos[] = $id;
        }
        $linhas = array();
        if ($feitos !== array()) {
            $linhas[] = (count($feitos) === 1 ? 'NF-e do pedido ' . $feitos[0] . ' enviada' : 'NF-e dos pedidos ' . implode(', ', $feitos) . ' enviadas')
                . ' para a Sefaz. Acompanhe na aba Notas.';
        }
        $linhas = array_merge($linhas, $fora);
        if ($feitos === array()) {
            return Apoio::geral(implode("\n", $linhas));
        }
        return array('ok' => true, 'chave' => $feitos[0], 'mensagem' => implode("\n", $linhas));
    }

    /** Põe uma nota da empresa na fila do serviço nfe. @return string|null por que não foi */
    public static function enfileirar(Contexto $contexto, string $notaId): ?string
    {
        $banco = $contexto->banco;
        $notaId = (string) (int) $notaId;
        $marca = "UPDATE T007 SET T007_TX_Resposta_Codigo = 12, T007_TX_Timestamp_Envio_Sefaz = NOW(), T007_Numero_Lote = 1"
            . ' WHERE T007_Id = ' . $notaId . ' AND T007_C004_Id = ' . $contexto->empresa;
        if ($banco->executar($marca) === false) {
            Apoio::registrarFalha($banco, $marca);
            return Acoes::FALHA;
        }
        $fila = 'INSERT INTO `global`.`Q001` (Q001_Database, Q001_T007_Id, Q001_C004_Id, Q001_Flag_Refazer, Q001_Flag_Scan,'
            . ' Q001_Url, Q001_Path, Q001_C007_Id) VALUES (DATABASE(), ' . $notaId . ', ' . $contexto->empresa . ", 'N', 'N', "
            . Literal::texto(self::url()) . ', ' . Literal::texto(self::raiz($contexto)) . ', ' . $contexto->usuario . ')';
        if ($banco->executar($fila) === false) {
            Apoio::registrarFalha($banco, $fila);
            // Como o legado (grid_func-ajax.php:400-404): a nota fica com o erro 122.
            $banco->executar("UPDATE T007 SET T007_TX_Resposta_Codigo = 122, T007_TX_Mensagem = 'Fila global.Q001 indisponível.'"
                . ' WHERE T007_Id = ' . $notaId);
            return self::SEM_FILA;
        }
        return null;
    }

    /** A nota parada na fila sai dela: reaberta e finalizada de novo, só vai com outro Transmitir. */
    public static function tirarDaFila(Contexto $contexto, string $notaId, array $nota): ?string
    {
        return (int) ($nota['T007_TX_Resposta_Codigo'] ?? 0) === 12
            && $contexto->banco->executar('DELETE FROM `global`.`Q001` WHERE Q001_Database = DATABASE() AND Q001_T007_Id = ?', array($notaId)) === false ? self::SEM_FILA : null;
    }

    /** O DANFE da nota autorizada, em PDF pela sped-da (Fx\Dominio\Fiscal\Nfe\Danfe), na aba do comando. */
    public static function danfe(Contexto $contexto, array $pedido): array
    {
        $nota = self::nota($contexto, (string) $pedido['T005_Id']);
        if ($nota === false) {
            return Apoio::geral(Acoes::FALHA);
        }
        if ($nota === null) {
            return Apoio::geral('Pedido ' . $pedido['T005_Id'] . ' ' . self::SEM_NOTA);
        }
        if (trim((string) ($nota['T007_Numero_Protocolo_Nfe'] ?? '')) === '') {
            return Apoio::geral(self::SEM_AUTORIZACAO);
        }
        $danfe = Danfe::gerar($contexto->banco, (int) $nota['T007_Id'], $contexto->dados);
        if (is_string($danfe)) {
            return Apoio::geral($danfe);
        }
        return array(
            'ok' => true,
            'chave' => (string) $pedido['T005_Id'],
            'arquivo' => array('nome' => $danfe['nome'], 'tipo' => 'application/pdf', 'conteudo' => $danfe['pdf']),
        );
    }

    public static function declaracaoEmail(): array
    {
        return array(
            'nome' => self::EMAIL,
            'rotulo' => 'Enviar por e-mail',
            'permissao' => Acoes::PERMISSAO_NFE,
            'descricao' => 'Manda o XML e o DANFE da NF-e autorizada ao e-mail de nota do cliente.',
        );
    }

    /**
     * Envia XML e DANFE das notas autorizadas dos pedidos, pela caixa da NF-e ou a de quem envia
     * (o módulo de e-mail, docs/adr/0062: o envio entra no histórico da nota).
     * Uma recusa não para as outras.
     *
     * @param list<array> $pedidos
     */
    public static function email(Contexto $contexto, array $pedidos, ?\Closure $carteiro = null): array
    {
        $linhas = array();
        $algum = false;
        foreach ($pedidos as $pedido) {
            $id = (string) $pedido['T005_Id'];
            $nota = self::nota($contexto, $id);
            if ($nota === false) {
                return Apoio::geral(Acoes::FALHA);
            }
            if ($nota === null) {
                $linhas[] = 'Pedido ' . $id . ': ' . self::SEM_NOTA;
                continue;
            }
            if (trim((string) ($nota['T007_Numero_Protocolo_Nfe'] ?? '')) === '') {
                $linhas[] = 'Pedido ' . $id . ': ' . self::SEM_AUTORIZACAO;
                continue;
            }
            $feito = Envio::enviar($contexto, new EmailDaNota(), (int) $nota['T007_Id'], null, $carteiro);
            if ($feito['ok'] !== true) {
                $linhas[] = 'Pedido ' . $id . ': ' . ($feito['geral'] ?? implode(' ', $feito['erros'] ?? array()));
                continue;
            }
            $algum = true;
            $linhas[] = $feito['mensagem'];
        }
        if (!$algum) {
            return Apoio::geral(implode("\n", $linhas));
        }
        return array('ok' => true, 'chave' => (string) $pedidos[0]['T005_Id'], 'mensagem' => implode("\n", $linhas));
    }

    /** A nota viva do pedido, null sem nota, false se a base falhou. */
    public static function nota(Contexto $contexto, string $pedido): array|null|false
    {
        $linhas = $contexto->banco->consultar(
            'SELECT T007_Id, T007_D024_Id, T007_Numero_Nota_Fiscal, T007_Numero_Protocolo_Nfe, T007_TX_Resposta_Codigo,'
            . ' T007_TX_Timestamp_Envio_Sefaz, T007_Flag_Almoxarifado, T007_Flag_Analise_Credito, T007_Flag_Travar_Nota'
            . ' FROM T007 WHERE T007_T005_Id = ' . (int) $pedido . ' AND T007_C004_Id = ' . $contexto->empresa
            . " AND IFNULL(T007_Flag_Cancelada, '') != 'S' AND IFNULL(T007_Flag_Inutilizado, '') != 'S'"
            . ' AND T007_Flag_ACP IN (6, 8) ORDER BY T007_Id DESC LIMIT 1'
        );
        if ($linhas === false) {
            return false;
        }
        return $linhas[0] ?? null;
    }

    public static function recusa(?array $nota): ?string
    {
        if ($nota === null || trim((string) ($nota['T007_Numero_Nota_Fiscal'] ?? '')) === '') {
            return self::SEM_NOTA;
        }
        if (trim((string) ($nota['T007_Numero_Protocolo_Nfe'] ?? '')) !== '') {
            return self::AUTORIZADA;
        }
        if ((string) ($nota['T007_Flag_Travar_Nota'] ?? '') === 'N') {
            return self::ABERTA;
        }
        // txSefaz.php:17-20: a nota presa na liberação de crédito da nota não vai.
        $credito = (string) ($nota['T007_Flag_Analise_Credito'] ?? '');
        if ($credito === '1') {
            return 'a NF-e aguarda a liberação de crédito da nota.';
        }
        if ($credito === '3') {
            return 'a liberação de crédito da nota foi negada.';
        }
        // ven012/grid_func-ajax.php:407-414: andamento há mais de 1 minuto é nota parada; vai de novo.
        return self::andando($nota, 60) ? self::EM_ANDAMENTO : null;
    }

    /** A nota está na fila ou na Sefaz, com andamento mais novo que $segundos. */
    public static function andando(array $nota, int $segundos): bool
    {
        $desde = strtotime((string) ($nota['T007_TX_Timestamp_Envio_Sefaz'] ?? '')) ?: 0;
        return in_array((int) ($nota['T007_TX_Resposta_Codigo'] ?? 0), self::ANDANDO, true) && time() - $desde < $segundos;
    }

    /** O endereço do Hardness, como o confUsuario['urlRaiz'] (o e-mail do DANFE usa). */
    private static function url(): string
    {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        return ($https ? 'https' : 'http') . '://' . $host . '/hardness3/';
    }

    /** A instalação do Hardness (Q001_Path): a pasta acima de dados_usuarios/{base}. */
    private static function raiz(Contexto $contexto): string
    {
        $dados = rtrim($contexto->dados, '/');
        return $dados === '' ? '/var/www/html/hardness3/' : dirname($dados, 2) . '/';
    }
}
