CREATE FUNCTION `Calcular_T004A_Valor_Base_CBS_IBS`(
    -- Ids para usar com SELECT (devem ser usados principalmente para personalização para evitar personalizar o T004_Gravar_Totalizacao_4 )
    xT004_Id bigint,
    xT004A_Id bigint,

    -- Parâmetros para cálculo
    xT004_Valor_Total_Preco_Sem_Desconto decimal(20,2),
    xT004_Valor_Frete_Total decimal(20,10),
    xT004_Valor_Total_Despesas_Acessorias decimal(20,10),
    xT004_Valor_Total_Desconto decimal(20,10),
    xT004_Valor_PIS decimal(10,2),
    xT004_Valor_COFINS decimal(10,2),
    xT004_Valor_ICMS decimal(15,2),
    xT004_Valor_Partilha_ICMS_Destino decimal(15,2),
    xT004_Valor_FCP decimal(15,2),
    xT004_Valor_FCP_Partilha decimal(15,2),

    -- Parâmetros para verificação se a base vai ser caculada
    xT004A_Aliquota_CBS decimal(7, 4),
    xT004A_Aliquota_IBS_Municipal decimal(7, 4),
    xT004A_Aliquota_IBS_UF decimal(7, 4),
    xT004A_Aliquota_CBS_Regular decimal(7, 4),
    xT004A_Aliquota_IBS_Municipal_Regular decimal(7, 4),
    xT004A_Aliquota_IBS_UF_Regular decimal(7, 4)

) RETURNS decimal(15, 2)
BEGIN
    DECLARE xT004A_Tem_Aliquota_SN varchar(1) DEFAULT 'N';
    -- NT 2026.005: no Simples (regime S, CRT 1/2) a alíquota SN também pede a base.
    SELECT IF(C004_Regime_Apuracao_IBS_CBS = 'S'
        AND C004_Codigo_Regime_Tributario IN ('1','2')
        AND IFNULL(T004A_Situacao_Tributaria_CBS_IBS, '') != '620'
        AND ((C004_Codigo_Regime_Tributario = '1' AND (T004A_Aliquota_IBS_SN IS NOT NULL OR T004A_Aliquota_CBS_SN IS NOT NULL))
          OR (C004_Codigo_Regime_Tributario = '2' AND T004A_Aliquota_CBS_SN IS NOT NULL)), 'S', 'N')
      INTO xT004A_Tem_Aliquota_SN
      FROM T004A
      LEFT JOIN T004 ON T004_Id = T004A_T004_Id
      LEFT JOIN T003 ON T003_Id = T004_T003_Id
      LEFT JOIN C004 ON C004_Id = T003_C004_Id
     WHERE T004A_Id = xT004A_Id AND T004_Id = xT004_Id;

    -- Caso nenhuma alíquota foi setada, retornamos a base como zero para não influenciar em alguns valores
    IF (
        IFNULL(xT004A_Aliquota_CBS, 0) <= 0
        AND IFNULL(xT004A_Aliquota_IBS_Municipal, 0) <= 0
        AND IFNULL(xT004A_Aliquota_IBS_UF, 0) <= 0
        AND IFNULL(xT004A_Aliquota_CBS_Regular, 0) <= 0
        AND IFNULL(xT004A_Aliquota_IBS_Municipal_Regular, 0) <= 0
        AND IFNULL(xT004A_Aliquota_IBS_UF_Regular, 0) <= 0
        AND IFNULL(xT004A_Tem_Aliquota_SN, 'N') != 'S'
    ) THEN
        RETURN 0;
    END IF;

    -- Cálculo da base
    RETURN
    IFNULL(xT004_Valor_Total_Preco_Sem_Desconto, 0)
    + IFNULL(xT004_Valor_Frete_Total, 0)
    + IFNULL(xT004_Valor_Total_Despesas_Acessorias, 0)
    - IFNULL(xT004_Valor_Total_Desconto,0)
    - IFNULL(xT004_Valor_PIS, 0)
    - IFNULL(xT004_Valor_COFINS, 0)
    - IFNULL(xT004_Valor_ICMS, 0)
    - IFNULL(xT004_Valor_Partilha_ICMS_Destino, 0)
    - IFNULL(xT004_Valor_FCP, 0)
    - IFNULL(xT004_Valor_FCP_Partilha, 0);
END
