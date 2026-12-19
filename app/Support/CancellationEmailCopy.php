<?php

namespace App\Support;

/**
 * Words of the "why did you cancel?" email.
 *
 * It offers nothing in return: it only confirms there is nothing more to pay
 * and asks for a reply.
 */
final class CancellationEmailCopy
{
    private const COPY = [
        'pt' => [
            'subject' => 'Sobre sua assinatura do Everly',
            'hi' => 'Oi :name,',
            'hi_anon' => 'Oi,',
            'trial' => 'Seu teste grátis foi cancelado, então não vai ter cobrança nenhuma. Está tudo certo.',
            'paid' => 'Sua assinatura foi cancelada, então não vai ter nenhuma cobrança nova. O acesso continua até o fim do período que já foi pago.',
            'ask' => 'Obrigado por testar o Everly. Se puder, me conta por que decidiu cancelar? É só responder este email. Isso ajuda muito a melhorar o app. Pode falar sem filtro ;)',
            'sign' => "Um abraço,\nLuciano",
        ],
        'en' => [
            'subject' => 'About your Everly subscription',
            'hi' => 'Hey :name,',
            'hi_anon' => 'Hey,',
            'trial' => "Your free trial was canceled, so you won't be charged. It's all set, no worries about that.",
            'paid' => "Your subscription was canceled, so you won't be charged again. You keep access until the end of the period you already paid for.",
            'ask' => "Thank you for trying Everly. If you don't mind, could you tell us why you decided to cancel? Just reply to this email. It helps a lot to improve the app. No holding back ;)",
            'sign' => "Best,\nLuciano",
        ],
        'es' => [
            'subject' => 'Sobre tu suscripción a Everly',
            'hi' => 'Hola :name,',
            'hi_anon' => 'Hola,',
            'trial' => 'Tu prueba gratuita se canceló, así que no habrá ningún cobro. Todo está en orden, no te preocupes.',
            'paid' => 'Tu suscripción se canceló, así que no habrá más cobros. Sigues teniendo acceso hasta el final del periodo que ya pagaste.',
            'ask' => 'Gracias por probar Everly. Si no te importa, ¿nos cuentas por qué decidiste cancelar? Solo responde a este correo. Nos ayuda muchísimo a mejorar la app. Sin filtros ;)',
            'sign' => "Un abrazo,\nLuciano",
        ],
    ];

    /** Store country to language. */
    private const COUNTRY = [
        'BR' => 'pt', 'PT' => 'pt', 'AO' => 'pt', 'MZ' => 'pt',
        'ES' => 'es', 'MX' => 'es', 'AR' => 'es', 'CO' => 'es', 'CL' => 'es', 'PE' => 'es', 'VE' => 'es',
        'EC' => 'es', 'GT' => 'es', 'CU' => 'es', 'BO' => 'es', 'DO' => 'es', 'HN' => 'es', 'PY' => 'es',
        'SV' => 'es', 'NI' => 'es', 'CR' => 'es', 'PA' => 'es', 'UY' => 'es', 'PR' => 'es',
    ];

    public static function fromCountry(?string $country): ?string
    {
        $country = strtoupper((string) $country);
        if ($country === '') {
            return null;
        }

        return self::COUNTRY[$country] ?? 'en';
    }

    /** Everly's audience is Brazilian first. */
    public static function fallback(): string
    {
        return 'pt';
    }

    /** @return array{0: string, 1: string} subject and body */
    public static function render(string $language, ?string $name, bool $trial): array
    {
        $copy = self::COPY[$language] ?? self::COPY['pt'];
        $first = self::firstName($name);
        $hi = $first !== null ? str_replace(':name', $first, $copy['hi']) : $copy['hi_anon'];

        $body = implode("\n\n", [$hi, $trial ? $copy['trial'] : $copy['paid'], $copy['ask'], $copy['sign']]);

        return [$copy['subject'], $body];
    }

    /** First word of the account name, unless it is empty or an email address. */
    private static function firstName(?string $name): ?string
    {
        $name = trim((string) $name);
        if ($name === '' || str_contains($name, '@')) {
            return null;
        }

        return mb_convert_case(explode(' ', $name)[0], MB_CASE_TITLE);
    }
}
