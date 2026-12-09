<?php

namespace App\Mailers;

class EmpreendimentoAlteracaoMailer {

	private static function getCampoLabel(string $campo): string {
		$labels = [
			'titulo'       => 'Título',
			'incorporacao' => 'Registro de incorporação',
			'texto_1'      => 'Descrição do empreendimento',
		];

		return $labels[$campo] ?? ucfirst(str_replace('_', ' ', $campo));
	}

	private static function formatCampoValor(string $campo, $valor): string {
		if ($valor === null) {
			return '-';
		}

		$valor = trim((string) $valor);
		if ($valor === '') {
			return '-';
		}

		return $valor;
	}

	private static function buildCamposHtml(array $camposAlterados): string {
		if (empty($camposAlterados)) {
			return '';
		}

		$html = '<ul style="margin: 18px 0 0; padding-left: 18px;">';
		foreach ($camposAlterados as $campo => $valores) {
			$novoValor = self::formatCampoValor((string) $campo, $valores['novo'] ?? null);
			if ((string) $campo === 'texto_1') {
				$novoValor = '<div style="white-space: pre-line; margin-top: 6px;">' . e($novoValor) . '</div>';
			} else {
				$novoValor = e($novoValor);
			}

			$html .= '<li style="margin-bottom: 8px;"><strong>' . e(self::getCampoLabel((string) $campo)) . ':</strong> ' . $novoValor . '</li>';
		}
		$html .= '</ul>';

		return $html;
	}

	public static function sendAlteracoesAplicadas(string $nome, string $email, string $tituloEmpreendimento, array $camposAlterados = []): bool {
		if (trim($email) === '') {
			return false;
		}

		$assunto = TITLE_SHORT . ' - Alterações do seu empreendimento foram aplicadas';
		$nome = trim($nome) !== '' ? trim($nome) : 'Cliente';
		$tituloEmpreendimento = trim($tituloEmpreendimento) !== '' ? trim($tituloEmpreendimento) : 'seu empreendimento';

		$mensagem = '
			<h3>Alterações aplicadas com sucesso</h3>
			<br>
			<p>Olá, <strong>' . e($nome) . '</strong>.</p>
			<p>As alterações enviadas para o empreendimento <strong>' . e($tituloEmpreendimento) . '</strong> foram analisadas e aplicadas pela nossa equipe.</p>
			<p>O empreendimento foi atualizado com sucesso e não possui mais alterações pendentes.</p>
		';

		$mensagem .= self::buildCamposHtml($camposAlterados);

		return (bool) SendMailCliente($email, $assunto, $mensagem, false);
	}

	public static function sendAlteracoesRejeitadas(string $nome, string $email, string $tituloEmpreendimento, array $camposAlterados = [], string $motivoRejeicao = ''): bool {
		if (trim($email) === '') {
			return false;
		}

		$assunto = TITLE_SHORT . ' - Alterações do seu empreendimento foram rejeitadas';
		$nome = trim($nome) !== '' ? trim($nome) : 'Cliente';
		$tituloEmpreendimento = trim($tituloEmpreendimento) !== '' ? trim($tituloEmpreendimento) : 'seu empreendimento';

		$mensagem = '
			<h3>Alterações rejeitadas</h3>
			<br>
			<p>Olá, <strong>' . e($nome) . '</strong>.</p>
			<p>As alterações enviadas para o empreendimento <strong>' . e($tituloEmpreendimento) . '</strong> foram analisadas e rejeitadas pela nossa equipe.</p>
			<p>O empreendimento permaneceu sem mudanças e as alterações pendentes foram removidas.</p>
		';

		$motivoRejeicao = trim($motivoRejeicao);
		if ($motivoRejeicao !== '') {
			$mensagem .= '
				<p><strong>Motivo da rejeição informado pela nossa equipe:</strong><br>' . nl2br(e($motivoRejeicao)) . '</p>
			';
		}

		$mensagem .= self::buildCamposHtml($camposAlterados);

		return (bool) SendMailCliente($email, $assunto, $mensagem, false);
	}
}