CREATE FUNCTION `Calcular_T006A_Valor_Base_CBS_IBS`(
    xT006_Id bigint, xT006A_Id bigint,
    xT006_Valor_Total_Preco_Sem_Desconto decimal(20,2),
    xT006_Valor_Total_Frete decimal(20,10),
    xT006_Valor_Total_Despesas_Acessorias decimal(20,10),
    xT006_Valor_Total_Desconto decimal(20,10),
    xT006_Valor_PIS decimal(10,2), xT006_Valor_COFINS decimal(10,2),
    xT006_Valor_ICMS decimal(15,2), xT006_Valor_Partilha_ICMS_Destino decimal(15,2),
    xT006_Valor_FCP decimal(15,2), xT006_Valor_FCP_Partilha decimal(15,2),
    xT006A_Aliquota_CBS decimal(7,4), xT006A_Aliquota_IBS_Municipal decimal(7,4),
    xT006A_Aliquota_IBS_UF decimal(7,4), xT006A_Aliquota_CBS_Regular decimal(7,4),
    xT006A_Aliquota_IBS_Municipal_Regular decimal(7,4), xT006A_Aliquota_IBS_UF_Regular decimal(7,4)
) RETURNS decimal(15,2)
BEGIN
    DECLARE xT006A_Tem_Aliquota_SN varchar(1) DEFAULT 'N';
    -- NT 2026.005: no Simples (regime S, CRT 1/2) a alíquota SN também pede a base.
    SELECT IF(C004_Regime_Apuracao_IBS_CBS = 'S'
        AND C004_Codigo_Regime_Tributario IN ('1','2')
        AND IFNULL(T006A_Situacao_Tributaria_CBS_IBS, '') != '620'
        AND ((C004_Codigo_Regime_Tributario = '1' AND (T006A_Aliquota_IBS_SN IS NOT NULL OR T006A_Aliquota_CBS_SN IS NOT NULL))
          OR (C004_Codigo_Regime_Tributario = '2' AND T006A_Aliquota_CBS_SN IS NOT NULL)), 'S', 'N')
      INTO xT006A_Tem_Aliquota_SN
      FROM T006A
      LEFT JOIN T006 ON T006_Id = T006A_T006_Id
      LEFT JOIN T005 ON T005_Id = T006_T005_Id
      LEFT JOIN C004 ON C004_Id = T005_C004_Id
     WHERE T006A_Id = xT006A_Id AND T006_Id = xT006_Id;

    IF IFNULL(xT006A_Aliquota_CBS,0) <= 0 AND IFNULL(xT006A_Aliquota_IBS_Municipal,0) <= 0 AND IFNULL(xT006A_Aliquota_IBS_UF,0) <= 0 AND IFNULL(xT006A_Aliquota_CBS_Regular,0) <= 0 AND IFNULL(xT006A_Aliquota_IBS_Municipal_Regular,0) <= 0 AND IFNULL(xT006A_Aliquota_IBS_UF_Regular,0) <= 0
        AND IFNULL(xT006A_Tem_Aliquota_SN, 'N') != 'S' THEN
        RETURN 0;
    END IF;
    RETURN IFNULL(xT006_Valor_Total_Preco_Sem_Desconto,0) + IFNULL(xT006_Valor_Total_Frete,0) + IFNULL(xT006_Valor_Total_Despesas_Acessorias,0) - IFNULL(xT006_Valor_Total_Desconto,0) - IFNULL(xT006_Valor_PIS,0) - IFNULL(xT006_Valor_COFINS,0) - IFNULL(xT006_Valor_ICMS,0) - IFNULL(xT006_Valor_Partilha_ICMS_Destino,0) - IFNULL(xT006_Valor_FCP,0) - IFNULL(xT006_Valor_FCP_Partilha,0);
END
