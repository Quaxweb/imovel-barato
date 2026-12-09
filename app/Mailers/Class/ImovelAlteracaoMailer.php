<?php

namespace App\Mailers;

class ImovelAlteracaoMailer {

    private static function getCampoLabel(string $campo): string {
        $labels = [
            'titulo'            => 'Título',
            'id_empreendimento' => 'Empreendimento',
            'planta_tipo'       => 'Planta / Tipo',
            'formato_planta'    => 'Formato da planta',
            'preco'             => 'Valor',
            'carac_metragem'    => 'Metragem',
            'carac_quartos'     => 'Quartos',
            'carac_suites'      => 'Suítes',
            'carac_banheiros'   => 'Banheiros',
            'carac_garagens'    => 'Garagens',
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

        if ($campo === 'preco') {
            $valorLimpo = preg_replace('/[^\d,.-]/', '', $valor);
            if ($valorLimpo === '') {
                return '-';
            }

            $valorNormalizado = normalize_br_float($valorLimpo);
            if ($valorNormalizado === '' || $valorNormalizado === null) {
                return '-';
            }

            return 'R$ ' . number_format((float) $valorNormalizado, 2, ',', '.');
        }

        if (in_array($campo, ['id_empreendimento', 'carac_quartos', 'carac_suites', 'carac_banheiros', 'carac_garagens'], true)) {
            return (string) (int) $valor;
        }

        return $valor;
    }

    private static function buildCamposHtml(array $camposAlterados): string {
        if (empty($camposAlterados)) {
            return '';
        }

        $html = '<ul style="margin: 18px 0 0; padding-left: 18px;">';
        foreach ($camposAlterados as $campo => $valores) {
            $novoValor = $valores['novo'] ?? null;
            $html .= '<li style="margin-bottom: 8px;"><strong>' . e(self::getCampoLabel((string) $campo)) . ':</strong> ' . e(self::formatCampoValor((string) $campo, $novoValor)) . '</li>';
        }
        $html .= '</ul>';

        return $html;
    }

    public static function sendAlteracoesAplicadas(string $nome, string $email, string $tituloAnuncio, array $camposAlterados = []): bool {
        if (trim($email) === '') {
            return false;
        }

        $assunto = TITLE_SHORT . ' - Alterações do seu anúncio foram aplicadas';
        $nome = trim($nome) !== '' ? trim($nome) : 'Cliente';
        $tituloAnuncio = trim($tituloAnuncio) !== '' ? trim($tituloAnuncio) : 'seu anúncio';

        $mensagem = '
            <h3>Alterações aplicadas com sucesso</h3>
            <br>
            <p>Olá, <strong>' . e($nome) . '</strong>.</p>
            <p>As alterações enviadas para o anúncio <strong>' . e($tituloAnuncio) . '</strong> foram analisadas e aplicadas pela nossa equipe.</p>
            <p>O anúncio foi atualizado com sucesso e não possui mais alterações pendentes.</p>
        ';

        $mensagem .= self::buildCamposHtml($camposAlterados);

        return (bool) SendMailCliente($email, $assunto, $mensagem, false);
    }

    public static function sendAlteracoesRejeitadas(string $nome, string $email, string $tituloAnuncio, array $camposAlterados = [], string $motivoRejeicao = ''): bool {
        if (trim($email) === '') {
            return false;
        }

        $assunto = TITLE_SHORT . ' - Alterações do seu anúncio foram rejeitadas';
        $nome = trim($nome) !== '' ? trim($nome) : 'Cliente';
        $tituloAnuncio = trim($tituloAnuncio) !== '' ? trim($tituloAnuncio) : 'seu anúncio';

        $mensagem = '
            <h3>Alterações rejeitadas</h3>
            <br>
            <p>Olá, <strong>' . e($nome) . '</strong>.</p>
            <p>As alterações enviadas para o anúncio <strong>' . e($tituloAnuncio) . '</strong> foram analisadas e rejeitadas pela nossa equipe.</p>
            <p>O anúncio permaneceu sem mudanças e as alterações pendentes foram removidas.</p>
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
