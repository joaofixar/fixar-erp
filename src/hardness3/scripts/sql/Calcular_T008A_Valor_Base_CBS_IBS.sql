CREATE FUNCTION `Calcular_T008A_Valor_Base_CBS_IBS`(
    -- Ids para usar com SELECT (devem ser usados principalmente para personalização para evitar personalizar o T008_Gravar_Totalizacao_4 )
    xT008_Id bigint,
    xT008A_Id bigint,

    -- Parâmetros para cálculo
    xT008_Valor_Total_Preco_Sem_Desconto decimal(20,2),
    xT008_Valor_Total_Frete decimal(20,10),
    xT008_Valor_Total_Seguro decimal(19,10),
    xT008_Valor_Total_Despesas_Acessorias decimal(20,10),
    xT008_Valor_Total_Imposto_Importacao decimal(19,2),
    xT008_Valor_Total_Desconto decimal(20,10),
    xT008_Valor_PIS decimal(10,2),
    xT008_Valor_COFINS decimal(10,2),
    xT008_Valor_ICMS decimal(15,2),
    xT008_Valor_Partilha_ICMS_Destino decimal(15,2),
    xT008_Valor_FCP decimal(15,2),
    xT008_Valor_FCP_Partilha decimal(15,2),

    -- Parâmetros para verificação se a base vai ser caculada
    xT008A_Aliquota_CBS decimal(7, 4),
    xT008A_Aliquota_IBS_Municipal decimal(7, 4),
    xT008A_Aliquota_IBS_UF decimal(7, 4),
    xT008A_Aliquota_CBS_Regular decimal(7, 4),
    xT008A_Aliquota_IBS_Municipal_Regular decimal(7, 4),
    xT008A_Aliquota_IBS_UF_Regular decimal(7, 4)

) RETURNS decimal(15, 2)
BEGIN 
    DECLARE xT008A_Tem_Aliquota_SN varchar(1) DEFAULT 'N';
    -- NT 2026.005: usa o regime e o CRT já gravados na nota (snapshot).
    SELECT IF(T007A_Regime_Apuracao_IBS_CBS = 'S'
        AND T007_Empresa_Usuaria_CRT IN ('1','2')
        AND IFNULL(T008A_Situacao_Tributaria_CBS_IBS, '') != '620'
        AND ((T007_Empresa_Usuaria_CRT = '1' AND (T008A_Aliquota_IBS_SN IS NOT NULL OR T008A_Aliquota_CBS_SN IS NOT NULL))
          OR (T007_Empresa_Usuaria_CRT = '2' AND T008A_Aliquota_CBS_SN IS NOT NULL)), 'S', 'N')
      INTO xT008A_Tem_Aliquota_SN
      FROM T008A
      LEFT JOIN T008 ON T008A_T008_Id = T008_Id
      LEFT JOIN T007 ON T008_T007_Id = T007_Id
      LEFT JOIN T007A ON T007A_T007_Id = T007_Id
     WHERE T008A_Id = xT008A_Id AND T008_Id = xT008_Id;

    -- Caso nenhuma alíquota foi setada, retornamos a base como zero para não influenciar em alguns valores
    IF (
        IFNULL(xT008A_Aliquota_CBS, 0) <= 0
        AND IFNULL(xT008A_Aliquota_IBS_Municipal, 0) <= 0
        AND IFNULL(xT008A_Aliquota_IBS_UF, 0) <= 0
        AND IFNULL(xT008A_Aliquota_CBS_Regular, 0) <= 0
        AND IFNULL(xT008A_Aliquota_IBS_Municipal_Regular, 0) <= 0
        AND IFNULL(xT008A_Aliquota_IBS_UF_Regular, 0) <= 0
        AND IFNULL(xT008A_Tem_Aliquota_SN, 'N') != 'S'        
    ) THEN
        RETURN 0;
    END IF;

    -- Cálculo da base
    RETURN 
    IFNULL(xT008_Valor_Total_Preco_Sem_Desconto, 0)
    + IFNULL(xT008_Valor_Total_Frete, 0)
    + IFNULL(xT008_Valor_Total_Seguro, 0)
    + IFNULL(xT008_Valor_Total_Despesas_Acessorias, 0)
    + IFNULL(xT008_Valor_Total_Imposto_Importacao,0)
    - IFNULL(xT008_Valor_Total_Desconto,0)
    - IFNULL(xT008_Valor_PIS, 0)
    - IFNULL(xT008_Valor_COFINS, 0)
    - IFNULL(xT008_Valor_ICMS, 0)
    - IFNULL(xT008_Valor_Partilha_ICMS_Destino, 0)
    - IFNULL(xT008_Valor_FCP, 0)
    - IFNULL(xT008_Valor_FCP_Partilha, 0);
END
