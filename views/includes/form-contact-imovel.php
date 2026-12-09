<?php
# CHECK LOGIN CLIENTE

$clienteAuthData = get_cliente_header_auth_data();

if ($clienteAuthData['is_logged']) {
    $nome       = $clienteAuthData['nome'] ?? '';
    $email      = $clienteAuthData['email'] ?? '';
    $telefone   = $clienteAuthData['telefone'] ?? '';
}

?>


<h2 class="mb15 is-hidden-mobile">Fale conosco</h2>
<div class="line-hor mb20"></div>
<p class="fs-16">Um consultor(a) entrará em contato para tirar todas as suas dúvidas.</p>
 
<form id="form-contato-imovel-<?=$qImovel->id . '-' . uniqid(); ?>" action="" method="post" class="form-interesse mt20">

    <div class="columns is-mobile is-multiline mb0">
        <div class="column is-12 pt10 pb0"> <input type="text"  name="nome"  class="input" placeholder="Nome" value="<?=$nome; ?>" required /> </div>
        <div class="column is-12 pt5 pb0"> <input type="email"  name="email" class="input" placeholder="E-Mail" value="<?=$email; ?>" required /> </div>
        <div class="column is-12 pt5 pb0"> <input type="text"   name="telefone" class="input telefone" placeholder="WhatsApp" value="<?=$telefone; ?>" required /> </div>
        <div class="column is-12 pt5 pb0"> <textarea name="mensagem" spellcheck="true" rows="3" placeholder="Mensagem" required >Olá, gostaria de mais informações sobre este imóvel.</textarea> </div>

        <div class="column is-12 pt10 pb0">
            <input type="hidden" name="imovel"     value="<?=$qImovel->titulo; ?>"></input>
            <input type="hidden" name="id_imovel"  value="<?=$qImovel->id; ?>"></input>
            <input type="hidden" name="construtora_fone" id="" value="<?=$qConstrutora->celular; ?>"></input>
            <input type="hidden" name="page_url"   value="">

            <button class="btn is-primary button mt0 mb0 w100" type="submit" name="submit" data-text="Enviar mensagem"><span>Enviar mensagem</span></button>
        </div>

        <div class="column is-12 pb0">

            <p class="fs-12">Ao enviar, você afirma que leu, compreendeu e concordou com os nossos <a href="<?=route('termos-de-uso'); ?>" target="_blank" rel="noopener" class="color-primary">Termos de uso</a> e <a href="<?=route('politica-de-privacidade'); ?>" target="_blank" rel="noopener" class="color-primary">Política de Privacidade</a>.</p>

        </div>
    </div>

</form>