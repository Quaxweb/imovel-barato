<?php

if (!function_exists('cron_inadimplencia_token')) {
	function cron_inadimplencia_token(): string {
		return hash_hmac('sha256', 'cron_desativar_anuncios_inadimplencia_v1', (string) HASH);
	}
}

if (!function_exists('cron_alertas_imoveis_token')) {
	function cron_alertas_imoveis_token(): string {
		return hash_hmac('sha256', 'cron_disparar_alertas_imoveis_v1', (string) HASH);
	}
}

if (!function_exists('cron_empreendimentos_entregues_token')) {
	function cron_empreendimentos_entregues_token(): string {
		return hash_hmac('sha256', 'cron_desativar_empreendimentos_entregues_v1', (string) HASH);
	}
}

if (!function_exists('cron_periodo_gratuito_token')) {
	function cron_periodo_gratuito_token(): string {
		return hash_hmac('sha256', 'cron_desativar_construtoras_periodo_gratuito_v1', (string) HASH);
	}
}

if (!function_exists('cron_sitemap_beta_token')) {
	function cron_sitemap_beta_token(): string {
		return hash_hmac('sha256', 'cron_gerar_sitemap_beta_v1', (string) HASH);
	}
}

if (!function_exists('cron_valor_abaixo_mercado_token')) {
	function cron_valor_abaixo_mercado_token(): string {
		return hash_hmac('sha256', 'cron_avaliar_valor_abaixo_mercado_v1', (string) HASH);
	}
}
