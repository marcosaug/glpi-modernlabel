# Etiqueta Moderna (`modernlabel`) — GLPI

Plugin para **GLPI 10.0+ / 11 / 12** para geração e impressão térmica/adesiva de etiquetas patrimoniais e de identificação de chamados, com **QR Code e Código de Barras (Code 128) gerados 100% offline** pelo motor TCPDF nativo do GLPI.

## Funcionalidades Principais

* **Aba Dedicada (`Etiqueta Moderna`):** Disponível em **Chamados (`Ticket`)**, **Computadores**, **Monitores**, **Dispositivos de Rede**, **Impressoras**, **Periféricos** e **Telefones**.
* **Impressão em Lote (Ações Massivas):** Selecione múltiplos chamados ou equipamentos na listagem do GLPI e use **Ações > Imprimir Etiquetas (Modern Label)** para gerar todas as etiquetas juntas.
* **QR Code & Código de Barras Offline:**
  * **QR Code:** Aponta diretamente para o link web do chamado ou ativo no GLPI.
  * **Código de Barras (Code 128):** Ideal para leitores laser USB (patrimônio ou número do chamado).
* **Controles Rápidos na Pré-visualização:**
  * Seletor instantâneo de tamanho (`Padrão Configurado`, `80x50mm`, `60x40mm`, `50x30mm`).
  * Alternância rápida entre **QR Code**, **Código de Barras** ou **Sem código**.
  * Multiplicador de **cópias por item** antes de imprimir.
* **Impressão Térmica Sem Margens:** Regra CSS `@page` dinâmica com margem zero (`margin: 0`) para impressoras térmicas (Zebra, Argox, Elgin, Brother).
* **Tela de Configuração:** Ajuste dimensões padrão em milímetros, texto do cabeçalho, logotipo institucional e campos visíveis em *Configurar > Plug-ins > Modern Label*.

## Requisitos

* GLPI `>= 10.0.0` (compatível com GLPI 11 e 12)
* PHP `>= 8.0`

## Instalação

1. Copie a pasta `modernlabel` para o diretório `plugins/` do GLPI.
2. Ajuste as permissões (`chown -R www-data:www-data /var/www/glpi/plugins/modernlabel`).
3. Acesse **Configurar > Plug-ins**, instale e ative o **Modern Label**.
4. Configure o tamanho da etiqueta e a logo em **Configurar > Plug-ins > Modern Label**.
