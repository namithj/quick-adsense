<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="quick_adsense_block">
	<div class="quick_adsense_block_labels qa-help-row"><span id="quick_adsense_assign_position_label"><?php echo quick_adsense_kses_inline( __( 'Assign position<br />(Default)', 'quick-adsense' ) ); ?></span> <?php echo wp_kses( quick_adsense_get_help_toggle( 'positions', __( 'Positions', 'quick-adsense' ) ), quick_adsense_get_allowed_admin_html() ); ?></div>
	<div class="quick_adsense_block_controls" role="group" aria-labelledby="quick_adsense_assign_position_label">
		<div class="qa-help-row">
			<?php
			echo wp_kses(
				quick_adsense_get_help_panel(
					'positions',
					[
						__( 'Tick a position to show an ad there, then choose which ad (Ads1 to Ads10) goes in it.', 'quick-adsense' ),
						__( 'A position set to "Random Ads" shows nothing. To show a random ad, add the <code>&lt;!--RndAds--&gt;</code> quicktag marker to the post where you want it.', 'quick-adsense' ),
					],
					[
						__( '<b>Beginning / End of Post:</b> before the first and after the last content.', 'quick-adsense' ),
						__( '<b>Middle of Post:</b> placed by the length of the text (about half of the characters), and needs at least two paragraphs.', 'quick-adsense' ),
						__( '<b>After the more tag:</b> right after the &lt;!--more--&gt; tag, if the post has one.', 'quick-adsense' ),
						__( '<b>Before the last paragraph:</b> only paragraphs written as a plain <code>&lt;p&gt;</code> are counted.', 'quick-adsense' ),
						__( '<b>After Paragraph:</b> counts closing <code>&lt;/p&gt;</code> tags. Tick "repeat" to put the ad at the end of the post when it has fewer paragraphs.', 'quick-adsense' ),
						__( '<b>After Image:</b> counts the images in the post.', 'quick-adsense' ),
					]
				),
				quick_adsense_get_allowed_admin_html()
			);
			// Without the Classic Editor the Quicktag block is not shown, so the markers help lives here.
			if ( ! ( function_exists( 'is_plugin_active' ) && is_plugin_active( 'classic-editor/classic-editor.php' ) ) ) {
				echo '<div class="qa-help-row"><span class="qa-help-caption">' . esc_html__( 'Quicktag markers', 'quick-adsense' ) . '</span> ';
				echo wp_kses( quick_adsense_get_markers_help(), quick_adsense_get_allowed_admin_html() );
				echo '</div>';
			}
			?>
		</div>
		<?php
		$quick_adsense_ad_positions = [
			[
				'text'  => __( 'Random Ads', 'quick-adsense' ),
				'value' => '0',
			],
		];
		for ( $quick_adsense_i = 1; $quick_adsense_i <= 10; $quick_adsense_i++ ) {
			$quick_adsense_ad_positions[] = [
				'text'  => 'Ads' . $quick_adsense_i,
				'value' => $quick_adsense_i,
			];
		}

		$quick_adsense_element_count = [];
		for ( $quick_adsense_i = 1; $quick_adsense_i <= 50; $quick_adsense_i++ ) {
			$quick_adsense_element_count[] = [
				'text'  => $quick_adsense_i,
				'value' => $quick_adsense_i,
			];
		}
		?>
		<p>
			<?php
			echo wp_kses(
				quickadsense_get_control(
					'checkbox',
					'',
					'quick_adsense_settings_enable_position_beginning_of_post',
					'quick_adsense_settings[enable_position_beginning_of_post]',
					quick_adsense_get_value( $quick_adsense_template_args, 'enable_position_beginning_of_post' ),
					null,
					'input',
					'',
					'',
					[ 'aria_label' => __( 'Enable ad position: Beginning of Post', 'quick-adsense' ) ]
				),
				quick_adsense_get_allowed_admin_html()
			);
			echo wp_kses(
				quickadsense_get_control(
					'select',
					'',
					'quick_adsense_settings_ad_beginning_of_post',
					'quick_adsense_settings[ad_beginning_of_post]',
					quick_adsense_get_value( $quick_adsense_template_args, 'ad_beginning_of_post' ),
					$quick_adsense_ad_positions,
					'input',
					'margin: -2px 10px 0 20px;',
					'',
					[ 'aria_label' => __( 'Ad for position: Beginning of Post', 'quick-adsense' ) ]
				),
				quick_adsense_get_allowed_admin_html()
			);
			?>
			<b style="width: 120px; display: inline-block;"><?php esc_html_e( 'Beginning of Post', 'quick-adsense' ); ?></b>
		</p>
		<p>
			<?php
			echo wp_kses(
				quickadsense_get_control(
					'checkbox',
					'',
					'quick_adsense_settings_enable_position_middle_of_post',
					'quick_adsense_settings[enable_position_middle_of_post]',
					quick_adsense_get_value( $quick_adsense_template_args, 'enable_position_middle_of_post' ),
					null,
					'input',
					'',
					'',
					[ 'aria_label' => __( 'Enable ad position: Middle of Post', 'quick-adsense' ) ]
				),
				quick_adsense_get_allowed_admin_html()
			);
			echo wp_kses(
				quickadsense_get_control(
					'select',
					'',
					'quick_adsense_settings_ad_middle_of_post',
					'quick_adsense_settings[ad_middle_of_post]',
					quick_adsense_get_value( $quick_adsense_template_args, 'ad_middle_of_post' ),
					$quick_adsense_ad_positions,
					'input',
					'margin: -2px 10px 0 20px;',
					'',
					[ 'aria_label' => __( 'Ad for position: Middle of Post', 'quick-adsense' ) ]
				),
				quick_adsense_get_allowed_admin_html()
			);
			?>
			<b style="width: 120px; display: inline-block;"><?php esc_html_e( 'Middle of Post', 'quick-adsense' ); ?></b>
		</p>
		<p>
			<?php
			echo wp_kses(
				quickadsense_get_control(
					'checkbox',
					'',
					'quick_adsense_settings_enable_position_end_of_post',
					'quick_adsense_settings[enable_position_end_of_post]',
					quick_adsense_get_value( $quick_adsense_template_args, 'enable_position_end_of_post' ),
					null,
					'input',
					'',
					'',
					[ 'aria_label' => __( 'Enable ad position: End of Post', 'quick-adsense' ) ]
				),
				quick_adsense_get_allowed_admin_html()
			);
			echo wp_kses(
				quickadsense_get_control(
					'select',
					'',
					'quick_adsense_settings_ad_end_of_post',
					'quick_adsense_settings[ad_end_of_post]',
					quick_adsense_get_value( $quick_adsense_template_args, 'ad_end_of_post' ),
					$quick_adsense_ad_positions,
					'input',
					'margin: -2px 10px 0 20px;',
					'',
					[ 'aria_label' => __( 'Ad for position: End of Post', 'quick-adsense' ) ]
				),
				quick_adsense_get_allowed_admin_html()
			);
			?>
			<b><?php esc_html_e( 'End of Post', 'quick-adsense' ); ?></b>
		</p>
		<div class="clear"></div>
		<p>
			<?php
			echo wp_kses(
				quickadsense_get_control(
					'checkbox',
					'',
					'quick_adsense_settings_enable_position_after_more_tag',
					'quick_adsense_settings[enable_position_after_more_tag]',
					quick_adsense_get_value( $quick_adsense_template_args, 'enable_position_after_more_tag' ),
					null,
					'input',
					'',
					'',
					[ 'aria_label' => __( 'Enable ad position: right after the more tag', 'quick-adsense' ) ]
				),
				quick_adsense_get_allowed_admin_html()
			);
			echo wp_kses(
				quickadsense_get_control(
					'select',
					'',
					'quick_adsense_settings_ad_after_more_tag',
					'quick_adsense_settings[ad_after_more_tag]',
					quick_adsense_get_value( $quick_adsense_template_args, 'ad_after_more_tag' ),
					$quick_adsense_ad_positions,
					'input',
					'margin: -2px 10px 0 20px;',
					'',
					[ 'aria_label' => __( 'Ad for position: right after the more tag', 'quick-adsense' ) ]
				),
				quick_adsense_get_allowed_admin_html()
			);
			?>
			<?php echo quick_adsense_kses_inline( __( 'right after <b>the &lt;!--more--&gt; tag</b>', 'quick-adsense' ) ); ?>
		</p>
		<p>
			<?php
			echo wp_kses(
				quickadsense_get_control(
					'checkbox',
					'',
					'quick_adsense_settings_enable_position_before_last_para',
					'quick_adsense_settings[enable_position_before_last_para]',
					quick_adsense_get_value( $quick_adsense_template_args, 'enable_position_before_last_para' ),
					null,
					'input',
					'',
					'',
					[ 'aria_label' => __( 'Enable ad position: right before the last paragraph', 'quick-adsense' ) ]
				),
				quick_adsense_get_allowed_admin_html()
			);
			echo wp_kses(
				quickadsense_get_control(
					'select',
					'',
					'quick_adsense_settings_ad_before_last_para',
					'quick_adsense_settings[ad_before_last_para]',
					quick_adsense_get_value( $quick_adsense_template_args, 'ad_before_last_para' ),
					$quick_adsense_ad_positions,
					'input',
					'margin: -2px 10px 0 20px;',
					'',
					[ 'aria_label' => __( 'Ad for position: right before the last paragraph', 'quick-adsense' ) ]
				),
				quick_adsense_get_allowed_admin_html()
			);
			?>
			<?php echo quick_adsense_kses_inline( __( 'right before <b>the last Paragraph</b>', 'quick-adsense' ) ); ?>
		</p>
		<div class="clear"></div>
		<?php for ( $quick_adsense_i = 1; $quick_adsense_i <= 3; $quick_adsense_i++ ) { ?>
			<p>
				<?php
				echo wp_kses(
					quickadsense_get_control(
						'checkbox',
						'',
						'quick_adsense_settings_enable_position_after_para_option_' . $quick_adsense_i,
						'quick_adsense_settings[enable_position_after_para_option_' . $quick_adsense_i . ']',
						quick_adsense_get_value( $quick_adsense_template_args, 'enable_position_after_para_option_' . $quick_adsense_i ),
						null,
						'input',
						'',
						'',
						[ 'aria_label' => sprintf( /* translators: %d: rule number. */ __( 'Enable ad after paragraph, rule %d', 'quick-adsense' ), $quick_adsense_i ) ]
					),
					quick_adsense_get_allowed_admin_html()
				);
				echo wp_kses(
					quickadsense_get_control(
						'select',
						'',
						'quick_adsense_settings_ad_after_para_option_' . $quick_adsense_i,
						'quick_adsense_settings[ad_after_para_option_' . $quick_adsense_i . ']',
						quick_adsense_get_value( $quick_adsense_template_args, 'ad_after_para_option_' . $quick_adsense_i ),
						$quick_adsense_ad_positions,
						'input',
						'margin: -2px 10px 0 20px;',
						'',
						[ 'aria_label' => sprintf( /* translators: %d: rule number. */ __( 'Ad for after paragraph, rule %d', 'quick-adsense' ), $quick_adsense_i ) ]
					),
					quick_adsense_get_allowed_admin_html()
				);
				?>
				<span style="width: 110px;display: inline-block;"><b><?php esc_html_e( 'after Paragraph', 'quick-adsense' ); ?></b></span>
				<?php
				echo wp_kses(
					quickadsense_get_control(
						'select',
						'',
						'quick_adsense_settings_position_after_para_option_' . $quick_adsense_i,
						'quick_adsense_settings[position_after_para_option_' . $quick_adsense_i . ']',
						quick_adsense_get_value( $quick_adsense_template_args, 'position_after_para_option_' . $quick_adsense_i ),
						$quick_adsense_element_count,
						'input',
						'margin: -2px 10px 0 10px;',
						'',
						[ 'aria_label' => sprintf( /* translators: %d: rule number. */ __( 'Paragraph number for after paragraph, rule %d', 'quick-adsense' ), $quick_adsense_i ) ]
					),
					quick_adsense_get_allowed_admin_html()
				);
				?>
				<?php esc_html_e( 'repeat', 'quick-adsense' ); ?>
				<?php
				echo wp_kses(
					quickadsense_get_control(
						'checkbox',
						'',
						'quick_adsense_settings_enable_jump_position_after_para_option_' . $quick_adsense_i,
						'quick_adsense_settings[enable_jump_position_after_para_option_' . $quick_adsense_i . ']',
						quick_adsense_get_value( $quick_adsense_template_args, 'enable_jump_position_after_para_option_' . $quick_adsense_i ),
						null,
						'input',
						'margin: -1px 10px 0;',
						'',
						[ 'aria_label' => sprintf( /* translators: %d: rule number. */ __( 'Move to End of Post if fewer paragraphs are found, rule %d', 'quick-adsense' ), $quick_adsense_i ) ]
					),
					quick_adsense_get_allowed_admin_html()
				);
				?>
				<?php echo quick_adsense_kses_inline( __( '<b>to End of Post</b> if fewer paragraphs are found', 'quick-adsense' ) ); ?>
			</p>
		<?php } ?>
		<div class="clear"></div>
		<?php for ( $quick_adsense_i = 1; $quick_adsense_i <= 1; $quick_adsense_i++ ) { ?>
			<p>
				<?php
				echo wp_kses(
					quickadsense_get_control(
						'checkbox',
						'',
						'quick_adsense_settings_enable_position_after_image_option_' . $quick_adsense_i,
						'quick_adsense_settings[enable_position_after_image_option_' . $quick_adsense_i . ']',
						quick_adsense_get_value( $quick_adsense_template_args, 'enable_position_after_image_option_' . $quick_adsense_i ),
						null,
						'input',
						'',
						'',
						[ 'aria_label' => sprintf( /* translators: %d: rule number. */ __( 'Enable ad after image, rule %d', 'quick-adsense' ), $quick_adsense_i ) ]
					),
					quick_adsense_get_allowed_admin_html()
				);
				echo wp_kses(
					quickadsense_get_control(
						'select',
						'',
						'quick_adsense_settings_ad_after_image_option_' . $quick_adsense_i,
						'quick_adsense_settings[ad_after_image_option_' . $quick_adsense_i . ']',
						quick_adsense_get_value( $quick_adsense_template_args, 'ad_after_image_option_' . $quick_adsense_i ),
						$quick_adsense_ad_positions,
						'input',
						'margin: -2px 10px 0 20px;',
						'',
						[ 'aria_label' => sprintf( /* translators: %d: rule number. */ __( 'Ad for after image, rule %d', 'quick-adsense' ), $quick_adsense_i ) ]
					),
					quick_adsense_get_allowed_admin_html()
				);
				?>
				<span style="width: 110px;display: inline-block;"><?php esc_html_e( 'after Image', 'quick-adsense' ); ?></span>
				<?php
				echo wp_kses(
					quickadsense_get_control(
						'select',
						'',
						'quick_adsense_settings_position_after_image_option_' . $quick_adsense_i,
						'quick_adsense_settings[position_after_image_option_' . $quick_adsense_i . ']',
						quick_adsense_get_value( $quick_adsense_template_args, 'position_after_image_option_' . $quick_adsense_i ),
						$quick_adsense_element_count,
						'input',
						'margin: -2px 10px 0 10px;',
						'',
						[ 'aria_label' => sprintf( /* translators: %d: rule number. */ __( 'Image number for after image, rule %d', 'quick-adsense' ), $quick_adsense_i ) ]
					),
					quick_adsense_get_allowed_admin_html()
				);
				?>
				<?php esc_html_e( 'repeat', 'quick-adsense' ); ?>
				<?php
				echo wp_kses(
					quickadsense_get_control(
						'checkbox',
						'',
						'quick_adsense_settings_enable_jump_position_after_image_option_' . $quick_adsense_i,
						'quick_adsense_settings[enable_jump_position_after_image_option_' . $quick_adsense_i . ']',
						quick_adsense_get_value( $quick_adsense_template_args, 'enable_jump_position_after_image_option_' . $quick_adsense_i ),
						null,
						'input',
						'margin: -1px 10px 0;',
						'',
						[ 'aria_label' => sprintf( /* translators: %d: rule number. */ __( 'Move after the image wrapper if any, rule %d', 'quick-adsense' ), $quick_adsense_i ) ]
					),
					quick_adsense_get_allowed_admin_html()
				);
				?>
				<?php echo quick_adsense_kses_inline( __( 'after <b>Image\'s outer &lt;div&gt; wp-caption</b> if any', 'quick-adsense' ) ); ?>
			</p>
		<?php } ?>
	</div>
	<div class="clear"></div>
</div>
