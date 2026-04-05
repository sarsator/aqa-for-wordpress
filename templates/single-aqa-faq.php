<?php
/**
 * Template for single AQA FAQ posts.
 *
 * Can be overridden by copying to your theme: single-aqa-faq.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();

	$post_id    = get_the_ID();
	$questions  = get_post_meta( $post_id, '_aqa_questions', true );
	$level      = get_post_meta( $post_id, '_aqa_conformance_level', true );
	$has_shield = get_post_meta( $post_id, '_aqa_has_shield', true );
	$html_meta  = aqa_plugin()->get( 'html_meta' );
	$badge_pos  = get_option( 'aqa_badge_position', 'after' );
	$show_badge = '1' === get_option( 'aqa_badge_enabled', '1' ) && $level;
	?>

	<article id="post-<?php the_ID(); ?>" <?php post_class( 'aqa-faq-single' ); ?>>
		<header class="entry-header">
			<h1 class="entry-title"><?php the_title(); ?></h1>
		</header>

		<div class="entry-content">
			<?php
			// Badge before.
			if ( $show_badge && 'before' === $badge_pos ) {
				aqa_render_badge( $level );
				if ( $has_shield ) {
					aqa_render_badge( 'shield' );
				}
			}

			if ( is_array( $questions ) && ! empty( $questions ) ) :
				?>
				<div class="aqa-faq-block" itemscope itemtype="https://schema.org/FAQPage">
					<?php foreach ( $questions as $q ) : ?>
						<div class="aqa-question-item" itemscope itemprop="mainEntity" itemtype="https://schema.org/Question">
							<h2 class="aqa-question-text" itemprop="name"><?php echo esc_html( $q['name'] ); ?></h2>
							<div class="aqa-answer" itemscope itemprop="acceptedAnswer" itemtype="https://schema.org/Answer">
								<div class="aqa-answer-text" itemprop="text">
									<?php echo wp_kses_post( $q['answer'] ); ?>
								</div>
								<?php
								echo $html_meta->render_citation_abstracts( $q );
								echo $html_meta->render_question_meta( $q );
								?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
				<?php
			endif;

			// Badge after.
			if ( $show_badge && 'after' === $badge_pos ) {
				aqa_render_badge( $level );
				if ( $has_shield ) {
					aqa_render_badge( 'shield' );
				}
			}

			// Badge floating.
			if ( $show_badge && 'floating' === $badge_pos ) {
				echo '<div class="aqa-badge-floating">';
				aqa_render_badge( $level );
				if ( $has_shield ) {
					aqa_render_badge( 'shield' );
				}
				echo '</div>';
			}
			?>
		</div>
	</article>

	<?php
endwhile;

get_footer();

/**
 * Renders the AQA badge.
 *
 * @param string $level Conformance level.
 */
function aqa_render_badge( string $level ): void {
	$badge_urls = array(
		'basic'    => 'https://aqa-spec.org/badges/aqa-basic.svg',
		'standard' => 'https://aqa-spec.org/badges/aqa-standard.svg',
		'full'     => 'https://aqa-spec.org/badges/aqa-full.svg',
		'shield'   => 'https://aqa-spec.org/badges/aqa-shield.svg',
	);

	$link_url  = get_option( 'aqa_badge_link_url', 'https://aqa-spec.org' );
	$badge_url = $badge_urls[ $level ] ?? $badge_urls['basic'];
	$label     = ucfirst( $level );

	$img = '<img src="' . esc_url( $badge_url ) . '" alt="AQA ' . esc_attr( $label ) . '" height="20" loading="lazy" />';

	echo '<div class="aqa-badge">';
	if ( $link_url ) {
		echo '<a href="' . esc_url( $link_url ) . '" target="_blank" rel="noopener">' . $img . '</a>';
	} else {
		echo $img;
	}
	echo '</div>';
}
