// O produto de exemplo (modelo F, ADR 0057): a ficha com os blocos do servidor e o inspetor com a
// foto, os quadros de estoque, custos e preço e, no painel, o histórico de movimentações. Os dois
// JSON saíram de backend/prog/cad/produtos (Formulario e Inspecao) com dados inventados.
import type { Fonte, Formulario, Inspetor, Lista } from "../src/desktop";

const FOTO = "data:image/svg+xml;charset=utf-8," + encodeURIComponent("<svg viewBox=\"0 0 320 200\" xmlns=\"http://www.w3.org/2000/svg\" width=\"640\" height=\"400\" role=\"img\" aria-label=\"Foto do produto\">\n<defs><linearGradient id=\"z\" x1=\"0\" y1=\"0\" x2=\"0\" y2=\"1\"><stop offset=\"0\" stop-color=\"#f4f6f8\"/><stop offset=\".45\" stop-color=\"#c9d0d8\"/><stop offset=\".55\" stop-color=\"#aab3bd\"/><stop offset=\"1\" stop-color=\"#e9edf1\"/></linearGradient>\n<linearGradient id=\"bg\" x1=\"0\" y1=\"0\" x2=\"1\" y2=\"1\"><stop offset=\"0\" stop-color=\"#ffffff\"/><stop offset=\"1\" stop-color=\"#eef1f4\"/></linearGradient></defs>\n<rect width=\"320\" height=\"200\" fill=\"url(#bg)\"/>\n<g transform=\"translate(30 100) rotate(-8)\">\n<rect x=\"0\" y=\"-9\" width=\"170\" height=\"18\" rx=\"2\" fill=\"url(#z)\" stroke=\"#8d97a3\"/>\n<g stroke=\"#8d97a3\" stroke-width=\"1.2\"><line x1=\"170\" y1=\"-10\" x2=\"174\" y2=\"10\"/><line x1=\"176\" y1=\"-10\" x2=\"180\" y2=\"10\"/><line x1=\"182\" y1=\"-10\" x2=\"186\" y2=\"10\"/><line x1=\"188\" y1=\"-10\" x2=\"192\" y2=\"10\"/><line x1=\"194\" y1=\"-10\" x2=\"198\" y2=\"10\"/><line x1=\"200\" y1=\"-10\" x2=\"204\" y2=\"10\"/><line x1=\"206\" y1=\"-10\" x2=\"210\" y2=\"10\"/><line x1=\"212\" y1=\"-10\" x2=\"216\" y2=\"10\"/><line x1=\"218\" y1=\"-10\" x2=\"222\" y2=\"10\"/><line x1=\"224\" y1=\"-10\" x2=\"228\" y2=\"10\"/><line x1=\"230\" y1=\"-10\" x2=\"234\" y2=\"10\"/><line x1=\"236\" y1=\"-10\" x2=\"240\" y2=\"10\"/><line x1=\"242\" y1=\"-10\" x2=\"246\" y2=\"10\"/><line x1=\"248\" y1=\"-10\" x2=\"252\" y2=\"10\"/></g>\n<rect x=\"168\" y=\"-10\" width=\"92\" height=\"20\" fill=\"url(#z)\" opacity=\".85\"/>\n<g stroke=\"#7d8793\" stroke-width=\"1.4\"><line x1=\"170\" y1=\"-10\" x2=\"175\" y2=\"10\"/><line x1=\"176\" y1=\"-10\" x2=\"181\" y2=\"10\"/><line x1=\"182\" y1=\"-10\" x2=\"187\" y2=\"10\"/><line x1=\"188\" y1=\"-10\" x2=\"193\" y2=\"10\"/><line x1=\"194\" y1=\"-10\" x2=\"199\" y2=\"10\"/><line x1=\"200\" y1=\"-10\" x2=\"205\" y2=\"10\"/><line x1=\"206\" y1=\"-10\" x2=\"211\" y2=\"10\"/><line x1=\"212\" y1=\"-10\" x2=\"217\" y2=\"10\"/><line x1=\"218\" y1=\"-10\" x2=\"223\" y2=\"10\"/><line x1=\"224\" y1=\"-10\" x2=\"229\" y2=\"10\"/><line x1=\"230\" y1=\"-10\" x2=\"235\" y2=\"10\"/><line x1=\"236\" y1=\"-10\" x2=\"241\" y2=\"10\"/><line x1=\"242\" y1=\"-10\" x2=\"247\" y2=\"10\"/><line x1=\"248\" y1=\"-10\" x2=\"253\" y2=\"10\"/><line x1=\"254\" y1=\"-10\" x2=\"259\" y2=\"10\"/></g>\n<rect x=\"20\" y=\"-15\" width=\"70\" height=\"30\" rx=\"3\" fill=\"url(#z)\" stroke=\"#8d97a3\"/>\n<line x1=\"55\" y1=\"-15\" x2=\"55\" y2=\"15\" stroke=\"#8d97a3\"/>\n<rect x=\"210\" y=\"-17\" width=\"10\" height=\"34\" rx=\"2\" fill=\"url(#z)\" stroke=\"#7d8793\"/>\n<polygon points=\"224,-20 248,-20 256,0 248,20 224,20 218,0\" fill=\"url(#z)\" stroke=\"#7d8793\"/>\n</g></svg>");

const FICHA = {
  "chave": "1",
  "campos": [
    {
      "id": "D001_Codigo_Produto",
      "rotulo": "Código",
      "tipo": "texto",
      "valor": "I90",
      "obrigatorio": true,
      "maximo": 20,
      "maiusculas": true,
      "largura": 4
    },
    {
      "id": "D001_Codigo_Barras",
      "rotulo": "EAN",
      "tipo": "texto",
      "valor": "",
      "maximo": 13,
      "maiusculas": true,
      "largura": 4
    },
    {
      "id": "D001_Descricao_Produto",
      "rotulo": "Descrição",
      "tipo": "texto",
      "valor": "CH PB 1/2X4 ZB",
      "obrigatorio": true,
      "maximo": 120,
      "maiusculas": true,
      "largura": 4
    },
    {
      "id": "D001_Codigo_Barras_Tributavel",
      "rotulo": "EAN tributável",
      "tipo": "texto",
      "valor": "",
      "maximo": 13,
      "maiusculas": true,
      "largura": 4
    },
    {
      "id": "D001_Descricao_Ingles",
      "rotulo": "Descrição inglês",
      "tipo": "texto",
      "valor": "PARABOLT ANCHOR 1/2X4 WHITE ZINC PLATED",
      "maximo": 60,
      "maiusculas": true,
      "largura": 4
    },
    {
      "id": "D001_Flag_Pre_Cadastro",
      "rotulo": "Pré-cadastro",
      "tipo": "escolha",
      "valor": "N",
      "opcoes": [
        {
          "valor": "S",
          "rotulo": "Sim"
        },
        {
          "valor": "N",
          "rotulo": "Não"
        }
      ],
      "obrigatorio": true,
      "largura": 4
    },
    {
      "id": "D049_Id",
      "rotulo": "",
      "tipo": "oculto",
      "valor": "9",
      "somenteLeitura": true
    },
    {
      "id": "D049_D082_Id",
      "rotulo": "Marca",
      "tipo": "escolha",
      "valor": "1",
      "opcoes": [
        {
          "valor": "",
          "rotulo": ""
        },
        {
          "valor": "1",
          "rotulo": "FIXAR"
        },
        {
          "valor": "2",
          "rotulo": "CISER"
        },
        {
          "valor": "3",
          "rotulo": "BELENUS"
        }
      ],
      "largura": 4
    },
    {
      "id": "D001_Flag_Ativo",
      "rotulo": "Item ativo",
      "tipo": "escolha",
      "valor": "S",
      "opcoes": [
        {
          "valor": "S",
          "rotulo": "Sim"
        },
        {
          "valor": "N",
          "rotulo": "Não"
        }
      ],
      "obrigatorio": true,
      "largura": 4
    },
    {
      "id": "D001_C008_Id",
      "rotulo": "Depto",
      "tipo": "escolha",
      "valor": "1",
      "opcoes": [
        {
          "valor": "",
          "rotulo": ""
        },
        {
          "valor": "1",
          "rotulo": "DIRETO"
        },
        {
          "valor": "2",
          "rotulo": "INDIRETO"
        }
      ],
      "obrigatorio": true,
      "largura": 4
    },
    {
      "id": "D049_Flag_Tipo",
      "rotulo": "Tipo",
      "tipo": "escolha",
      "valor": "CP",
      "opcoes": [
        {
          "valor": "",
          "rotulo": ""
        },
        {
          "valor": "CP",
          "rotulo": "COMPRADO"
        },
        {
          "valor": "PD",
          "rotulo": "PRODUZIDO"
        },
        {
          "valor": "MT",
          "rotulo": "MONTADO"
        },
        {
          "valor": "MD",
          "rotulo": "MODIFICADO"
        },
        {
          "valor": "IN",
          "rotulo": "INDUSTRIALIZAÇÃO"
        }
      ],
      "largura": 4
    },
    {
      "id": "D001_D003_Id",
      "rotulo": "Setor",
      "tipo": "escolha",
      "valor": "1",
      "opcoes": [
        {
          "valor": "",
          "rotulo": ""
        },
        {
          "valor": "1",
          "rotulo": "MECANICO"
        },
        {
          "valor": "2",
          "rotulo": "MOVELEIRO"
        }
      ],
      "largura": 4
    },
    {
      "id": "D001_D037_Id",
      "rotulo": "Unidade",
      "tipo": "escolha",
      "valor": "1",
      "opcoes": [
        {
          "valor": "",
          "rotulo": ""
        },
        {
          "valor": "1",
          "rotulo": "PECA"
        },
        {
          "valor": "2",
          "rotulo": "CENTO"
        },
        {
          "valor": "3",
          "rotulo": "MILHEIRO"
        }
      ],
      "obrigatorio": true,
      "largura": 4
    },
    {
      "id": "D001_D060_Id",
      "rotulo": "Grupo",
      "tipo": "escolha",
      "valor": "1",
      "opcoes": [
        {
          "valor": "",
          "rotulo": ""
        },
        {
          "valor": "1",
          "rotulo": "CHUMBADOR"
        },
        {
          "valor": "2",
          "rotulo": "MOVELEIRA"
        }
      ],
      "largura": 4
    },
    {
      "id": "D001_Flag_Tipo_Item",
      "rotulo": "Categoria",
      "tipo": "escolha",
      "valor": "00",
      "opcoes": [
        {
          "valor": "00",
          "rotulo": "00-Mercadoria para Revenda"
        },
        {
          "valor": "01",
          "rotulo": "01-Matéria-Prima"
        },
        {
          "valor": "02",
          "rotulo": "02-Embalagem"
        },
        {
          "valor": "03",
          "rotulo": "03-Produto em Processo"
        },
        {
          "valor": "04",
          "rotulo": "04-Produto Acabado"
        },
        {
          "valor": "05",
          "rotulo": "05-Subproduto"
        },
        {
          "valor": "06",
          "rotulo": "06-Produto Intermediário"
        },
        {
          "valor": "07",
          "rotulo": "07-Material de Uso e Consumo"
        },
        {
          "valor": "08",
          "rotulo": "08-Ativo Imobilizado"
        },
        {
          "valor": "09",
          "rotulo": "09-Serviços"
        },
        {
          "valor": "10",
          "rotulo": "10-Outros insumos"
        },
        {
          "valor": "99",
          "rotulo": "99-Outras"
        }
      ],
      "obrigatorio": true,
      "largura": 4
    },
    {
      "id": "D001_D002_Id",
      "rotulo": "Sub-grupo",
      "tipo": "escolha",
      "valor": "1",
      "opcoes": [
        {
          "valor": "",
          "rotulo": ""
        },
        {
          "valor": "1",
          "rotulo": "PARABOLT -"
        },
        {
          "valor": "2",
          "rotulo": "PARAFUSO CHIPBOARD -"
        }
      ],
      "largura": 4
    },
    {
      "id": "D001_D005_Id",
      "rotulo": "NCM",
      "tipo": "escolha",
      "valor": "1",
      "opcoes": [
        {
          "valor": "",
          "rotulo": ""
        },
        {
          "valor": "1",
          "rotulo": "73181900 - I - ARTIGOS ROSCADOS, OUTROS - 6.50"
        }
      ],
      "largura": 4
    },
    {
      "id": "D049_Origem_Mercadoria",
      "rotulo": "Origem",
      "tipo": "escolha",
      "valor": "1",
      "opcoes": [
        {
          "valor": "",
          "rotulo": ""
        },
        {
          "valor": "0",
          "rotulo": "0 - Nacional - exceto as indicadas nos códigos 3 a 5"
        },
        {
          "valor": "1",
          "rotulo": "1 - Estrangeira - Importação direta, exceto a indicada no código 6"
        },
        {
          "valor": "2",
          "rotulo": "2 - Estrangeira - Adquirida no mercado interno, exceto a indicada no código 7"
        },
        {
          "valor": "3",
          "rotulo": "3 - Nacional - mercadoria ou bem com Conteúdo de Importação superior a 40%"
        },
        {
          "valor": "4",
          "rotulo": "4 - Nacional - cuja produção tenha sido feita em conformidade com os processos produtivos básicos de que tratam as legislações citadas nos Ajustes"
        },
        {
          "valor": "5",
          "rotulo": "5 - Nacional - mercadoria ou bem com Conteúdo de Importação inferior ou igual a 40%"
        },
        {
          "valor": "6",
          "rotulo": "6 - Estrangeira - Importação direta, sem similar nacional, constante em lista da CAMEX"
        },
        {
          "valor": "7",
          "rotulo": "7 - Estrangeira - Adquirida no mercado interno, sem similar nacional, constante em lista da CAMEX"
        },
        {
          "valor": "8",
          "rotulo": "8 - Nacional - Mercadoria ou bem com Conteúdo de Importação superior a 70% (setenta por cento)"
        }
      ],
      "largura": 4
    },
    {
      "id": "D009A_Flag_Pertence_Empresa",
      "rotulo": "Pertence à empresa",
      "tipo": "escolha",
      "valor": "",
      "opcoes": [
        {
          "valor": "",
          "rotulo": ""
        },
        {
          "valor": "S",
          "rotulo": "Sim"
        },
        {
          "valor": "N",
          "rotulo": "Não"
        }
      ],
      "largura": 4
    },
    {
      "id": "D009_Preco_1",
      "rotulo": "Preço",
      "tipo": "valor",
      "valor": "1,8600",
      "casas": 4,
      "largura": 3
    },
    {
      "id": "D009_IPV_1",
      "rotulo": "IPV",
      "tipo": "valor",
      "valor": "2,246713",
      "casas": 6,
      "largura": 3
    },
    {
      "id": "D009_ICF_1",
      "rotulo": "ICF",
      "tipo": "valor",
      "valor": "1,5290",
      "casas": 4,
      "largura": 3
    },
    {
      "id": "D001_Peso_Unitario_Kg",
      "rotulo": "Peso líquido kg",
      "tipo": "valor",
      "valor": "0,104",
      "casas": 3,
      "largura": 3
    },
    {
      "id": "D001_Qte_Embalagem",
      "rotulo": "Embalagem venda",
      "tipo": "valor",
      "valor": "50,000",
      "casas": 3,
      "largura": 3
    },
    {
      "id": "D001_Peso_Unitario_Bruto",
      "rotulo": "Peso bruto kg",
      "tipo": "valor",
      "valor": "",
      "casas": 3,
      "largura": 3
    },
    {
      "id": "D049_Quantidade_Embalagem_Compra",
      "rotulo": "Embalagem compra",
      "tipo": "valor",
      "valor": "",
      "casas": 2,
      "largura": 3
    },
    {
      "id": "D001_Cubagem_Unitaria",
      "rotulo": "Cubagem",
      "tipo": "valor",
      "valor": "",
      "casas": 6,
      "largura": 3
    },
    {
      "id": "D001_Quantidade_Tributavel",
      "rotulo": "Qtde tributável",
      "tipo": "valor",
      "valor": "",
      "casas": 3,
      "largura": 3
    },
    {
      "id": "D049_Flag_Nao_Comprar",
      "rotulo": "Comprar",
      "tipo": "escolha",
      "valor": "N",
      "opcoes": [
        {
          "valor": "N",
          "rotulo": "Sim"
        },
        {
          "valor": "S",
          "rotulo": "Não"
        }
      ],
      "largura": 4
    },
    {
      "id": "D001_Flag_Etiqueta_Pedido",
      "rotulo": "Etiqueta pedido",
      "tipo": "escolha",
      "valor": "N",
      "opcoes": [
        {
          "valor": "S",
          "rotulo": "Sim"
        },
        {
          "valor": "N",
          "rotulo": "Não"
        }
      ],
      "largura": 4
    },
    {
      "id": "D001A_Flag_Validade",
      "rotulo": "Tem validade",
      "tipo": "escolha",
      "valor": "N",
      "opcoes": [
        {
          "valor": "N",
          "rotulo": "Não"
        },
        {
          "valor": "S",
          "rotulo": "Sim"
        }
      ],
      "largura": 4
    },
    {
      "id": "D001A_Flag_Produto_Emite_Certificado",
      "rotulo": "Envia certificado",
      "tipo": "escolha",
      "valor": "N",
      "opcoes": [
        {
          "valor": "N",
          "rotulo": "Não"
        },
        {
          "valor": "S",
          "rotulo": "Sim"
        }
      ],
      "largura": 4
    },
    {
      "id": "D001A_Codigo_IMPA",
      "rotulo": "Código IMPA",
      "tipo": "texto",
      "valor": "",
      "maximo": 20,
      "maiusculas": true,
      "largura": 4
    },
    {
      "id": "D001A_D187_Id",
      "rotulo": "Tipo produto",
      "tipo": "escolha",
      "valor": "",
      "opcoes": [
        {
          "valor": "",
          "rotulo": ""
        }
      ],
      "largura": 4
    },
    {
      "id": "D049_Data_Cadastro",
      "rotulo": "Data cadastro",
      "tipo": "data",
      "valor": "",
      "largura": 3
    },
    {
      "id": "D001_Especificacoes",
      "rotulo": "Especificações",
      "tipo": "area",
      "valor": "",
      "maiusculas": true,
      "largura": 6
    },
    {
      "id": "D001_Observacao_Compra",
      "rotulo": "Observação venda",
      "tipo": "area",
      "valor": "",
      "maiusculas": true,
      "largura": 6
    }
  ],
  "gravar": {
    "permitido": false,
    "motivo": "Você não possui permissão para incluir/alterar/excluir produtos"
  },
  "secoes": [
    {
      "id": "cadastro",
      "rotulo": "Cadastro",
      "grupos": [
        {
          "rotulo": "Identificação",
          "campos": [
            "D001_Codigo_Produto",
            "D001_Codigo_Barras",
            "D001_Descricao_Produto",
            "D001_Codigo_Barras_Tributavel",
            "D001_Descricao_Ingles",
            "D001_Flag_Pre_Cadastro",
            "D049_D082_Id",
            "D001_Flag_Ativo"
          ]
        },
        {
          "rotulo": "Classificação e fiscal",
          "campos": [
            "D001_C008_Id",
            "D049_Flag_Tipo",
            "D001_D003_Id",
            "D001_D037_Id",
            "D001_D060_Id",
            "D001_Flag_Tipo_Item",
            "D001_D002_Id",
            "D001_D005_Id",
            "D049_Origem_Mercadoria",
            "D009A_Flag_Pertence_Empresa"
          ]
        },
        {
          "rotulo": "Preço de venda",
          "campos": [
            "D009_Preco_1",
            "D009_IPV_1",
            "D009_ICF_1"
          ]
        },
        {
          "rotulo": "Embalagem e medidas",
          "campos": [
            "D001_Peso_Unitario_Kg",
            "D001_Qte_Embalagem",
            "D001_Peso_Unitario_Bruto",
            "D049_Quantidade_Embalagem_Compra",
            "D001_Cubagem_Unitaria",
            "D001_Quantidade_Tributavel"
          ]
        },
        {
          "rotulo": "Compra e controle",
          "campos": [
            "D049_Flag_Nao_Comprar",
            "D001_Flag_Etiqueta_Pedido",
            "D001A_Flag_Validade",
            "D001A_Flag_Produto_Emite_Certificado",
            "D001A_Codigo_IMPA",
            "D001A_D187_Id",
            "D049_Data_Cadastro"
          ]
        },
        {
          "rotulo": "Textos",
          "campos": [
            "D001_Especificacoes",
            "D001_Observacao_Compra"
          ]
        }
      ]
    }
  ],
  "cabecalho": {
    "titulo": "I90 · CH PB 1/2X4 ZB",
    "resumo": [],
    "selos": []
  }
} as unknown as Formulario;

const INSPETOR = {
  "chave": "1",
  "cabecalho": {
    "titulo": "I90 · CH PB 1/2X4 ZB",
    "selos": [],
    "resumo": [
      {
        "rotulo": "Marca",
        "valor": "FIXAR"
      },
      {
        "rotulo": "Unidade",
        "valor": "PC"
      },
      {
        "rotulo": "NCM",
        "valor": "73181900"
      }
    ]
  },
  "imagens": [
    {
      "url": "__FOTO__",
      "titulo": "I90 · CH PB 1/2X4 ZB"
    }
  ],
  "secoes": [
    {
      "titulo": "Estoque",
      "linhas": [
        {
          "rotulo": "Físico",
          "valor": "13.000,00"
        },
        {
          "rotulo": "Pedidos",
          "valor": "1.250,00"
        },
        {
          "rotulo": "Separado",
          "valor": "0,00"
        },
        {
          "rotulo": "Loja",
          "valor": "0,00"
        },
        {
          "rotulo": "Fora",
          "valor": "0,00"
        },
        {
          "rotulo": "Similares",
          "valor": "150,00"
        },
        {
          "rotulo": "Em compra (OC)",
          "valor": "172.000,00",
          "tom": "info"
        },
        {
          "rotulo": "Livre",
          "valor": "11.750,00",
          "destaque": true,
          "tom": "sucesso"
        }
      ]
    },
    {
      "titulo": "Custos",
      "linhas": [
        {
          "rotulo": "Última compra",
          "valor": "0,7900"
        },
        {
          "rotulo": "Comprado em",
          "valor": "27/03/2026"
        },
        {
          "rotulo": "Médio",
          "valor": "0,7900"
        },
        {
          "rotulo": "Tabela",
          "valor": "0,0000"
        },
        {
          "rotulo": "Manual",
          "valor": "0,0000"
        },
        {
          "rotulo": "ICF",
          "valor": "1,5290"
        },
        {
          "rotulo": "Custo × ICF",
          "valor": "1,2079",
          "destaque": true
        }
      ]
    },
    {
      "titulo": "Preço",
      "linhas": [
        {
          "rotulo": "Preço",
          "valor": "1,8600"
        },
        {
          "rotulo": "IPV",
          "valor": "2,246713"
        },
        {
          "rotulo": "Última venda",
          "valor": "15/12/2026"
        },
        {
          "rotulo": "Margem",
          "valor": "35,1%",
          "destaque": true,
          "tom": "sucesso"
        }
      ]
    },
    {
      "titulo": "Produto",
      "linhas": [
        {
          "rotulo": "Código",
          "valor": "I90"
        },
        {
          "rotulo": "Unidade",
          "valor": "PC"
        },
        {
          "rotulo": "NCM",
          "valor": "73181900"
        },
        {
          "rotulo": "Linha",
          "valor": "MECANICO"
        },
        {
          "rotulo": "Marca",
          "valor": "FIXAR"
        }
      ]
    }
  ],
  "tabelas": [
    {
      "id": "movimentacoes",
      "titulo": "Movimentações",
      "colunas": [
        {
          "rotulo": "Data"
        },
        {
          "rotulo": "Cód.",
          "numero": true
        },
        {
          "rotulo": "Cliente / fornecedor"
        },
        {
          "rotulo": "Descrição"
        },
        {
          "rotulo": "CFOP"
        },
        {
          "rotulo": "Op."
        },
        {
          "rotulo": "Qtde",
          "numero": true
        },
        {
          "rotulo": "Saldo",
          "numero": true
        },
        {
          "rotulo": "Custo",
          "numero": true
        },
        {
          "rotulo": "Médio",
          "numero": true
        },
        {
          "rotulo": "Preço",
          "numero": true
        }
      ],
      "linhas": [
        [
          "15/12/2026",
          "36",
          "TRANSFER. FERRAGENS LTDA",
          "VENDA NF 101244",
          "5102",
          "S",
          "-250,00",
          "13.000,00",
          "0,7900",
          "0,7900",
          "1,8600"
        ],
        [
          "11/12/2026",
          "812",
          "MOVEIS SAO BENTO",
          "VENDA NF 101198",
          "6102",
          "S",
          "-1.000,00",
          "13.250,00",
          "0,7900",
          "0,7900",
          "1,8400"
        ],
        [
          "04/12/2026",
          "1204",
          "ACME FERRAGENS",
          "VENDA NF 101150",
          "5102",
          "S",
          "-500,00",
          "14.250,00",
          "0,7900",
          "0,7900",
          "1,8600"
        ],
        [
          "28/11/2026",
          "",
          "",
          "AJUSTE DE INVENTARIO",
          "",
          "B",
          "50,00",
          "14.750,00",
          "0,7900",
          "0,7900",
          "0,0000"
        ],
        [
          "19/11/2026",
          "3381",
          "HANGZHOU FASTENERS CO",
          "IMPORTACAO DI 26/1834",
          "3102",
          "E",
          "10.000,00",
          "14.700,00",
          "0,7900",
          "0,7900",
          "0,0000"
        ],
        [
          "10/11/2026",
          "56162",
          "METALURGICA ALVORADA",
          "VENDA NF 100987",
          "6102",
          "S",
          "-2.300,00",
          "4.700,00",
          "0,7900",
          "0,7900",
          "1,8600"
        ],
        [
          "03/11/2026",
          "56162",
          "METALURGICA ALVORADA",
          "DEVOLUCAO NF 4471",
          "1202",
          "C",
          "100,00",
          "7.000,00",
          "0,7900",
          "0,7900",
          "1,8600"
        ]
      ],
      "tons": {
        "coluna": 5,
        "valores": {
          "E": "sucesso",
          "S": "perigo",
          "B": "info",
          "C": "atencao"
        }
      }
    },
    {
      "id": "pedidos",
      "titulo": "Pedidos em aberto",
      "colunas": [
        {
          "rotulo": "Pedido",
          "numero": true
        },
        {
          "rotulo": "Emissão"
        },
        {
          "rotulo": "Cliente"
        },
        {
          "rotulo": "Vendedor"
        },
        {
          "rotulo": "Situação"
        },
        {
          "rotulo": "Qtde",
          "numero": true
        },
        {
          "rotulo": "Separado",
          "numero": true
        },
        {
          "rotulo": "Unitário",
          "numero": true
        },
        {
          "rotulo": "Total",
          "numero": true
        }
      ],
      "linhas": [
        [
          "595238",
          "15/12/2026",
          "TRANSFER. FERRAGENS",
          "ANA",
          "Separando",
          "250,00",
          "0,00",
          "1,8600",
          "465,00"
        ],
        [
          "595231",
          "14/12/2026",
          "ACME FERRAGENS",
          "BRUNO",
          "Aguardando Liberação",
          "1.000,00",
          "0,00",
          "1,8600",
          "1.860,00"
        ]
      ]
    },
    {
      "id": "orcamentos",
      "titulo": "Orçamentos",
      "colunas": [
        {
          "rotulo": "Orçamento",
          "numero": true
        },
        {
          "rotulo": "Emissão"
        },
        {
          "rotulo": "Cliente"
        },
        {
          "rotulo": "Vendedor"
        },
        {
          "rotulo": "Situação"
        },
        {
          "rotulo": "Qtde",
          "numero": true
        },
        {
          "rotulo": "Unitário",
          "numero": true
        }
      ],
      "linhas": [
        [
          "174692",
          "15/12/2026",
          "TRANSFER. FERRAGENS",
          "ANA",
          "Pedido gerado",
          "250,00",
          "1,8600"
        ]
      ]
    },
    {
      "id": "oc",
      "titulo": "OC",
      "colunas": [
        {
          "rotulo": "OC",
          "numero": true
        },
        {
          "rotulo": "Emissão"
        },
        {
          "rotulo": "Fornecedor"
        },
        {
          "rotulo": "Situação"
        },
        {
          "rotulo": "Qtde",
          "numero": true
        },
        {
          "rotulo": "Pendente",
          "numero": true
        },
        {
          "rotulo": "Custo",
          "numero": true
        }
      ],
      "linhas": [
        [
          "8812",
          "30/11/2026",
          "HANGZHOU FASTENERS CO",
          "Em trânsito",
          "172.000,00",
          "172.000,00",
          "0,7100"
        ]
      ]
    }
  ]
} as unknown as Inspetor;

// semFoto: o produto começa sem foto (a área de adicionar). As fotos enviadas ficam na memória,
// como se o bucket as guardasse: o envio de verdade é o comando da rota (ADR 0058).
export function produtos({ semFoto = false }: { semFoto?: boolean } = {}): Fonte {
  let proxima = 1;
  let fotos: { id?: string; url: string; titulo: string }[] = semFoto ? [] : (INSPETOR.imagens ?? []).map((imagem) => ({ ...imagem, url: FOTO }));
  return {
    id: "exemplo/produtos",
    async lista(): Promise<Lista> {
      return {
        titulo: "Produtos",
        colunas: [
          { id: "codigo", rotulo: "Código", tipo: "texto", estreita: true },
          { id: "descricao", rotulo: "Descrição", tipo: "texto" },
          { id: "estoque", rotulo: "Estoque", tipo: "numero" },
        ],
        filtros: [],
        linhas: [{ chave: "1", titulo: "CH PB 1/2X4 ZB", celulas: ["I90", "CH PB 1/2X4 ZB", "13.000,00"] }],
        total: 1,
        pagina: 1,
        porPagina: 20,
        incluir: { permitido: true },
        edicao: "ficha",
        janela: { incluir: "Novo produto", editar: "Produto" },
      };
    },
    async formulario(chave: string) {
      return chave ? FICHA : { ...FICHA, chave: "", cabecalho: { titulo: "Novo produto", resumo: [], selos: [] } };
    },
    async gravar(chave: string) {
      return { ok: true, chave };
    },
    async inspetor(chave: string) {
      return { ...INSPETOR, chave, imagens: fotos, fotos: { enviar: "foto", remover: "semFoto", permitido: true } };
    },
    async comando(nome: string, chave: string, dados: Record<string, string | File> = {}) {
      const imagem = dados.imagem;
      if (nome === "foto" && imagem instanceof File) {
        fotos = [...fotos, { id: String(proxima++), url: URL.createObjectURL(imagem), titulo: imagem.name }];
      }
      if (nome === "semFoto") fotos = fotos.filter((foto) => foto.id !== dados.foto);
      return { ok: true as const, chave };
    },
  };
}
