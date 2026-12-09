<!-- MODAL FALE CONOSCO (global) -->
<div class="modal-fale-conosco-overlay"></div>

<div id="modal-fale-conosco" class="modal-fale-conosco" aria-hidden="true">
	<div class="modal-fale-conosco__slide">
		<div class="modal-fale-conosco__content radius-md" style="max-width: 600px;">
			<button type="button" class="modal-fale-conosco__close" title="Close">
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" tabindex="-1"><path d="M20 20L4 4m16 0L4 20"></path></svg>
			</button>

			<div class="box mb0 pt15-mobile pb15-mobile">
				<h2 class="mb10 mb5-mobile">Fale conosco</h2>
				<p class="fs-16 color-d-gray mb20">Um consultor entrará em contato para tirar todas as suas dúvidas.</p>

				<form class="form-fale-conosco">
					<button type="button" class="btn mt0 mb15 btn-editar-dados" style="display:none;">
						<i class="fa fa-pencil mr5"></i> Editar dados
					</button>

					<div class="field">
						<p class="control has-icons-left">
							<input class="input border" type="text" name="nome" placeholder="Digite seu nome" required />
							<span class="icon is-small is-left"> <i class="fa fa-user"></i> </span>
						</p>
					</div>

					<div class="field">
						<p class="control has-icons-left">
							<input class="input border" type="email" name="email" placeholder="Digite seu email" required />
							<span class="icon is-small is-left"> <i class="fa fa-envelope"></i> </span>
						</p>
					</div>

					<div class="field">
						<p class="control has-icons-left">
							<input class="input border telefone" type="tel" name="telefone" placeholder="WhatsApp" required />
							<span class="icon is-small is-left"> <i class="fa fa-phone"></i> </span>
						</p>
						<p class="notification is-danger is-light mt10 pd10 fs-12 is-hidden form-phone-error modal-fale-conosco__phone-error waypoint animation_bottom" role="alert" aria-live="polite"></p>
					</div>

					<div class="field">
						<textarea name="mensagem" spellcheck="true" rows="2" class="textarea border" placeholder="Mensagem">Olá, gostaria de mais informações sobre este imóvel.</textarea>
					</div>

					<input type="hidden" name="imovel" 			value="">
					<input type="hidden" name="id_imovel" 		value="">
					<input type="hidden" name="id_construtora" 	value="">
					<input type="hidden" name="id_conta_corretor" value="">
					<input type="hidden" name="origem" 			value="mensagem-card">
					<input type="hidden" name="page_url" 		value="">

					<div class="field mt20 mt15-mobile">
						<button type="submit" class="button btn is-primary mt15-mobile is-fullwidth">Enviar mensagem</button>
					</div>

					<p class="fs-14 color-d-gray mt20 has-text-centered">
						Ao enviar, você afirma que leu, compreendeu e concordou com os nossos 
						<a href="<?= route('termos-de-uso'); ?>" target="_blank" class="color-primary" rel="noopener" title="Termos de Uso">Termos de Uso</a> e 
						<a href="<?= route('politica-de-privacidade'); ?>" target="_blank" class="color-primary" rel="noopener" title="Política de Privacidade">Política de Privacidade</a>.
					</p>
				</form>
			</div>
		</div>
	</div>
</div>
