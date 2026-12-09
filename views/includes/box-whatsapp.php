<div class="bt-whatsbox">
    <i class="fa fa-whatsapp color-white"></i>
</div>


<div class="whatsbox waypoint animation_bottom">
    <div class="head relative">
        <i class="fa fa-whatsapp"></i> Fale com nosso time pelo WhatsApp
        <i class="bt-close-whatsbox fa fa-times"></i>
    </div>
    <div class="pd20 has-text-centered">
        Tire suas dúvidas ou solicite atendimento rápido pelo WhatsApp.

        <form id="form-whatsapp">
            <input type="text"  name="wt-nome"     id="wt-nome"     placeholder="Nome"     required>
            <input type="text"  name="wt-telefone" id="wt-telefone" placeholder="Telefone" required>
            <input type="email" name="wt-email"    id="wt-email"    placeholder="E-mail"   required>

            <div class="select">
                <select name="wt-setor" required>
                    <option value="">Selecione o setor</option>
                    <?php foreach ($whatsAppBoxSetores as $key => $info): ?>
                        <?php if (!empty($info['email']) && !empty($info['whats'])): ?>
                            <option value="<?= e($key) ?>">
                                <?= e($info['label']) ?>
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>

            <button class="btn button" data-text="Iniciar Atendimento"><span>Iniciar Atendimento</span></button>
        </form>
    </div>
</div>
