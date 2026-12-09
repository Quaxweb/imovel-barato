<?php
class FormFilter {
    private $fields = [];
    
    /**
     * Adiciona um campo de texto ao formulário
     */
    public function addTextField($name, $label, $value = '', $colClass = 'col-md-3') {
        $this->fields[] = [
            'type' => 'text',
            'name' => $name,
            'label' => $label, 
            'value' => $value,
            'colClass' => $colClass
        ];
        return $this;
    }
    
    /**
     * Adiciona um campo select ao formulário
     */
    public function addSelectField($name, $label, $optionsCallback, $selected = '', $colClass = 'col-sm-6 col-md-2') {
        $this->fields[] = [
            'type' => 'select',
            'name' => $name,
            'label' => $label,
            'optionsCallback' => $optionsCallback,
            'selected' => $selected,
            'colClass' => $colClass
        ];
        return $this;
    }
    
    /**
     * Renderiza o formulário completo
     */
    public function render() {
        ob_start();
        ?>
        <div class="row">
            <div class="col-xs-12">
                <form id="filter" name="form" action="" method="get" enctype="multipart/form-data">
                    <fieldset>
                        <?php foreach($this->fields as $field): ?>
                            <div class="form-group <?php echo $field['colClass']; ?>">
                                <?php if($field['type'] === 'text'): ?>
                                    <?php get_input_text(
                                        $field['name'],
                                        $field['label'],
                                        $field['value']
                                    ); ?>
                                <?php elseif($field['type'] === 'select'): ?>
                                    <label for="<?php echo $field['name']; ?>"><?php echo $field['label']; ?></label>
                                    <select name="<?php echo $field['name']; ?>" id="<?php echo $field['name']; ?>" class="form-control input-sm">
                                        <option value="">Selecione</option>
                                        <?php echo call_user_func($field['optionsCallback'], $field['selected'], 'option'); ?>
                                    </select>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>

                        <div class="col-xs-12 col-sm-6 col-md-2">
                            <button type="submit" class="btn btn-sm btn-primary">Buscar</button>
                            <button type="submit" class="btn btn-sm btn-danger" name="limpar" value="1">Limpar</button>
                        </div>
                    </fieldset>
                </form>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}