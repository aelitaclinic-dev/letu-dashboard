<?php
/**
 * Products mega menu: WP nav location + seeded defaults from live catalog pages.
 *
 * Admin path: Внешний вид → Меню → расположение «SINKO — Мегаменю Продукты».
 * Top-level items = left sections. Children = right column links.
 * Add CSS class `sinko-mega-heading` to a child item to render a group title.
 *
 * @package Sinko_Styling
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'after_setup_theme',
	function () {
		register_nav_menus(
			array(
				'sinko_products_mega' => __( 'SINKO — Мегаменю Продукты', 'sinko-styling' ),
			)
		);
	}
);

/**
 * Create and assign the default mega menu once, so the panel is editable in wp-admin.
 */
add_action(
	'init',
	function () {
		if ( get_option( 'sinko_products_mega_seeded_v1' ) ) {
			return;
		}

		$locations = get_nav_menu_locations();
		if ( ! empty( $locations['sinko_products_mega'] ) ) {
			$existing = wp_get_nav_menu_object( (int) $locations['sinko_products_mega'] );
			if ( $existing ) {
				update_option( 'sinko_products_mega_seeded_v1', 1, false );
				return;
			}
		}

		$menu_id = wp_create_nav_menu( 'SINKO Мегаменю Продукты' );
		if ( is_wp_error( $menu_id ) ) {
			return;
		}

		$care_id = wp_update_nav_menu_item(
			$menu_id,
			0,
			array(
				'menu-item-title'  => 'Уход за волосами',
				'menu-item-url'    => home_url( '/product-category/domashnij-uhod/' ),
				'menu-item-status' => 'publish',
			)
		);

		$masters_id = wp_update_nav_menu_item(
			$menu_id,
			0,
			array(
				'menu-item-title'  => 'Для мастеров',
				'menu-item-url'    => home_url( '/product-category/dlya-masterov/' ),
				'menu-item-status' => 'publish',
			)
		);

		$care_children = array(
			array(
				'title' => 'Типы средств',
				'url'   => '#',
				'class' => 'sinko-mega-heading',
			),
			array(
				'title' => 'Спреи',
				'url'   => home_url( '/product/sprej-tea-tree-100/' ),
			),
			array(
				'title' => 'Линейки',
				'url'   => '#',
				'class' => 'sinko-mega-heading',
			),
			array(
				'title' => 'Moringa',
				'url'   => home_url( '/product/shampun-moringa-500/' ),
			),
			array(
				'title' => 'Argan',
				'url'   => home_url( '/product/shampun-argan-500/' ),
			),
			array(
				'title' => 'Весь домашний уход',
				'url'   => home_url( '/product-category/domashnij-uhod/' ),
			),
		);

		$masters_children = array(
			array(
				'title' => 'Процедуры',
				'url'   => '#',
				'class' => 'sinko-mega-heading',
			),
			array(
				'title' => 'Биозавивка',
				'url'   => home_url( '/product/healthy-curly-s1-s2/' ),
			),
			array(
				'title' => 'Кератиновое выпрямление',
				'url'   => home_url( '/product/fm-free-keratin-500/' ),
			),
			array(
				'title' => 'Продукты и системы',
				'url'   => '#',
				'class' => 'sinko-mega-heading',
			),
			array(
				'title' => 'Healthy Curly S1/S2',
				'url'   => home_url( '/product/healthy-curly-s1-s2/' ),
			),
			array(
				'title' => 'FM FREE',
				'url'   => home_url( '/product/fm-free-keratin-500/' ),
			),
			array(
				'title' => 'Все для мастеров',
				'url'   => home_url( '/product-category/dlya-masterov/' ),
			),
		);

		foreach ( $care_children as $item ) {
			$args = array(
				'menu-item-title'     => $item['title'],
				'menu-item-url'       => $item['url'],
				'menu-item-status'    => 'publish',
				'menu-item-parent-id' => $care_id,
			);
			if ( ! empty( $item['class'] ) ) {
				$args['menu-item-classes'] = $item['class'];
			}
			wp_update_nav_menu_item( $menu_id, 0, $args );
		}

		foreach ( $masters_children as $item ) {
			$args = array(
				'menu-item-title'     => $item['title'],
				'menu-item-url'       => $item['url'],
				'menu-item-status'    => 'publish',
				'menu-item-parent-id' => $masters_id,
			);
			if ( ! empty( $item['class'] ) ) {
				$args['menu-item-classes'] = $item['class'];
			}
			wp_update_nav_menu_item( $menu_id, 0, $args );
		}

		$locations                        = get_theme_mod( 'nav_menu_locations', array() );
		$locations['sinko_products_mega'] = (int) $menu_id;
		set_theme_mod( 'nav_menu_locations', $locations );
		update_option( 'sinko_products_mega_seeded_v1', 1, false );
	},
	30
);

/**
 * Default tree used if the menu location is empty.
 *
 * @return array<int, array<string, mixed>>
 */
function sinko_default_products_mega_tree() {
	return array(
		array(
			'title'    => 'Уход за волосами',
			'url'      => home_url( '/product-category/domashnij-uhod/' ),
			'id'       => 'care',
			'children' => array(
				array(
					'title'   => 'Типы средств',
					'url'     => '#',
					'heading' => true,
				),
				array(
					'title' => 'Спреи',
					'url'   => home_url( '/product/sprej-tea-tree-100/' ),
				),
				array(
					'title'   => 'Линейки',
					'url'     => '#',
					'heading' => true,
				),
				array(
					'title' => 'Moringa',
					'url'   => home_url( '/product/shampun-moringa-500/' ),
				),
				array(
					'title' => 'Argan',
					'url'   => home_url( '/product/shampun-argan-500/' ),
				),
				array(
					'title' => 'Весь домашний уход',
					'url'   => home_url( '/product-category/domashnij-uhod/' ),
				),
			),
		),
		array(
			'title'    => 'Для мастеров',
			'url'      => home_url( '/product-category/dlya-masterov/' ),
			'id'       => 'masters',
			'children' => array(
				array(
					'title'   => 'Процедуры',
					'url'     => '#',
					'heading' => true,
				),
				array(
					'title' => 'Биозавивка',
					'url'   => home_url( '/product/healthy-curly-s1-s2/' ),
				),
				array(
					'title' => 'Кератиновое выпрямление',
					'url'   => home_url( '/product/fm-free-keratin-500/' ),
				),
				array(
					'title'   => 'Продукты и системы',
					'url'     => '#',
					'heading' => true,
				),
				array(
					'title' => 'Healthy Curly S1/S2',
					'url'   => home_url( '/product/healthy-curly-s1-s2/' ),
				),
				array(
					'title' => 'FM FREE',
					'url'   => home_url( '/product/fm-free-keratin-500/' ),
				),
				array(
					'title' => 'Все для мастеров',
					'url'   => home_url( '/product-category/dlya-masterov/' ),
				),
			),
		),
	);
}

/**
 * Build mega menu tree from the assigned WP menu, or fall back to defaults.
 *
 * @return array<int, array<string, mixed>>
 */
function sinko_get_products_mega_tree() {
	$locations = get_nav_menu_locations();
	if ( empty( $locations['sinko_products_mega'] ) ) {
		return sinko_default_products_mega_tree();
	}

	$items = wp_get_nav_menu_items( (int) $locations['sinko_products_mega'] );
	if ( empty( $items ) || ! is_array( $items ) ) {
		return sinko_default_products_mega_tree();
	}

	$by_parent = array();
	foreach ( $items as $item ) {
		$parent = (int) $item->menu_item_parent;
		if ( ! isset( $by_parent[ $parent ] ) ) {
			$by_parent[ $parent ] = array();
		}
		$by_parent[ $parent ][] = $item;
	}

	$tree = array();
	foreach ( $by_parent[0] ?? array() as $section ) {
		$children = array();
		foreach ( $by_parent[ (int) $section->ID ] ?? array() as $child ) {
			$classes = is_array( $child->classes ) ? $child->classes : array();
			$children[] = array(
				'title'   => $child->title,
				'url'     => $child->url,
				'heading' => in_array( 'sinko-mega-heading', $classes, true ),
			);
		}
		$tree[] = array(
			'title'    => $section->title,
			'url'      => $section->url,
			'id'       => 'section-' . (int) $section->ID,
			'children' => $children,
		);
	}

	return ! empty( $tree ) ? $tree : sinko_default_products_mega_tree();
}
