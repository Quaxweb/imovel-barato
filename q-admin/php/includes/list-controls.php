<div id="buttons">
	<div class="text-right">
		<?php include GESTOR_INCLUDES . 'items-per-page.php'; ?>
		<?php count_results($count); ?>
		<?php if (!isset($table_config['show_add_button']) || $table_config['show_add_button']) btn_add(); ?>
        <?php if( $table_config['show_check_delete'] ) btn_delete_check(); ?>
	</div>
</div>