<?php

namespace App\Controllers;

require_once APP_MODELS . 'Blog.php';
require_once APP_CLASS . 'Class.login.php';

use App\Models\BaseModel;
use App\Models\Blog;

class PostController {
    
    public static function index($viewFile) {
        global $tables, $_SEO;

        $permalink = $_GET["permalink"];

        # Permite pré-visualizar rascunhos/posts desativados apenas para usuários logados no painel (?preview=1)
        $preview = !empty($_GET['preview']) && (new \Usuario())->usuarioLogado();

        # Busca o post pelo permalink
        $queryPost = BaseModel::find(Blog::getTable())
            ->where('permalink', $permalink);

        if (!$preview) {
            $queryPost->where('status', 1);
        }

        $qBlog = $queryPost->first();

        # Redireciona se não tiver resultado no banco
        if (!$qBlog) {
            header("HTTP/1.1 404 Not Found");
            header("Status: 404 Not Found");
            require VIEWS . '404.php';
            exit;
        }

        # Busca as imagens do post
        $qImgCapa = BaseModel::find($tables['BLOG_IMG'])
            ->where('ativo', 1)
            ->where('id_galeria', $qBlog->id)
            ->orderBy('capa', 'DESC')
            ->first();

        $qImagens = BaseModel::find($tables['BLOG_IMG'])
            ->where('ativo', 1)
            ->where('id_galeria', $qBlog->id)
            ->get();

        # Prepara as URLs das imagens (com fallback para placeholder)
        if ($qImgCapa) {
            $thumbDestaque = HTTP_UPLOADS_BLOG . 'lg-' . $qImgCapa->arquivo;
            $thumbDestaque_WEBP = altera_ext_webp(HTTP_UPLOADS_BLOG . 'lg-' . $qImgCapa->arquivo);
        } else {
            $qImgCapa = new \stdClass();
            $qImgCapa->arquivo = '';
            $qImgCapa->legenda = '';
            $thumbDestaque = 'https://placehold.co/738x420/DDD/bbb?text=Imagem+não+disponível';
            $thumbDestaque_WEBP = $thumbDestaque;
        }

        # Formata a data
        $dt = strtotime($qBlog->data);

        # Busca as categorias do blog
        $qCategoriasBlog = BaseModel::find($tables['BLOG_CATEGORIAS'] . ' AS c')
            ->select('DISTINCT c.titulo, c.permalink')
            ->join(Blog::getTable() . ' AS b', "FIND_IN_SET(c.id, REPLACE(b.categorias, '-', ',')) > 0", 'INNER')
            ->get();

        # Prepara variáveis de SEO
        $_SEO["active-og"]   = true;
        $_SEO["image-share"] = $qImgCapa->arquivo
            ? HTTP_UPLOADS_BLOG . 'tb-' . $qImgCapa->arquivo
            : 'https://placehold.co/738x420/DDD/bbb?text=Imagem+não+disponível';
        $_SEO["title_share"] = abrevia(strip_tags($qBlog->titulo), 53) . " - " . TITLE_SHORT;
        $_SEO["desc-share"]  = abrevia(html_entity_decode(strip_tags($qBlog->conteudo)), 300);

        $_SEO["title"]       = abrevia(strip_tags($qBlog->titulo), 53) . " - " . TITLE_SHORT;
        $_SEO["description"] = $qBlog->titulo . " - " . TITLE_SHORT;

        # Evita indexação de posts em pré-visualização (rascunho/desativado)
        if ($preview) {
            $_SEO["noindex"] = true;
        }

        $URL_POST = HTTP . "/post/" . $qBlog->permalink;

        # Busca posts relacionados
        $qRelacionados = BaseModel::find(Blog::getTable())
            ->where('status', 1)
            ->whereRaw("id <> '{$qBlog->id}'")
            ->where('data', '<=', date('Y-m-d'))
            ->orderBy('data', 'desc')
            ->limit(3)
            ->get();

        

        return view($viewFile, [
            'qBlog'         => $qBlog,
            'qImgCapa'      => $qImgCapa,
            'qImagens'      => $qImagens,
            'thumbDestaque' => $thumbDestaque,
            'thumbDestaque_WEBP' => $thumbDestaque_WEBP,
            'dt'            => $dt,
            'qCategoriasBlog' => $qCategoriasBlog,
            'URL_POST'      => $URL_POST,
            'qRelacionados' => $qRelacionados,
            'preview'       => $preview
        ]);
    }
}