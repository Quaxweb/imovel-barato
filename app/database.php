<?php

/*
|--------------------------------------------------------------------------
| Set Tables Database
|--------------------------------------------------------------------------
|
| Here you can set the application tables
|
*/

$tables = [];

$tables['ACESSOS'] 		 	  	    = PREFIX . 'acessos';
$tables['PAGINAS'] 			  	    = PREFIX . 'paginas';
$tables['USUARIOS'] 		  	    = PREFIX . 'usuarios';
$tables['CIDADES'] 			  	    = PREFIX . 'cidades';
$tables['BANNERS']			  	    = PREFIX . 'banners';
$tables['BANNERS_PUBLICIDADE']      = PREFIX . 'banners_publicidade';
$tables['BANNERS_PUBLICIDADE_METRICAS'] = PREFIX . 'banners_publicidade_metricas';
$tables['NEWSLETTER']			    = PREFIX . 'newsletter';
$tables['CONFIG']			  	    = PREFIX . 'config';
$tables['BLOG'] 				    = PREFIX . 'blog';
$tables['BLOG_IMG']				    = PREFIX . 'blog_imagens';
$tables['BLOG_CATEGORIAS']		    = PREFIX . 'blog_categorias';
$tables['FAQS']					    = PREFIX . 'faqs';
$tables['POPUP']				    = PREFIX . 'popup';
$tables['DEPOIMENTOS']			    = PREFIX . 'depoimentos';
$tables['LEADS']                    = PREFIX . 'leads';
$tables['FINANCIAMENTOS']           = PREFIX . 'financiamentos';
// $tables['GALERIAS'] 				= PREFIX . 'galerias';
// $tables['GALERIAS_IMG']			= PREFIX . 'galerias_imagens';

$tables['EMPREENDIMENTOS'] 			= PREFIX . 'empreendimentos';
$tables['EMPREENDIMENTOS_IMG']		= PREFIX . 'empreendimentos_imagens';
$tables['EMPREENDIMENTOS_VIDEOS']   = PREFIX . 'empreendimentos_videos';


$tables['IMOVEIS']                  = PREFIX . 'imoveis';
$tables['IMOVEIS_IMG']              = PREFIX . 'imoveis_imagens';
$tables['IMOVEIS_CARACTERISTICAS']  = PREFIX . 'imoveis_caracteristicas';
$tables['IMOVEIS_CATEGORIAS']       = PREFIX . 'imoveis_categorias';
$tables['IMOVEIS_PLANTAS']	        = PREFIX . 'imoveis_plantas';
$tables['IMOVEIS_PLANTAS_IMG']      = PREFIX . 'imoveis_plantas_imagens';
$tables['IMOVEIS_IMAGENS_PENDENTES']= PREFIX . 'imoveis_imagens_pendentes';
$tables['IMOVEIS_TIPOS_LANCAMENTOS']= PREFIX . 'imoveis_tipos_lancamentos';
$tables['IMOVEIS_METRICAS']         = PREFIX . 'imoveis_metricas';
$tables['IMOVEIS_EVENTOS']          = PREFIX . 'imoveis_eventos';
$tables['CONSTRUTORAS_HISTORICO']   = PREFIX . 'construtoras_historico';
$tables['CONSTRUTORAS_FATURAS']     = PREFIX . 'construtoras_faturas';
$tables['CONSTRUTORAS_HISTORICO_FINANCEIRO'] = PREFIX . 'construtoras_historico_financeiro';
$tables['CONSTRUTORAS_LEADS']       = PREFIX . 'construtoras_leads';
$tables['CONTRATOS']                = PREFIX . 'contratos';
$tables['CONSTRUTORAS_CONTRATOS']   = PREFIX . 'construtoras_contratos';
$tables['BUSCA_HISTORICO']          = PREFIX . 'busca_historico';
$tables['REAJUSTE_INDICES']         = PREFIX . 'reajuste_indices';
$tables['REAJUSTES_APLICADOS']      = PREFIX . 'reajustes_aplicados';


$tables['CLIENTES']	 		        = PREFIX . 'clientes';

$tables['USUARIOS_PORTAL']				= PREFIX . 'usuarios_portal';
$tables['USUARIOS_PORTAL_ROLES']		= PREFIX . 'usuarios_portal_roles';
$tables['USUARIOS_ANUNCIANTE_PERFIL']   = PREFIX . 'usuarios_anunciante_perfil';
$tables['USUARIOS_PORTAL_FAVORITOS']    = PREFIX . 'usuarios_portal_favoritos';
$tables['USUARIOS_PORTAL_IMOVEIS_VISITADOS'] = PREFIX . 'usuarios_portal_imoveis_visitados';
$tables['USUARIOS_PORTAL_CONTATADOS']   = PREFIX . 'usuarios_portal_imoveis_contatados';
$tables['USUARIOS_PORTAL_ALERTAS']      = PREFIX . 'usuarios_portal_alertas_imoveis';
$tables['ANUNCIANTE_CONTAS']            = PREFIX . 'anunciante_contas';
$tables['ANUNCIANTE_CONTAS_USUARIOS']   = PREFIX . 'anunciante_contas_usuarios';
$tables['ANUNCIANTE_CONTAS_CONSTRUTORAS'] = PREFIX . 'anunciante_contas_construtoras';
$tables['CORRETORES_CONSTRUTORAS']      = PREFIX . 'corretores_construtoras';

$tables['CONSTRUTORAS']	 	        = PREFIX . 'construtoras';
$tables['PLANOS_ANUNCIOS']	        = PREFIX . 'planos_anuncios';
$tables['ASSINATURAS']		        = PREFIX . 'assinaturas';

/*
|--------------------------------------------------------------------------
| Database Connection
|--------------------------------------------------------------------------
|
| Here the connection to the database is initialized
|
*/

require APP . "Lib/ezsql/ez_sql_core.php";
require APP . "Lib/ezsql/ez_sql_mysqli.php";

$db = new ezSQL_mysqli(DB_USER,DB_PASS,DB_NAME,DB_HOST);
$db->query("SET NAMES 'utf8'");
$db->query('SET character_set_connection=utf8');
$db->query('SET character_set_client=utf8');
$db->query('SET character_set_results=utf8');