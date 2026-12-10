<?php

add_javascript([
    'form-newsletter.js',
]);

?>

<section class="section-newsletter" id="tenho-interesse">
	<div class="wrap">

		<div class="box-content pd40 pd30-tablet pt30-mobile pb30-mobile pl30-mobile pr30-mobile radius-md">


			<div class="box-form">

				<h3 class="mb15 color-primary has-text-weight-semibold">Receba novidades</h3>
				<p class="fs-18">Fique por dentro de novos imóveis e oportunidades até R$ 1 milhão no litoral e Vale do Itajaí.</p>


				<div class="header-form mt20 mt30-mobile">

					<div class="columns is-mobile">
						<div class="column is-narrow is-flex is-align-items-center">
							<div class="circle has-text-centered">1</div>
							<span class="ml10">Contato</span>
							
							<?=getImg('icons/arrow-right-alt.svg', '', 'is-block ml15'); ?>
						</div>
						
						<div class="column is-flex is-align-items-center pl5">
							<div class="circle st-2 is-gray color-root has-text-centered">2</div>
							<span class="ml10">Preferências</span>
						</div>
					</div>

				</div>





				<form id="form-newsletter" action="" method="post" class="mt30">



					<!-- STEP 1 -->

					<div class="step-1 is-active">

						<p class="mt10 mb20 fs-16 color-primary has-text-weight-bold">Informe seus dados de contato:</p>

						<div class="columns is-variable is-3-desktop is-1-tablet">
							<div class="column is-10">
								<div class="columns is-variable is-3-desktop is-1-tablet is-multiline">
									<div class="column is-4 pb0-mobile"> <input type="text" name="nome-newsletter" class="input" placeholder="Nome Completo" required /> </div>
									<div class="column is-4 pb0-mobile"> <input type="text" name="telefone-newsletter" class="input telefone" placeholder="WhatsApp" required /> </div>
									<div class="column is-4 pb5-mobile"> <input type="email" name="email-newsletter" class="input" placeholder="E-Mail" required /> </div>
								</div>
							</div>

							<div class="column is-2">
								<button type="button" class="btn btn-next w100 mt0 mb0" data-text="Continuar">
									<span>Continuar <i class="fa fa-angle-right ml5"></i></span>
								</button>
							</div>
						</div>

					</div>




					<!-- STEP 2 -->

					<div class="step-2 animation_bottom">

						<p class="mt10 mb20 fs-16 color-primary has-text-weight-bold">Qual a cidade de interesse e faixa de valor desejado?</p>

						<div class="columns">
							<div class="column is-5">
                                <div class="autocomplete-wrapper">
                                    <input type="text" name="cidade-newsletter" id="cidade-input" class="input" placeholder="Digite a cidade" autocomplete="off" required />
                                    <ul class="autocomplete-results animation_bottom" id="cidade-results"></ul>
                                </div>
                            </div>

							<div class="column is-5">

								<div class="columns is-mobile is-multiline is-variable is-2 option-group" data-target="#option3">
									<div class="column is-narrow-tablet is-4-mobile pb0-mobile"> <div class="bt" data-value="400 mil"><?=getImg('icons/check.svg'); ?> 400 mil</div> </div>
									<div class="column is-narrow-tablet is-4-mobile pb0-mobile"> <div class="bt" data-value="700 mil"><?=getImg('icons/check.svg'); ?> 700 mil</div> </div>
									<div class="column is-narrow-tablet is-12-mobile pb5-mobile"> <div class="bt" data-value="1 milhão ou mais"><?=getImg('icons/check.svg'); ?> 1 milhão ou mais</div> </div>

									<input type="hidden" id="option3" name="option3-newsletter">
								</div>

							</div>

							<div class="column is-2">

								<button type="submit" class="btn button w100 mt0 mb0" data-text="Enviar">
									<span>Enviar</span>
								</button>

							</div>
						</div>

					</div>



				</form>


			</div>

					

		</div>

		
	</div>
</section>