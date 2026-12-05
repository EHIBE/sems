<?php

declare(strict_types=1);

namespace App\Features\Notifications\Api\Requests;

use App\Features\Notifications\DTOs\SubscribePushData;
use App\Features\Notifications\Support\PushEndpoint;
use Closure;
use Illuminate\Validation\Validator;

final class SubscribePushRequest extends PushRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'endpoint' => ['required', 'string', 'max:'.self::ENDPOINT_MAX_LENGTH, 'url:https'],
            'keys' => ['required', 'array'],
            'keys.p256dh' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{87}$/'],
            'keys.auth' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{22}$/'],
        ];
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if (! PushEndpoint::isAllowed($this->string('endpoint')->toString())) {
                    $validator->errors()->add('endpoint', 'The endpoint is not a browser push service.');
                }

                if (! PushEndpoint::hasValidKeys($this->string('keys.p256dh')->toString(), $this->string('keys.auth')->toString())) {
                    $validator->errors()->add('keys', 'The subscription keys are not valid.');
                }
            },
        ];
    }

    public function toData(): SubscribePushData
    {
        return new SubscribePushData(
            endpoint: $this->string('endpoint')->toString(),
            p256dh: $this->string('keys.p256dh')->toString(),
            auth: $this->string('keys.auth')->toString(),
        );
    }
}
