<?php

/**
 * AncestorPress brand header strip.
 *
 * Included at the top of every .wrap.apft-admin page. Outputs the Ink-background
 * header with the official AncestorPress mark, wordmark, and a contextual Help
 * button that opens the current screen's WordPress help panel.
 *
 * Plan indicator: shows "Pro" badge for Pro users only. Free users see
 * no plan text here - the Freemius sidebar (Account / Upgrade) handles that.
 *
 * @package APFT_Family_Trees
 * @since   0.0.1
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
$apft_is_pro_plan = false;
$apft_screen = get_current_screen();
$apft_has_help = $apft_screen && count( $apft_screen->get_help_tabs() ) > 0;
?>
<div class="apft-plugin-header" role="banner">
	<div class="apft-ph-brand">
		<div class="apft-ph-icon" aria-hidden="true">
			<?php 
/* Official AncestorPress mark - Paper (#F4F2EC) strokes on Verdant background */
?>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" width="22" height="22" focusable="false" aria-hidden="true">
				<line x1="128" y1="82" x2="128" y2="128" stroke="#F4F2EC" stroke-width="14" stroke-linecap="round"/>
				<line x1="60" y1="128" x2="196" y2="128" stroke="#F4F2EC" stroke-width="14" stroke-linecap="round"/>
				<line x1="60" y1="128" x2="60" y2="174" stroke="#F4F2EC" stroke-width="14" stroke-linecap="round"/>
				<line x1="128" y1="128" x2="128" y2="174" stroke="#F4F2EC" stroke-width="14" stroke-linecap="round"/>
				<line x1="196" y1="128" x2="196" y2="174" stroke="#F4F2EC" stroke-width="14" stroke-linecap="round"/>
				<circle cx="128" cy="56" r="19" fill="none" stroke="#F4F2EC" stroke-width="14"/>
				<circle cx="60" cy="200" r="19" fill="none" stroke="#F4F2EC" stroke-width="14"/>
				<circle cx="128" cy="200" r="19" fill="none" stroke="#F4F2EC" stroke-width="14"/>
				<circle cx="196" cy="200" r="19" fill="none" stroke="#F4F2EC" stroke-width="14"/>
			</svg>
		</div>
		<div class="apft-ph-text">
			<span class="apft-ph-wordmark">AP Family Trees</span>
			<span class="apft-ph-tagline"><?php 
esc_html_e( 'Tools for Family History', 'ap-family-trees' );
?></span>
		</div>
	</div>

	<div class="apft-ph-right">
		<?php 
if ( $apft_has_help ) {
    ?>
		<button type="button" class="apft-ph-help" id="apft-help-trigger" aria-label="<?php 
    esc_attr_e( 'Help for this page', 'ap-family-trees' );
    ?>">
			?&nbsp;<?php 
    esc_html_e( 'Help', 'ap-family-trees' );
    ?>
		</button>
		<?php 
}
?>

		<?php 
// This block will be auto-removed from the Free version.
?>
		<?php 
if ( apft_fs()->can_use_premium_code__premium_only() && $apft_is_pro_plan ) {
    ?>
		<?php 
    $apft_plan_label = ( apft_is_pro_plus() ? __( 'Pro+', 'ap-family-trees' ) : __( 'Pro', 'ap-family-trees' ) );
    ?>
		<span class="apft-ph-plan-label apft-ph-plan-unlimited"><?php 
    echo esc_html( $apft_plan_label );
    ?></span>
		<?php 
}
?>
	</div>
</div>
