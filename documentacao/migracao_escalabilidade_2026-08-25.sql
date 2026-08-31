-- Migração de escalabilidade (2026-08-25) — ver documentacao/PLANO_REFATORACAO_V2.md
-- para o achado completo. Segura de rodar em produção: só CREATE TABLE e ADD
-- INDEX, não altera nem apaga nenhum dado existente.
--
-- Depois de rodar isso, rode também o backfill:
--   php documentacao/backfill_numeros_reservados.php
-- (popula numeros_reservados com os pedidos pendentes/pagos que já existem —
-- sem isso, pedidos antigos não ficam protegidos pela chave única.)

-- 1) Tabela de controle de números reservados — a chave primária composta
--    garante (no próprio banco) que dois pedidos nunca reivindicam o mesmo
--    número da mesma campanha, mesmo sob concorrência real.
CREATE TABLE IF NOT EXISTS `numeros_reservados` (
  `campanha_id` INT NOT NULL,
  `numero` INT NOT NULL,
  `pedido_id` INT NOT NULL,
  `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`campanha_id`, `numero`),
  KEY `idx_pedido_id` (`pedido_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

-- 2) Índices que faltavam nas colunas mais consultadas do fluxo de compra e
--    de confirmação de pagamento (hoje só existe a PRIMARY KEY em cada tabela).
ALTER TABLE `lista_pedidos` ADD INDEX `idx_campanha_status` (`campanha_id`, `status`);
ALTER TABLE `lista_pedidos` ADD INDEX `idx_token_pedido` (`token_pedido`);
ALTER TABLE `lista_pedidos` ADD INDEX `idx_id_mp` (`id_mp`);
ALTER TABLE `clientes` ADD INDEX `idx_telefone` (`telefone`);
