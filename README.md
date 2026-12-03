# Relações entre itens no Tainacan

Infográficos para apresentação, com exemplos reais, e um guia para levar o comportamento a outros temas.

| Arquivo | O que mostra |
|---|---|
| [como-o-tema-sugere-itens.pptx](como-o-tema-sugere-itens.pptx) | Como a coluna "Continue explorando", do tema Tainacan Interface, escolhe o que sugerir. Slide 1: as três etapas. Slide 2: a ida e a volta da mesma ligação. Editável, com roteiro de fala nas anotações. |
| [em-outros-temas.md](em-outros-temas.md) | **Guia:** como ter o mesmo comportamento em sites sem o tema Tainacan Interface. Três caminhos, com o código e o exemplo da orquestra. |
| [plugin/](plugin/) | Plugin pronto para instalar (`.zip`) e o código comentado. |
| [visao-geral/](visao-geral/) | Como os itens se ligam na Vitrine Marcozero, na BNB e BPB e no acervo da Orquestra do Teatro Nacional (PDF, PNG e HTML). |

![Como o tema escolhe o que sugerir ao leitor](como-o-tema-sugere-itens.png)

![Uma ligação, vista dos dois lados](ida-e-volta.png)

## Base

- Comportamento conferido no tema Tainacan Interface 2.20.2, arquivo `inc/item-aside.php`.
- Exemplos e números conferidos nos sites em 2 de dezembro de 2026.

## Gerar de novo

Os slides podem ser editados direto no PowerPoint. Para refazer por código: `npm install pptxgenjs` e `node gerador/gerar.js`. O comando substitui o `.pptx`, inclusive edições feitas à mão.
