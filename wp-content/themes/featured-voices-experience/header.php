<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<?php wp_head(); ?>
</head>
<body <?php body_class( is_front_page() ? 'fvx-page-home' : '' ); ?>>
<?php wp_body_open(); ?>

<div id="fvx-transition-veil" aria-hidden="true"></div>

<a class="fvx-skip-link" href="#fvx-main"><?php esc_html_e( 'Skip to content', 'featured-voices-experience' ); ?></a>

<header class="fvx-header" id="fvx-header">
	<div class="fvx-header-inner">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'Featured Voices home', 'featured-voices-experience' ); ?>" data-fvx-link>
			<?php echo fvx_logo_lockup( 'light', false ); ?>
		</a>
		<nav class="fvx-primary-nav" aria-label="<?php esc_attr_e( 'Primary', 'featured-voices-experience' ); ?>">
			<button class="fvx-nav-toggle" id="fvx-nav-toggle" aria-expanded="false" aria-controls="fvx-nav-list">
				<span></span><span></span>
				<span class="fvx-visually-hidden"><?php esc_html_e( 'Menu', 'featured-voices-experience' ); ?></span>
			</button>
			<ul id="fvx-nav-list" class="fvx-nav-list">
				<?php
				$fvx_current_path = trailingslashit( wp_parse_url( home_url( add_query_arg( array() ) ), PHP_URL_PATH ) ?: '/' );
				foreach ( fvx_primary_nav_items() as $item ) :
					$fvx_item_path = trailingslashit( wp_parse_url( $item['url'], PHP_URL_PATH ) ?: '/' );
					?>
					<li>
						<a data-fvx-link class="<?php echo ! empty( $item['cta'] ) ? 'fvx-nav-cta' : ''; ?> <?php echo $fvx_item_path === $fvx_current_path ? 'is-active' : ''; ?>" href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['label'] ); ?></a>
					</li>
				<?php endforeach; ?>
			</ul>
		</nav>
	</div>
</header>

<main id="fvx-main" class="fvx-main" data-fvx-page="<?php echo is_front_page() ? 'home' : ( is_post_type_archive( 'fv_person' ) ? 'people' : ( is_singular( 'fv_person' ) ? 'profile' : 'default' ) ); ?>">
