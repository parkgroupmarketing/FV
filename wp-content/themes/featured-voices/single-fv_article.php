<?php
/**
 * Long-form Featured Voices article / story detail page.
 */
get_header();
the_post();

$article_id = get_the_ID();
$person_id  = (int) get_post_meta( $article_id, 'fv_person_id', true );
$company_id = (int) get_post_meta( $article_id, 'fv_company_id', true );
$hook       = get_post_meta( $article_id, 'fv_hook', true );
$quotes     = fv_json_meta( $article_id, 'fv_quotes', array() );
$portrait   = get_the_post_thumbnail_url( $article_id, 'large' );
?>

<article class="fv-profile-hero">
	<div class="fv-container">
		<h1><?php the_title(); ?></h1>
		<?php if ( $person_id ) : ?>
			<p class="fv-profile-role">
				<?php esc_html_e( 'Featuring', 'featured-voices' ); ?>
				<a href="<?php echo esc_url( get_permalink( $person_id ) ); ?>"><?php echo esc_html( get_the_title( $person_id ) ); ?></a>
				<?php if ( $company_id ) : ?> · <a href="<?php echo esc_url( get_permalink( $company_id ) ); ?>"><?php echo esc_html( get_the_title( $company_id ) ); ?></a><?php endif; ?>
			</p>
		<?php endif; ?>
		<?php if ( $hook ) : ?><p class="fv-profile-headline"><?php echo esc_html( $hook ); ?></p><?php endif; ?>
	</div>
</article>

<div class="fv-container fv-profile-body">
	<div class="fv-profile-article">
		<?php if ( $portrait ) : ?>
			<img src="<?php echo esc_url( $portrait ); ?>" alt="<?php the_title_attribute(); ?>" style="border-radius:12px;margin-bottom:24px;" />
		<?php endif; ?>
		<?php the_content(); ?>

		<?php if ( ! empty( $quotes ) ) : ?>
			<?php foreach ( $quotes as $q ) : ?>
				<blockquote class="fv-profile-quote">&ldquo;<?php echo esc_html( $q ); ?>&rdquo;</blockquote>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>

	<aside class="fv-profile-sidebar">
		<?php if ( $person_id ) : $person_post = get_post( $person_id ); if ( $person_post ) : global $post; $original_post = $post; setup_postdata( $person_post ); ?>
			<div class="fv-sidebar-card">
				<h3><?php esc_html_e( 'About the Profile', 'featured-voices' ); ?></h3>
				<?php get_template_part( 'template-parts/card', 'person' ); ?>
			</div>
			<?php $post = $original_post; setup_postdata( $post ); endif; endif; ?>
		<div class="fv-sidebar-card">
			<p style="font-size:13px;color:var(--fv-charcoal-soft);"><?php esc_html_e( 'Featured Voices articles are editorially written and approved. No comments or social sharing widgets are attached to preserve the editorial format.', 'featured-voices' ); ?></p>
		</div>
	</aside>
</div>

<?php get_footer(); ?>
