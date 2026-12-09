<?php
class ImageUploadComponent {
    private $fieldName;
    private $fieldText;
    private $fieldValue;
    private $idPageParent;
    private $btRotate;
    private $obs;
    private $width;
    private $pathFile = HTTP_UPLOADS_IMG;
    private $parParent;

    public function __construct($fieldName, $fieldText, $fieldValue, $idPageParent=null, $btRotate=false) {
        $this->fieldName    = $fieldName;
        $this->fieldText    = $fieldText;
        $this->fieldValue   = $fieldValue;
        $this->idPageParent = $idPageParent;
        $this->btRotate     = $btRotate;
    }

    public function setObs($obs) {
        $this->obs = $obs;
    }

    public function setPathFile($pathFile) {
        $this->pathFile = $pathFile;
    }

    public function setWidthHtml($width) {
        $this->width = $width;
    }

    public function render() {
        global $id;

        echo '<h3 class="mt0"><i class="fa fa-picture-o"></i> ' . $this->fieldText . '</h3>';

        if( $this->fieldValue )
        {

            if( $this->idPageParent ) $this->parParent = '&id_pai='.$this->idPageParent;

            echo '<p><a data-lightbox="'.$this->fieldValue.'" href="'.$this->pathFile.$this->fieldValue.'"><img class="img-thumbnail" src="'.$this->pathFile.$this->fieldValue.'?v='.rand(0,999).'"  width="'.$this->width .'" /></a></p>
                <a class="btn btn-sm btn-danger mt10" href="'.HTTP_GESTOR.'form/'.SELF_PAG.'?id='.$id.'&field='.$this->fieldName.'&'.$this->fieldName.'=1&del_img=1'.$this->parParent.'"><i class="fa fa-trash-o" aria-hidden="true"></i> Deletar imagem</a>';

            if( $this->btRotate ){
                echo '<a class="btn btn-sm btn-primary mt10" href="'.HTTP_GESTOR.'form/'.SELF_PAG.'?id='.$id.'&field='.$this->fieldName.'&'.$this->fieldName.'=1&rotate_img=1'.$this->parParent.'"><i class="fa fa-repeat" aria-hidden="true"></i> Girar imagem</a>';      
            }


        } else {

            echo '<input type="file" name="' . $this->fieldName . '" accept="image/jpeg,image/png,image/gif,image/webp,image/svg+xml,.jpg,.jpeg,.png,.gif,.webp,.svg">';
        } 
        
        echo '<p class="help-block">' . $this->obs . '</p>';
    }
}