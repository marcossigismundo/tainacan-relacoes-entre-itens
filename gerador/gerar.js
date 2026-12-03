// Gera ../como-o-tema-sugere-itens.pptx. Uso: node gerar.js
// Requer pptxgenjs. Se APPLY_THEME apontar para o apply_theme.js da skill de pptx, as cores
// também são gravadas no tema do arquivo (sem isso, o PowerPoint usa a paleta padrão do Office).
const path = require('path');
const pptxgen = require('pptxgenjs');

const THEME = {
  name: 'Relações Tainacan', headFontFace: 'Calibri', bodyFontFace: 'Calibri',
  colors: {
    dk1: '141A2A', lt1: 'FFFFFF', dk2: '4A5468', lt2: 'F0F3FA', accent1: '1F4FD8', accent2: 'C01863',
    accent3: '141A2A', accent4: '7C8AA5', accent5: '86A8FF', accent6: 'FF8ABB', hlink: '1F4FD8', folHlink: '4A5468',
  },
};
const pres = new pptxgen();
const C = pres.SchemeColor;
pres.layout = 'LAYOUT_WIDE';
pres.title = 'Como o tema escolhe o que sugerir ao leitor';
pres.theme = { headFontFace: THEME.headFontFace, bodyFontFace: THEME.bodyFontFace };
const ph = (name, type, x, y, w, h, o) => ({
  placeholder: { options: { name, type, x, y, w, h, margin: 0, align: 'left', valign: 'top', ...o }, text: '' },
});
pres.defineSlideMaster({
  title: 'Infografico',
  background: { color: C.background1 },
  objects: [
    ph('title', 'title', 0.6, 0.42, 12.13, 0.65, { fontSize: 36, bold: true, color: C.text1, valign: 'middle' }),
    ph('intro', 'body', 0.6, 1.14, 12.13, 0.36, { fontSize: 17, color: C.text2 }),
  ],
});

pres.addSection({ title: 'Infográfico' });
let s = pres.addSlide({ masterName: 'Infografico', sectionTitle: 'Infográfico' });
s.addText('Como o tema escolhe o que sugerir ao leitor', { placeholder: 'title' });
s.addText('Na página de um item, a coluna “Continue explorando” reúne sugestões em três etapas, nesta ordem.', { placeholder: 'intro' });

const X = [0.6, 4.79, 8.98];
const W = 3.75;
const text = (t, x, y, w, h, o, n) => s.addText(t, { x, y, w, h, margin: 0, isTextBox: true, align: 'left', valign: 'top', objectName: n, ...o });
const box = (title, note, x, y, w, h, open, n) => s.addText(
  [{ text: title, options: { bold: true, fontSize: 13, breakLine: true } }, { text: note, options: { fontSize: 11 } }],
  {
    shape: pres.ShapeType.roundRect, rectRadius: 0.05, x, y, w, h, margin: 3, align: 'center', valign: 'middle',
    color: open ? C.background1 : C.text1, fill: { color: open ? C.text1 : C.background1 }, line: { color: C.text1, width: 1.25 }, objectName: n,
  });
const line = (x1, y1, x2, y2, o, n) => s.addShape(pres.ShapeType.line, {
  x: Math.min(x1, x2), y: Math.min(y1, y2), w: Math.abs(x2 - x1), h: Math.abs(y2 - y1),
  flipH: x2 < x1, flipV: y2 < y1, line: { width: 2, ...o }, objectName: n,
});
const direct = (a, b, c, d, n) => line(a, b, c, d, { color: C.accent1, endArrowType: 'triangle' }, n);
const shared = (a, b, c, d, n) => line(a, b, c, d, { color: C.accent2, dashType: 'dash' }, n);

const steps = [
  ['Quem cita este item', 'Itens que registram uma ligação com o que está aberto. A equipe cadastra a ligação só no livro; a página do autor mostra o livro automaticamente.', C.accent1],
  ['Quem este item cita', 'As ligações cadastradas na própria ficha. Cada campo forma um grupo com o seu nome, como “Autor” e “Também de”.', C.accent1],
  ['Quem usa o mesmo termo', 'Itens da mesma coleção com o mesmo assunto, editora ou lugar. Os termos menos usados vêm primeiro, porque são os mais específicos.', C.accent2],
];
steps.forEach(([h, t, c], i) => {
  s.addText(String(i + 1), {
    shape: pres.ShapeType.ellipse, x: X[i], y: 1.88, w: 0.42, h: 0.42, margin: 0, align: 'center', valign: 'middle',
    fontSize: 16, bold: true, color: C.background1, fill: { color: c }, objectName: `Etapa ${i + 1}`,
  });
  text(h, X[i] + 0.54, 1.88, W - 0.54, 0.42, { fontSize: 20, bold: true, color: C.text1, valign: 'middle' }, `Título da etapa ${i + 1}`);
  text(t, X[i], 4.55, W, 1.05, { fontSize: 15, color: C.text1 }, `Explicação da etapa ${i + 1}`);
});

const BW = 1.55;
const R = W - BW;
// 1: o livro aponta para o autor aberto
box('Tapia, Jesús Alonso', 'item aberto', X[0], 3.0, BW, 0.8, true, 'Autor aberto');
box('A motivação em sala de aula', 'sugerido', X[0] + R, 3.0, BW, 0.8, false, 'Livro sugerido');
direct(X[0] + R - 0.04, 3.4, X[0] + BW + 0.04, 3.4, 'Livro cita autor');
// 2: o livro aberto aponta para três pessoas
box('A motivação em sala de aula', 'item aberto', X[1], 3.0, BW, 0.8, true, 'Livro aberto');
['Tapia, Jesús Alonso', 'Fita, Enrique Caturla', 'Garcia, Sandra'].forEach((n, k) => {
  const y = 2.55 + k * 0.6;
  box(n, 'sugerido', X[1] + R - 0.1, y, BW + 0.1, 0.5, false, `Sugerido: ${n}`);
  direct(X[1] + BW + 0.04, 3.4 + (k - 1) * 0.12, X[1] + R - 0.14, y + 0.25, `Livro cita ${n}`);
});
// 3: termo em comum
shared(X[2] + 0.78, 3.35, X[2] + 1.35, 3.85, 'Livro usa o termo');
shared(X[2] + W - 0.78, 3.35, X[2] + W - 1.35, 3.85, 'Outro livro usa o termo');
box('A motivação em sala de aula', 'item aberto', X[2], 2.55, BW, 0.8, true, 'Livro aberto (termo)');
box('Professora sim, tia não', 'sugerido', X[2] + R, 2.55, BW, 0.8, false, 'Livro sugerido (termo)');
s.addText('Interação professor aluno', {
  shape: pres.ShapeType.roundRect, rectRadius: 0.2, x: X[2] + 0.6, y: 3.85, w: W - 1.2, h: 0.4, margin: 0, align: 'center', valign: 'middle',
  fontSize: 13, color: C.text1, fill: { color: C.background1 }, line: { color: C.accent2, width: 1.5 }, objectName: 'Termo em comum',
});

// Faixa do rodapé: quatro regras e a fonte
const rules = (list) => {
  s.addShape(pres.ShapeType.rect, { x: 0, y: 5.8, w: 13.333, h: 1.7, fill: { color: C.background2 }, objectName: 'Fundo das regras' });
  list.forEach(([h, t], i) => {
    const w = 2.75;
    text([
      { text: h, options: { bold: true, fontSize: 16, color: C.text1, breakLine: true } },
      { text: t, options: { fontSize: 14, color: C.text2 } },
    ], 0.6 + i * (w + 0.377), 6.0, w, 0.8, {}, `Regra: ${h}`);
  });
  text('Exemplos reais do catálogo da Biblioteca Pública de Brasília, em dezembro de 2026. Tema Tainacan Interface 2.20.2.', 0.6, 7.02, 12.13, 0.22, { fontSize: 11, color: C.text2 }, 'Fonte');
};
rules([
  ['Sem repetição', 'Um item já sugerido não volta em outro grupo.'],
  ['Só o que é público', 'Rascunhos e coleções privadas ficam de fora.'],
  ['Sem página vazia', 'Se não houver ligação, mostra outros itens da coleção.'],
  ['Ajustável', 'A equipe define a ordem, os grupos e a quantidade.'],
]);

s.addNotes(`Abertura: quando o leitor abre um item, o tema monta ao lado uma coluna de sugestões. A escolha segue três etapas.

1. Quem cita este item. O livro foi cadastrado com o autor Tapia. Na página do Tapia, o livro aparece sem que ninguém precise cadastrar a volta.

2. Quem este item cita. É a mesma ligação vista do outro lado: na página do livro aparecem o autor e os demais responsáveis.

3. Termo em comum. Aqui ninguém ligou um livro ao outro. Os dois receberam o mesmo assunto. O tema começa pelo termo menos usado: "Interação professor aluno" tem 11 itens e vem antes da editora Loyola, com 44. Termos com mais de 2.000 itens ficam de fora.

Se perguntarem: o padrão é até 6 itens por grupo e até 2 termos. A ordem mostrada é a padrão; a equipe pode pôr os termos antes das ligações.

Fecho: a qualidade das sugestões depende da catalogação. Ligação cadastrada e termo específico geram sugestão boa.`);

// ---------------------------------------------------------------- slide 2: ida e volta
s = pres.addSlide({ masterName: 'Infografico', sectionTitle: 'Infográfico' });
s.addText('Uma ligação, vista dos dois lados', { placeholder: 'title' });
s.addText('A equipe preenche o campo Autor no livro. Cada página mostra o outro lado dessa mesma ligação.', { placeholder: 'intro' });

const PW = 5.2;
const page = (x, head, item, field, fieldOn, group, other, why) => {
  text(head, x, 1.8, PW, 0.36, { fontSize: 20, bold: true, color: C.text1, valign: 'middle' }, head);
  s.addShape(pres.ShapeType.roundRect, { x, y: 2.28, w: PW, h: 2.3, rectRadius: 0.06, fill: { color: C.background1 }, line: { color: C.accent4, width: 1 }, objectName: `Moldura: ${head}` });
  box(item, 'item aberto', x + 0.2, 2.5, 2.2, 0.8, true, `Aberto: ${item}`);
  text(field, x + 0.2, 3.5, 2.2, 0.85, { fontSize: 14, color: fieldOn ? C.accent1 : C.text2 }, `Ficha: ${head}`);
  line(x + 2.62, 2.5, x + 2.62, 4.36, { color: C.accent4, width: 0.75 }, `Divisa: ${head}`);
  text('Continue explorando', x + 2.84, 2.48, 2.2, 0.28, { fontSize: 14, bold: true, color: C.text1 }, `Coluna: ${head}`);
  text(group, x + 2.84, 2.84, 2.2, 0.56, { fontSize: 14, color: C.text2, valign: 'bottom' }, `Grupo: ${group}`);
  box(other, 'sugerido', x + 2.84, 3.52, 2.16, 0.8, false, `Sugerido: ${other}`);
  text(why, x, 4.74, PW, 0.84, { fontSize: 15, color: C.text1 }, `Explicação: ${head}`);
};
const X2 = 12.73 - PW;
page(0.6, 'O leitor está no livro', 'A motivação em sala de aula',
  [{ text: 'Autor: Tapia, Jesús Alonso', options: { bold: true, breakLine: true } }, { text: 'campo preenchido pela equipe' }], true,
  'Autor', 'Tapia, Jesús Alonso',
  'Ida: o tema lê o campo Autor do próprio livro e mostra a pessoa.');
page(X2, 'O leitor está no autor', 'Tapia, Jesús Alonso', 'Nenhum campo desta ficha menciona o livro', false,
  'Citam este item em “Autor”', 'A motivação em sala de aula',
  'Volta: o tema procura os itens que têm esta pessoa no campo Autor e mostra o livro.');
// Navegação do leitor entre as duas páginas
const nav = (a, b, y, t) => {
  line(a, y, b, y, { color: C.text1, endArrowType: 'triangle' }, `Navegação: ${t}`);
  text(t, 0.6 + PW + 0.1, y - 0.32, 1.53, 0.26, { fontSize: 13, color: C.text1, align: 'center' }, `Rótulo: ${t}`);
};
nav(0.6 + PW + 0.15, X2 - 0.15, 3.15, 'abre o autor');
nav(X2 - 0.15, 0.6 + PW + 0.15, 3.95, 'volta ao livro');

rules([
  ['Cadastra-se uma vez', 'Um novo livro do autor entra na página dele sem editar a ficha.'],
  ['Corrige-se em um lugar', 'Trocar o autor no livro atualiza as duas páginas.'],
  ['A volta pode crescer', 'Mostra até 6 itens; “Ver todos” abre a lista completa.'],
  ['Depende do campo', 'Ele precisa estar configurado para exibir itens relacionados.'],
]);

s.addNotes(`Ideia central: a ligação é uma só e fica gravada no livro. O que muda é a página em que o leitor está. O tema mostra sempre o outro lado.

No livro: o grupo se chama "Autor", porque a pessoa sugerida é o autor deste livro.

No autor: o grupo se chama "Citam este item em 'Autor'", porque os itens sugeridos têm esta pessoa no campo Autor. Ninguém escreveu nada sobre o livro na ficha do Tapia.

Na prática: um livro cita poucas pessoas, mas um autor pode ser citado por dezenas de livros. Por isso a lista da volta pode ser longa.

Se perguntarem o que acontece quando os dois itens se citam: cada um aparece uma vez só na página do outro, no grupo "Citam este item", porque a coluna não repete sugestões.

Se perguntarem sobre a configuração: sem a opção de exibir itens relacionados no campo, só a ida aparece. Na BNB e na BPB, todos os campos de autoria estão com ela ligada.`);

(async () => {
  const out = path.join(__dirname, '..', 'como-o-tema-sugere-itens.pptx');
  await pres.writeFile({ fileName: out });
  if (process.env.APPLY_THEME) {
    await require(process.env.APPLY_THEME).applyTheme(out, THEME);
  }
})();
