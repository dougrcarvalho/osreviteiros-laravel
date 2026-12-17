<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Origem do anúncio (UTMs, fbclid, gclid) que chega na URL do cadastro e precisa
 * seguir até o checkout: ali o redirecionamento é do servidor, sem clique para o
 * script do rodapé (components/rastreamento) agir. Mesmas regras de src/sck/xcod.
 */
class OrigemAnuncio
{
    private const CHAVES = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'fbclid', 'gclid'];

    /** @return array<string, string> */
    public static function daRequisicao(Request $request): array
    {
        return array_filter(
            $request->query->all(),
            fn ($valor, $chave) => in_array($chave, self::CHAVES, true) && is_string($valor) && $valor !== '' && strlen($valor) <= 500,
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /** Acrescenta a origem ao link de checkout, sem sobrescrever o que ele já traz */
    public static function noCheckout(string $url, array $origem): string
    {
        if (! $origem) {
            return $url;
        }

        if (str_ends_with((string) parse_url($url, PHP_URL_HOST), 'hotmart.com')) {
            $campanha = implode('|', array_filter([$origem['utm_source'] ?? null, $origem['utm_campaign'] ?? null, $origem['utm_content'] ?? null]));
            $fbclid = $origem['fbclid'] ?? null;
            $origem += array_filter(['src' => $campanha, 'sck' => $fbclid ?: $campanha, 'xcod' => $fbclid]);
        }

        parse_str((string) parse_url($url, PHP_URL_QUERY), $atuais);
        $novos = array_diff_key($origem, $atuais);

        return $novos ? $url.(str_contains($url, '?') ? '&' : '?').http_build_query($novos) : $url;
    }
}
