<?php

declare(strict_types=1);

namespace App\Features\Telegram\DTOs;

final readonly class TelegramReply
{
    /**
     * @param  list<list<array{text: string, callback_data: string}|array{text: string, url: string}>>  $keyboard
     */
    public function __construct(
        public string $text,
        public array $keyboard = [],
    ) {}

    /**
     * @return array{text: string, parse_mode: string, link_preview_options: array{is_disabled: bool}, reply_markup?: array{inline_keyboard: list<list<array{text: string, callback_data: string}|array{text: string, url: string}>>}}
     */
    public function toParameters(): array
    {
        $parameters = [
            'text' => $this->text,
            'parse_mode' => 'HTML',
            'link_preview_options' => ['is_disabled' => true],
        ];

        if ($this->keyboard !== []) {
            $parameters['reply_markup'] = ['inline_keyboard' => $this->keyboard];
        }

        return $parameters;
    }
}
