<?php
/**
 * Template for AQA FAQ archive page.
 *
 * Can be overridden by copying to your theme: archive-aqa-faq.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<div class="aqa-archive-page">
	<header class="page-header">
		<h1 class="page-title"><?php esc_html_e( 'FAQ AQA', 'aqa-for-wordpress' ); ?></h1>
	</header>

	<?php if ( have_posts() ) : ?>
		<ul class="aqa-archive-list">
			<?php
			while ( have_posts() ) :
				the_post();
				$post_id   = get_the_ID();
				$questions = get_post_meta( $post_id, '_aqa_questions', true );
				$level     = get_post_meta( $post_id, '_aqa_conformance_level', true );
				$score     = get_post_meta( $post_id, '_aqa_validation_score', true );
				$q_count   = is_array( $questions ) ? count( $questions ) : 0;
				?>
				<li class="aqa-archive-item">
					<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<div class="aqa-archive-meta">
						<span>
							<?php
							printf(
								/* translators: %d: number of questions */
								esc_html( _n( '%d question', '%d questions', $q_count, 'aqa-for-wordpress' ) ),
								$q_count
							);
							?>
						</span>
						<?php if ( $level ) : ?>
							<span> · </span>
							<span style="color:<?php echo esc_attr( array( 'basic' => '#3182CE', 'standard' => '#D69E2E', 'full' => '#38A169' )[ $level ] ?? '#999' ); ?>;font-weight:600;">
								<?php echo esc_html( ucfirst( $level ) ); ?>
							</span>
						<?php endif; ?>
						<?php if ( $score ) : ?>
							<span> · <?php echo esc_html( $score . '/100' ); ?></span>
						<?php endif; ?>
						<span> · <?php echo esc_html( get_the_date() ); ?></span>
					</div>
					<?php if ( has_excerpt() ) : ?>
						<p><?php the_excerpt(); ?></p>
					<?php endif; ?>
				</li>
			<?php endwhile; ?>
		</ul>

		<?php the_posts_pagination(); ?>

	<?php else : ?>
		<p><?php esc_html_e( 'Aucune FAQ AQA publiée.', 'aqa-for-wordpress' ); ?></p>
	<?php endif; ?>
</div>

<?php
get_footer();
