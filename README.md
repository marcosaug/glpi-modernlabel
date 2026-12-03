# Etiqueta Moderna (`modernlabel`) — GLPI

Plugin para **GLPI 10.0+ / 11 / 12** para geração de etiquetas patrimoniais e de chamados com **QR Code e Código de Barras (Code 128) 100% offline** via TCPDF.

## Destaques da v1.4.0
* Aba dedicada (`Etiqueta Moderna`) em Chamados e Ativos (Computadores, Monitores, Impressoras, etc.).
* Exibição do equipamento vinculado na etiqueta do chamado.
* Impressão em lote via Ações Massivas do GLPI.
* QR Code e Código de Barras otimizados com escala automática e seletor de tamanhos (`80x50mm`, `60x40mm`, `50x30mm`, etc.).
* Impressão térmica sem margens com suporte a `@page` dinâmico.

## Instalação e Requisitos
* **Requisitos:** GLPI `>= 10.0.0` e PHP `>= 8.0`.
* **Passos:** Copie o plugin para `plugins/modernlabel`, ajuste as permissões para o usuário web (`www-data`), instale/ative em **Configurar > Plug-ins** e aplique as configurações.
