-- Backup de exemplo do WordPress (dados inventados, só para teste), prefixo wpx_
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";

CREATE TABLE `wpx_posts` (
  `ID` bigint(20) UNSIGNED NOT NULL,
  `post_author` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `post_date` datetime NOT NULL,
  `post_content` longtext NOT NULL,
  `post_title` text NOT NULL,
  `post_excerpt` text NOT NULL,
  `post_status` varchar(20) NOT NULL,
  `post_name` varchar(200) NOT NULL,
  `post_modified` datetime NOT NULL,
  `guid` varchar(255) NOT NULL,
  `post_type` varchar(20) NOT NULL
) ENGINE=InnoDB;

INSERT INTO `wpx_posts` (`ID`, `post_author`, `post_date`, `post_content`, `post_title`, `post_excerpt`, `post_status`, `post_name`, `post_modified`, `guid`, `post_type`) VALUES
(1, 1, '2023-03-01 08:00:00', 'Primeiro parágrafo.\n\nSegundo parágrafo com \'aspas\'.', 'Feira de ciências reúne escolas', '', 'publish', 'feira-de-ciencias', '2023-03-02 09:00:00', 'https://antigo.exemplo/?p=1', 'post'),
(2, 1, '2023-03-05 10:00:00', '<p>Rascunho.</p>', 'Rascunho que não saiu', '', 'draft', 'rascunho', '2023-03-05 10:00:00', 'https://antigo.exemplo/?p=2', 'post'),
(3, 1, '2023-03-01 08:00:00', '', 'foto-capa', '', 'inherit', 'foto-capa', '2023-03-01 08:00:00', 'https://antigo.exemplo/wp-content/uploads/2023/03/capa.jpg', 'attachment'),
(4, 1, '2023-03-06 10:00:00', '<p>Página.</p>', 'Quem somos', '', 'publish', 'quem-somos', '2023-03-06 10:00:00', 'https://antigo.exemplo/quem-somos', 'page');

CREATE TABLE `wpx_postmeta` (`meta_id` bigint(20) UNSIGNED NOT NULL, `post_id` bigint(20) UNSIGNED NOT NULL, `meta_key` varchar(255) DEFAULT NULL, `meta_value` longtext DEFAULT NULL) ENGINE=InnoDB;
INSERT INTO `wpx_postmeta` (`meta_id`, `post_id`, `meta_key`, `meta_value`) VALUES
(1, 1, '_thumbnail_id', '3'),
(2, 3, '_wp_attached_file', '2023/03/capa.jpg');

CREATE TABLE `wpx_terms` (`term_id` bigint(20) UNSIGNED NOT NULL, `name` varchar(200) NOT NULL, `slug` varchar(200) NOT NULL) ENGINE=InnoDB;
INSERT INTO `wpx_terms` (`term_id`, `name`, `slug`) VALUES
(1, 'Educação', 'educacao'),
(2, 'escolas', 'escolas');

CREATE TABLE `wpx_term_taxonomy` (`term_taxonomy_id` bigint(20) UNSIGNED NOT NULL, `term_id` bigint(20) UNSIGNED NOT NULL, `taxonomy` varchar(32) NOT NULL) ENGINE=InnoDB;
INSERT INTO `wpx_term_taxonomy` (`term_taxonomy_id`, `term_id`, `taxonomy`) VALUES
(1, 1, 'category'),
(2, 2, 'post_tag');

CREATE TABLE `wpx_term_relationships` (`object_id` bigint(20) UNSIGNED NOT NULL, `term_taxonomy_id` bigint(20) UNSIGNED NOT NULL) ENGINE=InnoDB;
INSERT INTO `wpx_term_relationships` (`object_id`, `term_taxonomy_id`) VALUES
(1, 1),
(1, 2);

CREATE TABLE `wpx_users` (`ID` bigint(20) UNSIGNED NOT NULL, `user_login` varchar(60) NOT NULL, `display_name` varchar(250) NOT NULL) ENGINE=InnoDB;
INSERT INTO `wpx_users` (`ID`, `user_login`, `display_name`) VALUES
(1, 'joana', 'Joana Repórter');
COMMIT;
