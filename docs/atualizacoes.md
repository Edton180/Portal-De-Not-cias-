# Atualizações do sistema

> Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição — todos os direitos reservados.

Menu do painel: **Administração › Atualizações** (só Super admin). Quando sai uma versão nova, o menu
mostra um aviso e o super admin recebe um e-mail.

![Atualizações](screenshots/painel/50-atualizacoes.png)

## Como a atualização funciona

1. **Conferir** — o painel consulta a última versão publicada no GitHub (Releases) e mostra as novidades.
2. **Baixar e conferir o que muda** — o pacote é baixado, conferido (impressão digital SHA-256) e aberto
   numa pasta temporária. O sistema compara arquivo por arquivo e mostra **quantos arquivos mudam, quantos
   são novos, quantos saem e quantas mudanças o banco vai receber**. Nada é alterado neste passo.
3. **Instalar** (com a sua senha):
   - backup do banco de dados e cópia dos arquivos que vão ser trocados;
   - site em manutenção por alguns segundos (os leitores veem "Voltamos em instantes");
   - grava **só os arquivos que mudaram** (cada um é gravado ao lado e trocado de uma vez);
   - roda só as migrações novas do banco (elas só acrescentam, nada é apagado);
   - limpa os caches e volta o site ao ar.
4. **Se algo falhar** em qualquer passo, o sistema devolve os arquivos e o banco como estavam e volta o
   site ao ar sozinho. A tentativa fica no histórico com o motivo.
5. **Desfazer** — as 3 últimas atualizações podem ser desfeitas pelo painel: os arquivos, a estrutura do
   banco e os dados voltam a como estavam antes dela.

![Atualização concluída](screenshots/painel/51-atualizacao-concluida.png)

### O que nunca é tocado

- O arquivo `.env` (domínio, banco, chave do sistema, e-mail);
- `public/uploads` (fotos e vídeos), `storage` (backups, registros, sessões) e o banco SQLite;
- arquivos de configuração do servidor alterados pela hospedagem (`.htaccess`, `.user.ini`, `php.ini`,
  `robots.txt`): se foram mudados no seu servidor, ficam como estão e o painel avisa;
- arquivos que você criou (temas próprios, por exemplo): só saem arquivos que vieram na versão anterior e
  não foram mexidos.

## Configuração

Em **De onde vêm as atualizações**:

- **Repositório**: vazio = o oficial (`Edton180/Portal-De-Not-cias-`).
- **Token de acesso**: o repositório é privado, então cada portal licenciado precisa de um token
  **somente leitura**, fornecido junto com a licença. Fica guardado criptografado. Também pode ir no `.env`
  (`UPDATE_TOKEN=`).
- **Conferir todo dia**: verifica às 7h40 e manda e-mail aos endereços de aviso quando sai versão nova.

Sem acesso ao GitHub (servidor sem internet ou bloqueado)? Use **Atualizar com um pacote**: envie o
`portal-de-noticias.zip` da versão nova; ele passa pela mesma conferência.

## Pela linha de comando

```bash
php artisan portal:atualizar --verificar                 # só confere
php artisan portal:atualizar                             # baixa, mostra o que muda e pergunta
php artisan portal:atualizar --sim                       # sem perguntas
php artisan portal:atualizar --arquivo=portal-de-noticias.zip
sudo bash instalar.sh --atualizar                        # VPS: atualiza e acerta as permissões
```

## Requisitos por tipo de instalação

| Instalação | Pelo painel | Observação |
|---|---|---|
| **Hospedagem cPanel** | Sim | O PHP roda com o usuário da conta e pode gravar os arquivos. |
| **VPS (instalar.sh)** | Pela linha de comando | Os arquivos do sistema pertencem ao root (mais seguro); use `sudo bash instalar.sh --atualizar` ou `sudo php artisan portal:atualizar`. O painel mostra o aviso. |
| **Computador (localhost)** | Sim | — |

Precisa de: extensão `zip` do PHP, uns 300 MB livres e permissão de escrita nas pastas do sistema.

## Para o desenvolvedor: publicar uma versão nova

1. Ajuste `'version'` em `config/portal.php` e escreva as novidades em `CHANGELOG.md` (seção `## X.Y.Z`).
2. Faça o commit.
3. Rode `bash docs/ferramentas/publicar-versao.sh X.Y.Z` — gera o pacote com as bibliotecas e o manifesto
   de arquivos, cria a tag e a release no GitHub com as novidades. (O GitHub Actions faz o mesmo ao receber
   a tag, quando está ativo.)

Os portais instalados veem a versão nova no painel na próxima conferência.
