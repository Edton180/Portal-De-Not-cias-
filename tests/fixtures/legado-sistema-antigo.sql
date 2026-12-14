-- Banco de exemplo no formato do sistema antigo (PHP próprio) (dados inventados, só para teste)
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";

INSERT INTO `banners_links_table` (`id`, `nombre`, `link`) VALUES
(1, 'HS_TOP_1', 'https://exemplo.com/anunciante'),
(2, 'A_1', ''),
(3, 'Z_9', 'https://exemplo.com/');

INSERT INTO `categorias_noticias_table` (`id`, `nombre`) VALUES
(1, 'Educação'),
(18, 'Musica'),
(25, 'Geral');

INSERT INTO `categorias_noticias_vinculos_table` (`id_noticia`, `id_categoria`) VALUES
(10, 1),
(10, 18);

INSERT INTO `regiao_table` (`id`, `nombre`, `img`, `latitud`, `longitud`) VALUES
(1, 'SR', '', '', ''),
(2, 'Tucuruí', 'editor\\img\\regiao\\tucurui.png', '', '');

INSERT INTO `usuarios` (`id`, `fullname`, `password`, `email`, `phone`, `state`, `city`, `birthday`, `role`, `blocked`, `cuenta_verificada`, `recover_pending`, `isFacebook`, `oauth_uid`, `picture`) VALUES
(1, 'Editora Exemplo', '$2y$10$buYlnR76LF1wh9C8AA9B4uaQaFNNsOrsKAHkb4HZ0WoQmW.52lPTm', 'editora@exemplo.com', 0, '', '', '2000-01-01', 1, 0, 1, 0, 0, NULL, NULL),
(2, 'Leitor Exemplo', '$2y$10$abcdefghijklmnopqrstuuMmY0P7m8aW4o0w9sJ8h5Q3vXq0gR1yG', 'leitor@exemplo.com', 0, '', '', '2000-01-01', 0, 0, 1, 0, 0, NULL, NULL);

INSERT INTO `noticias_table` (`id`, `isVideo`, `isMultipleImage`, `categoria_video`, `isHS`, `regiao`, `titulo`, `subtitulo`, `palabra_clave`, `fecha`, `autor`, `midia_pcipal`, `legenda_pcipal`, `texto_1`, `youtube_1`, `instagram_1`, `link_banner_1`, `document_1`, `midia_2`, `legenda_2`, `texto_2`, `youtube_2`, `instagram_2`, `link_banner_2`, `document_2`, `midia_3`, `legenda_3`, `texto_3`, `youtube_3`, `instagram_3`, `link_banner_3`, `document_3`, `midia_4`, `legenda_4`, `texto_4`, `youtube_4`, `instagram_4`, `link_banner_4`, `document_4`, `midia_5`, `legenda_5`, `texto_5`, `youtube_5`, `instagram_5`, `link_banner_5`, `document_5`, `midia_6`, `legenda_6`, `texto_6`, `youtube_6`, `instagram_6`, `link_banner_6`, `document_6`, `ranking`, `isSchedule`, `scheduleDate`, `isPostOnFacebook`, `activa`, `slug`, `body`) VALUES
(10, 0, 0, 0, 0, 2, 'Ponte nova é inaugurada na cidade', 'Obra liga dois bairros', 'OBRAS', '2024-05-10 09:30:00', 'Redação Exemplo', '', 'reprodução ', '<p>Primeiro bloco do texto.</p>', '', '', '', '', '', 'Foto: Prefeitura', '<p>Segundo bloco, com aspas \'simples\' e barra \\ invertida.</p>', 'blnfpEB6TOg', '', '', '', '', '', '', '', '<blockquote class="instagram-media" data-instgrm-permalink="https://www.instagram.com/reel/CbAzG1oAd-Y/?utm_source=ig_embed[ampersan]utm_campaign=loading"></blockquote>', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 0, 0, '0000-00-00 00:00:00', 0, 1, 'ponte-nova-e-inaugurada-na-cidade', ''),
(11, 1, 0, 0, 0, 1, 'Vídeo da festa da cidade', '', 'MEU PORTAL', '2024-05-11 10:00:00', 'Redação Exemplo', 'KWfafVUj3bw', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 0, 0, '0000-00-00 00:00:00', 0, 1, 'video-da-festa', ''),
(12, 0, 0, 0, 0, 1, 'Materia Teste', '', '', '2024-05-12 10:00:00', 'Redação Exemplo', '', '', '<p>x</p>', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 0, 0, '0000-00-00 00:00:00', 0, 0, 'materia-teste', ''),
(13, 0, 0, 0, 0, 1, 'Notícia antiga desativada', '', '', '2024-05-13 10:00:00', 'Redação Exemplo', '', '', '<p>Texto real.</p>', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 0, 0, '0000-00-00 00:00:00', 0, 0, 'noticia-antiga', ''),
(14, 0, 0, 0, 0, 1, 'Matéria nova com corpo inteiro', '', '', '2024-05-14 10:00:00', 'Editora', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 0, 0, '0000-00-00 00:00:00', 0, 1, 'materia-nova', '<p>Texto do campo body.</p>');
COMMIT;
