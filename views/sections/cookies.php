<?php if( $_COOKIE[$_param['accept-cookies']] != "1" ){ ?>
<div class="cookies">
	<div class="cookies-warning-box waypoint animation_bottom_dd1 animated">

		<div class="columns is-vcentered">
			<div class="column is-10 pl10-mobile pr10-mobile pt10-mobile">
				<div class="cookies-warning-text color-white">
					Utilizamos cookies para melhorar a experiência de navegação, ao continuar você concorda com nossos <a href="<?=route('termos-de-uso'); ?>" class="color-white" title="Termos de uso"><strong><u>Termos de uso</u></strong></a>  e <a href="<?=route('politica-de-privacidade'); ?>" class="color-white" title="Política de Privacidade"><strong><u>Política de Privacidade</u></strong></a>.
				</div>
			</div>

			<div class="column is-2 pt5-mobile pb5-mobile">
				<div class="cookies-warning-btn has-text-right has-text-centered-mobile">
					<a href="#" id="bt-cookies" class="btn w100-mobile is-white is-hover-white mb0 mt0" data-text="ACEITAR" title="Aceitar cookies"><span>ACEITAR</span></a>
				</div>
			</div>
		</div>
		
	</div>
</div>
<?php } ?>