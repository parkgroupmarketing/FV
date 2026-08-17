<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="fv-skip-link" href="#fv-main"><?php esc_html_e( 'Skip to content', 'featured-voices' ); ?></a>

<header class="fv-header" role="banner">
	<div class="fv-header-inner">
		<a class="fv-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'Featured Voices home', 'featured-voices' ); ?>">
			<?php echo fv_get_bookmark_mark( 'fv-logo-mark' ); ?>
			<span class="fv-logo-text">Featured Voices</span>
		</a>
		<nav class="fv-primary-nav" aria-label="<?php esc_attr_e( 'Primary', 'featured-voices' ); ?>">
			<button class="fv-nav-toggle" aria-expanded="false" aria-controls="fv-nav-list">
				<span></span><span></span><span></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'featured-voices' ); ?></span>
			</button>
			<ul id="fv-nav-list" class="fv-nav-list">
				<?php
				$fv_current_path = trailingslashit( wp_parse_url( home_url( add_query_arg( array() ) ), PHP_URL_PATH ) ?: '/' );
				foreach ( fv_primary_nav_items() as $item ) :
					$fv_item_path = trailingslashit( wp_parse_url( $item['url'], PHP_URL_PATH ) ?: '/' );
					?>
					<li>
						<a class="<?php echo ! empty( $item['cta'] ) ? 'fv-nav-cta' : ''; ?> <?php echo $fv_item_path === $fv_current_path ? 'is-active' : ''; ?>" href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['label'] ); ?></a>
					</li>
				<?php endforeach; ?>
			</ul>
		</nav>
	</div>
</header>

<main id="fv-main" class="fv-main">
