-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Tempo de geração: 08/02/2026 às 19:35
-- Versão do servidor: 11.8.3-MariaDB-log
-- Versão do PHP: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `u214219698_rifasnew`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `campanhas`
--

CREATE TABLE `campanhas` (
  `id` int(30) NOT NULL,
  `autor_id` int(30) NOT NULL,
  `nome` text NOT NULL,
  `subtitulo` text DEFAULT NULL,
  `descricao` text NOT NULL,
  `imagem_capa` varchar(255) DEFAULT NULL,
  `caminho_imagem` text DEFAULT NULL,
  `galeria_imagens` text DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 0,
  `layout` int(11) DEFAULT 0,
  `data_criacao` datetime NOT NULL DEFAULT current_timestamp(),
  `data_atualizacao` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `data_sorteio` datetime DEFAULT NULL,
  `preco` float(12,2) NOT NULL DEFAULT 0.00,
  `quantidade_numeros` text NOT NULL,
  `compra_minima` text NOT NULL,
  `compra_maxima` text NOT NULL,
  `numeros_pendentes` longtext NOT NULL,
  `numeros_pagos` text NOT NULL,
  `habilitar_pacote_padrao` text DEFAULT NULL,
  `pacote_padrao` text DEFAULT NULL,
  `habilitar_adicao_rapida` text DEFAULT NULL,
  `adicao_rapida` text DEFAULT NULL,
  `habilitar_pacote_promocional` text DEFAULT NULL,
  `pacote_promocional` text DEFAULT NULL,
  `habilitar_desconto_acumulativo` text DEFAULT NULL,
  `habilita_pacote_promocional_exclusivo` text DEFAULT NULL,
  `pacotes_exclusivos` text DEFAULT NULL,
  `habilitar_ranking` text NOT NULL,
  `mensagem_ranking` text DEFAULT NULL,
  `selecionar_top_ganhadores` text NOT NULL,
  `filtro_periodo_top_ganhadores` text NOT NULL,
  `exibir_ranking` text DEFAULT NULL,
  `quantidade_ranking` text NOT NULL,
  `habilitar_barra_progresso` text NOT NULL,
  `ativar_progresso_manual` tinyint(1) UNSIGNED NOT NULL DEFAULT 0,
  `porcentagem_barra_progresso` text DEFAULT NULL,
  `numero_sorteio` text DEFAULT NULL,
  `tipo_sorteio` tinyint(1) NOT NULL DEFAULT 0,
  `campanha_destaque` text DEFAULT NULL,
  `campanha_privada` text NOT NULL,
  `vencedor_sorteio` text DEFAULT NULL,
  `habilitar_cotas_em_dobro` tinyint(1) UNSIGNED NOT NULL DEFAULT 0,
  `cotas_premiadas` text DEFAULT NULL,
  `descricao_cotas_premiadas` text DEFAULT NULL,
  `mostrar_cotas_premiadas` text DEFAULT NULL,
  `status_cotas_premiadas` text DEFAULT NULL,
  `flag_exclusao` int(11) DEFAULT 0,
  `titulo_cotas_dobro` varchar(255) DEFAULT NULL,
  `subtitulo_cotas_dobro` text DEFAULT NULL,
  `premio_cotas_premiadas` text DEFAULT NULL,
  `titulo_roleta` varchar(255) DEFAULT '? Roleta da Sorte',
  `itens_roleta` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `descricao_roleta` text DEFAULT NULL,
  `habilitar_roleta` tinyint(1) DEFAULT 0,
  `habilitar_pacotes_roleta` tinyint(1) DEFAULT 0,
  `titulo_raspadinha` varchar(255) DEFAULT '? Raspadinha da Sorte',
  `habilitar_pacotes_raspadinha` int(11) DEFAULT NULL,
  `habilitar_raspadinha` tinyint(1) DEFAULT 0,
  `descricao_raspadinha` text DEFAULT NULL,
  `itens_raspadinha` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

--
-- Despejando dados para a tabela `campanhas`
--

INSERT INTO `campanhas` (`id`, `autor_id`, `nome`, `subtitulo`, `descricao`, `imagem_capa`, `caminho_imagem`, `galeria_imagens`, `status`, `layout`, `data_criacao`, `data_atualizacao`, `data_sorteio`, `preco`, `quantidade_numeros`, `compra_minima`, `compra_maxima`, `numeros_pendentes`, `numeros_pagos`, `habilitar_pacote_padrao`, `pacote_padrao`, `habilitar_adicao_rapida`, `adicao_rapida`, `habilitar_pacote_promocional`, `pacote_promocional`, `habilitar_desconto_acumulativo`, `habilita_pacote_promocional_exclusivo`, `pacotes_exclusivos`, `habilitar_ranking`, `mensagem_ranking`, `selecionar_top_ganhadores`, `filtro_periodo_top_ganhadores`, `exibir_ranking`, `quantidade_ranking`, `habilitar_barra_progresso`, `ativar_progresso_manual`, `porcentagem_barra_progresso`, `numero_sorteio`, `tipo_sorteio`, `campanha_destaque`, `campanha_privada`, `vencedor_sorteio`, `habilitar_cotas_em_dobro`, `cotas_premiadas`, `descricao_cotas_premiadas`, `mostrar_cotas_premiadas`, `status_cotas_premiadas`, `flag_exclusao`, `titulo_cotas_dobro`, `subtitulo_cotas_dobro`, `premio_cotas_premiadas`, `titulo_roleta`, `itens_roleta`, `descricao_roleta`, `habilitar_roleta`, `habilitar_pacotes_roleta`, `titulo_raspadinha`, `habilitar_pacotes_raspadinha`, `habilitar_raspadinha`, `descricao_raspadinha`, `itens_raspadinha`) VALUES
(10, 1, 'Civic por apenas R$ 0,49 🍀', 'Sorteio pela Loteria Federal.', 'Seu Civic por apenas R$ 0,49 🍀', 'uploads/campanhas/capa_10_1770526960.png', 'uploads/campanhas/principal_10_1770526960.png', '', 1, 4, '2025-10-20 19:59:30', '2026-02-08 18:04:34', '2025-12-24 19:00:00', 0.22, '100', '1', '1000000', '0', '0', '0', '', '0', '', '1', '[{\"valor_bilhete\":0.29,\"quantidade_numeros\":50,\"valor_pacote\":14.5,\"codigo_pacote\":\"PTUMAODP\",\"beneficio_tipo\":\"roleta\",\"beneficio_quantidade\":5},{\"valor_bilhete\":0.19,\"quantidade_numeros\":10000,\"valor_pacote\":1900,\"codigo_pacote\":\"JIER381Q\",\"beneficio_tipo\":\"raspadinha\",\"beneficio_quantidade\":5}]', '0', '0', '[]', '0', '', '0', '{\"filtro\":\"hoje\",\"valor\":\"\"}', '0', '', '0', 0, '0', '', 1, '1', '0', '', 0, '6,20,25,27,28,82,88,92,94,95', '123', '1', 'bloqueado', 0, '', '', '[{\"cota\":6,\"premio\":\"car\",\"status\":\"resgatada\"},{\"cota\":20,\"premio\":\"car\",\"status\":\"resgatada\"},{\"cota\":25,\"premio\":\"car\",\"status\":\"resgatada\"},{\"cota\":27,\"premio\":\"car\",\"status\":\"resgatada\"},{\"cota\":28,\"premio\":\"car\",\"status\":\"resgatada\"},{\"cota\":82,\"premio\":\"car\",\"status\":\"resgatada\"},{\"cota\":88,\"premio\":\"car\",\"status\":\"bloqueado\"},{\"cota\":92,\"premio\":\"car\",\"status\":\"bloqueado\"},{\"cota\":94,\"premio\":\"car\",\"status\":\"bloqueado\"},{\"cota\":95,\"premio\":\"car\",\"status\":\"bloqueado\"}]', '🎰 Roleta da Sorte', '[{\"nome\":\"R$ 500,00 NO PIX\",\"quantidade\":5,\"status\":\"disponivel\"},{\"nome\":\"1.000 NO PIX \",\"quantidade\":4,\"status\":\"disponivel\"}]', 'Gire a roletinha e ganhe prêmios incriveis!', 1, 0, '🎫 Raspadinha da Sorte', NULL, 1, 'Raspe a roletinha e ganhe prêmios incríveis!', '[{\"nome\":\"R$ 500,00 NO PIX\",\"quantidade\":4,\"status\":\"disponivel\"},{\"nome\":\"R$ 1.000,00 NO PIX\",\"quantidade\":4,\"status\":\"disponivel\"}]');

-- --------------------------------------------------------

--
-- Estrutura para tabela `clientes`
--

CREATE TABLE `clientes` (
  `id` int(11) NOT NULL,
  `nome` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `telefone` varchar(20) DEFAULT NULL,
  `cpf` varchar(14) DEFAULT NULL,
  `data_criacao` datetime DEFAULT current_timestamp(),
  `data_atualizacao` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

--
-- Despejando dados para a tabela `clientes`
--

INSERT INTO `clientes` (`id`, `nome`, `email`, `telefone`, `cpf`, `data_criacao`, `data_atualizacao`) VALUES
(10065, 'caio', 'caiogomesteodoro21@gmail.com', '11945894011', '39448004869', '2026-02-05 01:50:46', '2026-02-05 01:50:46');

-- --------------------------------------------------------

--
-- Estrutura para tabela `configuracoes`
--

CREATE TABLE `configuracoes` (
  `id` int(11) NOT NULL,
  `titulo` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `telefone` varchar(20) DEFAULT NULL,
  `tema` varchar(20) DEFAULT 'padrao',
  `logo` varchar(255) DEFAULT NULL,
  `habilitar_compartilhamento` tinyint(1) DEFAULT 0,
  `habilitar_grupos` tinyint(1) DEFAULT 0,
  `link_grupo` varchar(255) DEFAULT NULL,
  `campos_obrigatorios` text DEFAULT NULL,
  `termos_uso` text DEFAULT NULL,
  `politica_privacidade` text DEFAULT NULL,
  `texto_rodape` text DEFAULT NULL,
  `copyright` text DEFAULT NULL,
  `cotas_ocultas` text DEFAULT NULL,
  `mensagem_cota_oculta` text DEFAULT NULL,
  `perguntas_frequentes` text DEFAULT NULL,
  `termos_condicoes` text DEFAULT NULL,
  `habilitar_mercadopago` varchar(255) DEFAULT NULL,
  `mercadopago_token_acesso` varchar(255) DEFAULT NULL,
  `habilitar_pay2m` varchar(255) DEFAULT NULL,
  `pay2m_client_key` varchar(255) DEFAULT NULL,
  `pay2m_client_secret` varchar(255) DEFAULT NULL,
  `habilitar_paggue` varchar(255) DEFAULT NULL,
  `paggue_client_key` varchar(255) DEFAULT NULL,
  `paggue_client_secret` varchar(255) DEFAULT NULL,
  `pixel_facebook` varchar(255) DEFAULT NULL,
  `pixel_google` varchar(255) DEFAULT NULL,
  `outros_pixels` text DEFAULT NULL,
  `habilitar_api_tiktok` tinyint(1) DEFAULT 0,
  `token_tiktok` varchar(255) DEFAULT NULL,
  `habilitar_api_kawai` tinyint(1) DEFAULT 0,
  `token_kawai` varchar(255) DEFAULT NULL,
  `habilitar_api_facebook` tinyint(1) DEFAULT 0,
  `habilitar_google_analytics` tinyint(1) DEFAULT 0,
  `token_google_analytics` varchar(255) DEFAULT NULL,
  `habilitar_utmify` tinyint(1) DEFAULT 0,
  `token_utmify` varchar(255) DEFAULT NULL,
  `data_criacao` timestamp NOT NULL DEFAULT current_timestamp(),
  `data_atualizacao` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `url_principal` varchar(255) DEFAULT NULL,
  `link_youtube` varchar(255) DEFAULT NULL,
  `link_facebook` varchar(255) DEFAULT NULL,
  `link_instagram` varchar(255) DEFAULT NULL,
  `login_bg_color` varchar(7) DEFAULT '#1F2937',
  `login_image` varchar(255) DEFAULT NULL,
  `mercadopago` int(11) DEFAULT 0,
  `habilitar_fale_conosco` varchar(255) DEFAULT NULL,
  `link_fale_conosco` varchar(255) DEFAULT NULL,
  `habilitar_efipay` tinyint(1) NOT NULL DEFAULT 0,
  `efipay_chave_pix` varchar(255) DEFAULT NULL,
  `efipay_client_id` varchar(255) DEFAULT NULL,
  `efipay_client_secret` varchar(255) DEFAULT NULL,
  `efipay_certificado` varchar(255) DEFAULT NULL,
  `efipay_certificado_senha` varchar(255) DEFAULT NULL,
  `habilitar_split_efipay` tinyint(1) NOT NULL DEFAULT 0,
  `efipay_split_config` text DEFAULT NULL,
  `efipay_split_config_id` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

--
-- Despejando dados para a tabela `configuracoes`
--

INSERT INTO `configuracoes` (`id`, `titulo`, `email`, `telefone`, `tema`, `logo`, `habilitar_compartilhamento`, `habilitar_grupos`, `link_grupo`, `campos_obrigatorios`, `termos_uso`, `politica_privacidade`, `texto_rodape`, `copyright`, `cotas_ocultas`, `mensagem_cota_oculta`, `perguntas_frequentes`, `termos_condicoes`, `habilitar_mercadopago`, `mercadopago_token_acesso`, `habilitar_pay2m`, `pay2m_client_key`, `pay2m_client_secret`, `habilitar_paggue`, `paggue_client_key`, `paggue_client_secret`, `pixel_facebook`, `pixel_google`, `outros_pixels`, `habilitar_api_tiktok`, `token_tiktok`, `habilitar_api_kawai`, `token_kawai`, `habilitar_api_facebook`, `habilitar_google_analytics`, `token_google_analytics`, `habilitar_utmify`, `token_utmify`, `data_criacao`, `data_atualizacao`, `url_principal`, `link_youtube`, `link_facebook`, `link_instagram`, `login_bg_color`, `login_image`, `mercadopago`, `habilitar_fale_conosco`, `link_fale_conosco`, `habilitar_efipay`, `efipay_chave_pix`, `efipay_client_id`, `efipay_client_secret`, `efipay_certificado`, `efipay_certificado_senha`, `habilitar_split_efipay`, `efipay_split_config`, `efipay_split_config_id`) VALUES
(1, 'Rifa', 'Rifa@gmail.com', '123456789', 'escuro', 'assets/imgs/logo_698816dc95853.jfif', 0, 0, '', 'nome,email,cpf', 'termos de uso...', '', '', '', '', '', 'Quando é o sorteio?/\r\nO sorteio é hoje/', '', '0', '', '0', NULL, NULL, '0', '', '', '', '', '', 0, '', 0, '', 0, 0, '', 0, '', '2025-05-06 05:46:45', '2026-02-08 19:35:25', NULL, '', '', '', '#000000', 'assets/imgs/login_698818b4a987a.jfif', 0, '1', 'google.com.br', 1, 'd7240b2b-2722-4ea8-8a95-4031a9d64d66', 'Client_Id_ca49d265601959b9f28fd422024a81e68da8a054', 'Client_Secret_58640c637314d00973b74bcd3fc0534b42bf5d9a', 'certificados/efipay_6983f744d2bf2.pem', '', 1, '{\"tipo\":\"percentual\",\"modo\":1,\"recebedores\":[{\"payee_code\":\"85526c4da5d0c3e1d79da21a57034334\",\"percentual\":50,\"conta\":\"870703-1\",\"cpf\":\"12108116850\"}]}', 'e8eb256b08bc476e8533ea6a8f343668');

-- --------------------------------------------------------

--
-- Estrutura para tabela `configuracoes_afiliados`
--

CREATE TABLE `configuracoes_afiliados` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `porcentagem_comissao` decimal(5,2) NOT NULL DEFAULT 10.00,
  `codigo_afiliado` varchar(50) DEFAULT NULL,
  `pix_chave` varchar(255) DEFAULT NULL,
  `pix_tipo` varchar(20) DEFAULT NULL,
  `banco_nome` varchar(100) DEFAULT NULL,
  `banco_agencia` varchar(20) DEFAULT NULL,
  `banco_conta` varchar(20) DEFAULT NULL,
  `banco_tipo` varchar(20) DEFAULT NULL,
  `banco_titular` varchar(100) DEFAULT NULL,
  `banco_documento` varchar(20) DEFAULT NULL,
  `data_criacao` datetime NOT NULL DEFAULT current_timestamp(),
  `data_atualizacao` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `campanha_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `historico_sorteios`
--

CREATE TABLE `historico_sorteios` (
  `id` int(11) NOT NULL,
  `data_sorteio` datetime NOT NULL,
  `campanha_id` int(11) NOT NULL DEFAULT 0,
  `tipo_sorteio` varchar(50) NOT NULL,
  `qtd_sorteada` int(11) NOT NULL,
  `filtro_data` date NOT NULL,
  `filtro_cotas` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `lista_pedidos`
--

CREATE TABLE `lista_pedidos` (
  `id` int(11) NOT NULL,
  `cliente_id` int(11) NOT NULL DEFAULT 0,
  `campanha_id` int(11) DEFAULT NULL,
  `afiliado_id` int(11) DEFAULT NULL,
  `quantidade` text DEFAULT NULL,
  `numeros_pedido` text DEFAULT NULL,
  `valor_total` float(12,2) NOT NULL DEFAULT 0.00,
  `status` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0 =pendente, 1=pago, 2=cancelado',
  `data_criacao` datetime DEFAULT NULL,
  `data_atualizacao` datetime DEFAULT NULL,
  `nome_produto` text NOT NULL,
  `token_pedido` varchar(100) NOT NULL,
  `metodo_pagamento` text DEFAULT NULL,
  `expiracao_pedido` text DEFAULT NULL,
  `codigo_pix` text DEFAULT NULL,
  `qrcode_pix` text DEFAULT NULL,
  `id_mp` varchar(255) DEFAULT NULL,
  `valor_desconto` text DEFAULT NULL,
  `codigo_pacote_roleta` varchar(50) DEFAULT NULL,
  `quantidade_giros_roleta` int(11) DEFAULT 0,
  `codigo_pacote_raspadinha` varchar(50) DEFAULT NULL,
  `quantidade_raspadinhas` int(11) DEFAULT NULL,
  `tipo_jogo` varchar(50) DEFAULT NULL,
  `cota_premiada` text DEFAULT NULL,
  `jogos` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `pagamentos_afiliados`
--

CREATE TABLE `pagamentos_afiliados` (
  `id` int(11) NOT NULL,
  `afiliado_id` int(11) NOT NULL,
  `valor_pago` decimal(10,2) NOT NULL,
  `data_pagamento` datetime NOT NULL,
  `comprovante_path` varchar(255) DEFAULT NULL,
  `status` enum('pendente','confirmado','rejeitado') DEFAULT 'pendente',
  `observacoes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `usuarios`
--

CREATE TABLE `usuarios` (
  `usuario_id` int(11) NOT NULL,
  `usuario_nome` varchar(250) NOT NULL,
  `usuario_sobrenome` varchar(250) NOT NULL,
  `usuario_telefone` varchar(50) DEFAULT NULL,
  `usuario_email` varchar(250) NOT NULL,
  `usuario_senha` text NOT NULL,
  `usuario_avatar` text DEFAULT NULL,
  `usuario_ultimo_login` datetime DEFAULT NULL,
  `usuario_tipo` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0 = usuário comum, 1 = administrador',
  `usuario_data_criacao` datetime NOT NULL DEFAULT current_timestamp(),
  `usuario_data_atualizacao` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `usuario_deletado` int(11) DEFAULT 0,
  `usuario_adm_master` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT='Tabela de Usuários';

--
-- Despejando dados para a tabela `usuarios`
--

INSERT INTO `usuarios` (`usuario_id`, `usuario_nome`, `usuario_sobrenome`, `usuario_telefone`, `usuario_email`, `usuario_senha`, `usuario_avatar`, `usuario_ultimo_login`, `usuario_tipo`, `usuario_data_criacao`, `usuario_data_atualizacao`, `usuario_deletado`, `usuario_adm_master`) VALUES
(1, 'Admin', 'adm', '123456789', 'admin@admin.com', '$2y$10$FiwSHJNwrL1S/xPzCSHhguGx7jC9EiZWp8XbP5GPn5IHB4sPe1pk2', 'assets/img/usuarios/681b65761352c_Foto Perfil Meta.PNG', NULL, 1, '2025-03-04 23:47:09', '2026-02-08 05:28:27', 0, 1);

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `campanhas`
--
ALTER TABLE `campanhas`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `clientes`
--
ALTER TABLE `clientes`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `configuracoes`
--
ALTER TABLE `configuracoes`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `configuracoes_afiliados`
--
ALTER TABLE `configuracoes_afiliados`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `historico_sorteios`
--
ALTER TABLE `historico_sorteios`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `lista_pedidos`
--
ALTER TABLE `lista_pedidos`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `pagamentos_afiliados`
--
ALTER TABLE `pagamentos_afiliados`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`usuario_id`),
  ADD UNIQUE KEY `usuario_email` (`usuario_email`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `campanhas`
--
ALTER TABLE `campanhas`
  MODIFY `id` int(30) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de tabela `clientes`
--
ALTER TABLE `clientes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10066;

--
-- AUTO_INCREMENT de tabela `configuracoes`
--
ALTER TABLE `configuracoes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de tabela `configuracoes_afiliados`
--
ALTER TABLE `configuracoes_afiliados`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT de tabela `historico_sorteios`
--
ALTER TABLE `historico_sorteios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=81;

--
-- AUTO_INCREMENT de tabela `lista_pedidos`
--
ALTER TABLE `lista_pedidos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT de tabela `pagamentos_afiliados`
--
ALTER TABLE `pagamentos_afiliados`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `usuario_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
