<?php

namespace App\Helpers;

use Illuminate\Support\Facades\App;

class LanguageHelper
{
    /**
     * Get the current application language.
     *
     * @return string The current language code ('en' or 'ar')
     */
    public static function getCurrentLanguage(): string
    {
        return App::getLocale();
    }
    
    /**
     * Get localized message based on the current language.
     *
     * @param string $arMessage Arabic message
     * @param string $enMessage English message
     * @return string The localized message
     */
    public static function getMessage(string $arMessage, string $enMessage): string
    {
        return self::getCurrentLanguage() === 'ar' ? $arMessage : $enMessage;
    }
    
    /**
     * Get a keyed array of messages for all supported languages.
     *
     * @param string $arMessage Arabic message
     * @param string $enMessage English message
     * @return array Associative array with language codes as keys and messages as values
     */
    public static function getMessages(string $arMessage, string $enMessage): array
    {
        return [
            'ar' => $arMessage,
            'en' => $enMessage,
        ];
    }
}