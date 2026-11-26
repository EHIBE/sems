<?php

declare(strict_types=1);

namespace App\Features\Telegram\Support;

use App\Features\Telegram\DTOs\TelegramReply;

final class TelegramText
{
    public const int MAX_BYTES = 4096;

    public const int MAX_CALLBACK_BYTES = 64;

    public const int MAX_BUTTON_TEXT = 48;

    private const string CUT_LINE = '<i>More not shown.</i>';

    public static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8');
    }

    public static function bold(string $text): string
    {
        return '<b>'.self::escape($text).'</b>';
    }

    public static function preformatted(string $text): string
    {
        return '<pre>'.self::escape($text).'</pre>';
    }

    /**
     * @param  list<string>  $blocks  Escaped HTML, each with balanced tags
     * @param  list<list<array{text: string, callback_data: string}|array{text: string, url: string}>>  $keyboard
     */
    public static function reply(array $blocks, array $keyboard = []): TelegramReply
    {
        $text = implode("\n", $blocks);

        while (strlen($text) > self::MAX_BYTES && count($blocks) > 1) {
            array_pop($blocks);
            $text = implode("\n", [...$blocks, self::CUT_LINE]);
        }

        if (strlen($text) > self::MAX_BYTES) {
            $text = self::CUT_LINE;
        }

        return new TelegramReply($text, $keyboard);
    }

    /**
     * @return array{text: string, callback_data: string}
     */
    public static function button(string $label, string $command, string $argument = ''): array
    {
        $data = 'v1:'.$command.($argument === '' ? '' : ':'.$argument);

        return [
            'text' => mb_strimwidth($label, 0, self::MAX_BUTTON_TEXT, '…'),
            'callback_data' => strlen($data) <= self::MAX_CALLBACK_BYTES ? $data : 'v1:'.$command,
        ];
    }

    /**
     * @param  list<array{text: string, callback_data: string}>  $buttons
     * @param  int<1, max>  $perRow
     * @return list<list<array{text: string, callback_data: string}>>
     */
    public static function rows(array $buttons, int $perRow = 2): array
    {
        return array_chunk($buttons, $perRow);
    }
}
