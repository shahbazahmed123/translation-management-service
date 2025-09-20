<?php

namespace Database\Factories;

use App\Models\Translation;
use Illuminate\Database\Eloquent\Factories\Factory;

class TranslationFactory extends Factory
{
    protected $model = Translation::class;

    public function definition(): array
    {
        $locales = ['en','fr','es','de','it','pt'];
        $namespace = $this->faker->optional(0.6)->randomElement(['common','auth','errors','dashboard','marketing','emails']);
        $group = $this->faker->optional(0.6)->randomElement(['general','buttons','labels','messages','titles']);
        $keyBase = $this->faker->words(2, true);

        $tKey = str_replace(' ', '.', $keyBase) . '.' . $this->faker->unique()->numberBetween(1, 1000000);
        $locale = $this->faker->randomElement($locales);
        $english = $this->humanizeKey($tKey, $namespace, $group);
        $content = $this->localizeContent($locale, $english);

        return [
            't_key' => $tKey,
            'locale' => $locale,
            'content' => $content,
            'namespace' => $namespace,
            'group' => $group,
        ];
    }

    private function humanizeKey(string $tKey, ?string $namespace, ?string $group): string
    {
        // Remove trailing numeric suffixes from key to get semantic parts
        $parts = array_values(array_filter(explode('.', $tKey), fn($p) => !ctype_digit($p)));
        if (empty($parts)) {
            $parts = ['text'];
        }
        // Use last 2 descriptive segments if available
        $slice = array_slice($parts, -2);
        $base = ucwords(str_replace(['_', '-'], ' ', implode(' ', $slice)));
        if ($group) {
            $base = ucwords($group).' '. $base;
        }
        if ($namespace) {
            // e.g., "Dashboard: Title"
            $base = ucwords($namespace).': '.$base;
        }
        return $base;
    }

    private function localizeContent(string $locale, string $english): string
    {
        if ($locale === 'en') {
            return $english;
        }

        // Minimal word-level dictionaries for common UI terms
        $dict = [
            'fr' => [
                'Dashboard' => 'Tableau de bord', 'Title' => 'Titre', 'Button' => 'Bouton', 'Label' => 'Étiquette', 'Messages' => 'Messages', 'General' => 'Général',
                'Login' => 'Connexion', 'Logout' => 'Déconnexion', 'Error' => 'Erreur', 'Email' => 'E-mail'
            ],
            'es' => [
                'Dashboard' => 'Panel', 'Title' => 'Título', 'Button' => 'Botón', 'Label' => 'Etiqueta', 'Messages' => 'Mensajes', 'General' => 'General',
                'Login' => 'Iniciar sesión', 'Logout' => 'Cerrar sesión', 'Error' => 'Error', 'Email' => 'Correo'
            ],
            'de' => [
                'Dashboard' => 'Übersicht', 'Title' => 'Titel', 'Button' => 'Schaltfläche', 'Label' => 'Beschriftung', 'Messages' => 'Nachrichten', 'General' => 'Allgemein',
                'Login' => 'Anmelden', 'Logout' => 'Abmelden', 'Error' => 'Fehler', 'Email' => 'E-Mail'
            ],
            'it' => [
                'Dashboard' => 'Cruscotto', 'Title' => 'Titolo', 'Button' => 'Pulsante', 'Label' => 'Etichetta', 'Messages' => 'Messaggi', 'General' => 'Generale',
                'Login' => 'Accedi', 'Logout' => 'Esci', 'Error' => 'Errore', 'Email' => 'Email'
            ],
            'pt' => [
                'Dashboard' => 'Painel', 'Title' => 'Título', 'Button' => 'Botão', 'Label' => 'Rótulo', 'Messages' => 'Mensagens', 'General' => 'Geral',
                'Login' => 'Entrar', 'Logout' => 'Sair', 'Error' => 'Erro', 'Email' => 'Email'
            ],
        ];

        $translated = $english;
        $map = $dict[$locale] ?? [];
        if (!empty($map)) {
            // Replace word by word respecting case
            foreach ($map as $en => $loc) {
                $translated = preg_replace('/\b'.preg_quote($en, '/').'\b/u', $loc, $translated);
            }
        } else {
            $translated = "[$locale] ".$english;
        }

        return $translated;
    }
}
