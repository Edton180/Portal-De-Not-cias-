# Avisos de componentes de terceiros

Portal de Notícias, criado e desenvolvido por Edton Braz (https://www.linkedin.com/in/edton-braz-8b61732a0).

O Portal de Notícias usa os componentes abaixo. Eles **não** são de autoria de Edton Kaik Braz Da Conceição e
continuam sob as licenças de seus autores. Os textos completos das licenças acompanham cada pacote na pasta
`vendor/` (arquivos `LICENSE`, `LICENSE.md` ou `COPYING`).

O CSS e o JavaScript do site e do painel (`public/css`, `public/js`) foram escritos para este sistema, sem
frameworks de terceiros.

## Componentes principais

| Componente | Uso no sistema | Licença | Autor |
|---|---|---|---|
| Laravel Framework 13 | base da aplicação (rotas, banco, filas, e-mail, validação) | MIT | Taylor Otwell e colaboradores |
| Symfony (vários componentes) | HTTP, console, e-mail, arquivos | MIT | Fabien Potencier e colaboradores |
| Dompdf 3 | PDF do relatório de anúncios | LGPL-2.1 | Dompdf e colaboradores |
| php-font-lib / php-svg-lib | fontes e SVG no Dompdf | LGPL-2.1-or-later / LGPL-3.0-or-later | Dompdf e colaboradores |
| Fontes DejaVu | fonte dos PDFs e das imagens de demonstração | Licença Bitstream Vera / domínio público (alterações DejaVu) | Bitstream, Inc. e projeto DejaVu |
| Carbon | datas | MIT | Brian Nesbitt e colaboradores |
| Guzzle | importação por RSS e download de imagens | MIT | Michael Dowling e colaboradores |

### Arquivos do esqueleto do Laravel

Alguns arquivos vêm do modelo de projeto do Laravel (`laravel/laravel`, licença MIT, Copyright (c) Taylor
Otwell) e foram mantidos ou ajustados: `artisan`, `public/index.php`, `public/.htaccess`,
`bootstrap/providers.php`, a estrutura de `bootstrap/app.php` e os arquivos de `config/` (exceto
`config/portal.php`, `config/themes.php` e `config/ads.php`). As partes vindas do modelo continuam sob a
licença MIT; os ajustes feitos para o sistema seguem o [LICENSE](LICENSE).

### Serviços externos (carregados só quando configurados)

Google AdSense, Google Ad Manager (GPT), Google Analytics 4, Google Tag Manager, Google Ads, Meta Pixel,
YouTube, Vimeo, TikTok, Instagram, X, Facebook e Spotify são serviços de terceiros, usados conforme os
termos de cada fornecedor. O portal só carrega os scripts deles quando o responsável pelo portal os
configura ou publica um conteúdo que os incorpora.

## Lista completa das bibliotecas (composer.lock)

| Pacote | Versão | Licença |
|---|---|---|
| brick/math | 1.0.0 | MIT |
| carbonphp/carbon-doctrine-types | 3.2.1 | MIT |
| dflydev/dot-access-data | 3.0.3 | MIT |
| doctrine/inflector | 2.1.0 | MIT |
| doctrine/lexer | 3.0.3 | MIT |
| dompdf/dompdf | 3.1.6 | LGPL-2.1 |
| dompdf/php-font-lib | 1.0.2 | LGPL-2.1-or-later |
| dompdf/php-svg-lib | 1.0.2 | LGPL-3.0-or-later |
| dragonmantank/cron-expression | 3.6.1 | MIT |
| egulias/email-validator | 4.0.4 | MIT |
| fruitcake/php-cors | 1.4.0 | MIT |
| graham-campbell/result-type | 1.2.0 | MIT |
| guzzlehttp/guzzle | 8.3.0 | MIT |
| guzzlehttp/promises | 3.1.0 | MIT |
| guzzlehttp/psr7 | 3.2.0 | MIT |
| guzzlehttp/uri-template | 2.0.1 | MIT |
| laravel/framework | 13.38.0 | MIT |
| laravel/prompts | 0.3.26 | MIT |
| laravel/serializable-closure | 2.1.0 | MIT |
| laravel/tinker | 3.0.2 | MIT |
| league/commonmark | 2.10.4 | BSD-3-Clause |
| league/config | 1.2.0 | BSD-3-Clause |
| league/flysystem | 3.36.0 | MIT |
| league/flysystem-local | 3.35.3 | MIT |
| league/mime-type-detection | 1.17.0 | MIT |
| league/uri | 7.9.0 | MIT |
| league/uri-interfaces | 7.9.0 | MIT |
| masterminds/html5 | 2.11.0 | MIT |
| monolog/monolog | 3.12.1 | MIT |
| nesbot/carbon | 3.15.0 | MIT |
| nette/schema | 1.4.0 | BSD-3-Clause, GPL-2.0-only, GPL-3.0-only |
| nette/utils | 4.1.6 | BSD-3-Clause, GPL-2.0-only, GPL-3.0-only |
| nikic/php-parser | 5.9.0 | BSD-3-Clause |
| nunomaduro/termwind | 2.4.0 | MIT |
| phpoption/phpoption | 1.10.0 | Apache-2.0 |
| psr/clock | 1.0.0 | MIT |
| psr/container | 2.0.2 | MIT |
| psr/event-dispatcher | 1.0.0 | MIT |
| psr/http-client | 1.0.3 | MIT |
| psr/http-factory | 1.1.0 | MIT |
| psr/http-message | 2.0 | MIT |
| psr/log | 3.0.2 | MIT |
| psr/simple-cache | 3.0.0 | MIT |
| psy/psysh | 0.12.24 | MIT |
| ramsey/collection | 2.1.1 | MIT |
| ramsey/uuid | 4.9.4 | MIT |
| sabberworm/php-css-parser | 9.5.0 | MIT |
| symfony/clock | 7.4.21 | MIT |
| symfony/console | 7.4.21 | MIT |
| symfony/css-selector | 7.4.18 | MIT |
| symfony/deprecation-contracts | 3.7.1 | MIT |
| symfony/error-handler | 7.4.20 | MIT |
| symfony/event-dispatcher | 7.4.17 | MIT |
| symfony/event-dispatcher-contracts | 3.7.1 | MIT |
| symfony/finder | 7.4.20 | MIT |
| symfony/http-foundation | 7.4.21 | MIT |
| symfony/http-kernel | 7.4.21 | MIT |
| symfony/mailer | 7.4.19 | MIT |
| symfony/mime | 7.4.19 | MIT |
| symfony/polyfill-ctype | 1.37.0 | MIT |
| symfony/polyfill-intl-grapheme | 1.43.0 | MIT |
| symfony/polyfill-intl-idn | 1.43.0 | MIT |
| symfony/polyfill-intl-normalizer | 1.43.0 | MIT |
| symfony/polyfill-mbstring | 1.43.0 | MIT |
| symfony/polyfill-php80 | 1.43.0 | MIT |
| symfony/polyfill-php82 | 1.43.0 | MIT |
| symfony/polyfill-php83 | 1.43.0 | MIT |
| symfony/polyfill-php84 | 1.43.0 | MIT |
| symfony/polyfill-php85 | 1.43.0 | MIT |
| symfony/polyfill-php86 | 1.43.0 | MIT |
| symfony/polyfill-time | 1.42.0 | MIT |
| symfony/polyfill-uuid | 1.43.0 | MIT |
| symfony/process | 7.4.21 | MIT |
| symfony/routing | 7.4.21 | MIT |
| symfony/service-contracts | 3.7.3 | MIT |
| symfony/string | 7.4.21 | MIT |
| symfony/translation | 7.4.17 | MIT |
| symfony/translation-contracts | 3.7.1 | MIT |
| symfony/uid | 7.4.21 | MIT |
| symfony/var-dumper | 7.4.21 | MIT |
| tijsverkoyen/css-to-inline-styles | 2.4.0 | BSD-3-Clause |
| vlucas/phpdotenv | 5.7.0 | BSD-3-Clause |
| voku/portable-ascii | 2.1.1 | MIT |
