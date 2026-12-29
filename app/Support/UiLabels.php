<?php

namespace App\Support;

final class UiLabels
{
    private const KEYS = [
        'home' => 'Home',
        'about_us' => 'About us',
        'products' => 'Products',
        'calendar' => 'Calendar',
        'noticeboard' => 'Noticeboard',
        'notice' => 'Notice',
        'gallery' => 'Gallery',
        'contact_us' => 'Contact us',
        'news' => 'News',
        'post' => 'Post',
        'careers' => 'Careers',
        'committee' => 'Committee',
        'downloads' => 'Downloads',
        'what_we_did' => 'What we did',
        'quick_contacts' => 'Quick contacts',
        'nav_menu_1' => 'Nav menu 1',
        'theme_1' => 'Theme 1',
        'cash' => 'Cash',
        'bank' => 'Bank',
        'card' => 'Card',
        'credit' => 'Credit',
        'online_payment' => 'Online payment',
        'bank_transfer' => 'Bank transfer',
        'mobile_payment' => 'Mobile payment',
        'asset' => 'Asset',
        'assets' => 'Assets',
        'liabilities' => 'Liabilities',
        'equity' => 'Equity',
        'revenue' => 'Revenue',
        'expense' => 'Expense',
        'current_assets' => 'Current assets',
        'non-current_assets' => 'Non-current assets',
        'current_liabilities' => 'Current liabilities',
        'non-current_liabilities' => 'Non-current liabilities',
        'admin' => 'Admin',
        'standard' => 'Standard',
        'paid' => 'Paid',
        'partially_paid' => 'Partially paid',
        'pending' => 'Pending',
        'deferred' => 'Deferred',
        'cancelled' => 'Cancelled',
        'active' => 'Active',
        'inactive' => 'Inactive',
        'public' => 'Public',
        'private' => 'Private',
    ];

    public static function display($value): string
    {
        $value = (string) $value;
        $key = strtolower(str_replace(' ', '_', $value));
        if (!array_key_exists($key, self::KEYS) || app()->getLocale() === 'en') {
            return $value;
        }
        return __(self::KEYS[$key]);
    }
    public static function date($date, string $format): string
    {
        $date = \Carbon\Carbon::parse($date);
        if (app()->getLocale() !== 'zh_CN') {
            return $date->format($format);
        }
        if ($format === 'l' || $format === 'D') {
            return __($date->format($format));
        }
        $formats = [
            'Y F d' => 'Y年n月j日',
            'd F Y' => 'Y年n月j日',
            'F Y' => 'Y年n月',
            'd F' => 'n月j日',
            'j F' => 'n月j日',
            'F' => 'n月',
            'M' => 'n月',
        ];
        return $date->format($formats[$format] ?? $format);
    }

    public static function nepaliDate(string $value): string
    {
        if (app()->getLocale() !== 'zh_CN') {
            return $value;
        }
        return preg_replace_callback(
            '/\b(Baisakh|Jestha|Asadh|Shrawan|Bhadra|Ashwin|Kartik|Mangsir|Poush|Magh|Falgun|Chaitra)\b/i',
            static fn ($match) => __($match[0]),
            $value
        );
    }
}
