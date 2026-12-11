<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvitationPageController extends Controller
{
    public function __invoke(Request $request, string $token): View
    {
        $invitation = Invitation::where('token', $token)->firstOrFail();

        $this->incrementViews($invitation);

        $locale = $invitation->locale === 'pt' ? 'pt' : 'en';
        $carbonLocale = $locale === 'pt' ? 'pt_BR' : 'en';

        $theme = $this->resolveTheme($invitation, $request->query('theme'));
        $assets = $this->themeAssets($theme);
        $colors = $this->themeColors($theme);

        $dateLine = null;
        $shortDate = null;
        $countdownIso = null;

        if ($invitation->wedding_date) {
            $date = $invitation->wedding_date->copy()->settings(['locale' => $carbonLocale]);

            if ($invitation->date_estimated) {
                $dateLine = $date->translatedFormat(
                    $locale === 'pt' ? 'F \d\e Y' : 'F Y'
                );
            } else {
                $dateLine = $date->translatedFormat(
                    $locale === 'pt' ? 'l, j \d\e F \d\e Y' : 'l, F j, Y'
                );
                $shortDate = $date->format('d.m.y');
            }

            if (! $invitation->date_estimated && $invitation->wedding_date->copy()->setTime(16, 0)->isFuture()) {
                $countdownIso = $invitation->wedding_date->toDateString();
            }
        }

        $details = $this->normalizeDetails($invitation->details ?? []);
        $strings = $this->stringsFor($locale);
        if ($theme === 'ruby') {
            $strings += $this->rubyStringsFor($locale);
        }

        return view($theme === 'ruby' ? 'invitation-ruby' : 'invitation', [
            'partnerA' => $invitation->partner_a,
            'partnerB' => $invitation->partner_b,
            'dateLine' => $dateLine,
            'shortDate' => $shortDate,
            'countdownIso' => $countdownIso,
            'footer' => $invitation->footer,
            'locale' => $locale,
            'strings' => $strings,
            'weddingIso' => $invitation->wedding_date?->toDateString(),
            'dateEstimated' => (bool) $invitation->date_estimated,
            'storeUrl' => route('store-link', [
                'utm_source' => 'invite',
                'utm_medium' => 'web',
                'utm_campaign' => 'invitation',
            ]),
            'theme' => $theme,
            'ink' => $colors['ink'],
            'accent' => $colors['accent'],
            'assets' => $assets,
            'schedule' => $details['schedule'],
            'venue' => $details['venue'],
            'dressCode' => $details['dressCode'],
            'gifts' => $details['gifts'],
            'rsvpUrl' => $details['rsvpUrl'],
        ]);
    }

    private function incrementViews(Invitation $invitation): void
    {
        $invitation->timestamps = false;
        $invitation->increment('views');
        $invitation->timestamps = true;
    }

    private function resolveTheme(Invitation $invitation, mixed $queryTheme): string
    {
        $validThemes = ['rose', 'burgundy', 'ivory', 'ruby'];

        if ($invitation->theme && in_array($invitation->theme, $validThemes, true)) {
            return $invitation->theme;
        }

        if (is_string($queryTheme) && in_array($queryTheme, $validThemes, true)) {
            return $queryTheme;
        }

        return $this->themeFromColor($invitation->color_hex);
    }

    private function themeFromColor(?string $colorHex): string
    {
        $burgundyColors = ['#7E2F3E', '#2E2429', '#2F6F57'];
        $ivoryColors = ['#EFE6D6', '#C9A45C', '#A7B89A', '#8FA9C7'];

        $normalized = strtoupper($colorHex ?? '');

        if (in_array($normalized, $burgundyColors, true)) {
            return 'burgundy';
        }

        if (in_array($normalized, $ivoryColors, true)) {
            return 'ivory';
        }

        return 'rose';
    }

    /**
     * @return array{envelope: string, seal: string, hero: string}
     */
    private function themeAssets(string $theme): array
    {
        return match ($theme) {
            'burgundy' => [
                'envelope' => 'env_burgundy.webp',
                'seal' => 'seal_ivory.webp',
                'hero' => 'hero_burgundy.webp',
            ],
            'ivory' => [
                'envelope' => 'env_ivory.webp',
                'seal' => 'seal_ivory.webp',
                'hero' => 'hero_ivory.webp',
            ],
            default => [
                'envelope' => 'env_rose.webp',
                'seal' => 'seal_burgundy.webp',
                'hero' => 'hero_rose.webp',
            ],
        };
    }

    /**
     * @return array{ink: string, accent: string}
     */
    private function themeColors(string $theme): array
    {
        return match ($theme) {
            'burgundy' => ['ink' => '#6E1F2C', 'accent' => '#B08A4A'],
            'ruby' => ['ink' => '#3A1D22', 'accent' => '#E9C98B'],
            'ivory' => ['ink' => '#7A6440', 'accent' => '#B39256'],
            default => ['ink' => '#7A4A3A', 'accent' => '#8E2F3F'],
        };
    }

    /**
     * @param  array<string, mixed>|null  $details
     * @return array{
     *     schedule: array<int, array{time: string, label: string}>,
     *     venue: array{name: string, address: string, maps_url: string|null}|null,
     *     dressCode: string|null,
     *     gifts: string|null,
     *     rsvpUrl: string|null
     * }
     */
    private function normalizeDetails(?array $details): array
    {
        $schedule = [];
        if (isset($details['schedule']) && is_array($details['schedule'])) {
            $filtered = array_values(array_filter($details['schedule'], static function (mixed $item): bool {
                return is_array($item) && isset($item['time'], $item['label']);
            }));
            $schedule = array_slice($filtered, 0, 8);
        }

        $venue = null;
        if (isset($details['venue']) && is_array($details['venue']) && (isset($details['venue']['name']) || isset($details['venue']['address']))) {
            $venue = [
                'name' => (string) ($details['venue']['name'] ?? ''),
                'address' => (string) ($details['venue']['address'] ?? ''),
                'maps_url' => isset($details['venue']['maps_url']) && is_string($details['venue']['maps_url'])
                    ? $details['venue']['maps_url']
                    : null,
            ];
        }

        return [
            'schedule' => $schedule,
            'venue' => $venue,
            'dressCode' => isset($details['dress_code']) && is_string($details['dress_code']) ? $details['dress_code'] : null,
            'gifts' => isset($details['gifts']) && is_string($details['gifts']) ? $details['gifts'] : null,
            'rsvpUrl' => isset($details['rsvp_url']) && is_string($details['rsvp_url']) ? $details['rsvp_url'] : null,
        ];
    }

    /**
     * @return array{
     *     tapCurtain: string, letterTitle: string, letterBody: string, letterSign: string,
     *     saveTheDate: string, turnPages: string, weekdays: list<string>, months: list<string>
     * }
     */
    private function rubyStringsFor(string $locale): array
    {
        if ($locale === 'pt') {
            return [
                'tapCurtain' => 'Toque para abrir a cortina',
                'letterTitle' => 'Queridos familiares e amigos',
                'letterBody' => 'Esperamos muito por este dia e queremos vivê-lo ao lado das pessoas que mais amamos. Venham celebrar com a gente: com amor, risadas e muita dança até a última música.',
                'letterSign' => 'Com carinho,',
                'saveTheDate' => 'Save the date',
                'turnPages' => 'Vire as páginas até o nosso dia',
                'weekdays' => ['D', 'S', 'T', 'Q', 'Q', 'S', 'S'],
                'months' => ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'],
            ];
        }

        return [
            'tapCurtain' => 'Tap to open the curtain',
            'letterTitle' => 'Dear family and friends',
            'letterBody' => 'We have waited so long for this day, and we want to live it beside the people we love most. Come celebrate with us: with love, laughter and dancing until the very last song.',
            'letterSign' => 'With love,',
            'saveTheDate' => 'Save the date',
            'turnPages' => 'Turn the pages to our day',
            'weekdays' => ['S', 'M', 'T', 'W', 'T', 'F', 'S'],
            'months' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
        ];
    }

    /**
     * @return array{
     *     header: string, request: string, tapSeal: string, weddingDay: string,
     *     scroll: string, countdownTitle: string, days: string, hours: string,
     *     minutes: string, seconds: string, schedule: string, location: string,
     *     openMap: string, dressCode: string, gifts: string, rsvpTitle: string,
     *     rsvpText: string, rsvpTap: string, seeYou: string, replay: string,
     *     madeWith: string, youreInvited: string
     * }
     */
    private function stringsFor(string $locale): array
    {
        if ($locale === 'pt') {
            return [
                'header' => 'Junto com suas famílias',
                'request' => 'convidam para a celebração do seu casamento',
                'tapSeal' => 'Toque no selo para abrir',
                'weddingDay' => 'Nosso casamento',
                'scroll' => 'Role para baixo',
                'countdownTitle' => 'A celebração começa em',
                'days' => 'Dias',
                'hours' => 'Horas',
                'minutes' => 'Minutos',
                'seconds' => 'Segundos',
                'schedule' => 'Programação',
                'location' => 'Local',
                'openMap' => 'Abrir no mapa',
                'dressCode' => 'Traje',
                'gifts' => 'Presentes',
                'rsvpTitle' => 'Confirme sua presença',
                'rsvpText' => 'Conta pra gente se você vem celebrar com a gente.',
                'rsvpTap' => 'Toque para confirmar',
                'seeYou' => 'Esperamos por você!',
                'replay' => 'Abrir de novo',
                'madeWith' => 'Feito com o Everly',
                'youreInvited' => 'Você está convidado',
            ];
        }

        return [
            'header' => 'Together with their families',
            'request' => 'invite you to celebrate their wedding',
            'tapSeal' => 'Tap the seal to open',
            'weddingDay' => 'Wedding Day',
            'scroll' => 'Scroll down',
            'countdownTitle' => 'The celebration begins in',
            'days' => 'Days',
            'hours' => 'Hours',
            'minutes' => 'Minutes',
            'seconds' => 'Seconds',
            'schedule' => 'Schedule',
            'location' => 'Location',
            'openMap' => 'Open in Maps',
            'dressCode' => 'Dress code',
            'gifts' => 'Gifts',
            'rsvpTitle' => 'Confirm your attendance',
            'rsvpText' => 'Kindly let us know if you can celebrate with us.',
            'rsvpTap' => 'Tap to confirm',
            'seeYou' => 'We hope to see you there!',
            'replay' => 'Open again',
            'madeWith' => 'Made with Everly',
            'youreInvited' => "You're invited",
        ];
    }
}
