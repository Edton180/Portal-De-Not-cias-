# Google AdSense: configurar uma conta nova (o que funcionou)

Roteiro técnico para ligar o AdSense em um portal. Os endereços e IDs abaixo são exemplos: troque `seusite.com.br` e `pub-0000000000000000` pelos seus.

> **Pagamentos não faz parte deste roteiro.** Nada aqui toca em pagamentos, informações do cliente, beneficiário, identidade ou forma de pagamento. Essas etapas do AdSense (por exemplo "Conte sobre você") ficam com o responsável pela conta.

## Passo a passo

1. **Pegar o código no AdSense.** Em "Conecte seu site ao Google AdSense", método "Código do AdSense": copie o script `adsbygoogle.js` com `client=ca-pub-0000000000000000`.
2. **Colar no painel.** Configurações › Anúncios:
   - cole o código na caixa **"Colar o código do Google"** (o sistema lê o `ca-pub-...`, salva o ID e liga o código no topo);
   - confira que o campo **"ID de editor do AdSense"** mostra o ID novo;
   - mantenha ligados "Mostrar anúncios no site", "Anúncios automáticos do Google" e "Colocar o código do Google no topo de todas as páginas";
   - deixe **"Conteúdo do ads.txt" vazio**: o sistema gera a linha sozinho;
   - salve.
3. **Ligar nas matérias.** Clique em **"Ligar anúncios do Google em todas as matérias"**.
4. **Conferir o ads.txt.** Abra `https://seusite.com.br/ads.txt`. Deve mostrar exatamente:
   `google.com, pub-0000000000000000, DIRECT, f08c47fec0942fa0`
5. **Verificar o site no AdSense.** Marque "Adicionei o código" e clique em "Verificar". Resultado esperado: "Sua propriedade foi verificada".
6. **Ligar os anúncios automáticos no próprio AdSense.** Em Anúncios › seu site › Editar: ligue "Anúncios automáticos", clique em "Aplicar ao site" e salve. **Ligar no painel do portal não liga os automáticos do lado do Google**: são dois passos separados e os dois são necessários.
7. **Pedir a revisão.** Em Sites › seu site › "Pedir revisão". Leva de alguns dias a 2-4 semanas; o Google avisa por e-mail. Os anúncios só aparecem depois da aprovação.

## Observações

- **"Status do ads.txt: Não encontrado" logo depois de configurar.** Se o endereço `/ads.txt` já mostra a linha certa, é o tempo de o Google reler o arquivo (costuma levar de horas a alguns dias em contas novas). Se passar de dois dias, confira: (a) o endereço responde direto (sem redirecionamento e sem tela de login ou de bloqueio de robôs); (b) a linha tem o ID novo; (c) não há um arquivo `ads.txt` solto na pasta pública da hospedagem tomando o lugar do gerado pelo sistema (o painel avisa em "Conferência do AdSense"); (d) o `robots.txt` não bloqueia `/ads.txt`. A partir da 1.9.24 o `ads.txt` responde direto mesmo quando o site redireciona para a versão com ou sem `www`.
- **Troca de conta AdSense.** Cole o código novo, confira o campo de ID, salve e abra `/ads.txt` para ver o ID novo. O sistema guarda só o ID (não o código colado); ao colar um código, o ID dele vence o do campo.
- **Anúncios automáticos nos dois lados.** Painel do portal: código no topo e uso dos automáticos. AdSense: chave "Anúncios automáticos" do site. Sem a do AdSense, o código fica no site mas o Google não coloca anúncios.
- Mais detalhes: capítulo "Licença e verificação do Google AdSense" do Manual do painel e [anuncios.md](anuncios.md).
