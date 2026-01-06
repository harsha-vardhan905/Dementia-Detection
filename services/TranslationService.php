<?php
/**
 * Translation Service
 */

class TranslationService {
    private static $translations = [
        'en' => [
            'welcome' => 'Welcome',
            'login' => 'Login',
            'signup' => 'Sign Up',
            // Add more translations as needed
        ],
        'es' => [
            'welcome' => 'Bienvenido',
            'login' => 'Iniciar Sesión',
            'signup' => 'Registrarse',
        ],
        'fr' => [
            'welcome' => 'Bienvenue',
            'login' => 'Connexion',
            'signup' => 'S\'inscrire',
        ],
        'hi' => [
            'welcome' => 'स्वागत',
            'login' => 'लॉगिन',
            'signup' => 'साइन अप',
        ]
    ];

    /**
     * Get translation for a key
     */
    public static function translate($key, $language = 'en') {
        if (isset(self::$translations[$language][$key])) {
            return self::$translations[$language][$key];
        }
        
        // Fallback to English
        if (isset(self::$translations['en'][$key])) {
            return self::$translations['en'][$key];
        }
        
        return $key;
    }

    /**
     * Get all translations for a language
     */
    public static function getTranslations($language = 'en') {
        return self::$translations[$language] ?? self::$translations['en'];
    }
}

