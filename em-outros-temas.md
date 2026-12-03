# Relações entre itens em sites sem o tema Tainacan Interface

A coluna "Continue explorando" é do tema Tainacan Interface. As relações que ela mostra são do plugin Tainacan e existem em qualquer site que o use. Para ter o mesmo comportamento em outro tema, falta só a parte que busca e exibe.

Há três caminhos:

| Caminho | O que mostra | Exige | Quando usar |
|---|---|---|---|
| **1. Bloco do Tainacan** | Só quem aponta para o item (a volta) | Nada além do editor de blocos | A volta basta |
| **2. Plugin deste repositório** | Volta, ida e termos em comum, como no tema Interface | Instalar um plugin | Na maioria dos casos |
| **3. Código no tema** | O que o acervo pedir | Quem programe em PHP | O acervo tem relações próprias, como na orquestra |

## Antes: preparar os dados

Vale para os três caminhos. Sem isto, não há o que mostrar.

1. **Crie o campo de relacionamento** na coleção que aponta. Exemplo: na coleção Peças, o campo "Exposição", ligado à coleção Exposições.
2. **Ligue a opção _Exibir em "Itens relacionados a este"_** nesse campo. Sem ela, a página da exposição não lista as peças.
3. **Preencha um lado só.** A peça aponta para a exposição; a volta é calculada. Não crie um campo "Peças" na exposição.
4. **Use taxonomias para classificar:** técnica, material, lugar. Termos específicos sugerem melhor que termos gerais.
5. **Publique** os itens, as coleções, os campos e as taxonomias. O que é privado não aparece.

## Caminho 1: o bloco do Tainacan

O bloco **Itens Relacionados do Tainacan** (`tainacan/related-items-list`) já vem no plugin. Em um tema de blocos, ele entra no modelo da página do item, em Aparência → Editor.

Em um tema clássico, use a função no modelo do item:

```php
<?php tainacan_the_related_items(); ?>
```

Ele não mostra termos em comum. A ida aparece na própria ficha, como valor do campo.

## Caminho 2: o plugin

1. Baixe [tainacan-continue-explorando.zip](plugin/tainacan-continue-explorando.zip).
2. No WordPress, vá em Plugins → Adicionar plugin → Enviar plugin e ative.
3. Abra a página de um item. A lista aparece no fim.

**Se a lista não aparecer**, o tema provavelmente tem um modelo próprio para a página do item. Coloque nesse modelo o código curto `[continue_explorando]` ou, em PHP:

```php
<?php
if ( function_exists( 'tcex_html' ) ) {
	echo tcex_html(); // Já sai com os valores escapados.
}
?>
```

Confira também, nas configurações do Tainacan, a seção "Modelos de página padrão do tema": a opção "Página do Item" precisa estar ligada para o encaixe automático.

Não use o plugin em um site com o tema Tainacan Interface: a lista ficaria repetida.

### O que ele faz, na ordem da página

| Etapa | De onde vem a informação | Função |
|---|---|---|
| 1. Quem cita o item (volta) | O Tainacan procura, nas outras fichas, o ID do item aberto | `tcex_quem_cita()` |
| 2. Quem o item cita (ida) | O ID do outro item está gravado na ficha aberta | `tcex_citados()` |
| 3. Termos em comum | Itens da mesma coleção com o mesmo termo, do mais raro ao mais usado | `tcex_por_termo()` |
| 4. Mais desta coleção | Só quando as três etapas anteriores não acham nada | `tcex_da_colecao()` |

Regras comuns a todas: um item aparece uma vez só; entram apenas itens publicados, sem senha, de coleções públicas; são até 6 por grupo.

### Ajustes

Coloque no `functions.php` do tema filho ou em um plugin do site, sem editar o plugin:

```php
add_filter( 'tcex_ajustes', function ( $a ) {
	$a['titulo']     = 'Veja também';
	$a['por_grupo']  = 4;
	$a['termos']     = 3;                // Grupos de termo em comum.
	$a['taxonomias'] = array( 12, 15 );  // IDs das taxonomias que sugerem; vazio usa todas.
	$a['automatico'] = false;            // Desliga o encaixe no fim da página, para usar o código curto.
	return $a;
} );
```

**Termos entre coleções.** O padrão procura só na coleção do item. Para uma partitura sugerir programas de concerto do mesmo compositor, as duas coleções precisam usar a mesma taxonomia, e o site declara:

```php
add_filter( 'tcex_onde_procurar', function ( $tipos, $termo ) {
	return get_taxonomy( $termo->taxonomy )->object_type;
}, 10, 2 );
```

**Outro visual.** As cores e fontes vêm do tema. Para mudar a disposição, sobrescreva as classes `.tcex`. Para desenhar tudo, use `tcex_grupos( $item_id )`, que devolve os grupos prontos (`tipo`, `titulo`, `ids`, `url`).

## Caminho 3: código no tema, como na orquestra

O site da Orquestra do Teatro Nacional usa um tema próprio. Ele não tem a coluna do Interface: monta listas que só fazem sentido naquele acervo.

| Na página de | O tema mostra | Como encontra |
|---|---|---|
| Partitura | A grade ou as partes da mesma obra | Campo de relacionamento "Material relacionado", exibido na ficha |
| Partitura | Também na mesma caixa | Mesmo valor no campo "Caixa" |
| Partitura | Outras obras do compositor | Termo em comum, na mesma coleção |
| Partitura | Concertos com música do compositor | Termo em comum, na coleção Programas |
| Programa | Partituras dos compositores tocados | Termo em comum, na coleção Partituras |
| Programa | Outros concertos do regente | Termo em comum, na mesma coleção |

O ponto de encaixe é o mesmo do plugin: o filtro `tainacan_single_item_content`, que recebe o HTML da página do item. O modelo da página só precisa ter o bloco de conteúdo do post.

```php
add_filter( 'tainacan_single_item_content', function ( $html, $item ) {
	$taxonomia = 'tnc_tax_5'; // "tnc_tax_" + ID da taxonomia no Tainacan.
	$colecao   = 65;          // ID da coleção onde procurar. Precisa ser pública.

	$termos = get_the_terms( $item->get_id(), $taxonomia );
	if ( ! $termos || is_wp_error( $termos ) ) {
		return $html;
	}
	$achados = \Tainacan\Repositories\Items::get_instance()->fetch(
		array(
			'posts_per_page' => 8,
			'post_status'    => 'publish',
			'has_password'   => false,
			'post__not_in'   => array( $item->get_id() ),
			'tax_query'      => array(
				array(
					'taxonomy' => $taxonomia,
					'terms'    => $termos[0]->term_id,
				),
			),
		),
		array( $colecao ),
		'OBJECT'
	);
	if ( ! $achados ) {
		return $html;
	}
	$html .= '<section><h2>' . esc_html( 'Concertos com música de ' . $termos[0]->name ) . '</h2><ul>';
	foreach ( $achados as $outro ) {
		$html .= '<li><a href="' . esc_url( $outro->get_url() ) . '">' . esc_html( $outro->get_title() ) . '</a></li>';
	}
	return $html . '</ul></section>';
}, 10, 2 );
```

Os números 5 e 65 são exemplos: troque pelos IDs do seu site.

Na orquestra, o script de importação gravou "Material relacionado" nos dois lados (grade → partes e partes → grade). Funciona, mas não é necessário: com a opção do passo 2 ligada, um lado basta, e há menos para corrigir depois.

O caminho 2 e o 3 podem conviver. A lista do plugin entra depois do que o tema montar.

## Conferir

1. Abra, **sem estar logado**, um item que aponta para outro. O outro aparece, com o nome do campo.
2. Clique nele. O primeiro aparece em "Citam este item em…".
3. Abra um item sem ligações, mas com um termo usado por outros itens da coleção. Aparece "Também…".
4. Passe um item ligado para rascunho. Ele some da lista.

| Problema | Causa provável |
|---|---|
| A ida aparece e a volta não | A opção _Exibir em "Itens relacionados a este"_ está desligada no campo |
| Nada aparece | O tema tem modelo próprio: use o código curto |
| Aparece logado e some deslogado | Item, coleção, campo ou taxonomia privados |
| Um termo não sugere nada | Só um item usa o termo, ou mais de 2.000 usam |
| "Ver todos" abre a coleção sem filtrar | A página da coleção não usa a busca facetada do Tainacan. Ligue "Página de itens da coleção", em "Modelos de página padrão do tema" |
| Itens repetidos na página | O tema já mostra a mesma relação. Filtre os grupos com `tcex_grupos` ou desligue um dos dois |

## Cuidados

- **Privacidade.** Uma ligação expõe o item ligado. Antes de publicar a coleção de doadores, veja quem pediu anonimato. O nome também pode aparecer na ficha da peça.
- **Desempenho.** O plugin não guarda resultados. Nos testes, montar a lista levou de 22 a 439 ms por página. Em sites com muito acesso, use um cache de página.

## O que foi testado

Em 3 de dezembro de 2026, com Tainacan 1.5.0:

- **Tema Twenty Twenty-Five, em um site de laboratório:** plugin instalado e páginas abertas sem login. Os grupos e os itens foram os mesmos da coluna equivalente já existente nesse laboratório.
- **Dados da orquestra, sem instalar nada no site:** ligações, termos em comum, busca entre coleções e convivência com o tema próprio.
- **Regras:** rascunho e item com senha ficam de fora.

O plugin é uma versão reduzida de `inc/item-aside.php`, do tema Tainacan Interface 2.20.2. Ficaram de fora a tela de opções, o cache e a marcação de taxonomias na tela do campo, que aqui é feita pelo ajuste `taxonomias`.
