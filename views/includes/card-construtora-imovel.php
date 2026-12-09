<!-- CARD CONSTRUTORA (separado do formulário de contato) -->
<?php if( $qConstrutora ): ?>
<?php
    $isConstrutoraCorretor = (int) ($qConstrutora->tipo_construtora ?? 0) === 1;
    $linkConstrutora = $isConstrutoraCorretor
        ? route('corretor', ['permalink' => clean_string((string) ($qConstrutora->nome_fantasia ?? '')), 'id' => $qConstrutora->id_corretor])
        : route('construtora', ['permalink' => $qConstrutora->permalink]);
    $cardConstrutoraImovelSemLogo   = !empty($cardConstrutoraImovelSemLogo);
    $cardConstrutoraImovelSemPadding= !empty($cardConstrutoraImovelSemPadding);
    $cardConstrutoraImovelSemBg     = !empty($cardConstrutoraImovelSemBg);
    $cardConstrutoraClasses         = 'box-construtora-card radius-md mt10 pd25-tablet';

    if (!$cardConstrutoraImovelSemBg) {
        $cardConstrutoraClasses .= ' bg-gradient2';
    }

    if (!$cardConstrutoraImovelSemPadding) {
        $cardConstrutoraClasses .= ' pd30';
    }
?>
<div class="<?= e($cardConstrutoraClasses); ?>">

    <!-- Topo: plano + imóveis cadastrados -->
    <div class="construtora-card-top is-flex is-justify-content-space-between is-align-items-center">
        <?php if( !empty($qConstrutora->plano_titulo) ): ?>
        <span class="construtora-plano-badge fs-13">
            Anunciante <!--Plano <?//=e($qConstrutora->plano_titulo); ?> -->
        </span>
        <?php endif; ?>
    </div>

    <!-- Nome + data -->
    <div class="construtora-card-header mt5">
        <a href="<?=$linkConstrutora; ?>" target="_blank" title="Ver página da construtora">
            <h3 class="construtora-card-nome fs-18 mb0">
                <?=e($qConstrutora->nome_fantasia); ?>
            </h3>
        </a>

        <?php 
            $dt = $qConstrutora->criado;
            $tempoPortal = 'Desde ' . get_mes(date('m', strtotime($dt))) . ' de ' . data($dt, 'Y') . ' no Direto na Planta.';
        ?>

        <p class="fs-10 color-d-gray mt3 mb0">
            <?php if ($isConstrutoraCorretor && !empty($qConstrutora->creci)) : ?>
                <span class="mr5 color-root">CRECI: <?=e($qConstrutora->creci); ?></span> <span class="mr5">|</span> 
            <?php endif; ?>
            <?=e($tempoPortal); ?>
        </p>
    </div>

    <!-- Logo da construtora -->
    <?php if( !$cardConstrutoraImovelSemLogo && $qConstrutora->logotipo ): ?>
    
    <a href="<?=$linkConstrutora; ?>" target="_blank" title="Ver página do anunciante" class="is-hidden-mobile">
        <div class="construtora-card-logo mt15 pt15 pb15 has-text-centered">
            <?=getImg($qConstrutora->logotipo, 'logo construtora', 'logo', HTTP_UPLOADS_IMG, ROOT_UPLOADS_IMG, null, '200', '43'); ?>
        </div>
    </a>

    <?php endif; ?>
    <!-- Rodapé: fale com a construtora + WhatsApp -->
    <div class="construtora-card-footer mt20 xis-hidden-mobile">
        <div class="columns is-vcentered is-mobile is-multiline is-variable is-1 mb0">
            <div class="column is-6-widescreen is-5-desktop is-12-tablet is-7-mobile pb0 <?= $MOBILE ? 'fs-16' : 'fs-13' ?>">
                <span style="line-height: 1.2;">Fale com um consultor(a)</span>
            </div>

            <div class="column is-6-widescreen is-7-desktop is-12-tablet is-5-mobile pb0 has-text-right">
                <?php renderBtn([
                    'elm'   => "button",
                    'text'  => 'WhatsApp',
                    'class' => 'is-green-bg mt0 mb0 bt-open-modal-whatsapp w100-tablet pl15 pr15',
                    'icon'  => 'whatsapp'
                ]);?>
            </div>
        </div>
    </div>

</div>
<?php endif; ?>