-- Scripts de otimização para a tabela redecard
-- Execute estes comandos no seu gerenciador de banco de dados (PostgreSQL)

-- Índice para acelerar filtros por Status
CREATE INDEX IF NOT EXISTS idx_redecard_status ON redecard (status);

-- Índice para acelerar filtros por Ponto de Venda
CREATE INDEX IF NOT EXISTS idx_redecard_ponto_venda ON redecard (ponto_venda);

-- Índice para acelerar filtros e ordenação por Data Rede
CREATE INDEX IF NOT EXISTS idx_redecard_data_rede ON redecard (data_rede DESC);

-- Índice para acelerar buscas por NSU (ILIKE pode ser lento, mas o índice ajuda em buscas exatas ou prefixos)
CREATE INDEX IF NOT EXISTS idx_redecard_nsu ON redecard (nsu);
CREATE INDEX IF NOT EXISTS idx_redecard_nsu_parcela ON redecard (nsu_parcela);

-- Analisar a tabela para atualizar as estatísticas do planejador de consultas
ANALYZE redecard;
