<?php

namespace App\Controllers;

require_once APP_MODELS . 'Blog.php';
require APP_CLASS . 'Class.paginacao.php';

use App\Models\BaseModel;
use App\Models\Blog;

class BlogController {

    /**
    * @var int Default items per page for pagination
    */
    private static $ItemsPerPage = 10;

    
    
    public static function index($viewFile) {
        global $tables, $_SEO;

        $idCat   = null;
        $descCat = '';

        if ( !empty($_GET['categoria']) ) {
            $idCat   = get_id_categoria_blog($_GET['categoria']);
            $descCat = " - " . get_categorias_blog_values($idCat);
        }


        # Constrói a query base (sem executar ainda)
        $queryBuilder = BaseModel::find(Blog::getTable())
        ->select('*')
        ->where('status', 1)
        ->where('data', '<=', date('Y-m-d'));

        # Implementa busca se parâmetro "b" estiver presente
        if (!empty($_GET["b"])) {
            $busca = antiSQL($_GET["b"]);
            $queryBuilder->whereRaw("(titulo LIKE '%" . $busca . "%' OR resumo LIKE '%" . $busca . "%' OR conteudo LIKE '%" . $busca . "%')");
        }

        # Filtra por categoria se $idCat estiver definido
        if ($idCat) {
            $queryBuilder->whereRaw("CONCAT('-', categorias, '-') LIKE '%-{$idCat}-%'");
        }

        # Ordena por data
        $queryBuilder->orderBy('data', 'desc');


        # Faz o COUNT para obter o total de registros
        $countBlog = BaseModel::find(Blog::getTable())
        ->where('status', 1)
        ->where('data', '<=', date('Y-m-d'));

        # Aplica os mesmos filtros do count
        if (!empty($_GET["b"])) {
            $busca = antiSQL($_GET["b"]);
            $countBlog->whereRaw("(titulo LIKE '%" . $busca . "%' OR resumo LIKE '%" . $busca . "%' OR conteudo LIKE '%" . $busca . "%')");
        }

        if ($idCat) {
            $countBlog->whereRaw("CONCAT('-', categorias, '-') LIKE '%-{$idCat}-%'");
        }

        $countBlog = $countBlog->count();


        # Inicializa e configura o paginador
        $navbar = null;
        if ($countBlog > 0) {
            # Construção da URL com categoria e filtros
            $params = [];

            if (!empty($_GET['b'])) {
                $params['b'] = $_GET['b'];
            }

            $queryString = http_build_query($params);
            $baseUrl = route('blog') . (isset($_GET['categoria']) ? '/' . $_GET['categoria'] : '');
            
            $navbar = new \Paginator;
            $navbar->items_total = $countBlog;
            $navbar->mid_range = 2;
            $navbar->items_per_page = self::$ItemsPerPage;
            $navbar->link = $baseUrl . ($queryString ? '?' . $queryString : '');
            $navbar->paginate();

            # Aplica o LIMIT e OFFSET na query principal
            $queryBuilder->limit($navbar->items_per_page, $navbar->low);
        }

        # Executa a query com paginação
        $qBlog = $queryBuilder->get();


        # Busca as categorias do blog
        $qBlogCategories = BaseModel::find($tables['BLOG_CATEGORIAS'].' AS c')
        ->select('DISTINCT c.id, c.titulo, c.permalink')
        ->join(Blog::getTable() . ' AS b', "FIND_IN_SET(c.id, REPLACE(b.categorias, '-', ',')) > 0", 'INNER')
        ->orderBy('c.titulo', 'asc')
        ->get();



        # SET INFO FIRST CARD

        $postFirst = [];

        $imgCardFirst = get_blog_imagens($qBlog[0]->id, 1);

        if( $imgCardFirst ){
            $imgWebp = HTTP_UPLOADS_BLOG.'md-'.altera_ext_webp($imgCardFirst);
        }else{
            $imgWebp = 'https://placehold.co/738x420/DDD/bbb?text=Imagem+não+disponível';;
        }
            
        $catFirstBlog = explode("-", $qBlog[0]->categorias ?? '');


        

        $postFirst = [
            'img_jpg'  => $imgCardFirst,
            'img_webp' => $imgWebp,
            'dt'  => strtotime($qBlog[0]->data ?? ''),
            'cat' => $catFirstBlog
        ];


        # SEO dinâmico

        if ($idCat) {
            $_SEO["title"]       = get_categorias_blog_values($idCat) . " - Blog " . TITLE;
            $_SEO["description"] = get_categorias_blog_values($idCat) . ': ' . $_SEO["description"];
        }




        return view($viewFile, [
            'qBlog'          => $qBlog, 
            'qBlogCategories'=> $qBlogCategories, 
            'countBlog'      => $countBlog, 
            'idCat'          => $idCat, 
            'descCat'        => $descCat,
            'navbar'         => $navbar,
            'postFirst'      => $postFirst
        ]);
    }

   
}
