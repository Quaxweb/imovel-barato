<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['csrf_cliente_logout'])) {
    $_SESSION['csrf_cliente_logout'] = bin2hex(random_bytes(32));
}

global $_SEO;

$_clienteNomeExibicao = trim((string) ($cliente->nome_exibicao ?? $cliente->nome));
$_clienteAvatar       = name_initial($_clienteNomeExibicao);
$_currentPage         = $_SEO['permalink'] ?? '';
$_isAnunciante        = $cliente->is_anunciante;
$_isCorretor          = !empty($cliente->is_corretor);



$_sidebarLinks = [
    [
        'alias' => 'dashboard-index',
        'pg'    => 'minha-conta',
        'icon'  => 'th-large',    
        'label' => 'Dashboard'
    ],

    [
        'alias' => 'dashboard-perfil',
        'pg'    => 'meus-dados',
        'icon'  => 'user-o',
        'label' => 'Meus Dados'
    ],
];



if ($_isAnunciante) {

    # ANUNCIANTE

    $_sidebarLinks[] = [
        'alias' => 'dashboard-meus-empreendimentos',
        'pg'    => 'meus-empreendimentos',
        'icon'  => 'building-o',
        'label' => 'Meus Empreendimentos',
    ];

    $_sidebarLinks[] = [
        'alias' => 'dashboard-meus-anuncios',
        'pg'    => 'meus-anuncios',
        'icon'  => 'object-group',
        'label' => 'Minhas Plantas',
    ];

    if ($_isCorretor) {
        $_sidebarLinks[] = [
            'alias' => 'dashboard-minhas-construtoras',
            'pg'    => 'minhas-construtoras',
            'icon'  => 'building',
            'label' => 'Minhas Construtoras',
        ];
    }

    $_sidebarLinks[] = [
        'alias' => 'dashboard-financeiro',
        'pg'    => 'financeiro',
        'icon'  => 'money',
        'label' => 'Financeiro',
    ];

    $_sidebarLinks[] = [
        'alias' => 'dashboard-leads',
        'pg'    => 'leads',
        'icon'  => 'envelope-open-o',
        'label' => 'Leads',
    ];
}
else
{
    # USUARIO COMUM

    $_sidebarLinks[] = [
        'alias' => 'dashboard-favoritos',
        'pg'    => 'favoritos',
        'icon'  => 'heart-o',
        'label' => 'Favoritos'
    ];

    $_sidebarLinks[] = [
        'alias' => 'dashboard-visitados',
        'pg'    => 'meus-visitados',
        'icon'  => 'eye',
        'label' => 'Imóveis Visitados'
    ];

    $_sidebarLinks[] = [
        'alias' => 'dashboard-alertas',
        'pg'    => 'alertas-de-imoveis',
        'icon'  => 'bell-o',
        'label' => 'Alertas de Imóveis'
    ];

    $_sidebarLinks[] = [
        'alias' => 'dashboard-anuncios-contatados',
        'pg'    => 'anuncios-contatados',
        'icon'  => 'envelope-o',
        'label' => 'Anúncios Contatados'
    ];

}

?>

<aside class="dashboard-sidebar">

    <div class="sidebar-user">
        <div class="sidebar-avatar"><?= $_clienteAvatar; ?></div>
        <div class="sidebar-user-info">
            <strong><?= e($_clienteNomeExibicao); ?></strong>
            <span><?= e($cliente->email); ?></span>

            <?php if ($_isAnunciante && $cliente->plano_nome !== '') : ?>
            <div class="tag is-primary mt10"> Plano <?= e($cliente->plano_nome); ?> </div>
            <?php endif; ?>
        </div>
    </div>

    <nav class="sidebar-nav">
        <?php foreach ($_sidebarLinks as $_link) : ?>
            <?php $_linkHref = $_link['href'] ?? route($_link['alias']); ?>
            <a href="<?= e($_linkHref); ?>"
               class="sidebar-link<?= $_currentPage === $_link['pg'] ? ' is-active' : ''; ?>">
                <i class="fa fa-<?= $_link['icon']; ?>"></i>
                <span><?= $_link['label']; ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        
        <?php
        renderBtn([
            'href'  => route('dashboard-logout') . '?token=' . urlencode($_SESSION['csrf_cliente_logout']),
            'text'  => 'Sair',
            'class' => 'is-primary mt0 mb0 w100',
            'icon'  => 'sign-out',
        ]);
        ?>

    </div>

</aside>