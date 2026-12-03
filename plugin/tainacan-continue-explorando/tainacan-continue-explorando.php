<?php
/**
 * Plugin Name:       Continue explorando para Tainacan
 * Description:       Mostra, na página do item, as ligações diretas nos dois sentidos e os itens com termos em comum. Funciona com qualquer tema.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  tainacan
 * Author:            Marcos Sigismundo
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tainacan-continue-explorando
 *
 * Versão reduzida da coluna do tema Tainacan Interface (inc/item-aside.php).
 * A ordem de leitura do arquivo é a ordem do que aparece na página:
 *   1. tcex_quem_cita()   quem aponta para o item aberto   (volta)
 *   2. tcex_citados()     para quem o item aberto aponta   (ida)
 *   3. tcex_por_termo()   quem usa o mesmo termo
 *   4. tcex_da_colecao()  reserva, só quando não há nada acima
 *
 * @package tainacan-continue-explorando
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const TCEX_VERSAO = '1.0.0';

/**
 * Ajustes. Mude pelo filtro "tcex_ajustes", sem editar este arquivo.
 *
 * @return array
 */
function tcex_ajustes() {
	$padrao = array(
		'titulo'     => __( 'Continue explorando', 'tainacan-continue-explorando' ),
		'por_grupo'  => 6,       // Itens em cada grupo.
		'termos'     => 2,       // Quantos grupos de termo em comum.
		'teto_termo' => 2000,    // Termo usado por mais itens que isso não sugere nada.
		'taxonomias' => array(), // IDs das taxonomias que sugerem; vazio usa todas.
		'automatico' => true,    // Entra sozinho no fim da página do item.
	);
	return wp_parse_args( (array) apply_filters( 'tcex_ajustes', $padrao ), $padrao );
}

/**
 * A coleção de um tipo de post é pública?
 *
 * @param string $tipo Tipo de post (tnc_col_N_item).
 * @return bool
 */
function tcex_tipo_publico( $tipo ) {
	return 1 === preg_match( '/^tnc_col_(\d+)_item$/', (string) $tipo, $m ) && 'publish' === get_post_status( (int) $m[1] );
}

/**
 * Filtra uma lista de IDs: só itens publicados, sem senha, de coleção pública
 * e que ainda não apareceram. Os que passam entram em $vistos.
 *
 * @param array $ids    IDs de itens.
 * @param array $vistos IDs já mostrados, como chaves (atualizado).
 * @param int   $limite Quantos devolver.
 * @return int[]
 */
function tcex_publicos( $ids, &$vistos, $limite ) {
	$ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) );
	if ( ! $ids ) {
		return array();
	}
	_prime_post_caches( $ids, false, false );

	$saida = array();
	foreach ( $ids as $id ) {
		$post = get_post( $id );
		if ( count( $saida ) >= $limite ) {
			break;
		}
		if ( isset( $vistos[ $id ] ) || ! $post || 'publish' !== $post->post_status || '' !== $post->post_password || ! tcex_tipo_publico( $post->post_type ) ) {
			continue;
		}
		$vistos[ $id ] = true;
		$saida[]       = $id;
	}
	return $saida;
}

/**
 * Metadados públicos de um tipo, na coleção do item.
 *
 * @param \Tainacan\Entities\Collection $colecao Coleção.
 * @param string                        $tipo    Relationship ou Taxonomy.
 * @return \Tainacan\Entities\Metadatum[]
 */
function tcex_metadados( $colecao, $tipo ) {
	$todos = \Tainacan\Repositories\Metadata::get_instance()->fetch_by_collection( $colecao );
	return array_filter(
		(array) $todos,
		function ( $m ) use ( $tipo ) {
			return $m instanceof \Tainacan\Entities\Metadatum
				&& 'publish' === $m->get_status()
				&& 'Tainacan\Metadata_Types\\' . $tipo === $m->get_metadata_type();
		}
	);
}

/**
 * 1. A volta: itens que apontam para o item aberto.
 *
 * Nada está gravado no item aberto. O Tainacan procura, nas outras fichas, o
 * ID dele. Só entram os campos de relacionamento com a opção de exibir em
 * itens relacionados ligada.
 *
 * @param \Tainacan\Entities\Item $item   Item aberto.
 * @param array                   $a      Ajustes.
 * @param array                   $vistos IDs já mostrados (atualizado).
 * @return array
 */
function tcex_quem_cita( $item, $a, &$vistos ) {
	$grupos  = array();
	$achados = $item->get_related_items(
		array(
			'posts_per_page' => $a['por_grupo'] + 2, // Folga para os que forem descartados.
			'post_status'    => 'publish',
			'has_password'   => false,
		)
	);
	foreach ( (array) $achados as $g ) {
		$campo = absint( $g['metadata_id'] ?? 0 );
		if ( empty( $g['items'] ) || 'publish' !== get_post_status( $campo ) || 'publish' !== get_post_status( (int) $g['collection_id'] ) ) {
			continue;
		}
		$ids = tcex_publicos( wp_list_pluck( $g['items'], 'id' ), $vistos, $a['por_grupo'] );
		if ( ! $ids ) {
			continue;
		}
		$grupos[] = array(
			'tipo'   => 'ligacao',
			/* translators: %s: nome do campo de relacionamento, por exemplo "Autor". */
			'titulo' => sprintf( __( 'Citam este item em “%s”', 'tainacan-continue-explorando' ), $g['metadata_name'] ),
			'ids'    => $ids,
			'url'    => (int) $g['total_items'] > count( $ids ) ? add_query_arg(
				array(
					'metaquery' => array(
						array(
							'key'   => $campo,
							'value' => (int) $item->get_id(),
						),
					),
				),
				(string) $g['collection_url']
			) : '',
		);
	}
	return $grupos;
}

/**
 * 2. A ida: itens para os quais o item aberto aponta.
 *
 * O valor do campo de relacionamento é o ID do outro item, guardado como
 * metadado do post. A chave é o ID do campo.
 *
 * @param \Tainacan\Entities\Item $item   Item aberto.
 * @param array                   $a      Ajustes.
 * @param array                   $vistos IDs já mostrados (atualizado).
 * @return array
 */
function tcex_citados( $item, $a, &$vistos ) {
	$grupos = array();
	foreach ( tcex_metadados( $item->get_collection(), 'Relationship' ) as $campo ) {
		$ids = tcex_publicos( get_post_meta( (int) $item->get_id(), (string) $campo->get_id(), false ), $vistos, $a['por_grupo'] );
		if ( $ids ) {
			$grupos[] = array(
				'tipo'   => 'ligacao',
				'titulo' => $campo->get_name(),
				'ids'    => $ids,
				'url'    => '',
			);
		}
	}
	return $grupos;
}

/**
 * 3. Termos em comum, do mais raro ao mais usado.
 *
 * @param \Tainacan\Entities\Item $item   Item aberto.
 * @param array                   $a      Ajustes.
 * @param array                   $vistos IDs já mostrados (atualizado).
 * @return array
 */
function tcex_por_termo( $item, $a, &$vistos ) {
	$colecao    = $item->get_collection();
	$taxonomias = array();
	foreach ( tcex_metadados( $colecao, 'Taxonomy' ) as $campo ) {
		$opcoes = $campo->get_metadata_type_options();
		$id     = absint( $opcoes['taxonomy_id'] ?? 0 );
		if ( $id && 'publish' === get_post_status( $id ) && taxonomy_exists( 'tnc_tax_' . $id )
			&& ( ! $a['taxonomias'] || in_array( $id, array_map( 'absint', (array) $a['taxonomias'] ), true ) ) ) {
			$taxonomias[] = 'tnc_tax_' . $id;
		}
	}
	$termos = $taxonomias ? wp_get_object_terms( (int) $item->get_id(), array_unique( $taxonomias ) ) : array();
	if ( ! is_array( $termos ) ) {
		return array();
	}

	// Termo de um item só não liga ninguém; termo de milhares não sugere nada.
	$termos = array_filter(
		$termos,
		function ( $t ) use ( $a ) {
			return $t->count > 1 && $t->count <= $a['teto_termo'];
		}
	);
	usort(
		$termos,
		function ( $x, $y ) {
			return $x->count <=> $y->count;
		}
	);

	$grupos = array();
	foreach ( array_slice( $termos, 0, $a['termos'] + 2 ) as $termo ) {
		if ( count( $grupos ) >= $a['termos'] ) {
			break;
		}
		/**
		 * Onde procurar itens com o termo. O padrão é só a coleção do item
		 * aberto, como no tema Tainacan Interface.
		 *
		 * @param string[]                $tipos Tipos de post (tnc_col_N_item).
		 * @param WP_Term                 $termo Termo em comum.
		 * @param \Tainacan\Entities\Item $item  Item aberto.
		 */
		$tipos = (array) apply_filters( 'tcex_onde_procurar', array( $colecao->get_db_identifier() ), $termo, $item );
		$tipos = array_values( array_filter( $tipos, 'tcex_tipo_publico' ) );
		if ( ! $tipos ) {
			continue;
		}
		$busca = new WP_Query( // tnc-check-ignore TNC-P02: no máximo termos + 2 consultas, cada uma com o seu próprio limite.
			array(
				'post_type'              => $tipos,
				'post_status'            => 'publish',
				'has_password'           => false,
				'posts_per_page'         => $a['por_grupo'],
				'post__not_in'           => array_keys( $vistos ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- no máximo algumas dezenas de IDs já mostrados; excluir depois da consulta deixaria o grupo incompleto.
				'fields'                 => 'ids',
				'ignore_sticky_posts'    => true,
				'update_post_term_cache' => false,
				'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- o termo em comum é o próprio critério do grupo, e o teto de itens por termo limita a consulta.
					array(
						'taxonomy'         => $termo->taxonomy,
						'terms'            => array( (int) $termo->term_id ),
						'include_children' => false,
					),
				),
			)
		);
		$ids   = tcex_publicos( $busca->posts, $vistos, $a['por_grupo'] );
		if ( ! $ids ) {
			continue;
		}
		$link     = get_term_link( $termo );
		$grupos[] = array(
			'tipo'   => 'termo',
			/* translators: %s: nome do termo, por exemplo "Marfim". */
			'titulo' => sprintf( __( 'Também “%s”', 'tainacan-continue-explorando' ), $termo->name ),
			'ids'    => $ids,
			'url'    => $busca->found_posts > count( $ids ) && ! is_wp_error( $link ) ? $link : '',
		);
	}
	return $grupos;
}

/**
 * 4. Reserva: outros itens da coleção, quando não há nenhum outro grupo.
 *
 * @param \Tainacan\Entities\Item $item   Item aberto.
 * @param array                   $a      Ajustes.
 * @param array                   $vistos IDs já mostrados (atualizado).
 * @return array
 */
function tcex_da_colecao( $item, $a, &$vistos ) {
	$colecao = $item->get_collection();
	$ids     = get_posts(
		array(
			'post_type'    => $colecao->get_db_identifier(),
			'post_status'  => 'publish',
			'has_password' => false,
			'numberposts'  => $a['por_grupo'] + 1, // Um a mais: o próprio item pode vir na lista.
			'fields'       => 'ids',
		)
	);
	$ids     = tcex_publicos( $ids, $vistos, $a['por_grupo'] );
	return $ids ? array(
		array(
			'tipo'   => 'colecao',
			'titulo' => __( 'Mais desta coleção', 'tainacan-continue-explorando' ),
			'ids'    => $ids,
			'url'    => $colecao->get_url(),
		),
	) : array();
}

/**
 * Todos os grupos de um item, na ordem em que aparecem.
 *
 * Use esta função para desenhar a lista do seu jeito. Cada grupo tem
 * tipo, titulo, ids e url.
 *
 * @param int $item_id ID do item.
 * @return array
 */
function tcex_grupos( $item_id ) {
	if ( ! class_exists( '\Tainacan\Repositories\Items' ) || ! tcex_tipo_publico( get_post_type( $item_id ) ) || post_password_required( $item_id ) ) {
		return array();
	}
	$item = \Tainacan\Repositories\Items::get_instance()->fetch( (int) $item_id );
	if ( ! $item instanceof \Tainacan\Entities\Item || ! $item->get_collection() instanceof \Tainacan\Entities\Collection || ( 'publish' !== $item->get_status() && ! $item->can_read() ) ) {
		return array();
	}

	$a      = tcex_ajustes();
	$vistos = array( (int) $item_id => true ); // O próprio item nunca se sugere.
	$grupos = array_merge(
		tcex_quem_cita( $item, $a, $vistos ),
		tcex_citados( $item, $a, $vistos ),
		tcex_por_termo( $item, $a, $vistos )
	);
	if ( ! $grupos ) {
		$grupos = tcex_da_colecao( $item, $a, $vistos );
	}
	return (array) apply_filters( 'tcex_grupos', $grupos, $item );
}

/**
 * HTML da lista.
 *
 * @param int $item_id ID do item; 0 usa o item da página.
 * @return string
 */
function tcex_html( $item_id = 0 ) {
	if ( ! $item_id ) {
		$aberto  = get_queried_object();
		$item_id = $aberto instanceof WP_Post ? $aberto->ID : 0;
	}
	$grupos = $item_id ? tcex_grupos( (int) $item_id ) : array();
	if ( ! $grupos ) {
		return '';
	}
	$ids = array_merge( ...array_column( $grupos, 'ids' ) );
	_prime_post_caches( $ids, false, true );
	_prime_post_caches( array_filter( array_map( 'get_post_thumbnail_id', $ids ) ), false, true );
	wp_enqueue_style( 'tcex', plugins_url( 'estilo.css', __FILE__ ), array(), TCEX_VERSAO );

	$a = tcex_ajustes();
	ob_start();
	?>
	<aside class="tcex" aria-label="<?php echo esc_attr( $a['titulo'] ); ?>">
		<h2 class="tcex__titulo"><?php echo esc_html( $a['titulo'] ); ?></h2>
		<?php foreach ( $grupos as $g ) : ?>
			<section class="tcex__grupo tcex__grupo--<?php echo esc_attr( $g['tipo'] ); ?>">
				<h3><?php echo esc_html( $g['titulo'] ); ?></h3>
				<ul>
					<?php foreach ( $g['ids'] as $id ) : ?>
						<li><a href="<?php echo esc_url( get_permalink( $id ) ); ?>">
							<?php echo get_the_post_thumbnail( $id, 'thumbnail', array( 'alt' => '' ) ); ?>
							<span><?php echo esc_html( get_the_title( $id ) ); ?></span>
						</a></li>
					<?php endforeach; ?>
				</ul>
				<?php if ( $g['url'] ) : ?>
					<p><a href="<?php echo esc_url( $g['url'] ); ?>"><?php esc_html_e( 'Ver todos', 'tainacan-continue-explorando' ); ?></a></p>
				<?php endif; ?>
			</section>
		<?php endforeach; ?>
	</aside>
	<?php
	return (string) ob_get_clean();
}

/**
 * Encaixe automático: o Tainacan passa por aqui o conteúdo da página do item
 * sempre que o tema não tem um modelo próprio para ela. A prioridade 20 deixa
 * a lista depois do que o tema montar na prioridade padrão.
 *
 * @param string                  $conteudo HTML da página do item.
 * @param \Tainacan\Entities\Item $item     Item.
 * @return string
 */
function tcex_encaixe( $conteudo, $item ) {
	if ( ! $item instanceof \Tainacan\Entities\Item || ! tcex_ajustes()['automatico'] ) {
		return $conteudo;
	}
	return $conteudo . tcex_html( (int) $item->get_id() );
}
add_filter( 'tainacan_single_item_content', 'tcex_encaixe', 20, 2 );

/**
 * Encaixe manual: [continue_explorando] no modelo da página do item.
 */
add_shortcode(
	'continue_explorando',
	function () {
		return tcex_html();
	}
);
