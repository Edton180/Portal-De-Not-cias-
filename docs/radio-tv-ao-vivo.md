# Rádio, TV ao vivo, clima, podcast e botões

Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.

[← README](../README.md) · [Manual](manual/README.md)

Tudo aqui é **opcional** e **só aparece no site se for preenchido**. Rádio sem música ou stream, TV sem
link, clima sem endereço, rede social sem link: nada disso aparece em menu, topo, rodapé ou página inicial.
Para esconder de novo, desligue a chave ou apague o link.

## Rádio: duas formas de funcionar

Em **Configurações › Rádio, TV e extras**, escolha o **modo da rádio**:

| Modo | Para quem | O que você precisa |
|---|---|---|
| **Stream (link de outra rádio)** | Já tem rádio num servidor (Icecast, Shoutcast, AzuraCast, Radionomy etc.) | O link https do áudio |
| **Rádio própria (AutoDJ)** | Quer tocar as próprias músicas, sem contratar servidor de streaming | Enviar as músicas no painel |

### Rádio própria (AutoDJ)

No painel, o item **Rádio** (barra lateral) permite:

1. **Enviar músicas** (vários arquivos de uma vez): MP3, M4A, AAC, OGG ou WAV, até 60 MB cada. O sistema
   confere o tipo real do arquivo e descobre a duração sozinho.
2. **Organizar listas de reprodução** (ex.: "Manhã", "Sertanejo", "Madrugada"), definir a ordem (ou ordem aleatória que muda todo dia, igual para todos) e escolher a lista padrão.
3. **Ligar uma lista a um programa da grade**: quando o programa entra no ar, a lista dele passa a tocar.
4. Ativar/desativar músicas, editar título e artista, remover.

**Como toca:** as músicas rodam em sequência, 24 horas por dia. O relógio do servidor decide qual faixa (e
em que segundo) está "no ar", então **todo ouvinte escuta a mesma música no mesmo ponto**, como numa rádio
de verdade. O navegador carrega o arquivo direto do seu site: não precisa de servidor de streaming.

**Limites honestos:**

- É uma rádio **sincronizada pelo relógio**, não uma transmissão ao vivo de verdade: não há locutor ao vivo
  nem mistura de faixas. Para locução ao vivo, use o modo Stream.
- O navegador exige um **toque** no play para começar o som (regra do Chrome, Safari e outros).
- **Direitos autorais**: tocar músicas de terceiros em rádio na internet exige licença (no Brasil, o ECAD e
  as associações). Use músicas próprias, livres ou licenciadas; a responsabilidade é do dono do portal.
- **Tamanho de envio**: o PHP limita o upload (`upload_max_filesize` e `post_max_size`). Na Hostinger,
  aumente em **hPanel › Avançado › Configuração do PHP** para pelo menos 64 MB.
- Os arquivos ficam em `public/uploads/radio/` e **são preservados em toda atualização**.

### Rádio por stream

- **Link do stream**: digite o endereço https do áudio. Navegadores bloqueiam áudio http em site seguro.
- **Tocando agora** (opcional): cole o link de status do servidor (Icecast `status-json.xsl`, Shoutcast 2
  `stats?json=1` ou AzuraCast `/api/nowplaying/nome`). O player mostra artista, música e capa e atualiza
  sozinho. Sem esse link, mostra o programa no ar.

### Programa ao vivo

Em **Configurações › Rádio, TV e extras › Programa ao vivo** (ou pelo botão **Entrar no ar ao vivo** em
**Rádio e músicas**), você coloca um programa no ar por cima da programação normal. Enquanto estiver
ligado, o nome do programa, o apresentador e a logo aparecem no player, e o site mostra "AO VIVO".

| Fonte | Como funciona |
|---|---|
| **YouTube ao vivo** | Cole o link da live, do vídeo ou do canal (`/channel/UC.../live`). O player toca **só o áudio** (o vídeo fica escondido). O volume é o do aparelho. |
| **Link de áudio ao vivo** | Endereço https de um áudio ao vivo (Icecast, Shoutcast, Zeno etc.). Substitui o stream normal enquanto estiver no ar. |
| **Gravação do próprio sistema** | Escolha uma lista de áudios enviados em **Rádio e músicas** (por exemplo, o programa gravado). Toca sincronizado pelo relógio, como no AutoDJ. |

**Limites honestos:** o sistema não captura microfone nem câmera do navegador para transmitir (isso exige
servidor de streaming; hospedagem compartilhada não suporta). Para locução de verdade ao vivo, transmita pelo
YouTube ou por um serviço de streaming de áudio e cole o link aqui. Links HLS (`.m3u8`) não tocam em todos os
navegadores; prefira YouTube ou Icecast/Shoutcast. Respeite os direitos autorais do que for transmitido.

### Estilo do player e grade (valem nos dois modos)

- **8 estilos**: Moderno, Vinil (disco girando), Neon, Claro, Faixa, Retrô, Vidro e Gradiente, com **cor de destaque** e frase da rádio.
- **Grade de programação** montada no painel (programa, locutor, começa, termina, dias, descrição). O site
  mostra "no ar agora", "a seguir" e a grade da semana em abas. A caixa de texto avançada
  (`Seg-Sex 06:00-09:00 Nome`) continua funcionando.
- **Onde mostrar**: barra do topo, botão flutuante, cabeçalho, rodapé, barra lateral, seção "Rádio" da
  página inicial, `[radio]` sozinho numa linha de matéria ou página, página `/radio` e janela própria.
- **Peça sua música**: botão que abre o WhatsApp do portal com o texto que você definir.
- **No celular**: controles do aparelho (tela bloqueada) com nome e capa, timer para desligar e compartilhar.
- **Janela do player**: mantém a rádio tocando enquanto a pessoa navega.

![Rádio no site](screenshots/site/radio-moderno.png)

## TV ao vivo

Cole o link do YouTube (vídeo ou live), um link `.m3u8` ou o código de incorporação (iframe) de outro
serviço. Só endereços https são aceitos. Aparece em `/tv-ao-vivo`, nos lugares marcados e com `[tv]`.

## Clima, podcast e botões

- **Clima**: informe a cidade; o tempo aparece no topo e na página inicial (dados gratuitos, sem chave).
- **Podcast**: link do feed ou do Spotify/YouTube; aparece em bloco próprio.
- **Botão flutuante** de WhatsApp, rádio e TV, no lado esquerdo ou direito.
- **Blocos da página inicial**: Rádio, TV, Clima, Redes, "Você que manda" (WhatsApp), Podcast e Avisos.
